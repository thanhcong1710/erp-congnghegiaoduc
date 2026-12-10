<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tách Black Hole (BH) khỏi Bright I.G: chuyển lớp + HĐ BH đang nằm ở product 2 sang product 5.
 * Cần chạy migration 2026_12_10_000001_create_product_groups_and_black_hole trước (tạo product 5, chương trình, gói phí BH).
 *
 * Lớp BH = lớp product 2 có ".BH." trong tên + EXTRA_CLASS_IDS (CS2.005 – sổ điểm danh ghi "STEMKEY.005.18.BH").
 * HĐ BH = HĐ product 2 đang xếp ở lớp BH. Gói phí I.G → gói BH cùng số tháng.
 * Cập nhật kèm product/program ở điểm danh, bảo lưu, chuyển lớp, bảng report_*. log_contracts giữ nguyên (lịch sử).
 *
 *   php artisan products:splitBlackHole --dry-run   xem trước, KHÔNG ghi DB
 *   php artisan products:splitBlackHole --run       ghi DB (1 transaction, backup giá trị cũ)
 *   php artisan products:splitBlackHole --rollback  khôi phục từ backup
 */
class SplitBlackHoleCommand extends Command
{
    protected $signature = 'products:splitBlackHole
        {--dry-run : In kế hoạch, không ghi DB}
        {--run : Ghi DB}
        {--rollback : Khôi phục lần --run gần nhất}';

    protected $description = 'Chuyển lớp + hợp đồng Black Hole từ sản phẩm Bright I.G (2) sang Black Hole (5)';

    const IG_ID = 2;
    const BH_ID = 5;
    const IG_PROGRAM = 534;
    const EXTRA_CLASS_IDS = [25];
    const RENAME = [25 => 'CS2.005.BH.18.Thứ 3-5'];
    const BACKUP = 'import_batches/split_black_hole_backup.json';

    private $bhProgram;
    private $feeMap = [];
    private $backup = [];
    private $plan = [];

    public function handle()
    {
        if ($this->option('rollback')) return $this->rollback();
        if (!$this->option('dry-run') && !$this->option('run')) {
            $this->warn('Chọn --dry-run (xem trước), --run (ghi DB) hoặc --rollback (hoàn tác).');
            return 0;
        }
        if ($this->option('run') && file_exists(storage_path('app/' . self::BACKUP))) {
            $this->error('Đã chạy rồi (có ' . self::BACKUP . '). Chạy --rollback trước nếu muốn làm lại.');
            return 1;
        }
        if (!DB::table('products')->where('id', self::BH_ID)->exists()) {
            $this->error('Chưa có sản phẩm Black Hole (id 5) – chạy migration 2026_12_10_000001 trước.');
            return 1;
        }
        $this->bhProgram = (int)DB::table('programs')->where('product_id', self::BH_ID)->orderBy('id')->value('id');
        if (!$this->bhProgram) { $this->error('Chưa có chương trình Black Hole.'); return 1; }

        $bhFees = DB::table('tuition_fee')->where('product_id', self::BH_ID)->get()->keyBy('number_of_months');
        foreach (DB::table('tuition_fee')->where('product_id', self::IG_ID)->get() as $f) {
            if (isset($bhFees[$f->number_of_months])) $this->feeMap[(int)$f->id] = (int)$bhFees[$f->number_of_months]->id;
        }

        $classes = DB::table('classes')->where('product_id', self::IG_ID)
            ->where(function ($q) { $q->where('cls_name', 'LIKE', '%.BH.%')->orWhereIn('id', self::EXTRA_CLASS_IDS); })
            ->orderBy('id')->get();
        $classIds = $classes->pluck('id')->map('intval')->all();
        $contracts = $classIds ? DB::table('contracts AS c')->leftJoin('students AS s', 's.id', '=', 'c.student_id')
            ->where('c.product_id', self::IG_ID)->whereIn('c.class_id', $classIds)
            ->select('c.id', 'c.code', 'c.class_id', 'c.tuition_fee_id', 'c.init_tuition_fee_id', 'c.status', 'c.must_charge', 's.name')
            ->orderBy('c.id')->get() : collect();
        $contractIds = $contracts->pluck('id')->map('intval')->all();

        $this->info('Lớp chuyển sang Black Hole:');
        $this->table(['ID', 'Tên lớp', 'Tên mới', 'CS'], $classes->map(function ($c) {
            return [$c->id, $c->cls_name, self::RENAME[$c->id] ?? '', $c->branch_id];
        })->all());
        $this->info('Hợp đồng chuyển sang Black Hole:');
        $missingFee = [];
        $this->table(['HĐ', 'Học sinh', 'Lớp', 'Trạng thái', 'Phải thu', 'Gói I.G → BH'], $contracts->map(function ($c) use (&$missingFee) {
            $to = $this->feeMap[(int)$c->tuition_fee_id] ?? null;
            if (!$to) $missingFee[] = $c->code;
            return [$c->code, $c->name, $c->class_id, $c->status, number_format($c->must_charge), $c->tuition_fee_id . ' → ' . ($to ?: '??')];
        })->all());
        if ($missingFee) {
            $this->error('Không tìm được gói BH tương ứng cho: ' . implode(', ', $missingFee));
            return 1;
        }

        // Mỗi mục: bảng, điều kiện, các cột cần đổi
        $steps = [
            ['classes', ['id', $classIds], ['product_id', 'program_id', 'cls_name']],
            ['contracts', ['id', $contractIds], ['product_id', 'program_id', 'tuition_fee_id', 'init_tuition_fee_id']],
            ['schedule_has_student', ['contract_id', $contractIds], ['product_id', 'program_id']],
            ['reserves', ['contract_id', $contractIds], ['product_id', 'program_id']],
            ['report_pending', ['contract_id', $contractIds], ['product_id']],
            ['report_reserve', ['contract_id', $contractIds], ['product_id']],
            ['report_renews', ['contract_id', $contractIds], ['product_id', 'program_id']],
            ['report_full_fee_active', ['contract_id', $contractIds], ['product_id', 'program_id']],
            ['report_student_in_class', ['contract_id', $contractIds], ['product_id']],
            ['report_classes', ['class_id', $classIds], ['product_id', 'program_id']],
            ['class_transfer', ['contract_id', $contractIds], ['from_product_id', 'from_program_id', 'to_product_id', 'to_program_id']],
        ];

        $rows = [];
        foreach ($steps as $st) {
            list($table, list($key, $ids), $cols) = $st;
            if (!$ids || !Schema::hasTable($table)) continue;
            $cols = array_values(array_filter($cols, function ($c) use ($table) { return Schema::hasColumn($table, $c); }));
            $list = DB::table($table)->whereIn($key, $ids)->get(array_merge(['id'], $cols));
            $n = 0;
            foreach ($list as $r) {
                $new = $this->convert($table, $r, $cols);
                if (!$new) continue;
                $old = [];
                foreach (array_keys($new) as $c) $old[$c] = $r->$c;
                $this->plan[] = [$table, (int)$r->id, $old, $new];
                $n++;
            }
            $rows[] = [$table, $n];
        }
        $this->info('Số dòng sẽ cập nhật:');
        $this->table(['Bảng', 'Số dòng'], $rows);

        if (!$this->option('run')) {
            $this->comment('Dry-run: chưa ghi gì. Chạy --run để ghi.');
            return 0;
        }

        DB::transaction(function () {
            foreach ($this->plan as list($table, $id, $old, $new)) {
                DB::table($table)->where('id', $id)->update($new);
                $this->backup[] = ['table' => $table, 'id' => $id, 'old' => $old];
            }
        });
        @mkdir(dirname(storage_path('app/' . self::BACKUP)), 0775, true);
        file_put_contents(storage_path('app/' . self::BACKUP), json_encode(['at' => date('Y-m-d H:i:s'), 'rows' => $this->backup], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        $this->info('Xong: cập nhật ' . count($this->backup) . ' dòng. Backup: storage/app/' . self::BACKUP);
        return 0;
    }

    /** Giá trị mới (chỉ các cột thay đổi) */
    private function convert($table, $r, array $cols)
    {
        $new = [];
        foreach ($cols as $c) {
            $v = $r->$c;
            if (substr($c, -10) === 'product_id' && (int)$v === self::IG_ID) $new[$c] = self::BH_ID;
            elseif (substr($c, -10) === 'program_id' && (int)$v === self::IG_PROGRAM) $new[$c] = $this->bhProgram;
            elseif (in_array($c, ['tuition_fee_id', 'init_tuition_fee_id']) && isset($this->feeMap[(int)$v])) $new[$c] = $this->feeMap[(int)$v];
            elseif ($c === 'cls_name' && isset(self::RENAME[$r->id]) && $v !== self::RENAME[$r->id]) $new[$c] = self::RENAME[$r->id];
        }
        return $new;
    }

    private function rollback()
    {
        $file = storage_path('app/' . self::BACKUP);
        if (!file_exists($file)) { $this->warn('Không có backup ' . self::BACKUP); return 0; }
        $data = json_decode(file_get_contents($file), true);
        DB::transaction(function () use ($data) {
            foreach (array_reverse($data['rows']) as $r) DB::table($r['table'])->where('id', $r['id'])->update($r['old']);
        });
        rename($file, $file . '.rolledback_' . date('YmdHis'));
        $this->info('Đã khôi phục ' . count($data['rows']) . ' dòng.');
        return 0;
    }
}
