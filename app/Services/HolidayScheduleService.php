<?php

namespace App\Services;

use App\Providers\UtilityServiceProvider as u;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class HolidayScheduleService
{
    /**
     * Xóa các lịch học (schedules) trùng với khoảng thời gian nghỉ lễ
     * và tự động giãn thêm số buổi tương ứng vào sau buổi học cuối cùng của từng lớp.
     *
     * @param string   $startDate  Định dạng Y-m-d
     * @param string   $endDate    Định dạng Y-m-d
     * @param array    $branchIds  Danh sách branch_id áp dụng
     * @param array    $productIds Danh sách product_id áp dụng
     * @param int|null $actorId    ID người thực hiện
     * @return array
     */
    public function shiftSchedulesForHoliday(
        string $startDate,
        string $endDate,
        array $branchIds,
        array $productIds,
        ?int $actorId = null
    ): array {
        $branchIds = array_values(array_unique(array_filter(array_map('intval', $branchIds))));
        $productIds = array_values(array_unique(array_filter(array_map('intval', $productIds))));

        $summary = [
            'affected_classes'  => 0,
            'deleted_schedules' => 0,
            'added_schedules'   => 0,
        ];

        if (empty($branchIds) || empty($productIds)) {
            return $summary;
        }

        // Tìm tất cả các lớp thuộc trung tâm & sản phẩm áp dụng có lịch học active trùng ngày nghỉ lễ
        $affectedClasses = DB::table('classes as cl')
            ->select('cl.id', 'cl.branch_id', 'cl.product_id', 'cl.class_day', 'cl.teacher_id', 'cl.cm_id', 'cl.cls_startdate', 'cl.cls_enddate')
            ->whereIn('cl.branch_id', $branchIds)
            ->whereIn('cl.product_id', $productIds)
            ->whereExists(function ($query) use ($startDate, $endDate) {
                $query->select(DB::raw(1))
                    ->from('schedules as s')
                    ->whereRaw('s.class_id = cl.id')
                    ->where('s.status', 1)
                    ->whereBetween('s.class_date', [$startDate, $endDate]);
            })
            ->get();

        if ($affectedClasses->isEmpty()) {
            return $summary;
        }

        $holidayCache = [];
        $now = date('Y-m-d H:i:s');

        foreach ($affectedClasses as $class) {
            $overlapping = DB::table('schedules')
                ->where('class_id', $class->id)
                ->where('status', 1)
                ->whereBetween('class_date', [$startDate, $endDate])
                ->orderBy('class_date', 'asc')
                ->get(['id', 'class_date']);

            $removedCount = $overlapping->count();
            if ($removedCount === 0) {
                continue;
            }

            $overlapIds = $overlapping->pluck('id')->all();
            $overlapDates = $overlapping->pluck('class_date')->all();

            // 1. Xóa các lịch học trùng ngày nghỉ lễ
            DB::table('schedules')->whereIn('id', $overlapIds)->delete();

            // Xóa lịch học sinh chưa chạy trừ buổi (status = 0) nếu trùng ngày nghỉ lễ vừa xóa
            DB::table('schedule_has_student')
                ->where('class_id', $class->id)
                ->where('status', 0)
                ->whereIn('class_date', $overlapDates)
                ->delete();

            $summary['affected_classes']++;
            $summary['deleted_schedules'] += $removedCount;

            // 2. Xác định ngày học cuối cùng hiện tại của lớp
            $maxDate = DB::table('schedules')
                ->where('class_id', $class->id)
                ->where('status', 1)
                ->max('class_date');

            $classDays = $this->parseClassDays($class->class_day);

            if (!empty($classDays)) {
                $cacheKey = $class->branch_id . '_' . $class->product_id;
                if (!isset($holidayCache[$cacheKey])) {
                    $holidayCache[$cacheKey] = $this->loadHolidayRanges((int) $class->branch_id, (int) $class->product_id);
                }

                $searchStart = $maxDate
                    ? Carbon::parse($maxDate)->addDay()
                    : Carbon::parse($endDate)->addDay();

                $newDates = $this->findMakeupDates($searchStart, $removedCount, $classDays, $holidayCache[$cacheKey]);

                if (!empty($newDates)) {
                    $rowsToInsert = [];
                    foreach ($newDates as $newDate) {
                        $rowsToInsert[] = [
                            'class_date' => $newDate,
                            'class_id'   => $class->id,
                            'status'     => 1,
                            'created_at' => $now,
                            'creator_id' => $actorId,
                            'teacher_id' => $class->teacher_id,
                            'branch_id'  => $class->branch_id,
                            'cm_id'      => $class->cm_id,
                        ];
                    }

                    DB::table('schedules')->insert($rowsToInsert);
                    $summary['added_schedules'] += count($rowsToInsert);
                }
            }

            // 3. Đánh lại số thứ tự buổi học (subject_stt, class_stt) và cập nhật ngày kết thúc lớp (cls_enddate)
            $newEndDate = $this->reindexClassSchedules((int) $class->id);

            if ($newEndDate && $newEndDate !== $class->cls_enddate) {
                DB::table('classes')
                    ->where('id', $class->id)
                    ->update([
                        'cls_enddate' => $newEndDate,
                        'updated_at'  => $now,
                        'updator_id'  => $actorId,
                    ]);
            }

            // 4. Cập nhật lại ngày buổi học thứ 8 của các hợp đồng thuộc lớp (nếu có)
            u::updateAgreementsFirst8thSessionDateForClass((int) $class->id);
        }

        return $summary;
    }

    /**
     * Parse chuỗi thứ học trong tuần (VD: "2,4,6" với 2=Thứ 2 ... 8=Chủ nhật).
     *
     * @param string|null $classDayStr
     * @return array
     */
    protected function parseClassDays(?string $classDayStr): array
    {
        if (!$classDayStr) {
            return [];
        }

        $days = array_map('intval', explode(',', $classDayStr));
        $days = array_filter($days, function ($day) {
            return $day >= 2 && $day <= 8;
        });

        return array_values(array_unique($days));
    }

    /**
     * Lấy danh sách khoảng timestamp các ngày nghỉ lễ đang kích hoạt theo chi nhánh & sản phẩm.
     *
     * @param int $branchId
     * @param int $productId
     * @return array
     */
    protected function loadHolidayRanges(int $branchId, int $productId): array
    {
        $holidays = u::getPublicHolidays($branchId, $productId);
        $ranges = [];

        if (!empty($holidays) && is_array($holidays)) {
            foreach ($holidays as $h) {
                $startTs = strtotime(date('Y-m-d', strtotime($h->start_date)));
                $endTs = strtotime(date('Y-m-d', strtotime($h->end_date)));
                if ($startTs !== false && $endTs !== false) {
                    $ranges[] = [
                        'start' => $startTs,
                        'end'   => $endTs,
                    ];
                }
            }
        }

        return $ranges;
    }

    /**
     * Tìm N ngày học bù kế tiếp theo đúng thứ học của lớp và không trùng bất kỳ ngày nghỉ lễ nào.
     *
     * @param Carbon $startDate
     * @param int    $count
     * @param array  $classDays
     * @param array  $holidayRanges
     * @return array
     */
    protected function findMakeupDates(Carbon $startDate, int $count, array $classDays, array $holidayRanges): array
    {
        $dates = [];
        $cursor = $startDate->copy()->startOfDay();
        $maxIterations = 3650; // Giới hạn tối đa 10 năm để tránh vòng lặp vô hạn
        $iterations = 0;

        while (count($dates) < $count && $iterations < $maxIterations) {
            $isoWeekday = $cursor->dayOfWeekIso; // 1 (Mon) -> 7 (Sun)
            $erpWeekday = $isoWeekday === 7 ? 8 : $isoWeekday + 1; // 2 (Thứ 2) -> 8 (CN)

            if (in_array($erpWeekday, $classDays, true)) {
                $ts = strtotime($cursor->format('Y-m-d'));
                if (!$this->isTimestampInHolidays($ts, $holidayRanges)) {
                    $dates[] = $cursor->format('Y-m-d');
                }
            }

            $cursor->addDay();
            $iterations++;
        }

        return $dates;
    }

    /**
     * Kiểm tra một timestamp (đầu ngày Y-m-d) có nằm trong khoảng nghỉ lễ nào không.
     *
     * @param int   $timestamp
     * @param array $holidayRanges
     * @return bool
     */
    protected function isTimestampInHolidays(int $timestamp, array $holidayRanges): bool
    {
        foreach ($holidayRanges as $range) {
            if ($timestamp >= $range['start'] && $timestamp <= $range['end']) {
                return true;
            }
        }

        return false;
    }

    /**
     * Đánh lại subject_stt (và subject_id, class_stt nếu lớp có nhiều môn) theo thứ tự class_date tăng dần.
     * Trả về ngày học cuối cùng (Y-m-d) sau khi cập nhật.
     *
     * @param int $classId
     * @return string|null
     */
    protected function reindexClassSchedules(int $classId): ?string
    {
        $schedules = DB::table('schedules')
            ->where('class_id', $classId)
            ->where('status', 1)
            ->orderBy('class_date', 'asc')
            ->orderBy('id', 'asc')
            ->get(['id', 'class_date', 'subject_id', 'subject_stt', 'class_stt']);

        if ($schedules->isEmpty()) {
            return null;
        }

        $subjects = DB::table('subject_has_class')
            ->where('class_id', $classId)
            ->orderBy('stt', 'asc')
            ->get(['subject_id', 'session']);

        if ($subjects->count() > 1) {
            $subjectPlan = [];
            $totalSchedules = $schedules->count();

            while (count($subjectPlan) < $totalSchedules) {
                $addedInCycle = 0;
                foreach ($subjects as $subject) {
                    $sessions = (int) $subject->session;
                    for ($i = 0; $i < $sessions && count($subjectPlan) < $totalSchedules; $i++) {
                        $subjectPlan[] = (int) $subject->subject_id;
                        $addedInCycle++;
                    }
                }
                if ($addedInCycle === 0) {
                    break;
                }
            }

            $prevSubjectId = null;
            $subjectStt = 0;
            $classStt = 0;

            foreach ($schedules as $idx => $schedule) {
                $classStt++;
                $targetSubjectId = isset($subjectPlan[$idx]) ? $subjectPlan[$idx] : $schedule->subject_id;
                if ($prevSubjectId !== $targetSubjectId) {
                    $prevSubjectId = $targetSubjectId;
                    $subjectStt = 0;
                }
                $subjectStt++;

                if (
                    (int) $schedule->subject_id !== (int) $targetSubjectId ||
                    (int) $schedule->subject_stt !== $subjectStt ||
                    (int) $schedule->class_stt !== $classStt
                ) {
                    DB::table('schedules')
                        ->where('id', $schedule->id)
                        ->update([
                            'subject_id'  => $targetSubjectId,
                            'subject_stt' => $subjectStt,
                            'class_stt'   => $classStt,
                        ]);
                }
            }
        } else {
            $stt = 0;
            foreach ($schedules as $schedule) {
                $stt++;
                if ((int) $schedule->subject_stt !== $stt) {
                    DB::table('schedules')
                        ->where('id', $schedule->id)
                        ->update(['subject_stt' => $stt]);
                }
            }
        }

        return $schedules->last()->class_date;
    }
}
