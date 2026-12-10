<?php

namespace App\Console\Commands;

use App\Services\Homework\Ai\PictureCaptionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Tạo mô tả tranh (bản nháp) cho các câu tả tranh chưa có mô tả – giáo viên duyệt trên trang Giáo trình.
 * php artisan homework:picture-captions [--curriculum=] [--lesson=] [--force] [--dry-run]
 */
class HomeworkPictureCaptions extends Command
{
    protected $signature = 'homework:picture-captions {--curriculum=} {--lesson=} {--force : Tạo lại cả câu đã có mô tả (trừ bản đã duyệt)} {--dry-run}';

    protected $description = 'AI tạo mô tả tranh (nháp) cho câu tả tranh để chấm không cần gửi ảnh';

    public function handle(PictureCaptionService $captions)
    {
        $questions = $this->questions();
        $this->info('Số câu cần tạo mô tả: ' . count($questions));
        if ($this->option('dry-run') || !$questions) {
            return 0;
        }
        $tokens = ['in' => 0, 'out' => 0];
        $bar = $this->output->createProgressBar(count($questions));
        foreach ($questions as $q) {
            try {
                $r = $captions->generate($q);
                $captions->save((int) $q->id, $r['caption'], 'draft', null);
                $tokens['in'] += $r['usage']['input_tokens'];
                $tokens['out'] += $r['usage']['output_tokens'];
            } catch (\Exception $e) {
                $this->newLine();
                $this->error("Câu #{$q->id}: " . $e->getMessage());
            }
            $bar->advance();
        }
        $bar->finish();
        $this->newLine();
        $this->info("Xong. Token vào {$tokens['in']}, token ra {$tokens['out']}. Vào Giáo trình → câu hỏi để duyệt mô tả.");
        return 0;
    }

    private function questions(): array
    {
        $sql = "SELECT q.* FROM hw_questions q JOIN hw_lessons l ON l.id = q.lesson_id
            WHERE q.question_type = 'picture' AND q.image_key IS NOT NULL AND q.image_key <> ''";
        $bind = [];
        foreach (['curriculum' => 'l.curriculum_id', 'lesson' => 'q.lesson_id'] as $opt => $col) {
            if ($this->option($opt)) {
                $sql .= " AND $col = ?";
                $bind[] = (int) $this->option($opt);
            }
        }
        $force = (bool) $this->option('force');
        return array_values(array_filter(DB::select($sql . ' ORDER BY q.lesson_id, q.sort_order', $bind), function ($q) use ($force) {
            $meta = json_decode($q->rubric_json ?? '', true) ?: [];
            if (($meta['caption_status'] ?? '') === 'approved') {
                return false; // không ghi đè bản giáo viên đã duyệt
            }
            return $force || empty($meta['caption']);
        }));
    }
}
