<?php

namespace App\Http\Controllers\Hrm;

use App\Providers\UtilityServiceProvider as u;
use App\Services\HrmAccess;
use App\Services\HrmContractPrint;
use App\Services\PrintInfo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Hợp đồng lao động (bảng hrm_contracts – khác bảng contracts là HĐ học sinh).
 * Luồng: Nháp → in (Chờ ký) → tải bản scan đã ký lên (Đã ký, khoá sửa nội dung).
 */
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
            case 'draft':
            case 'waiting':
                $where[] = 'c.status = 1 AND c.sign_status = ?';
                $bind[] = $request->input('state');
                break;
            case 'active':
                $where[] = 'c.status = 1 AND c.sign_status = \'signed\' AND (c.end_date IS NULL OR c.end_date >= ?)';
                $bind[] = $today;
                break;
            case 'expiring':
                $where[] = 'c.status = 1 AND c.sign_status = \'signed\' AND c.end_date BETWEEN ? AND ?';
                array_push($bind, $today, $soon);
                break;
            case 'expired':
                $where[] = 'c.status = 1 AND c.sign_status = \'signed\' AND c.end_date < ?';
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
        foreach ($rows as $r) HrmAccess::maskContract($r);
        return $this->ok(u::makingPagination($rows, $total, $page, $limit));
    }

    /** Dữ liệu mở form: hợp đồng đang sửa (nếu có), thông tin cá nhân để in, giá trị mặc định theo chức danh + trung tâm */
    public function form(Request $request)
    {
        if ($deny = $this->guard(HrmAccess::canManage())) return $deny;
        $c = (int)$request->input('id') ? $this->find($request->input('id')) : null;
        if ((int)$request->input('id') && !$c) return $this->fail('Không tìm thấy hợp đồng');
        $e = HrmAccess::findEmployee($c ? $c->employee_id : $request->input('employee_id'));
        if (!$e) return $this->fail('Không tìm thấy hồ sơ nhân sự');

        $title = $e->job_title_id ? DB::table('hrm_job_titles')->where('id', $e->job_title_id)->first() : null;
        $personal = [];
        foreach (HrmContractPrint::PERSONAL_FIELDS as $f => $label) $personal[] = ['key' => $f, 'label' => $label, 'value' => $e->$f];
        $defaults = HrmContractPrint::signer($e->branch_id) + ['annex_template' => data_get($title, 'contract_template')];
        if (HrmAccess::canSalary()) $defaults['basic_salary'] = $e->base_salary;
        return $this->ok([
            'contract' => $c ? HrmAccess::maskContract($c) : null,
            'employee' => ['id' => $e->id, 'full_name' => $e->full_name, 'employee_code' => $e->employee_code, 'employee_type' => $e->employee_type,
                'title_name' => data_get($title, 'name'), 'start_date' => $e->start_date,
                'probation_start_date' => $e->probation_start_date, 'probation_end_date' => $e->probation_end_date],
            'personal' => $personal,
            'defaults' => $defaults,
        ]);
    }

    public function save(Request $request)
    {
        if ($deny = $this->guard(HrmAccess::canManage())) return $deny;
        $id = (int)$request->input('id');
        $old = $id ? $this->find($id) : null;
        if ($id && !$old) return $this->fail('Không tìm thấy hợp đồng');
        $now = date('Y-m-d H:i:s');
        $manage = [
            'status' => (int)$request->input('status', 1) === 1 ? 1 : 0,
            'note' => $this->str($request, 'note', 500),
        ];
        // Đã ký: chỉ còn đổi được trạng thái + ghi chú
        if ($old && $old->sign_status === 'signed') {
            DB::table('hrm_contracts')->where('id', $id)->update($manage + ['updated_at' => $now, 'updator_id' => Auth::id()]);
            return $this->ok(['id' => $id], 'Đã lưu trạng thái và ghi chú (hợp đồng đã ký không sửa được nội dung)');
        }

        $employee = HrmAccess::findEmployee($old ? $old->employee_id : $request->input('employee_id'));
        if (!$employee) return $this->fail('Vui lòng chọn nhân sự');

        $type = $this->str($request, 'contract_type', 30);
        if (!$type || !isset(HrmAccess::CONTRACT_TYPES[$type])) return $this->fail('Vui lòng chọn loại hợp đồng');
        $dates = [];
        foreach (['start_date' => 'Ngày bắt đầu', 'end_date' => 'Ngày kết thúc', 'contract_date' => 'Ngày lập hợp đồng', 'annex_date' => 'Ngày hiệu lực phụ lục'] as $f => $label) {
            $dates[$f] = $this->date($request, $f);
            if ($dates[$f] === false) return $this->fail("$label không hợp lệ");
        }
        if (!$dates['start_date']) return $this->fail('Vui lòng nhập ngày bắt đầu hợp lệ');
        if ($type === 'indefinite') $dates['end_date'] = null;
        elseif (!$dates['end_date']) return $this->fail('Vui lòng nhập ngày kết thúc');
        if ($dates['end_date'] && $dates['end_date'] < $dates['start_date']) return $this->fail('Ngày kết thúc phải sau ngày bắt đầu');
        $dates['contract_date'] = $dates['contract_date'] ?: date('Y-m-d');
        $dates['annex_date'] = $dates['annex_date'] ?: $dates['start_date'];

        $number = $this->str($request, 'contract_number', 100);
        if ($number && DB::table('hrm_contracts')->where('contract_number', $number)->where('id', '<>', $id)->whereNull('deleted_at')->exists()) {
            return $this->fail("Số hợp đồng $number đã tồn tại");
        }
        $template = $this->str($request, 'annex_template', 30);
        if ($template && !isset(HrmContractPrint::TEMPLATES[$template])) return $this->fail('Mẫu phụ lục không hợp lệ');

        $row = $dates + [
            'contract_type' => $type,
            'annex_template' => $template,
            'annex_number' => $this->str($request, 'annex_number', 100),
            'work_location' => $this->str($request, 'work_location', 500),
            'signer_name' => $this->str($request, 'signer_name'),
            'signer_position' => $this->str($request, 'signer_position'),
        ];
        if ($number) $row['contract_number'] = $number;
        if (HrmAccess::canSalary()) {
            $row['basic_salary'] = $this->money($request, 'basic_salary');
            $salary = [];
            foreach ($template ? HrmContractPrint::TEMPLATES[$template]['fields'] : [] as $f) $salary[$f] = $this->money($request, $f);
            $row['salary_data'] = $salary ? json_encode($salary) : null;
        }
        // Phụ lục có bảng lương theo bậc: lương cơ bản cố định theo mẫu
        if ($template && HrmContractPrint::TEMPLATES[$template]['locked']) $row['basic_salary'] = HrmContractPrint::TEMPLATES[$template]['salary'];

        // Bổ sung thông tin cá nhân còn thiếu ngay trong form hợp đồng (chỉ ô đang trống, không ghi đè hồ sơ)
        $personal = [];
        foreach (HrmContractPrint::PERSONAL_FIELDS as $f => $label) {
            if ($employee->$f) continue;
            $v = in_array($f, ['dob', 'id_card_date'], true) ? $this->date($request, $f) : $this->str($request, $f, $f === 'address' ? 500 : 30);
            if ($v === false) return $this->fail("$label không hợp lệ");
            if ($v) $personal[$f] = $v;
        }

        // Đang chờ ký mà sửa nội dung → bản giấy đã in không còn đúng, phải in lại
        $reprint = false;
        if ($old && $old->sign_status === 'waiting') {
            $reprint = (bool)$personal;
            foreach ($row as $k => $v) $reprint = $reprint || (string)$old->$k !== (string)$v;
            if ($reprint) $row += ['sign_status' => 'draft', 'printed_at' => null];
        }

        $id = DB::transaction(function () use ($old, $id, $row, $manage, $personal, $employee, $number, $now) {
            if ($personal) {
                DB::table('hrm_employee_profiles')->where('id', $employee->id)->update($personal + ['updated_at' => $now, 'updator_id' => Auth::id()]);
            }
            $row += $manage + ['updated_at' => $now];
            if ($old) {
                DB::table('hrm_contracts')->where('id', $id)->update($row + ['updator_id' => Auth::id()]);
                return $id;
            }
            if (!$number) $row['contract_number'] = HrmContractPrint::nextNumber(substr($row['contract_date'], 0, 4));
            return DB::table('hrm_contracts')->insertGetId($row + ['employee_id' => $employee->id, 'creator_id' => Auth::id(), 'created_at' => $now]);
        });
        return $this->ok(['id' => $id], $reprint ? 'Đã lưu. Nội dung thay đổi nên hợp đồng về Nháp, vui lòng in lại' : 'Đã lưu hợp đồng lao động');
    }

    /** Xem bản in: Nháp → dựng theo dữ liệu hiện tại; đã in → đúng nội dung lúc in */
    public function printView($id)
    {
        if ($deny = $this->guard(HrmAccess::canSalary())) return $deny;
        $c = $this->find($id);
        if (!$c) return $this->fail('Không tìm thấy hợp đồng');
        return $this->printData($c);
    }

    /** Bấm In: lưu lại nội dung in, chuyển Nháp → Chờ ký */
    public function printConfirm(Request $request)
    {
        if ($deny = $this->guard(HrmAccess::canManage() && HrmAccess::canSalary())) return $deny;
        $c = $this->find($request->input('id'));
        if (!$c) return $this->fail('Không tìm thấy hợp đồng');
        if ((int)$c->status !== 1) return $this->fail('Hợp đồng đã huỷ hoặc chấm dứt');
        if ($c->contract_type === 'collaborator') return $this->fail('Chưa có mẫu in cho hợp đồng cộng tác viên');
        if ($c->sign_status === 'draft') {
            $e = HrmAccess::findEmployee($c->employee_id);
            if ($missing = HrmContractPrint::missing($c, $e)) return $this->fail('Còn thiếu: ' . implode(', ', $missing));
            $now = date('Y-m-d H:i:s');
            DB::transaction(function () use ($c, $e, $now) {
                DB::table('hrm_contract_prints')->insert([
                    'contract_id' => $c->id, 'creator_id' => Auth::id(), 'created_at' => $now,
                    'content' => json_encode(HrmContractPrint::render($c, $e), JSON_UNESCAPED_UNICODE),
                ]);
                DB::table('hrm_contracts')->where('id', $c->id)->update(['sign_status' => 'waiting', 'printed_at' => $now, 'updated_at' => $now, 'updator_id' => Auth::id()]);
            });
            $c = $this->find($c->id);
        }
        return $this->printData($c);
    }

    private function printData($c)
    {
        if ($c->contract_type === 'collaborator') return $this->fail('Chưa có mẫu in cho hợp đồng cộng tác viên');
        $e = HrmAccess::findEmployee($c->employee_id);
        $missing = [];
        if ($c->sign_status === 'draft') {
            $parts = HrmContractPrint::render($c, $e);
            $missing = HrmContractPrint::missing($c, $e);
        } else {
            $p = DB::table('hrm_contract_prints')->where('contract_id', $c->id)->orderByDesc('id')->first();
            if (!$p || !$c->printed_at) return $this->fail('Hợp đồng này ký ngoài phần mềm, vui lòng xem bản scan đính kèm');
            $parts = json_decode($p->content, true);
        }
        return $this->ok([
            'id' => $c->id, 'employee_id' => $c->employee_id, 'contract_number' => $c->contract_number, 'full_name' => $e->full_name,
            'status' => (int)$c->status, 'sign_status' => $c->sign_status, 'printed_at' => $c->printed_at,
            'parts' => $parts, 'missing' => $missing, 'can_print' => HrmAccess::canManage(),
            'print_info' => ['company' => PrintInfo::COMPANY, 'address' => HrmContractPrint::COMPANY_ADDRESS, 'hotline' => PrintInfo::HOTLINE],
        ]);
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
