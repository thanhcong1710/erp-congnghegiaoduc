<?php

namespace App\Http\Controllers;

use App\Enums\TrainingTeam;
use App\Providers\UtilityServiceProvider as u;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as x;
use PhpOffice\PhpSpreadsheet\Exception;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Illuminate\Http\Request;
use App\Models\ProcessExcel;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ExportsController extends Controller
{
    public static function applyStandardTemplate($sheet, $title, $headers, $columnWidths = [])
    {
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);
        
        $colCount = count($headers);
        $lastColStr = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colCount);
        
        // Title
        $sheet->setCellValue('A1', $title);
        $sheet->mergeCells("A1:{$lastColStr}1");
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);

        // Headers
        $hRow = 2;
        $colIndex = 1;
        foreach ($headers as $label) {
            $colStr = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
            $sheet->setCellValue($colStr . $hRow, $label);
            if (isset($columnWidths[$colIndex - 1])) {
                $sheet->getColumnDimension($colStr)->setWidth($columnWidths[$colIndex - 1]);
            }
            $colIndex++;
        }

        $hStyle = [
            'font' => ['bold' => true],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E8E8E8']],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'BBBBBB']]
            ],
        ];
        $sheet->getStyle("A2:{$lastColStr}2")->applyFromArray($hStyle);
        $sheet->getRowDimension(2)->setRowHeight(22);
        
        return $lastColStr;
    }


    public function import(Request $request, $import_id)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $lastColStr = self::applyStandardTemplate($sheet, 'KẾT QUẢ IMPORT ID ' . $import_id . '', array ( 0 => 'Tên phụ huynh', 1 => 'Số điện thoại', 2 => 'Số điện thoại 2', 3 => 'Email', 4 => 'Địa chỉ', 5 => 'Ghi chú', 6 => 'Người phụ trách', 7 => 'Học sinh 1', 8 => 'Ngày sinh học sinh 1', 9 => 'Học sinh 2', 10 => 'Ngày sinh học sinh 2', 11 => 'Trạng thái', 12 => 'Thông tin lỗi',), array ( 0 => '30', 1 => '30', 2 => '30', 3 => '30', 4 => '30', 5 => '30', 6 => '30', 7 => '30', 8 => '30', 9 => '30', 10 => '30', 11 => '30', 12 => '30',));

        for ($i = 0; $i < count($parents); $i++) {
            $x = $i + 3;
            $sheet->setCellValue('A' . $x, $parents[$i]->name);
            $sheet->setCellValue('B' . $x, $parents[$i]->gud_mobile1 ? "'" . $parents[$i]->gud_mobile1 : $parents[$i]->gud_mobile1);
            $sheet->setCellValue('C' . $x, $parents[$i]->gud_mobile2 ? "'" . $parents[$i]->gud_mobile2 : $parents[$i]->gud_mobile2);
            $sheet->setCellValue('D' . $x, $parents[$i]->email);
            $sheet->setCellValue('E' . $x, $parents[$i]->address);
            $sheet->setCellValue('F' . $x, $parents[$i]->note);
            $sheet->setCellValue('G' . $x, $parents[$i]->owner_hrm);
            $sheet->setCellValue('H' . $x, $parents[$i]->student_name_1);
            $sheet->setCellValue('I' . $x, $parents[$i]->student_birthday_1 ? "'" . $parents[$i]->student_birthday_1 : $parents[$i]->student_birthday_1);
            $sheet->setCellValue('J' . $x, $parents[$i]->student_name_2);
            $sheet->setCellValue('K' . $x, $parents[$i]->student_birthday_2 ? "'" . $parents[$i]->student_birthday_2 : $parents[$i]->student_birthday_2);
            $sheet->setCellValue('L' . $x, $arr_status[$parents[$i]->status]);
            $sheet->setCellValue('M' . $x, $parents[$i]->error_message);
            $sheet->getStyle('A' . $x . ':' . $lastColStr . $x)->applyFromArray(['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]]]);
            $sheet->getRowDimension($x)->setRowHeight(23);

        }
        $writer = new Xlsx($spreadsheet);
        try {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="Kết quả import - ID ' . $import_id . '.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save("php://output");
        } catch (Exception $exception) {
            throw $exception;
        }
    }

    public function report01(Request $request, $key, $value)
    {
        set_time_limit(300);
        ini_set('memory_limit', '-1');
        $cond = " r.branch_id IN (" . Auth::user()->getBranchesHasUser() . ")";
        $arr_key = explode(',', $key);
        $arr_value = explode(',', $value);
        foreach ($arr_key as $k => $key) {
            if ($key == 'keyword') {
                $keyword = $arr_value[$k];
                $cond .= " AND (p.name LIKE '%$keyword%' OR p.mobile_1 LIKE '%$keyword%' OR p.mobile_2 LIKE '%$keyword%')";
            }
            if ($key == 'start_date') {
                $cond .= " AND r.report_month = '$arr_value[$k]'";
            }
            if ($key == 'branch_id') {
                $cond .= " AND r.branch_id IN (" . str_replace("-", ",", $arr_value[$k]) . ")";
            }
        }

        $order_by = " ORDER BY r.id DESC ";
        $list = u::query("SELECT b.name AS branch_name, s.lms_code, s.name, s.gud_name1, cl.cls_name, p.name AS product_name,
                CONCAT (u.hrm_id, ' - ', u.name) AS cm_name, t.name AS tuition_fee_name,
                IF(r.type=0, 'NEW', 'RENEW') AS type_fee, r.last_done_sessions, r.done_sessions,r.summary_sessions,r.start_date, r.end_date
            FROM report_full_fee_active AS r 
                LEFT JOIN students AS s ON s.id=r.student_id
                LEFT JOIN branches AS b ON b.id = r.branch_id
                LEFT JOIN classes AS cl ON cl.id = r.class_id
                LEFT JOIN products AS p ON p.id = r.product_id
                LEFT JOIN tuition_fee AS t ON t.id = r.init_tuition_fee_id
                LEFT JOIN users AS u ON u.id=r.cm_id
            WHERE $cond $order_by");

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $lastColStr = self::applyStandardTemplate($sheet, 'BÁO CÁO FULL FEE ACTIVE', array ( 0 => 'Trung tâm', 1 => 'Mã học sinh', 2 => 'Học sinh', 3 => 'Tên phụ huynh', 4 => 'Lớp', 5 => 'Sản phẩm', 6 => 'CM', 7 => 'Gói phí', 8 => 'Loại', 9 => 'Tổng số buổi', 10 => 'Số buổi còn lại', 11 => 'Ngày bắt đầu', 12 => 'Ngày kết thúc',), array ( 0 => '30', 1 => '20', 2 => '30', 3 => '30', 4 => '30', 5 => '20', 6 => '30', 7 => '30', 8 => '20', 9 => '20', 10 => '20', 11 => '20', 12 => '20',));

        for ($i = 0; $i < count($list); $i++) {
            $x = $i + 3;
            $sheet->setCellValue('A' . $x, $list[$i]->branch_name);
            $sheet->setCellValue('B' . $x, $list[$i]->lms_code);
            $sheet->setCellValue('C' . $x, $list[$i]->name);
            $sheet->setCellValue('D' . $x, $list[$i]->gud_name1);
            $sheet->setCellValue('E' . $x, $list[$i]->cls_name);
            $sheet->setCellValue('F' . $x, $list[$i]->product_name);
            $sheet->setCellValue('G' . $x, $list[$i]->cm_name);
            $sheet->setCellValue('H' . $x, $list[$i]->tuition_fee_name);
            $sheet->setCellValue('I' . $x, $list[$i]->type_fee);
            $sheet->setCellValue('J' . $x, $list[$i]->summary_sessions + $list[$i]->last_done_sessions);
            $sheet->setCellValue('K' . $x, $list[$i]->summary_sessions - $list[$i]->done_sessions);
            $sheet->setCellValue('L' . $x, $list[$i]->start_date);
            $sheet->setCellValue('M' . $x, $list[$i]->end_date);

            $sheet->getStyle('A' . $x . ':' . $lastColStr . $x)->applyFromArray(['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]]]);
            $sheet->getRowDimension($x)->setRowHeight(23);

        }
        $writer = new Xlsx($spreadsheet);
        try {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="Báo cáo full fee active.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save("php://output");
        } catch (Exception $exception) {
            throw $exception;
        }
    }

    public function report02a(Request $request, $key, $value)
    {
        set_time_limit(300);
        ini_set('memory_limit', '-1');
        $cond = " r.branch_id IN (" . Auth::user()->getBranchesHasUser() . ")";
        $arr_key = explode(',', $key);
        $arr_value = explode(',', $value);
        foreach ($arr_key as $k => $key) {
            if ($key == 'keyword') {
                $keyword = $arr_value[$k];
                $cond .= " AND (p.name LIKE '%$keyword%' OR p.mobile_1 LIKE '%$keyword%' OR p.mobile_2 LIKE '%$keyword%')";
            }
            if ($key == 'branch_id') {
                $cond .= " AND r.branch_id IN (" . str_replace("-", ",", $arr_value[$k]) . ")";
            }
            if ($key == 'cm_id') {
                $cond .= " AND r.cm_id = " . $arr_value[$k];
            }
            if ($key == 'class_id') {
                $cond .= " AND r.class_id = " . $arr_value[$k];
            }
            if ($key == 'start_date') {
                $cond .= " AND r.last_date >= '" . $arr_value[$k] . "'";
            }
            if ($key == 'end_date') {
                $cond .= " AND r.last_date <= '" . $arr_value[$k] . "'";
            }
        }

        $order_by = " ORDER BY r.id DESC ";
        $list = u::query("SELECT s.name AS student_name, s.lms_code, s.gud_mobile1, r.last_date, r.status, r.renew_amount,
                b.name AS branch_name,
                p.name AS product_name,
                cl.cls_name AS class_name,
                IF(r.status=1,'Thành công','Thất bại') AS status_title,
                t.name AS tuition_fee_name,
                CONCAT(u.name,' - ', u.hrm_id) AS cm_name, r.renewed_month
            FROM report_renews AS r 
                LEFT JOIN students AS s ON s.id=r.student_id 
                LEFT JOIN users AS u ON u.id=r.cm_id 
                LEFT JOIN branches AS b ON b.id=r.branch_id
                LEFT JOIN products AS p ON p.id=r.product_id
                LEFT JOIN classes AS cl ON cl.id=r.class_id
                LEFT JOIN tuition_fee AS t ON t.id=r.init_renew_tuition_fee_id
            WHERE $cond $order_by");
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $lastColStr = self::applyStandardTemplate($sheet, 'BÁO CÁO CHI TIẾT HỌC SINH TÁI PHÍ', array ( 0 => 'Trung tâm', 1 => 'Mã học sinh', 2 => 'Học sinh', 3 => 'Sản phẩm', 4 => 'Lớp học', 5 => 'Ngày đến hạn tái tục', 6 => 'Kết quả', 7 => 'Gói tái phí', 8 => 'Số tiền tái phí', 9 => 'AF',), array ( 0 => '30', 1 => '20', 2 => '30', 3 => '30', 4 => '30', 5 => '20', 6 => '30', 7 => '30', 8 => '20', 9 => '20',));

        for ($i = 0; $i < count($list); $i++) {
            $x = $i + 3;
            $sheet->setCellValue('A' . $x, $list[$i]->branch_name);
            $sheet->setCellValue('B' . $x, $list[$i]->lms_code);
            $sheet->setCellValue('C' . $x, $list[$i]->student_name);
            $sheet->setCellValue('D' . $x, $list[$i]->product_name);
            $sheet->setCellValue('E' . $x, $list[$i]->class_name);
            $sheet->setCellValue('F' . $x, $list[$i]->last_date);
            $sheet->setCellValue('G' . $x, $list[$i]->status_title);
            $sheet->setCellValue('H' . $x, $list[$i]->status == 1 ? $list[$i]->tuition_fee_name : '');
            $sheet->setCellValue('I' . $x, $list[$i]->status == 1 ? $$list[$i]->renew_amount : '');
            $sheet->setCellValue('J' . $x, $list[$i]->cm_name);
            $sheet->getStyle('A' . $x . ':' . $lastColStr . $x)->applyFromArray(['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]]]);
            $sheet->getRowDimension($x)->setRowHeight(23);
        }
        $writer = new Xlsx($spreadsheet);
        try {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="Báo cáo chi tiết học sinh tái phí.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save("php://output");
        } catch (Exception $exception) {
            throw $exception;
        }
    }

    public function report02b(Request $request, $key, $value)
    {
        set_time_limit(300);
        ini_set('memory_limit', '-1');
        $cond = " b.id IN (" . Auth::user()->getBranchesHasUser() . ")";
        $arr_key = explode(',', $key);
        $arr_value = explode(',', $value);
        $start_date = date('Y-m');
        foreach ($arr_key as $k => $key) {
            if ($key == 'start_date') {
                $start_date = $arr_value[$k];
            }
            if ($key == 'branch_id') {
                $cond .= " AND b.id IN (" . str_replace("-", ",", $arr_value[$k]) . ")";
            }
        }

        $renewSql = "SELECT COUNT(r.id) FROM report_renews AS r LEFT JOIN students AS s ON s.id=r.student_id WHERE s.status>0 AND  r.`disabled` = 0 AND r.renewed_month = '$start_date' AND r.branch_id =b.id";
        $order_by = " ORDER BY b.id DESC ";
        $list = u::query("SELECT
                        ($renewSql AND r.status>0) total_item,
                        ($renewSql AND r.status=1) success_item,
                        b.name branch_name
                    FROM branches b
                    WHERE $cond $order_by ");
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $lastColStr = self::applyStandardTemplate($sheet, 'BÁO CÁO TỔNG HỢP HỌC SINH TÁI PHÍ', array ( 0 => 'Trung tâm', 1 => 'Số học sinh đến hạn tái tục', 2 => 'Học sinh đóng phí tái tục', 3 => 'Tỷ lệ tái tục (%',), array ( 0 => '30', 1 => '30', 2 => '30', 3 => '30',));

        for ($i = 0; $i < count($list); $i++) {
            $x = $i + 3;
            $sheet->setCellValue('A' . $x, $list[$i]->branch_name);
            $sheet->setCellValue('B' . $x, $list[$i]->total_item);
            $sheet->setCellValue('C' . $x, $list[$i]->success_item);
            $sheet->setCellValue('D' . $x, $list[$i]->total_item ? floor($list[$i]->success_item * 100 / $list[$i]->total_item) : '--');
            $sheet->getStyle('A' . $x . ':' . $lastColStr . $x)->applyFromArray(['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]]]);
            $sheet->getRowDimension($x)->setRowHeight(23);
        }
        $writer = new Xlsx($spreadsheet);
        try {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="Báo cáo tổng hợp học sinh tái phí.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save("php://output");
        } catch (Exception $exception) {
            throw $exception;
        }
    }

    public function reportActiveClasses(Request $request, $key, $value)
    {
        set_time_limit(300);
        ini_set('memory_limit', '-1');
        $cond = " c.status = 1 AND c.branch_id IN (" . Auth::user()->getBranchesHasUser() . ")";
        $arr_key = explode(',', $key);
        $arr_value = explode(',', $value);
        $status_filter = '';
        foreach ($arr_key as $k => $key) {
            if ($key == 'keyword') {
                $keyword = $arr_value[$k];
                $cond .= " AND (c.cls_name LIKE '%$keyword%') ";
            }
            if ($key == 'branch_id' && $arr_value[$k]) {
                $cond .= " AND c.branch_id IN (" . str_replace("-", ",", $arr_value[$k]) . ")";
            }
            if ($key == 'product_id' && $arr_value[$k]) {
                $cond .= " AND c.product_id = '" . $arr_value[$k] . "'";
            }
            if ($key == 'status' && $arr_value[$k]) {
                $status_filter = $arr_value[$k];
            }
            if ($key == 'start_date' && $arr_value[$k]) {
                $cond .= " AND c.cls_startdate >= '" . $arr_value[$k] . "' ";
            }
            if ($key == 'end_date' && $arr_value[$k]) {
                $cond .= " AND c.cls_startdate <= '" . $arr_value[$k] . "' ";
            }
        }

        $order_by = " ORDER BY REGEXP_REPLACE(c.cls_name, '[0-9]+$', '') DESC, CAST(REGEXP_REPLACE(c.cls_name, '^[^0-9]+', '') AS UNSIGNED) DESC ";

        $having = "";
        if ($status_filter !== '') {
            if ($status_filter == 'THIEU') {
                $having = " AND (c.max_students - total_students) > 0 ";
            } elseif ($status_filter == 'THUA') {
                $having = " AND (c.max_students - total_students) < 0 ";
            } elseif ($status_filter == 'DU') {
                $having = " AND (c.max_students - total_students) = 0 ";
            }
        }

        $query = "SELECT c.id, c.cls_name, c.max_students, c.cls_startdate, c.class_day, c.status, c.is_online,
                    b.name AS branch_name,
                    p.name AS product_name,
                    u_teacher.name AS teacher_name,
                    (SELECT GROUP_CONCAT(name SEPARATOR ', ') FROM users WHERE FIND_IN_SET(id, c.ta_id)) AS ta_name,
                    (SELECT name FROM shifts WHERE id = (SELECT shift_id FROM sessions WHERE class_id = c.id LIMIT 1)) AS shift_name,
                    (SELECT start_time FROM shifts WHERE id = (SELECT shift_id FROM sessions WHERE class_id = c.id LIMIT 1)) AS start_time,
                    (SELECT end_time FROM shifts WHERE id = (SELECT shift_id FROM sessions WHERE class_id = c.id LIMIT 1)) AS end_time,
                    (SELECT name FROM rooms WHERE id = (SELECT room_id FROM sessions WHERE class_id = c.id LIMIT 1)) AS room_name,
                    (SELECT count(ct.id) FROM contracts ct LEFT JOIN students s ON ct.student_id = s.id WHERE ct.class_id = c.id AND (ct.status != 7 OR c.cls_enddate < CURDATE()) AND s.status > 0) AS total_students
                FROM classes AS c
                    LEFT JOIN branches AS b ON b.id = c.branch_id
                    LEFT JOIN products AS p ON p.id = c.product_id
                    LEFT JOIN users AS u_teacher ON u_teacher.id = c.teacher_id
                WHERE $cond 
                HAVING 1=1 $having
                $order_by";

        $list = u::query($query);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);

        // ── Tiêu đề ──
        $sheet->setCellValue('A1', 'BÁO CÁO LỚP HỌC');
        $sheet->mergeCells('A1:M1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);

        // ── Header row ──
        $hRow = 2;
        $hData = ['A' => 'STT', 'B' => 'Trung tâm', 'C' => 'Mã lớp', 'D' => 'Team/SP', 'E' => 'Sĩ số', 'F' => 'Max', 'G' => 'Trạng thái', 'H' => 'Lịch học', 'I' => 'Khai giảng', 'J' => 'Giáo viên', 'K' => 'Trợ giảng', 'L' => 'Phòng học', 'M' => 'Loại lớp'];
        foreach ($hData as $col => $label) {
            $sheet->setCellValue($col . $hRow, $label);
        }

        $sheet->getColumnDimension('A')->setWidth(8);
        $sheet->getColumnDimension('B')->setWidth(28);
        $sheet->getColumnDimension('C')->setWidth(18);
        $sheet->getColumnDimension('D')->setWidth(20);
        $sheet->getColumnDimension('E')->setWidth(9);
        $sheet->getColumnDimension('F')->setWidth(9);
        $sheet->getColumnDimension('G')->setWidth(14);
        $sheet->getColumnDimension('H')->setWidth(24);
        $sheet->getColumnDimension('I')->setWidth(14);
        $sheet->getColumnDimension('J')->setWidth(24);
        $sheet->getColumnDimension('K')->setWidth(24);
        $sheet->getColumnDimension('L')->setWidth(18);
        $sheet->getColumnDimension('M')->setWidth(14);

        $hStyle = [
            'font' => ['bold' => true],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E8E8E8']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'BBBBBB']]],
        ];
        $sheet->getStyle('A2:M2')->applyFromArray($hStyle);
        $sheet->getRowDimension(2)->setRowHeight(22);

        $borderOnly = ['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]]];
        $centerAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]];

        // ── Data rows ──
        for ($i = 0; $i < count($list); $i++) {
            $x = $i + 3;
            $item = $list[$i];

            $item->total_students = (int) $item->total_students;
            $item->max_students = (int) $item->max_students;
            $diff = $item->max_students - $item->total_students;
            $status_text = 'ĐỦ';
            if ($diff > 0) {
                $status_text = 'THIẾU';
            } elseif ($diff < 0) {
                $status_text = 'THỪA';
            }

            $days = [];
            if ($item->class_day) {
                foreach (explode(',', $item->class_day) as $d) {
                    $days[] = "T$d";
                }
            }
            $schedule_text = implode('+', $days);
            if ($item->start_time && $item->end_time) {
                $schedule_text .= ' (' . substr($item->start_time, 0, 5) . '-' . substr($item->end_time, 0, 5) . ')';
            }

            $sheet->setCellValue('A' . $x, $i + 1);
            $sheet->setCellValue('B' . $x, $item->branch_name);
            $sheet->setCellValue('C' . $x, $item->cls_name);
            $sheet->setCellValue('D' . $x, $item->product_name);
            $sheet->setCellValue('E' . $x, $item->total_students);
            $sheet->setCellValue('F' . $x, $item->max_students);
            $sheet->setCellValue('G' . $x, $status_text);
            $sheet->setCellValue('H' . $x, $schedule_text);
            $sheet->setCellValue('I' . $x, date('d/m/Y', strtotime($item->cls_startdate)));
            $sheet->setCellValue('J' . $x, $item->teacher_name);
            $sheet->setCellValue('K' . $x, $item->ta_name);
            $sheet->setCellValue('L' . $x, $item->room_name);
            $sheet->setCellValue('M' . $x, $item->is_online == 1 ? 'Online' : 'Offline');

            $sheet->getStyle("A$x:M$x")->applyFromArray($borderOnly);
            $sheet->getStyle("E$x:G$x")->applyFromArray($centerAlign);
            $sheet->getRowDimension($x)->setRowHeight(20);
        }
        $writer = new Xlsx($spreadsheet);
        try {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="Bao cao lop hoc.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save("php://output");
        } catch (Exception $exception) {
            throw $exception;
        }
    }

    public function report02c(Request $request, $key, $value)
    {
        set_time_limit(300);
        ini_set('memory_limit', '-1');
        $branch_query = Auth::user()->getBranchesHasUser();
        $arr_key = explode(',', $key);
        $arr_value = explode(',', $value);
        $start_date = date('Y-m');
        foreach ($arr_key as $k => $key) {
            if ($key == 'start_date') {
                $start_date = $arr_value[$k];
            }
            if ($key == 'branch_id' && $arr_value[$k]) {
                $branch_query = str_replace("-", ",", $arr_value[$k]);
            }
        }

        $renewSql = "SELECT COUNT(r.id) FROM report_renews AS r LEFT JOIN students AS s ON s.id=r.student_id WHERE s.status>0 AND r.cm_id = ru.user_id AND r.`disabled` = 0 AND r.renewed_month = '$start_date' AND r.branch_id IN ($branch_query)";
        $order_by = " ORDER BY b.id DESC ";
        $list = u::query("SELECT b.name AS branch_name, CONCAT(u.name, ' - ', u.hrm_id )AS cm_name, u.id AS cm_id, b.id AS branch_id,
            (SELECT ro.`name` FROM roles AS ro WHERE ru.role_id = ro.id LIMIT 1 ) role_name,
            ($renewSql AND r.status >0) total_item,
            ($renewSql AND r.status=1) success_item
            FROM users AS u 
                LEFT JOIN role_has_user AS ru ON u.id=ru.user_id
                LEFT JOIN branch_has_user AS bu ON bu.user_id=ru.user_id
                LEFT JOIN branches AS b ON b.id=bu.branch_id
            WHERE ru.role_id IN (55,56) AND (u.status =1 OR (u.status=0 AND (SELECT COUNT(id) FROM report_renews WHERE cm_id = ru.user_id AND `status` > 0 AND `disabled` = 0 AND renewed_month = '$start_date' AND branch_id IN ($branch_query))>0)) $order_by");
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $lastColStr = self::applyStandardTemplate($sheet, 'BÁO CÁO HỌC SINH TÁI PHÍ THEO EC', array ( 0 => 'Trung tâm', 1 => 'Nhân viên', 2 => 'Chức Danh', 3 => 'Số học sinh đến hạn tái tục', 4 => 'Học sinh đóng phí tái tục', 5 => 'Tỷ lệ tái tục (%',), array ( 0 => '30', 1 => '30', 2 => '30', 3 => '30', 4 => '30', 5 => '30',));

        for ($i = 0; $i < count($list); $i++) {
            $x = $i + 3;
            $sheet->setCellValue('A' . $x, $list[$i]->branch_name);
            $sheet->setCellValue('B' . $x, $list[$i]->cm_name);
            $sheet->setCellValue('C' . $x, $list[$i]->role_name);
            $sheet->setCellValue('D' . $x, $list[$i]->total_item);
            $sheet->setCellValue('E' . $x, $list[$i]->success_item);
            $sheet->setCellValue('F' . $x, $list[$i]->total_item ? floor($list[$i]->success_item * 100 / $list[$i]->total_item) : '--');
            $sheet->getStyle('A' . $x . ':' . $lastColStr . $x)->applyFromArray(['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]]]);
            $sheet->getRowDimension($x)->setRowHeight(23);
        }
        $writer = new Xlsx($spreadsheet);
        try {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="Báo cáo học sinh tái phí theo EC.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save("php://output");
        } catch (Exception $exception) {
            throw $exception;
        }
    }

    public function report13(Request $request, $key, $value)
    {
        set_time_limit(300);
        ini_set('memory_limit', '-1');

        $arr_key = explode(',', $key);
        $arr_value = explode(',', $value);

        $branch_id = [];
        $keyword = '';
        $start_date = '';
        $end_date = '';

        foreach ($arr_key as $k => $key_name) {
            if ($key_name == 'branch_id' && $arr_value[$k] && $arr_value[$k] != 'v') {
                $branch_id = explode('-', $arr_value[$k]);
            }
            if ($key_name == 'keyword' && $arr_value[$k] && $arr_value[$k] != 'v') {
                $keyword = $arr_value[$k];
            }
            if ($key_name == 'start_date' && $arr_value[$k] && $arr_value[$k] != 'v') {
                $start_date = $arr_value[$k];
            }
            if ($key_name == 'end_date' && $arr_value[$k] && $arr_value[$k] != 'v') {
                $end_date = $arr_value[$k];
            }
        }

        $cond = " c.branch_id IN (" . Auth::user()->getBranchesHasUser() . ")";

        if (!empty($branch_id)) {
            $cond .= " AND c.branch_id IN (" . implode(",", $branch_id) . ")";
        }

        if ($keyword !== '') {
            $cond .= " AND (st.lms_code LIKE '%$keyword%' OR st.name LIKE '%$keyword%') ";
        }

        if ($start_date) {
            $cond .= " AND sks.class_date >= '$start_date'";
        }
        if ($end_date) {
            $cond .= " AND sks.class_date <= '$end_date'";
        }

        $order_by = " ORDER BY sks.class_date DESC, st.name ASC ";

        $query = "SELECT
                    b.name AS branch_name,
                    st.lms_code,
                    st.name AS student_name,
                    c.cls_name AS class_name,
                    sks.class_date,
                    sks.status,
                    (ct.must_charge / ct.summary_sessions) AS session_value
                   FROM schedule_has_student AS sks
                   JOIN classes AS c ON sks.class_id = c.id
                   JOIN branches AS b ON c.branch_id = b.id
                   JOIN students AS st ON sks.student_id = st.id
                   JOIN contracts AS ct ON sks.contract_id = ct.id
                   WHERE $cond
                   $order_by";

        $list = u::query($query);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $lastColStr = self::applyStandardTemplate($sheet, 'BAO CAO DOANH SO CHI TIET', array ( 0 => 'BÁO CÁO DOANH SỐ CHI TIẾT HỌC SINH ĐI HỌC',), array ( 0 => '8', 1 => '28', 2 => '16', 3 => '28', 4 => '26', 5 => '14', 6 => '20',));
        $borderOnly = ['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]]];
        $centerAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]];
        $rightAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT]];


        for ($i = 0; $i < count($list); $i++) {
            $x = $i + 4;
            $item = $list[$i];
            $revenue = $item->session_value ?? 0;
            $sheet->setCellValue('A' . $x, $i + 1);
            $sheet->setCellValue('B' . $x, $item->branch_name);
            $sheet->setCellValue('C' . $x, $item->lms_code);
            $sheet->setCellValue('D' . $x, $item->student_name);
            $sheet->setCellValue('E' . $x, $item->class_name);
            $sheet->setCellValue('F' . $x, $item->class_date);
            $sheet->setCellValue('G' . $x, $revenue);
            $totalRevenue += $revenue;
            $sheet->getStyle("A$x:G$x")->applyFromArray($borderOnly);
            $sheet->getStyle("A$x")->applyFromArray($centerAlign);
            $sheet->getStyle("F$x")->applyFromArray($centerAlign);
            $sheet->getStyle("G$x")->applyFromArray($rightAlign);
            $sheet->getStyle("G$x")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('A' . $x . ':' . $lastColStr . $x)->applyFromArray(['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]]]);
            $sheet->getRowDimension($x)->setRowHeight(20);
        }
        // Tổng cộng
        $tRow = count($list) + 3;
        $sheet->mergeCells("A$tRow:F$tRow");
        $sheet->setCellValue('A' . $tRow, 'TỔNG CỘNG');
        $sheet->setCellValue('G' . $tRow, $totalRevenue);
        $tStyle = ['font' => ['bold' => true], 'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F0F0F0']], 'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER], 'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'AAAAAA']]]];
        $sheet->getStyle("A$tRow:G$tRow")->applyFromArray($tStyle);
        $sheet->getStyle("G$tRow")->applyFromArray($rightAlign);
        $sheet->getStyle("G$tRow")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getRowDimension($tRow)->setRowHeight(22);

        $writer = new Xlsx($spreadsheet);
        try {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="Bao cao doanh so chi tiet.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save("php://output");
        } catch (Exception $exception) {
            throw $exception;
        }
    }


    public function report14(Request $request, $key, $value)
    {
        set_time_limit(300);
        ini_set('memory_limit', '-1');

        $keys = explode(',', $key);
        $values = explode(',', $value);
        $params = array_combine($keys, $values);

        $start_date = isset($params['start_date']) ? $params['start_date'] : '';
        $end_date = isset($params['end_date']) ? $params['end_date'] : '';

        // Get all branches accessible by user
        $branchIds = Auth::user()->getBranchesHasUser();

        // Build condition for date filtering
        $dateCond = " sks.status=1 ";
        if ($start_date) {
            $dateCond .= " AND sks.class_date >= '$start_date'";
        }
        if ($end_date) {
            $dateCond .= " AND sks.class_date <= '$end_date'";
        }

        // Query to get all branches with their revenue data (including branches with 0 revenue)
        $query = "SELECT
                    b.id AS branch_id,
                    b.name AS branch_name,
                    COALESCE(COUNT(DISTINCT sks.student_id), 0) AS total_students,
                    COALESCE(COUNT(sks.id), 0) AS total_sessions,
                    COALESCE(SUM(ct.must_charge / ct.summary_sessions), 0) AS total_revenue
                   FROM branches AS b
                   LEFT JOIN classes AS c ON b.id = c.branch_id
                   LEFT JOIN schedule_has_student AS sks ON c.id = sks.class_id AND $dateCond
                   LEFT JOIN contracts AS ct ON sks.contract_id = ct.id
                   WHERE b.id IN ($branchIds)
                   GROUP BY b.id, b.name
                   ORDER BY total_revenue DESC";

        $list = u::query($query);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $lastColStr = self::applyStandardTemplate($sheet, 'BAO CAO DOANH THU THEO TRUNG TAM', array ( 0 => 'BÁO CÁO TỔNG QUAN DOANH THU HỌC SINH ĐI HỌC THEO TRUNG TÂM',), array ( 0 => '8', 1 => '36', 2 => '16', 3 => '16', 4 => '22',));
        $borderOnly = ['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]]];
        $centerAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]];
        $rightAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT]];


        for ($i = 0; $i < count($list); $i++) {
            $x = $i + 4;
            $item = $list[$i];
            $sheet->setCellValue('A' . $x, $i + 1);
            $sheet->setCellValue('B' . $x, $item->branch_name);
            $sheet->setCellValue('C' . $x, $item->total_students);
            $sheet->setCellValue('D' . $x, $item->total_sessions);
            $sheet->setCellValue('E' . $x, $item->total_revenue);
            $totalRevenue += $item->total_revenue;
            $totalStudents += $item->total_students;
            $totalSessions += $item->total_sessions;
            $sheet->getStyle("A$x:E$x")->applyFromArray($borderOnly);
            $sheet->getStyle("A$x:D$x")->applyFromArray($centerAlign);
            $sheet->getStyle("E$x")->applyFromArray($rightAlign);
            $sheet->getStyle("E$x")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('A' . $x . ':' . $lastColStr . $x)->applyFromArray(['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]]]);
            $sheet->getRowDimension($x)->setRowHeight(20);
        }

        $tRow = count($list) + 3;
        $sheet->mergeCells("A$tRow:B$tRow");
        $sheet->setCellValue('A' . $tRow, 'TỔNG CỘNG');
        $sheet->setCellValue('C' . $tRow, $totalStudents);
        $sheet->setCellValue('D' . $tRow, $totalSessions);
        $sheet->setCellValue('E' . $tRow, $totalRevenue);
        $tStyle = ['font' => ['bold' => true], 'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F0F0F0']], 'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER], 'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'AAAAAA']]]];
        $sheet->getStyle("A$tRow:E$tRow")->applyFromArray($tStyle);
        $sheet->getStyle("E$tRow")->applyFromArray($rightAlign);
        $sheet->getStyle("E$tRow")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getRowDimension($tRow)->setRowHeight(22);

        $writer = new Xlsx($spreadsheet);
        try {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="Bao cao doanh thu theo trung tam.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save("php://output");
        } catch (Exception $exception) {
            throw $exception;
        }
    }

    public function report15(Request $request, $key, $value)
    {
        set_time_limit(300);
        ini_set('memory_limit', '-1');

        $keys = explode(',', $key);
        $values = explode(',', $value);
        $params = array_combine($keys, $values);

        $branch_id = [];
        $product_id = [];
        $status = [];
        $keyword = '';
        $start_date = '';
        $end_date = '';

        foreach ($keys as $k => $key_name) {
            if ($key_name == 'branch_id' && isset($values[$k]) && $values[$k] != 'v') {
                $branch_id = explode('-', $values[$k]);
            }
            if ($key_name == 'product_id' && isset($values[$k]) && $values[$k] != 'v') {
                $product_id = explode('-', $values[$k]);
            }
            if ($key_name == 'status' && isset($values[$k]) && $values[$k] != 'v') {
                $status = explode('-', $values[$k]);
            }
            if ($key_name == 'keyword' && isset($values[$k]) && $values[$k] != 'v') {
                $keyword = $values[$k];
            }
            if ($key_name == 'start_date' && isset($values[$k]) && $values[$k] != 'v') {
                $start_date = $values[$k];
            }
            if ($key_name == 'end_date' && isset($values[$k]) && $values[$k] != 'v') {
                $end_date = $values[$k];
            }
        }

        // Build conditions
        $cond = " c.status NOT IN (0,1,7,8) AND c.branch_id IN (" . Auth::user()->getBranchesHasUser() . ")";

        if (!empty($branch_id)) {
            $cond .= " AND c.branch_id IN (" . implode(",", $branch_id) . ")";
        }

        if (!empty($product_id)) {
            $cond .= " AND c.product_id IN (" . implode(",", $product_id) . ")";
        }

        if (!empty($status)) {
            $cond .= " AND c.status IN (" . implode(",", $status) . ")";
        }

        if ($keyword !== '') {
            $cond .= " AND (s.lms_code LIKE '%$keyword%' OR s.name LIKE '%$keyword%' OR c.code LIKE '%$keyword%' OR s.gud_mobile1 LIKE '%$keyword%') ";
        }

        if ($start_date) {
            $cond .= " AND c.created_at >= '$start_date'";
        }
        if ($end_date) {
            $cond .= " AND c.created_at <= '$end_date 23:59:59'";
        }

        $order_by = " ORDER BY c.id DESC ";

        // Query contracts
        $query = "SELECT 
                c.id AS contract_id,
                c.code AS contract_code,
                c.status,
                c.summary_sessions,
                c.done_sessions,
                c.left_sessions,
                c.total_charged,
                c.must_charge,
                c.debt_amount,
                c.created_at,
                s.lms_code,
                s.name AS student_name,
                s.gud_mobile1,
                b.name AS branch_name,
                p.name AS product_name,
                cl.cls_name AS class_name,
                t.name AS tuition_fee_name,
                CONCAT(u_ec.name, ' - ', u_ec.hrm_id) AS ec_name,
                CONCAT(u_ecl.name, ' - ', u_ecl.hrm_id) AS ec_leader_name,
                CONCAT(u_cm.name, ' - ', u_cm.hrm_id) AS cm_name,
                CASE 
                    WHEN c.summary_sessions > 0 THEN 
                        ROUND((c.total_charged * c.left_sessions / c.summary_sessions), 0)
                    ELSE 0
                END AS left_amount
            FROM contracts AS c
                LEFT JOIN students AS s ON s.id = c.student_id
                LEFT JOIN branches AS b ON b.id = c.branch_id
                LEFT JOIN products AS p ON p.id = c.product_id
                LEFT JOIN classes AS cl ON cl.id = c.class_id
                LEFT JOIN tuition_fee AS t ON t.id = c.tuition_fee_id
                LEFT JOIN users AS u_ec ON u_ec.id = c.ec_id
                LEFT JOIN users AS u_ecl ON u_ecl.id = c.ec_leader_id
                LEFT JOIN users AS u_cm ON u_cm.id = c.cm_id
            WHERE $cond
            $order_by";

        $list = u::query($query);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);

        $sheet->setCellValue('A1', 'BÁO CÁO DOANH THU CHƯA PHÂN BỔ THEO HỌC SINH');
        $sheet->mergeCells('A1:T1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);

        $hRow = 2;
        $hData = [
            'A' => 'STT', 'B' => 'Mã HS', 'C' => 'Tên HS', 'D' => 'SĐT', 'E' => 'Hợp đồng',
            'F' => 'Trạng thái', 'G' => 'Trung tâm', 'H' => 'Sản phẩm', 'I' => 'Lớp', 'J' => 'Gói cước',
            'K' => 'EC', 'L' => 'EC Leader', 'M' => 'CM', 'N' => 'Tổng buổi', 'O' => 'Đã học',
            'P' => 'Còn lại', 'Q' => 'Phải đóng', 'R' => 'Đã thu', 'S' => 'Công nợ', 'T' => 'Số dư'
        ];
        foreach ($hData as $col => $label) {
            $sheet->setCellValue($col . $hRow, $label);
        }

        $sheet->getColumnDimension('A')->setWidth(8);
        $sheet->getColumnDimension('B')->setWidth(15);
        $sheet->getColumnDimension('C')->setWidth(25);
        $sheet->getColumnDimension('D')->setWidth(15);
        $sheet->getColumnDimension('E')->setWidth(15);
        $sheet->getColumnDimension('F')->setWidth(15);
        $sheet->getColumnDimension('G')->setWidth(25);
        $sheet->getColumnDimension('H')->setWidth(20);
        $sheet->getColumnDimension('I')->setWidth(20);
        $sheet->getColumnDimension('J')->setWidth(25);
        $sheet->getColumnDimension('K')->setWidth(20);
        $sheet->getColumnDimension('L')->setWidth(20);
        $sheet->getColumnDimension('M')->setWidth(20);
        $sheet->getColumnDimension('N')->setWidth(12);
        $sheet->getColumnDimension('O')->setWidth(12);
        $sheet->getColumnDimension('P')->setWidth(12);
        $sheet->getColumnDimension('Q')->setWidth(15);
        $sheet->getColumnDimension('R')->setWidth(15);
        $sheet->getColumnDimension('S')->setWidth(15);
        $sheet->getColumnDimension('T')->setWidth(15);

        $hStyle = [
            'font' => ['bold' => true],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E8E8E8']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'BBBBBB']]],
        ];
        $sheet->getStyle('A2:T2')->applyFromArray($hStyle);
        $sheet->getRowDimension(2)->setRowHeight(22);

        $borderOnly = ['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]]];
        $centerAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]];
        $rightAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT]];

        $totalLeftAmount = 0;
        $totalCharged = 0;
        $totalMustCharge = 0;
        $totalDebt = 0;
        $totalLeftSessions = 0;
        $totalSummarySessions = 0;

        for ($i = 0; $i < count($list); $i++) {
            $x = $i + 3;
            $item = $list[$i];
            $statusLabel = u::geLabelStatusContract($item->status);

            $sheet->setCellValue('A' . $x, $i + 1);
            $sheet->setCellValue('B' . $x, $item->lms_code);
            $sheet->setCellValue('C' . $x, $item->student_name);
            $sheet->setCellValue('D' . $x, $item->gud_mobile1 ? "'" . $item->gud_mobile1 : '');
            $sheet->setCellValue('E' . $x, $item->contract_code);
            $sheet->setCellValue('F' . $x, $statusLabel);
            $sheet->setCellValue('G' . $x, $item->branch_name);
            $sheet->setCellValue('H' . $x, $item->product_name);
            $sheet->setCellValue('I' . $x, $item->class_name ?: 'Chưa xếp lớp');
            $sheet->setCellValue('J' . $x, $item->tuition_fee_name);
            $sheet->setCellValue('K' . $x, $item->ec_name);
            $sheet->setCellValue('L' . $x, $item->ec_leader_name);
            $sheet->setCellValue('M' . $x, $item->cm_name);
            $sheet->setCellValue('N' . $x, $item->summary_sessions);
            $sheet->setCellValue('O' . $x, $item->done_sessions);
            $sheet->setCellValue('P' . $x, $item->left_sessions);
            $sheet->setCellValue('Q' . $x, $item->must_charge);
            $sheet->setCellValue('R' . $x, $item->total_charged);
            $sheet->setCellValue('S' . $x, $item->debt_amount);
            $sheet->setCellValue('T' . $x, $item->left_amount);

            $totalLeftAmount += $item->left_amount;
            $totalCharged += $item->total_charged;
            $totalMustCharge += $item->must_charge;
            $totalDebt += $item->debt_amount;
            $totalLeftSessions += $item->left_sessions;
            $totalSummarySessions += $item->summary_sessions;

            $sheet->getStyle("A$x:T$x")->applyFromArray($borderOnly);
            $sheet->getStyle("A$x")->applyFromArray($centerAlign);
            $sheet->getStyle("N$x:P$x")->applyFromArray($centerAlign);
            $sheet->getStyle("Q$x:T$x")->applyFromArray($rightAlign);
            foreach (['Q', 'R', 'S', 'T'] as $mc) {
                $sheet->getStyle("$mc$x")->getNumberFormat()->setFormatCode('#,##0');
            }
            $sheet->getRowDimension($x)->setRowHeight(23);
        }

        $tRow = count($list) + 3;
        $sheet->mergeCells("A$tRow:M$tRow");
        $sheet->setCellValue('A' . $tRow, 'TỔNG CỘNG');
        $sheet->setCellValue('N' . $tRow, $totalSummarySessions);
        $sheet->setCellValue('O' . $tRow, '');
        $sheet->setCellValue('P' . $tRow, $totalLeftSessions);
        $sheet->setCellValue('Q' . $tRow, $totalMustCharge);
        $sheet->setCellValue('R' . $tRow, $totalCharged);
        $sheet->setCellValue('S' . $tRow, $totalDebt);
        $sheet->setCellValue('T' . $tRow, $totalLeftAmount);
        $tStyle = ['font' => ['bold' => true], 'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F0F0F0']], 'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER], 'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'AAAAAA']]]];
        $sheet->getStyle("A$tRow:T$tRow")->applyFromArray($tStyle);
        $sheet->getStyle("Q$tRow:T$tRow")->applyFromArray($rightAlign);
        foreach (['Q', 'R', 'S', 'T'] as $mc) {
            $sheet->getStyle("$mc$tRow")->getNumberFormat()->setFormatCode('#,##0');
        }
        $sheet->getRowDimension($tRow)->setRowHeight(22);

        $writer = new Xlsx($spreadsheet);
        try {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="Bao cao doanh thu chua phan bo theo HS.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save("php://output");
        } catch (Exception $exception) {
            throw $exception;
        }
    }

    public function report17(Request $request, $key, $value)
    {
        set_time_limit(300);
        ini_set('memory_limit', '-1');

        $keys = explode(',', $key);
        $values = explode(',', $value);
        $params = array_combine($keys, $values);

        $branch_id = [];
        $school_year = '';
        $keyword = '';
        $start_date = '';
        $end_date = '';

        foreach ($keys as $k => $key_name) {
            if ($key_name == 'branch_id' && isset($values[$k]) && $values[$k] != 'v') {
                $branch_id = explode('-', $values[$k]);
            }
            if ($key_name == 'school_year' && isset($values[$k]) && $values[$k] != 'v') {
                $school_year = $values[$k];
            }
            if ($key_name == 'keyword' && isset($values[$k]) && $values[$k] != 'v') {
                $keyword = $values[$k];
            }
            if ($key_name == 'start_date' && isset($values[$k]) && $values[$k] != 'v') {
                $start_date = $values[$k];
            }
            if ($key_name == 'end_date' && isset($values[$k]) && $values[$k] != 'v') {
                $end_date = $values[$k];
            }
        }

        // Điều kiện cơ bản: Lấy agreements có debt_amount = 0, ngày CK > 01/03/2026 và theo branch map
        $cond = " a.debt_amount = 0 AND a.status > 0 AND a.branch_id IN (" . Auth::user()->getBranchesHasUser() . ") AND COALESCE(a.full_fee_date, a.last_pay_date) > '2026-03-01'";

        if (!empty($branch_id)) {
            $cond .= " AND a.branch_id IN (" . implode(",", $branch_id) . ")";
        }

        if ($keyword !== '') {
            $cond .= " AND (s.lms_code LIKE '%$keyword%' OR s.name LIKE '%$keyword%' OR s.gud_mobile1 LIKE '%$keyword%') ";
        }

        if ($start_date) {
            $cond .= " AND COALESCE(a.full_fee_date, a.last_pay_date) >= '$start_date'";
        }
        if ($end_date) {
            $cond .= " AND COALESCE(a.full_fee_date, a.last_pay_date) <= '$end_date'";
        }

        $order_by = " ORDER BY a.id DESC ";

        $courseSessionsExpr = "IF(c.total_sessions > 0, c.total_sessions, IFNULL(c.summary_sessions, 0))";
        if ($school_year) {
            $sy = addslashes($school_year);
            $doneSessionsExpr = "SUM(
                CASE
                    WHEN c.id IS NULL THEN 0
                    WHEN c.status = 7 AND YEAR(COALESCE(c.enrolment_start_date, a.start_date, a.full_fee_date)) = '$sy' AND YEAR(COALESCE(c.enrolment_last_date, c.enrolment_start_date, a.start_date, a.full_fee_date)) = '$sy'
                        THEN $courseSessionsExpr
                    ELSE (SELECT COUNT(shs.id) FROM schedule_has_student shs WHERE shs.contract_id = c.id AND shs.status = 1 AND YEAR(shs.class_date) = '$sy')
                END
            )";
        } else {
            $doneSessionsExpr = "SUM(
                CASE
                    WHEN c.id IS NULL THEN 0
                    WHEN c.status = 7 THEN $courseSessionsExpr
                    ELSE LEAST(IFNULL(c.done_sessions, 0), $courseSessionsExpr)
                END
            )";
        }

        // Query danh sách agreements (combo packages) có debt = 0 và lấy full fee_date (max charge_date)
        $query = "SELECT 
                a.id AS agreement_id,
                a.must_charge AS combo_fee,
                s.lms_code AS student_code,
                s.name AS student_name,
                t.name AS combo_name,
                COUNT(DISTINCT c.id) AS total_courses,
                MIN(c.enrolment_start_date) AS first_course_start_date,
                COALESCE(a.full_fee_date, a.last_pay_date) AS full_fee_date,
                SUM($courseSessionsExpr) AS total_sessions,
                $doneSessionsExpr AS done_sessions
            FROM agreements AS a
                LEFT JOIN students AS s ON s.id = a.student_id
                LEFT JOIN tuition_fee AS t ON t.id = a.tuition_fee_id
                LEFT JOIN contracts AS c ON c.agreement_id = a.id AND c.status NOT IN (0, 8)
            WHERE $cond
            GROUP BY a.id, a.must_charge, s.lms_code, s.name, t.name
            $order_by";

        $list = u::query($query);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $headers = [
            'STT', 'Mã HV', 'Họ tên', 'Combo', 'Khóa', 'Bắt đầu', 'Full fee',
            'Buổi', 'Học phí', 'Đã học', '%', 'Còn lại', 'Đã dùng', 'Còn lại'
        ];
        $colWidths = [8, 15, 25, 32, 10, 15, 15, 10, 16, 10, 10, 10, 16, 16];
        $lastColStr = self::applyStandardTemplate($sheet, 'BÁO CÁO TỔNG HỢP TIẾN ĐỘ HỌC SAU 01 NĂM', $headers, $colWidths);
        $borderOnly = ['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]]];
        $centerAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]];
        $rightAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT]];

        $total_combo_fee_all = 0;
        $total_sessions_all = 0;
        $total_done_sessions_all = 0;
        $total_used_value_all = 0;
        $total_left_value_all = 0;
        $total_left_sessions_all = 0;

        for ($i = 0; $i < count($list); $i++) {
            $x = $i + 3;
            $item = $list[$i];

            $item->total_sessions = (int) $item->total_sessions;
            $item->done_sessions = min((int) $item->done_sessions, $item->total_sessions);
            $item->left_sessions = max(0, $item->total_sessions - $item->done_sessions);
            $item->combo_fee = (float) $item->combo_fee;

            if ($item->total_sessions > 0) {
                $item->used_value = round(($item->combo_fee * $item->done_sessions) / $item->total_sessions, 0);
                $item->completion_rate = round(($item->done_sessions / $item->total_sessions) * 100, 2);
            } else {
                $item->used_value = 0;
                $item->completion_rate = 0;
            }

            $item->left_value = max(0, $item->combo_fee - $item->used_value);

            $sheet->setCellValue('A' . $x, $i + 1);
            $sheet->setCellValue('B' . $x, $item->student_code);
            $sheet->setCellValue('C' . $x, $item->student_name);
            $sheet->setCellValue('D' . $x, $item->combo_name);
            $sheet->setCellValue('E' . $x, $item->total_courses);
            $sheet->setCellValue('F' . $x, $item->first_course_start_date);
            $sheet->setCellValue('G' . $x, $item->full_fee_date);
            $sheet->setCellValue('H' . $x, $item->total_sessions);
            $sheet->setCellValue('I' . $x, $item->combo_fee);
            $sheet->setCellValue('J' . $x, $item->done_sessions);
            $sheet->setCellValue('K' . $x, $item->completion_rate . '%');
            $sheet->setCellValue('L' . $x, $item->left_sessions);
            $sheet->setCellValue('M' . $x, $item->used_value);
            $sheet->setCellValue('N' . $x, $item->left_value);

            $total_combo_fee_all += $item->combo_fee;
            $total_sessions_all += $item->total_sessions;
            $total_done_sessions_all += $item->done_sessions;
            $total_used_value_all += $item->used_value;
            $total_left_value_all += $item->left_value;
            $total_left_sessions_all += $item->left_sessions;

            $sheet->getStyle("A$x:N$x")->applyFromArray($borderOnly);
            $sheet->getStyle("A$x")->applyFromArray($centerAlign);
            $sheet->getStyle("E$x:L$x")->applyFromArray($centerAlign);
            $sheet->getStyle("I$x")->applyFromArray($rightAlign);
            $sheet->getStyle("M$x:N$x")->applyFromArray($rightAlign);
            foreach (['I', 'M', 'N'] as $mc) {
                $sheet->getStyle("$mc$x")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('A' . $x . ':' . $lastColStr . $x)->applyFromArray(['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]]]);
            $sheet->getRowDimension($x)->setRowHeight(23);
            }
            $sheet->getRowDimension($x)->setRowHeight(20);
        }

        $tRow = count($list) + 3;
        $sheet->mergeCells("A$tRow:G$tRow");
        $sheet->setCellValue('A' . $tRow, 'TỔNG CỘNG');
        $sheet->setCellValue('H' . $tRow, $total_sessions_all);
        $sheet->setCellValue('I' . $tRow, $total_combo_fee_all);
        $sheet->setCellValue('J' . $tRow, $total_done_sessions_all);
        $sheet->setCellValue('K' . $tRow, '');
        $sheet->setCellValue('L' . $tRow, $total_left_sessions_all);
        $sheet->setCellValue('M' . $tRow, $total_used_value_all);
        $sheet->setCellValue('N' . $tRow, $total_left_value_all);
        $tStyle = ['font' => ['bold' => true], 'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F0F0F0']], 'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER], 'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'AAAAAA']]]];
        $sheet->getStyle("A$tRow:N$tRow")->applyFromArray($tStyle);
        $sheet->getStyle("I$tRow")->applyFromArray($rightAlign);
        $sheet->getStyle("M$tRow:N$tRow")->applyFromArray($rightAlign);
        foreach (['I', 'M', 'N'] as $mc) {
            $sheet->getStyle("$mc$tRow")->getNumberFormat()->setFormatCode('#,##0');
        }
        $sheet->getRowDimension($tRow)->setRowHeight(22);

        $writer = new Xlsx($spreadsheet);
        try {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="Bao cao tien do hoc sau 01 nam.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save("php://output");
        } catch (Exception $exception) {
            throw $exception;
        }
    }

    public function report16(Request $request, $key, $value)
    {
        set_time_limit(300);
        ini_set('memory_limit', '-1');

        $keys = explode(',', $key);
        $values = explode(',', $value);
        $params = array_combine($keys, $values);

        $branch_id = [];
        $product_id = [];
        $status = [];
        $start_date = '';
        $end_date = '';

        foreach ($keys as $k => $key_name) {
            if ($key_name == 'branch_id' && isset($values[$k]) && $values[$k] != 'v') {
                $branch_id = explode('-', $values[$k]);
            }
            if ($key_name == 'product_id' && isset($values[$k]) && $values[$k] != 'v') {
                $product_id = explode('-', $values[$k]);
            }
            if ($key_name == 'status' && isset($values[$k]) && $values[$k] != 'v') {
                $status = explode('-', $values[$k]);
            }
            if ($key_name == 'start_date' && isset($values[$k]) && $values[$k] != 'v') {
                $start_date = $values[$k];
            }
            if ($key_name == 'end_date' && isset($values[$k]) && $values[$k] != 'v') {
                $end_date = $values[$k];
            }
        }

        // Get all branches accessible by user
        $branchIdsQuery = Auth::user()->getBranchesHasUser();

        // Build condition for JOIN
        $joinCond = " c.status NOT IN (0,1,7,8) ";
        if (!empty($product_id)) {
            $joinCond .= " AND c.product_id IN (" . implode(",", $product_id) . ")";
        }
        if (!empty($status)) {
            $joinCond .= " AND c.status IN (" . implode(",", $status) . ")";
        }
        if ($start_date) {
            $joinCond .= " AND c.created_at >= '$start_date'";
        }
        if ($end_date) {
            $joinCond .= " AND c.created_at <= '$end_date 23:59:59'";
        }

        // Branch filter
        $branchCond = " b.id IN ($branchIdsQuery) ";
        if (!empty($branch_id)) {
            $branchCond .= " AND b.id IN (" . implode(",", $branch_id) . ")";
        }

        $query = "SELECT 
                    b.id AS branch_id,
                    b.name AS branch_name,
                    COUNT(c.id) AS total_contracts,
                    SUM(COALESCE(c.must_charge, 0)) AS total_must_charge,
                    SUM(COALESCE(c.total_charged, 0)) AS total_charged,
                    SUM(COALESCE(c.debt_amount, 0)) AS total_debt_amount,
                    SUM(
                        CASE 
                            WHEN c.summary_sessions > 0 THEN 
                                ROUND((c.total_charged * c.left_sessions / c.summary_sessions), 0)
                            ELSE 0
                        END
                    ) AS total_left_amount
                   FROM branches AS b
                   LEFT JOIN contracts AS c ON b.id = c.branch_id AND $joinCond
                   WHERE $branchCond
                   GROUP BY b.id, b.name
                   ORDER BY total_left_amount DESC";

        $list = u::query($query);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);

        $sheet->setCellValue('A1', 'BÁO CÁO DOANH THU CHƯA PHÂN BỔ THEO TRUNG TÂM');
        $sheet->mergeCells('A1:G1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);

        $hRow = 2;
        $hData = [
            'A' => 'STT', 'B' => 'Trung tâm', 'C' => 'Số lượng HĐ',
            'D' => 'Phải thu', 'E' => 'Đã thu', 'F' => 'Công nợ', 'G' => 'Số dư'
        ];
        foreach ($hData as $col => $label) {
            $sheet->setCellValue($col . $hRow, $label);
        }

        $sheet->getColumnDimension('A')->setWidth(8);
        $sheet->getColumnDimension('B')->setWidth(32);
        $sheet->getColumnDimension('C')->setWidth(16);
        $sheet->getColumnDimension('D')->setWidth(20);
        $sheet->getColumnDimension('E')->setWidth(20);
        $sheet->getColumnDimension('F')->setWidth(16);
        $sheet->getColumnDimension('G')->setWidth(22);

        $hStyle = [
            'font' => ['bold' => true],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E8E8E8']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'BBBBBB']]],
        ];
        $sheet->getStyle('A2:G2')->applyFromArray($hStyle);
        $sheet->getRowDimension(2)->setRowHeight(22);

        $borderOnly = ['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]]];
        $centerAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]];
        $rightAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT]];

        $totalContracts = 0;
        $totalMustCharge = 0;
        $totalCharged = 0;
        $totalDebt = 0;
        $totalLeftAmount = 0;

        for ($i = 0; $i < count($list); $i++) {
            $x = $i + 3;
            $item = $list[$i];
            $sheet->setCellValue('A' . $x, $i + 1);
            $sheet->setCellValue('B' . $x, $item->branch_name);
            $sheet->setCellValue('C' . $x, $item->total_contracts);
            $sheet->setCellValue('D' . $x, $item->total_must_charge);
            $sheet->setCellValue('E' . $x, $item->total_charged);
            $sheet->setCellValue('F' . $x, $item->total_debt_amount);
            $sheet->setCellValue('G' . $x, $item->total_left_amount);
            $totalContracts += $item->total_contracts;
            $totalMustCharge += $item->total_must_charge;
            $totalCharged += $item->total_charged;
            $totalDebt += $item->total_debt_amount;
            $totalLeftAmount += $item->total_left_amount;
            $sheet->getStyle("A$x:G$x")->applyFromArray($borderOnly);
            $sheet->getStyle("A$x:C$x")->applyFromArray($centerAlign);
            $sheet->getStyle("D$x:G$x")->applyFromArray($rightAlign);
            foreach (['D', 'E', 'F', 'G'] as $mc) {
                $sheet->getStyle("$mc$x")->getNumberFormat()->setFormatCode('#,##0');
            }
            $sheet->getRowDimension($x)->setRowHeight(23);
        }

        $tRow = count($list) + 3;
        $sheet->mergeCells("A$tRow:B$tRow");
        $sheet->setCellValue('A' . $tRow, 'TỔNG CỘNG');
        $sheet->setCellValue('C' . $tRow, $totalContracts);
        $sheet->setCellValue('D' . $tRow, $totalMustCharge);
        $sheet->setCellValue('E' . $tRow, $totalCharged);
        $sheet->setCellValue('F' . $tRow, $totalDebt);
        $sheet->setCellValue('G' . $tRow, $totalLeftAmount);
        $tStyle = ['font' => ['bold' => true], 'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F0F0F0']], 'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER], 'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'AAAAAA']]]];
        $sheet->getStyle("A$tRow:G$tRow")->applyFromArray($tStyle);
        $sheet->getStyle("D$tRow:G$tRow")->applyFromArray($rightAlign);
        foreach (['D', 'E', 'F', 'G'] as $mc) {
            $sheet->getStyle("$mc$tRow")->getNumberFormat()->setFormatCode('#,##0');
        }
        $sheet->getRowDimension($tRow)->setRowHeight(22);

        $writer = new Xlsx($spreadsheet);
        try {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="Bao cao doanh thu chua phan bo theo TT.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save("php://output");
        } catch (Exception $exception) {
            throw $exception;
        }
    }

    public function report18(Request $request, $key, $value)
    {
        set_time_limit(300);
        ini_set('memory_limit', '-1');

        $keys = explode(',', $key);
        $values = explode(',', $value);
        $params = array_combine($keys, $values);

        $branch_id = [];
        $school_year = '';
        $keyword = '';
        $start_date = '';
        $end_date = '';

        foreach ($keys as $k => $key_name) {
            if ($key_name == 'branch_id' && isset($values[$k]) && $values[$k] != 'v') {
                $branch_id = explode('-', $values[$k]);
            }
            if ($key_name == 'school_year' && isset($values[$k]) && $values[$k] != 'v') {
                $school_year = $values[$k];
            }
            if ($key_name == 'keyword' && isset($values[$k]) && $values[$k] != 'v') {
                $keyword = $values[$k];
            }
            if ($key_name == 'start_date' && isset($values[$k]) && $values[$k] != 'v') {
                $start_date = $values[$k];
            }
            if ($key_name == 'end_date' && isset($values[$k]) && $values[$k] != 'v') {
                $end_date = $values[$k];
            }
        }

        // Điều kiện cơ bản
        $cond = " a.debt_amount = 0 AND a.branch_id IN (" . Auth::user()->getBranchesHasUser() . ")";

        if (!empty($branch_id)) {
            $cond .= " AND a.branch_id IN (" . implode(",", $branch_id) . ")";
        }

        if ($keyword !== '') {
            $cond .= " AND (s.lms_code LIKE '%$keyword%' OR s.name LIKE '%$keyword%' OR s.gud_mobile1 LIKE '%$keyword%') ";
        }

        if ($start_date) {
            $cond .= " AND a.id IN (SELECT agreement_id FROM payments WHERE debt = 0 AND charge_date >= '$start_date')";
        }
        if ($end_date) {
            $cond .= " AND a.id IN (SELECT agreement_id FROM payments WHERE debt = 0 AND charge_date <= '$end_date 23:59:59')";
        }

        $order_by = " ORDER BY a.id DESC ";

        $query = "SELECT 
                a.id AS agreement_id,
                a.must_charge AS combo_fee,
                s.lms_code AS student_code,
                s.name AS student_name,
                (SELECT SUM(c2.summary_sessions) FROM contracts c2 WHERE c2.agreement_id = a.id AND c2.status NOT IN (0,1,7,8)) AS total_combo_sessions
            FROM agreements AS a
                LEFT JOIN students AS s ON s.id = a.student_id
            WHERE $cond
            $order_by";

        $agreements = u::query($query);
        $flat_list = [];
        $grand_summary_sessions = 0;
        $grand_done_sessions = 0;
        $grand_left_sessions = 0;
        $grand_left_value = 0;

        if (!empty($agreements)) {
            $agreement_ids = [];
            foreach ($agreements as $agrm) {
                $agreement_ids[] = $agrm->agreement_id;
            }

            $str_ids = implode(',', $agreement_ids);
            $contractsQuery = "SELECT 
                    c.agreement_id, 
                    p.name AS course_name, 
                    c.summary_sessions, 
                    (SELECT COUNT(shs.id) FROM schedule_has_student shs WHERE shs.contract_id = c.id AND shs.status = 1 " . ($school_year ? " AND YEAR(shs.class_date) = '$school_year'" : "") . ") AS done_sessions
                FROM contracts c 
                LEFT JOIN products p ON p.id = c.product_id 
                WHERE c.agreement_id IN ($str_ids) AND c.status NOT IN (0,1,7,8)
                ORDER BY c.id ASC";

            $contracts = u::query($contractsQuery);
            $contracts_by_agrm = [];
            foreach ($contracts as $c) {
                $contracts_by_agrm[$c->agreement_id][] = $c;
            }

            foreach ($agreements as $agrm) {
                $agrm_contracts = isset($contracts_by_agrm[$agrm->agreement_id]) ? $contracts_by_agrm[$agrm->agreement_id] : [];
                $session_price = $agrm->total_combo_sessions > 0 ? (float) $agrm->combo_fee / $agrm->total_combo_sessions : 0;

                foreach ($agrm_contracts as $c) {
                    $c->summary_sessions = (int) $c->summary_sessions;
                    $c->done_sessions = (int) $c->done_sessions;
                    $c->left_sessions = max(0, $c->summary_sessions - $c->done_sessions);
                    $c->left_value = round($c->left_sessions * $session_price, 0);

                    $grand_summary_sessions += $c->summary_sessions;
                    $grand_done_sessions += $c->done_sessions;
                    $grand_left_sessions += $c->left_sessions;
                    $grand_left_value += $c->left_value;

                    $flat_list[] = [
                        'student_code' => $agrm->student_code,
                        'student_name' => $agrm->student_name,
                        'course_name' => $c->course_name,
                        'summary_sessions' => $c->summary_sessions,
                        'done_sessions' => $c->done_sessions,
                        'left_sessions' => $c->left_sessions,
                        'left_value' => $c->left_value,
                    ];
                }
            }
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);

        // ── Tiêu đề ──
        $sheet->setCellValue('A1', 'BÁO CÁO CHI TIẾT THEO TỪNG KHÓA TRONG COMBO');
        $sheet->mergeCells('A1:G1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);

        // ── Header row ──
        $headers = ['A2' => 'Mã HV', 'B2' => 'Họ tên', 'C2' => 'Tên khóa', 'D2' => 'Số buổi', 'E2' => 'Đã học', 'F2' => 'Còn lại', 'G2' => 'Giá trị còn lại'];
        foreach ($headers as $cell => $label) {
            $sheet->setCellValue($cell, $label);
        }

        $sheet->getColumnDimension('A')->setWidth(14);
        $sheet->getColumnDimension('B')->setWidth(28);
        $sheet->getColumnDimension('C')->setWidth(30);
        $sheet->getColumnDimension('D')->setWidth(13);
        $sheet->getColumnDimension('E')->setWidth(13);
        $sheet->getColumnDimension('F')->setWidth(13);
        $sheet->getColumnDimension('G')->setWidth(20);

        $hStyle = [
            'font' => ['bold' => true],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E8E8E8']],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER
            ],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'BBBBBB']]],
        ];
        $sheet->getStyle('A2:G2')->applyFromArray($hStyle);
        $sheet->getRowDimension(2)->setRowHeight(22);

        $borderOnly = ['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]]];
        $centerAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]];
        $rightAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT]];

        // ── Data rows ──
        $row_num = 3;
        foreach ($flat_list as $row) {
            $sheet->setCellValue('A' . $row_num, $row['student_code']);
            $sheet->setCellValue('B' . $row_num, $row['student_name']);
            $sheet->setCellValue('C' . $row_num, $row['course_name']);
            $sheet->setCellValue('D' . $row_num, $row['summary_sessions']);
            $sheet->setCellValue('E' . $row_num, $row['done_sessions']);
            $sheet->setCellValue('F' . $row_num, $row['left_sessions']);
            $sheet->setCellValue('G' . $row_num, $row['left_value']);

            $sheet->getStyle("A$row_num:G$row_num")->applyFromArray($borderOnly);
            $sheet->getStyle("D$row_num:F$row_num")->applyFromArray($centerAlign);
            $sheet->getStyle("G$row_num")->applyFromArray($rightAlign);
            $sheet->getStyle("G$row_num")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getRowDimension($row_num)->setRowHeight(20);
            $row_num++;
        }

        // ── Dòng TỔNG CỘNG ──
        $sheet->mergeCells("A$row_num:C$row_num");
        $sheet->setCellValue('A' . $row_num, 'TỔNG CỘNG');
        $sheet->setCellValue('D' . $row_num, $grand_summary_sessions);
        $sheet->setCellValue('E' . $row_num, $grand_done_sessions);
        $sheet->setCellValue('F' . $row_num, $grand_left_sessions);
        $sheet->setCellValue('G' . $row_num, $grand_left_value);

        $totalStyle = [
            'font' => ['bold' => true],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F0F0F0']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'AAAAAA']]],
        ];
        $sheet->getStyle("A$row_num:G$row_num")->applyFromArray($totalStyle);
        $sheet->getStyle("G$row_num")->applyFromArray($rightAlign);
        $sheet->getStyle("G$row_num")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getRowDimension($row_num)->setRowHeight(22);

        $writer = new Xlsx($spreadsheet);
        try {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="Bao cao chi tiet khoa hoc trong combo.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save("php://output");
        } catch (Exception $exception) {
            throw $exception;
        }
    }

    public function report19(Request $request, $key, $value)
    {
        set_time_limit(300);
        ini_set('memory_limit', '-1');

        $keys = explode(',', $key);
        $values = explode(',', $value);

        $branch_id = [];
        $start_date = '';
        $end_date = '';

        foreach ($keys as $k => $key_name) {
            if ($key_name == 'branch_id' && isset($values[$k]) && $values[$k] != 'v') {
                $branch_id = explode('-', $values[$k]);
            }
            if ($key_name == 'start_date' && isset($values[$k]) && $values[$k] != 'v') {
                $start_date = $values[$k];
            }
            if ($key_name == 'end_date' && isset($values[$k]) && $values[$k] != 'v') {
                $end_date = $values[$k];
            }
        }

        $agrm_cond = "a.debt_amount = 0 AND a.branch_id IN (" . Auth::user()->getBranchesHasUser() . ")";
        if (!empty($branch_id)) {
            $agrm_cond .= " AND a.branch_id IN (" . implode(",", $branch_id) . ")";
        }
        if ($start_date) {
            $agrm_cond .= " AND a.id IN (SELECT agreement_id FROM payments WHERE debt = 0 AND charge_date >= '$start_date')";
        }
        if ($end_date) {
            $agrm_cond .= " AND a.id IN (SELECT agreement_id FROM payments WHERE debt = 0 AND charge_date <= '$end_date 23:59:59')";
        }

        $query = "SELECT
                tf.id                                   AS tuition_fee_id,
                tf.name                                 AS course_name,
                COUNT(DISTINCT a.id)                    AS student_count,
                IFNULL(SUM(a.must_charge), 0)           AS total_revenue,
                (
                    SELECT SUM(c2.summary_sessions)
                    FROM contracts c2
                    WHERE c2.agreement_id = (
                        SELECT a3.id FROM agreements a3
                        WHERE a3.tuition_fee_id = tf.id
                          AND a3.debt_amount = 0
                        LIMIT 1
                    ) AND c2.status NOT IN (0,1,7,8)
                ) AS sessions_per_student
            FROM tuition_fee tf
            LEFT JOIN agreements a ON a.tuition_fee_id = tf.id AND $agrm_cond
            WHERE tf.status = 1
            GROUP BY tf.id, tf.name
            ORDER BY tf.name ASC";

        $rows = u::query($query);

        $total_students = 0;
        $total_revenue = 0;
        foreach ($rows as $row) {
            $total_students += (int) $row->student_count;
            $total_revenue += (float) $row->total_revenue;
        }

        $result = [];
        foreach ($rows as $row) {
            $count = (int) $row->student_count;
            $sessions = (int) $row->sessions_per_student;
            $percentage = $total_students > 0 ? round($count / $total_students * 100, 2) : 0;
            $result[] = [
                'course_name' => $row->course_name,
                'student_count' => $count,
                'percentage' => $percentage,
                'sessions_total' => $count * $sessions,
                'total_revenue' => (float) $row->total_revenue,
            ];
        }

        // --- Excel ---
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // ── Tiêu đề ──
        $sheet->setCellValue('A1', 'SỐ LƯỢNG HỌC VIÊN THEO TỪNG KHÓA');
        $sheet->mergeCells('A1:E1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);

        // ── Header ──
        $hCols = ['A' => 'Khóa học', 'B' => 'Số học viên', 'C' => 'Tỷ trọng %', 'D' => 'Số buổi phải dạy', 'E' => 'Doanh thu tương ứng'];
        foreach ($hCols as $col => $label) {
            $sheet->setCellValue($col . '2', $label);
        }

        $sheet->getColumnDimension('A')->setWidth(38);
        $sheet->getColumnDimension('B')->setWidth(16);
        $sheet->getColumnDimension('C')->setWidth(14);
        $sheet->getColumnDimension('D')->setWidth(20);
        $sheet->getColumnDimension('E')->setWidth(22);

        $hStyle = [
            'font' => ['bold' => true],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E8E8E8']],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER
            ],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'BBBBBB']]],
        ];
        $sheet->getStyle('A2:E2')->applyFromArray($hStyle);
        $sheet->getRowDimension(2)->setRowHeight(22);

        $borderOnly = ['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]]];
        $centerAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]];
        $rightAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT]];

        // ── Data rows ──
        $row_num = 3;
        foreach ($result as $row) {
            $sheet->setCellValue('A' . $row_num, $row['course_name']);
            $sheet->setCellValue('B' . $row_num, $row['student_count']);
            $sheet->setCellValue('C' . $row_num, $row['percentage'] . '%');
            $sheet->setCellValue('D' . $row_num, $row['sessions_total']);
            $sheet->setCellValue('E' . $row_num, $row['total_revenue']);

            $sheet->getStyle("A$row_num:E$row_num")->applyFromArray($borderOnly);
            $sheet->getStyle("B$row_num:D$row_num")->applyFromArray($centerAlign);
            $sheet->getStyle("E$row_num")->applyFromArray($rightAlign);
            $sheet->getStyle("E$row_num")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getRowDimension($row_num)->setRowHeight(20);
            $row_num++;
        }

        // ── Dòng TỔNG CỘNG ──
        $sheet->mergeCells("A$row_num:D$row_num");
        $sheet->setCellValue('A' . $row_num, 'TỔNG CỘNG');
        $sheet->setCellValue('E' . $row_num, $total_revenue);
        $totalStyle = [
            'font' => ['bold' => true],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F0F0F0']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'AAAAAA']]],
        ];
        $sheet->getStyle("A$row_num:E$row_num")->applyFromArray($totalStyle);
        $sheet->getStyle("E$row_num")->applyFromArray($rightAlign);
        $sheet->getStyle("E$row_num")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getRowDimension($row_num)->setRowHeight(22);

        $writer = new Xlsx($spreadsheet);
        try {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="So luong hoc vien theo tung khoa.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save("php://output");
        } catch (Exception $exception) {
            throw $exception;
        }
    }

    public function report20(Request $request, $key, $value)
    {
        set_time_limit(300);
        ini_set('memory_limit', '-1');

        $keys = explode(',', $key);
        $values = explode(',', $value);

        $branch_id = [];
        $start_date = '';
        $end_date = '';

        foreach ($keys as $k => $key_name) {
            if ($key_name == 'branch_id' && isset($values[$k]) && $values[$k] != 'v') {
                $branch_id = explode('-', $values[$k]);
            }
            if ($key_name == 'start_date' && isset($values[$k]) && $values[$k] != 'v') {
                $start_date = $values[$k];
            }
            if ($key_name == 'end_date' && isset($values[$k]) && $values[$k] != 'v') {
                $end_date = $values[$k];
            }
        }

        $branchCond = " a.branch_id IN (" . Auth::user()->getBranchesHasUser() . ")";
        if (!empty($branch_id)) {
            $branchCond .= " AND a.branch_id IN (" . implode(",", $branch_id) . ")";
        }
        $dateCond = '';
        if ($start_date) {
            $dateCond .= " AND a.full_fee_date >= '$start_date'";
        }
        if ($end_date) {
            $dateCond .= " AND a.full_fee_date <= '$end_date'";
        }
        $baseCond = "$branchCond AND a.debt_amount = 0 $dateCond";

        $query = "
            SELECT
                tf.name                 AS tuition_fee_name,
                tf.number_of_months      AS so_don_sau_tach,
                tf.price                AS gia_khoa_hoc,
                COUNT(a.id)             AS total_agreements,
                SUM(
                    CASE
                        WHEN a.count_recharge = 0 THEN 1
                        WHEN a.count_recharge > 0 THEN
                            CASE
                                WHEN (SELECT prev_a.id FROM agreements prev_a WHERE prev_a.student_id = a.student_id AND prev_a.tuition_fee_id = a.tuition_fee_id AND prev_a.count_recharge < a.count_recharge ORDER BY prev_a.count_recharge DESC LIMIT 1) IS NOT NULL
                                AND a.full_fee_date < (SELECT shs2.class_date FROM schedule_has_student shs2 INNER JOIN contracts c2 ON c2.id = shs2.contract_id INNER JOIN agreements prev_a2 ON prev_a2.id = c2.agreement_id WHERE prev_a2.student_id = a.student_id AND prev_a2.tuition_fee_id = a.tuition_fee_id AND prev_a2.count_recharge < a.count_recharge AND shs2.student_id = a.student_id AND shs2.status IN (1, 2) ORDER BY prev_a2.count_recharge DESC, shs2.class_date ASC LIMIT 1 OFFSET 7)
                                THEN 1 ELSE 0
                            END
                        ELSE 0
                    END
                ) AS count_new,
                SUM(
                    CASE
                        WHEN a.count_recharge > 0 THEN
                            CASE
                                WHEN (SELECT prev_a.id FROM agreements prev_a WHERE prev_a.student_id = a.student_id AND prev_a.tuition_fee_id = a.tuition_fee_id AND prev_a.count_recharge < a.count_recharge ORDER BY prev_a.count_recharge DESC LIMIT 1) IS NOT NULL
                                AND (a.full_fee_date IS NULL OR a.full_fee_date >= (SELECT shs2.class_date FROM schedule_has_student shs2 INNER JOIN contracts c2 ON c2.id = shs2.contract_id INNER JOIN agreements prev_a2 ON prev_a2.id = c2.agreement_id WHERE prev_a2.student_id = a.student_id AND prev_a2.tuition_fee_id = a.tuition_fee_id AND prev_a2.count_recharge < a.count_recharge AND shs2.student_id = a.student_id AND shs2.status IN (1, 2) ORDER BY prev_a2.count_recharge DESC, shs2.class_date ASC LIMIT 1 OFFSET 7))
                                THEN 1 ELSE 0
                            END
                        ELSE 0
                    END
                ) AS count_uplevel
            FROM agreements AS a
            LEFT JOIN tuition_fee AS tf ON tf.id = a.tuition_fee_id
            WHERE $baseCond
            GROUP BY tf.id, tf.name, tf.number_of_months, tf.price
            ORDER BY total_agreements DESC, tf.name ASC
        ";

        $list = u::query($query);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $lastColStr = self::applyStandardTemplate($sheet, 'BAO CAO DOANH SO CHI TIET THEO KHOA HOC', array ( 0 => 'BÁO CÁO DOANH SỐ CHI TIẾT THEO TỪNG KHÓA HỌC',), array ( 0 => '8', 1 => '42', 2 => '16', 3 => '22', 4 => '12', 5 => '12',));
        $borderOnly = ['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]]];
        $centerAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]];
        $rightAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT]];


        for ($i = 0; $i < count($list); $i++) {
            $x = $i + 4;
            $item = $list[$i];
            $sheet->setCellValue('A' . $x, $i + 1);
            $sheet->setCellValue('B' . $x, $item->tuition_fee_name);
            $sheet->setCellValue('C' . $x, $item->so_don_sau_tach);
            $sheet->setCellValue('D' . $x, $item->gia_khoa_hoc);
            $sheet->setCellValue('E' . $x, (int) $item->count_new);
            $sheet->setCellValue('F' . $x, (int) $item->count_uplevel);

            $sheet->getStyle("A$x:F$x")->applyFromArray($borderOnly);
            $sheet->getStyle("A$x")->applyFromArray($centerAlign);
            $sheet->getStyle("C$x:F$x")->applyFromArray($centerAlign);
            $sheet->getStyle("D$x")->applyFromArray($rightAlign);
            $sheet->getStyle("D$x")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('A' . $x . ':' . $lastColStr . $x)->applyFromArray(['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]]]);
            $sheet->getRowDimension($x)->setRowHeight(20);

            $totalNew += (int) $item->count_new;
            $totalUplevel += (int) $item->count_uplevel;
            $totalAll += (int) $item->total_agreements;
        }

        // Tổng cộng
        $tRow = count($list) + 3;
        $sheet->mergeCells("A$tRow:C$tRow");
        $sheet->setCellValue('A' . $tRow, 'TỔNG CỘNG');
        $sheet->setCellValue('D' . $tRow, '');
        $sheet->setCellValue('E' . $tRow, $totalNew);
        $sheet->setCellValue('F' . $tRow, $totalUplevel);
        $tStyle = ['font' => ['bold' => true], 'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F0F0F0']], 'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER], 'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'AAAAAA']]]];
        $sheet->getStyle("A$tRow:F$tRow")->applyFromArray($tStyle);
        $sheet->getRowDimension($tRow)->setRowHeight(22);

        $writer = new Xlsx($spreadsheet);
        try {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="Bao cao doanh so chi tiet theo khoa hoc.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save("php://output");
        } catch (Exception $exception) {
            throw $exception;
        }
    }

    public function report21(Request $request, $key, $value)
    {
        set_time_limit(300);
        ini_set('memory_limit', '-1');

        $keys = explode(',', $key);
        $values = explode(',', $value);

        $branch_id = [];
        $school_year = '';

        foreach ($keys as $k => $key_name) {
            if ($key_name == 'branch_id' && isset($values[$k]) && $values[$k] != 'v') {
                $branch_id = explode('-', $values[$k]);
            }
            if ($key_name == 'school_year' && isset($values[$k]) && $values[$k] != 'v') {
                $school_year = $values[$k];
            }
        }

        $branchIds = Auth::user()->getBranchesHasUser();
        $agCond = " a.debt_amount = 0 AND a.branch_id IN ($branchIds)";
        if (!empty($branch_id)) {
            $agCond .= " AND a.branch_id IN (" . implode(",", $branch_id) . ")";
        }

        // Queries (same as ReportsController@report21)
        $agStats = u::first("SELECT COUNT(a.id) AS total_agreements, SUM(IF(a.type_fee=1,1,0)) AS total_le, SUM(IF(a.type_fee=2,1,0)) AS total_combo FROM agreements AS a WHERE $agCond");
        $ctStats = u::first("SELECT COUNT(c.id) AS total_contracts, SUM(IF(a.type_fee=1,1,0)) AS total_le_ct, SUM(IF(a.type_fee=2,1,0)) AS total_combo_ct FROM contracts AS c INNER JOIN agreements AS a ON a.id=c.agreement_id WHERE $agCond AND c.status NOT IN (0,1,7,8)");
        $finStats = u::first("
            SELECT SUM(c.total_charged) AS total_charged_ct, SUM(c.summary_sessions) AS total_summary_sessions, SUM(c.done_sessions) AS total_done_sessions, SUM(c.left_sessions) AS total_left_sessions,
                SUM(CASE WHEN c.summary_sessions>0 THEN ROUND(c.total_charged*c.done_sessions/c.summary_sessions,0) ELSE 0 END) AS revenue_done,
                SUM(CASE WHEN c.summary_sessions>0 THEN ROUND(c.total_charged*c.left_sessions/c.summary_sessions,0) ELSE 0 END) AS revenue_left
            FROM contracts AS c INNER JOIN agreements AS a ON a.id=c.agreement_id WHERE $agCond AND c.status NOT IN (0,1,7,8)");

        $totalSummary = (int) ($finStats->total_summary_sessions ?? 0);
        $totalDone = (int) ($finStats->total_done_sessions ?? 0);
        $pct_done = $totalSummary > 0 ? round($totalDone / $totalSummary * 100, 2) : 0;
        $totalCharged = (float) ($finStats->total_charged_ct ?? 0);
        $revenueDone = (float) ($finStats->revenue_done ?? 0);
        $revenueLeft = (float) ($finStats->revenue_left ?? 0);
        $leftSessions = (int) ($finStats->total_left_sessions ?? 0);

        $val_total = (int) ($agStats->total_agreements ?? 0);
        $val_le = (int) ($agStats->total_le ?? 0);
        $val_combo = (int) ($agStats->total_combo ?? 0);
        $sach_total = (int) ($ctStats->total_contracts ?? 0);
        $sach_le = (int) ($ctStats->total_le_ct ?? 0);
        $sach_combo = (int) ($ctStats->total_combo_ct ?? 0);

        // Rows: [label, value, value_split, is_bold, is_money]
        $rows = [
            ['Tổng số học viên', $val_total, $sach_total, true, false],
            ['Số học viên đăng ký khóa lẻ', $val_le, $sach_le, false, false],
            ['Số học viên đăng ký combo', $val_combo, $sach_combo, false, false],
            ['Tổng doanh thu đã thu', $totalCharged, $totalCharged, false, true],
            ['Doanh thu đã thực hiện', $revenueDone, $revenueDone, false, true],
            ['Doanh thu chưa thực hiện (còn lại)', $revenueLeft, $revenueLeft, false, true],
            ['Số buổi đã dạy', $totalDone, $totalDone, false, false],
            ['Số buổi còn lại phải dạy', $leftSessions, $leftSessions, false, false],
            ['% hoàn thành trung bình', $pct_done . '%', $pct_done . '%', false, false],
        ];

        $yearLabel = $school_year ?: date('Y');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);

        // Tiêu đề
        $sheet->setCellValue('A1', 'BẢNG TỔNG QUAN QUẢN LÝ HỌC SINH NĂM ' . $yearLabel);
        $sheet->mergeCells('A1:C1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(32);

        // Dòng trống
        $sheet->getRowDimension(2)->setRowHeight(10);

        // Header cột
        $hStyle = [
            'font' => ['bold' => true],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E8E8E8']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'BBBBBB']]],
        ];
        $sheet->setCellValue('A3', 'Chỉ số');
        $sheet->setCellValue('B3', 'Giá trị');
        $sheet->setCellValue('C3', 'Giá trị khóa học sau tách');
        $sheet->getStyle('A3:C3')->applyFromArray($hStyle);
        $sheet->getRowDimension(3)->setRowHeight(28);

        $sheet->getColumnDimension('A')->setWidth(38);
        $sheet->getColumnDimension('B')->setWidth(24);
        $sheet->getColumnDimension('C')->setWidth(28);

        $borderStyle = ['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]]];
        $moneyFmt = '#,##0';
        $leftAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT]];
        $rightAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT]];

        foreach ($rows as $i => $row) {
            $x = $i + 4;
            [$label, $val, $split, $bold, $money] = $row;

            $sheet->setCellValue('A' . $x, $label);
            $sheet->setCellValue('B' . $x, $val);
            $sheet->setCellValue('C' . $x, $split);

            // Áp style chung
            $sheet->getStyle("A$x:C$x")->applyFromArray($borderStyle);
            $sheet->getStyle("A$x")->applyFromArray($leftAlign);  // Chỉ số → căn trái
            $sheet->getRowDimension($x)->setRowHeight(22);

            if ($bold) {
                // Dòng tổng số học viên: in đậm, số căn phải
                $sheet->getStyle("A$x:C$x")->getFont()->setBold(true);
                $sheet->getStyle("B$x")->applyFromArray($rightAlign);
                $sheet->getStyle("C$x")->applyFromArray($rightAlign);
            } elseif ($money) {
                // Dòng tiền tệ: căn phải + format tiền
                $sheet->getStyle("B$x")->applyFromArray($rightAlign);
                $sheet->getStyle("C$x")->applyFromArray($rightAlign);
                $sheet->getStyle("B$x")->getNumberFormat()->setFormatCode($moneyFmt);
                $sheet->getStyle("C$x")->getNumberFormat()->setFormatCode($moneyFmt);
            } else {
                // Số thường (buổi học, %) → đều căn phải
                $sheet->getStyle("B$x")->applyFromArray($rightAlign);
                $sheet->getStyle("C$x")->applyFromArray($rightAlign);
            }
        }

        $writer = new Xlsx($spreadsheet);
        try {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="Bang tong quan hoc sinh nam ' . $yearLabel . '.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save("php://output");
        } catch (Exception $exception) {
            throw $exception;
        }
    }

    public function report22(Request $request, $key, $value)
    {
        set_time_limit(300);
        ini_set('memory_limit', '-1');

        $keys = explode(',', $key);
        $values = explode(',', $value);

        $branch_id = [];
        $team_id = 0;
        $ec_id = 0;
        $keyword = '';
        $due_start = '';
        $due_end = '';
        $pay_start = '';
        $pay_end = '';
        $completion_status = -1;

        foreach ($keys as $k => $key_name) {
            $v = $values[$k] ?? '';
            if ($v === 'v')
                $v = '';
            switch ($key_name) {
                case 'branch_id':
                    $branch_id = $v ? explode('-', $v) : [];
                    break;
                case 'team_id':
                    $team_id = (int) $v;
                    break;
                case 'ec_id':
                    $ec_id = (int) $v;
                    break;
                case 'keyword':
                    $keyword = urldecode($v);
                    break;
                case 'due_start':
                    $due_start = $v;
                    break;
                case 'due_end':
                    $due_end = $v;
                    break;
                case 'pay_start':
                    $pay_start = $v;
                    break;
                case 'pay_end':
                    $pay_end = $v;
                    break;
                case 'completion_status':
                    $completion_status = (int) $v;
                    break;
            }
        }

        // Phân quyền dữ liệu
        $user = Auth::user();
        $userRoles = u::query("SELECT role_id FROM role_has_user WHERE user_id = {$user->id}");
        $roleIds = [];
        foreach ($userRoles as $ur) {
            $roleIds[] = $ur->role_id;
        }

        if (in_array(69, $roleIds)) {
            $team_id = $user->id;
        } elseif (in_array(68, $roleIds)) {
            $ec_id = $user->id;
        }

        $cond = " a.total_charged > 0 AND a.status > 0 AND a.branch_id IN (" . Auth::user()->getBranchesHasUser() . ")";
        if (!empty($branch_id)) {
            $cond .= " AND a.branch_id IN (" . implode(",", $branch_id) . ")";
        }
        if ($team_id > 0) {
            $cond .= " AND (a.ec_leader_id = $team_id OR ((a.ec_leader_id IS NULL OR a.ec_leader_id =0) AND a.ec_id = $team_id))";
        }
        if ($ec_id > 0) {
            $cond .= " AND a.ec_id = $ec_id";
        }
        if ($keyword !== '') {
            $kw = addslashes($keyword);
            $cond .= " AND (s.lms_code LIKE '%$kw%' OR s.name LIKE '%$kw%' OR s.gud_mobile1 LIKE '%$kw%')";
        }
        if ($completion_status == 1) {
            $cond .= " AND a.debt_amount = 0";
        } elseif ($completion_status == 0) {
            $cond .= " AND a.debt_amount > 0";
        }
        if ($due_start) {
            $cond .= " AND a.first_8th_session_date >= '$due_start'";
        }
        if ($due_end) {
            $cond .= " AND a.first_8th_session_date <= '$due_end'";
        }
        if ($pay_start) {
            $cond .= " AND (SELECT MAX(p.charge_date) FROM payments p WHERE p.agreement_id=a.id) >= '$pay_start'";
        }
        if ($pay_end) {
            $cond .= " AND (SELECT MAX(p.charge_date) FROM payments p WHERE p.agreement_id=a.id) <= '$pay_end'";
        }

        $list = u::query("
            SELECT
                s.lms_code,
                s.name AS student_name,
                tf.name AS course_name,
                CASE WHEN a.ec_leader_id IS NOT NULL
                    THEN (SELECT u.name FROM users u WHERE u.id = a.ec_leader_id)
                    ELSE (SELECT u.name FROM users u WHERE u.id = a.ec_id)
                END AS team_name,
                (SELECT u.name FROM users u WHERE u.id = a.ec_id) AS ec_name,
                a.must_charge, a.total_charged, a.debt_amount,
                (SELECT MAX(p.charge_date) FROM payments p WHERE p.agreement_id = a.id AND p.type = 1) AS last_pay_date,
                a.first_8th_session_date AS due_date
            FROM agreements AS a
            INNER JOIN students AS s ON s.id = a.student_id
            LEFT JOIN tuition_fee AS tf ON tf.id = a.tuition_fee_id
            WHERE $cond
            ORDER BY a.id DESC
        ");

        // Build Excel
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

        // Title
        $title = 'BÁO CÁO CHI TIẾT CÔNG NỢ THEO KHÁCH HÀNG';
        $sheet->setCellValue('A1', $title);
        $sheet->mergeCells('A1:J1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 13],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);
        $sheet->getRowDimension(2)->setRowHeight(6);

        // Headers
        $headers = ['Mã HV', 'Họ tên', 'Chương trình', 'Team KD', 'Thành viên sale', 'Tổng học phí', 'Đã thu', 'Còn phải thu', 'Trạng thái', 'Hạn TT', 'Ngày thu gần nhất'];
        $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K'];
        $hStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F46E5']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'FFFFFF']]],
        ];
        foreach ($headers as $i => $h) {
            $sheet->setCellValue($cols[$i] . '3', $h);
        }
        $sheet->getStyle('A3:J3')->applyFromArray($hStyle);
        $sheet->getRowDimension(3)->setRowHeight(24);

        // Column widths
        $widths = [12, 22, 22, 16, 16, 16, 14, 14, 16, 16, 16];
        foreach ($cols as $i => $c) {
            $sheet->getColumnDimension($c)->setWidth($widths[$i]);
        }

        $moneyFmt = '#,##0';
        $leftAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT]];
        $rightAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT]];
        $centerAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]];
        $borderStyle = ['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'E0E0E0']]]];

        $totalMust = 0;
        $totalCharged = 0;
        $totalDebt = 0;
        $row = 4;
        foreach ($list as $item) {
            $sheet->setCellValue('A' . $row, $item->lms_code);
            $sheet->setCellValue('B' . $row, $item->student_name);
            $sheet->setCellValue('C' . $row, $item->course_name ?? '');
            $sheet->setCellValue('D' . $row, $item->team_name ?? '');
            $sheet->setCellValue('E' . $row, $item->ec_name ?? '');
            $sheet->setCellValue('F' . $row, (float) $item->must_charge);
            $sheet->setCellValue('G' . $row, (float) $item->total_charged);
            $sheet->setCellValue('H' . $row, (float) $item->debt_amount);
            $sheet->setCellValue('I' . $row, ((float) $item->debt_amount > 0 ? 'Chưa hoàn thành' : 'Hoàn thành'));
            $sheet->setCellValue('J' . $row, $item->due_date ?? '');
            $sheet->setCellValue('K' . $row, $item->last_pay_date ?? '');

            $sheet->getStyle("A$row:K$row")->applyFromArray($borderStyle);
            $sheet->getStyle("A$row")->applyFromArray($centerAlign);
            $sheet->getStyle("B$row:E$row")->applyFromArray($leftAlign);
            $sheet->getStyle("F$row:H$row")->applyFromArray($rightAlign);
            $sheet->getStyle("F$row")->getNumberFormat()->setFormatCode($moneyFmt);
            $sheet->getStyle("G$row")->getNumberFormat()->setFormatCode($moneyFmt);
            $sheet->getStyle("H$row")->getNumberFormat()->setFormatCode($moneyFmt);
            $sheet->getStyle("I$row:K$row")->applyFromArray($centerAlign);
            $sheet->getRowDimension($row)->setRowHeight(18);

            // Tô màu dòng nợ cao
            if ((float) $item->debt_amount > 0) {
                $sheet->getStyle("H$row")->getFont()->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFD72B28'));
            }

            $totalMust += (float) $item->must_charge;
            $totalCharged += (float) $item->total_charged;
            $totalDebt += (float) $item->debt_amount;
            $row++;
        }

        // Dòng tổng cộng
        $sheet->mergeCells("A$row:E$row");
        $sheet->setCellValue('A' . $row, 'TỔNG CỘNG');
        $sheet->setCellValue('F' . $row, $totalMust);
        $sheet->setCellValue('G' . $row, $totalCharged);
        $sheet->setCellValue('H' . $row, $totalDebt);

        $totalStyle = [
            'font' => ['bold' => true],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EEF2FF']],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'BBBBBB']]],
        ];
        $sheet->getStyle("A$row:K$row")->applyFromArray($totalStyle);
        $sheet->getStyle("A$row")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("F$row:H$row")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("F$row")->getNumberFormat()->setFormatCode($moneyFmt);
        $sheet->getStyle("G$row")->getNumberFormat()->setFormatCode($moneyFmt);
        $sheet->getStyle("H$row")->getNumberFormat()->setFormatCode($moneyFmt);
        $sheet->getRowDimension($row)->setRowHeight(22);

        $writer = new Xlsx($spreadsheet);
        try {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="Bao cao cong no chi tiet.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save("php://output");
        } catch (Exception $exception) {
            throw $exception;
        }
    }

    public function report23(Request $request, $key, $value)
    {
        set_time_limit(300);
        $keys = explode(',', $key);
        $values = explode(',', $value);

        $branch_id = [];
        $start_date = '';
        $end_date = '';
        $raw_team_id = 0;
        $completion_status = -1;
        $register_status = -1;
        $pay_start_date = '';
        $pay_end_date = '';
        $salary_month = '';
        foreach ($keys as $k => $key_name) {
            $v = $values[$k] ?? '';
            if ($v === 'v')
                $v = '';
            switch ($key_name) {
                case 'branch_id':
                    $branch_id = $v ? explode('-', $v) : [];
                    break;
                case 'start_date':
                    $start_date = $v;
                    break;
                case 'end_date':
                    $end_date = $v;
                    break;
                case 'team_id':
                    $raw_team_id = $v;
                    break;
                case 'completion_status':
                    $completion_status = (int) $v;
                    break;
                case 'register_status':
                    $register_status = (int) $v;
                    break;
                case 'pay_start_date':
                    $pay_start_date = $v;
                    break;
                case 'pay_end_date':
                    $pay_end_date = $v;
                    break;
                case 'salary_month':
                    $salary_month = $v;
                    break;
                case 'salary_months':
                    $salary_months = explode('|', $v);
                    break;
            }
        }

        $user = Auth::user();
        $userRoles = u::query("SELECT role_id FROM role_has_user WHERE user_id = {$user->id}");
        $roleIds = [];
        foreach ($userRoles as $ur) {
            $roleIds[] = $ur->role_id;
        }

        $is_sale_leader = in_array(69, $roleIds);

        $cond = " a.status > 0 AND a.branch_id IN (" . Auth::user()->getBranchesHasUser() . ")";
        if (!empty($branch_id)) {
            $cond .= " AND a.branch_id IN (" . implode(",", $branch_id) . ")";
        }

        if ($is_sale_leader && (empty($raw_team_id) || $raw_team_id === 0 || $raw_team_id === '0')) {
            $cond .= " AND (a.ec_leader_id = {$user->id} OR ((a.ec_leader_id IS NULL OR a.ec_leader_id = 0) AND a.ec_id = {$user->id}))";
        } elseif (!empty($raw_team_id) && $raw_team_id !== 0 && $raw_team_id !== '0') {
            if (is_string($raw_team_id) && strpos($raw_team_id, 'p_') === 0) {
                $leader_id = (int) substr($raw_team_id, 2);
                $cond .= " AND s.source_id = 6";
                if (in_array($leader_id, [38, 49, 58])) {
                    $cond .= " AND (a.ec_leader_id = $leader_id OR ((a.ec_leader_id IS NULL OR a.ec_leader_id = 0) AND a.ec_id = $leader_id))";
                } elseif ($leader_id == -1) {
                    $cond .= " AND (a.ec_leader_id NOT IN (38,49,58) OR a.ec_leader_id IS NULL OR a.ec_leader_id = 0) AND (a.ec_id NOT IN (38,49,58) OR a.ec_id IS NULL OR a.ec_id = 0)";
                }
            } else {
                $leader_id = (int) $raw_team_id;
                $cond .= " AND (s.source_id IS NULL OR s.source_id != 6)";
                if ($leader_id > 0) {
                    $cond .= " AND (a.ec_leader_id = $leader_id OR ((a.ec_leader_id IS NULL OR a.ec_leader_id = 0) AND a.ec_id = $leader_id))";
                } elseif ($leader_id == -1) {
                    $cond .= " AND (a.ec_leader_id IS NULL OR a.ec_leader_id = 0) AND (a.ec_id IS NULL OR a.ec_id = 0)";
                }
            }
        }
        if ($completion_status == 1) {
            $cond .= " AND a.debt_amount = 0";
        } elseif ($completion_status == 2) {
            $cond .= " AND a.debt_amount > 0 AND a.total_charged > 0";
        } elseif ($completion_status == 3) {
            $cond .= " AND a.debt_amount > 0 AND a.total_charged = 0";
        }

        if ($register_status == 1) {
            $cond .= " AND a.count_recharge = 0";
        } elseif ($register_status == 2) {
            $cond .= " AND a.count_recharge > 0";
        }

        if ($start_date) {
            $cond .= " AND a.created_at >= '$start_date 00:00:00'";
        }
        if ($end_date) {
            $cond .= " AND a.created_at <= '$end_date 23:59:59'";
        }
        if ($pay_start_date) {
            $cond .= " AND (SELECT MAX(charge_date) FROM payments p WHERE p.agreement_id = a.id) >= '$pay_start_date 00:00:00'";
        }
        if ($pay_end_date) {
            $cond .= " AND (SELECT MAX(charge_date) FROM payments p WHERE p.agreement_id = a.id) <= '$pay_end_date 23:59:59'";
        }
        if (!isset($salary_months)) $salary_months = [];
        if (empty($salary_months) && !empty($salary_month) && $salary_month !== 'none') {
            $salary_months = [$salary_month];
        }
        if (empty($salary_months) && $salary_month === 'none') {
            $salary_months = ['none'];
        }
        if (empty($salary_months) && $salary_month === '') {
            $salary_months = [''];
        }

        $final_result_map = [];
        $sum = ['new_count' => 0, 'uplv_count' => 0, 'unseparated_sales' => 0, 'separated_sales' => 0, 'new_revenue' => 0.0, 'uplv_revenue' => 0.0, 'total_revenue' => 0.0, 'salary' => 0.0];

        foreach ($salary_months as $sm_iter) {
            $cond_loop = $cond;
            $join_history = "";
            $expr_must_charge = "a.must_charge";
            $expr_discount = "a.discount_amount";
            $expr_truy_thu = "COALESCE((SELECT SUM(arh_prev.revenue_amount) 
                     FROM agreements_revenue_histories arh_prev 
                     WHERE arh_prev.agreement_id = a.id 
                     AND arh_prev.salary_month < a.salary_month), 0)";

            $expr_separated_sales = "tf.number_of_months";
            $expr_truy_thu_separated = "COALESCE((SELECT SUM(arh_prev.separated_sales) 
                     FROM agreements_revenue_histories arh_prev 
                     WHERE arh_prev.agreement_id = a.id 
                     AND arh_prev.salary_month < a.salary_month), 0)";

            if ($sm_iter === 'none') {
                $cond_loop .= " AND (a.salary_month IS NULL OR a.salary_month = '') AND NOT EXISTS (SELECT 1 FROM agreements_revenue_histories arh WHERE arh.agreement_id = a.id)";
            } elseif ($sm_iter !== '') {
                $sm = addslashes($sm_iter);
                $today = Carbon::now();
                if ($today->day <= 5) {
                    $targetMonth = $today->copy()->subMonth()->format('Y-m');
                } else {
                    $targetMonth = $today->format('Y-m');
                }
                if($sm == $targetMonth){
                   $cond_loop .= " AND (a.salary_month = '$sm')";
                } else {
                    $cond_loop .= " AND (a.salary_month = '$sm' OR EXISTS (SELECT 1 FROM agreements_revenue_histories arh WHERE arh.agreement_id = a.id AND arh.salary_month = '$sm'))";
                
                    $join_history = "LEFT JOIN agreements_revenue_histories arh_current ON arh_current.agreement_id = a.id AND arh_current.salary_month = '$sm'";
                    $expr_must_charge = "COALESCE(arh_current.must_charge, a.must_charge)";
                    $expr_discount = "COALESCE(arh_current.discount_amount, a.discount_amount)";
                    $expr_truy_thu = "COALESCE((SELECT SUM(arh_prev.revenue_amount) 
                        FROM agreements_revenue_histories arh_prev 
                        WHERE arh_prev.agreement_id = a.id 
                        AND arh_prev.salary_month < '$sm'), 0)";
                        
                    $expr_separated_sales = "COALESCE(arh_current.separated_sales, tf.number_of_months)";
                    $expr_truy_thu_separated = "COALESCE((SELECT SUM(arh_prev.separated_sales) 
                        FROM agreements_revenue_histories arh_prev 
                        WHERE arh_prev.agreement_id = a.id 
                        AND arh_prev.salary_month < '$sm'), 0)";
                }
            }

            $cond_loop .= " AND NOT (a.discount_amount >= 0.3 * a.must_charge AND a.must_charge > 0)";

            $query = "
                SELECT
                    ANY_VALUE(
                        CONCAT(
                            IF(s.source_id = 6, 'p_', ''),
                            CASE
                                WHEN s.source_id = 6 THEN
                                    CASE
                                        WHEN a.ec_leader_id IN (38, 49, 58) THEN a.ec_leader_id
                                        WHEN a.ec_id IN (38, 49, 58) THEN a.ec_id
                                        ELSE -1
                                    END
                                ELSE
                                    COALESCE(NULLIF(a.ec_leader_id, 0), a.ec_id, -1)
                            END
                        )
                    ) AS team_user_id,
                    ANY_VALUE(
                        CASE WHEN s.source_id = 6 THEN
                            CASE
                                WHEN a.ec_leader_id IN (38, 49, 58) THEN CONCAT('PAGE - ', (SELECT u.name FROM users u WHERE u.id = a.ec_leader_id))
                                WHEN a.ec_id IN (38, 49, 58) THEN CONCAT('PAGE - ', (SELECT u.name FROM users u WHERE u.id = a.ec_id))
                                ELSE 'PAGE - Khác (Không có team KD)'
                            END
                        ELSE
                            CASE
                                WHEN a.ec_leader_id IS NOT NULL AND a.ec_leader_id > 0 THEN
                                    (SELECT u.name FROM users u WHERE u.id = a.ec_leader_id)
                                WHEN a.ec_id IS NOT NULL AND a.ec_id > 0 THEN
                                    (SELECT u.name FROM users u WHERE u.id = a.ec_id)
                                ELSE
                                    'Khác (Không có team KD)'
                            END
                        END
                    ) AS team_name,
                    IF(s.source_id = 6, 1, 0)                               AS is_page,
                    COUNT(CASE WHEN a.count_recharge = 0 THEN 1 END)       AS new_count,
                    COUNT(CASE WHEN a.count_recharge > 0 THEN 1 END)       AS uplv_count,
                    COUNT(a.id)                                            AS unseparated_sales,
                    SUM(COALESCE($expr_separated_sales, 0) - $expr_truy_thu_separated) AS separated_sales,
                    SUM(CASE WHEN a.count_recharge = 0 THEN ($expr_must_charge - COALESCE($expr_discount, 0) - $expr_truy_thu) ELSE 0 END) AS new_revenue,
                    SUM(CASE WHEN a.count_recharge > 0 THEN ($expr_must_charge - COALESCE($expr_discount, 0) - $expr_truy_thu) ELSE 0 END) AS uplv_revenue,
                    SUM($expr_must_charge - COALESCE($expr_discount, 0) - $expr_truy_thu) AS total_revenue
                FROM agreements AS a
                INNER JOIN students AS s ON s.id = a.student_id
                LEFT JOIN tuition_fee AS tf ON tf.id = a.tuition_fee_id
                $join_history
                WHERE $cond_loop
                GROUP BY
                    IF(s.source_id = 6, 1, 0),
                    CASE
                        WHEN s.source_id = 6 THEN
                            CASE
                                WHEN a.ec_leader_id IN (38, 49, 58) THEN a.ec_leader_id
                                WHEN a.ec_id IN (38, 49, 58) THEN a.ec_id
                                ELSE -1
                            END
                        ELSE
                            COALESCE(NULLIF(a.ec_leader_id, 0), a.ec_id, -1)
                    END
            ";

            $rows = u::query($query);
            foreach ($rows as $row) {
                $tid = $row->team_user_id;
                if (!isset($final_result_map[$tid])) {
                    $final_result_map[$tid] = (array) $row;
                    $final_result_map[$tid]['new_count'] = 0;
                    $final_result_map[$tid]['uplv_count'] = 0;
                    $final_result_map[$tid]['unseparated_sales'] = 0;
                    $final_result_map[$tid]['separated_sales'] = 0;
                    $final_result_map[$tid]['new_revenue'] = 0.0;
                    $final_result_map[$tid]['uplv_revenue'] = 0.0;
                    $final_result_map[$tid]['total_revenue'] = 0.0;
                }
                $final_result_map[$tid]['new_count'] += (int) $row->new_count;
                $final_result_map[$tid]['uplv_count'] += (int) $row->uplv_count;
                $final_result_map[$tid]['unseparated_sales'] += (int) $row->unseparated_sales;
                $final_result_map[$tid]['separated_sales'] += (int) $row->separated_sales;
                $final_result_map[$tid]['new_revenue'] += (float) $row->new_revenue;
                $final_result_map[$tid]['uplv_revenue'] += (float) $row->uplv_revenue;
                $final_result_map[$tid]['total_revenue'] += (float) $row->total_revenue;
            }
        }
        
        $rows_array = array_values($final_result_map);
        usort($rows_array, function($a, $b) {
            return strcmp($a['team_name'], $b['team_name']);
        });
        
        // Convert rows back to object to be compatible with existing code
        $rows = array_map(function($item) {
            return (object) $item;
        }, $rows_array);

        // ---- Build Excel ----
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

        $period = ($start_date ? $start_date : '...') . ' – ' . ($end_date ? $end_date : '...');
        $title = 'THỐNG KÊ DOANH THU THEO TEAM SALE  |  Full fee: ' . $period;
        $sheet->setCellValue('A1', $title);
        $sheet->mergeCells('A1:H1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);
        $sheet->getRowDimension(2)->setRowHeight(5);

        // Row 3: merged group header
        $sheet->setCellValue('C3', 'DOANH SỐ');
        $sheet->mergeCells('C3:F3');
        $sheet->getStyle('C3')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '16A34A']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ]);

        // Row 4: column headers
        $headers = ['STT', 'TEAM', 'MỚI', 'UP LV', 'DOANH SỐ (CHƯA TÁCH)', 'DOANH SỐ (SAU TÁCH)', 'DOANH THU', 'LƯƠNG SALE'];
        $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
        $hBgColor = ['A' => '4F46E5', 'B' => '4F46E5', 'C' => '16A34A', 'D' => '16A34A', 'E' => '518E47', 'F' => '518E47', 'G' => 'EA580C', 'H' => 'EA580C'];
        foreach ($headers as $i => $h) {
            $c = $cols[$i];
            $sheet->setCellValue($c . '4', $h);
            $sheet->getStyle($c . '4')->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => $hBgColor[$c]]],
                'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'FFFFFF']]],
            ]);
        }
        $sheet->getRowDimension(3)->setRowHeight(20);
        $sheet->getRowDimension(4)->setRowHeight(22);

        // Column widths
        $widths = ['A' => 8, 'B' => 28, 'C' => 12, 'D' => 12, 'E' => 22, 'F' => 22, 'G' => 18, 'H' => 18];
        foreach ($widths as $c => $w) {
            $sheet->getColumnDimension($c)->setWidth($w);
        }

        $moneyFmt = '#,##0';
        $borderStyle = ['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'E0E0E0']]]];
        $center = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]];
        $right = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT]];
        $left = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT]];

        $sumNew = 0;
        $sumUplv = 0;
        $sumUnseparated = 0;
        $sumSeparated = 0;
        $sumRevenue = 0.0;
        $sumSalary = 0.0;
        $row = 5;
        foreach ($rows as $idx => $item) {
            $new_rev = (float) $item->new_revenue;
            $uplv_rev = (float) $item->uplv_revenue;
            $is_page = (int) ($item->is_page ?? 0);
            $new_rate = $is_page ? 0.05 : 0.10;
            $uplv_rate = $is_page ? 0.03 : 0.06;
            $salary = round($new_rev * $new_rate + $uplv_rev * $uplv_rate);
            $total = (float) $item->total_revenue;

            $sheet->setCellValue('A' . $row, $idx + 1);
            $sheet->setCellValue('B' . $row, $item->team_name ?? '—');
            $sheet->setCellValue('C' . $row, (int) $item->new_count);
            $sheet->setCellValue('D' . $row, (int) $item->uplv_count);
            $sheet->setCellValue('E' . $row, $item->unseparated_sales);
            $sheet->setCellValue('F' . $row, $item->separated_sales);
            $sheet->setCellValue('G' . $row, $total);
            $sheet->setCellValue('H' . $row, $salary);

            $sheet->getStyle("A$row:H$row")->applyFromArray($borderStyle);
            $sheet->getStyle("A$row")->applyFromArray($center);
            $sheet->getStyle("B$row")->applyFromArray($left);
            $sheet->getStyle("C$row:F$row")->applyFromArray($center);
            $sheet->getStyle("G$row:H$row")->applyFromArray($right);
            $sheet->getStyle("G$row")->getNumberFormat()->setFormatCode($moneyFmt);
            $sheet->getStyle("H$row")->getNumberFormat()->setFormatCode($moneyFmt);
            $sheet->getRowDimension($row)->setRowHeight(18);

            $sumNew += (int) $item->new_count;
            $sumUplv += (int) $item->uplv_count;
            $sumUnseparated += $item->unseparated_sales;
            $sumSeparated += $item->separated_sales;
            $sumRevenue += $total;
            $sumSalary += $salary;
            $row++;
        }

        // Dòng tổng
        $sheet->mergeCells("A$row:B$row");
        $sheet->setCellValue('A' . $row, 'TỔNG');
        $sheet->setCellValue('C' . $row, $sumNew);
        $sheet->setCellValue('D' . $row, $sumUplv);
        $sheet->setCellValue('E' . $row, $sumUnseparated);
        $sheet->setCellValue('F' . $row, $sumSeparated);
        $sheet->setCellValue('G' . $row, $sumRevenue);
        $sheet->setCellValue('H' . $row, $sumSalary);
        $totalStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F46E5']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT],
        ];
        $sheet->getStyle("A$row:H$row")->applyFromArray($totalStyle);
        $sheet->getStyle("A$row")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("B$row")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("C$row:F$row")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("G$row")->getNumberFormat()->setFormatCode($moneyFmt);
        $sheet->getStyle("H$row")->getNumberFormat()->setFormatCode($moneyFmt);
        $sheet->getRowDimension($row)->setRowHeight(22);

        $writer = new Xlsx($spreadsheet);
        try {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="Thong ke doanh thu team sale.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save("php://output");
        } catch (Exception $exception) {
            throw $exception;
        }
    }
    public function report24(Request $request, $key, $value)
    {
        set_time_limit(300);
        ini_set('memory_limit', '-1');

        $keys = explode(',', $key);
        $values = explode(',', $value);

        $branch_id = [];
        $team_id = 0;
        $ec_id = 0;
        $keyword = '';
        $start_date = '';
        $end_date = '';
        $completion_status = -1;

        foreach ($keys as $k => $key_name) {
            $v = $values[$k] ?? '';
            if ($v === 'v')
                $v = '';
            switch ($key_name) {
                case 'branch_id':
                    $branch_id = $v ? explode('-', $v) : [];
                    break;
                case 'team_id':
                    $team_id = (int) $v;
                    break;
                case 'ec_id':
                    $ec_id = (int) $v;
                    break;
                case 'keyword':
                    $keyword = urldecode($v);
                    break;
                case 'start_date':
                    $start_date = $v;
                    break;
                case 'end_date':
                    $end_date = $v;
                    break;
                case 'completion_status':
                    $completion_status = (int) $v;
                    break;
            }
        }

        $user = Auth::user();
        $userRoles = u::query("SELECT role_id FROM role_has_user WHERE user_id = {$user->id}");
        $roleIds = [];
        foreach ($userRoles as $ur) {
            $roleIds[] = $ur->role_id;
        }

        if (in_array(69, $roleIds)) {
            $team_id = $user->id;
        } elseif (in_array(68, $roleIds)) {
            $ec_id = $user->id;
        }

        $cond = " a.status > 0 AND a.branch_id IN (" . Auth::user()->getBranchesHasUser() . ")";
        if (!empty($branch_id)) {
            $cond .= " AND a.branch_id IN (" . implode(",", $branch_id) . ")";
        }
        if ($team_id > 0) {
            $cond .= " AND (a.ec_leader_id = $team_id OR (a.ec_leader_id IS NULL AND a.ec_id = $team_id))";
        }
        if ($ec_id > 0) {
            $cond .= " AND a.ec_id = $ec_id";
        }
        if ($keyword !== '') {
            $kw = addslashes($keyword);
            $cond .= " AND (s.lms_code LIKE '%$kw%' OR s.name LIKE '%$kw%' OR s.gud_mobile1 LIKE '%$kw%')";
        }
        if ($completion_status == 1) {
            $cond .= " AND a.debt_amount = 0";
        } elseif ($completion_status == 0) {
            $cond .= " AND a.debt_amount > 0";
        }
        if ($start_date) {
            $cond .= " AND a.created_at >= '$start_date 00:00:00'";
        }
        if ($end_date) {
            $cond .= " AND a.created_at <= '$end_date 23:59:59'";
        }

        $query = "
            SELECT
                DATE(a.created_at) AS date_0,
                IF(a.count_recharge = 0, 'Mới', 'Up level') AS status_register,
                tf.name AS course_name,
                s.name AS student_name,
                s.gud_mobile1 AS phone,
                CASE
                    WHEN a.ec_leader_id IS NOT NULL THEN (SELECT u.name FROM users u WHERE u.id = a.ec_leader_id)
                    ELSE (SELECT u.name FROM users u WHERE u.id = a.ec_id)
                END AS team_name,
                s.address,
                a.must_charge,
                IF(a.group_type > 0, CONCAT('Nhóm ', a.group_type), 'Không') AS dk_chung,
                (SELECT amount FROM payments p WHERE p.agreement_id = a.id AND p.type = 1 ORDER BY id ASC LIMIT 1) AS p1_amount,
                (SELECT charge_date FROM payments p WHERE p.agreement_id = a.id AND p.type = 1 ORDER BY id ASC LIMIT 1) AS p1_date,
                (SELECT SUM(amount) FROM payments p WHERE p.agreement_id = a.id AND p.type = 1) AS total_paid,
                (SELECT MAX(charge_date) FROM payments p WHERE p.agreement_id = a.id AND p.type = 1) AS last_pay_date,
                a.discount_amount AS discount,
                a.debt_amount,
                a.id AS agreement_id
            FROM agreements AS a
            INNER JOIN students AS s ON s.id = a.student_id
            LEFT JOIN tuition_fee AS tf ON tf.id = a.tuition_fee_id
            WHERE $cond
            ORDER BY a.id DESC
        ";

        $list = u::query($query);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

        $title = 'BÁO CÁO PHỤC VỤ XUẤT HÓA ĐƠN';
        $sheet->setCellValue('A1', $title);
        $sheet->mergeCells('A1:V1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 13],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $headers = ['STT', 'Ngày tạo', 'Trạng thái đăng ký', 'Khoá học đăng kí', 'Họ và tên', 'Sđt', 'Team kinh doanh', 'ĐỊA CHỈ NHẬN SÁCH', 'Giá khoá học', 'DK chung', 'Học phí đợt 1 (Đã duyệt)', 'Ngày CK 1 (Đã duyệt)', 'Học phí đợt 2 (Đã duyệt)', 'Ngày CK 2 (Đã duyệt)', 'Ảnh Bill (Đã duyệt)', 'Học phí đợt 1 (Chưa duyệt)', 'Ngày CK 1 (Chưa duyệt)', 'Học phí đợt 2 (Chưa duyệt)', 'Ngày CK 2 (Chưa duyệt)', 'Ảnh Bill (Chưa duyệt)', 'Giảm trừ', 'Công nợ'];
        $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V'];

        $hStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F46E5']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'FFFFFF']]],
        ];

        foreach ($headers as $i => $h) {
            $sheet->setCellValue($cols[$i] . '3', $h);
        }
        $sheet->getStyle('A3:V3')->applyFromArray($hStyle);
        $sheet->getRowDimension(3)->setRowHeight(24);

        $widths = [8, 14, 16, 22, 22, 14, 16, 22, 16, 12, 16, 14, 16, 14, 30, 16, 14, 16, 14, 30, 14, 16];
        foreach ($cols as $i => $c) {
            $sheet->getColumnDimension($c)->setWidth($widths[$i]);
        }

        $moneyFmt = '#,##0';
        $borderStyle = ['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'E0E0E0']]]];
        $centerAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]];
        $leftAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT]];
        $rightAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT]];

        $rowIdx = 4;
        foreach ($list as $idx => $item) {
            $p1_amount = (float) $item->p1_amount;
            $total_paid = (float) $item->total_paid;
            $p2_amount = $total_paid - $p1_amount;
            if ($p2_amount < 0)
                $p2_amount = 0;
            $p2_date = ($p2_amount > 0) ? $item->last_pay_date : '';

            $agrmId = $item->agreement_id;
            $tmpPayments = u::query("SELECT attachments FROM tmp_payments WHERE agreement_id = $agrmId AND status = 1");
            $bills = [];
            foreach ($tmpPayments as $tp) {
                if (!empty($tp->attachments)) {
                    $arr = json_decode($tp->attachments, true);
                    if (is_array($arr)) {
                        foreach ($arr as $path) {
                            $fullUrl = rtrim(env('APP_URL'), '/') . '/' . ltrim($path, '/');
                            $bills[] = $fullUrl;
                        }
                    }
                }
            }
            $img_bill_str = implode("\n", $bills);

            // Fetch Chua Duyet
            $p1_amount_cd = 0;
            $p1_date_cd = '';
            $p2_amount_cd = 0;
            $p2_date_cd = '';
            $tmpPaymentsCd = u::query("SELECT charge_amount, charge_date, attachments FROM tmp_payments WHERE agreement_id = $agrmId AND status = 0 AND type = 1 ORDER BY id ASC");
            $bills_cd = [];
            if (count($tmpPaymentsCd) > 0) {
                $p1_amount_cd = (float) $tmpPaymentsCd[0]->charge_amount;
                $p1_date_cd = substr($tmpPaymentsCd[0]->charge_date, 0, 10);
                $total_paid_cd = 0;
                $last_pay_date_cd = '';
                foreach ($tmpPaymentsCd as $tp_cd) {
                    $total_paid_cd += (float) $tp_cd->charge_amount;
                    if ($tp_cd->charge_date) {
                        $last_pay_date_cd = substr($tp_cd->charge_date, 0, 10);
                    }
                    if (!empty($tp_cd->attachments)) {
                        $arr = json_decode($tp_cd->attachments, true);
                        if (is_array($arr)) {
                            foreach ($arr as $path) {
                                $fullUrl = rtrim(env('APP_URL'), '/') . '/' . ltrim($path, '/');
                                $bills_cd[] = $fullUrl;
                            }
                        }
                    }
                }
                $p2_amount_cd = $total_paid_cd - $p1_amount_cd;
                if ($p2_amount_cd < 0)
                    $p2_amount_cd = 0;
                $p2_date_cd = ($p2_amount_cd > 0) ? $last_pay_date_cd : '';
            }
            $img_bill_str_cd = implode("\n", $bills_cd);

            $sheet->setCellValue('A' . $rowIdx, $idx + 1);
            $sheet->setCellValue('B' . $rowIdx, $item->date_0);
            $sheet->setCellValue('C' . $rowIdx, $item->status_register);
            $sheet->setCellValue('D' . $rowIdx, $item->course_name ?? '—');
            $sheet->setCellValue('E' . $rowIdx, $item->student_name);
            $sheet->setCellValue('F' . $rowIdx, $item->phone);
            $sheet->setCellValue('G' . $rowIdx, $item->team_name ?? '—');
            $sheet->setCellValue('H' . $rowIdx, $item->address ?? '—');
            $sheet->setCellValue('I' . $rowIdx, (float) $item->must_charge);
            $sheet->setCellValue('J' . $rowIdx, $item->dk_chung);
            $sheet->setCellValue('K' . $rowIdx, $p1_amount);
            $sheet->setCellValue('L' . $rowIdx, $item->p1_date);
            $sheet->setCellValue('M' . $rowIdx, $p2_amount);
            $sheet->setCellValue('N' . $rowIdx, $p2_date);
            $sheet->setCellValue('O' . $rowIdx, $img_bill_str);
            $sheet->setCellValue('P' . $rowIdx, $p1_amount_cd);
            $sheet->setCellValue('Q' . $rowIdx, $p1_date_cd);
            $sheet->setCellValue('R' . $rowIdx, $p2_amount_cd);
            $sheet->setCellValue('S' . $rowIdx, $p2_date_cd);
            $sheet->setCellValue('T' . $rowIdx, $img_bill_str_cd);
            $sheet->setCellValue('U' . $rowIdx, (float) $item->discount);
            $sheet->setCellValue('V' . $rowIdx, (float) $item->debt_amount);

            $sheet->getStyle("A$rowIdx:V$rowIdx")->applyFromArray($borderStyle);
            $sheet->getStyle("A$rowIdx:C$rowIdx")->applyFromArray($centerAlign);
            $sheet->getStyle("D$rowIdx:H$rowIdx")->applyFromArray($leftAlign);
            $sheet->getStyle("I$rowIdx")->applyFromArray($rightAlign);
            $sheet->getStyle("I$rowIdx")->getNumberFormat()->setFormatCode($moneyFmt);
            $sheet->getStyle("J$rowIdx")->applyFromArray($centerAlign);
            $sheet->getStyle("K$rowIdx")->applyFromArray($rightAlign);
            $sheet->getStyle("K$rowIdx")->getNumberFormat()->setFormatCode($moneyFmt);
            $sheet->getStyle("L$rowIdx")->applyFromArray($centerAlign);
            $sheet->getStyle("M$rowIdx")->applyFromArray($rightAlign);
            $sheet->getStyle("M$rowIdx")->getNumberFormat()->setFormatCode($moneyFmt);
            $sheet->getStyle("N$rowIdx")->applyFromArray($centerAlign);
            $sheet->getStyle("O$rowIdx")->applyFromArray($leftAlign);
            $sheet->getStyle("O$rowIdx")->getAlignment()->setWrapText(true);

            $sheet->getStyle("P$rowIdx")->applyFromArray($rightAlign);
            $sheet->getStyle("P$rowIdx")->getNumberFormat()->setFormatCode($moneyFmt);
            $sheet->getStyle("Q$rowIdx")->applyFromArray($centerAlign);
            $sheet->getStyle("R$rowIdx")->applyFromArray($rightAlign);
            $sheet->getStyle("R$rowIdx")->getNumberFormat()->setFormatCode($moneyFmt);
            $sheet->getStyle("S$rowIdx")->applyFromArray($centerAlign);
            $sheet->getStyle("T$rowIdx")->applyFromArray($leftAlign);
            $sheet->getStyle("T$rowIdx")->getAlignment()->setWrapText(true);

            if (!empty($bills)) {
                $sheet->getCell('O' . $rowIdx)->getHyperlink()->setUrl($bills[0]);
                $sheet->getStyle('O' . $rowIdx)->getFont()->getColor()->setARGB(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_BLUE);
                $sheet->getStyle('O' . $rowIdx)->getFont()->setUnderline(true);
            }
            if (!empty($bills_cd)) {
                $sheet->getCell('T' . $rowIdx)->getHyperlink()->setUrl($bills_cd[0]);
                $sheet->getStyle('T' . $rowIdx)->getFont()->getColor()->setARGB(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_BLUE);
                $sheet->getStyle('T' . $rowIdx)->getFont()->setUnderline(true);
            }

            $sheet->getStyle("U$rowIdx:V$rowIdx")->applyFromArray($rightAlign);
            $sheet->getStyle("U$rowIdx")->getNumberFormat()->setFormatCode($moneyFmt);
            $sheet->getStyle("V$rowIdx")->getNumberFormat()->setFormatCode($moneyFmt);

            if ((float) $item->debt_amount > 0) {
                $sheet->getStyle("V$rowIdx")->getFont()->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFD72B28'));
            }

            $rowIdx++;
        }

        $writer = new Xlsx($spreadsheet);
        try {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="Bao cao phuc vu xuat hoa don.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save("php://output");
        } catch (Exception $exception) {
            throw $exception;
        }
    }

    public function report25(Request $request, $key, $value)
    {
        set_time_limit(300);
        ini_set('memory_limit', '-1');

        $keys = explode(',', $key);
        $values = explode(',', $value);

        $branch_id = [];
        $raw_team_id = 0;
        $ec_id = 0;
        $keyword = '';
        $start_date = '';
        $end_date = '';
        $pay_start_date = '';
        $pay_end_date = '';
        $completion_status = -1;
        $register_status = -1;
        $salary_month = '';

        foreach ($keys as $k => $key_name) {
            $v = $values[$k] ?? '';
            if ($v === 'v')
                $v = '';
            switch ($key_name) {
                case 'branch_id':
                    $branch_id = $v ? explode('-', $v) : [];
                    break;
                case 'team_id':
                    $raw_team_id = $v;
                    break;
                case 'ec_id':
                    $ec_id = (int) $v;
                    break;
                case 'keyword':
                    $keyword = urldecode($v);
                    break;
                case 'start_date':
                    $start_date = $v;
                    break;
                case 'end_date':
                    $end_date = $v;
                    break;
                case 'pay_start_date':
                    $pay_start_date = $v;
                    break;
                case 'pay_end_date':
                    $pay_end_date = $v;
                    break;
                case 'completion_status':
                    $completion_status = (int) $v;
                    break;
                case 'register_status':
                    $register_status = (int) $v;
                    break;
                case 'salary_month':
                    $salary_month = $v;
                    break;
            }
        }

        $user = Auth::user();
        $userRoles = u::query("SELECT role_id FROM role_has_user WHERE user_id = {$user->id}");
        $roleIds = [];
        foreach ($userRoles as $ur) {
            $roleIds[] = $ur->role_id;
        }

        $is_sale_leader = in_array(69, $roleIds);
        if (in_array(68, $roleIds) && !$is_sale_leader) {
            $ec_id = $user->id;
        }

        $cond = " a.status > 0 AND a.branch_id IN (" . Auth::user()->getBranchesHasUser() . ")";
        if (!empty($branch_id)) {
            $cond .= " AND a.branch_id IN (" . implode(",", $branch_id) . ")";
        }

        if ($is_sale_leader && (empty($raw_team_id) || $raw_team_id === 0 || $raw_team_id === '0')) {
            $cond .= " AND (a.ec_leader_id = {$user->id} OR ((a.ec_leader_id IS NULL OR a.ec_leader_id = 0) AND a.ec_id = {$user->id}))";
        } elseif (!empty($raw_team_id) && $raw_team_id !== 0 && $raw_team_id !== '0') {
            if (is_string($raw_team_id) && strpos($raw_team_id, 'p_') === 0) {
                $leader_id = (int) substr($raw_team_id, 2);
                $cond .= " AND s.source_id = 6";
                if (in_array($leader_id, [38, 49, 58])) {
                    $cond .= " AND (a.ec_leader_id = $leader_id OR ((a.ec_leader_id IS NULL OR a.ec_leader_id = 0) AND a.ec_id = $leader_id))";
                } elseif ($leader_id == -1) {
                    $cond .= " AND (a.ec_leader_id NOT IN (38,49,58) OR a.ec_leader_id IS NULL OR a.ec_leader_id = 0) AND (a.ec_id NOT IN (38,49,58) OR a.ec_id IS NULL OR a.ec_id = 0)";
                }
            } else {
                $leader_id = (int) $raw_team_id;
                $cond .= " AND (s.source_id IS NULL OR s.source_id != 6)";
                if ($leader_id > 0) {
                    $cond .= " AND (a.ec_leader_id = $leader_id OR ((a.ec_leader_id IS NULL OR a.ec_leader_id = 0) AND a.ec_id = $leader_id))";
                } elseif ($leader_id == -1) {
                    $cond .= " AND (a.ec_leader_id IS NULL OR a.ec_leader_id = 0) AND (a.ec_id IS NULL OR a.ec_id = 0)";
                }
            }
        }
        if ($ec_id > 0) {
            $cond .= " AND a.ec_id = $ec_id";
        }
        if ($keyword !== '') {
            $kw = addslashes($keyword);
            $cond .= " AND (s.lms_code LIKE '%$kw%' OR s.name LIKE '%$kw%' OR s.gud_mobile1 LIKE '%$kw%')";
        }
        if ($completion_status == 1) {
            $cond .= " AND a.debt_amount = 0";
        } elseif ($completion_status == 2) {
            $cond .= " AND a.debt_amount > 0 AND a.total_charged > 0";
        } elseif ($completion_status == 3) {
            $cond .= " AND a.debt_amount > 0 AND a.total_charged = 0";
        }
        if ($register_status == 1) {
            $cond .= " AND a.count_recharge = 0";
        } elseif ($register_status == 2) {
            $cond .= " AND a.count_recharge > 0";
        }
        if ($start_date) {
            $cond .= " AND a.created_at >= '$start_date 00:00:00'";
        }
        if ($end_date) {
            $cond .= " AND a.created_at <= '$end_date 23:59:59'";
        }
        if ($pay_start_date) {
            $cond .= " AND (SELECT MAX(charge_date) FROM payments p WHERE p.agreement_id = a.id) >= '$pay_start_date 00:00:00'";
        }
        if ($pay_end_date) {
            $cond .= " AND (SELECT MAX(charge_date) FROM payments p WHERE p.agreement_id = a.id) <= '$pay_end_date 23:59:59'";
        }
        $join_history = "";
        $select_must_charge = "a.must_charge";
        $select_discount = "a.discount_amount AS discount";
        $select_salary_month = "a.salary_month";
        $select_truy_thu = "COALESCE((SELECT SUM(arh_prev.revenue_amount) 
                 FROM agreements_revenue_histories arh_prev 
                 WHERE arh_prev.agreement_id = a.id 
                 AND arh_prev.salary_month < a.salary_month), 0) AS truy_thu_doanh_so";

        if ($salary_month === 'none') {
            $cond .= " AND (a.salary_month IS NULL OR a.salary_month = '') AND NOT EXISTS (SELECT 1 FROM agreements_revenue_histories arh WHERE arh.agreement_id = a.id)";
        } elseif ($salary_month !== '') {
            $sm = addslashes($salary_month);
            $today = Carbon::now();
            if ($today->day <= 5) {
                // Processing for the previous month
                $targetMonth = $today->copy()->subMonth()->format('Y-m');
            } else {
                // Processing for the current month
                $targetMonth = $today->format('Y-m');
            }
            if($salary_month == $targetMonth){
               $cond .= " AND (a.salary_month = '$sm')";
            } else {
                $cond .= " AND (a.salary_month = '$sm' OR EXISTS (SELECT 1 FROM agreements_revenue_histories arh WHERE arh.agreement_id = a.id AND arh.salary_month = '$sm'))";
            
                $join_history = "LEFT JOIN agreements_revenue_histories arh_current ON arh_current.agreement_id = a.id AND arh_current.salary_month = '$sm'";
                $select_must_charge = "COALESCE(arh_current.must_charge, a.must_charge) AS must_charge";
                $select_discount = "COALESCE(arh_current.discount_amount, a.discount_amount) AS discount";
                $select_salary_month = "IF(arh_current.id IS NOT NULL, arh_current.salary_month, a.salary_month) AS salary_month";
                $select_truy_thu = "COALESCE((SELECT SUM(arh_prev.revenue_amount) 
                    FROM agreements_revenue_histories arh_prev 
                    WHERE arh_prev.agreement_id = a.id 
                    AND arh_prev.salary_month < '$sm'), 0) AS truy_thu_doanh_so";
            }
        }

        $query = "
            SELECT
                DATE(a.created_at) AS date_0,
                IF(a.count_recharge = 0, 'Mới', 'Up level') AS status_register,
                tf.name AS course_name,
                s.name AS student_name,
                (SELECT p.link_facebook FROM crm_parents p WHERE p.student_id = s.id ORDER BY p.id DESC LIMIT 1) AS link_facebook,
                s.gud_mobile1 AS phone,
                CASE
                    WHEN s.source_id = 6 THEN
                        CASE
                            WHEN a.ec_leader_id IN (38, 49, 58) THEN CONCAT('PAGE - ', (SELECT u.name FROM users u WHERE u.id = a.ec_leader_id))
                            WHEN a.ec_id IN (38, 49, 58) THEN CONCAT('PAGE - ', (SELECT u.name FROM users u WHERE u.id = a.ec_id))
                            ELSE 'PAGE - Khác (Không có team KD)'
                        END
                    ELSE
                        CASE
                            WHEN a.ec_leader_id IS NOT NULL AND a.ec_leader_id > 0 THEN
                                (SELECT u.name FROM users u WHERE u.id = a.ec_leader_id)
                            WHEN a.ec_id IS NOT NULL AND a.ec_id > 0 THEN
                                (SELECT u.name FROM users u WHERE u.id = a.ec_id)
                            ELSE
                                'Khác (Không có team KD)'
                        END
                END AS team_name,
                CASE
                    WHEN s.source_id = 6 AND (a.ec_id IN (38, 49, 58) OR a.ec_leader_id IN (38, 49, 58)) THEN
                        CONCAT('PAGE - ', (SELECT u.name FROM users u WHERE u.id = a.ec_id))
                    ELSE
                        (SELECT u.name FROM users u WHERE u.id = a.ec_id)
                END AS ec_name,
                (SELECT CONCAT(cls.cls_name, IF(ct.enrolment_start_date IS NOT NULL AND ct.enrolment_start_date > '2000-01-01', CONCAT(' (', SUBSTRING(ct.enrolment_start_date, 1, 10), ')'), ''))
                 FROM contracts ct
                 LEFT JOIN classes cls ON cls.id = ct.class_id
                 WHERE ct.agreement_id = a.id AND ct.class_id > 0 AND ct.status > 0
                 ORDER BY ct.id ASC LIMIT 1) AS class_info,
                s.address,
                s.source_id,
                $select_must_charge,
                a.total_charged,
                IF(a.group_type > 0, CONCAT('Nhóm ', a.group_type), 'Không') AS dk_chung,
                (SELECT amount FROM payments p WHERE p.agreement_id = a.id AND p.type = 1 ORDER BY id ASC LIMIT 1) AS p1_amount,
                (SELECT charge_date FROM payments p WHERE p.agreement_id = a.id AND p.type = 1 ORDER BY id ASC LIMIT 1) AS p1_date,
                (SELECT SUM(amount) FROM payments p WHERE p.agreement_id = a.id AND p.type = 1) AS total_paid,
                (SELECT MAX(charge_date) FROM payments p WHERE p.agreement_id = a.id AND p.type = 1) AS last_pay_date,
                $select_discount,
                a.first_8th_session_date AS due_date,
                a.debt_amount,
                a.training_team_id,
                $select_salary_month,
                a.id AS agreement_id,
                $select_truy_thu
            FROM agreements AS a
            INNER JOIN students AS s ON s.id = a.student_id
            LEFT JOIN tuition_fee AS tf ON tf.id = a.tuition_fee_id
            $join_history
            WHERE $cond
            ORDER BY a.id DESC
        ";

        $list = u::query($query);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

        $title = 'BÁO CÁO DOANH SỐ CHI TIẾT THEO TEAM';
        $sheet->setCellValue('A1', $title);
        $sheet->mergeCells('A1:Z1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 13],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $headers = ['STT', 'Ngày tạo', 'Trạng thái đăng ký', 'Khoá học đăng kí', 'Họ và tên', 'Link Facebook', 'Sđt', 'Team kinh doanh', 'Nhân viên sale', 'Lớp học', 'ĐỊA CHỈ NHẬN SÁCH', 'Giá khoá học', 'Truy thu doanh số', 'DK chung', 'Học phí đợt 1', 'Ngày CK 1', 'Học phí đợt 2', 'Ngày CK 2', 'Giảm trừ', 'Hạn thanh toán', 'Công nợ', 'XN Kế toán', 'Tháng tính lương', 'Lương sale', 'Team đào tạo', 'Lương Team ĐT'];
        $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z'];

        $hStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F46E5']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'FFFFFF']]],
        ];

        foreach ($headers as $i => $h) {
            $sheet->setCellValue($cols[$i] . '3', $h);
        }
        $sheet->getStyle('A3:Z3')->applyFromArray($hStyle);
        $sheet->getRowDimension(3)->setRowHeight(24);

        $widths = [8, 14, 16, 22, 22, 30, 14, 16, 16, 22, 22, 16, 16, 12, 16, 14, 16, 14, 14, 14, 16, 14, 16, 16, 22, 16];
        foreach ($cols as $i => $c) {
            $sheet->getColumnDimension($c)->setWidth($widths[$i]);
        }

        $moneyFmt = '#,##0';
        $borderStyle = ['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'E0E0E0']]]];
        $centerAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]];
        $leftAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT]];
        $rightAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT]];

        $rowIdx = 4;
        foreach ($list as $idx => $item) {
            $p1_amount = (float) $item->p1_amount;
            $total_paid = (float) $item->total_paid;
            $p2_amount = $total_paid - $p1_amount;
            if ($p2_amount < 0)
                $p2_amount = 0;
            $p2_date = ($p2_amount > 0) ? $item->last_pay_date : '';

            $xn_ketoan = ((float) $item->debt_amount > 0) ? 'R thiếu' : 'R';
            $truy_thu_doanh_so = (float) $item->truy_thu_doanh_so;

            // Gói phí có giảm trừ >= 30% giá trị gói → không tính lương
            $is_no_salary = ((float) $item->must_charge > 0) && ((float) $item->discount >= 0.3 * (float) $item->must_charge);

            $luong_sale = 0;
            if ($is_no_salary) {
                $luong_sale = 0;
            } elseif ((float) $item->debt_amount == 0) {
                if ((int) $item->source_id == 6) {
                    $rate = ($item->status_register == 'Mới') ? 0.05 : 0.03;
                } else {
                    $rate = ($item->status_register == 'Mới') ? 0.10 : 0.06;
                }
                $doanh_so = ((float) $item->must_charge - (float) $item->discount) - $truy_thu_doanh_so;
                $luong_sale = $doanh_so * $rate;
            }

            // Có Team đào tạo → sale 50% hoa hồng, Team ĐT 50%
            list($luong_sale, $luong_team_dt) = TrainingTeam::splitCommission($luong_sale, $item->training_team_id);

            $sheet->setCellValue('A' . $rowIdx, $idx + 1);
            $sheet->setCellValue('B' . $rowIdx, $item->date_0);
            $sheet->setCellValue('C' . $rowIdx, $item->status_register);
            $sheet->setCellValue('D' . $rowIdx, $item->course_name ?? '—');
            $sheet->setCellValue('E' . $rowIdx, $item->student_name);
            $sheet->setCellValue('F' . $rowIdx, $item->link_facebook ?? '—');
            $sheet->setCellValue('G' . $rowIdx, $item->phone);
            $sheet->setCellValue('H' . $rowIdx, $item->team_name ?? '—');
            $sheet->setCellValue('I' . $rowIdx, $item->ec_name ?? '—');
            $sheet->setCellValue('J' . $rowIdx, $item->class_info ?? '—');
            $sheet->setCellValue('K' . $rowIdx, $item->address ?? '—');
            $sheet->setCellValue('L' . $rowIdx, (float) $item->must_charge);
            $sheet->setCellValue('M' . $rowIdx, $truy_thu_doanh_so);
            $sheet->setCellValue('N' . $rowIdx, $item->dk_chung);
            $sheet->setCellValue('O' . $rowIdx, $p1_amount);
            $sheet->setCellValue('P' . $rowIdx, $item->p1_date);
            $sheet->setCellValue('Q' . $rowIdx, $p2_amount);
            $sheet->setCellValue('R' . $rowIdx, $p2_date);
            $sheet->setCellValue('S' . $rowIdx, (float) $item->discount);
            $sheet->setCellValue('T' . $rowIdx, $item->due_date ?? '—');
            $sheet->setCellValue('U' . $rowIdx, (float) $item->debt_amount);
            $sheet->setCellValue('V' . $rowIdx, $xn_ketoan);
            $sheet->setCellValue('W' . $rowIdx, $is_no_salary ? 'Không tính lương' : ($item->salary_month ?? '—'));
            $sheet->setCellValue('X' . $rowIdx, (float) $luong_sale);
            $sheet->setCellValue('Y' . $rowIdx, TrainingTeam::name($item->training_team_id) ?: '—');
            $sheet->setCellValue('Z' . $rowIdx, (float) $luong_team_dt);

            $sheet->getStyle("A$rowIdx:Z$rowIdx")->applyFromArray($borderStyle);
            $sheet->getStyle("Z$rowIdx")->applyFromArray($rightAlign);
            $sheet->getStyle("Z$rowIdx")->getNumberFormat()->setFormatCode($moneyFmt);
            $sheet->getStyle("A$rowIdx:C$rowIdx")->applyFromArray($centerAlign);
            $sheet->getStyle("D$rowIdx:K$rowIdx")->applyFromArray($leftAlign);
            $sheet->getStyle("L$rowIdx:M$rowIdx")->applyFromArray($rightAlign);
            $sheet->getStyle("L$rowIdx:M$rowIdx")->getNumberFormat()->setFormatCode($moneyFmt);
            
            $sheet->getStyle("N$rowIdx")->applyFromArray($centerAlign);
            $sheet->getStyle("O$rowIdx")->applyFromArray($rightAlign);
            $sheet->getStyle("O$rowIdx")->getNumberFormat()->setFormatCode($moneyFmt);
            $sheet->getStyle("P$rowIdx")->applyFromArray($centerAlign);
            $sheet->getStyle("Q$rowIdx")->applyFromArray($rightAlign);
            $sheet->getStyle("Q$rowIdx")->getNumberFormat()->setFormatCode($moneyFmt);
            $sheet->getStyle("R$rowIdx")->applyFromArray($centerAlign);

            $sheet->getStyle("S$rowIdx")->applyFromArray($rightAlign);
            $sheet->getStyle("S$rowIdx")->getNumberFormat()->setFormatCode($moneyFmt);
            $sheet->getStyle("T$rowIdx")->applyFromArray($centerAlign);
            $sheet->getStyle("U$rowIdx")->applyFromArray($rightAlign);
            $sheet->getStyle("U$rowIdx")->getNumberFormat()->setFormatCode($moneyFmt);
            $sheet->getStyle("V$rowIdx")->applyFromArray($centerAlign);
            $sheet->getStyle("W$rowIdx")->applyFromArray($centerAlign);
            $sheet->getStyle("X$rowIdx")->applyFromArray($rightAlign);
            $sheet->getStyle("X$rowIdx")->getNumberFormat()->setFormatCode($moneyFmt);

            if ((float) $item->debt_amount > 0) {
                $sheet->getStyle("U$rowIdx")->getFont()->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFD72B28'));
            }

            $sheet->getStyle("V$rowIdx")->applyFromArray($centerAlign);
            if ($xn_ketoan === 'R') {
                $sheet->getStyle("V$rowIdx")->getFont()->getColor()->setARGB(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_DARKGREEN);
            } else {
                $sheet->getStyle("V$rowIdx")->getFont()->getColor()->setARGB(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_RED);
            }

            $sheet->getStyle("X$rowIdx")->applyFromArray($rightAlign);
            $sheet->getStyle("X$rowIdx")->getNumberFormat()->setFormatCode($moneyFmt);
            $sheet->getStyle("X$rowIdx")->getFont()->setBold(true);

            // Dòng không tính lương: tô nền xám
            if ($is_no_salary) {
                $grayBg = [
                    'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E0E0E0']],
                ];
                $sheet->getStyle("A$rowIdx:Z$rowIdx")->applyFromArray($grayBg);
                $sheet->getStyle("W$rowIdx")->getFont()->setItalic(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF999999'));
            }

            $rowIdx++;
        }

        $writer = new Xlsx($spreadsheet);
        try {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="Bao cao doanh so chi tiet theo team.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save("php://output");
        } catch (Exception $exception) {
            throw $exception;
        }
    }
    public function report30(Request $request, $key, $value)
    {
        set_time_limit(300);
        ini_set('memory_limit', '-1');

        $keys = explode(',', $key);
        $values = explode(',', $value);

        $branch_id = [];
        $raw_team_id = 0;
        $ec_id = 0;
        $keyword = '';
        $start_date = '';
        $end_date = '';
        $pay_start_date = '';
        $pay_end_date = '';
        $completion_status = -1;
        $register_status = -1;
        $salary_month = '';

        foreach ($keys as $k => $key_name) {
            $v = $values[$k] ?? '';
            if ($v === 'v')
                $v = '';
            switch ($key_name) {
                case 'branch_id':
                    $branch_id = $v ? explode('-', $v) : [];
                    break;
                case 'team_id':
                    $raw_team_id = $v;
                    break;
                case 'ec_id':
                    $ec_id = (int) $v;
                    break;
                case 'keyword':
                    $keyword = urldecode($v);
                    break;
                case 'start_date':
                    $start_date = $v;
                    break;
                case 'end_date':
                    $end_date = $v;
                    break;
                case 'pay_start_date':
                    $pay_start_date = $v;
                    break;
                case 'pay_end_date':
                    $pay_end_date = $v;
                    break;
                case 'completion_status':
                    $completion_status = (int) $v;
                    break;
                case 'register_status':
                    $register_status = (int) $v;
                    break;
                case 'salary_month':
                    $salary_month = $v;
                    break;
            }
        }

        $user = Auth::user();
        $userRoles = u::query("SELECT role_id FROM role_has_user WHERE user_id = {$user->id}");
        $roleIds = [];
        foreach ($userRoles as $ur) {
            $roleIds[] = $ur->role_id;
        }

        $is_sale_leader = in_array(69, $roleIds);
        if (in_array(68, $roleIds) && !$is_sale_leader) {
            $ec_id = $user->id;
        }

        $cond = " a.status > 0 AND a.branch_id IN (" . Auth::user()->getBranchesHasUser() . ")";
        if (!empty($branch_id)) {
            $cond .= " AND a.branch_id IN (" . implode(",", $branch_id) . ")";
        }

        if ($is_sale_leader && (empty($raw_team_id) || $raw_team_id === 0 || $raw_team_id === '0')) {
            $cond .= " AND (a.ec_leader_id = {$user->id} OR ((a.ec_leader_id IS NULL OR a.ec_leader_id = 0) AND a.ec_id = {$user->id}))";
        } elseif (!empty($raw_team_id) && $raw_team_id !== 0 && $raw_team_id !== '0') {
            if (is_string($raw_team_id) && strpos($raw_team_id, 'p_') === 0) {
                $leader_id = (int) substr($raw_team_id, 2);
                $cond .= " AND s.source_id = 6";
                if (in_array($leader_id, [38, 49, 58])) {
                    $cond .= " AND (a.ec_leader_id = $leader_id OR ((a.ec_leader_id IS NULL OR a.ec_leader_id = 0) AND a.ec_id = $leader_id))";
                } elseif ($leader_id == -1) {
                    $cond .= " AND (a.ec_leader_id NOT IN (38,49,58) OR a.ec_leader_id IS NULL OR a.ec_leader_id = 0) AND (a.ec_id NOT IN (38,49,58) OR a.ec_id IS NULL OR a.ec_id = 0)";
                }
            } else {
                $leader_id = (int) $raw_team_id;
                $cond .= " AND (s.source_id IS NULL OR s.source_id != 6)";
                if ($leader_id > 0) {
                    $cond .= " AND (a.ec_leader_id = $leader_id OR ((a.ec_leader_id IS NULL OR a.ec_leader_id = 0) AND a.ec_id = $leader_id))";
                } elseif ($leader_id == -1) {
                    $cond .= " AND (a.ec_leader_id IS NULL OR a.ec_leader_id = 0) AND (a.ec_id IS NULL OR a.ec_id = 0)";
                }
            }
        }
        if ($ec_id > 0) {
            $cond .= " AND a.ec_id = $ec_id";
        }
        if ($keyword !== '') {
            $kw = addslashes($keyword);
            $cond .= " AND (s.lms_code LIKE '%$kw%' OR s.name LIKE '%$kw%' OR s.gud_mobile1 LIKE '%$kw%')";
        }
        if ($completion_status == 1) {
            $cond .= " AND a.debt_amount = 0";
        } elseif ($completion_status == 2) {
            $cond .= " AND a.debt_amount > 0 AND a.total_charged > 0";
        } elseif ($completion_status == 3) {
            $cond .= " AND a.debt_amount > 0 AND a.total_charged = 0";
        }
        if ($register_status == 1) {
            $cond .= " AND a.count_recharge = 0";
        } elseif ($register_status == 2) {
            $cond .= " AND a.count_recharge > 0";
        }
        if ($start_date) {
            $cond .= " AND a.created_at >= '$start_date 00:00:00'";
        }
        if ($end_date) {
            $cond .= " AND a.created_at <= '$end_date 23:59:59'";
        }
        if ($pay_start_date) {
            $cond .= " AND (SELECT MAX(charge_date) FROM payments p WHERE p.agreement_id = a.id) >= '$pay_start_date 00:00:00'";
        }
        if ($pay_end_date) {
            $cond .= " AND (SELECT MAX(charge_date) FROM payments p WHERE p.agreement_id = a.id) <= '$pay_end_date 23:59:59'";
        }
        $join_history = "";
        $select_must_charge = "a.must_charge";
        $select_discount = "a.discount_amount AS discount";
        $select_truy_thu = "COALESCE((SELECT SUM(arh_prev.revenue_amount) 
                 FROM agreements_revenue_histories arh_prev 
                 WHERE arh_prev.agreement_id = a.id 
                 AND arh_prev.salary_month < a.salary_month), 0) AS truy_thu_doanh_so";
        $select_separated_sales = "tf.number_of_months AS separated_sales";
        $select_truy_thu_separated = "COALESCE((SELECT SUM(arh_prev.separated_sales) 
                 FROM agreements_revenue_histories arh_prev 
                 WHERE arh_prev.agreement_id = a.id 
                 AND arh_prev.salary_month < a.salary_month), 0) AS truy_thu_separated";

        if ($salary_month === 'none') {
            $cond .= " AND (a.salary_month IS NULL OR a.salary_month = '') AND NOT EXISTS (SELECT 1 FROM agreements_revenue_histories arh WHERE arh.agreement_id = a.id)";
        } elseif ($salary_month !== '') {
            $sm = addslashes($salary_month);
            $today = Carbon::now();
            if ($today->day <= 5) {
                // Processing for the previous month
                $targetMonth = $today->copy()->subMonth()->format('Y-m');
            } else {
                // Processing for the current month
                $targetMonth = $today->format('Y-m');
            }
            if($salary_month == $targetMonth){
               $cond .= " AND (a.salary_month = '$sm')";
            } else {
                $cond .= " AND (a.salary_month = '$sm' OR EXISTS (SELECT 1 FROM agreements_revenue_histories arh WHERE arh.agreement_id = a.id AND arh.salary_month = '$sm'))";
            
                $join_history = "LEFT JOIN agreements_revenue_histories arh_current ON arh_current.agreement_id = a.id AND arh_current.salary_month = '$sm'";
                $select_must_charge = "COALESCE(arh_current.must_charge, a.must_charge) AS must_charge";
                $select_discount = "COALESCE(arh_current.discount_amount, a.discount_amount) AS discount";
                $select_truy_thu = "COALESCE((SELECT SUM(arh_prev.revenue_amount) 
                    FROM agreements_revenue_histories arh_prev 
                    WHERE arh_prev.agreement_id = a.id 
                    AND arh_prev.salary_month < '$sm'), 0) AS truy_thu_doanh_so";
                $select_separated_sales = "COALESCE(arh_current.separated_sales, tf.number_of_months) AS separated_sales";
                $select_truy_thu_separated = "COALESCE((SELECT SUM(arh_prev.separated_sales) 
                    FROM agreements_revenue_histories arh_prev 
                    WHERE arh_prev.agreement_id = a.id 
                    AND arh_prev.salary_month < '$sm'), 0) AS truy_thu_separated";
            }
        }

        $query = "
            SELECT
                IF(a.count_recharge = 0, 'Mới', 'Up level') AS status_register,
                CASE
                    WHEN s.source_id = 6 AND (a.ec_id IN (38, 49, 58) OR a.ec_leader_id IN (38, 49, 58)) THEN
                        CONCAT('PAGE - ', (SELECT u.name FROM users u WHERE u.id = a.ec_id))
                    ELSE
                        (SELECT u.name FROM users u WHERE u.id = a.ec_id)
                END AS ec_name,
                $select_must_charge,
                $select_discount,
                $select_separated_sales,
                $select_truy_thu_separated,
                a.debt_amount,
                a.training_team_id,
                s.source_id,
                $select_truy_thu,
                a.id AS agreement_id
            FROM agreements AS a
            INNER JOIN students AS s ON s.id = a.student_id
            LEFT JOIN tuition_fee AS tf ON tf.id = a.tuition_fee_id
            $join_history
            WHERE $cond
        ";

        $list = u::query($query);
        $grouped = [];
        $training_rows = [];
        foreach (TrainingTeam::TEAMS as $tid => $team) {
            $training_rows[$tid] = ['ec_name' => $team['name'], 'so_don_chua_tach' => 0, 'so_don_da_tach' => 0, 'doanh_thu' => 0, 'luong_sale' => 0, 'luong_cung' => 0, 'thuong_lead' => 0, 'thuong_team' => 0, 'tong_luong' => 0];
        }

        foreach ($list as &$row) {
            // Gói phí có giảm trừ >= 30% giá trị gói → không tính lương
            if ((float) $row->must_charge > 0 && (float) $row->discount >= 0.3 * (float) $row->must_charge) {
                continue;
            }

            $ec_name = $row->ec_name ? $row->ec_name : 'Khác';
            $luong_sale = 0;
            $doanh_so = ((float) $row->must_charge - (float) $row->discount) - (float) $row->truy_thu_doanh_so;
            
            if ((float) $row->debt_amount == 0) {
                if ((int) $row->source_id == 6) {
                    $rate = ($row->status_register == 'Mới') ? 0.05 : 0.03;
                } else {
                    $rate = ($row->status_register == 'Mới') ? 0.10 : 0.06;
                }
                $luong_sale = $doanh_so * $rate;
            }

            // Có Team đào tạo → sale 50% hoa hồng, Team ĐT 50%
            list($luong_sale, $luong_team_dt) = TrainingTeam::splitCommission($luong_sale, $row->training_team_id);

            $chua_tach = 1;
            $da_tach = (float) $row->separated_sales - (float) $row->truy_thu_separated;
            $doanh_thu = $doanh_so;

            if (!isset($grouped[$ec_name])) {
                $grouped[$ec_name] = [
                    'ec_name' => $ec_name,
                    'so_don_chua_tach' => 0,
                    'so_don_da_tach' => 0,
                    'doanh_thu' => 0,
                    'luong_sale' => 0,
                    'luong_cung' => 0,
                    'thuong_lead' => 0,
                    'thuong_team' => 0,
                    'tong_luong' => 0,
                ];
            }

            $grouped[$ec_name]['so_don_chua_tach'] += $chua_tach;
            $grouped[$ec_name]['so_don_da_tach'] += $da_tach;
            $grouped[$ec_name]['doanh_thu'] += $doanh_thu;
            $grouped[$ec_name]['luong_sale'] += $luong_sale;

            if (TrainingTeam::isValid($row->training_team_id)) {
                $team_dt = &$training_rows[(int) $row->training_team_id];
                $team_dt['so_don_chua_tach'] += $chua_tach;
                $team_dt['so_don_da_tach'] += $da_tach;
                $team_dt['doanh_thu'] += $doanh_thu;
                $team_dt['luong_sale'] += $luong_team_dt;
                unset($team_dt);
            }
        }

        $final_list = [];
        $sumSale = 0; $sumCung = 0; $sumLead = 0; $sumTeam = 0; $sumTong = 0;
        $sumChuaTach = 0; $sumDaTach = 0; $sumDoanhThu = 0;
        foreach ($grouped as $g) {
            $g['tong_luong'] = $g['luong_sale'] + $g['luong_cung'] + $g['thuong_lead'] + $g['thuong_team'];
            $final_list[] = $g;
            $sumChuaTach += $g['so_don_chua_tach'];
            $sumDaTach += $g['so_don_da_tach'];
            $sumDoanhThu += $g['doanh_thu'];
            $sumSale += $g['luong_sale'];
            $sumCung += $g['luong_cung'];
            $sumLead += $g['thuong_lead'];
            $sumTeam += $g['thuong_team'];
            $sumTong += $g['tong_luong'];
        }

        usort($final_list, function($a, $b) {
            return $b['tong_luong'] <=> $a['tong_luong'];
        });

        // 3 Team đào tạo ở cuối bảng: chỉ cộng lương vào tổng (số đơn/doanh thu đã tính ở dòng sale)
        if ($ec_id == 0) {
            foreach ($training_rows as $t) {
                $t['tong_luong'] = $t['luong_sale'];
                $final_list[] = $t;
                $sumSale += $t['luong_sale'];
                $sumTong += $t['tong_luong'];
            }
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

        $title = 'BÁO CÁO TRẢ LƯƠNG SALE THEO TEAM';
        $sheet->setCellValue('A1', $title);
        $sheet->mergeCells('A1:J1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 13],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $headers = ['STT', 'TÊN THÀNH VIÊN', 'SỐ ĐƠN CHƯA TÁCH', 'SỐ ĐƠN ĐÃ TÁCH', 'DOANH THU', 'LƯƠNG SALE', 'LƯƠNG CỨNG', 'THƯỞNG LEAD', 'THƯỞNG TEAM', 'TỔNG LƯƠNG'];
        $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J'];

        $hStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F46E5']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'FFFFFF']]],
        ];

        foreach ($headers as $i => $h) {
            $sheet->setCellValue($cols[$i] . '3', $h);
        }
        $sheet->getStyle('A3:J3')->applyFromArray($hStyle);
        $sheet->getRowDimension(3)->setRowHeight(24);

        $widths = [8, 30, 20, 20, 25, 20, 20, 20, 20, 20];
        foreach ($cols as $i => $c) {
            $sheet->getColumnDimension($c)->setWidth($widths[$i]);
        }

        $moneyFmt = '#,##0';
        $borderStyle = ['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'E0E0E0']]]];
        $centerAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]];
        $leftAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT]];
        $rightAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT]];

        $rowIdx = 4;
        foreach ($final_list as $idx => $item) {
            $sheet->setCellValue('A' . $rowIdx, $idx + 1);
            $sheet->setCellValue('B' . $rowIdx, $item['ec_name']);
            $sheet->setCellValue('C' . $rowIdx, $item['so_don_chua_tach']);
            $sheet->setCellValue('D' . $rowIdx, $item['so_don_da_tach']);
            $sheet->setCellValue('E' . $rowIdx, $item['doanh_thu']);
            $sheet->setCellValue('F' . $rowIdx, $item['luong_sale']);
            $sheet->setCellValue('G' . $rowIdx, $item['luong_cung']);
            $sheet->setCellValue('H' . $rowIdx, $item['thuong_lead']);
            $sheet->setCellValue('I' . $rowIdx, $item['thuong_team']);
            $sheet->setCellValue('J' . $rowIdx, $item['tong_luong']);

            $sheet->getStyle("A$rowIdx:J$rowIdx")->applyFromArray($borderStyle);
            $sheet->getStyle("A$rowIdx")->applyFromArray($centerAlign);
            $sheet->getStyle("B$rowIdx")->applyFromArray($leftAlign);
            
            $sheet->getStyle("E$rowIdx:J$rowIdx")->applyFromArray($rightAlign);
            $sheet->getStyle("C$rowIdx:D$rowIdx")->applyFromArray($centerAlign);
            $sheet->getStyle("E$rowIdx:J$rowIdx")->getNumberFormat()->setFormatCode($moneyFmt);

            $rowIdx++;
        }

        // TONG row
        $sheet->mergeCells("A$rowIdx:B$rowIdx");
        $sheet->setCellValue('A' . $rowIdx, 'Tổng cộng');
        $sheet->setCellValue('C' . $rowIdx, $sumChuaTach);
        $sheet->setCellValue('D' . $rowIdx, $sumDaTach);
        $sheet->setCellValue('E' . $rowIdx, $sumDoanhThu);
        $sheet->setCellValue('F' . $rowIdx, $sumSale);
        $sheet->setCellValue('G' . $rowIdx, $sumCung);
        $sheet->setCellValue('H' . $rowIdx, $sumLead);
        $sheet->setCellValue('I' . $rowIdx, $sumTeam);
        $sheet->setCellValue('J' . $rowIdx, $sumTong);
        
        $totalStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F46E5']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT],
        ];
        $sheet->getStyle("A$rowIdx:J$rowIdx")->applyFromArray($totalStyle);
        $sheet->getStyle("A$rowIdx")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("C$rowIdx:D$rowIdx")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("E$rowIdx:J$rowIdx")->getNumberFormat()->setFormatCode($moneyFmt);
        $sheet->getRowDimension($rowIdx)->setRowHeight(22);

        $writer = new Xlsx($spreadsheet);
        try {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="Bao cao tra luong sale theo team.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save("php://output");
        } catch (Exception $exception) {
            throw $exception;
        }
    }

    public function report26(Request $request, $key, $value)
    {
        set_time_limit(300);
        ini_set('memory_limit', '-1');

        $keys = explode(',', $key);
        $values = explode(',', $value);

        $branch_id = [];
        $team_id = 0;
        $ec_id = 0;
        $product_id = 0;
        $class_status = -1;
        $keyword = '';
        $start_date = '';
        $end_date = '';
        $cls_start_date = '';
        $cls_end_date = '';
        $class_keyword = '';

        foreach ($keys as $k => $key_name) {
            $v = $values[$k] ?? '';
            if ($v === 'v')
                $v = '';
            switch ($key_name) {
                case 'branch_id':
                    $branch_id = $v ? explode('-', $v) : [];
                    break;
                case 'team_id':
                    $team_id = (int) $v;
                    break;
                case 'ec_id':
                    $ec_id = (int) $v;
                    break;
                case 'product_id':
                    $product_id = (int) $v;
                    break;
                case 'class_status':
                    $class_status = (int) $v;
                    break;
                case 'keyword':
                    $keyword = urldecode($v);
                    break;
                case 'class_keyword':
                    $class_keyword = urldecode($v);
                    break;
                case 'start_date':
                    $start_date = $v;
                    break;
                case 'end_date':
                    $end_date = $v;
                    break;
                case 'cls_start_date':
                    $cls_start_date = $v;
                    break;
                case 'cls_end_date':
                    $cls_end_date = $v;
                    break;
            }
        }

        $user = Auth::user();
        $cond = " c.status > 0 AND c.branch_id IN (" . Auth::user()->getBranchesHasUser() . ")";

        if (!empty($branch_id)) {
            $cond .= " AND c.branch_id IN (" . implode(",", $branch_id) . ")";
        }
        if ($team_id > 0) {
            $cond .= " AND (c.ec_leader_id = $team_id OR (c.ec_leader_id IS NULL AND c.ec_id = $team_id))";
        }
        if ($ec_id > 0) {
            $cond .= " AND c.ec_id = $ec_id";
        }
        if ($product_id > 0) {
            $cond .= " AND c.product_id = $product_id";
        }
        if ($keyword !== '') {
            $kw = addslashes($keyword);
            $cond .= " AND (s.lms_code LIKE '%$kw%' OR s.name LIKE '%$kw%' OR s.gud_mobile1 LIKE '%$kw%')";
        }
        if ($class_keyword !== '') {
            $kw_cls = addslashes($class_keyword);
            $cond .= " AND (cls.cls_name LIKE '%$kw_cls%' OR cls.id = '$kw_cls')";
        }
        $cond .= " AND c.class_id > 0";
        if ($start_date) {
            $cond .= " AND c.created_at >= '$start_date 00:00:00'";
        }
        if ($end_date) {
            $cond .= " AND c.created_at <= '$end_date 23:59:59'";
        }
        if ($cls_start_date) {
            $cond .= " AND cls.cls_startdate >= '$cls_start_date 00:00:00'";
        }
        if ($cls_end_date) {
            $cond .= " AND cls.cls_startdate <= '$cls_end_date 23:59:59'";
        }

        $query = "
            SELECT
                c.created_at,
                s.name AS student_name,
                s.lms_code,
                s.gud_mobile1 AS phone,
                s.gud_mobile2 AS parent_phone,
                tf.name AS course_name,
                p.name AS product_name,
                cls.cls_name AS class_name,
                cls.cls_startdate AS start_date,
                u_team.name AS team_name,
                u_ec.name AS ec_name
            FROM contracts AS c
            INNER JOIN students AS s ON s.id = c.student_id
            LEFT JOIN agreements AS a ON a.id = c.agreement_id
            LEFT JOIN tuition_fee AS tf ON tf.id = a.tuition_fee_id
            LEFT JOIN products AS p ON p.id = c.product_id
            LEFT JOIN classes AS cls ON cls.id = c.class_id
            LEFT JOIN users AS u_team ON u_team.id = c.ec_leader_id
            LEFT JOIN users AS u_ec ON u_ec.id = c.ec_id
            WHERE $cond
            ORDER BY c.id DESC
        ";

        $list = u::query($query);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

        $title = 'BÁO CÁO CHI TIẾT XẾP LỚP';
        $sheet->setCellValue('A1', $title);
        $sheet->mergeCells('A1:L1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 13],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $headers = ['STT', 'Ngày tạo', 'Họ và tên HS', 'Mã HS', 'SĐT', 'SĐT phụ huynh', 'Khoá học đăng kí', 'Khóa lẻ', 'Lớp đăng ký', 'Ngày khai giảng', 'Team kinh doanh', 'Thành viên sale'];
        $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L'];

        $hStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F46E5']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'FFFFFF']]],
        ];

        foreach ($headers as $i => $h) {
            $sheet->setCellValue($cols[$i] . '3', $h);
        }
        $sheet->getStyle('A3:L3')->applyFromArray($hStyle);
        $sheet->getRowDimension(3)->setRowHeight(24);

        $widths = [8, 14, 22, 14, 14, 14, 22, 22, 22, 14, 16, 16];
        foreach ($cols as $i => $c) {
            $sheet->getColumnDimension($c)->setWidth($widths[$i]);
        }

        $borderStyle = ['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'E0E0E0']]]];
        $centerAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]];
        $leftAlign = ['alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT]];

        $rowIdx = 4;
        foreach ($list as $idx => $item) {
            $sheet->setCellValue('A' . $rowIdx, $idx + 1);
            $sheet->setCellValue('B' . $rowIdx, $item->created_at);
            $sheet->setCellValue('C' . $rowIdx, $item->student_name);
            $sheet->setCellValue('D' . $rowIdx, $item->lms_code);
            $sheet->setCellValue('E' . $rowIdx, $item->phone);
            $sheet->setCellValue('F' . $rowIdx, $item->parent_phone);
            $sheet->setCellValue('G' . $rowIdx, $item->course_name ?? '—');
            $sheet->setCellValue('H' . $rowIdx, $item->product_name ?? '—');
            $sheet->setCellValue('I' . $rowIdx, $item->class_name ?? '—');
            $sheet->setCellValue('J' . $rowIdx, $item->start_date ?? '—');
            $sheet->setCellValue('K' . $rowIdx, $item->team_name ?? '—');
            $sheet->setCellValue('L' . $rowIdx, $item->ec_name ?? '—');

            $sheet->getStyle("A$rowIdx:L$rowIdx")->applyFromArray($borderStyle);
            $sheet->getStyle("A$rowIdx")->applyFromArray($centerAlign);
            $sheet->getStyle("B$rowIdx")->applyFromArray($centerAlign);
            $sheet->getStyle("C$rowIdx")->applyFromArray($leftAlign);
            $sheet->getStyle("D$rowIdx")->applyFromArray($centerAlign);
            $sheet->getStyle("E$rowIdx")->applyFromArray($centerAlign);
            $sheet->getStyle("F$rowIdx")->applyFromArray($centerAlign);
            $sheet->getStyle("G$rowIdx:L$rowIdx")->applyFromArray($leftAlign);
            $sheet->getStyle("J$rowIdx")->applyFromArray($centerAlign);

            // In SĐT bold as requested? Wait, the request said "báo cáo chi tiết xếp lớp (report-26) thêm cột SDT phụ huynh cạnh cột SDT và cột SDT cho màu đậm".
            $sheet->getStyle("E$rowIdx")->getFont()->setBold(true);

            $rowIdx++;
        }

        $writer = new Xlsx($spreadsheet);
        try {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="Bao cao chi tiet xep lop.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save("php://output");
        } catch (Exception $exception) {
            throw $exception;
        }
    }

    public function report29(Request $request, $key, $value)
    {
        set_time_limit(300);
        ini_set('memory_limit', '-1');

        $keys = explode(',', $key);
        $values = explode(',', $value);

        $branch_id = [];
        $team_id = 0;
        $ec_id = 0;
        $product_id = 0;
        $keyword = '';
        $start_date = '';
        $end_date = '';

        foreach ($keys as $k => $key_name) {
            $v = $values[$k] ?? '';
            if ($v === 'v')
                $v = '';
            switch ($key_name) {
                case 'branch_id':
                    $branch_id = $v ? explode('-', $v) : [];
                    break;
                case 'team_id':
                    $team_id = (int) $v;
                    break;
                case 'ec_id':
                    $ec_id = (int) $v;
                    break;
                case 'product_id':
                    $product_id = (int) $v;
                    break;
                case 'keyword':
                    $keyword = urldecode($v);
                    break;
                case 'start_date':
                    $start_date = $v;
                    break;
                case 'end_date':
                    $end_date = $v;
                    break;
            }
        }

        $user = Auth::user();
        $userRoles = u::query("SELECT role_id FROM role_has_user WHERE user_id = {$user->id}");
        $roleIds = [];
        foreach ($userRoles as $ur) {
            $roleIds[] = $ur->role_id;
        }

        if (in_array(69, $roleIds)) {
            $team_id = $user->id;
        } elseif (in_array(68, $roleIds)) {
            $ec_id = $user->id;
        }

        $cond = " c.status > 0 AND c.branch_id IN (" . Auth::user()->getBranchesHasUser() . ")";

        if (!empty($branch_id)) {
            $cond .= " AND c.branch_id IN (" . implode(",", $branch_id) . ")";
        }
        if ($team_id > 0) {
            $cond .= " AND (c.ec_leader_id = $team_id OR (c.ec_leader_id IS NULL AND c.ec_id = $team_id))";
        }
        if ($ec_id > 0) {
            $cond .= " AND c.ec_id = $ec_id";
        }
        if ($product_id > 0) {
            $cond .= " AND c.product_id = $product_id";
        }
        if ($keyword !== '') {
            $kw = addslashes($keyword);
            $cond .= " AND (s.lms_code LIKE '%$kw%' OR s.name LIKE '%$kw%' OR s.gud_mobile1 LIKE '%$kw%')";
        }

        $cond .= " AND (c.class_id = 0 OR c.class_id IS NULL)";

        if ($start_date) {
            $cond .= " AND c.created_at >= '$start_date 00:00:00'";
        }
        if ($end_date) {
            $cond .= " AND c.created_at <= '$end_date 23:59:59'";
        }

        $query = "
            SELECT
                c.created_at,
                s.name AS student_name,
                s.lms_code,
                s.gud_mobile1 AS phone,
                tf.name AS course_name,
                p.name AS product_name,
                u_team.name AS team_name,
                u_ec.name AS ec_name
            FROM contracts AS c
            INNER JOIN students AS s ON s.id = c.student_id
            LEFT JOIN agreements AS a ON a.id = c.agreement_id
            LEFT JOIN tuition_fee AS tf ON tf.id = a.tuition_fee_id
            LEFT JOIN products AS p ON p.id = c.product_id
            LEFT JOIN users AS u_team ON u_team.id = c.ec_leader_id
            LEFT JOIN users AS u_ec ON u_ec.id = c.ec_id
            WHERE $cond
            ORDER BY c.id DESC
        ";

        $list = u::query($query);

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'STT');
        $sheet->setCellValue('B1', 'Ngày tạo');
        $sheet->setCellValue('C1', 'Họ tên HS');
        $sheet->setCellValue('D1', 'Mã HS');
        $sheet->setCellValue('E1', 'SĐT');
        $sheet->setCellValue('F1', 'Khóa học đăng ký');
        $sheet->setCellValue('G1', 'Khóa lẻ');
        $sheet->setCellValue('H1', 'Team KD');
        $sheet->setCellValue('I1', 'Sale');

        foreach (range('A', 'I') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }

        $rowIdx = 2;
        foreach ($list as $idx => $row) {
            $sheet->setCellValue('A' . $rowIdx, $idx + 1);
            $sheet->setCellValue('B' . $rowIdx, $row->created_at);
            $sheet->setCellValue('C' . $rowIdx, $row->student_name);
            $sheet->setCellValue('D' . $rowIdx, $row->lms_code);
            $sheet->setCellValueExplicit('E' . $rowIdx, $row->phone, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('F' . $rowIdx, $row->course_name);
            $sheet->setCellValue('G' . $rowIdx, $row->product_name);
            $sheet->setCellValue('H' . $rowIdx, $row->team_name);
            $sheet->setCellValue('I' . $rowIdx, $row->ec_name);
            $rowIdx++;
        }

        try {
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="Bao_cao_chua_xep_lop.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save("php://output");
        } catch (Exception $exception) {
            throw $exception;
        }
    }

    public function reportBookDelivered($keys, $values)
    {
        $arr_key = explode(',', $keys);
        $arr_value = explode(',', $values);
        $req = new \stdClass();
        foreach ($arr_key as $k => $v) {
            $req->$v = $arr_value[$k];
        }

        $cond = " ((c.class_id IS NOT NULL AND c.class_id > 0) OR c.book_delivered_date IS NOT NULL) 
            AND ((SELECT SUM(charge_amount) FROM tmp_payments WHERE agreement_id = c.agreement_id AND status IN (0, 1)) >= 2000000 OR a.debt_amount=0 OR a.received_amount > 2000000 OR (SELECT SUM(amount) FROM payments WHERE agreement_id = c.agreement_id) >= 2000000) 
            AND s.status > 0 AND s.branch_id IN (" . Auth::user()->getBranchesHasUser() . ")";
        if (isset($req->team_id) && $req->team_id > 0) {
            $team_id = (int) $req->team_id;
            $cond .= " AND (c.ec_leader_id = $team_id OR (c.ec_leader_id IS NULL AND c.ec_id = $team_id)) ";
        }
        if (isset($req->keyword) && $req->keyword) {
            $cond .= " AND (s.lms_code LIKE '%" . $req->keyword . "%' OR s.name LIKE '%" . $req->keyword . "%' OR s.gud_mobile1 LIKE '%" . $req->keyword . "%' OR cls.cls_name LIKE '%" . $req->keyword . "%') ";
        }
        if (isset($req->product_id) && $req->product_id) {
            $cond .= " AND c.product_id = '" . $req->product_id . "' ";
        }
        if (isset($req->status) && $req->status !== '') {
            if ($req->status == '1') {
                $cond .= " AND c.book_delivered_date IS NOT NULL ";
            } elseif ($req->status == '0') {
                $cond .= " AND c.book_delivered_date IS NULL ";
            }
        }
        if (isset($req->start_date) && $req->start_date) {
            $cond .= " AND c.book_delivered_date >= '" . $req->start_date . "' ";
        }
        if (isset($req->end_date) && $req->end_date) {
            $cond .= " AND c.book_delivered_date <= '" . $req->end_date . "' ";
        }
        if (isset($req->cls_start_start) && $req->cls_start_start) {
            $cond .= " AND cls.cls_startdate >= '" . $req->cls_start_start . "' ";
        }
        if (isset($req->cls_start_end) && $req->cls_start_end) {
            $cond .= " AND cls.cls_startdate <= '" . $req->cls_start_end . "' ";
        }
        if (isset($req->is_online) && $req->is_online !== '') {
            $cond .= " AND cls.is_online = " . (int) $req->is_online . " ";
        }
        if (isset($req->book_receive) && $req->book_receive !== '') {
            $cond .= " AND a.book_receive = " . (int) $req->book_receive . " ";
        }

        $order_by = " ORDER BY c.id DESC ";

        $query = "SELECT c.id AS contract_id, c.book_delivered_date, c.book_note,
                    s.lms_code, s.name AS student_name, s.address, s.gud_mobile1 AS phone,
                    cls.cls_name, cls.cls_startdate,
                    b_cls.cls_name AS book_class_name,
                    p.name AS product_name,
                    cp.link_facebook,
                    a.book_receive,
                    CASE
                        WHEN c.ec_leader_id IS NOT NULL THEN (SELECT u.name FROM users u WHERE u.id = c.ec_leader_id)
                        ELSE (SELECT u.name FROM users u WHERE u.id = c.ec_id)
                    END AS team_name
                FROM contracts AS c
                    LEFT JOIN agreements AS a ON a.id = c.agreement_id
                    LEFT JOIN students AS s ON c.student_id = s.id
                    LEFT JOIN classes AS cls ON c.class_id = cls.id
                    LEFT JOIN classes AS b_cls ON c.book_class_id = b_cls.id
                    LEFT JOIN products AS p ON c.product_id = p.id
                    LEFT JOIN crm_parents AS cp ON cp.student_id = s.id
                WHERE $cond 
                $order_by";

        $list = u::query($query);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'BÁO CÁO PHÁT SÁCH');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->mergeCells('A1:H1');

        $headers = ['STT', 'Team kinh doanh', 'Mã HV', 'Họ tên', 'Số điện thoại', 'Lớp học hiện tại', 'Lớp phát sách', 'Ngày khai giảng', 'Sản phẩm', 'Địa chỉ nhận sách', 'Link Facebook', 'Đăng ký nhận sách', 'Ngày phát sách', 'Ghi chú'];
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '3', $header);
            $sheet->getStyle($col . '3')->getFont()->setBold(true);
            $col++;
        }

        $book_options = [1 => 'Có nhận', 2 => 'Không nhận', 3 => 'Đã nhận', 0 => ''];
        $rowIdx = 4;
        foreach ($list as $index => $item) {
            $sheet->setCellValue('A' . $rowIdx, $index + 1);
            $sheet->setCellValue('B' . $rowIdx, $item->team_name);
            $sheet->setCellValue('C' . $rowIdx, $item->lms_code);
            $sheet->setCellValue('D' . $rowIdx, $item->student_name);
            $sheet->setCellValueExplicit('E' . $rowIdx, $item->phone, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('F' . $rowIdx, $item->cls_name);
            $sheet->setCellValue('G' . $rowIdx, $item->book_class_name);
            $sheet->setCellValue('H' . $rowIdx, $item->cls_startdate);
            $sheet->setCellValue('I' . $rowIdx, $item->product_name);
            $sheet->setCellValue('J' . $rowIdx, $item->address);
            $sheet->setCellValue('K' . $rowIdx, $item->link_facebook);
            $sheet->setCellValue('L' . $rowIdx, $book_options[(int) $item->book_receive] ?? '');
            $sheet->setCellValue('M' . $rowIdx, $item->book_delivered_date);
            $sheet->setCellValue('N' . $rowIdx, $item->book_note);
            
            if (empty($item->cls_name) && !empty($item->book_delivered_date)) {
                $sheet->getStyle('A' . $rowIdx . ':N' . $rowIdx)->getFill()
                      ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                      ->getStartColor()->setARGB('FFFFFFE0'); // Light yellow
            }

            $rowIdx++;
        }

        foreach (range('A', 'N') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        try {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="Bao_cao_phat_sach.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save("php://output");
        } catch (Exception $exception) {
            throw $exception;
        }
    }

    public function report28(Request $request, $key, $value)
    {
        $arr_key = explode(",", $key);
        $arr_value = explode(",", $value);
        $params = array_combine($arr_key, $arr_value);

        $branch_id = (isset($params["branch_id"]) && $params["branch_id"] != "") ? explode("-", $params["branch_id"]) : [];
        $team_id = isset($params["team_id"]) ? (int) $params["team_id"] : 0;
        $ec_id = isset($params["ec_id"]) ? (int) $params["ec_id"] : 0;
        $keyword = isset($params["keyword"]) ? urldecode($params["keyword"]) : "";
        $start_date = isset($params["start_date"]) ? $params["start_date"] : "";
        $end_date = isset($params["end_date"]) ? $params["end_date"] : "";
        $completion_status = isset($params["completion_status"]) ? (int) $params["completion_status"] : -1;

        $user = Auth::user();
        $userRoles = u::query("SELECT role_id FROM role_has_user WHERE user_id = {$user->id}");
        $roleIds = [];
        foreach ($userRoles as $ur) {
            $roleIds[] = $ur->role_id;
        }

        if (in_array(69, $roleIds)) {
            $team_id = $user->id;
        } elseif (in_array(68, $roleIds)) {
            $ec_id = $user->id;
        }

        $cond = " a.status > 0 AND a.branch_id IN (" . Auth::user()->getBranchesHasUser() . ")";

        if (!empty($branch_id)) {
            $cond .= " AND a.branch_id IN (" . implode(",", $branch_id) . ")";
        }
        if ($team_id > 0) {
            $cond .= " AND (a.ec_leader_id = $team_id OR ((a.ec_leader_id IS NULL OR a.ec_leader_id = 0) AND a.ec_id = $team_id))";
        } elseif ($team_id == -1) {
            $cond .= " AND (a.ec_leader_id IS NULL OR a.ec_leader_id = 0) AND (a.ec_id IS NULL OR a.ec_id = 0)";
        }
        if ($ec_id > 0) {
            $cond .= " AND a.ec_id = $ec_id";
        }
        if ($keyword !== "") {
            $kw = addslashes($keyword);
            $cond .= " AND (s.lms_code LIKE '%$kw%' OR s.name LIKE '%$kw%' OR s.gud_mobile1 LIKE '%$kw%')";
        }

        if ($completion_status == 1) {
            $cond .= " AND a.debt_amount = 0";
        } elseif ($completion_status == 0) {
            $cond .= " AND a.debt_amount > 0";
        }

        if ($start_date || $end_date) {
            if ($start_date) {
                $cond .= " AND tp.created_at >= '$start_date 00:00:00'";
            }
            if ($end_date) {
                $cond .= " AND tp.created_at <= '$end_date 23:59:59'";
            }
        }

        $query = "
            SELECT
                DATE(tp.created_at) AS date_0,
                IF(a.count_recharge = 0, 'Mới', 'Up level') AS status_register,
                tf.name AS course_name,
                s.name AS student_name,
                s.gud_mobile1 AS phone,
                CASE
                    WHEN a.ec_leader_id IS NOT NULL THEN (SELECT u.name FROM users u WHERE u.id = a.ec_leader_id)
                    ELSE (SELECT u.name FROM users u WHERE u.id = a.ec_id)
                END AS team_name,
                s.address,
                a.must_charge,
                tp.charge_amount,
                tp.charge_date,
                tp.status,
                tp.attachments,
                a.note AS agreement_note,
                a.group_type,
                a.discount_note,
                tp.note AS payment_note,
                (
                    SELECT COUNT(tp2.id)
                    FROM tmp_payments tp2
                    INNER JOIN agreements a2 ON a2.id = tp2.agreement_id
                    WHERE a2.student_id = a.student_id 
                      AND (tp2.charge_date < tp.charge_date 
                           OR (tp2.charge_date = tp.charge_date AND tp2.id <= tp.id))
                ) AS transfer_count
            FROM tmp_payments AS tp
            INNER JOIN agreements AS a ON a.id = tp.agreement_id
            INNER JOIN students AS s ON s.id = a.student_id
            LEFT JOIN tuition_fee AS tf ON tf.id = a.tuition_fee_id
            WHERE $cond
            ORDER BY tp.id DESC
        ";

        $list = u::query($query);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $lastColStr = self::applyStandardTemplate($sheet, 'BÁO CÁO CHI TIẾT PHỤC VỤ XUẤT HÓA ĐƠN', [
            'STT', 'Ngày tạo phiếu', 'Trạng thái đăng ký', 'Khoá học đăng kí', 'Họ và tên', 'Sđt',
            'Team kinh doanh', 'Địa chỉ nhận sách', 'Giá khoá học', 'Học phí', 'Ngày chuyển khoản',
            'Lần chuyển khoản', 'Ảnh Bill', 'Trạng thái duyệt', 'Ghi chú',
        ]);

        for ($i = 0; $i < count($list); $i++) {
            $x = $i + 3;
            $item = $list[$i];

            $status_str = "";
            if ($item->status == 1)
                $status_str = "Đã duyệt";
            elseif ($item->status == 2)
                $status_str = "Từ chối";
            else
                $status_str = "Chờ duyệt";

            $bills_links = [];
            if (!empty($item->attachments)) {
                $arr = json_decode($item->attachments, true);
                if (is_array($arr)) {
                    foreach ($arr as $path) {
                        $fullUrl = rtrim(env('APP_URL'), '/') . '/' . ltrim($path, '/');
                        $bills_links[] = $fullUrl;
                    }
                }
            }

            $sheet->setCellValue("A" . $x, $i + 1);
            $sheet->setCellValue("B" . $x, $item->date_0);
            $sheet->setCellValue("C" . $x, $item->status_register);
            $sheet->setCellValue("D" . $x, $item->course_name);
            $sheet->setCellValue("E" . $x, $item->student_name);
            $sheet->setCellValueExplicit("F" . $x, $item->phone, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue("G" . $x, $item->team_name);
            $sheet->setCellValue("H" . $x, $item->address);
            $sheet->setCellValue("I" . $x, $item->must_charge);
            $sheet->setCellValue("J" . $x, $item->charge_amount);
            $sheet->setCellValue("K" . $x, $item->charge_date);
            $sheet->setCellValue("L" . $x, $item->transfer_count);
            $sheet->setCellValue("M" . $x, implode("\n", $bills_links));
            $sheet->setCellValue("N" . $x, $status_str);
            $sheet->setCellValue("O" . $x, ReportsController::buildInvoiceNote($item));
            $sheet->getStyle("O" . $x)->getAlignment()->setWrapText(true);

        $sheet->getStyle('A' . $x . ':' . $lastColStr . $x)->applyFromArray(['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]]]);
            $sheet->getRowDimension($x)->setRowHeight(23);
            }

        foreach (range("A", "N") as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }
        $sheet->getColumnDimension("O")->setWidth(50);

        $writer = new Xlsx($spreadsheet);
        try {
            header("Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet");
            header("Content-Disposition: attachment;filename=\"Bao_cao_chi_tiet_phuc_vu_xuat_hoa_don.xlsx\"");
            header("Cache-Control: max-age=0");
            $writer->save("php://output");
        } catch (Exception $exception) {
            throw $exception;
        }
    }

    public function exportClassStudents($class_id)
    {
        $class_id = (int) $class_id;
        $class_info = u::first("SELECT cls_name FROM classes WHERE id = $class_id");
        $cls_name = $class_info ? $class_info->cls_name : 'Class';

        $query = "SELECT c.code AS contract_code, c.id AS contract_id, s.name, s.lms_code, s.gud_mobile1,
                c.enrolment_start_date, c.enrolment_last_date, c.summary_sessions, c.real_sessions, c.bonus_sessions,
                c.must_charge, c.total_charged, c.done_sessions, c.add_class_status, c.ec_id, c.ec_leader_id,
                (SELECT name FROM tuition_fee WHERE id= c.tuition_fee_id) AS tuition_fee_name,
                (SELECT name FROM users WHERE id= c.ec_id) AS ec_name,
                (SELECT name FROM users WHERE id= c.ec_leader_id) AS team_name,
                (SELECT created_at FROM log_contracts WHERE contract_id = c.id AND class_id = $class_id ORDER BY id DESC LIMIT 1) AS added_at,
                (SELECT link_facebook FROM crm_parents WHERE student_id = s.id LIMIT 1) as link_facebook
            FROM contracts AS c
            LEFT JOIN students AS s ON s.id=c.student_id
            WHERE c.class_id=$class_id AND c.status!=7";

        $list = u::query($query);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);

        $title = 'DANH SÁCH HỌC SINH LỚP: ' . $cls_name;
        $sheet->setCellValue('A1', $title);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->mergeCells('A1:M1');

        $headers = [
            'STT',
            'Họ tên',
            'Mã HV',
            'SĐT',
            'Link Facebook',
            'Mã hợp đồng',
            'Gói học phí',
            'Phải đóng',
            'Đã đóng',
            'Ngày bắt đầu',
            'Ngày kết thúc',
            'Số buổi đã học',
            'Tổng số buổi'
        ];

        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '3', $header);
            $sheet->getStyle($col . '3')->getFont()->setBold(true);
            $col++;
        }

        $rowIdx = 4;
        foreach ($list as $index => $item) {
            $sheet->setCellValue('A' . $rowIdx, $index + 1);
            $sheet->setCellValue('B' . $rowIdx, $item->name);
            $sheet->setCellValue('C' . $rowIdx, $item->lms_code);
            $sheet->setCellValueExplicit('D' . $rowIdx, $item->gud_mobile1, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('E' . $rowIdx, $item->link_facebook);
            $sheet->setCellValue('F' . $rowIdx, $item->contract_code);
            $sheet->setCellValue('G' . $rowIdx, $item->tuition_fee_name);
            $sheet->setCellValue('H' . $rowIdx, (float) $item->must_charge);
            $sheet->setCellValue('I' . $rowIdx, (float) $item->total_charged);
            $sheet->setCellValue('J' . $rowIdx, $item->enrolment_start_date);
            $sheet->setCellValue('K' . $rowIdx, $item->enrolment_last_date);
            $sheet->setCellValue('L' . $rowIdx, $item->done_sessions);
            $sheet->setCellValue('M' . $rowIdx, $item->summary_sessions);

            $sheet->getStyle("H$rowIdx:I$rowIdx")->getNumberFormat()->setFormatCode('#,##0');
            $rowIdx++;
        }

        foreach (range('A', 'M') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        try {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="Danh_sach_lop_' . $cls_name . '.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save("php://output");
        } catch (Exception $exception) {
            throw $exception;
        }
    }

    public function refundDepositReport(Request $request)
    {
        set_time_limit(300);
        ini_set('memory_limit', '-1');
        
        $keyword = isset($request->keyword) ? trim($request->keyword) : '';
        $month = isset($request->month) ? $request->month : ''; // Format 'YYYY-MM'

        // Base condition
        $cond = "p.type = 3";

        if ($month) {
            $cond .= " AND DATE_FORMAT(p.charge_date, '%Y-%m') = '$month'";
        }

        if ($keyword !== '') {
            $cleanKeyword = ltrim($keyword, '0');
            $cond .= " AND (s.lms_code LIKE '%$keyword%' OR s.name LIKE '%$keyword%' OR s.gud_mobile1 LIKE '%$keyword%' OR s.gud_mobile1 LIKE '%$cleanKeyword%' OR s.gud_mobile2 LIKE '%$keyword%' OR s.c2c_mobile LIKE '%$keyword%')";
        }

        // Leader Sale / Sales filter logic (Role 68, 69)
        $role_ids = u::query("SELECT role_id FROM role_has_user WHERE user_id = " . Auth::user()->id);
        $roles = array_map(function ($r) {
            return $r->role_id;
        }, $role_ids);
        
        if (in_array(68, $roles) || in_array(69, $roles)) {
            $staff_ids = Auth::user()->getStaffHasUser();
            if ($staff_ids) {
                $cond .= " AND (c.ec_id IN ($staff_ids) OR c.ec_leader_id = " . Auth::user()->id . ")";
            } else {
                $cond .= " AND (c.ec_id = " . Auth::user()->id . " OR c.ec_leader_id = " . Auth::user()->id . ")";
            }
        }

        $sql_select = "SELECT p.id, s.lms_code, s.name as student_name, s.gud_mobile1 as student_phone, 
                    (SELECT CONCAT(name,'-',hrm_id) FROM users WHERE id= c.ec_id) AS ec_name,
                    (SELECT CONCAT(name,'-',hrm_id) FROM users WHERE id= c.ec_leader_id) AS ec_leader_name,
                    p.amount, p.charge_date as refund_date, p.note";
                    
        $sql_from = "FROM payments p
                    LEFT JOIN agreements c ON p.agreement_id = c.id
                    LEFT JOIN students s ON p.student_id = s.id
                    WHERE $cond";

        $list = u::query("$sql_select $sql_from ORDER BY p.id DESC");

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'Mã học sinh');
        $sheet->setCellValue('B1', 'Tên học sinh');
        $sheet->setCellValue('C1', 'SĐT');
        $sheet->setCellValue('D1', 'Leader Sale');
        $sheet->setCellValue('E1', 'Thành viên Sale');
        $sheet->setCellValue('F1', 'Số tiền hoàn');
        $sheet->setCellValue('G1', 'Ngày hoàn');
        $sheet->setCellValue('H1', 'Ghi chú');

        if (count($list) > 0) {
            $row_id = 2;
            foreach ($list as $item) {
                $sheet->setCellValue('A' . $row_id, $item->lms_code);
                $sheet->setCellValue('B' . $row_id, $item->student_name);
                $sheet->setCellValue('C' . $row_id, $item->student_phone);
                $sheet->setCellValue('D' . $row_id, $item->ec_leader_name);
                $sheet->setCellValue('E' . $row_id, $item->ec_name);
                $sheet->setCellValue('F' . $row_id, $item->amount);
                $sheet->getStyle('F' . $row_id)->getNumberFormat()->setFormatCode('#,##0');
                $sheet->setCellValue('G' . $row_id, $item->refund_date);
                $sheet->setCellValue('H' . $row_id, $item->note);
                $row_id++;
            }
        }

        foreach (range('A', 'H') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        try {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="Báo_cáo_hoàn_tiền_cọc.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save("php://output");
        } catch (Exception $exception) {
            throw $exception;
        }
    }

    public function teacherPayroll(Request $request)
    {
        set_time_limit(300);
        ini_set('memory_limit', '-1');
        
        $manager_id = isset($request->manager_id) ? (int)$request->manager_id : 0;
        $keyword = isset($request->keyword) ? $request->keyword : '';
        $end_date = isset($request->end_date) ? $request->end_date : '';
        $start_date = isset($request->start_date) ? $request->start_date : '';

        $cond = " s.status = 1 ";
        
        $user_id = \Illuminate\Support\Facades\Auth::user()->id;
        $is_teacher_leader = u::first("SELECT 1 FROM role_has_user WHERE user_id = $user_id AND role_id = 37") || \Illuminate\Support\Facades\Auth::user()->role_id == 37;
        $is_teacher = u::first("SELECT 1 FROM role_has_user WHERE user_id = $user_id AND role_id IN (36, 54)") || in_array(\Illuminate\Support\Facades\Auth::user()->role_id, [36, 54]);

        if ($is_teacher_leader) {
            $cond .= " AND (s.teacher_id = $user_id OR ut.manager_id = $user_id) ";
        } elseif ($is_teacher) {
            $cond .= " AND s.teacher_id = $user_id ";
        }

        if ($manager_id > 0) {
            $cond .= " AND ut.manager_id = $manager_id ";
        }

        if ($keyword !== '') {
            $cond .= " AND (cl.cls_name LIKE '%$keyword%' OR ut.name LIKE '%$keyword%' OR ut.hrm_id LIKE '%$keyword%') ";
        }
        if ($end_date !== '') {
            $cond .= " AND s.class_date <= '$end_date'";
        }
        if ($start_date !== '') {
            $cond .= " AND s.class_date >= '$start_date'";
        }

        $query = "SELECT s.teacher_id, s.class_id, 
                    ut.name AS teacher_name,
                    ut.hrm_id AS teacher_code,
                    (SELECT CONCAT(m.name, ' - ', m.hrm_id) FROM users m WHERE m.id = ut.manager_id) AS teacher_team,
                    cl.cls_name AS class_name,
                    p.name AS product_name,
                    COUNT(s.id) AS total_sessions
            FROM schedules AS s 
                INNER JOIN classes AS cl ON cl.id = s.class_id
                LEFT JOIN products AS p ON p.id = cl.product_id
                INNER JOIN users AS ut ON ut.id = s.teacher_id
            WHERE $cond
            GROUP BY s.teacher_id, s.class_id
            ORDER BY ut.hrm_id ASC, cl.cls_name ASC";

        $list = u::query($query);

        // Pre-calculate teacher totals
        $teacher_totals = [];
        foreach ($list as $item) {
            $salary = \App\Http\Controllers\ReportsController::calculateSalary($item->class_name, $item->product_name, $item->total_sessions);
            if (!isset($teacher_totals[$item->teacher_id])) {
                $teacher_totals[$item->teacher_id] = 0;
            }
            $teacher_totals[$item->teacher_id] += $salary;
            $item->salary = $salary; // Save for later
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);

        // ── Tiêu đề ──
        $sheet->setCellValue('A1', 'BÁO CÁO TÍNH LƯƠNG GIÁO VIÊN');
        $sheet->mergeCells('A1:H1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);

        // ── Header row ──
        $hRow = 2;
        $hData = ['A' => 'STT', 'B' => 'Tên giáo viên', 'C' => 'Mã nhân viên', 'D' => 'Team giáo viên', 'E' => 'Lớp', 'F' => 'Số buổi', 'G' => 'Lương theo lớp', 'H' => 'Lương Tổng'];
        foreach ($hData as $col => $label) {
            $sheet->setCellValue($col . $hRow, $label);
        }

        $sheet->getColumnDimension('A')->setWidth(8);
        $sheet->getColumnDimension('B')->setWidth(28);
        $sheet->getColumnDimension('C')->setWidth(18);
        $sheet->getColumnDimension('D')->setWidth(25);
        $sheet->getColumnDimension('E')->setWidth(20);
        $sheet->getColumnDimension('F')->setWidth(12);
        $sheet->getColumnDimension('G')->setWidth(20);
        $sheet->getColumnDimension('H')->setWidth(20);

        $hStyle = [
            'font' => ['bold' => true],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E8E8E8']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'BBBBBB']]],
        ];
        $sheet->getStyle('A2:H2')->applyFromArray($hStyle);
        $sheet->getRowDimension(2)->setRowHeight(22);

        $borderOnly = ['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]]];

        // ── Data rows ──
        for ($i = 0; $i < count($list); $i++) {
            $x = $i + 3;
            $item = $list[$i];
            
            $sheet->setCellValue('A' . $x, $i + 1);
            $sheet->setCellValue('B' . $x, $item->teacher_name);
            $sheet->setCellValue('C' . $x, $item->teacher_code);
            $sheet->setCellValue('D' . $x, $item->teacher_team);
            $sheet->setCellValue('E' . $x, $item->class_name);
            $sheet->setCellValue('F' . $x, $item->total_sessions);
            $sheet->setCellValue('G' . $x, number_format($item->salary));
            $sheet->setCellValue('H' . $x, number_format($teacher_totals[$item->teacher_id]));
            
            $sheet->getStyle('A' . $x . ':H' . $x)->applyFromArray($borderOnly);
            $sheet->getRowDimension($x)->setRowHeight(23);
        }

        $writer = new Xlsx($spreadsheet);
        try {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="Bao_cao_tinh_luong_giao_vien.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save("php://output");
        } catch (Exception $exception) {
            throw $exception;
        }
    }

    public function taPayroll(Request $request)
    {
        set_time_limit(300);
        ini_set('memory_limit', '-1');
        
        $keyword = isset($request->keyword) ? trim($request->keyword) : '';
        $class_name = isset($request->class_name) ? trim($request->class_name) : $keyword;
        $ta_id = isset($request->ta_id) ? (int)$request->ta_id : 0;
        $end_date = isset($request->end_date) ? $request->end_date : '';
        $start_date = isset($request->start_date) ? $request->start_date : '';

        $user = \Illuminate\Support\Facades\Auth::user();
        $user_id = $user ? $user->id : 0;
        $is_ta_role = false;
        if ($user) {
            $is_ta_role = DB::table('role_has_user')->where('user_id', $user_id)->where('role_id', 54)->exists();
        }

        $cond = " t.lp_check_status = 'Đã check' ";
        if ($is_ta_role && $user) {
            $cond .= " AND t.ta_id = $user_id ";
        } elseif ($ta_id > 0) {
            $cond .= " AND t.ta_id = $ta_id ";
        }

        if ($class_name !== '') {
            $cond .= " AND cl.cls_name LIKE '%$class_name%' ";
        }
        if ($end_date !== '') {
            $cond .= " AND t.expected_date <= '$end_date' ";
        }
        if ($start_date !== '') {
            $cond .= " AND t.expected_date >= '$start_date' ";
        }

        $query = "SELECT 
                    t.ta_id,
                    t.class_id,
                    u.name AS ta_name,
                    u.hrm_id AS ta_code,
                    cl.cls_name AS class_name,
                    p.name AS product_name,
                    SUM(CASE WHEN t.type = 'group' THEN 1 ELSE 0 END) AS group_sessions,
                    SUM(CASE WHEN t.type = 'one_on_one' THEN 1 ELSE 0 END) AS one_on_one_sessions,
                    COUNT(t.id) AS total_sessions
            FROM (
                SELECT id, ta_id, class_id, expected_date, lp_check_status, 'group' as type 
                FROM ta_group_tutorings
                UNION ALL
                SELECT id, ta_id, class_id, expected_date, lp_check_status, 'one_on_one' as type 
                FROM ta_one_on_one_tutorings
            ) AS t
            INNER JOIN users AS u ON u.id = t.ta_id
            INNER JOIN classes AS cl ON cl.id = t.class_id
            LEFT JOIN products AS p ON p.id = cl.product_id
            WHERE $cond
            GROUP BY t.ta_id, t.class_id
            ORDER BY u.hrm_id ASC, cl.cls_name ASC";

        $list = u::query($query);

        $ta_totals = [];
        foreach ($list as $item) {
            $salary = \App\Http\Controllers\ReportsController::calculateTASalary($item->product_name, $item->total_sessions);
            if (!isset($ta_totals[$item->ta_id])) {
                $ta_totals[$item->ta_id] = 0;
            }
            $ta_totals[$item->ta_id] += $salary;
            $item->unit_price = \App\Http\Controllers\ReportsController::getTAUnitPrice($item->product_name);
            $item->salary = $salary;
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);

        // Title
        $sheet->setCellValue('A1', 'BÁO CÁO TÍNH LƯƠNG TRỢ GIẢNG');
        $sheet->mergeCells('A1:K1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);

        // Header row
        $hRow = 2;
        $hData = [
            'A' => 'STT',
            'B' => 'Tên trợ giảng',
            'C' => 'Mã nhân viên',
            'D' => 'Lớp',
            'E' => 'Khóa học',
            'F' => 'Số buổi BT nhóm',
            'G' => 'Số buổi BT 1:1',
            'H' => 'Tổng số buổi',
            'I' => 'Đơn giá',
            'J' => 'Lương theo lớp',
            'K' => 'Lương Tổng'
        ];
        foreach ($hData as $col => $label) {
            $sheet->setCellValue($col . $hRow, $label);
        }

        $sheet->getColumnDimension('A')->setWidth(8);
        $sheet->getColumnDimension('B')->setWidth(26);
        $sheet->getColumnDimension('C')->setWidth(16);
        $sheet->getColumnDimension('D')->setWidth(18);
        $sheet->getColumnDimension('E')->setWidth(18);
        $sheet->getColumnDimension('F')->setWidth(18);
        $sheet->getColumnDimension('G')->setWidth(18);
        $sheet->getColumnDimension('H')->setWidth(16);
        $sheet->getColumnDimension('I')->setWidth(16);
        $sheet->getColumnDimension('J')->setWidth(20);
        $sheet->getColumnDimension('K')->setWidth(20);

        $hStyle = [
            'font' => ['bold' => true],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E8E8E8']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'BBBBBB']]],
        ];
        $sheet->getStyle('A2:K2')->applyFromArray($hStyle);
        $sheet->getRowDimension(2)->setRowHeight(22);

        $borderOnly = ['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]]];

        // Data rows
        for ($i = 0; $i < count($list); $i++) {
            $x = $i + 3;
            $item = $list[$i];
            
            $sheet->setCellValue('A' . $x, $i + 1);
            $sheet->setCellValue('B' . $x, $item->ta_name);
            $sheet->setCellValue('C' . $x, $item->ta_code);
            $sheet->setCellValue('D' . $x, $item->class_name);
            $sheet->setCellValue('E' . $x, $item->product_name);
            $sheet->setCellValue('F' . $x, $item->group_sessions);
            $sheet->setCellValue('G' . $x, $item->one_on_one_sessions);
            $sheet->setCellValue('H' . $x, $item->total_sessions);
            $sheet->setCellValue('I' . $x, number_format($item->unit_price));
            $sheet->setCellValue('J' . $x, number_format($item->salary));
            $sheet->setCellValue('K' . $x, number_format($ta_totals[$item->ta_id]));
            
            $sheet->getStyle('A' . $x . ':K' . $x)->applyFromArray($borderOnly);
            $sheet->getRowDimension($x)->setRowHeight(23);
        }

        $writer = new Xlsx($spreadsheet);
        try {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="Bao_cao_tinh_luong_tro_giang.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save("php://output");
        } catch (Exception $exception) {
            throw $exception;
        }
    }

    public function teacherPayrollTeam(Request $request)
    {
        set_time_limit(300);
        ini_set('memory_limit', '-1');

        $manager_id = isset($request->manager_id) ? (int)$request->manager_id : 0;
        $keyword = isset($request->keyword) ? trim($request->keyword) : '';
        $end_date = isset($request->end_date) ? $request->end_date : '';
        $start_date = isset($request->start_date) ? $request->start_date : '';

        $cond = " s.status = 1 ";

        $user_id = \Illuminate\Support\Facades\Auth::user()->id;
        $is_teacher_leader = u::first("SELECT 1 FROM role_has_user WHERE user_id = $user_id AND role_id = 37") || \Illuminate\Support\Facades\Auth::user()->role_id == 37;
        $is_teacher = u::first("SELECT 1 FROM role_has_user WHERE user_id = $user_id AND role_id IN (36, 54)") || in_array(\Illuminate\Support\Facades\Auth::user()->role_id, [36, 54]);

        if ($is_teacher_leader) {
            $cond .= " AND (s.teacher_id = $user_id OR ut.manager_id = $user_id) ";
        } elseif ($is_teacher) {
            $cond .= " AND s.teacher_id = $user_id ";
        }

        if ($manager_id > 0) {
            $cond .= " AND ut.manager_id = $manager_id ";
        } elseif ($manager_id == -1) {
            $cond .= " AND (ut.manager_id IS NULL OR ut.manager_id = 0) ";
        }

        if ($keyword !== '') {
            $kw = addslashes($keyword);
            $cond .= " AND (cl.cls_name LIKE '%$kw%' OR ut.name LIKE '%$kw%' OR ut.hrm_id LIKE '%$kw%' OR EXISTS (SELECT 1 FROM users m WHERE m.id = ut.manager_id AND (m.name LIKE '%$kw%' OR m.hrm_id LIKE '%$kw%'))) ";
        }
        if ($end_date !== '') {
            $cond .= " AND s.class_date <= '$end_date'";
        }
        if ($start_date !== '') {
            $cond .= " AND s.class_date >= '$start_date'";
        }

        $query = "SELECT s.teacher_id, s.class_id,
                    ut.manager_id,
                    ut.name AS teacher_name,
                    ut.hrm_id AS teacher_code,
                    (SELECT CONCAT(m.name, ' - ', m.hrm_id) FROM users m WHERE m.id = ut.manager_id) AS teacher_team,
                    cl.cls_name AS class_name,
                    p.name AS product_name,
                    COUNT(s.id) AS total_sessions
            FROM schedules AS s
                INNER JOIN classes AS cl ON cl.id = s.class_id
                LEFT JOIN products AS p ON p.id = cl.product_id
                INNER JOIN users AS ut ON ut.id = s.teacher_id
            WHERE $cond
            GROUP BY s.teacher_id, s.class_id
            ORDER BY CASE WHEN ut.manager_id IS NULL OR ut.manager_id = 0 THEN 1 ELSE 0 END ASC, ut.manager_id ASC, ut.hrm_id ASC, cl.cls_name ASC";

        $all_records = u::query($query);

        $teams = [];
        $team_teachers = [];
        $team_classes = [];

        foreach ($all_records as $item) {
            $team_key = $item->manager_id ? (int)$item->manager_id : 0;
            $team_name = $item->teacher_team ? $item->teacher_team : 'Chưa có team';
            $salary = \App\Http\Controllers\ReportsController::calculateSalary($item->class_name, $item->product_name, $item->total_sessions);

            if (!isset($teams[$team_key])) {
                $teams[$team_key] = [
                    'manager_id' => $team_key,
                    'teacher_team' => $team_name,
                    'total_teachers' => 0,
                    'total_classes' => 0,
                    'total_sessions' => 0,
                    'total_salary' => 0,
                ];
                $team_teachers[$team_key] = [];
                $team_classes[$team_key] = [];
            }

            $team_teachers[$team_key][$item->teacher_id] = true;
            $team_classes[$team_key][$item->class_id] = true;
            $teams[$team_key]['total_sessions'] += (int)$item->total_sessions;
            $teams[$team_key]['total_salary'] += $salary;
        }

        $list = [];
        $summary = [
            'total_teachers' => 0,
            'total_classes' => 0,
            'total_sessions' => 0,
            'total_salary' => 0,
        ];

        foreach ($teams as $team_key => $team) {
            $team['total_teachers'] = count($team_teachers[$team_key]);
            $team['total_classes'] = count($team_classes[$team_key]);
            $list[] = (object)$team;

            $summary['total_teachers'] += $team['total_teachers'];
            $summary['total_classes'] += $team['total_classes'];
            $summary['total_sessions'] += $team['total_sessions'];
            $summary['total_salary'] += $team['total_salary'];
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);

        // ── Tiêu đề ──
        $sheet->setCellValue('A1', 'BÁO CÁO TỔNG HỢP TÍNH LƯƠNG GIÁO VIÊN THEO TEAM');
        $sheet->mergeCells('A1:F1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);

        // ── Header row ──
        $hRow = 2;
        $hData = [
            'A' => 'STT',
            'B' => 'Team giáo viên',
            'C' => 'Số giáo viên',
            'D' => 'Số lớp',
            'E' => 'Tổng số buổi',
            'F' => 'Tổng lương'
        ];
        foreach ($hData as $col => $label) {
            $sheet->setCellValue($col . $hRow, $label);
        }

        $sheet->getColumnDimension('A')->setWidth(8);
        $sheet->getColumnDimension('B')->setWidth(32);
        $sheet->getColumnDimension('C')->setWidth(16);
        $sheet->getColumnDimension('D')->setWidth(16);
        $sheet->getColumnDimension('E')->setWidth(18);
        $sheet->getColumnDimension('F')->setWidth(24);

        $hStyle = [
            'font' => ['bold' => true],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E8E8E8']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'BBBBBB']]],
        ];
        $sheet->getStyle('A2:F2')->applyFromArray($hStyle);
        $sheet->getRowDimension(2)->setRowHeight(22);

        $borderOnly = ['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]]];

        // ── Data rows ──
        for ($i = 0; $i < count($list); $i++) {
            $x = $i + 3;
            $item = $list[$i];

            $sheet->setCellValue('A' . $x, $i + 1);
            $sheet->setCellValue('B' . $x, $item->teacher_team);
            $sheet->setCellValue('C' . $x, $item->total_teachers);
            $sheet->setCellValue('D' . $x, $item->total_classes);
            $sheet->setCellValue('E' . $x, $item->total_sessions);
            $sheet->setCellValue('F' . $x, number_format($item->total_salary));

            $sheet->getStyle('A' . $x . ':F' . $x)->applyFromArray($borderOnly);
            $sheet->getRowDimension($x)->setRowHeight(23);
        }

        // ── Dòng tổng ──
        $totalRow = count($list) + 3;
        $sheet->setCellValue('A' . $totalRow, 'Tổng cộng');
        $sheet->mergeCells('A' . $totalRow . ':B' . $totalRow);
        $sheet->setCellValue('C' . $totalRow, $summary['total_teachers']);
        $sheet->setCellValue('D' . $totalRow, $summary['total_classes']);
        $sheet->setCellValue('E' . $totalRow, $summary['total_sessions']);
        $sheet->setCellValue('F' . $totalRow, number_format($summary['total_salary']));

        $sheet->getStyle('A' . $totalRow . ':F' . $totalRow)->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F3F4F6']],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'BBBBBB']]],
        ]);
        $sheet->getStyle('A' . $totalRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $sheet->getRowDimension($totalRow)->setRowHeight(25);

        $writer = new Xlsx($spreadsheet);
        try {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="Bao_cao_tong_hop_tinh_luong_giao_vien_theo_team.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save("php://output");
        } catch (Exception $exception) {
            throw $exception;
        }
    }

    /**
     * Helper parse key/value params from export URL
     */
    private function parseKeyValueExportParams($key, $value)
    {
        $keys = explode(',', $key);
        $values = explode(',', $value);
        $params = [];
        foreach ($keys as $k => $key_name) {
            $v = $values[$k] ?? '';
            if ($v === 'v') {
                $v = '';
            }
            if ($key_name === 'branch_id') {
                $params['branch_id'] = $v !== '' ? array_filter(array_map('intval', explode('-', $v))) : [];
            } elseif ($key_name === 'keyword') {
                $params['keyword'] = urldecode($v);
            } else {
                $params[$key_name] = $v;
            }
        }
        return $params;
    }

    /**
     * Export Report 31 (BC24): Tổng hợp học sinh đăng ký nộp đủ phí theo tháng
     */
    public function report31(Request $request, $key, $value)
    {
        set_time_limit(300);
        ini_set('memory_limit', '-1');

        $params = $this->parseKeyValueExportParams($key, $value);
        $subReq = new Request($params);
        $data = app(ReportsController::class)->report31($subReq)->getData(true);
        $list = $data['list'] ?? [];
        $summary = $data['summary'] ?? [];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

        $period = (!empty($params['start_date']) ? $params['start_date'] : '...') . ' - ' . (!empty($params['end_date']) ? $params['end_date'] : '...');
        $sheet->setCellValue('A1', 'BÁO CÁO TỔNG HỢP HỌC SINH ĐĂNG KÝ NỘP ĐỦ PHÍ  |  Kỳ: ' . $period);
        $sheet->mergeCells('A1:G1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '1E3A8A']],
            'alignment' => ['vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);

        $headers = ['STT', 'Tháng', 'Số HS duy nhất nộp đủ phí', 'Số lần ĐK (đơn)', 'Số khóa (sau tách)', 'Tổng học phí phải thu', 'Tổng học phí đã nộp'];
        $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G'];
        foreach ($headers as $i => $h) {
            $sheet->setCellValue($cols[$i] . '2', $h);
        }
        $sheet->getStyle('A2:G2')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F46E5']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'BBBBBB']]],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(24);

        $borderOnly = ['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]]];
        foreach ($list as $i => $row) {
            $x = $i + 3;
            $sheet->setCellValue('A' . $x, $i + 1);
            $sheet->setCellValue('B' . $x, $row['month_label']);
            $sheet->setCellValue('C' . $x, $row['unique_students']);
            $sheet->setCellValue('D' . $x, $row['total_agreements']);
            $sheet->setCellValue('E' . $x, $row['total_contracts']);
            $sheet->setCellValue('F' . $x, $row['total_must_charge']);
            $sheet->setCellValue('G' . $x, $row['total_charged']);
            $sheet->getStyle('F' . $x . ':G' . $x)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('A' . $x . ':G' . $x)->applyFromArray($borderOnly);
            $sheet->getRowDimension($x)->setRowHeight(21);
        }

        $totalRow = count($list) + 3;
        $sheet->setCellValue('A' . $totalRow, 'TỔNG TOÀN KỲ (KHÔNG TRÙNG HS)');
        $sheet->mergeCells('A' . $totalRow . ':B' . $totalRow);
        $sheet->setCellValue('C' . $totalRow, $summary['unique_students'] ?? 0);
        $sheet->setCellValue('D' . $totalRow, $summary['total_agreements'] ?? 0);
        $sheet->setCellValue('E' . $totalRow, $summary['total_contracts'] ?? 0);
        $sheet->setCellValue('F' . $totalRow, $summary['total_must_charge'] ?? 0);
        $sheet->setCellValue('G' . $totalRow, $summary['total_charged'] ?? 0);
        $sheet->getStyle('F' . $totalRow . ':G' . $totalRow)->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle('A' . $totalRow . ':G' . $totalRow)->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EEF2FF']],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'BBBBBB']]],
        ]);
        $sheet->getRowDimension($totalRow)->setRowHeight(24);

        foreach ($cols as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="Bao_cao_tong_hop_hoc_sinh_nop_du_phi.xlsx"');
        header('Cache-Control: max-age=0');
        $writer->save("php://output");
    }

    /**
     * Export Report 32 (BC25): Chi tiết học sinh đăng ký nộp đủ phí (không trùng lặp HS)
     */
    public function report32(Request $request, $key, $value)
    {
        set_time_limit(300);
        ini_set('memory_limit', '-1');

        $params = $this->parseKeyValueExportParams($key, $value);
        $params['pagination'] = ['cpage' => 1, 'limit' => 0];
        $subReq = new Request($params);
        $data = app(ReportsController::class)->report32($subReq)->getData(true);
        $list = $data['list'] ?? [];
        $summary = $data['summary'] ?? [];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

        $period = (!empty($params['start_date']) ? $params['start_date'] : '...') . ' - ' . (!empty($params['end_date']) ? $params['end_date'] : '...');
        $sheet->setCellValue('A1', 'DANH SÁCH CHI TIẾT HỌC SINH ĐĂNG KÝ NỘP ĐỦ PHÍ (KHÔNG TRÙNG LẶP)  |  Kỳ: ' . $period);
        $sheet->mergeCells('A1:M1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '1E3A8A']],
            'alignment' => ['vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);

        $headers = [
            'STT', 'Mã HV', 'Họ tên', 'SĐT', 'Trung tâm',
            'Số lần ĐK (đơn)', 'Số khóa (sau tách)', 'Các gói/khóa đã ĐK',
            'Tổng học phí đã nộp', 'Ngày nộp đủ đầu tiên', 'Ngày nộp đủ gần nhất',
            'Team KD', 'Sale'
        ];
        $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M'];
        foreach ($headers as $i => $h) {
            $sheet->setCellValue($cols[$i] . '2', $h);
        }
        $sheet->getStyle('A2:M2')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F46E5']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'BBBBBB']]],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(24);

        $borderOnly = ['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]]];
        foreach ($list as $i => $row) {
            $x = $i + 3;
            $sheet->setCellValue('A' . $x, $i + 1);
            $sheet->setCellValueExplicit('B' . $x, (string) ($row['lms_code'] ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('C' . $x, $row['student_name'] ?? '');
            $sheet->setCellValueExplicit('D' . $x, (string) ($row['phone'] ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('E' . $x, $row['branch_name'] ?? '');
            $sheet->setCellValue('F' . $x, $row['agreement_count'] ?? 0);
            $sheet->setCellValue('G' . $x, $row['contract_count'] ?? 0);
            $sheet->setCellValue('H' . $x, $row['courses'] ?? '');
            $sheet->setCellValue('I' . $x, $row['total_charged'] ?? 0);
            $sheet->setCellValue('J' . $x, $row['first_full_fee_date'] ?? '');
            $sheet->setCellValue('K' . $x, $row['last_full_fee_date'] ?? '');
            $sheet->setCellValue('L' . $x, $row['team_names'] ?? '');
            $sheet->setCellValue('M' . $x, $row['ec_names'] ?? '');
            $sheet->getStyle('I' . $x)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('A' . $x . ':M' . $x)->applyFromArray($borderOnly);
            $sheet->getRowDimension($x)->setRowHeight(21);
        }

        $totalRow = count($list) + 3;
        $sheet->setCellValue('A' . $totalRow, 'TỔNG CỘNG (' . ($summary['unique_students'] ?? count($list)) . ' HỌC SINH DUY NHẤT)');
        $sheet->mergeCells('A' . $totalRow . ':E' . $totalRow);
        $sheet->setCellValue('F' . $totalRow, $summary['total_agreements'] ?? 0);
        $sheet->setCellValue('G' . $totalRow, $summary['total_contracts'] ?? 0);
        $sheet->setCellValue('I' . $totalRow, $summary['total_charged'] ?? 0);
        $sheet->getStyle('I' . $totalRow)->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle('A' . $totalRow . ':M' . $totalRow)->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EEF2FF']],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'BBBBBB']]],
        ]);
        $sheet->getRowDimension($totalRow)->setRowHeight(24);

        foreach ($cols as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="Bao_cao_chi_tiet_hoc_sinh_nop_du_phi.xlsx"');
        header('Cache-Control: max-age=0');
        $writer->save("php://output");
    }

    /**
     * Export Report 33 (BC26): Tổng hợp lớp khai giảng thành công theo tháng
     */
    public function report33(Request $request, $key, $value)
    {
        set_time_limit(300);
        ini_set('memory_limit', '-1');

        $params = $this->parseKeyValueExportParams($key, $value);
        $subReq = new Request($params);
        $data = app(ReportsController::class)->report33($subReq)->getData(true);
        $list = $data['list'] ?? [];
        $summary = $data['summary'] ?? [];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

        $period = (!empty($params['start_date']) ? $params['start_date'] : '...') . ' - ' . (!empty($params['end_date']) ? $params['end_date'] : '...');
        $sheet->setCellValue('A1', 'BÁO CÁO TỔNG HỢP LỚP KHAI GIẢNG THÀNH CÔNG THEO THÁNG  |  Kỳ: ' . $period);
        $sheet->mergeCells('A1:F1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '1E3A8A']],
            'alignment' => ['vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);

        $headers = ['STT', 'Tháng khai giảng', 'Tổng số lớp khai giảng', 'Lớp Online', 'Lớp Offline', 'Tổng sĩ số học viên'];
        $cols = ['A', 'B', 'C', 'D', 'E', 'F'];
        foreach ($headers as $i => $h) {
            $sheet->setCellValue($cols[$i] . '2', $h);
        }
        $sheet->getStyle('A2:F2')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F46E5']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'BBBBBB']]],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(24);

        $borderOnly = ['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]]];
        foreach ($list as $i => $row) {
            $x = $i + 3;
            $sheet->setCellValue('A' . $x, $i + 1);
            $sheet->setCellValue('B' . $x, $row['month_label']);
            $sheet->setCellValue('C' . $x, $row['total_classes']);
            $sheet->setCellValue('D' . $x, $row['online_classes']);
            $sheet->setCellValue('E' . $x, $row['offline_classes']);
            $sheet->setCellValue('F' . $x, $row['total_students']);
            $sheet->getStyle('A' . $x . ':F' . $x)->applyFromArray($borderOnly);
            $sheet->getRowDimension($x)->setRowHeight(21);
        }

        $totalRow = count($list) + 3;
        $sheet->setCellValue('A' . $totalRow, 'TỔNG CỘNG');
        $sheet->mergeCells('A' . $totalRow . ':B' . $totalRow);
        $sheet->setCellValue('C' . $totalRow, $summary['total_classes'] ?? 0);
        $sheet->setCellValue('D' . $totalRow, $summary['online_classes'] ?? 0);
        $sheet->setCellValue('E' . $totalRow, $summary['offline_classes'] ?? 0);
        $sheet->setCellValue('F' . $totalRow, $summary['total_students'] ?? 0);
        $sheet->getStyle('A' . $totalRow . ':F' . $totalRow)->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EEF2FF']],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'BBBBBB']]],
        ]);
        $sheet->getRowDimension($totalRow)->setRowHeight(24);

        foreach ($cols as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="Bao_cao_tong_hop_lop_khai_giang.xlsx"');
        header('Cache-Control: max-age=0');
        $writer->save("php://output");
    }

    /**
     * Export Report 34 (BC27): Chi tiết các lớp khai giảng thành công
     */
    public function report34(Request $request, $key, $value)
    {
        set_time_limit(300);
        ini_set('memory_limit', '-1');

        $params = $this->parseKeyValueExportParams($key, $value);
        $params['pagination'] = ['cpage' => 1, 'limit' => 0];
        $subReq = new Request($params);
        $data = app(ReportsController::class)->report34($subReq)->getData(true);
        $list = $data['list'] ?? [];
        $summary = $data['summary'] ?? [];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

        $period = (!empty($params['start_date']) ? $params['start_date'] : '...') . ' - ' . (!empty($params['end_date']) ? $params['end_date'] : '...');
        $sheet->setCellValue('A1', 'DANH SÁCH CHI TIẾT CÁC LỚP KHAI GIẢNG THÀNH CÔNG  |  Kỳ: ' . $period);
        $sheet->mergeCells('A1:L1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '1E3A8A']],
            'alignment' => ['vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);

        $headers = [
            'STT', 'Tháng KG', 'Tên lớp', 'Trung tâm', 'Khóa học', 'Hình thức',
            'Ngày khai giảng', 'Ngày kết thúc', 'Giáo viên', 'Trợ giảng', 'Lịch học', 'Sĩ số (HV/Tối đa)'
        ];
        $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L'];
        foreach ($headers as $i => $h) {
            $sheet->setCellValue($cols[$i] . '2', $h);
        }
        $sheet->getStyle('A2:L2')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F46E5']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'BBBBBB']]],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(24);

        $borderOnly = ['borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]]];
        foreach ($list as $i => $row) {
            $x = $i + 3;
            $sheet->setCellValue('A' . $x, $i + 1);
            $sheet->setCellValue('B' . $x, $row['month_label'] ?? '');
            $sheet->setCellValue('C' . $x, $row['cls_name'] ?? '');
            $sheet->setCellValue('D' . $x, $row['branch_name'] ?? '');
            $sheet->setCellValue('E' . $x, $row['product_name'] ?? '');
            $sheet->setCellValue('F' . $x, $row['is_online_text'] ?? '');
            $sheet->setCellValue('G' . $x, $row['cls_startdate_fmt'] ?? '');
            $sheet->setCellValue('H' . $x, $row['cls_enddate_fmt'] ?? '');
            $sheet->setCellValue('I' . $x, $row['teacher_name'] ?? '');
            $sheet->setCellValue('J' . $x, $row['ta_name'] ?? '');
            $sheet->setCellValue('K' . $x, $row['schedule_text'] ?? '');
            $sheet->setCellValue('L' . $x, ($row['total_students'] ?? 0) . '/' . ($row['max_students'] ?? 0));
            $sheet->getStyle('A' . $x . ':L' . $x)->applyFromArray($borderOnly);
            $sheet->getRowDimension($x)->setRowHeight(21);
        }

        $totalRow = count($list) + 3;
        $sheet->setCellValue('A' . $totalRow, 'TỔNG CỘNG: ' . ($summary['total_classes'] ?? count($list)) . ' LỚP (Online: ' . ($summary['online_classes'] ?? 0) . ' | Offline: ' . ($summary['offline_classes'] ?? 0) . ')');
        $sheet->mergeCells('A' . $totalRow . ':K' . $totalRow);
        $sheet->setCellValue('L' . $totalRow, ($summary['total_students'] ?? 0) . ' HV');
        $sheet->getStyle('A' . $totalRow . ':L' . $totalRow)->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EEF2FF']],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'BBBBBB']]],
        ]);
        $sheet->getRowDimension($totalRow)->setRowHeight(24);

        foreach ($cols as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="Bao_cao_chi_tiet_lop_khai_giang.xlsx"');
        header('Cache-Control: max-age=0');
        $writer->save("php://output");
    }
}