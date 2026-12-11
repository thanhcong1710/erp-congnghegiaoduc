<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Thông tin đầu trang các mẫu in (Phiếu đăng ký nhập học, Phiếu thu…): tên công ty + địa chỉ/hotline theo cơ sở.
 * Địa chỉ/hotline lấy ở Cấu hình › Trung tâm (branches.address / hotline); chưa khai báo thì dùng mặc định theo mẫu giấy.
 */
class PrintInfo
{
    const COMPANY = 'CÔNG TY CỔ PHẦN GIÁO DỤC STEMKEY';
    const HOTLINE = '091.255.1090';
    const WEBSITE = 'stemkey.edu.vn';
    const EMAIL = 'STEMKey.edu@gmail.com';
    const BANK_ACCOUNT = '107003514651';
    const BANK_NAME = 'Ngân Hàng TMCP Đại chúng Việt Nam';

    /** Địa chỉ mặc định theo mẫu giấy (branch_id => địa chỉ) */
    const DEFAULT_ADDRESS = [
        1 => 'Tầng 4, Tòa T4 – Thăng Long Victory, An Khánh, Hà Nội',
        2 => 'S09 Rose, Eurowindow River Park, Đông Anh, Hà Nội',
    ];
    /** Tên địa danh cơ sở để ghi trong mẫu ("Trung tâm STEMKey cơ sở …") */
    const DEFAULT_AREA = [1 => 'An Khánh', 2 => 'Đông Anh'];

    public static function branch($branchId)
    {
        $branchId = (int)$branchId;
        $b = $branchId > 0 ? DB::table('branches')->where('id', $branchId)->first(['id', 'name', 'address', 'hotline']) : null;
        $address = trim((string)data_get($b, 'address'));
        $hotline = trim((string)data_get($b, 'hotline'));
        return [
            'company' => self::COMPANY,
            'branch_name' => (string)data_get($b, 'name', ''),
            'branch_area' => self::DEFAULT_AREA[$branchId] ?? (string)data_get($b, 'name', ''),
            'address' => $address !== '' ? $address : (self::DEFAULT_ADDRESS[$branchId] ?? self::DEFAULT_ADDRESS[1]),
            'hotline' => $hotline !== '' ? $hotline : self::HOTLINE,
            'website' => self::WEBSITE,
            'email' => self::EMAIL,
            'bank_account' => self::BANK_ACCOUNT,
            'bank_name' => self::BANK_NAME,
            'city' => 'Hà Nội',
        ];
    }

    /** Danh sách ưu đãi của hợp đồng (dòng chữ) để in */
    public static function discountLines($c)
    {
        if (!$c) return [];
        $fmt = function ($n) { return number_format((float)$n, 0, ',', '.'); };
        $lines = [];
        if ((float)data_get($c, 'scholarship_percent') > 0) $lines[] = 'Học bổng theo kỳ hạn ' . (float)$c->scholarship_percent . '%';
        if ((float)data_get($c, 'promo_extra_percent') > 0) $lines[] = 'Ưu đãi tặng thêm ' . (float)$c->promo_extra_percent . '%';
        if ((float)data_get($c, 'checkin_group_percent') > 0) $lines[] = 'Đăng ký nhóm/Check-in ' . (float)$c->checkin_group_percent . '%';
        if ((float)data_get($c, 'resident_percent') > 0) $lines[] = 'Học sinh nội khu ' . (float)$c->resident_percent . '%';
        if ((float)data_get($c, 'sibling_discount') > 0) $lines[] = 'Ưu đãi anh/chị/em: ' . $fmt($c->sibling_discount) . 'đ';
        if (data_get($c, 'discount_code')) {
            $v = (float)data_get($c, 'discount_code_percent') > 0 ? (float)$c->discount_code_percent . '%' : ((float)data_get($c, 'discount_code_amount') > 0 ? $fmt($c->discount_code_amount) . 'đ' : '');
            $lines[] = 'Mã chiết khấu ' . $c->discount_code . ($v ? ': ' . $v : '');
        }
        if (data_get($c, 'coupon_code')) $lines[] = 'Voucher ' . $c->coupon_code . ((float)data_get($c, 'coupon_amount') > 0 ? ': ' . $fmt($c->coupon_amount) . 'đ' : '');
        if ((float)data_get($c, 'b2b_amount') > 0) $lines[] = 'Ưu đãi đối tác: ' . $fmt($c->b2b_amount) . 'đ';
        if ((float)data_get($c, 'other_discount_amount') > 0) {
            $lines[] = 'Giảm khác ' . $fmt($c->other_discount_amount) . 'đ' . (trim((string)data_get($c, 'other_discount_note')) !== '' ? ' (' . trim($c->other_discount_note) . ')' : '');
        }
        $bonus = (int)data_get($c, 'bonus_sessions');
        if ($bonus > 0) $lines[] = 'Tặng ' . $bonus . ' buổi học';
        if (trim((string)data_get($c, 'gift_note')) !== '') $lines[] = 'Quà tặng: ' . trim($c->gift_note);
        return $lines;
    }
}
