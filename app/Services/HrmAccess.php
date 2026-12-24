<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phân quyền + danh mục hằng của module HRM.
 * - hrm_employees: xem; hrm_manage: thêm/sửa/xoá; hrm_salary: lương, ngân hàng, scan HĐLĐ.
 * - Phạm vi: Admin (999999) xem tất cả; vai trò khác chỉ thấy nhân sự thuộc trung tâm mình được gán.
 */
class HrmAccess
{
    const PERM_VIEW = 'hrm_employees';
    const PERM_MANAGE = 'hrm_manage';
    const PERM_SALARY = 'hrm_salary';

    const EXPIRE_DAYS = 30;

    const EMPLOYEE_TYPES = [
        'fulltime' => 'Toàn thời gian',
        'parttime' => 'Bán thời gian',
        'probation' => 'Thử việc',
        'ctv' => 'Cộng tác viên',
        'intern' => 'Thực tập',
    ];

    const WORK_STATUSES = [
        'working' => 'Đang làm việc',
        'paused' => 'Tạm nghỉ',
        'resigned' => 'Đã nghỉ việc',
    ];

    const GENDERS = [1 => 'Nam', 2 => 'Nữ', 3 => 'Khác'];

    /** Loại HĐ => [nhãn, số tháng gợi ý (0 = không thời hạn)] */
    const CONTRACT_TYPES = [
        'probation' => ['Thử việc', 2],
        'fixed_12' => ['Xác định thời hạn 12 tháng', 12],
        'fixed_24' => ['Xác định thời hạn 24 tháng', 24],
        'fixed_36' => ['Xác định thời hạn 36 tháng', 36],
        'indefinite' => ['Không xác định thời hạn', 0],
        'collaborator' => ['Cộng tác viên / Khoán việc', 12],
    ];

    /** Trạng thái ký: in ra → waiting, tải bản scan đã ký lên → signed */
    const SIGN_STATUSES = ['draft' => 'Nháp', 'waiting' => 'Chờ ký', 'signed' => 'Đã ký'];

    /** Loại giấy tờ => [nhãn, có trong checklist bắt buộc] */
    const DOC_TYPES = [
        'id_card' => ['CCCD (bản sao)', true],
        'cv' => ['Sơ yếu lý lịch / CV', true],
        'degree' => ['Bằng cấp, chứng chỉ', true],
        'health' => ['Giấy khám sức khoẻ', true],
        'photo' => ['Ảnh thẻ', true],
        'residence' => ['Giấy xác nhận cư trú', true],
        'contract' => ['Hợp đồng lao động', false],
        'decision' => ['Quyết định', false],
        'other' => ['Khác', false],
    ];

    private static $ready = null;

    /** Đã chạy đủ migration HRM chưa (cột sign_status thuộc migration mới nhất) */
    public static function ready()
    {
        if (self::$ready === null) self::$ready = Schema::hasColumn('hrm_contracts', 'sign_status');
        return self::$ready;
    }

    public static function can($permission)
    {
        $user = Auth::user();
        return $user ? $user->checkPermission($permission) : false;
    }

    public static function canView()
    {
        return self::can(self::PERM_VIEW) || self::can(self::PERM_MANAGE);
    }

    public static function canManage()
    {
        return self::can(self::PERM_MANAGE);
    }

    public static function canSalary()
    {
        return self::canView() && self::can(self::PERM_SALARY);
    }

    public static function isAdmin()
    {
        return Auth::user()->checkRole(999999);
    }

    /** Trung tâm được xem: null = tất cả */
    public static function branchIds()
    {
        if (self::isAdmin()) return null;
        $ids = array_values(array_filter(array_map('intval', explode(',', (string)Auth::user()->getBranchesHasUser()))));
        return $ids ?: [0];
    }

    /** Điều kiện SQL phạm vi trung tâm (chỉ chứa số nguyên đã ép kiểu) */
    public static function scopeSql($alias = 'e')
    {
        $ids = self::branchIds();
        return "$alias.deleted_at IS NULL" . ($ids === null ? '' : " AND $alias.branch_id IN (" . implode(',', $ids) . ')');
    }

    /** Bỏ các cột lương của hợp đồng khi không có quyền; ngược lại tách salary_data thành từng khoản */
    public static function maskContract($c)
    {
        $salary = HrmContractPrint::salaryData($c);
        unset($c->salary_data);
        if (!self::canSalary()) {
            unset($c->basic_salary);
            return $c;
        }
        foreach (HrmContractPrint::SALARY_FIELDS as $f => $label) $c->$f = $salary[$f] ?? null;
        return $c;
    }

    /** Hồ sơ trong phạm vi được xem, không có/không được phép → null */
    public static function findEmployee($id)
    {
        $rows = DB::select('SELECT e.* FROM hrm_employee_profiles AS e WHERE e.id = ? AND ' . self::scopeSql('e'), [(int)$id]);
        return $rows ? $rows[0] : null;
    }

    public static function requiredDocs()
    {
        return array_keys(array_filter(self::DOC_TYPES, function ($d) { return $d[1]; }));
    }

    /** Chuẩn hoá checklist → [json, số giấy tờ còn thiếu] */
    public static function packDocs($codes)
    {
        $required = self::requiredDocs();
        $codes = array_values(array_intersect($required, (array)$codes));
        return [json_encode($codes), count($required) - count($codes)];
    }

    /** Bản scan HĐLĐ có mức lương → cần quyền lương */
    public static function isSensitiveDoc($doc)
    {
        return $doc->contract_id || $doc->document_type === 'contract';
    }
}
