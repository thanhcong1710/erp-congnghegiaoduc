<?php

namespace App\Http\Controllers\Hrm;

use App\Services\HrmAccess;
use App\Services\HrmContractPrint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
            'sign_statuses' => $options(HrmAccess::SIGN_STATUSES),
            'contract_templates' => array_map(function ($code, $t) { return ['id' => $code] + $t; }, array_keys(HrmContractPrint::TEMPLATES), HrmContractPrint::TEMPLATES),
            'salary_fields' => $options(HrmContractPrint::SALARY_FIELDS),
            'branches' => [], 'departments' => [], 'titles' => [],
        ];
        if ($ready && $view) {
            $ids = HrmAccess::branchIds();
            $data['branches'] = DB::select('SELECT id, name FROM branches WHERE status = 1'
                . ($ids === null ? '' : ' AND id IN (' . implode(',', $ids) . ')') . ' ORDER BY id');
            $data['departments'] = DB::select('SELECT id, name, status FROM hrm_departments ORDER BY name');
            $data['titles'] = DB::select('SELECT id, name, status, department_id, contract_template FROM hrm_job_titles ORDER BY name');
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
        if ($type === 'title') {
            $row['department_id'] = (int)$request->input('department_id') ?: null;
            if ($row['department_id'] && !DB::table('hrm_departments')->where('id', $row['department_id'])->exists()) {
                return $this->fail('Phòng ban không tồn tại');
            }
            $row['contract_template'] = $this->str($request, 'contract_template', 30);
            if ($row['contract_template'] && !isset(HrmContractPrint::TEMPLATES[$row['contract_template']])) {
                return $this->fail('Mẫu phụ lục không hợp lệ');
            }
        }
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
        if ($type === 'department' && DB::table('hrm_job_titles')->where('department_id', $id)->exists()) {
            return $this->fail('Phòng ban này đang có chức danh, hãy chuyển các chức danh sang phòng ban khác trước');
        }
        DB::table($table)->where('id', $id)->delete();
        return $this->ok(null, "Đã xoá $label");
    }

    /** Đại diện công ty ký hợp đồng lao động: mặc định chung (branch_id = 0, chỉ Admin sửa) + từng trung tâm */
    public function signers()
    {
        if ($deny = $this->guard(HrmAccess::canManage())) return $deny;
        $ids = HrmAccess::branchIds();
        $saved = DB::table('hrm_contract_signers')->get()->keyBy('branch_id');
        $rows = [(object)['id' => 0, 'name' => 'Mặc định chung']];
        $rows = array_merge($rows, DB::select('SELECT id, name FROM branches WHERE status = 1'
            . ($ids === null ? '' : ' AND id IN (' . implode(',', $ids) . ')') . ' ORDER BY id'));
        $data = [];
        foreach ($rows as $b) {
            $s = $saved->get($b->id);
            $data[] = [
                'branch_id' => $b->id, 'name' => $b->name, 'can_edit' => $b->id ? true : $ids === null,
                'signer_name' => data_get($s, 'signer_name'), 'signer_position' => data_get($s, 'signer_position'),
                'work_location' => data_get($s, 'work_location'), 'effective' => HrmContractPrint::signer($b->id),
            ];
        }
        return $this->ok($data);
    }

    public function saveSigner(Request $request)
    {
        if ($deny = $this->guard(HrmAccess::canManage())) return $deny;
        $branchId = (int)$request->input('branch_id');
        $ids = HrmAccess::branchIds();
        if ($ids !== null && !in_array($branchId, $ids, true)) return $this->fail('Bạn không có quyền sửa cấu hình này');
        if ($branchId && !DB::table('branches')->where('id', $branchId)->exists()) return $this->fail('Trung tâm không tồn tại');
        $now = date('Y-m-d H:i:s');
        $row = [
            'signer_name' => $this->str($request, 'signer_name'),
            'signer_position' => $this->str($request, 'signer_position'),
            'work_location' => $this->str($request, 'work_location', 500),
            'updator_id' => Auth::id(),
            'updated_at' => $now,
        ];
        if (!DB::table('hrm_contract_signers')->where('branch_id', $branchId)->exists()) $row['created_at'] = $now;
        DB::table('hrm_contract_signers')->updateOrInsert(['branch_id' => $branchId], $row);
        return $this->ok(null, 'Đã lưu đại diện ký hợp đồng');
    }
}
