<?php

namespace App\Console\Commands;

use App\Services\Homework\Ai\WritingBatchService;
use Illuminate\Console\Command;

/**
 * Chấm sẵn ban đêm (Gemini Batch API):
 *  php artisan homework:ai-batch submit   – gom bài Writing đã nộp, tạo lô (cron 22:00)
 *  php artisan homework:ai-batch collect  – lấy kết quả lô đã xong (cron mỗi 30 phút)
 * Chỉ chạy khi HOMEWORK_AI_BATCH=true.
 */
class HomeworkAiBatch extends Command
{
    protected $signature = 'homework:ai-batch {action : submit|collect}';

    protected $description = 'Chấm sẵn bài Writing ban đêm bằng Gemini Batch API';

    public function handle(WritingBatchService $batch)
    {
        if (!config('homework.ai.batch_enabled')) {
            $this->warn('Chưa bật chấm sẵn ban đêm (HOMEWORK_AI_BATCH=false)');
            return 0;
        }
        if ($this->argument('action') === 'submit') {
            $r = $batch->submit();
            $this->info("Đã gửi {$r['requests']} yêu cầu ({$r['submissions']} bài) trong {$r['batches']} lô");
            return 0;
        }
        $r = $batch->collect();
        $this->info("Kiểm tra {$r['checked']} lô, xong {$r['done']} lô, lưu {$r['saved']} câu");
        return 0;
    }
}
