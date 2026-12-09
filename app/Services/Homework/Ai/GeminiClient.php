<?php

namespace App\Services\Homework\Ai;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Http;

/**
 * Client Gemini cho chấm bài: gửi nhiều phần (text / ảnh inline / file đã upload), trả JSON + usage chi tiết.
 * API key, URL lấy từ config/ai.php; model lấy từ config/homework.php (ai.model).
 */
class GeminiClient
{
    private $apiKey;
    private $apiUrl;
    private $model;

    public function __construct()
    {
        $this->apiKey = config('ai.gemini.api_key');
        $this->apiUrl = rtrim(config('ai.gemini.api_url'), '/');
        $this->model = config('homework.ai.model');
    }

    public function model(): string
    {
        return $this->model;
    }

    /**
     * Gọi generateContent, yêu cầu JSON. Thử lại tối đa 3 lần khi JSON hỏng / lỗi tạm thời.
     * @return array ['data' => array, 'usage' => array]
     */
    public function generateJson(array $parts, array $options = []): array
    {
        $last = null;
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                return $this->generateOnce($parts, $options);
            } catch (\Exception $e) {
                $last = $e;
                $retryable = preg_match('/JSON|429|500|502|503|504|timed out/i', $e->getMessage());
                if (!$retryable) {
                    break;
                }
                sleep($attempt * 2);
            }
        }
        throw $last;
    }

    private function generateOnce(array $parts, array $options): array
    {
        $config = [
            'temperature' => $options['temperature'] ?? 0.2,
            'maxOutputTokens' => $options['max_tokens'] ?? 16384,
            'responseMimeType' => 'application/json',
        ];
        // Model 2.5 hỗ trợ giới hạn "thinking" để giảm token đầu ra
        if (strpos($this->model, '2.5') !== false) {
            $config['thinkingConfig'] = ['thinkingBudget' => (int) config('homework.ai.thinking_budget')];
        }
        if (!empty($options['media_resolution'])) {
            $config['mediaResolution'] = $options['media_resolution'];
        }

        $res = Http::timeout($options['timeout'] ?? 180)
            ->withHeaders(['x-goog-api-key' => $this->apiKey])
            ->post("{$this->apiUrl}/models/{$this->model}:generateContent", [
                'contents' => [['role' => 'user', 'parts' => $parts]],
                'generationConfig' => $config,
            ]);
        if (!$res->successful()) {
            throw new \Exception('Gemini ' . $res->status() . ': ' . mb_substr($res->body(), 0, 400));
        }
        $json = $res->json();
        $text = '';
        foreach ($json['candidates'][0]['content']['parts'] ?? [] as $p) {
            $text .= $p['text'] ?? '';
        }
        $text = preg_replace('/^```(?:json)?\s*|\s*```$/', '', trim($text));
        $data = json_decode($text, true, 512, JSON_INVALID_UTF8_SUBSTITUTE);
        if (!is_array($data)) {
            $finish = $json['candidates'][0]['finishReason'] ?? '';
            throw new \Exception('Gemini trả JSON không hợp lệ (finish=' . $finish . ')');
        }
        return ['data' => $data, 'usage' => $this->usage($json['usageMetadata'] ?? [])];
    }

    /**
     * Tách token theo loại để tính chi phí (audio đắt hơn text/ảnh/video)
     */
    private function usage(array $meta): array
    {
        $audio = 0;
        foreach ($meta['promptTokensDetails'] ?? [] as $d) {
            if (($d['modality'] ?? '') === 'AUDIO') {
                $audio += (int) ($d['tokenCount'] ?? 0);
            }
        }
        $prompt = (int) ($meta['promptTokenCount'] ?? 0);
        return [
            'input_tokens' => $prompt - $audio,
            'audio_tokens' => $audio,
            'output_tokens' => (int) ($meta['candidatesTokenCount'] ?? 0) + (int) ($meta['thoughtsTokenCount'] ?? 0),
        ];
    }

    /**
     * Upload file (video/audio) lên Gemini File API (resumable), chờ xử lý xong, trả ['name','uri','mime']
     */
    public function uploadFile(string $path, string $mime, string $displayName): array
    {
        $uploadBase = str_replace('/v1beta', '/upload/v1beta', $this->apiUrl);
        $start = Http::timeout(60)->withHeaders([
            'x-goog-api-key' => $this->apiKey,
            'X-Goog-Upload-Protocol' => 'resumable',
            'X-Goog-Upload-Command' => 'start',
            'X-Goog-Upload-Header-Content-Length' => (string) filesize($path),
            'X-Goog-Upload-Header-Content-Type' => $mime,
        ])->post("{$uploadBase}/files", ['file' => ['display_name' => $displayName]]);
        $uploadUrl = $start->header('X-Goog-Upload-URL');
        if (!$uploadUrl) {
            throw new \Exception('Không khởi tạo được upload lên Gemini: ' . mb_substr($start->body(), 0, 300));
        }

        // Upload dạng stream để không nạp cả file vào RAM
        $res = (new Client(['timeout' => 600]))->post($uploadUrl, [
            'headers' => [
                'Content-Length' => (string) filesize($path),
                'X-Goog-Upload-Offset' => '0',
                'X-Goog-Upload-Command' => 'upload, finalize',
            ],
            'body' => fopen($path, 'r'),
        ]);
        $file = json_decode((string) $res->getBody(), true)['file'] ?? null;
        if (!$file) {
            throw new \Exception('Upload lên Gemini thất bại');
        }
        return $this->waitActive($file);
    }

    private function waitActive(array $file): array
    {
        for ($i = 0; $i < 60 && ($file['state'] ?? '') === 'PROCESSING'; $i++) {
            sleep(3);
            $file = Http::timeout(30)->withHeaders(['x-goog-api-key' => $this->apiKey])
                ->get("{$this->apiUrl}/{$file['name']}")->json();
        }
        if (($file['state'] ?? '') !== 'ACTIVE') {
            throw new \Exception('Gemini chưa xử lý xong file (state=' . ($file['state'] ?? '?') . ')');
        }
        return ['name' => $file['name'], 'uri' => $file['uri'], 'mime' => $file['mimeType']];
    }

    public function deleteFile(string $name): void
    {
        try {
            Http::timeout(30)->withHeaders(['x-goog-api-key' => $this->apiKey])->delete("{$this->apiUrl}/{$name}");
        } catch (\Exception $e) {
            // File tự xoá sau 48h nên bỏ qua lỗi
        }
    }
}
