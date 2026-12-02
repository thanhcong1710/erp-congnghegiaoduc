<?php

namespace App\Services;

/**
 * Điều kiện SQL dùng chung cho báo cáo.
 *
 * Hợp đồng 0đ (type > 0, phải thu = 0) là khoá học tặng kèm, chỉ lên hợp đồng để xếp lớp
 * → KHÔNG tính vào số hợp đồng, doanh số, tái phí và tỷ lệ chốt ở mục Báo cáo / Dashboard.
 * (Vẫn tính sĩ số / học sinh đang học vì học sinh thực tế có đi học.)
 */
class ContractScope
{
    /** Hợp đồng có tính phí (loại HĐ 0đ). $c = alias bảng contracts */
    public static function paid($c = 'c')
    {
        return "NOT ($c.type > 0 AND IFNULL($c.must_charge, 0) = 0)";
    }

    /**
     * KH "đã mua gói" tính vào tỷ lệ chốt: trạng thái 10 và có ít nhất 1 HĐ tính phí
     * (KH chỉ có HĐ 0đ thì không tính; KH trạng thái 10 chưa có HĐ nào giữ nguyên như cũ).
     * $p = alias bảng crm_parents
     */
    public static function bought($p = 'p')
    {
        $base = "FROM crm_students AS bcs JOIN contracts AS bc ON bc.student_id = bcs.lms_id
            WHERE bcs.parent_id = $p.id AND bc.type > 0 AND bc.status > 0";
        return "($p.status = 10 AND (EXISTS (SELECT 1 $base AND IFNULL(bc.must_charge, 0) > 0)
            OR NOT EXISTS (SELECT 1 $base)))";
    }
}
