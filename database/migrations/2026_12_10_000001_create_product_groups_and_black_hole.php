<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cấu trúc lại danh mục sản phẩm (10/12/2026):
 *   Toán tư duy (TTD) = Ucrea (1) + Bright I.G (2) + Black Hole (5 – mới, tách khỏi I.G)
 *   Tiếng Anh (TA) = 3, Tiền tiểu học (TTH) = 4
 * product_id của dữ liệu cũ GIỮ NGUYÊN; nhóm chỉ dùng để hiển thị / lọc / gộp báo cáo.
 * Chuyển lớp + HĐ BH cũ từ product 2 sang 5: php artisan products:splitBlackHole
 */
class CreateProductGroupsAndBlackHole extends Migration
{
    const BH_ID = 5;
    const IG_ID = 2;
    const IG_PROGRAM = 534;
    /** gói phí I.G → tên gói BH (giá giữ nguyên như I.G) */
    const FEES = [253 => 1, 241 => 3, 242 => 6, 243 => 12, 244 => 24];

    public function up()
    {
        if (!Schema::hasTable('product_groups')) {
            Schema::create('product_groups', function (Blueprint $table) {
                $table->increments('id');
                $table->string('code', 20)->unique();
                $table->string('name', 255);
                $table->integer('sort')->default(0);
                $table->tinyInteger('status')->default(1);
                $table->timestamps();
            });
        }
        if (!Schema::hasColumn('products', 'group_id')) {
            Schema::table('products', function (Blueprint $table) {
                $table->integer('group_id')->nullable()->after('code')->comment('product_groups.id');
            });
        }

        $now = date('Y-m-d H:i:s');
        $groups = [];
        foreach ([['TTD', 'Toán tư duy', 1], ['TA', 'Tiếng Anh', 2], ['TTH', 'Tiền tiểu học', 3]] as $g) {
            $row = DB::table('product_groups')->where('code', $g[0])->first();
            $groups[$g[0]] = $row ? $row->id : DB::table('product_groups')->insertGetId(['code' => $g[0], 'name' => $g[1], 'sort' => $g[2], 'status' => 1, 'created_at' => $now]);
        }

        // Sản phẩm Black Hole
        if (!DB::table('products')->where('id', self::BH_ID)->exists()) {
            DB::table('products')->insert(['id' => self::BH_ID, 'code' => 'BH', 'name' => 'Black Hole', 'status' => 1, 'created_at' => $now, 'creator_id' => 1]);
        }
        foreach ([1 => 'TTD', 2 => 'TTD', self::BH_ID => 'TTD', 3 => 'TA', 4 => 'TTH'] as $pid => $code) {
            DB::table('products')->where('id', $pid)->whereNull('group_id')->update(['group_id' => $groups[$code]]);
        }

        // Chương trình Black Hole (copy cấu hình chương trình Bright I.G)
        if (!DB::table('programs')->where('product_id', self::BH_ID)->exists()) {
            $ig = (array)DB::table('programs')->where('id', self::IG_PROGRAM)->first();
            if ($ig) {
                unset($ig['id']);
                $ig = array_merge($ig, ['name' => 'Black Hole', 'product_id' => self::BH_ID, 'created_at' => $now, 'updated_at' => null, 'creator_id' => 1, 'updator_id' => null]);
                if (array_key_exists('code', $ig)) $ig['code'] = 'BH';
                if (array_key_exists('accounting_id', $ig)) $ig['accounting_id'] = null;
                DB::table('programs')->insert($ig);
            }
        }

        // Gói phí Black Hole: copy 5 gói Bright I.G (cùng giá, số buổi, cơ sở, thời hạn)
        if (!DB::table('tuition_fee')->where('product_id', self::BH_ID)->exists()) {
            foreach (self::FEES as $igFeeId => $months) {
                $fee = (array)DB::table('tuition_fee')->where('id', $igFeeId)->first();
                if (!$fee) continue;
                unset($fee['id']);
                $fee = array_merge($fee, [
                    'name' => "Gói STM 2026 - $months tháng (Black Hole)",
                    'product_id' => self::BH_ID, 'created_at' => $now, 'updated_at' => null,
                    'creator_id' => 1, 'updator_id' => null, 'hash_key' => null, 'changed_fields' => null,
                ]);
                DB::table('tuition_fee')->insert($fee);
            }
        }

        // Sách Black Hole chuyển sang sản phẩm BH (+ gói 1 tháng giống I.G)
        if (Schema::hasTable('materials')) {
            DB::table('materials')->where('code', 'LIKE', 'BK\_BH\_%')->update(['product_id' => self::BH_ID, 'updated_at' => $now]);
            if (!DB::table('materials')->where('code', 'BK_BH_01')->exists()) {
                $ig1 = DB::table('materials')->where('code', 'BK_IG_01')->first();
                DB::table('materials')->insert(['product_id' => self::BH_ID, 'code' => 'BK_BH_01', 'name' => 'Bộ sách Black Hole (1 tháng)',
                    'unit_price' => $ig1 ? $ig1->unit_price : 100000, 'package_months' => 1, 'status' => 1, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
    }

    public function down()
    {
        $used = DB::table('contracts')->where('product_id', self::BH_ID)->exists() || DB::table('classes')->where('product_id', self::BH_ID)->exists();
        if ($used) {
            throw new \RuntimeException('Đã có lớp/HĐ Black Hole – chạy "php artisan products:splitBlackHole --rollback" trước.');
        }
        if (Schema::hasTable('materials')) {
            DB::table('materials')->where('code', 'BK_BH_01')->delete();
            DB::table('materials')->where('code', 'LIKE', 'BK\_BH\_%')->update(['product_id' => self::IG_ID]);
        }
        DB::table('tuition_fee')->where('product_id', self::BH_ID)->delete();
        DB::table('programs')->where('product_id', self::BH_ID)->delete();
        DB::table('products')->where('id', self::BH_ID)->delete();
        if (Schema::hasColumn('products', 'group_id')) {
            Schema::table('products', function (Blueprint $table) { $table->dropColumn('group_id'); });
        }
        Schema::dropIfExists('product_groups');
    }
}
