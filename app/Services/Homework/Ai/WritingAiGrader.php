<?php

namespace App\Services\Homework\Ai;

use App\Providers\UtilityServiceProvider as u;
use Illuminate\Support\Facades\DB;

/**
 * AI gợi ý chấm Writing theo từng câu (tranh / email / luận) + nâng band.
 * Prompt v2:
 * - Tách lần gọi: các câu tranh gộp 1 lần (model rẻ), mỗi email/essay 1 lần riêng (chấm kỹ hơn).
 * - Chỉ essay bật "thinking"; câu tranh dùng mô tả tranh đã duyệt thay cho ảnh (nếu có).
 * - Điểm AI được giới hạn lại bằng luật cứng (WritingScoreRules).
 */
class WritingAiGrader
{
    const RUBRIC = WritingPrompt::STATIC_PROMPT;
    const MAX_ERRORS = ['picture' => 2, 'email' => 8, 'essay' => 12, 'text' => 8];

    private $client;
    private $usage;
    private $rules;

    public function __construct(GeminiClient $client, AiUsageService $usage, WritingScoreRules $rules)
    {
        $this->client = $client;
        $this->usage = $usage;
        $this->rules = $rules;
    }

    /**
     * Danh sách câu cần chấm (có bài làm, chưa có kết quả AI hợp lệ hoặc bị ép chấm lại)
     */
    public function pendingItems($submission, ?array $questionIds, bool $force, string $action = 'grade'): array
    {
        $items = [];
        foreach ($this->loadItems($submission) as $it) {
            if ($questionIds && !in_array((int) $it->q->id, $questionIds, true)) {
                continue;
            }
            if ($action === 'upgrade_band' && $it->q->question_type === 'picture') {
                continue; // câu tranh chỉ 1 câu, không cần nâng band
            }
            $done = $action === 'grade'
                ? ($it->a->ai_status === 'done' && $it->a->ai_hash === $this->answerHash($it))
                : !empty($it->a->ai_upgrade);
            if ($force || !$done) {
                $items[] = $it;
            }
        }
        return $items;
    }

    public function grade($submission, array $items, int $userId): int
    {
        return $this->run($submission, $items, $userId, 'grade');
    }

    public function upgrade($submission, array $items, int $userId): int
    {
        return $this->run($submission, $items, $userId, 'upgrade_band');
    }

    public function markProcessing(array $items, string $status = 'processing'): void
    {
        foreach ($items as $it) {
            u::updateSimpleRow(['ai_status' => $status], ['id' => $it->a->id], 'hw_answers');
        }
    }

    /**
     * Số lần gọi AI cần cho các câu này (để quyết định trả ngay hay chạy nền)
     */
    public function callCount(array $items, string $action = 'grade'): int
    {
        return count($this->planCalls($items, $action));
    }

    /**
     * Chia câu thành các lần gọi: [['type','items','parts','options']]
     */
    public function planCalls(array $items, string $action = 'grade'): array
    {
        if (!$items) {
            return [];
        }
        if ($action === 'upgrade_band') {
            return [$this->makeCall('upgrade', $items, 'upgrade_band')];
        }
        // Gom theo dạng: tranh 1 lô, các email 1 lô, mỗi essay 1 lần riêng (cỡ lô ở config ai.call_group_size)
        $groups = ['picture' => [], 'email' => [], 'text' => [], 'essay' => []];
        foreach ($items as $it) {
            $type = $it->q->question_type ?: 'text';
            $groups[isset($groups[$type]) ? $type : 'text'][] = $it;
        }
        $sizes = config('homework.ai.call_group_size');
        $calls = [];
        foreach ($groups as $type => $list) {
            foreach (array_chunk($list, max(1, (int) ($sizes[$type] ?? 1))) as $chunk) {
                $calls[] = $this->makeCall($type, $chunk, 'grade');
            }
        }
        return $calls;
    }

    private function makeCall(string $type, array $items, string $action): array
    {
        $options = ['model' => $this->modelFor($type), 'max_tokens' => 8192];
        if ($type === 'essay') {
            $options['thinking_budget'] = (int) config('homework.ai.thinking_budget_essay');
        }
        if ($action === 'grade') {
            $options['schema'] = WritingPrompt::gradeSchema();
        }
        return ['type' => $type, 'action' => $action, 'items' => $items, 'options' => $options,
            'parts' => $action === 'grade' ? $this->gradeParts($items) : $this->upgradeParts($items)];
    }

    private function run($submission, array $items, int $userId, string $action): int
    {
        $count = 0;
        $errors = [];
        foreach ($this->planCalls($items, $action) as $call) {
            try {
                $result = $this->client->generateJson($call['parts'], $call['options']);
                $count += $this->saveCallResult($submission, $call, $result, $userId, 'sync');
            } catch (\Exception $e) {
                $this->failCall($submission, $call, $userId, $e->getMessage());
                $errors[] = $e->getMessage();
            }
        }
        if (!$count && $errors) {
            throw new \Exception($errors[0]);
        }
        return $count;
    }

    /**
     * Lưu kết quả 1 lần gọi (dùng chung cho gọi trực tiếp và Batch) + ghi usage
     */
    public function saveCallResult($submission, array $call, array $result, ?int $userId, string $mode): int
    {
        $answers = WritingPrompt::answersOf($result['data']);
        $count = $call['action'] === 'grade'
            ? $this->saveGrades($call['items'], $answers, $result['usage']['model'] ?? $call['options']['model'])
            : $this->saveUpgrades($call['items'], $answers);
        $this->usage->record($submission, $this->usageBase($submission, $call, $userId) + [
            'usage' => $result['usage'], 'mode' => $mode,
            // Nâng band không tính lượt (vẫn ghi token để theo dõi chi phí); chấm: 1 lượt / bài nộp / nội dung
            'billable' => $call['action'] === 'grade'
                && $this->usage->isBillable((int) $submission->id, $call['action'], $this->contentHash($submission, $call['action'])),
        ]);
        return $count;
    }

    public function failCall($submission, array $call, ?int $userId, string $error, string $mode = 'sync'): void
    {
        if ($call['action'] === 'grade') {
            $this->markProcessing($call['items'], 'error');
        }
        $this->usage->record($submission, $this->usageBase($submission, $call, $userId) + ['status' => 'error', 'error' => $error, 'mode' => $mode]);
    }

    private function usageBase($submission, array $call, ?int $userId): array
    {
        return ['billing_type' => 'text', 'action' => $call['action'], 'user_id' => $userId,
            'content_hash' => $this->contentHash($submission, $call['action']), 'model' => $call['options']['model'],
            'question_ids' => array_map(function ($it) {
                return $it->q->id;
            }, $call['items'])];
    }

    /**
     * Ghép câu hỏi + câu trả lời của bài nộp
     */
    public function loadItems($submission): array
    {
        $questions = u::query("SELECT * FROM hw_questions WHERE lesson_id = " . (int) $submission->lesson_id . "
            AND question_type <> 'section' ORDER BY sort_order, id");
        $answers = [];
        foreach (u::query("SELECT * FROM hw_answers WHERE submission_id = " . (int) $submission->id) as $a) {
            $answers[$a->question_id] = $a;
        }
        $items = [];
        foreach ($questions as $q) {
            if (isset($answers[$q->id]) && trim((string) $answers[$q->id]->answer_text) !== '') {
                $items[] = (object) ['q' => $q, 'a' => $answers[$q->id]];
            }
        }
        return $items;
    }

    /**
     * Phần cố định đứng đầu (được cache) → ảnh tranh chưa có mô tả → danh sách câu cần chấm
     */
    private function gradeParts(array $items): array
    {
        $parts = [['text' => WritingPrompt::STATIC_PROMPT]];
        $imageIndex = [];
        foreach ($items as $it) {
            $key = $it->q->image_key;
            if ($key && !$this->captionFor($it->q) && !isset($imageIndex[$key]) && is_file(public_path($key))) {
                $imageIndex[$key] = count($imageIndex);
                $parts[] = ['text' => '[IMG ' . $imageIndex[$key] . ']'];
                $parts[] = ['inline_data' => [
                    'mime_type' => preg_match('/\.png$/i', $key) ? 'image/png' : 'image/jpeg',
                    'data' => base64_encode(file_get_contents(public_path($key))),
                ]];
            }
        }
        $tasks = array_map(function ($it) use ($imageIndex) {
            return $this->gradeTask($it, $imageIndex);
        }, $items);
        $parts[] = ['text' => "CÁC CÂU CẦN CHẤM (JSON):\n" . json_encode($tasks, JSON_UNESCAPED_UNICODE)];
        return $parts;
    }

    private function gradeTask($it, array $imageIndex): array
    {
        $type = $it->q->question_type;
        $isPicture = $type === 'picture';
        $caption = $isPicture ? $this->captionFor($it->q) : null;
        return array_filter([
            'id' => (int) $it->q->id,
            'type' => $type,
            'max' => (int) $it->q->max_score,
            'image' => !$caption && isset($imageIndex[$it->q->image_key]) ? 'IMG ' . $imageIndex[$it->q->image_key] : null,
            'picture_description' => $caption,
            'keywords' => $it->q->keywords,
            'keyword_hint' => $this->keywordHint($it->q->keywords, $it->a->answer_text),
            'prompt' => $isPicture ? null : $it->q->prompt_text,
            'answer' => $isPicture ? $it->a->answer_text : WritingPrompt::numberSentences((string) $it->a->answer_text),
            'word_count' => $isPicture ? null : str_word_count((string) $it->a->answer_text),
        ], function ($v) {
            return $v !== null && $v !== '';
        });
    }

    private function upgradeParts(array $items): array
    {
        $tasks = array_map(function ($it) {
            return ['question_id' => (int) $it->q->id, 'type' => $it->q->question_type,
                'prompt' => $it->q->prompt_text, 'answer' => $it->a->answer_text];
        }, $items);
        return [['text' => WritingPrompt::UPGRADE_PROMPT], ['text' => "CÁC BÀI CẦN NÂNG BAND (JSON):\n" . json_encode($tasks, JSON_UNESCAPED_UNICODE)]];
    }

    /**
     * Mô tả tranh lưu sẵn trong rubric_json (B1) – theo caption_mode
     */
    public function captionFor($question): ?string
    {
        $mode = config('homework.ai.caption_mode');
        $meta = json_decode($question->rubric_json ?? '', true) ?: [];
        $caption = trim((string) ($meta['caption'] ?? ''));
        if ($mode === 'off' || $caption === '') {
            return null;
        }
        return $mode === 'any' || ($meta['caption_status'] ?? '') === 'approved' ? $caption : null;
    }

    public function modelFor(string $type): string
    {
        $cheap = config('homework.ai.model_picture');
        return $type === 'picture' && $cheap ? $cheap : $this->client->model();
    }

    /**
     * So khớp từ khoá theo gốc từ (found / maybe / missing) – tín hiệu mềm cho AI
     */
    public function keywordHint(?string $keywords, ?string $answer): ?array
    {
        if (!$keywords) {
            return null;
        }
        $tokens = preg_split('/[^a-z]+/', strtolower((string) $answer), -1, PREG_SPLIT_NO_EMPTY);
        $hint = [];
        foreach (array_filter(array_map('trim', explode('/', $keywords))) as $kw) {
            $words = preg_split('/[^a-z]+/', strtolower($kw), -1, PREG_SPLIT_NO_EMPTY);
            $found = 0;
            foreach ($words as $w) {
                $root = strlen($w) > 4 ? substr($w, 0, strlen($w) - 2) : $w;
                foreach ($tokens as $t) {
                    if ($t === $w || strpos($t, $root) === 0) {
                        $found++;
                        break;
                    }
                }
            }
            $hint[$kw] = $found === count($words) ? 'found' : ($found > 0 ? 'maybe' : 'missing');
        }
        return $hint;
    }

    private function saveGrades(array $items, array $results, string $model): int
    {
        $byId = [];
        foreach ($results as $r) {
            $r = isset($r['id']) ? WritingPrompt::expandResult($r) : $r;
            $byId[(int) ($r['question_id'] ?? 0)] = $r;
        }
        $count = 0;
        foreach ($items as $it) {
            $r = $byId[(int) $it->q->id] ?? null;
            if (!$r) {
                u::updateSimpleRow(['ai_status' => 'error'], ['id' => $it->a->id], 'hw_answers');
                continue;
            }
            $feedback = $this->buildFeedback($it, $r);
            u::updateSimpleRow([
                'ai_score' => $feedback['score'],
                'ai_feedback' => json_encode($feedback, JSON_UNESCAPED_UNICODE),
                'ai_status' => 'done',
                'ai_hash' => $this->answerHash($it),
                'ai_model' => $model,
                'ai_graded_at' => date('Y-m-d H:i:s'),
            ], ['id' => $it->a->id], 'hw_answers');
            $count++;
        }
        return $count;
    }

    /**
     * Chuẩn hoá điểm (kẹp trong thang) rồi áp luật giới hạn điểm
     */
    private function buildFeedback($it, array $r): array
    {
        $type = $it->q->question_type ?: 'text';
        $max = (int) $it->q->max_score;
        $raw = isset($r['score']) && is_numeric($r['score']) ? max(0, min($max, (int) round($r['score']))) : null;
        $feedback = [
            'max' => $max,
            'checks' => $r['checks'] ?? [],
            'errors' => array_slice($r['errors'] ?? [], 0, self::MAX_ERRORS[$type] ?? 8),
            'suggestion' => $r['suggestion'] ?? '',
            'comment_vi' => $r['comment_vi'] ?? '',
            'confidence' => isset($r['confidence']) ? (float) $r['confidence'] : null,
            'prompt_version' => config('homework.ai.prompt_version'),
        ];
        [$score, $applied] = $this->rules->apply($type, $raw, $feedback, (string) $it->a->answer_text);
        return ['score' => $score, 'ai_raw_score' => $raw, 'rules' => $applied] + $feedback;
    }

    private function saveUpgrades(array $items, array $results): int
    {
        $count = 0;
        foreach ($results as $r) {
            foreach ($items as $it) {
                if ((int) $it->q->id === (int) ($r['question_id'] ?? 0) && !empty($r['upgraded'])) {
                    u::updateSimpleRow(['ai_upgrade' => json_encode([
                        'upgraded' => $r['upgraded'],
                        'improvements_vi' => array_slice($r['improvements_vi'] ?? [], 0, 6),
                    ], JSON_UNESCAPED_UNICODE)], ['id' => $it->a->id], 'hw_answers');
                    $count++;
                }
            }
        }
        return $count;
    }

    /**
     * Mã bài làm 1 câu: đổi prompt / model / bài làm / mô tả tranh → được chấm lại
     */
    private function answerHash($it): string
    {
        return hash('sha256', config('homework.ai.prompt_version') . '|' . $this->modelFor((string) $it->q->question_type)
            . '|' . $it->a->answer_text . '|' . $this->captionFor($it->q));
    }

    /**
     * Mã nội dung của cả bài nộp – dùng để tính 1 lượt/bài
     */
    public function contentHash($submission, string $action): string
    {
        $rows = DB::select('SELECT question_id, answer_text FROM hw_answers WHERE submission_id = ? ORDER BY question_id', [$submission->id]);
        return hash('sha256', $action . '|' . json_encode($rows) . '|' . $submission->text_content);
    }
}
