<?php

namespace App\Services\Homework\Ai;

use App\Providers\UtilityServiceProvider as u;
use Illuminate\Support\Facades\Storage;

/**
 * AI gợi ý chấm Speaking (giai đoạn 1: chỉ Gemini, không đo phát âm khách quan).
 * Video học viên là bản quay màn hình khi làm video TEST (có tiếng câu hỏi + giọng học viên).
 */
class SpeakingAiGrader
{
    const PROMPT = <<<TXT
Bạn là giám khảo TOEIC Speaking giàu kinh nghiệm, nhận xét bài tập về nhà của học viên Việt Nam.
File đính kèm là bản ghi khi học viên làm 1 bài luyện TOEIC Speaking: có tiếng/chữ của câu hỏi trong video đề và GIỌNG HỌC VIÊN trả lời.

Cấu trúc TOEIC Speaking: Q1–2 đọc to đoạn văn; Q3–4 mô tả tranh; Q5–7 trả lời câu hỏi; Q8–10 trả lời dựa trên thông tin cho sẵn (lịch, bảng biểu); Q11 nêu quan điểm.
Bài tập về nhà có thể chỉ gồm một số câu/Part – chỉ chấm những câu thực sự có trong file.

Với MỖI câu học viên trả lời:
- Xác định số câu (Q1–Q11) dựa vào câu hỏi nghe/thấy trong file; mốc thời gian (giây) bắt đầu/kết thúc phần HỌC VIÊN nói.
- Chép lại lời học viên (transcript) – chỉ lời học viên, không chép câu hỏi.
- Chấm điểm thô ETS: Q1–10 thang 0–3, Q11 thang 0–5 (bỏ trống/không nói = 0).
- Nhận xét theo tiêu chí: phát âm (âm cuối/ending sound, trọng âm từ), ngữ điệu, độ trôi chảy, ngữ pháp, từ vựng, nội dung có đúng/đủ ý so với câu hỏi.
- Gợi ý 1 câu trả lời tốt hơn ngắn gọn dựa trên ý của học viên (không cần với Q1–2).
Lưu ý: đánh giá phát âm chỉ là gợi ý (không phải đo âm vị); ghi "confidence" thấp nếu âm thanh kém/khó nghe.

Viết nhận xét bằng tiếng Việt, ngắn gọn, giọng giáo viên thân thiện, theo phong cách:
"Part 1: Phát âm khá rõ ràng, có ending sound rõ… / Part 3: chú ý thêm về ngữ điệu…".

Trả về JSON:
{"duration_seconds":int,
 "questions":[{"q":int,"part":int,"start":int,"end":int,"transcript":"","score":int,"max":int,
   "criteria":{"pronunciation":"","intonation":"","fluency":"","grammar":"","vocabulary":"","content":""},
   "suggestion":"","comment_vi":"","confidence":0.0}],
 "parts":[{"part":int,"comment_vi":""}],
 "overall_vi":"nhận xét chung 2–4 câu","strengths":["..."],"improvements":["..."]}
TXT;

    private $client;
    private $usage;

    public function __construct(GeminiClient $client, AiUsageService $usage)
    {
        $this->client = $client;
        $this->usage = $usage;
    }

    public function contentHash($submission): string
    {
        return hash('sha256', 'speaking|' . config('homework.ai.prompt_version') . '|' . $submission->media_key);
    }

    /**
     * Đã có kết quả cho đúng file hiện tại chưa
     */
    public function isFresh($submission): bool
    {
        return $submission->ai_status === 'done' && $submission->ai_hash === $this->contentHash($submission);
    }

    public function markProcessing($submission): void
    {
        u::updateSimpleRow(['ai_status' => 'processing', 'ai_error' => null], ['id' => $submission->id], 'hw_submissions');
    }

    /**
     * Phân tích video/audio – chạy nền (có thể mất 30–120s)
     */
    public function analyze($submission, int $userId): void
    {
        $hash = $this->contentHash($submission);
        $base = ['billing_type' => 'video', 'action' => 'grade', 'content_hash' => $hash, 'user_id' => $userId, 'model' => $this->client->model()];
        $billable = $this->usage->isBillable((int) $submission->id, 'grade', $hash);
        $tmp = null;
        $file = null;
        try {
            $tmp = $this->downloadMedia($submission);
            $file = $this->client->uploadFile($tmp, $submission->media_mime ?: 'video/mp4', 'submission-' . $submission->id);
            $result = $this->client->generateJson([
                ['file_data' => ['mime_type' => $file['mime'], 'file_uri' => $file['uri']]],
                ['text' => self::PROMPT],
            ], ['media_resolution' => 'MEDIA_RESOLUTION_LOW', 'timeout' => 300]);

            $data = $this->normalize($result['data']);
            u::updateSimpleRow([
                'ai_status' => 'done', 'ai_hash' => $hash, 'ai_model' => $this->client->model(),
                'ai_feedback' => json_encode($data, JSON_UNESCAPED_UNICODE), 'ai_error' => null,
                'ai_total_score' => $data['raw_total'], 'ai_graded_at' => date('Y-m-d H:i:s'),
                'media_duration' => $data['duration_seconds'] ?: null,
            ], ['id' => $submission->id], 'hw_submissions');
            $this->usage->record($submission, $base + [
                'usage' => $result['usage'], 'billable' => $billable,
                'media_seconds' => $data['duration_seconds'], 'units' => $this->usage->videoUnits($data['duration_seconds']),
            ]);
        } catch (\Exception $e) {
            u::updateSimpleRow(['ai_status' => 'error', 'ai_error' => mb_substr($e->getMessage(), 0, 1000)], ['id' => $submission->id], 'hw_submissions');
            $this->usage->record($submission, $base + ['status' => 'error', 'error' => $e->getMessage()]);
        } finally {
            if ($file) {
                $this->client->deleteFile($file['name']);
            }
            if ($tmp && is_file($tmp)) {
                unlink($tmp);
            }
        }
    }

    /**
     * Tải file bài nộp từ R2 về file tạm (stream, không nạp vào RAM)
     */
    private function downloadMedia($submission): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'hwai_');
        $in = Storage::disk(config('homework.disk'))->readStream($submission->media_key);
        if (!$in) {
            throw new \Exception('Không đọc được file bài nộp trên R2');
        }
        $out = fopen($tmp, 'w');
        stream_copy_to_stream($in, $out);
        fclose($out);
        fclose($in);
        return $tmp;
    }

    /**
     * Kiểm tra & giới hạn điểm theo thang ETS, tính tổng điểm thô
     */
    private function normalize(array $data): array
    {
        $questions = [];
        foreach ($data['questions'] ?? [] as $q) {
            $no = (int) ($q['q'] ?? 0);
            $max = $no === 11 ? 5 : 3;
            $q['max'] = $max;
            $q['score'] = isset($q['score']) && is_numeric($q['score']) ? max(0, min($max, (int) round($q['score']))) : null;
            $q['start'] = max(0, (int) ($q['start'] ?? 0));
            $q['end'] = max($q['start'], (int) ($q['end'] ?? 0));
            $questions[] = $q;
        }
        usort($questions, function ($a, $b) {
            return ($a['q'] ?? 0) <=> ($b['q'] ?? 0) ?: $a['start'] <=> $b['start'];
        });
        $data['questions'] = $questions;
        $data['duration_seconds'] = max(0, (int) ($data['duration_seconds'] ?? 0));
        $data['raw_total'] = array_sum(array_map(function ($q) {
            return (int) $q['score'];
        }, $questions));
        $data['raw_max'] = array_sum(array_column($questions, 'max'));
        return $data;
    }
}
