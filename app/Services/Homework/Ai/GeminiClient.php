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
    private $httpProxy;

    public function __construct()
    {
        $this->apiKey = config('homework.ai.api_key');
        $this->apiUrl = rtrim(config('homework.ai.api_url'), '/');
        $this->model = config('homework.ai.model');
        $this->httpProxy = config('homework.ai.http_proxy');
    }

    /**
     * HTTP client có key + proxy (nếu cấu hình)
     */
    private function http(int $timeout, array $headers = [])
    {
        if (!$this->apiKey) {
            throw new \Exception('Chưa cấu hình HOMEWORK_AI_API_KEY (Gemini) trên server');
        }
        $http = Http::timeout($timeout)->withHeaders(['x-goog-api-key' => $this->apiKey] + $headers);
        return $this->httpProxy ? $http->withOptions(['proxy' => $this->httpProxy]) : $http;
    }

    /**
     * Rút gọn lỗi Google thành 1 dòng dễ đọc (không lộ chi tiết dài)
     */
    private function apiError(string $prefix, $res): \Exception
    {
        $msg = $res->json()['error']['message'] ?? mb_substr($res->body(), 0, 200);
        if (stripos($msg, 'API key not valid') !== false) {
            $msg = 'API key Gemini không hợp lệ – kiểm tra HOMEWORK_AI_API_KEY trong .env rồi chạy config:clear';
        }
        return new \Exception($prefix . ' (' . $res->status() . '): ' . $msg);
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
        $model = $options['model'] ?? $this->model;
        $res = $this->http($options['timeout'] ?? 180)
            ->post("{$this->apiUrl}/models/{$model}:generateContent", $this->requestBody($parts, $options));
        if (!$res->successful()) {
            throw $this->apiError('Gemini', $res);
        }
        return $this->parseResponse($res->json(), $model);
    }

    /**
     * Body generateContent (dùng chung cho gọi trực tiếp và Batch API)
     * options: model, temperature, max_tokens, thinking_budget, media_resolution
     */
    public function requestBody(array $parts, array $options = []): array
    {
        $model = $options['model'] ?? $this->model;
        $config = [
            'temperature' => $options['temperature'] ?? 0.2,
            'maxOutputTokens' => $options['max_tokens'] ?? 16384,
            'responseMimeType' => 'application/json',
        ];
        // Giới hạn "thinking" để giảm token đầu ra: dòng 2.5 dùng thinkingBudget, dòng 3.x dùng thinkingLevel
        $budget = (int) ($options['thinking_budget'] ?? config('homework.ai.thinking_budget'));
        if (strpos($model, '2.5') !== false) {
            $config['thinkingConfig'] = ['thinkingBudget' => $budget];
        } elseif (preg_match('/gemini-3/', $model)) {
            $config['thinkingConfig'] = ['thinkingLevel' => $budget > 0 ? 'low' : 'minimal'];
        }
        if (!empty($options['media_resolution'])) {
            $config['mediaResolution'] = $options['media_resolution'];
        }
        // Structured output: ép Gemini trả đúng schema (tránh JSON hỏng / sai cấu trúc)
        if (!empty($options['schema'])) {
            $config['responseSchema'] = $options['schema'];
        }
        return ['contents' => [['role' => 'user', 'parts' => $parts]], 'generationConfig' => $config];
    }

    /**
     * Đọc JSON trả lời + usage từ 1 response generateContent
     */
    public function parseResponse(array $json, string $model): array
    {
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
        return ['data' => $data, 'usage' => $this->usage($json['usageMetadata'] ?? []) + ['model' => $model]];
    }

    /**
     * Tách token theo loại để tính chi phí (audio đắt hơn text/ảnh/video; token cache được giảm giá)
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
            'cached_tokens' => (int) ($meta['cachedContentTokenCount'] ?? 0),
            'output_tokens' => (int) ($meta['candidatesTokenCount'] ?? 0) + (int) ($meta['thoughtsTokenCount'] ?? 0),
        ];
    }

    /**
     * Tạo lô Batch API (inline). $requests: [['key' => '...', 'request' => requestBody()]]
     * Trả tên lô dạng "batches/xxx".
     */
    public function createBatch(string $model, array $requests, string $displayName): string
    {
        $res = $this->http(120)->post("{$this->apiUrl}/models/{$model}:batchGenerateContent", [
            'batch' => [
                'display_name' => $displayName,
                'input_config' => ['requests' => ['requests' => array_map(function ($r) {
                    return ['request' => $r['request'], 'metadata' => ['key' => $r['key']]];
                }, $requests)]],
            ],
        ]);
        if (!$res->successful() || empty($res->json()['name'])) {
            throw $this->apiError('Không tạo được lô Batch', $res);
        }
        return $res->json()['name'];
    }

    /**
     * Trạng thái lô: ['state' => pending|done|failed, 'responses' => [key => response|['error'=>..]]]
     */
    public function getBatch(string $name): array
    {
        $res = $this->http(60)->get("{$this->apiUrl}/{$name}");
        if (!$res->successful()) {
            throw $this->apiError('Không đọc được lô Batch', $res);
        }
        $json = $res->json();
        $state = strtoupper((string) ($json['metadata']['state'] ?? $json['state'] ?? ''));
        if (preg_match('/FAILED|CANCELLED|EXPIRED/', $state)) {
            return ['state' => 'failed', 'responses' => [], 'error' => $state];
        }
        if (strpos($state, 'SUCCEEDED') === false) {
            return ['state' => 'pending', 'responses' => []];
        }
        return ['state' => 'done', 'responses' => $this->batchResponses($json)];
    }

    /**
     * Lấy danh sách kết quả inline (API có vài dạng lồng nhau – thử lần lượt)
     */
    private function batchResponses(array $json): array
    {
        $list = $json['response']['inlinedResponses']['inlinedResponses']
            ?? $json['response']['inlinedResponses']
            ?? $json['metadata']['output']['inlinedResponses']['inlinedResponses']
            ?? $json['output']['inlinedResponses']['inlinedResponses']
            ?? [];
        $out = [];
        foreach ($list as $item) {
            $key = $item['metadata']['key'] ?? null;
            if ($key !== null) {
                $out[$key] = $item['response'] ?? ['error' => $item['error'] ?? 'Không có kết quả'];
            }
        }
        return $out;
    }

    /**
     * Upload file (video/audio) lên Gemini File API (resumable), chờ xử lý xong, trả ['name','uri','mime']
     */
    public function uploadFile(string $path, string $mime, string $displayName): array
    {
        $uploadBase = str_replace('/v1beta', '/upload/v1beta', $this->apiUrl);
        $start = $this->http(60, [
            'X-Goog-Upload-Protocol' => 'resumable',
            'X-Goog-Upload-Command' => 'start',
            'X-Goog-Upload-Header-Content-Length' => (string) filesize($path),
            'X-Goog-Upload-Header-Content-Type' => $mime,
        ])->post("{$uploadBase}/files", ['file' => ['display_name' => $displayName]]);
        $uploadUrl = $start->header('X-Goog-Upload-URL');
        if (!$uploadUrl) {
            throw $this->apiError('Không khởi tạo được upload lên Gemini', $start);
        }

        // Upload dạng stream để không nạp cả file vào RAM
        $res = (new Client(['timeout' => 600] + ($this->httpProxy ? ['proxy' => $this->httpProxy] : [])))->post($uploadUrl, [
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
            $file = $this->http(30)->get("{$this->apiUrl}/{$file['name']}")->json();
        }
        if (($file['state'] ?? '') !== 'ACTIVE') {
            throw new \Exception('Gemini chưa xử lý xong file (state=' . ($file['state'] ?? '?') . ')');
        }
        return ['name' => $file['name'], 'uri' => $file['uri'], 'mime' => $file['mimeType']];
    }

    public function deleteFile(string $name): void
    {
        try {
            $this->http(30)->delete("{$this->apiUrl}/{$name}");
        } catch (\Exception $e) {
            // File tự xoá sau 48h nên bỏ qua lỗi
        }
    }
}
