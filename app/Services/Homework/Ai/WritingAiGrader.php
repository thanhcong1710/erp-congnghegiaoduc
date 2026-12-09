<?php

namespace App\Services\Homework\Ai;

use App\Providers\UtilityServiceProvider as u;
use Illuminate\Support\Facades\DB;

/**
 * AI gợi ý chấm Writing theo từng câu (tranh / email / luận) + nâng band.
 * Điểm thô theo thang ETS của từng câu, code cứng kiểm tra & giới hạn điểm.
 */
class WritingAiGrader
{
    const RUBRIC = <<<TXT
Bạn là giám khảo TOEIC Writing giàu kinh nghiệm, chấm bài tập về nhà của học viên Việt Nam.
Chấm theo thang điểm thô của ETS cho TỪNG câu, nghiêm khắc và nhất quán (cùng bài phải ra cùng điểm).

THANG ĐIỂM:
- picture (viết 1 câu theo tranh với 2 từ khoá), 0–3:
  3 = 1 câu, không lỗi ngữ pháp, dùng đủ 2 từ khoá (được đổi dạng từ hợp lý), đúng nội dung tranh.
  2 = có lỗi ngữ pháp nhưng không làm sai nghĩa; đủ 2 từ khoá; đúng tranh.
  1 = lỗi làm sai/khó hiểu nghĩa, HOẶC thiếu ít nhất 1 từ khoá, HOẶC không khớp tranh.
  0 = bỏ trống, không phải tiếng Anh, hoặc không liên quan.
- email (trả lời email theo Directions), 0–4:
  4 = làm đủ mọi yêu cầu trong Directions, câu đa dạng, từ vựng phù hợp, bố cục rõ (chào/nội dung/kết), rất ít lỗi.
  3 = đủ yêu cầu nhưng có chỗ chưa rõ, hoặc lỗi ngữ pháp/từ vựng nhỏ lặp lại.
  2 = thiếu 1 yêu cầu, HOẶC tổ chức yếu, HOẶC lỗi làm khó hiểu.
  1 = thiếu ≥ 2 yêu cầu hoặc rất khó hiểu.  0 = bỏ trống/lạc đề.
- essay (luận nêu quan điểm, TOEIC Q8), 0–5:
  5 = quan điểm rõ, lý do + ví dụ thuyết phục, bố cục mạch lạc, đa dạng cấu trúc, rất ít lỗi.
  4 = khá tốt, một số chỗ phát triển ý chưa đủ hoặc lỗi nhỏ.
  3 = có quan điểm nhưng phát triển hạn chế, lỗi ảnh hưởng độ rõ ràng.
  2 = phát triển rất ít, tổ chức yếu, nhiều lỗi.  1 = rời rạc, khó hiểu.  0 = bỏ trống/lạc đề.
- text (dạng khác): chấm theo yêu cầu trong đề, thang 0–max_score.
- Nếu đề yêu cầu viết BẰNG TIẾNG VIỆT: score = null, chỉ nhận xét bố cục và cách triển khai ý.

QUY TẮC:
- "keyword_hint" là kết quả code so khớp từ khoá (found / maybe / missing) – chỉ để tham khảo, bạn tự xác nhận (đổi dạng từ như stand→standing, scissor→scissors là hợp lệ).
- Mỗi lỗi ghi: câu/cụm gốc → bản sửa → giải thích ngắn bằng tiếng Việt. Tối đa 5 lỗi quan trọng nhất mỗi câu.
- "suggestion": 1 phiên bản đúng/tốt hơn của chính bài học viên (giữ ý), với email/essay chỉ viết lại đoạn cần sửa nhất.
- Câu tranh mà "image" = null (không có ảnh): KHÔNG đoán nội dung tranh, đặt matches_picture = null, chỉ chấm ngữ pháp + từ khoá, và gợi ý không thêm chi tiết bịa.
- "comment_vi": 1–2 câu nhận xét tiếng Việt, giọng giáo viên thân thiện, cụ thể, LUÔN xưng hô "em" với học viên.
- "confidence": 0–1, mức chắc chắn về điểm (thấp nếu bài mơ hồ/khó đánh giá).
TXT;

    private $client;
    private $usage;

    public function __construct(GeminiClient $client, AiUsageService $usage)
    {
        $this->client = $client;
        $this->usage = $usage;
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
                ? ($it->a->ai_status === 'done' && $it->a->ai_hash === $this->answerHash($it->a))
                : !empty($it->a->ai_upgrade);
            if ($force || !$done) {
                $items[] = $it;
            }
        }
        return $items;
    }

    /**
     * Chấm các câu được chọn (đồng bộ). Trả số câu đã chấm.
     */
    public function grade($submission, array $items, int $userId): int
    {
        return $this->run($submission, $items, $userId, 'grade');
    }

    public function upgrade($submission, array $items, int $userId): int
    {
        return $this->run($submission, $items, $userId, 'upgrade_band');
    }

    public function markProcessing(array $items): void
    {
        foreach ($items as $it) {
            u::updateSimpleRow(['ai_status' => 'processing'], ['id' => $it->a->id], 'hw_answers');
        }
    }

    private function run($submission, array $items, int $userId, string $action): int
    {
        if (!$items) {
            return 0;
        }
        $hash = $this->contentHash($submission, $action);
        $billable = $this->usage->isBillable((int) $submission->id, $action, $hash);
        $base = ['billing_type' => 'text', 'action' => $action, 'content_hash' => $hash, 'user_id' => $userId,
            'model' => $this->client->model(), 'question_ids' => array_map(function ($it) {
                return $it->q->id;
            }, $items)];
        try {
            $parts = $this->buildParts($items, $action);
            $result = $this->client->generateJson($parts);
            $count = $action === 'grade'
                ? $this->saveGrades($items, $result['data']['answers'] ?? [])
                : $this->saveUpgrades($items, $result['data']['answers'] ?? []);
            $this->usage->record($submission, $base + ['usage' => $result['usage'], 'billable' => $billable]);
            return $count;
        } catch (\Exception $e) {
            foreach ($items as $it) {
                if ($action === 'grade') {
                    u::updateSimpleRow(['ai_status' => 'error'], ['id' => $it->a->id], 'hw_answers');
                }
            }
            $this->usage->record($submission, $base + ['status' => 'error', 'error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Ghép câu hỏi + câu trả lời của bài nộp
     */
    private function loadItems($submission): array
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

    private function buildParts(array $items, string $action): array
    {
        $parts = [['text' => $action === 'grade' ? self::RUBRIC : $this->upgradeInstruction()]];
        // Ảnh tranh: mỗi ảnh gửi 1 lần, câu hỏi tham chiếu theo IMG k
        $imageIndex = [];
        foreach ($items as $it) {
            $key = $it->q->image_key;
            if ($key && !isset($imageIndex[$key]) && is_file(public_path($key))) {
                $imageIndex[$key] = count($imageIndex);
                $parts[] = ['text' => '[IMG ' . $imageIndex[$key] . ']'];
                $parts[] = ['inline_data' => [
                    'mime_type' => preg_match('/\.png$/i', $key) ? 'image/png' : 'image/jpeg',
                    'data' => base64_encode(file_get_contents(public_path($key))),
                ]];
            }
        }
        $tasks = array_map(function ($it) use ($imageIndex) {
            return [
                'question_id' => (int) $it->q->id,
                'type' => $it->q->question_type,
                'max_score' => (int) $it->q->max_score,
                'image' => isset($imageIndex[$it->q->image_key]) ? 'IMG ' . $imageIndex[$it->q->image_key] : null,
                'keywords' => $it->q->keywords,
                'keyword_hint' => $this->keywordHint($it->q->keywords, $it->a->answer_text),
                'prompt' => $it->q->question_type === 'picture' ? null : $it->q->prompt_text,
                'answer' => $it->a->answer_text,
                'word_count' => str_word_count((string) $it->a->answer_text),
            ];
        }, $items);
        $parts[] = ['text' => "CÁC CÂU CẦN XỬ LÝ (JSON):\n" . json_encode($tasks, JSON_UNESCAPED_UNICODE) . "\n\n" . $this->outputSpec($action)];
        return $parts;
    }

    private function outputSpec(string $action): string
    {
        if ($action === 'grade') {
            return 'Trả về JSON: {"answers":[{"question_id":int,"score":int|null,"checks":{"keywords_used":bool|null,'
                . '"keyword_form_ok":bool|null,"matches_picture":bool|null,"task_completed":bool|null},'
                . '"errors":[{"original":"","fix":"","explain_vi":""}],"suggestion":"","comment_vi":"","confidence":0.0}]}'
                . ' – đủ mọi question_id ở trên.';
        }
        return 'Trả về JSON: {"answers":[{"question_id":int,"upgraded":"bài viết lại","improvements_vi":["điểm nâng cấp 1","..."]}]}';
    }

    private function upgradeInstruction(): string
    {
        return "Bạn là giáo viên TOEIC Writing. Với mỗi bài làm dưới đây, hãy VIẾT LẠI chính bài của học viên lên mức điểm cao hơn 1 bậc "
            . "(giữ nguyên ý và bố cục của học viên, nâng cấp từ vựng, cấu trúc câu, liên kết; đáp ứng đủ yêu cầu của đề). "
            . "Không viết quá dài so với bài gốc (tối đa +40% số từ). Kèm 3–5 gạch đầu dòng tiếng Việt giải thích điểm đã nâng cấp.";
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

    private function saveGrades(array $items, array $results): int
    {
        $byId = [];
        foreach ($results as $r) {
            $byId[(int) ($r['question_id'] ?? 0)] = $r;
        }
        $count = 0;
        foreach ($items as $it) {
            $r = $byId[(int) $it->q->id] ?? null;
            if (!$r) {
                u::updateSimpleRow(['ai_status' => 'error'], ['id' => $it->a->id], 'hw_answers');
                continue;
            }
            $max = (int) $it->q->max_score;
            $score = isset($r['score']) && is_numeric($r['score']) ? max(0, min($max, (int) round($r['score']))) : null;
            $feedback = [
                'score' => $score, 'max' => $max,
                'checks' => $r['checks'] ?? [],
                'errors' => array_slice($r['errors'] ?? [], 0, 5),
                'suggestion' => $r['suggestion'] ?? '',
                'comment_vi' => $r['comment_vi'] ?? '',
                'confidence' => isset($r['confidence']) ? (float) $r['confidence'] : null,
            ];
            u::updateSimpleRow([
                'ai_score' => $score,
                'ai_feedback' => json_encode($feedback, JSON_UNESCAPED_UNICODE),
                'ai_status' => 'done',
                'ai_hash' => $this->answerHash($it->a),
                'ai_model' => $this->client->model(),
                'ai_graded_at' => date('Y-m-d H:i:s'),
            ], ['id' => $it->a->id], 'hw_answers');
            $count++;
        }
        return $count;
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

    private function answerHash($answer): string
    {
        return hash('sha256', config('homework.ai.prompt_version') . '|' . $this->client->model() . '|' . $answer->answer_text);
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
