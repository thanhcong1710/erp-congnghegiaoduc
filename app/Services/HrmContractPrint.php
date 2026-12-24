<?php

namespace App\Services;

use App\Providers\UtilityServiceProvider as u;
use Illuminate\Support\Facades\DB;

/**
 * In hợp đồng lao động: HĐLĐ chung (main) + phụ lục lương theo chức danh.
 * Mẫu nằm ở resources/hrm-contracts/{mã}.html (sinh từ file Word của công ty), chỗ điền dạng {{ten_bien}}.
 */
class HrmContractPrint
{
    /** mã => name, salary: lương cơ bản trong mẫu (null = tự nhập), locked: mẫu có bảng bậc nên không đổi lương cơ bản, fields: khoản cần nhập thêm */
    const TEMPLATES = [
        'sale' => ['name' => 'Chuyên viên tư vấn tuyển sinh', 'salary' => 5500000, 'locked' => true, 'fields' => []],
        'sale_leader' => ['name' => 'Trưởng nhóm tư vấn tuyển sinh', 'salary' => 6000000, 'locked' => true, 'fields' => []],
        'teacher' => ['name' => 'Giáo viên', 'salary' => null, 'locked' => false, 'fields' => ['compliance_salary', 'hour_rate']],
        'teacher_leader' => ['name' => 'Trưởng nhóm giáo viên', 'salary' => 8000000, 'locked' => false, 'fields' => ['compliance_salary', 'hour_rate']],
        'cs' => ['name' => 'Chăm sóc khách hàng', 'salary' => 5500000, 'locked' => false, 'fields' => ['compliance_salary']],
        'cs_leader' => ['name' => 'Trưởng nhóm chăm sóc khách hàng', 'salary' => 5500000, 'locked' => false, 'fields' => ['compliance_salary']],
        'marketing' => ['name' => 'Marketing', 'salary' => 5500000, 'locked' => false, 'fields' => ['kpi_salary']],
        'center_manager' => ['name' => 'Quản lý trung tâm', 'salary' => 6000000, 'locked' => true, 'fields' => []],
    ];

    const SALARY_FIELDS = [
        'compliance_salary' => 'Lương tuân thủ (đ/tháng)',
        'hour_rate' => 'Đơn giá giờ vượt định mức (đ/giờ)',
        'kpi_salary' => 'Lương KPI (đ/tháng)',
    ];

    /** Thông tin cá nhân bắt buộc để in */
    const PERSONAL_FIELDS = [
        'dob' => 'Ngày sinh',
        'id_card_number' => 'Số CCCD',
        'id_card_date' => 'Ngày cấp CCCD',
        'address' => 'Địa chỉ thường trú',
    ];

    const COMPANY_ADDRESS = 'VP 4.5-4.6 - Tầng 4 - Tòa nhà T4 Thăng Long Victory, Khu ĐTM Nam An Khánh, xã An Khánh, TP. Hà Nội';
    /** Đại diện công ty ký khi chưa cấu hình ở /hrm/catalogs */
    const SIGNER_NAME = 'Nguyễn Cao Hoạt';
    const SIGNER_POSITION = 'Tổng Giám đốc';
    const DEFAULT_ID_PLACE = 'Cục CSQLHC về TTXH';
    const DOTS = '………………………………';

    /** Đại diện ký + địa điểm làm việc của trung tâm; ô nào trống lấy theo mặc định chung */
    public static function signer($branchId)
    {
        $rows = DB::table('hrm_contract_signers')->whereIn('branch_id', [0, (int)$branchId])->get()->keyBy('branch_id');
        $pick = function ($field) use ($rows, $branchId) {
            return data_get($rows->get((int)$branchId), $field) ?: data_get($rows->get(0), $field);
        };
        $own = data_get($rows->get((int)$branchId), 'work_location');
        return [
            'signer_name' => $pick('signer_name') ?: self::SIGNER_NAME,
            'signer_position' => $pick('signer_position') ?: self::SIGNER_POSITION,
            'work_location' => $own ?: ($branchId ? PrintInfo::branch($branchId)['address'] : self::COMPANY_ADDRESS),
        ];
    }

    /** Những thông tin còn thiếu để in */
    public static function missing($c, $e)
    {
        $out = [];
        foreach (self::PERSONAL_FIELDS as $f => $label) {
            if (!$e->$f) $out[] = $label;
        }
        if (!$c->contract_date) $out[] = 'Ngày lập hợp đồng';
        if (!$c->work_location) $out[] = 'Địa điểm làm việc';
        if (!$c->basic_salary) $out[] = 'Lương cơ bản';
        $t = self::TEMPLATES[$c->annex_template] ?? null;
        if ($t) {
            if (!$c->annex_date) $out[] = 'Ngày hiệu lực phụ lục';
            $salary = self::salaryData($c);
            foreach ($t['fields'] as $f) {
                if (empty($salary[$f])) $out[] = self::SALARY_FIELDS[$f];
            }
        }
        return $out;
    }

    public static function salaryData($c)
    {
        return json_decode($c->salary_data ?: '[]', true) ?: [];
    }

    /** Các phần cần in: [['code', 'title', 'html']] – mọi giá trị đều được escape */
    public static function render($c, $e)
    {
        $date = function ($v) { return $v ? date('d/m/Y', strtotime($v)) : '……/……/………'; };
        $money = function ($v) { return $v ? number_format((float)$v) : self::DOTS; };
        $salary = self::salaryData($c);
        $words = $c->basic_salary ? trim(u::convert_number_to_words((int)$c->basic_salary)) : '';
        if ($words !== '' && !preg_match('/đồng$/u', $words)) $words .= ' đồng';
        $probation = $c->contract_type === 'probation';
        $signer = self::signer($e->branch_id);
        $signerPosition = $c->signer_position ?: $signer['signer_position'];
        $vars = [
            'contract_number' => $c->contract_number,
            'annex_number' => $c->annex_number ?: 'PL - ' . $c->contract_number,
            'contract_date' => $date($c->contract_date),
            'annex_date' => $date($c->annex_date),
            'signer_name' => $c->signer_name ?: $signer['signer_name'],
            'signer_position' => $signerPosition,
            'signer_title' => mb_strtoupper($signerPosition),
            'full_name' => mb_strtoupper($e->full_name),
            'dob' => $date($e->dob),
            'id_card_number' => $e->id_card_number ?: self::DOTS,
            'id_card_date' => $date($e->id_card_date),
            'id_card_place' => $e->id_card_place ?: self::DEFAULT_ID_PLACE,
            'address' => $e->address ?: self::DOTS,
            'current_address' => $e->current_address ?: ($e->address ?: self::DOTS),
            'box_probation' => $probation ? '☑' : '☐',
            'box_official' => $probation ? '☐' : '☑',
            'term' => self::term($c->start_date, $c->end_date),
            'work_location' => $c->work_location ?: self::DOTS,
            'basic_salary' => $money($c->basic_salary),
            'basic_salary_words' => $words !== '' ? $words : self::DOTS,
        ];
        foreach (self::SALARY_FIELDS as $f => $label) $vars[$f] = $money($salary[$f] ?? 0);
        $map = [];
        foreach ($vars as $k => $v) $map['{{' . $k . '}}'] = e($v);

        $parts = [['code' => 'main', 'title' => 'Hợp đồng lao động', 'html' => strtr(self::template('main'), $map)]];
        if (isset(self::TEMPLATES[$c->annex_template])) {
            $parts[] = ['code' => 'annex', 'title' => 'Phụ lục ' . self::TEMPLATES[$c->annex_template]['name'], 'html' => strtr(self::template($c->annex_template), $map)];
        }
        return $parts;
    }

    /** "12 tháng, từ ngày … đến ngày …" */
    public static function term($start, $end)
    {
        $from = 'từ ngày ' . date('d/m/Y', strtotime($start));
        if (!$end) return "Không xác định thời hạn, $from";
        // Cùng cách tính ngày kết thúc với form hợp đồng: 2 tháng từ 31/12 → 28/02
        $day = (int)substr($start, 8, 2);
        $length = '';
        for ($m = 1; $m <= 60 && $length === ''; $m++) {
            $first = new \DateTime(substr($start, 0, 8) . '01');
            $first->modify("+$m months");
            $last = (int)$first->format('t');
            $expect = $day > $last ? $first->modify('last day of this month') : $first->modify('+' . ($day - 2) . ' days');
            if ($expect->format('Y-m-d') === $end) $length = sprintf('%02d tháng', $m);
        }
        if ($length === '') $length = ((new \DateTime($start))->diff(new \DateTime($end))->days + 1) . ' ngày';
        return "$length, $from đến ngày " . date('d/m/Y', strtotime($end));
    }

    /** Số tiếp theo trong năm: 0001/2026/HĐLĐ-STEMKey (tính cả hợp đồng đã xoá để không dùng lại số) */
    public static function nextNumber($year)
    {
        $suffix = "/$year/HĐLĐ-STEMKey";
        $max = DB::selectOne('SELECT MAX(CAST(contract_number AS UNSIGNED)) AS m FROM hrm_contracts WHERE contract_number LIKE ?', ['%' . $suffix])->m;
        return str_pad((int)$max + 1, 4, '0', STR_PAD_LEFT) . $suffix;
    }

    private static function template($code)
    {
        return file_get_contents(resource_path("hrm-contracts/$code.html"));
    }
}
