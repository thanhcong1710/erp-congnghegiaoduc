<?php

namespace App\Services\Hrm;

use App\Models\HrmHoliday;
use Carbon\Carbon;

/**
 * Lịch nghỉ lễ / làm online toàn công ty trong 1 khoảng ngày, tra theo loại nhân sự.
 */
class HrmHolidayCalendar
{
    private $startDate;
    private $endDate;
    private $holidays;
    private $dayMaps = [];

    /**
     * @param iterable|null $holidays Truyền sẵn danh sách (nếu không sẽ đọc từ DB)
     */
    public function __construct(string $startDate, string $endDate, $holidays = null)
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->holidays = $holidays ?? HrmHoliday::where('status', 1)
            ->where('start_date', '<=', $endDate)
            ->where('end_date', '>=', $startDate)
            ->orderBy('id')
            ->get();
    }

    /**
     * [Y-m-d => HrmHoliday] của 1 loại nhân sự. Trùng ngày thì "nghỉ lễ" ưu tiên hơn "làm online".
     */
    public function dayMap(?string $employeeType): array
    {
        $employeeType = $employeeType ?: 'fulltime';
        if (isset($this->dayMaps[$employeeType])) {
            return $this->dayMaps[$employeeType];
        }

        $map = [];
        foreach ($this->holidays as $holiday) {
            if (!in_array($employeeType, explode(',', (string) $holiday->employee_types), true)) {
                continue;
            }
            $day = Carbon::parse(max($this->startDate, substr((string) $holiday->start_date, 0, 10)));
            $end = Carbon::parse(min($this->endDate, substr((string) $holiday->end_date, 0, 10)));
            for (; $day->lte($end); $day->addDay()) {
                $date = $day->format('Y-m-d');
                if (!isset($map[$date]) || $holiday->type === HrmHoliday::TYPE_OFF) {
                    $map[$date] = $holiday;
                }
            }
        }

        return $this->dayMaps[$employeeType] = $map;
    }

    /**
     * Danh sách ngày nghỉ lễ (Y-m-d) của 1 loại nhân sự.
     */
    public function offDates(?string $employeeType): array
    {
        return array_keys(array_filter($this->dayMap($employeeType), function ($holiday) {
            return $holiday->type === HrmHoliday::TYPE_OFF;
        }));
    }

    /**
     * Công chuẩn: số ngày T2 - T6 trong khoảng, trừ ngày nghỉ lễ.
     */
    public function standardDays(?string $employeeType): int
    {
        $off = array_flip($this->offDates($employeeType));
        $total = 0;
        $end = Carbon::parse($this->endDate);
        for ($day = Carbon::parse($this->startDate); $day->lte($end); $day->addDay()) {
            if ($day->isWeekday() && !isset($off[$day->format('Y-m-d')])) {
                $total++;
            }
        }

        return $total;
    }
}
