<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Nhóm sản phẩm (bảng product_groups, cột products.group_id – migration 2026_12_10_000001):
 *   TTD Toán tư duy = Ucrea (1) + Bright I.G (2) + Black Hole (5), TA = 3, TTH = 4.
 * Chưa migrate → dùng mặc định theo id cũ để code vẫn chạy.
 */
class ProductGroup
{
    const TTD = 'TTD';
    const TA = 'TA';
    const TTH = 'TTH';

    const FALLBACK = [self::TTD => [1, 2, 5], self::TA => [3], self::TTH => [4]];

    private static $map = null;

    public static function enabled()
    {
        static $ok = null;
        if ($ok === null) $ok = Schema::hasTable('product_groups') && Schema::hasColumn('products', 'group_id');
        return $ok;
    }

    /** [group_code => [product_id, ...]] */
    public static function map()
    {
        if (self::$map !== null) return self::$map;
        if (!self::enabled()) return self::$map = self::FALLBACK;
        $map = [];
        foreach (DB::select("SELECT g.code, p.id FROM products AS p JOIN product_groups AS g ON g.id = p.group_id") as $r) {
            $map[$r->code][] = (int)$r->id;
        }
        return self::$map = $map + array_map(function () { return []; }, self::FALLBACK);
    }

    /** id sản phẩm thuộc nhóm (mã nhóm hoặc id nhóm) */
    public static function productIds($group)
    {
        if (is_numeric($group)) {
            if (!self::enabled()) return [];
            return array_map('intval', array_column(DB::select("SELECT id FROM products WHERE group_id = ?", [(int)$group]), 'id'));
        }
        return self::map()[$group] ?? [];
    }

    /** "1,2,5" – luôn có ít nhất 1 phần tử để nhét vào IN (...) */
    public static function sqlIn($group)
    {
        $ids = self::productIds($group);
        return $ids ? implode(',', $ids) : '0';
    }

    /** Danh sách nhóm (rỗng khi chưa migrate) */
    public static function groups()
    {
        if (!self::enabled()) return [];
        return DB::select("SELECT id, code, name, sort FROM product_groups WHERE status = 1 ORDER BY sort, id");
    }
}
