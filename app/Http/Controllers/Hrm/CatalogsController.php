<?php

namespace App\Http\Controllers\Hrm;

use App\Services\HrmAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Danh mục Phòng ban / Chức danh + dữ liệu khởi tạo cho các màn HRM */
class CatalogsController extends HrmBaseController
{
    /** type => [bảng, cột ở hồ sơ, tên gọi] */
    const TYPES = [
        'department' => ['hrm_departments', 'department_id', 'phòng ban'],
        'title' => ['hrm_job_titles', 'job_title_id', 'chức danh'],
    ];

    public function init()
    {
        $ready = HrmAccess::ready();
        $view = HrmAccess::canView();
        $options = function ($items, $extra = null) {
            $out = [];
            foreach ($items as $k => $v) {
                $out[] = ['id' => $k, 'name' => is_array($v) ? $v[0] : $v] + ($extra ? [$extra => $v[1]] : []);
            }
            return $out;
        };
        $data = [
            'ready' => $ready,
            'can' => ['view' => $view, 'manage' => HrmAccess::canManage(), 'salary' => HrmAccess::canSalary(), 'all_branches' => HrmAccess::isAdmin()],
            'employee_types' => $options(HrmAccess::EMPLOYEE_TYPES),
            'work_statuses' => $options(HrmAccess::WORK_STATUSES),
            'genders' => $options(HrmAccess::GENDERS),
            'contract_types' => $options(HrmAccess::CONTRACT_TYPES, 'months'),
            'doc_types' => $options(HrmAccess::DOC_TYPES, 'required'),
            'branches' => [], 'departments' => [], 'titles' => [],
        ];
        if ($ready && $view) {
            $ids = HrmAccess::branchIds();
            $data['branches'] = DB::select('SELECT id, name FROM branches WHERE status = 1'
                . ($ids === null ? '' : ' AND id IN (' . implode(',', $ids) . ')') . ' ORDER BY id');
            $data['departments'] = DB::select('SELECT id, name, status FROM hrm_departments ORDER BY name');
            $data['titles'] = DB::select('SELECT id, name, status FROM hrm_job_titles ORDER BY name');
        }
        return $this->ok($data);
    }

    public function list(Request $request)
    {
        if ($deny = $this->guard(HrmAccess::canManage())) return $deny;
        $data = [];
        foreach (self::TYPES as $type => list($table, $col)) {
            $data[$type] = DB::select("SELECT t.*, (SELECT COUNT(*) FROM hrm_employee_profiles AS e
                    WHERE e.$col = t.id AND e.deleted_at IS NULL AND e.work_status <> 'resigned') AS employee_total
                FROM $table AS t ORDER BY t.status DESC, t.name");
        }
        return $this->ok($data);
    }

    public function save(Request $request)
    {
        if ($deny = $this->guard(HrmAccess::canManage())) return $deny;
        $type = $request->input('type');
        if (!is_string($type) || !isset(self::TYPES[$type])) return $this->fail('Danh mục không hợp lệ');
        list($table, , $label) = self::TYPES[$type];
        $id = (int)$request->input('id');
        $name = $this->str($request, 'name');
        if (!$name) return $this->fail("Vui lòng nhập tên $label");
        if (DB::table($table)->where('name', $name)->where('id', '<>', $id)->exists()) {
            return $this->fail("Tên $label đã tồn tại");
        }
        $row = [
            'name' => $name,
            'description' => $this->str($request, 'description', 500),
            'status' => (int)$request->input('status', 1) === 1 ? 1 : 0,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if ($id) {
            DB::table($table)->where('id', $id)->update($row);
        } else {
            $id = DB::table($table)->insertGetId($row + ['created_at' => date('Y-m-d H:i:s')]);
        }
        return $this->ok(['id' => $id], "Đã lưu $label");
    }

    public function delete(Request $request)
    {
        if ($deny = $this->guard(HrmAccess::canManage())) return $deny;
        $type = $request->input('type');
        if (!is_string($type) || !isset(self::TYPES[$type])) return $this->fail('Danh mục không hợp lệ');
        list($table, $col, $label) = self::TYPES[$type];
        $id = (int)$request->input('id');
        // Tính cả nhân sự đã nghỉ để không mất thông tin hồ sơ cũ
        $used = DB::table('hrm_employee_profiles')->where($col, $id)->whereNull('deleted_at')->count();
        if ($used) return $this->fail("Có $used hồ sơ đang dùng $label này, không thể xoá. Hãy chuyển sang Ngừng sử dụng.");
        DB::table($table)->where('id', $id)->delete();
        return $this->ok(null, "Đã xoá $label");
    }
}
