<?php

namespace App\Console\Commands;

use App\Providers\UtilityServiceProvider as u;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Import giáo trình bài tập từ file JSON (VD: database/data/homework_speaking_curriculum.json)
 * Chạy lại nhiều lần không tạo trùng: giáo trình khớp theo (product_id, title), buổi khớp theo lesson_no.
 */
class HomeworkImportCurriculum extends Command
{
    protected $signature = 'homework:import-curriculum {file : Đường dẫn file JSON} {--dry-run : Chỉ in ra, không ghi DB}';

    protected $description = 'Import giáo trình bài tập về nhà (hw_curriculums + hw_lessons) từ file JSON';

    public function handle()
    {
        $path = base_path($this->argument('file'));
        $data = is_file($path) ? json_decode(file_get_contents($path)) : null;
        if (!$data || empty($data->lessons)) {
            $this->error("File không hợp lệ: $path");
            return 1;
        }
        $this->info("Giáo trình: {$data->title} (product {$data->product_id}) – " . count($data->lessons) . " buổi");
        if ($this->option('dry-run')) {
            $this->table(['lesson_no', 'playlist_url', 'test_video_url', 'material_url'], array_map(function ($l) {
                return [$l->lesson_no, $l->playlist_url ?? '', $l->test_video_url ?? '', $l->material_url ?? ''];
            }, $data->lessons));
            return 0;
        }

        DB::transaction(function () use ($data) {
            $curriculumId = $this->upsertCurriculum($data);
            foreach ($data->lessons as $lesson) {
                $this->upsertLesson($curriculumId, $lesson);
            }
        });
        $this->info('Import xong.');
        return 0;
    }

    private function upsertCurriculum($data): int
    {
        $now = date('Y-m-d H:i:s');
        $row = [
            'product_id' => (int) $data->product_id,
            'skill' => $data->skill,
            'title' => $data->title,
            'instruction' => $data->instruction ?? null,
            'updated_at' => $now,
        ];
        $existing = DB::selectOne(
            "SELECT id FROM hw_curriculums WHERE product_id = ? AND title = ? AND status > 0",
            [$row['product_id'], $row['title']]
        );
        if ($existing) {
            u::updateSimpleRow($row, ['id' => $existing->id], 'hw_curriculums');
            return (int) $existing->id;
        }
        $row['created_at'] = $now;
        return (int) u::insertSimpleRow($row, 'hw_curriculums');
    }

    private function upsertLesson(int $curriculumId, $lesson): void
    {
        $now = date('Y-m-d H:i:s');
        $row = [
            'curriculum_id' => $curriculumId,
            'lesson_no' => (int) $lesson->lesson_no,
            'title' => $lesson->title ?? ('Buổi ' . (int) $lesson->lesson_no),
            'parts' => $lesson->parts ?? null,
            'playlist_url' => $lesson->playlist_url ?? null,
            'test_video_url' => $lesson->test_video_url ?? null,
            'sample_video_url' => $lesson->sample_video_url ?? null,
            'material_url' => $lesson->material_url ?? null,
            'status' => 1,
            'updated_at' => $now,
        ];
        $existing = DB::selectOne(
            "SELECT id FROM hw_lessons WHERE curriculum_id = ? AND lesson_no = ?",
            [$curriculumId, $row['lesson_no']]
        );
        if ($existing) {
            u::updateSimpleRow($row, ['id' => $existing->id], 'hw_lessons');
            return;
        }
        $row['created_at'] = $now;
        u::insertSimpleRow($row, 'hw_lessons');
    }
}
