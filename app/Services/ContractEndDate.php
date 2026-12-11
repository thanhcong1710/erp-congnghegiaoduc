<?php

namespace App\Services;

use App\Providers\UtilityServiceProvider as u;
use Illuminate\Support\Facades\DB;

/**
 * Ngày kết thúc dự kiến của hợp đồng (contracts.end_date)
 * = ngày bắt đầu (ngày vào lớp, chưa xếp lớp thì ngày bắt đầu học) + tổng số buổi (summary_sessions)
 *   theo lịch học: thứ học của lớp (classes.class_day), chưa xếp lớp thì theo lịch đăng ký (registered_schedule),
 *   bỏ qua ngày nghỉ lễ của cơ sở/khoá học và các khoảng bảo lưu đã duyệt.
 * Không đủ dữ liệu (chưa có ngày bắt đầu/số buổi/lịch học) → NULL.
 */
class ContractEndDate
{
    /** Mã thứ trong registered_schedule → class_day (2 = Thứ 2 ... 8 = Chủ nhật) */
    const DAY_MAP = ['T2' => 2, 'T3' => 3, 'T4' => 4, 'T5' => 5, 'T6' => 6, 'T7' => 7, 'CN' => 8];

    public static function classDays($contract)
    {
        $days = [];
        if ((int)data_get($contract, 'class_id') > 0) {
            $cls = DB::table('classes')->where('id', (int)$contract->class_id)->first(['class_day']);
            foreach (explode(',', (string)data_get($cls, 'class_day')) as $d) {
                $d = (int)trim($d);
                if ($d >= 2 && $d <= 8) $days[] = $d;
            }
        }
        if (!$days && isset($contract->registered_schedule)) {
            foreach (explode(',', (string)$contract->registered_schedule) as $code) {
                $key = strtoupper(trim(explode('-', trim($code))[0]));
                if (isset(self::DAY_MAP[$key])) $days[] = self::DAY_MAP[$key];
            }
        }
        $days = array_values(array_unique($days));
        sort($days);
        return $days;
    }

    /** Tính ngày kết thúc dự kiến (Y-m-d) hoặc null */
    public static function compute($contractId)
    {
        $c = DB::table('contracts')->where('id', (int)$contractId)->first();
        if (!$c || (int)$c->type <= 0) return null;
        $start = ((int)$c->class_id > 0 && !empty($c->enrolment_start_date)) ? $c->enrolment_start_date : $c->start_date;
        $sessions = (int)$c->summary_sessions;
        $days = self::classDays($c);
        if (!$start || $sessions <= 0 || !$days) return null;

        $holidays = u::getPublicHolidays((int)$c->branch_id, (int)$c->product_id);
        $reserved = u::getReservedDates_transfer((int)$c->id);
        if (!empty($reserved)) $holidays = array_merge($holidays, $reserved);

        $res = u::calculatorSessionsByNumberOfSessions($start, $sessions, $holidays, $days);
        $end = data_get($res, 'end_date');
        return $end ? date('Y-m-d', strtotime($end)) : null;
    }

    /** Tính và ghi contracts.end_date nếu thay đổi. Trả về [cũ, mới] */
    public static function update($contractId)
    {
        $old = DB::table('contracts')->where('id', (int)$contractId)->value('end_date');
        $new = self::compute($contractId);
        if ($new !== null && $new !== $old) {
            DB::table('contracts')->where('id', (int)$contractId)->update(['end_date' => $new]);
        }
        return [$old, $new === null ? $old : $new];
    }

    /** Gọi an toàn trong luồng nghiệp vụ (lỗi tính ngày không làm hỏng thao tác chính) */
    public static function safeUpdate($contractId)
    {
        try {
            self::update($contractId);
        } catch (\Throwable $e) {
            \Log::warning('ContractEndDate: ' . $e->getMessage(), ['contract_id' => $contractId]);
        }
    }
}
