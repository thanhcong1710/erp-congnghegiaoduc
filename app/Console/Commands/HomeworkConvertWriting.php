<?php

namespace App\Console\Commands;

use App\Providers\UtilityServiceProvider as u;
use App\Services\Homework\WritingDocConverter;
use Illuminate\Console\Command;

/**
 * Chuyển đề Writing (Google Docs) thành câu hỏi làm trực tiếp trên web.
 *  --dry-run : chỉ gọi AI, lưu JSON vào database/data/homework_writing/ để xem trước (không ghi DB)
 *  --from-json : dùng JSON đã xem trước (không gọi AI lại) để tải ảnh + ghi DB
 */
class HomeworkConvertWriting extends Command
{
    protected $signature = 'homework:convert-writing
        {--lesson=* : Số buổi (lesson_no), bỏ trống = tất cả}
        {--dry-run : Chỉ xuất JSON để xem trước}
        {--from-json : Ghi DB từ JSON đã xuất trước đó}';

    protected $description = 'Chuyển đề Writing từ Google Docs thành câu hỏi trên web (AI dựng cấu trúc)';

    public function handle(WritingDocConverter $converter)
    {
        $curriculum = u::first("SELECT id FROM hw_curriculums WHERE product_id = " . (int) config('homework.products.writing') . " AND status > 0 ORDER BY id LIMIT 1");
        if (!$curriculum) {
            $this->error('Chưa có giáo trình Writing');
            return 1;
        }
        $filter = array_map('intval', (array) $this->option('lesson'));
        $lessons = u::query("SELECT id, lesson_no, material_url FROM hw_lessons
            WHERE curriculum_id = {$curriculum->id} AND status > 0 AND material_url IS NOT NULL ORDER BY lesson_no");
        $dir = base_path('database/data/homework_writing');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        foreach ($lessons as $lesson) {
            if ($filter && !in_array((int) $lesson->lesson_no, $filter, true)) {
                continue;
            }
            try {
                $this->processLesson($converter, $lesson, "$dir/L{$lesson->lesson_no}.json");
            } catch (\Exception $e) {
                $this->error("Buổi {$lesson->lesson_no}: " . $e->getMessage());
            }
        }
        return 0;
    }

    private function processLesson(WritingDocConverter $converter, $lesson, string $jsonFile): void
    {
        if ($this->option('from-json')) {
            if (!is_file($jsonFile)) {
                throw new \Exception("Chưa có file $jsonFile, chạy --dry-run trước");
            }
            $data = json_decode(file_get_contents($jsonFile), true);
        } else {
            $data = $converter->convert($lesson->material_url);
            file_put_contents($jsonFile, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        }

        $types = array_count_values(array_column($data['items'], 'type'));
        ksort($types);
        $this->info("Buổi {$lesson->lesson_no}: " . count($data['items']) . " mục " . json_encode($types)
            . (isset($data['usage']['total_tokens']) ? " · {$data['usage']['total_tokens']} tokens" : ''));

        if ($this->option('dry-run')) {
            return;
        }
        $imageMap = $converter->storeImages((int) $lesson->id, $data['items'], $data['images']);
        $converter->save((int) $lesson->id, $data['items'], $imageMap);
        $this->line("  → đã lưu, " . count($imageMap) . " ảnh");
    }
}
