<?php

namespace App\Console\Commands;

use App\Providers\UtilityServiceProvider as u;
use App\Services\ClassScheduleSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Đồng bộ contracts.enrolment_last_date (hợp đồng đang học) theo lịch học thực tế của lớp.
 *
 * VD: php artisan contracts:sync-last-date --dry-run
 *     php artisan contracts:sync-last-date --class_id=2183
 */
class SyncContractLastDate extends Command
{
    protected $signature = 'contracts:sync-last-date
        {--class_id= : Chỉ xử lý 1 lớp}
        {--dry-run : Chỉ liệt kê, không ghi DB}';

    protected $description = 'Đồng bộ ngày học cuối của hợp đồng theo lịch học thực tế của lớp';

    public function handle()
    {
        $service = new ClassScheduleSyncService();
        $dryRun = (bool) $this->option('dry-run');
        $rows = [];

        foreach ($this->classIds() as $classId) {
            $changes = $service->contractLastDateChanges($classId);
            foreach ($changes as $change) {
                $rows[] = [$classId, $change['id'], $change['old'], $change['new']];
            }
            if ($changes && !$dryRun) {
                DB::transaction(function () use ($service, $classId) {
                    $service->syncContractLastDates($classId);
                    u::updateAgreementsFirst8thSessionDateForClass($classId);
                });
            }
        }

        $this->table(['Lớp', 'Hợp đồng', 'Ngày cuối cũ', 'Ngày cuối mới'], $rows);
        $this->info('Tổng: ' . count($rows) . ' hợp đồng' . ($dryRun ? ' (dry-run: không ghi DB).' : ' đã cập nhật.'));

        return 0;
    }

    /**
     * Các lớp còn lịch học từ hôm nay trở đi.
     */
    protected function classIds(): array
    {
        $query = DB::table('schedules')->where('status', 1)->where('class_date', '>=', date('Y-m-d'));
        if ($this->option('class_id')) {
            $query->where('class_id', (int) $this->option('class_id'));
        }

        return $query->distinct()->orderBy('class_id')->pluck('class_id')->map(function ($id) {
            return (int) $id;
        })->all();
    }
}
