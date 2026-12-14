<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddAccountingReportPermissions24To27 extends Migration
{
    private $permissions = [
        [
            'name' => 'lms_reports_operate_24',
            'description' => '24. BÁO CÁO (KT) TỔNG HỢP HỌC SINH ĐĂNG KÝ NỘP ĐỦ PHÍ',
            'display_order' => 24,
        ],
        [
            'name' => 'lms_reports_operate_25',
            'description' => '25. BÁO CÁO (KT) CHI TIẾT HỌC SINH ĐĂNG KÝ NỘP ĐỦ PHÍ',
            'display_order' => 25,
        ],
        [
            'name' => 'lms_reports_operate_26',
            'description' => '26. BÁO CÁO (KT) TỔNG HỢP LỚP KHAI GIẢNG THÀNH CÔNG',
            'display_order' => 26,
        ],
        [
            'name' => 'lms_reports_operate_27',
            'description' => '27. BÁO CÁO (KT) CHI TIẾT LỚP KHAI GIẢNG THÀNH CÔNG',
            'display_order' => 27,
        ],
    ];

    public function up()
    {
        // Lấy các role hiện đang có quyền xem báo cáo kế toán (lms_reports_operate_09 hoặc lms_reports_operate_12)
        $refPermissionIds = DB::table('permissions')
            ->whereIn('name', ['lms_reports_operate_09', 'lms_reports_operate_12'])
            ->pluck('id')
            ->toArray();

        $roleIds = [];
        if (!empty($refPermissionIds)) {
            $roleIds = DB::table('permission_has_role')
                ->whereIn('permission_id', $refPermissionIds)
                ->distinct()
                ->pluck('role_id')
                ->toArray();
        }

        foreach ($this->permissions as $perm) {
            $existing = DB::table('permissions')->where('name', $perm['name'])->first();
            if ($existing) {
                $permId = $existing->id;
            } else {
                $permId = DB::table('permissions')->insertGetId([
                    'name' => $perm['name'],
                    'description' => $perm['description'],
                    'group_id' => 7,
                    'display_order' => $perm['display_order'],
                    'status' => 1,
                    'parent_id' => null,
                ]);
            }

            foreach ($roleIds as $roleId) {
                $existsLink = DB::table('permission_has_role')
                    ->where('permission_id', $permId)
                    ->where('role_id', $roleId)
                    ->exists();
                if (!$existsLink) {
                    DB::table('permission_has_role')->insert([
                        'permission_id' => $permId,
                        'role_id' => $roleId,
                    ]);
                }
            }
        }
    }

    public function down()
    {
        $names = array_column($this->permissions, 'name');
        $permIds = DB::table('permissions')->whereIn('name', $names)->pluck('id')->toArray();
        if (!empty($permIds)) {
            DB::table('permission_has_role')->whereIn('permission_id', $permIds)->delete();
            DB::table('permissions')->whereIn('id', $permIds)->delete();
        }
    }
}
