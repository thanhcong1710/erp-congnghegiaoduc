<?php

namespace App\Console\Commands;

use App\Services\ContractEndDate;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Bù ngày kết thúc dự kiến (contracts.end_date) cho HĐ cũ:
 * ngày bắt đầu + tổng số buổi theo lịch học (lớp / lịch đăng ký), trừ nghỉ lễ + bảo lưu.
 * --dry-run (mặc định) liệt kê · --run ghi DB (backup giá trị cũ) · --rollback trả lại giá trị cũ.
 */
class FillContractEndDateCommand extends Command
{
    protected $signature = 'contracts:fillEndDate {--dry-run} {--run} {--rollback}';

    protected $description = 'Tính & ghi ngày kết thúc dự kiến hợp đồng (contracts.end_date)';

    const BACKUP = 'import_batches/fill_contract_end_date_backup.json';

    public function handle()
    {
        if ($this->option('rollback')) {
            if (!Storage::exists(self::BACKUP)) {
                $this->error('Không có file backup ' . self::BACKUP);
                return 1;
            }
            $rows = json_decode(Storage::get(self::BACKUP), true) ?: [];
            foreach ($rows as $r) {
                DB::table('contracts')->where('id', (int)$r['id'])->update(['end_date' => $r['old']]);
            }
            $this->info('Đã rollback ' . count($rows) . ' hợp đồng.');
            return 0;
        }

        $run = (bool)$this->option('run');
        $contracts = DB::select("SELECT c.id, c.code, c.status, c.end_date, s.name AS student_name
            FROM contracts AS c LEFT JOIN students AS s ON s.id = c.student_id WHERE c.type > 0 ORDER BY c.id");
        $changes = [];
        $skip = 0;
        foreach ($contracts as $c) {
            $new = ContractEndDate::compute($c->id);
            if ($new === null) { $skip++; continue; }
            if ($new === $c->end_date) continue;
            $changes[] = ['id' => $c->id, 'code' => $c->code, 'student' => $c->student_name, 'status' => $c->status, 'old' => $c->end_date, 'new' => $new];
        }

        $this->table(['ID', 'Mã HĐ', 'Học sinh', 'TT', 'Cũ', 'Mới'], array_map(function ($r) {
            return [$r['id'], $r['code'], $r['student'], $r['status'], $r['old'] ?: '-', $r['new']];
        }, $changes));
        $this->line(count($changes) . ' HĐ thay đổi · ' . $skip . ' HĐ thiếu dữ liệu (chưa có lịch học/số buổi) – bỏ qua.');

        if (!$run) {
            $this->warn('Dry-run. Chạy lại với --run để ghi DB.');
            return 0;
        }
        if (!$changes) return 0;
        $old = Storage::exists(self::BACKUP) ? (json_decode(Storage::get(self::BACKUP), true) ?: []) : [];
        $known = array_column($old, 'id');
        foreach ($changes as $r) {
            if (!in_array($r['id'], $known)) $old[] = ['id' => $r['id'], 'old' => $r['old']]; // giữ giá trị gốc lần đầu
        }
        Storage::put(self::BACKUP, json_encode($old, JSON_PRETTY_PRINT));
        DB::transaction(function () use ($changes) {
            foreach ($changes as $r) {
                DB::table('contracts')->where('id', (int)$r['id'])->update(['end_date' => $r['new']]);
            }
        });
        $this->info('Đã cập nhật ' . count($changes) . ' hợp đồng. Backup: storage/app/' . self::BACKUP);
        return 0;
    }
}
