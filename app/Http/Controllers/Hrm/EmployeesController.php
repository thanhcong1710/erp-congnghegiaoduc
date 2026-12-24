<?php

namespace App\Http\Controllers\Hrm;

use App\Providers\UtilityServiceProvider as u;
use App\Services\HrmAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Hồ sơ nhân sự */
class EmployeesController extends HrmBaseController
{
    const SALARY_FIELDS = ['base_salary', 'bank_account', 'bank_name'];

    /** Thay đổi các cột này → ghi lịch sử công tác */
    const TRACKED = [
        'branch_id' => 'branch',
        'department_id' => 'department',
        'job_title_id' => 'title',
        'employee_type' => 'employee_type',
        'work_status' => 'work_status',
        'base_salary' => 'salary',
    ];

    const HISTORY_LABELS = [
        'branch' => 'Chuyển trung tâm',
        'department' => 'Chuyển phòng ban',
        'title' => 'Đổi chức danh',
        'employee_type' => 'Đổi loại nhân sự',
        'work_status' => 'Đổi trạng thái làm việc',
        'salary' => 'Điều chỉnh lương',
        'create' => 'Tạo hồ sơ',
    ];

    public function list(Request $request)
    {
        if ($deny = $this->guard(HrmAccess::canView())) return $deny;
        $scope = HrmAccess::scopeSql('e');
        $today = date('Y-m-d');
        $soon = date('Y-m-d', strtotime('+' . HrmAccess::EXPIRE_DAYS . ' days'));

        // Điều kiện nhanh, dùng chung cho thẻ thống kê và bộ lọc
        $quick = [
            'working' => ["e.work_status = 'working'", []],
            'probation' => ["e.work_status = 'working' AND e.employee_type = 'probation'", []],
            'contract_expiring' => ["e.work_status <> 'resigned' AND EXISTS (SELECT 1 FROM hrm_contracts AS c
                WHERE c.employee_id = e.id AND c.deleted_at IS NULL AND c.status = 1 AND c.sign_status = 'signed' AND c.end_date <= ?
                    AND NOT EXISTS (SELECT 1 FROM hrm_contracts AS n WHERE n.employee_id = e.id AND n.deleted_at IS NULL
                        AND n.status = 1 AND n.sign_status = 'signed' AND (n.end_date IS NULL OR n.end_date > c.end_date)))", [$soon]],
            'missing_docs' => ["e.work_status <> 'resigned' AND e.missing_count > 0", []],
            'birthday' => ["e.work_status <> 'resigned' AND MONTH(e.dob) = ?", [(int)date('n')]],
        ];

        $where = [$scope];
        $bind = [];
        foreach (['branch_id', 'department_id', 'job_title_id'] as $col) {
            if ((int)$request->input($col) > 0) {
                $where[] = "e.$col = ?";
                $bind[] = (int)$request->input($col);
            }
        }
        if ((int)$request->input('branch_id') === -1) $where[] = 'e.branch_id IS NULL';
        foreach (['employee_type', 'work_status'] as $col) {
            if ($v = $this->str($request, $col, 20)) {
                $where[] = "e.$col = ?";
                $bind[] = $v;
            }
        }
        $q = $this->str($request, 'quick', 30);
        if ($q && isset($quick[$q])) {
            $where[] = '(' . $quick[$q][0] . ')';
            $bind = array_merge($bind, $quick[$q][1]);
        }
        if ($kw = $this->str($request, 'keyword', 100)) {
            $where[] = '(e.full_name LIKE ? OR e.employee_code LIKE ? OR e.phone LIKE ? OR e.email LIKE ? OR us.hrm_id LIKE ?)';
            $like = $this->like($kw);
            array_push($bind, $like, $like, $like, $like, $like);
        }

        $from = 'FROM hrm_employee_profiles AS e LEFT JOIN users AS us ON us.id = e.user_id WHERE ' . implode(' AND ', $where);
        $total = (int)DB::selectOne("SELECT COUNT(*) AS c $from", $bind)->c;
        $limit = min(100, max(10, (int)$request->input('limit', 20)));
        $page = max(1, (int)$request->input('page', 1));
        $offset = ($page - 1) * $limit;

        $rows = DB::select("SELECT e.id, e.employee_code, e.full_name, e.gender, e.dob, e.phone, e.email, e.branch_id,
                e.employee_type, e.work_status, e.start_date, e.probation_end_date, e.resigned_date, e.missing_count,
                us.hrm_id AS login_code,
                (SELECT name FROM branches WHERE id = e.branch_id) AS branch_name,
                (SELECT name FROM hrm_departments WHERE id = e.department_id) AS department_name,
                (SELECT name FROM hrm_job_titles WHERE id = e.job_title_id) AS title_name
            $from ORDER BY FIELD(e.work_status, 'working', 'paused', 'resigned'), e.id DESC LIMIT $offset, $limit", $bind);
        foreach ($rows as $r) {
            $r->probation_overdue = $r->employee_type === 'probation' && $r->work_status === 'working'
                && $r->probation_end_date && $r->probation_end_date < $today;
        }

        $summary = [];
        foreach ($quick as $key => list($cond, $b)) {
            $summary[$key] = (int)DB::selectOne("SELECT COUNT(*) AS c FROM hrm_employee_profiles AS e WHERE $scope AND ($cond)", $b)->c;
        }

        $data = u::makingPagination($rows, $total, $page, $limit);
        $data->summary = $summary;
        return $this->ok($data);
    }

    public function show($id)
    {
        if ($deny = $this->guard(HrmAccess::canView())) return $deny;
        $e = HrmAccess::findEmployee($id);
        if (!$e) return $this->fail('Không tìm thấy hồ sơ nhân sự');
        $salary = HrmAccess::canSalary();
        if (!$salary) {
            foreach (self::SALARY_FIELDS as $f) unset($e->$f);
        }
        $e->received_docs = json_decode($e->received_docs ?: '[]', true) ?: [];
        $e->user = $e->user_id ? DB::selectOne('SELECT id, name, hrm_id, email, role_name, status FROM users WHERE id = ?', [$e->user_id]) : null;

        $contracts = DB::select('SELECT * FROM hrm_contracts WHERE employee_id = ? AND deleted_at IS NULL ORDER BY start_date DESC, id DESC', [$e->id]);
        $documents = DB::select('SELECT d.id, d.contract_id, d.document_type, d.title, d.file_name, d.file_size, d.expiry_date, d.created_at,
                us.name AS creator_name
            FROM hrm_employee_documents AS d LEFT JOIN users AS us ON us.id = d.creator_id
            WHERE d.employee_id = ? AND d.deleted_at IS NULL ORDER BY d.id DESC', [$e->id]);
        $history = DB::select('SELECT h.*, us.name AS creator_name FROM hrm_employment_history AS h
            LEFT JOIN users AS us ON us.id = h.creator_id WHERE h.employee_id = ? ORDER BY h.effective_date DESC, h.id DESC', [$e->id]);

        foreach ($contracts as $c) HrmAccess::maskContract($c);
        if (!$salary) {
            $documents = array_values(array_filter($documents, function ($d) { return !HrmAccess::isSensitiveDoc($d); }));
            $history = array_values(array_filter($history, function ($h) { return $h->type !== 'salary'; }));
        }
        foreach ($history as $h) $h->type_label = self::HISTORY_LABELS[$h->type] ?? $h->type;

        return $this->ok(['employee' => $e, 'contracts' => $contracts, 'documents' => $documents, 'history' => $history]);
    }

    public function save(Request $request)
    {
        if ($deny = $this->guard(HrmAccess::canManage())) return $deny;
        $id = (int)$request->input('id');
        $old = $id ? HrmAccess::findEmployee($id) : null;
        if ($id && !$old) return $this->fail('Không tìm thấy hồ sơ nhân sự');

        $row = ['full_name' => $this->str($request, 'full_name')];
        if (!$row['full_name']) return $this->fail('Vui lòng nhập họ tên nhân sự');
        foreach (['email' => 255, 'id_card_number' => 30, 'id_card_place' => 255, 'address' => 500, 'current_address' => 500,
            'education' => 255, 'tax_code' => 30, 'insurance_number' => 30, 'emergency_contact_name' => 255, 'emergency_contact_phone' => 20,
            'emergency_contact_relation' => 100, 'phone' => 20, 'note' => 5000] as $f => $max) {
            $row[$f] = $this->str($request, $f, $max);
        }
        if ($row['email'] && !filter_var($row['email'], FILTER_VALIDATE_EMAIL)) return $this->fail('Email không hợp lệ');

        foreach (['dob' => 'Ngày sinh', 'id_card_date' => 'Ngày cấp CCCD', 'start_date' => 'Ngày vào làm',
            'probation_start_date' => 'Ngày bắt đầu thử việc', 'probation_end_date' => 'Ngày kết thúc thử việc',
            'resigned_date' => 'Ngày nghỉ việc'] as $f => $label) {
            $row[$f] = $this->date($request, $f);
            if ($row[$f] === false) return $this->fail("$label không hợp lệ");
        }
        if ($row['probation_start_date'] && $row['probation_end_date'] && $row['probation_end_date'] < $row['probation_start_date']) {
            return $this->fail('Ngày kết thúc thử việc phải sau ngày bắt đầu');
        }

        $gender = (int)$request->input('gender');
        $row['gender'] = isset(HrmAccess::GENDERS[$gender]) ? $gender : null;
        foreach (['employee_type' => HrmAccess::EMPLOYEE_TYPES, 'work_status' => HrmAccess::WORK_STATUSES] as $f => $allowed) {
            $row[$f] = $this->str($request, $f, 20);
            if (!$row[$f] || !isset($allowed[$row[$f]])) return $this->fail('Loại nhân sự hoặc trạng thái làm việc không hợp lệ');
        }
        if ($row['work_status'] === 'resigned') {
            if (!$row['resigned_date']) return $this->fail('Vui lòng nhập ngày nghỉ việc');
            $row['resigned_reason'] = $this->str($request, 'resigned_reason', 500);
        } else {
            $row['resigned_date'] = $row['resigned_reason'] = null;
        }

        foreach (['department_id' => 'hrm_departments', 'job_title_id' => 'hrm_job_titles', 'branch_id' => 'branches'] as $f => $table) {
            $row[$f] = (int)$request->input($f) ?: null;
            if ($row[$f] && !DB::table($table)->where('id', $row[$f])->exists()) return $this->fail('Trung tâm, phòng ban hoặc chức danh không tồn tại');
        }
        $branches = HrmAccess::branchIds();
        if ($branches !== null && !in_array((int)$row['branch_id'], $branches, true)) {
            return $this->fail('Vui lòng chọn trung tâm thuộc phạm vi quản lý của bạn');
        }

        $code = $this->str($request, 'employee_code', 50);
        if ($code && DB::table('hrm_employee_profiles')->where('employee_code', $code)->where('id', '<>', $id)->exists()) {
            return $this->fail("Mã nhân sự $code đã được sử dụng");
        }
        if ($code) $row['employee_code'] = $code;

        $row['user_id'] = (int)$request->input('user_id') ?: null;
        if ($row['user_id'] && (!$old || (int)$old->user_id !== $row['user_id'])
            && !in_array($row['user_id'], array_map(function ($x) { return (int)$x->id; }, $this->freeUsers()), true)) {
            return $this->fail('Tài khoản không tồn tại, ngoài phạm vi của bạn hoặc đã liên kết với hồ sơ khác');
        }

        // Không có quyền lương → giữ nguyên giá trị cũ, không nhận từ request
        if (HrmAccess::canSalary()) {
            $row['base_salary'] = $this->money($request, 'base_salary');
            $row['bank_account'] = $this->str($request, 'bank_account', 50);
            $row['bank_name'] = $this->str($request, 'bank_name');
        }

        $effective = $this->date($request, 'effective_date') ?: date('Y-m-d');
        $id = DB::transaction(function () use ($id, $row, $old, $effective) {
            $now = date('Y-m-d H:i:s');
            if ($old) {
                DB::table('hrm_employee_profiles')->where('id', $id)->update($row + ['updated_at' => $now, 'updator_id' => Auth::id()]);
                $this->logChanges($old, $row, $effective);
                return $id;
            }
            return $this->create($row);
        });
        return $this->ok(['id' => $id], $old ? 'Đã cập nhật hồ sơ nhân sự' : 'Đã thêm hồ sơ nhân sự');
    }

    /** Cập nhật checklist giấy tờ đã nộp */
    public function checklist(Request $request)
    {
        if ($deny = $this->guard(HrmAccess::canManage())) return $deny;
        $e = HrmAccess::findEmployee($request->input('id'));
        if (!$e) return $this->fail('Không tìm thấy hồ sơ nhân sự');
        list($json, $missing) = HrmAccess::packDocs($request->input('received_docs', []));
        DB::table('hrm_employee_profiles')->where('id', $e->id)
            ->update(['received_docs' => $json, 'missing_count' => $missing, 'updated_at' => date('Y-m-d H:i:s'), 'updator_id' => Auth::id()]);
        return $this->ok(['missing_count' => $missing], 'Đã cập nhật checklist giấy tờ');
    }

    /** Xoá mềm; trả lại mã nhân sự + tài khoản liên kết để dùng cho hồ sơ khác */
    public function delete(Request $request)
    {
        if ($deny = $this->guard(HrmAccess::canManage())) return $deny;
        $e = HrmAccess::findEmployee($request->input('id'));
        if (!$e) return $this->fail('Không tìm thấy hồ sơ nhân sự');
        DB::table('hrm_employee_profiles')->where('id', $e->id)->update([
            'deleted_at' => date('Y-m-d H:i:s'),
            'updator_id' => Auth::id(),
            'user_id' => null,
            'employee_code' => mb_substr((string)$e->employee_code, 0, 35) . '#del' . $e->id,
        ]);
        return $this->ok(null, "Đã xoá hồ sơ {$e->full_name}");
    }

    /** Tài khoản ERP chưa có hồ sơ (để liên kết hoặc tạo hồ sơ hàng loạt) */
    public function users()
    {
        if ($deny = $this->guard(HrmAccess::canManage())) return $deny;
        return $this->ok($this->freeUsers());
    }

    /** Tạo hồ sơ hàng loạt từ tài khoản ERP: mã nhân sự = mã đăng nhập, trung tâm = trung tâm của tài khoản */
    public function importUsers(Request $request)
    {
        if ($deny = $this->guard(HrmAccess::canManage())) return $deny;
        $ids = array_map('intval', array_filter((array)$request->input('user_ids', []), 'is_scalar'));
        $users = array_filter($this->freeUsers(), function ($x) use ($ids) { return in_array((int)$x->id, $ids, true); });
        if (!$users) return $this->fail('Vui lòng chọn ít nhất 1 tài khoản');

        DB::transaction(function () use ($users) {
            $allowed = HrmAccess::branchIds();
            foreach ($users as $x) {
                $branches = array_values(array_filter(array_map('intval', explode(',', (string)$x->branch_ids))));
                if ($allowed !== null) $branches = array_values(array_intersect($branches, $allowed));
                $row = [
                    'full_name' => $x->name,
                    'user_id' => (int)$x->id,
                    'phone' => $x->phone ? mb_substr($x->phone, 0, 20) : null,
                    'email' => $x->email,
                    // Tài khoản nhiều trung tâm: admin để trống tự chọn sau, người khác lấy trung tâm đầu trong phạm vi
                    'branch_id' => $branches && ($allowed !== null || count($branches) === 1) ? $branches[0] : null,
                    'employee_type' => 'fulltime',
                    'work_status' => 'working',
                ];
                $taken = $x->hrm_id && DB::table('hrm_employee_profiles')->where('employee_code', $x->hrm_id)->exists();
                if ($x->hrm_id && !$taken) $row['employee_code'] = mb_substr($x->hrm_id, 0, 50);
                $this->create($row);
            }
        });
        return $this->ok(null, 'Đã tạo ' . count($users) . ' hồ sơ nhân sự');
    }

    private function freeUsers()
    {
        $ids = HrmAccess::branchIds();
        $cond = $ids === null ? '' : ' AND EXISTS (SELECT 1 FROM branch_has_user AS b WHERE b.user_id = us.id AND b.branch_id IN (' . implode(',', $ids) . '))';
        return DB::select("SELECT us.id, us.name, us.hrm_id, us.phone, us.email, us.role_name,
                (SELECT GROUP_CONCAT(b.branch_id ORDER BY b.branch_id) FROM branch_has_user AS b WHERE b.user_id = us.id) AS branch_ids
            FROM users AS us
            WHERE us.status = 1 AND us.deleted_at IS NULL
                AND NOT EXISTS (SELECT 1 FROM hrm_employee_profiles AS e WHERE e.user_id = us.id) $cond
            ORDER BY us.name");
    }

    private function create($row)
    {
        list($json, $missing) = HrmAccess::packDocs([]);
        $now = date('Y-m-d H:i:s');
        $id = DB::table('hrm_employee_profiles')->insertGetId($row + [
            'received_docs' => $json, 'missing_count' => $missing, 'creator_id' => Auth::id(), 'created_at' => $now, 'updated_at' => $now,
        ]);
        if (empty($row['employee_code'])) {
            $n = $id;
            do {
                $code = 'NV' . str_pad($n++, 4, '0', STR_PAD_LEFT);
            } while (DB::table('hrm_employee_profiles')->where('employee_code', $code)->exists());
            DB::table('hrm_employee_profiles')->where('id', $id)->update(['employee_code' => $code]);
        }
        $this->history($id, 'create', null, null, !empty($row['start_date']) ? $row['start_date'] : date('Y-m-d'));
        return $id;
    }

    private function logChanges($old, $row, $effective)
    {
        foreach (self::TRACKED as $col => $type) {
            if (!array_key_exists($col, $row) || (string)$old->$col === (string)$row[$col]) continue;
            $date = $type === 'work_status' && $row['work_status'] === 'resigned' ? $row['resigned_date'] : $effective;
            $note = $type === 'work_status' ? $row['resigned_reason'] : null;
            $this->history($old->id, $type, $this->display($type, $old->$col), $this->display($type, $row[$col]), $date, $note);
        }
    }

    private function display($type, $value)
    {
        if ($value === null || $value === '') return null;
        $tables = ['branch' => 'branches', 'department' => 'hrm_departments', 'title' => 'hrm_job_titles'];
        if (isset($tables[$type])) return DB::table($tables[$type])->where('id', $value)->value('name');
        if ($type === 'employee_type') return HrmAccess::EMPLOYEE_TYPES[$value] ?? $value;
        if ($type === 'work_status') return HrmAccess::WORK_STATUSES[$value] ?? $value;
        return number_format((float)$value) . 'đ';
    }

    private function history($employeeId, $type, $from, $to, $date, $note = null)
    {
        $now = date('Y-m-d H:i:s');
        DB::table('hrm_employment_history')->insert([
            'employee_id' => $employeeId, 'type' => $type, 'from_value' => $from, 'to_value' => $to, 'effective_date' => $date,
            'note' => $note, 'creator_id' => Auth::id(), 'created_at' => $now, 'updated_at' => $now,
        ]);
    }
}
