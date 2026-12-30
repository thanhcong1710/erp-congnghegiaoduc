<?php

namespace App\Services\Hrm;

use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Dựng file Excel (có định dạng) cho màn Bảng chấm công HRM
 */
class AttendanceExcelService
{
    const COLOR_HEADER = '065F46';
    const COLOR_HEADER_SUB = 'D1FAE5';
    const COLOR_ZEBRA = 'F9FAFB';
    const COLOR_WEEKEND = 'E5E7EB';
    const COLOR_BORDER = 'D1D5DB';
    const COLOR_TOTAL = 'ECFDF5';

    // Nhãn, ký hiệu bảng công và màu nền theo trạng thái điểm danh
    const STATUS = [
        'present' => ['Có mặt', 'X', 'DCFCE7'],
        'online' => ['Làm Online', 'OL', 'EDE9FE'],
        'online_half' => ['Làm Online 1/2 ngày', 'OL/2', 'F5F3FF'],
        'leave_approved' => ['Nghỉ phép', 'P', 'DBEAFE'],
        'leave_approved_half' => ['Nghỉ phép 1/2 ngày', 'P/2', 'EFF6FF'],
        'unexcused_absent' => ['Vắng không phép', 'V', 'FEE2E2'],
        'unexcused_absent_half' => ['Vắng không phép 1/2 ngày', 'V/2', 'FEF2F2'],
        'late_fined' => ['Đi muộn (đã nộp phạt)', 'M', 'FEF3C7'],
        'late_submitted' => ['Gửi đơn muộn', 'GM', 'FFEDD5'],
        'weekend' => ['Nghỉ cuối tuần', '', self::COLOR_WEEKEND],
        'holiday' => ['Nghỉ lễ', 'L', 'FCE7F3'],
        'not_checked' => ['Chưa điểm danh', '-', 'FFFFFF'],
    ];

    const DAY_SHORT = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'];

    /**
     * File tổng hợp công tháng: mỗi nhân sự 1 dòng
     */
    public function buildSummary(array $rows, int $month, int $year, int $standardDays, string $filterText): Spreadsheet
    {
        $book = $this->newBook();
        $sheet = $book->getActiveSheet()->setTitle('Tổng hợp công');
        $headers = [
            ['STT', 6], ['Mã NS', 12], ['Họ và tên', 28], ['Team / Phòng ban', 26], ['Ca làm việc', 18],
            ['Công chuẩn', 11], ['Đã làm (công)', 12], ['Làm Online (ngày)', 13], ['Đi muộn (lần)', 11],
            ['Nghỉ phép (ngày)', 12], ['Vắng k phép (ngày)', 13], ['Gửi muộn (lần)', 11],
        ];
        $lastCol = $this->col(count($headers));
        $this->writeTitle($sheet, "BẢNG TỔNG HỢP CÔNG THÁNG {$month}/{$year}", $lastCol,
            $filterText . "  •  Công chuẩn: {$standardDays} công (T2 - T6, trừ nghỉ lễ)");
        $this->writeHeaderRow($sheet, 4, $headers);

        $r = 5;
        foreach ($rows as $i => $item) {
            $sheet->fromArray([
                $i + 1, $item['employee_code'] ?? '', $item['name'] ?? '', $item['team_name'] ?? '',
                $item['shift_name'] ?? '', $item['standard_days'], $item['worked_days'], $item['online_days'],
                $item['late_fined_count'], $item['leave_approved_days'], $item['unexcused_absent_days'],
                $item['late_submitted_count'],
            ], null, "A{$r}", true);
            $r++;
        }
        $this->styleBody($sheet, 5, $r - 1, $lastCol, ['A', 'B', 'F', 'G', 'H', 'I', 'J', 'K', 'L']);
        $last = max(5, $r - 1);
        $this->highlightPositive($sheet, "I5:I{$last}", 'B45309');
        $this->highlightPositive($sheet, "K5:K{$last}", 'DC2626');
        $this->highlightPositive($sheet, "L5:L{$last}", 'C2410C');
        $this->writeTotalRow($sheet, $r, 5, 'E', range('F', 'L'), $lastCol);
        $this->finishSheet($sheet, 'A4:' . $lastCol . ($r - 1), 'D5');

        return $book;
    }

    /**
     * File chi tiết theo ngày của nhiều nhân sự: sheet 1 bảng công dạng lưới, sheet 2 danh sách từng ngày
     */
    public function buildDetailAll(array $employees, int $month, int $year, string $filterText): Spreadsheet
    {
        $book = $this->newBook();
        $this->buildTimesheetGrid($book->getActiveSheet(), $employees, $month, $year, $filterText);
        $this->buildDailyList($book->createSheet(), $employees, $month, $year, $filterText);
        $this->buildLegend($book->createSheet());
        $book->setActiveSheetIndex(0);

        return $book;
    }

    /**
     * File chi tiết chấm công của 1 nhân sự (popup Chi tiết)
     */
    public function buildEmployeeDetail(array $payload): Spreadsheet
    {
        $book = $this->newBook();
        $sheet = $book->getActiveSheet()->setTitle('Chi tiết chấm công');
        $p = $payload['profile'];
        $headers = [['STT', 6], ['Ngày', 12], ['Thứ', 10], ['Ca làm việc', 22], ['Trạng thái', 24],
            ['Check-in', 11], ['Check-out', 11], ['Số công', 9], ['Ghi chú', 42]];
        $lastCol = $this->col(count($headers));
        $this->writeTitle($sheet, "CHI TIẾT CHẤM CÔNG THÁNG {$payload['month']}/{$payload['year']}", $lastCol,
            sprintf('%s  •  Mã NS: %s  •  Team: %s  •  Ca: %s', $p['full_name'], $p['employee_code'] ?: '---',
                $p['team_name'] ?: 'N/A', $p['shift_name'] ?: 'Chưa xếp ca'));
        $this->writeKpiBlock($sheet, $payload['summary'], 4);
        $this->writeHeaderRow($sheet, 7, $headers);

        $r = 8;
        foreach ($payload['days'] as $i => $d) {
            $sheet->fromArray([$i + 1, $this->dmy($d['date']), $d['day_name'], $d['shift_name'] ?: '',
                $this->statusLabel($d['attendance_status']), $d['check_in'] ?: '', $d['check_out'] ?: '',
                $d['work_units'], $d['note'] ?: ''], null, "A{$r}", true);
            $r++;
        }
        $this->styleBody($sheet, 8, $r - 1, $lastCol, ['A', 'B', 'C', 'F', 'G', 'H'], false);
        $last = max(8, $r - 1);
        $this->addStatusColorRules($sheet, "E8:E{$last}", 0);
        $sheet->getStyle("A8:D{$last}")->setConditionalStyles([$this->conditionalFill(
            Conditional::CONDITION_EXPRESSION, ['OR($C8="Thứ 7",$C8="Chủ nhật")'], self::COLOR_WEEKEND)]);
        $sheet->getStyle("I8:I" . ($r - 1))->getAlignment()->setWrapText(true);
        $this->writeTotalRow($sheet, $r, 8, 'G', ['H'], $lastCol);
        $this->finishSheet($sheet, 'A7:' . $lastCol . ($r - 1), 'A8', PageSetup::ORIENTATION_PORTRAIT);

        return $book;
    }

    /**
     * Sheet bảng công dạng lưới: dòng = nhân sự, cột = ngày, ô = ký hiệu trạng thái
     */
    private function buildTimesheetGrid(Worksheet $sheet, array $employees, int $month, int $year, string $filterText)
    {
        $sheet->setTitle('Bảng công tháng');
        $daysInMonth = Carbon::createFromDate($year, $month, 1)->daysInMonth;
        $fixed = [['STT', 5], ['Mã NS', 11], ['Họ và tên', 26], ['Team', 20]];
        $firstDayCol = count($fixed) + 1;
        $totalCol = $firstDayCol + $daysInMonth;
        $lastCol = $this->col($totalCol);
        $this->writeTitle($sheet, "BẢNG CÔNG THÁNG {$month}/{$year}", $lastCol,
            $filterText . '  •  Ký hiệu xem sheet "Chú thích"');

        $this->writeHeaderRow($sheet, 4, $fixed);
        foreach ([1, 2, 3, 4] as $c) {
            $sheet->mergeCells($this->col($c) . '4:' . $this->col($c) . '5');
        }
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $col = $this->col($firstDayCol + $day - 1);
            $dow = Carbon::createFromDate($year, $month, $day)->dayOfWeek;
            $sheet->setCellValue("{$col}4", $day)->setCellValue("{$col}5", self::DAY_SHORT[$dow]);
            $sheet->getColumnDimension($col)->setWidth(5.2);
        }
        $sheet->setCellValue($lastCol . '4', 'Tổng công')->mergeCells("{$lastCol}4:{$lastCol}5");
        $sheet->getColumnDimension($lastCol)->setWidth(10);
        $this->styleHeader($sheet, "A4:{$lastCol}5");
        $sheet->getStyle($this->col($firstDayCol) . "5:{$lastCol}5")->getFont()->setSize(9);
        // Tô xám tiêu đề cột Thứ 7 / Chủ nhật
        for ($day = 1; $day <= $daysInMonth; $day++) {
            if (Carbon::createFromDate($year, $month, $day)->isWeekend()) {
                $col = $this->col($firstDayCol + $day - 1);
                $this->fill($sheet, "{$col}4:{$col}5", '6B7280');
            }
        }

        $r = 6;
        foreach ($employees as $i => $emp) {
            $sheet->fromArray([$i + 1, $emp['employee_code'] ?? '', $emp['name'] ?? '', $emp['team_name'] ?? ''], null, "A{$r}", true);
            $total = 0;
            foreach ($emp['days'] as $d) {
                $cell = $this->col($firstDayCol + $d['day_of_month'] - 1) . $r;
                $sheet->setCellValue($cell, self::STATUS[$d['attendance_status']][1] ?? '');
                $total += (float) $d['work_units'];
            }
            $sheet->setCellValue("{$lastCol}{$r}", $total);
            $r++;
        }
        $centerCols = ['A'];
        for ($c = $firstDayCol; $c <= $totalCol; $c++) {
            $centerCols[] = $this->col($c);
        }
        $this->styleBody($sheet, 6, $r - 1, $lastCol, $centerCols, false);
        $dayRange = $this->col($firstDayCol) . '6:' . $this->col($totalCol - 1) . max(6, $r - 1);
        $this->addStatusColorRules($sheet, $dayRange, 1);
        $this->fillWeekendColumns($sheet, $year, $month, $daysInMonth, $firstDayCol, 6, max(6, $r - 1));
        $sheet->getStyle("{$lastCol}6:{$lastCol}" . ($r - 1))->getFont()->setBold(true);
        $this->finishSheet($sheet, null, $this->col($firstDayCol) . '6');
        $sheet->getPageSetup()->setFitToHeight(0);
    }

    /**
     * Sheet danh sách: mỗi nhân sự x mỗi ngày 1 dòng (dễ lọc / pivot)
     */
    private function buildDailyList(Worksheet $sheet, array $employees, int $month, int $year, string $filterText)
    {
        $sheet->setTitle('Chi tiết theo ngày');
        $headers = [['STT', 6], ['Mã NS', 11], ['Họ và tên', 26], ['Team', 22], ['Ngày', 11], ['Thứ', 9],
            ['Ca trong ngày', 20], ['Trạng thái', 24], ['Check-in', 10], ['Check-out', 10], ['Số công', 9], ['Ghi chú', 40]];
        $lastCol = $this->col(count($headers));
        $this->writeTitle($sheet, "CHI TIẾT CHẤM CÔNG THEO NGÀY THÁNG {$month}/{$year}", $lastCol, $filterText);
        $this->writeHeaderRow($sheet, 4, $headers);

        $r = 5;
        $rows = [];
        foreach ($employees as $emp) {
            foreach ($emp['days'] as $d) {
                $rows[] = [$r - 4, $emp['employee_code'] ?? '', $emp['name'] ?? '', $emp['team_name'] ?? '',
                    $this->dmy($d['date']), $d['day_name'], $d['shift_name'] ?: '',
                    $this->statusLabel($d['attendance_status']), $d['check_in'] ?: '', $d['check_out'] ?: '',
                    $d['work_units'], $d['note'] ?: ''];
                $r++;
            }
        }
        if ($rows) {
            $sheet->fromArray($rows, null, 'A5', true);
        }
        $this->styleBody($sheet, 5, $r - 1, $lastCol, ['A', 'B', 'E', 'F', 'I', 'J', 'K'], false);
        $last = max(5, $r - 1);
        $this->addStatusColorRules($sheet, "H5:H{$last}", 0);
        // Tô xám ngày cuối tuần bằng định dạng có điều kiện theo cột Thứ
        $weekend = $this->conditionalFill(Conditional::CONDITION_EXPRESSION, ['OR($F5="Thứ 7",$F5="Chủ nhật")'], self::COLOR_WEEKEND);
        $sheet->getStyle("E5:F{$last}")->setConditionalStyles([$weekend]);
        $this->finishSheet($sheet, 'A4:' . $lastCol . ($r - 1), 'D5');
    }

    /**
     * Sheet chú thích ký hiệu bảng công
     */
    private function buildLegend(Worksheet $sheet)
    {
        $sheet->setTitle('Chú thích');
        $this->writeHeaderRow($sheet, 1, [['Ký hiệu', 10], ['Ý nghĩa', 30]]);
        $r = 2;
        foreach (self::STATUS as $status) {
            $sheet->setCellValue("A{$r}", $status[1] === '' ? '(trống)' : $status[1])->setCellValue("B{$r}", $status[0]);
            $this->fill($sheet, "A{$r}", $status[2]);
            $r++;
        }
        $this->styleBody($sheet, 2, $r - 1, 'B', ['A'], false);
    }

    /**
     * Khối KPI tổng hợp trên đầu file chi tiết 1 nhân sự
     */
    private function writeKpiBlock(Worksheet $sheet, array $summary, int $row)
    {
        $kpis = [
            ['Công chuẩn', $summary['standard_days']], ['Đã làm', $summary['worked_days']],
            ['Online', $summary['online_days']], ['Đi muộn', $summary['late_fined_count']],
            ['Nghỉ phép', $summary['leave_approved_days']], ['Vắng k phép', $summary['unexcused_absent_days']],
            ['Gửi muộn', $summary['late_submitted_count']],
        ];
        foreach ($kpis as $i => $kpi) {
            $col = $this->col($i + 2);
            $sheet->setCellValue("{$col}{$row}", $kpi[0])->setCellValue($col . ($row + 1), $kpi[1]);
        }
        $range = 'B' . $row . ':' . $this->col(count($kpis) + 1) . ($row + 1);
        $style = $sheet->getStyle($range);
        $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $style->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::COLOR_BORDER);
        $this->fill($sheet, 'B' . $row . ':' . $this->col(count($kpis) + 1) . $row, self::COLOR_HEADER_SUB);
        $sheet->getStyle('B' . $row . ':' . $this->col(count($kpis) + 1) . $row)->getFont()->setBold(true)->setSize(9);
        $sheet->getStyle('B' . ($row + 1) . ':' . $this->col(count($kpis) + 1) . ($row + 1))->getFont()->setBold(true)->setSize(13);
        $sheet->getRowDimension($row + 1)->setRowHeight(24);
    }

    // ===== Các hàm định dạng dùng chung =====

    /**
     * Tô màu ô theo trạng thái bằng Conditional Formatting (Excel tự tô, không phải style từng ô -> xuất nhanh)
     * $valueIndex: 0 = so với nhãn trạng thái, 1 = so với ký hiệu bảng công
     */
    private function addStatusColorRules(Worksheet $sheet, string $range, int $valueIndex)
    {
        $rules = [];
        foreach (self::STATUS as $status) {
            if ($status[$valueIndex] === '' || $status[2] === 'FFFFFF') {
                continue;
            }
            $value = '"' . str_replace('"', '""', $status[$valueIndex]) . '"';
            $rules[] = $this->conditionalFill(Conditional::CONDITION_CELLIS, [$value], $status[2], Conditional::OPERATOR_EQUAL);
        }
        $sheet->getStyle($range)->setConditionalStyles($rules);
    }

    private function conditionalFill(string $type, array $conditions, string $rgb, string $operator = null): Conditional
    {
        $rule = new Conditional();
        $rule->setConditionType($type)->setConditions($conditions);
        if ($operator) {
            $rule->setOperatorType($operator);
        }
        $fill = $rule->getStyle()->getFill()->setFillType(Fill::FILL_SOLID);
        $fill->getStartColor()->setARGB('FF' . $rgb);
        $fill->getEndColor()->setARGB('FF' . $rgb);

        return $rule;
    }

    /**
     * Tô xám nguyên cột Thứ 7 / Chủ nhật trong bảng công (1 lần / cột)
     */
    private function fillWeekendColumns(Worksheet $sheet, int $year, int $month, int $daysInMonth, int $firstDayCol, int $from, int $to)
    {
        for ($day = 1; $day <= $daysInMonth; $day++) {
            if (Carbon::createFromDate($year, $month, $day)->isWeekend()) {
                $col = $this->col($firstDayCol + $day - 1);
                $this->fill($sheet, "{$col}{$from}:{$col}{$to}", self::COLOR_WEEKEND);
            }
        }
    }

    private function newBook(): Spreadsheet
    {
        $book = new Spreadsheet();
        $book->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);

        return $book;
    }

    private function writeTitle(Worksheet $sheet, string $title, string $lastCol, string $subtitle)
    {
        $sheet->setCellValue('A1', $title)->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A2', $subtitle . '  •  Xuất lúc ' . date('d/m/Y H:i'))->mergeCells("A2:{$lastCol}2");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->getColor()->setRGB(self::COLOR_HEADER);
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10)->getColor()->setRGB('4B5563');
        $sheet->getStyle("A1:A2")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getRowDimension(1)->setRowHeight(26);
    }

    private function writeHeaderRow(Worksheet $sheet, int $row, array $headers)
    {
        foreach ($headers as $i => $h) {
            $col = $this->col($i + 1);
            $sheet->setCellValue("{$col}{$row}", $h[0]);
            if ($h[1] > 0) {
                $sheet->getColumnDimension($col)->setWidth($h[1]);
            }
        }
        $this->styleHeader($sheet, "A{$row}:" . $this->col(count($headers)) . $row);
        $sheet->getRowDimension($row)->setRowHeight(32);
    }

    private function styleHeader(Worksheet $sheet, string $range)
    {
        $style = $sheet->getStyle($range);
        $style->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::COLOR_HEADER);
        $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $style->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('FFFFFF');
    }

    /**
     * Viền, căn giữa các cột chỉ định, tô sọc xen kẽ (zebra) nếu cần
     */
    private function styleBody(Worksheet $sheet, int $from, int $to, string $lastCol, array $centerCols, bool $zebra = true)
    {
        if ($to < $from) {
            return;
        }
        // Định dạng 1 ô mẫu mỗi cột rồi nhân bản xuống cả cột (nhanh hơn nhiều so với set style trên vùng lớn)
        $lastIndex = Coordinate::columnIndexFromString($lastCol);
        for ($i = 1; $i <= $lastIndex; $i++) {
            $c = $this->col($i);
            $sheet->getStyle("{$c}{$from}")->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]]],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'horizontal' => in_array($c, $centerCols) ? Alignment::HORIZONTAL_CENTER : Alignment::HORIZONTAL_GENERAL,
                ],
            ]);
            if ($to > $from) {
                $sheet->duplicateStyle($sheet->getStyle("{$c}{$from}"), "{$c}{$from}:{$c}{$to}");
            }
        }
        for ($r = $from; $zebra && $r <= $to; $r += 2) {
            $this->fill($sheet, "A{$r}:{$lastCol}{$r}", self::COLOR_ZEBRA);
        }
    }

    /**
     * Dòng TỔNG CỘNG dùng công thức SUM
     */
    private function writeTotalRow(Worksheet $sheet, int $row, int $from, string $labelEndCol, array $sumCols, string $lastCol)
    {
        $sheet->setCellValue("A{$row}", 'TỔNG CỘNG')->mergeCells("A{$row}:{$labelEndCol}{$row}");
        foreach ($sumCols as $c) {
            $sheet->setCellValue("{$c}{$row}", $row > $from ? "=SUM({$c}{$from}:{$c}" . ($row - 1) . ')' : 0);
        }
        $style = $sheet->getStyle("A{$row}:{$lastCol}{$row}");
        $style->getFont()->setBold(true);
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::COLOR_TOTAL);
        $style->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::COLOR_BORDER);
        $style->getBorders()->getTop()->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB(self::COLOR_HEADER);
        $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getRowDimension($row)->setRowHeight(22);
    }

    /**
     * Cố định tiêu đề, bật bộ lọc, thiết lập in A4 vừa chiều ngang
     */
    private function finishSheet(Worksheet $sheet, $filterRange, string $freezeCell, string $orientation = PageSetup::ORIENTATION_LANDSCAPE)
    {
        if ($filterRange) {
            $sheet->setAutoFilter($filterRange);
        }
        $sheet->freezePane($freezeCell);
        $sheet->getDefaultRowDimension()->setRowHeight(18);
        $sheet->getPageSetup()->setOrientation($orientation)->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)->setFitToHeight(0);
        $sheet->getPageMargins()->setLeft(0.3)->setRight(0.3)->setTop(0.4)->setBottom(0.4);
        $sheet->setShowGridlines(false);
        $sheet->setSelectedCell('A1');
    }

    /**
     * Chữ đậm có màu khi giá trị > 0 (định dạng có điều kiện)
     */
    private function highlightPositive(Worksheet $sheet, string $range, string $rgb)
    {
        $rule = new Conditional();
        $rule->setConditionType(Conditional::CONDITION_CELLIS)->setOperatorType(Conditional::OPERATOR_GREATERTHAN)
            ->setConditions(['0']);
        $rule->getStyle()->getFont()->setBold(true)->getColor()->setARGB('FF' . $rgb);
        $sheet->getStyle($range)->setConditionalStyles([$rule]);
    }

    private function fill(Worksheet $sheet, string $range, string $rgb)
    {
        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($rgb);
    }

    private function statusLabel($status): string
    {
        return self::STATUS[$status][0] ?? (string) $status;
    }

    private function dmy($date): string
    {
        if (!$date) {
            return '';
        }
        $parts = explode('-', substr((string) $date, 0, 10));

        return count($parts) === 3 ? "{$parts[2]}/{$parts[1]}/{$parts[0]}" : (string) $date;
    }

    private function col(int $index): string
    {
        return Coordinate::stringFromColumnIndex($index);
    }
}
