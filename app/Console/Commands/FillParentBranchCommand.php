<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Điền crm_parents.branch_id cho KH đang trống cơ sở (12/2026).
 * Thứ tự ưu tiên: tmp_branch_id (import) → cơ sở file import → cơ sở học sinh/HĐ → cơ sở người quản lý (thuộc đúng 1 CS)
 * → cơ sở người tạo (thuộc đúng 1 CS) → OVERRIDES (do trung tâm chốt).
 *
 *   php artisan crm:fillParentBranch --dry-run | --run | --rollback
 */
class FillParentBranchCommand extends Command
{
    protected $signature = 'crm:fillParentBranch {--dry-run} {--run} {--rollback}';
    protected $description = 'Điền cơ sở (branch_id) cho khách hàng CRM đang trống';

    const BACKUP = 'import_batches/fill_parent_branch_backup.json';
    /** KH không tự xác định được (người quản lý thuộc cả 2 CS, chưa có HS) – trung tâm chốt CS2 (10/12/2026) */
    const OVERRIDES = [269 => 2, 293 => 2, 294 => 2];

    public function handle()
    {
        $file = storage_path('app/' . self::BACKUP);
        if ($this->option('rollback')) {
            if (!file_exists($file)) { $this->warn('Không có backup.'); return 0; }
            $rows = json_decode(file_get_contents($file), true)['rows'];
            DB::transaction(function () use ($rows) {
                foreach ($rows as $r) DB::table('crm_parents')->where('id', $r['id'])->update(['branch_id' => $r['old']]);
            });
            rename($file, $file . '.rolledback_' . date('YmdHis'));
            $this->info('Đã khôi phục ' . count($rows) . ' KH.');
            return 0;
        }
        if (!$this->option('dry-run') && !$this->option('run')) { $this->warn('Chọn --dry-run, --run hoặc --rollback'); return 0; }
        if ($this->option('run') && file_exists($file)) { $this->error('Đã chạy rồi (có backup). Chạy --rollback trước.'); return 1; }

        $userBranches = "(SELECT bhu.branch_id AS b, bhu.user_id AS u FROM branch_has_user AS bhu UNION SELECT us.branch_id, us.id FROM users AS us)";
        $active = implode(',', array_map('intval', DB::table('branches')->where('status', 1)->pluck('id')->all())) ?: '0';
        $rows = DB::select("SELECT p.id, p.name, p.tmp_branch_id,
                (SELECT ip.branch_id FROM crm_import_parents AS ip WHERE ip.import_id = p.import_id AND ip.branch_id > 0 LIMIT 1) AS imp_br,
                (SELECT GROUP_CONCAT(DISTINCT s.branch_id) FROM crm_students AS cs JOIN students AS s ON s.id = cs.lms_id WHERE cs.parent_id = p.id AND s.branch_id > 0) AS stu_br,
                (SELECT GROUP_CONCAT(DISTINCT x.b) FROM $userBranches AS x WHERE x.u = p.owner_id AND x.b IN ($active)) AS owner_br,
                (SELECT GROUP_CONCAT(DISTINCT x.b) FROM $userBranches AS x WHERE x.u = p.creator_id AND x.b IN ($active)) AS creator_br
            FROM crm_parents AS p WHERE p.branch_id IS NULL OR p.branch_id = 0");

        $single = function ($v) { $a = array_values(array_filter(explode(',', (string)$v))); return count($a) === 1 ? (int)$a[0] : null; };
        $plan = []; $stat = []; $unknown = [];
        foreach ($rows as $r) {
            if ((int)$r->tmp_branch_id) { $b = (int)$r->tmp_branch_id; $why = 'cơ sở lúc import'; }
            elseif ($single($r->imp_br)) { $b = $single($r->imp_br); $why = 'file import'; }
            elseif ($single($r->stu_br)) { $b = $single($r->stu_br); $why = 'học sinh/HĐ'; }
            elseif ($single($r->owner_br)) { $b = $single($r->owner_br); $why = 'người quản lý'; }
            elseif ($single($r->creator_br)) { $b = $single($r->creator_br); $why = 'người tạo'; }
            elseif (isset(self::OVERRIDES[$r->id])) { $b = self::OVERRIDES[$r->id]; $why = 'trung tâm chốt'; }
            else { $unknown[] = "#$r->id $r->name"; continue; }
            $plan[(int)$r->id] = $b;
            $stat["CS$b – $why"] = ($stat["CS$b – $why"] ?? 0) + 1;
        }
        ksort($stat);
        $this->table(['Gán vào – căn cứ', 'Số KH'], array_map(null, array_keys($stat), array_values($stat)));
        $this->info('Tổng sẽ cập nhật: ' . count($plan) . ' / ' . count($rows));
        if ($unknown) $this->warn('Không xác định (bỏ qua): ' . implode(', ', $unknown));
        if (!$this->option('run')) return 0;

        $backup = [];
        DB::transaction(function () use ($plan, &$backup) {
            $now = date('Y-m-d H:i:s');
            foreach ($plan as $id => $b) {
                $old = DB::table('crm_parents')->where('id', $id)->value('branch_id');
                DB::table('crm_parents')->where('id', $id)->update(['branch_id' => $b]);
                DB::table('crm_parent_logs')->insert(['parent_id' => $id, 'content' => 'Bổ sung cơ sở cho khách hàng (dữ liệu cũ trống cơ sở)', 'creator_id' => 1, 'created_at' => $now, 'status' => 1]);
                $backup[] = ['id' => $id, 'old' => $old];
            }
        });
        @mkdir(dirname($file), 0775, true);
        file_put_contents($file, json_encode(['at' => date('Y-m-d H:i:s'), 'rows' => $backup], JSON_PRETTY_PRINT));
        $this->info('Đã cập nhật ' . count($backup) . ' KH. Backup: storage/app/' . self::BACKUP);
        return 0;
    }
}
