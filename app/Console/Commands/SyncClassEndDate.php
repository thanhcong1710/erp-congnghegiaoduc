<?php

namespace App\Console\Commands;

use App\Providers\UtilityServiceProvider as u;
use App\Services\ClassScheduleSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Đồng bộ classes.cls_enddate = ngày học cuối cùng (schedules.status = 1)
 * và (tuỳ chọn) đánh lại subject_stt/class_stt theo thứ tự ngày học.
 *
 * VD: php artisan classes:sync-end-date --dry-run
 *     php artisan classes:sync-end-date --class_id=1807 --reindex
 */
class SyncClassEndDate extends Command
{
    protected $signature = 'classes:sync-end-date
        {--class_id= : Chỉ xử lý 1 lớp}
        {--reindex : Đánh lại STT buổi cho cả lớp bị trùng/nhảy STT}
        {--dry-run : Chỉ liệt kê, không ghi DB}';

    protected $description = 'Đồng bộ cls_enddate theo buổi học cuối cùng và đánh lại STT buổi học';

    public function handle()
    {
        $classes = $this->findClasses();
        if (empty($classes)) {
            $this->info('Không có lớp nào cần đồng bộ.');
            return 0;
        }

        $this->table(
            ['ID', 'Lớp', 'cls_enddate', 'Buổi cuối', 'Số buổi', 'STT sai', 'Ngày trùng'],
            array_map(function ($c) {
                return [$c->id, $c->cls_name, $c->cls_enddate, $c->last_date, $c->total, $c->bad_stt ? 'x' : '', $c->dup_dates];
            }, $classes)
        );
        $this->info('Tổng: ' . count($classes) . ' lớp.');

        if ($this->option('dry-run')) {
            $this->warn('Dry-run: không ghi DB.');
            return 0;
        }

        $this->syncClasses($classes);
        return 0;
    }

    /**
     * Ghi DB cho danh sách lớp.
     */
    protected function syncClasses(array $classes): void
    {
        $service = new ClassScheduleSyncService();
        $reindex = (bool) $this->option('reindex');

        foreach ($classes as $c) {
            DB::transaction(function () use ($service, $reindex, $c) {
                if ($reindex) {
                    $service->syncClass((int) $c->id);
                } else {
                    $service->updateClassEndDate((int) $c->id, $c->last_date);
                }
            });
            u::updateAgreementsFirst8thSessionDateForClass((int) $c->id);
            $this->line("Đã đồng bộ lớp {$c->id} - {$c->cls_name}");
        }
        $this->info('Hoàn tất.');
    }

    /**
     * Lớp có cls_enddate lệch buổi cuối, hoặc (khi --reindex) có STT buổi không liên tục.
     */
    protected function findClasses(): array
    {
        $classId = (int) $this->option('class_id');
        $where = $classId ? "AND cl.id = $classId" : '';
        $badSttCond = $this->option('reindex') ? 'OR x.bad_stt = 1' : '';

        return DB::select("SELECT cl.id, cl.cls_name, cl.cls_enddate, x.last_date, x.total, x.bad_stt,
                IFNULL(dd.dup_dates, '') AS dup_dates
            FROM classes cl
            JOIN (
                SELECT class_id, MAX(class_date) last_date, COUNT(*) total,
                    IF(COUNT(DISTINCT CONCAT(IFNULL(subject_id, 0), '-', subject_stt)) < COUNT(*)
                       OR MAX(CASE WHEN subject_stt IS NULL THEN 1 ELSE 0 END) = 1, 1, 0) bad_stt
                FROM schedules WHERE status = 1 GROUP BY class_id
            ) x ON x.class_id = cl.id
            LEFT JOIN (
                SELECT class_id, GROUP_CONCAT(class_date ORDER BY class_date) dup_dates
                FROM (SELECT class_id, class_date FROM schedules WHERE status = 1
                      GROUP BY class_id, class_date HAVING COUNT(*) > 1) t
                GROUP BY class_id
            ) dd ON dd.class_id = cl.id
            WHERE (cl.cls_enddate IS NULL OR cl.cls_enddate <> x.last_date $badSttCond) $where
            ORDER BY cl.id");
    }
}
