<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Đồng bộ lịch học của lớp: đánh lại số thứ tự buổi (subject_stt, class_stt)
 * và cập nhật classes.cls_enddate = ngày học cuối cùng, contracts.enrolment_last_date theo lịch thực tế.
 */
class ClassScheduleSyncService
{
    /**
     * Đánh lại STT buổi học + cập nhật ngày kết thúc lớp.
     * Trả về ngày học cuối cùng (Y-m-d) hoặc null nếu lớp không có lịch.
     */
    public function syncClass(int $classId, ?int $actorId = null): ?string
    {
        $lastDate = $this->reindexClassSchedules($classId);
        if ($lastDate) {
            $this->updateClassEndDate($classId, $lastDate, $actorId);
            $this->syncContractLastDates($classId, $actorId);
        }

        return $lastDate;
    }

    /**
     * Cập nhật cls_enddate nếu khác ngày học cuối cùng.
     */
    public function updateClassEndDate(int $classId, string $lastDate, ?int $actorId = null): bool
    {
        return DB::table('classes')
            ->where('id', $classId)
            ->where(function ($query) use ($lastDate) {
                $query->whereNull('cls_enddate')->orWhere('cls_enddate', '<>', $lastDate);
            })
            ->update([
                'cls_enddate' => $lastDate,
                'updated_at'  => date('Y-m-d H:i:s'),
                'updator_id'  => $actorId,
            ]) > 0;
    }

    /**
     * Cập nhật ngày học cuối của các hợp đồng đang học trong lớp. Trả về số hợp đồng thay đổi.
     */
    public function syncContractLastDates(int $classId, ?int $actorId = null): int
    {
        $changes = $this->contractLastDateChanges($classId);
        foreach ($changes as $change) {
            $data = ['enrolment_last_date' => $change['new'], 'updated_at' => date('Y-m-d H:i:s')];
            if ($actorId) {
                $data['updator_id'] = $actorId;
            }
            DB::table('contracts')->where('id', $change['id'])->update($data);
        }

        return count($changes);
    }

    /**
     * Danh sách hợp đồng đang học (status = 6) có enrolment_last_date lệch lịch thực tế: [id, old, new].
     */
    public function contractLastDateChanges(int $classId): array
    {
        $today = date('Y-m-d');
        $dates = DB::table('schedules')->where('class_id', $classId)->where('status', 1)
            ->where('class_date', '>=', $today)->distinct()->orderBy('class_date')->pluck('class_date')->all();
        if (!$dates) {
            return [];
        }

        // Số buổi đã học tính giống u::updateDoneSessions
        $contracts = DB::select("SELECT c.id, c.enrolment_start_date, c.enrolment_last_date,
                c.summary_sessions + IFNULL(c.last_done_sessions, 0) - COUNT(s.id) AS left_sessions,
                MAX(IF(s.class_date = ?, 1, 0)) AS done_today
            FROM contracts c
                LEFT JOIN schedule_has_student s ON s.contract_id = c.id AND s.status = 1
            WHERE c.class_id = ? AND c.status = 6 AND c.enrolment_start_date IS NOT NULL
            GROUP BY c.id, c.enrolment_start_date, c.enrolment_last_date, c.summary_sessions, c.last_done_sessions",
            [$today, $classId]);

        $changes = [];
        foreach ($contracts as $contract) {
            $newDate = $this->findContractLastDate($contract, $dates, $today);
            if ($newDate && $newDate !== $contract->enrolment_last_date) {
                $changes[] = ['id' => $contract->id, 'old' => $contract->enrolment_last_date, 'new' => $newDate];
            }
        }

        return $changes;
    }

    /**
     * Ngày của buổi còn lại cuối cùng theo lịch lớp. Null = giữ nguyên.
     */
    protected function findContractLastDate($contract, array $dates, string $today): ?string
    {
        $left = (int) $contract->left_sessions;
        if ($left <= 0) {
            return null;
        }
        $remaining = array_values(array_filter($dates, function ($date) use ($contract, $today) {
            return $date >= $contract->enrolment_start_date && !($contract->done_today && $date === $today);
        }));
        if (!$remaining) {
            return null;
        }
        if (isset($remaining[$left - 1])) {
            return $remaining[$left - 1];
        }

        // Còn nhiều buổi hơn lịch lớp: học ít nhất đến buổi cuối của lớp
        $classLast = end($remaining);

        return $contract->enrolment_last_date >= $classLast ? null : $classLast;
    }

    /**
     * Đánh lại subject_stt (và subject_id, class_stt nếu lớp có nhiều môn) theo class_date tăng dần.
     * Trả về ngày học cuối cùng (Y-m-d) sau khi cập nhật.
     */
    public function reindexClassSchedules(int $classId): ?string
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
            $this->reindexMultiSubject($schedules, $subjects);
        } else {
            $this->reindexSingleSubject($schedules);
        }

        return $schedules->last()->class_date;
    }

    /**
     * Lớp 1 môn: subject_stt chạy 1..N.
     */
    protected function reindexSingleSubject($schedules): void
    {
        $stt = 0;
        foreach ($schedules as $schedule) {
            $stt++;
            if ((int) $schedule->subject_stt !== $stt) {
                DB::table('schedules')->where('id', $schedule->id)->update(['subject_stt' => $stt]);
            }
        }
    }

    /**
     * Lớp nhiều môn: phân môn theo subject_has_class (lặp vòng), subject_stt reset khi đổi môn.
     */
    protected function reindexMultiSubject($schedules, $subjects): void
    {
        $subjectPlan = $this->buildSubjectPlan($subjects, $schedules->count());
        $prevSubjectId = null;
        $subjectStt = 0;
        $classStt = 0;

        foreach ($schedules as $idx => $schedule) {
            $classStt++;
            $targetSubjectId = $subjectPlan[$idx] ?? (int) $schedule->subject_id;
            if ($prevSubjectId !== $targetSubjectId) {
                $prevSubjectId = $targetSubjectId;
                $subjectStt = 0;
            }
            $subjectStt++;

            if (
                (int) $schedule->subject_id !== $targetSubjectId ||
                (int) $schedule->subject_stt !== $subjectStt ||
                (int) $schedule->class_stt !== $classStt
            ) {
                DB::table('schedules')->where('id', $schedule->id)->update([
                    'subject_id'  => $targetSubjectId,
                    'subject_stt' => $subjectStt,
                    'class_stt'   => $classStt,
                ]);
            }
        }
    }

    /**
     * Danh sách subject_id theo thứ tự buổi, đủ $total phần tử.
     */
    protected function buildSubjectPlan($subjects, int $total): array
    {
        $plan = [];
        while (count($plan) < $total) {
            $addedInCycle = 0;
            foreach ($subjects as $subject) {
                for ($i = 0; $i < (int) $subject->session && count($plan) < $total; $i++) {
                    $plan[] = (int) $subject->subject_id;
                    $addedInCycle++;
                }
            }
            if ($addedInCycle === 0) {
                break;
            }
        }

        return $plan;
    }
}
