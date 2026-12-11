<?php

namespace App\Services;

use App\Providers\UtilityServiceProvider as u;
use Illuminate\Support\Facades\DB;

/**
 * Ngày kết thúc dự kiến của hợp đồng (contracts.end_date)
 * = ngày bắt đầu (ngày vào lớp, chưa xếp lớp thì ngày bắt đầu học) + tổng số buổi (summary_sessions, chưa thu phí thì total_sessions)
 *   theo lịch học: thứ học của lớp (classes.class_day), chưa xếp lớp thì theo lịch đăng ký (registered_schedule),
 *   bỏ qua ngày nghỉ lễ của cơ sở/khoá học và các khoảng bảo lưu đã duyệt.
 * Không đủ dữ liệu (chưa có ngày bắt đầu/số buổi/lịch học) → NULL.
 */
class ContractEndDate
{
    /** Mã thứ trong registered_schedule → class_day (2 = Thứ 2 ... 8 = Chủ nhật) */
    const DAY_MAP = ['T2' => 2, 'T3' => 3, 'T4' => 4, 'T5' => 5, 'T6' => 6, 'T7' => 7, 'CN' => 8];

    /** Chuỗi/mảng mã lịch đăng ký "T2-1,T7-2,CN-1" → [2, 7, 8] */
    public static function daysFromSchedule($schedule)
    {
        $codes = is_array($schedule) ? $schedule : explode(',', (string)$schedule);
        $days = [];
        foreach ($codes as $code) {
            $key = strtoupper(trim(explode('-', trim((string)$code))[0]));
            if (isset(self::DAY_MAP[$key])) $days[] = self::DAY_MAP[$key];
        }
        $days = array_values(array_unique($days));
        sort($days);
        return $days;
    }

    /** Thứ học của lớp (classes.class_day) */
    public static function daysFromClass($classId)
    {
        $days = [];
        if ((int)$classId <= 0) return $days;
        $cls = DB::table('classes')->where('id', (int)$classId)->first(['class_day']);
        foreach (explode(',', (string)data_get($cls, 'class_day')) as $d) {
            $d = (int)trim($d);
            if ($d >= 2 && $d <= 8) $days[] = $d;
        }
        $days = array_values(array_unique($days));
        sort($days);
        return $days;
    }

    public static function classDays($contract)
    {
        $days = self::daysFromClass((int)data_get($contract, 'class_id'));
        return $days ?: self::daysFromSchedule(data_get($contract, 'registered_schedule'));
    }

    /** Số buổi dùng để tính: đã thu phí = summary_sessions, chưa thu = tổng buổi đăng ký (total_sessions) */
    public static function sessionsOf($contract)
    {
        $n = (int)data_get($contract, 'summary_sessions');
        return $n > 0 ? $n : (int)data_get($contract, 'total_sessions');
    }

    /** Tính từ dữ liệu rời (dùng cho form thêm/sửa chưa lưu) */
    public static function estimate($start, $sessions, array $days, $branchId, $productId, $contractId = 0)
    {
        $sessions = (int)$sessions;
        if (!$start || !strtotime($start) || $sessions <= 0 || !$days) return null;
        $holidays = u::getPublicHolidays((int)$branchId, (int)$productId);
        if ((int)$contractId > 0) {
            $reserved = u::getReservedDates_transfer((int)$contractId);
            if (!empty($reserved)) $holidays = array_merge($holidays, $reserved);
        }
        $res = u::calculatorSessionsByNumberOfSessions(date('Y-m-d', strtotime($start)), $sessions, $holidays, $days);
        $end = data_get($res, 'end_date');
        return $end ? date('Y-m-d', strtotime($end)) : null;
    }

    /** Tính ngày kết thúc dự kiến (Y-m-d) hoặc null */
    public static function compute($contractId)
    {
        $c = DB::table('contracts')->where('id', (int)$contractId)->first();
        if (!$c || (int)$c->type <= 0) return null;
        $start = ((int)$c->class_id > 0 && !empty($c->enrolment_start_date)) ? $c->enrolment_start_date : $c->start_date;
        return self::estimate($start, self::sessionsOf($c), self::classDays($c), (int)$c->branch_id, (int)$c->product_id, (int)$c->id);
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
