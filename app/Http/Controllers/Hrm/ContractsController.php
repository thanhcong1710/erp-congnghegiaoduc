<?php

namespace App\Http\Controllers\Hrm;

use App\Providers\UtilityServiceProvider as u;
use App\Services\HrmAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Hợp đồng lao động (bảng hrm_contracts – khác bảng contracts là HĐ học sinh) */
class ContractsController extends HrmBaseController
{
    public function list(Request $request)
    {
        if ($deny = $this->guard(HrmAccess::canView())) return $deny;
        $today = date('Y-m-d');
        $soon = date('Y-m-d', strtotime('+' . HrmAccess::EXPIRE_DAYS . ' days'));

        $where = ['c.deleted_at IS NULL', HrmAccess::scopeSql('e')];
        $bind = [];
        switch ($request->input('state')) {
            case 'active':
                $where[] = 'c.status = 1 AND (c.end_date IS NULL OR c.end_date >= ?)';
                $bind[] = $today;
                break;
            case 'expiring':
                $where[] = 'c.status = 1 AND c.end_date BETWEEN ? AND ?';
                array_push($bind, $today, $soon);
                break;
            case 'expired':
                $where[] = 'c.status = 1 AND c.end_date < ?';
                $bind[] = $today;
                break;
            case 'terminated':
                $where[] = 'c.status = 0';
                break;
        }
        if ($type = $this->str($request, 'contract_type', 30)) {
            $where[] = 'c.contract_type = ?';
            $bind[] = $type;
        }
        if ((int)$request->input('branch_id') > 0) {
            $where[] = 'e.branch_id = ?';
            $bind[] = (int)$request->input('branch_id');
        }
        if ($kw = $this->str($request, 'keyword', 100)) {
            $where[] = '(c.contract_number LIKE ? OR e.full_name LIKE ? OR e.employee_code LIKE ?)';
            $like = $this->like($kw);
            array_push($bind, $like, $like, $like);
        }
        $from = 'FROM hrm_contracts AS c JOIN hrm_employee_profiles AS e ON e.id = c.employee_id WHERE ' . implode(' AND ', $where);
        $total = (int)DB::selectOne("SELECT COUNT(*) AS c $from", $bind)->c;
        $limit = min(100, max(10, (int)$request->input('limit', 20)));
        $page = max(1, (int)$request->input('page', 1));
        $offset = ($page - 1) * $limit;
        $rows = DB::select("SELECT c.*, e.full_name, e.employee_code, (SELECT name FROM branches WHERE id = e.branch_id) AS branch_name
            $from ORDER BY c.start_date DESC, c.id DESC LIMIT $offset, $limit", $bind);
        if (!HrmAccess::canSalary()) {
            foreach ($rows as $r) unset($r->basic_salary);
        }
        return $this->ok(u::makingPagination($rows, $total, $page, $limit));
    }

    public function save(Request $request)
    {
        if ($deny = $this->guard(HrmAccess::canManage())) return $deny;
        $id = (int)$request->input('id');
        $old = $id ? $this->find($id) : null;
        if ($id && !$old) return $this->fail('Không tìm thấy hợp đồng');
        $employee = HrmAccess::findEmployee($old ? $old->employee_id : $request->input('employee_id'));
        if (!$employee) return $this->fail('Vui lòng chọn nhân sự');

        $type = $this->str($request, 'contract_type', 30);
        if (!$type || !isset(HrmAccess::CONTRACT_TYPES[$type])) return $this->fail('Vui lòng chọn loại hợp đồng');
        $start = $this->date($request, 'start_date');
        $end = $this->date($request, 'end_date');
        if (!$start) return $this->fail('Vui lòng nhập ngày bắt đầu hợp lệ');
        if ($end === false) return $this->fail('Ngày kết thúc không hợp lệ');
        if ($type === 'indefinite') $end = null;
        elseif (!$end) return $this->fail('Vui lòng nhập ngày kết thúc');
        if ($end && $end < $start) return $this->fail('Ngày kết thúc phải sau ngày bắt đầu');

        $number = $this->str($request, 'contract_number', 100);
        if ($number && DB::table('hrm_contracts')->where('contract_number', $number)->where('id', '<>', $id)->whereNull('deleted_at')->exists()) {
            return $this->fail("Số hợp đồng $number đã tồn tại");
        }
        $now = date('Y-m-d H:i:s');
        $row = [
            'contract_type' => $type,
            'start_date' => $start,
            'end_date' => $end,
            'status' => (int)$request->input('status', 1) === 1 ? 1 : 0,
            'note' => $this->str($request, 'note', 500),
            'updated_at' => $now,
        ];
        if ($number) $row['contract_number'] = $number;
        if (HrmAccess::canSalary()) $row['basic_salary'] = $this->money($request, 'basic_salary');

        if ($old) {
            DB::table('hrm_contracts')->where('id', $id)->update($row + ['updator_id' => Auth::id()]);
        } else {
            $id = DB::table('hrm_contracts')->insertGetId($row + ['employee_id' => $employee->id, 'creator_id' => Auth::id(), 'created_at' => $now]);
            if (!$number) {
                DB::table('hrm_contracts')->where('id', $id)->update(['contract_number' => 'HDLD' . date('y') . '-' . str_pad($id, 4, '0', STR_PAD_LEFT)]);
            }
        }
        return $this->ok(['id' => $id], 'Đã lưu hợp đồng lao động');
    }

    public function delete(Request $request)
    {
        if ($deny = $this->guard(HrmAccess::canManage())) return $deny;
        $c = $this->find($request->input('id'));
        if (!$c) return $this->fail('Không tìm thấy hợp đồng');
        $now = date('Y-m-d H:i:s');
        DB::table('hrm_contracts')->where('id', $c->id)->update(['deleted_at' => $now, 'updator_id' => Auth::id()]);
        DB::table('hrm_employee_documents')->where('contract_id', $c->id)->whereNull('deleted_at')->update(['deleted_at' => $now]);
        return $this->ok(null, "Đã xoá hợp đồng {$c->contract_number}");
    }

    private function find($id)
    {
        $c = DB::selectOne('SELECT * FROM hrm_contracts WHERE id = ? AND deleted_at IS NULL', [(int)$id]);
        return $c && HrmAccess::findEmployee($c->employee_id) ? $c : null;
    }
}
