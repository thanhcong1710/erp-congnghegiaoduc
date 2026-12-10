<?php

namespace App\Services\Homework\Ai;

use App\Providers\UtilityServiceProvider as u;
use Illuminate\Support\Facades\DB;

/**
 * Chấm sẵn ban đêm bằng Gemini Batch API (rẻ hơn ~50%, kết quả trong vòng 24h).
 * - submit(): gom bài Writing đã nộp chưa có gợi ý AI → tạo lô theo model, đánh dấu câu ai_status = queued.
 * - collect(): hỏi trạng thái lô, lưu kết quả như gọi trực tiếp (câu nào GV đã bấm chấm ngay thì bỏ qua).
 */
class WritingBatchService
{
    const MAX_INLINE_BYTES = 15000000; // giới hạn inline của Batch API ~20MB, chừa biên

    private $client;
    private $grader;
    private $usage;

    public function __construct(GeminiClient $client, WritingAiGrader $grader, AiUsageService $usage)
    {
        $this->client = $client;
        $this->grader = $grader;
        $this->usage = $usage;
    }

    /**
     * @return array ['submissions' => int, 'requests' => int, 'batches' => int]
     */
    public function submit(): array
    {
        $byModel = [];
        $subs = 0;
        foreach ($this->candidates() as $sub) {
            if (!$this->usage->withinQuota('text')) {
                break;
            }
            $items = array_values(array_filter($this->grader->pendingItems($sub, null, false, 'grade'), function ($it) {
                return !in_array($it->a->ai_status, ['queued', 'processing'], true);
            }));
            foreach ($this->grader->planCalls($items, 'grade') as $i => $call) {
                $byModel[$call['options']['model']][] = $this->toRequest($sub, $call, $i);
            }
            $subs += $items ? 1 : 0;
        }
        $batches = 0;
        $requests = 0;
        foreach ($byModel as $model => $list) {
            foreach ($this->chunkBySize($list) as $chunk) {
                $batches += $this->createBatch($model, $chunk) ? 1 : 0;
                $requests += count($chunk);
            }
        }
        return ['submissions' => $subs, 'requests' => $requests, 'batches' => $batches];
    }

    /**
     * Bài Writing đã nộp (chưa chấm) trong N ngày gần đây
     */
    private function candidates(): array
    {
        $since = date('Y-m-d H:i:s', strtotime('-' . (int) config('homework.ai.batch_lookback_days') . ' days'));
        return DB::select("SELECT hs.*, a.lesson_id FROM hw_submissions hs
            JOIN hw_assignments a ON a.id = hs.assignment_id
            JOIN classes c ON c.id = hs.class_id
            WHERE c.product_id = ? AND hs.status = 'submitted' AND hs.submitted_at >= ?
            ORDER BY hs.submitted_at", [(int) config('homework.products.writing'), $since]);
    }

    private function toRequest($sub, array $call, int $index): array
    {
        return [
            'key' => 's' . $sub->id . '-c' . $index . '-' . substr(md5(uniqid('', true)), 0, 6),
            'request' => $this->client->requestBody($call['parts'], $call['options']),
            'map' => ['submission_id' => (int) $sub->id, 'type' => $call['type'], 'answer_ids' => array_map(function ($it) {
                return (int) $it->a->id;
            }, $call['items'])],
        ];
    }

    private function chunkBySize(array $list): array
    {
        $chunks = [];
        $cur = [];
        $size = 0;
        foreach ($list as $req) {
            $len = strlen(json_encode($req['request']));
            if ($cur && ($size + $len > self::MAX_INLINE_BYTES || count($cur) >= (int) config('homework.ai.batch_max_requests'))) {
                $chunks[] = $cur;
                $cur = [];
                $size = 0;
            }
            $cur[] = $req;
            $size += $len;
        }
        return $cur ? array_merge($chunks, [$cur]) : $chunks;
    }

    private function createBatch(string $model, array $requests): bool
    {
        $keyMap = [];
        foreach ($requests as $r) {
            $keyMap[$r['key']] = $r['map'];
        }
        try {
            $name = $this->client->createBatch($model, $requests, 'homework-' . date('Ymd-His'));
        } catch (\Exception $e) {
            \Log::error('Homework batch submit: ' . $e->getMessage());
            return false;
        }
        $now = date('Y-m-d H:i:s');
        u::insertSimpleRow(['name' => $name, 'model' => $model, 'status' => 'pending', 'request_count' => count($requests),
            'key_map' => json_encode($keyMap), 'created_at' => $now, 'updated_at' => $now], 'hw_ai_batches');
        $this->setAnswerStatus($keyMap, null, 'queued');
        return true;
    }

    /**
     * @return array ['checked' => int, 'done' => int, 'saved' => int]
     */
    public function collect(): array
    {
        $stat = ['checked' => 0, 'done' => 0, 'saved' => 0];
        foreach (DB::select("SELECT * FROM hw_ai_batches WHERE status = 'pending' ORDER BY id") as $batch) {
            $stat['checked']++;
            try {
                $res = $this->client->getBatch($batch->name);
            } catch (\Exception $e) {
                \Log::error('Homework batch collect: ' . $e->getMessage());
                continue;
            }
            $expired = strtotime($batch->created_at) < strtotime('-30 hours');
            if ($res['state'] === 'done') {
                $stat['saved'] += $this->saveBatch($batch, $res['responses']);
                $stat['done']++;
            } elseif ($res['state'] === 'failed' || $expired) {
                $this->finish($batch, 'failed', $res['error'] ?? 'Quá hạn');
                $this->setAnswerStatus(json_decode($batch->key_map, true) ?: [], 'queued', null);
            }
        }
        return $stat;
    }

    private function saveBatch($batch, array $responses): int
    {
        $saved = 0;
        foreach (json_decode($batch->key_map, true) ?: [] as $key => $map) {
            $sub = DB::selectOne('SELECT hs.*, a.lesson_id FROM hw_submissions hs
                JOIN hw_assignments a ON a.id = hs.assignment_id WHERE hs.id = ?', [$map['submission_id']]);
            if (!$sub) {
                continue;
            }
            $call = $this->rebuildCall($sub, $map, $batch->model);
            $saved += $this->saveOne($sub, $call, $responses[$key] ?? ['error' => 'Không có kết quả']);
        }
        $this->finish($batch, 'done');
        $this->setAnswerStatus(json_decode($batch->key_map, true) ?: [], 'queued', null); // câu lỗi/thiếu → cho chấm lại
        return $saved;
    }

    /**
     * Chỉ lưu các câu vẫn đang chờ (queued) – GV đã bấm chấm ngay thì giữ kết quả của GV
     */
    private function rebuildCall($sub, array $map, string $model): array
    {
        $items = array_values(array_filter($this->grader->loadItems($sub), function ($it) use ($map) {
            return in_array((int) $it->a->id, $map['answer_ids'], true) && $it->a->ai_status === 'queued';
        }));
        return ['type' => $map['type'], 'action' => 'grade', 'items' => $items, 'options' => ['model' => $model]];
    }

    private function saveOne($sub, array $call, array $response): int
    {
        try {
            if (isset($response['error'])) {
                throw new \Exception(is_string($response['error']) ? $response['error'] : json_encode($response['error']));
            }
            $result = $this->client->parseResponse($response, $call['options']['model']);
            return $this->grader->saveCallResult($sub, $call, $result, null, 'batch');
        } catch (\Exception $e) {
            $this->grader->failCall($sub, $call, null, $e->getMessage(), 'batch');
            return 0;
        }
    }

    private function finish($batch, string $status, ?string $error = null): void
    {
        u::updateSimpleRow(['status' => $status, 'error' => $error, 'finished_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')], ['id' => $batch->id], 'hw_ai_batches');
    }

    /**
     * Đổi trạng thái AI của các câu trong lô (chỉ những câu đang ở trạng thái $from)
     */
    private function setAnswerStatus(array $keyMap, ?string $from, ?string $to): void
    {
        $ids = [];
        foreach ($keyMap as $map) {
            $ids = array_merge($ids, $map['answer_ids']);
        }
        if (!$ids) {
            return;
        }
        $in = implode(',', array_map('intval', $ids));
        $where = $from === null ? '' : ' AND ai_status = ' . DB::getPdo()->quote($from);
        DB::update("UPDATE hw_answers SET ai_status = ? WHERE id IN ($in)" . $where, [$to]);
    }
}
