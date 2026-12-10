<?php

namespace App\Console\Commands;

use App\Services\Homework\Ai\GeminiClient;
use Illuminate\Console\Command;

/**
 * Kiểm tra cấu hình AI chấm bài: key Gemini, model, quyền upload file (không in key ra màn hình)
 */
class HomeworkAiCheck extends Command
{
    protected $signature = 'homework:ai-check';

    protected $description = 'Kiểm tra key/model Gemini dùng cho AI chấm bài';

    public function handle(GeminiClient $client)
    {
        $key = (string) config('homework.ai.api_key');
        $this->line('API URL : ' . config('homework.ai.api_url'));
        $this->line('Model   : ' . $client->model());
        $this->line('API key : ' . ($key ? substr($key, 0, 4) . '…' . substr($key, -4) . ' (' . strlen($key) . ' ký tự)' : 'CHƯA CẤU HÌNH'));

        try {
            $r = $client->generateJson([['text' => 'Trả về JSON {"ok": true}']], ['max_tokens' => 50, 'timeout' => 30]);
            $this->info('✓ Gọi model OK: ' . json_encode($r['data']));
        } catch (\Exception $e) {
            $this->error('✗ Gọi model lỗi: ' . $e->getMessage());
            return 1;
        }

        $tmp = tempnam(sys_get_temp_dir(), 'hwchk_');
        file_put_contents($tmp, 'test upload');
        try {
            $file = $client->uploadFile($tmp, 'text/plain', 'homework-ai-check');
            $client->deleteFile($file['name']);
            $this->info('✓ Upload file (File API) OK');
        } catch (\Exception $e) {
            $this->error('✗ Upload file lỗi: ' . $e->getMessage());
            return 1;
        } finally {
            unlink($tmp);
        }
        return 0;
    }
}
