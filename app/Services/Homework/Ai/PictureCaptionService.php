<?php

namespace App\Services\Homework\Ai;

use App\Providers\UtilityServiceProvider as u;

/**
 * Mô tả tranh lưu sẵn cho câu tả tranh (B1): tạo 1 lần bằng AI, giáo viên duyệt/sửa,
 * sau đó mọi lần chấm gửi mô tả (~80 token) thay cho ảnh (~400 token/ảnh).
 * Lưu trong hw_questions.rubric_json: caption, caption_status (draft|approved), caption_by, caption_at.
 */
class PictureCaptionService
{
    const PROMPT = "Mô tả KHÁCH QUAN bức tranh này bằng tiếng Anh trong 2–4 câu ngắn để giám khảo TOEIC Writing dùng chấm câu tả tranh: "
        . "ai/vật gì, số lượng, đang làm gì, ở đâu, chi tiết nổi bật liên quan tới các từ khoá. Không suy đoán cảm xúc hay điều không thấy rõ.\n"
        . 'Trả về JSON: {"caption":"..."}';

    private $client;

    public function __construct(GeminiClient $client)
    {
        $this->client = $client;
    }

    /**
     * Gọi AI tạo mô tả (chưa lưu). Trả ['caption' => string, 'usage' => array]
     */
    public function generate($question): array
    {
        $key = $question->image_key;
        if (!$key || !is_file(public_path($key))) {
            throw new \Exception('Câu hỏi không có ảnh tranh trên server');
        }
        $parts = [
            ['inline_data' => [
                'mime_type' => preg_match('/\.png$/i', $key) ? 'image/png' : 'image/jpeg',
                'data' => base64_encode(file_get_contents(public_path($key))),
            ]],
            ['text' => self::PROMPT . ($question->keywords ? "\nTừ khoá của câu: " . $question->keywords : '')],
        ];
        $result = $this->client->generateJson($parts, ['max_tokens' => 1024, 'thinking_budget' => 0]);
        $caption = trim((string) ($result['data']['caption'] ?? ''));
        if ($caption === '') {
            throw new \Exception('AI không trả về mô tả tranh');
        }
        return ['caption' => $caption, 'usage' => $result['usage']];
    }

    /**
     * Lưu mô tả vào rubric_json (giữ nguyên title/hint)
     */
    public function save(int $questionId, string $caption, string $status, ?int $userId): array
    {
        $q = u::first("SELECT id, rubric_json FROM hw_questions WHERE id = $questionId");
        if (!$q) {
            throw new \Exception('Không tìm thấy câu hỏi');
        }
        $meta = json_decode($q->rubric_json ?? '', true) ?: [];
        $meta['caption'] = trim($caption);
        $meta['caption_status'] = $status === 'approved' ? 'approved' : 'draft';
        $meta['caption_by'] = $userId;
        $meta['caption_at'] = date('Y-m-d H:i:s');
        u::updateSimpleRow([
            'rubric_json' => json_encode($meta, JSON_UNESCAPED_UNICODE),
            'updated_at' => date('Y-m-d H:i:s'),
        ], ['id' => $questionId], 'hw_questions');
        return $meta;
    }
}
