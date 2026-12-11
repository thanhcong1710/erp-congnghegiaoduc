<?php

namespace App\Http\Controllers;

use App\Providers\UtilityServiceProvider as u;
use App\Services\LessonReportMedia;
use App\Services\Zalo\ZaloService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Nhận xét & đánh giá theo TUẦN (lớp × tuần thứ 2 → CN) → báo cáo gửi phụ huynh.
 * - 1 phiếu / lớp / tuần, gắn vào BUỔI CUỐI của tuần (lesson_reports.schedule_id). Các buổi khác trong tuần "gộp" vào phiếu đó.
 * - Điểm danh KHÔNG lưu riêng: đọc/ghi trực tiếp schedule_has_student (qua AttendancesController@save) cho từng buổi trong tuần.
 * - Nội dung bài cố định theo lộ trình: lesson_plans (khóa học × tuần thứ N) → tự điền khi phiếu còn trống.
 * - Mỗi học sinh 1 link riêng (lesson_report_students.share_token) → PH chỉ thấy nhận xét của con mình.
 *   Link chung của lớp (lesson_reports.share_token) chỉ hiện nội dung bài học, không có nhận xét từng em.
 */
class LessonReportsController extends Controller
{
    const STATUS_DRAFT = 0;
    const STATUS_DONE = 1;
    const STATUS_SENT = 2;

    /** Role chỉ được thấy buổi mình dạy (giáo viên, trợ giảng) */
    const TEACHER_ONLY_ROLES = [36, 54];

    const ALLOWED_TAGS = '<p><br><strong><b><em><i><u><s><ol><ul><li><h1><h2><h3><h4><blockquote><span><a><sub><sup>';

    private $readyCache = null;

    private function tableReady()
    {
        if ($this->readyCache === null) {
            $this->readyCache = Schema::hasTable('lesson_reports') && Schema::hasTable('lesson_report_students')
                && Schema::hasTable('lesson_plans') && Schema::hasColumn('lesson_reports', 'week_start')
                && Schema::hasColumn('lesson_report_students', 'share_token');
        }
        return $this->readyCache;
    }

    private function notReady()
    {
        return response()->json((object)['status' => 0, 'message' => 'Chưa khởi tạo bảng dữ liệu nhận xét (cần chạy migration lesson reports).', 'data' => null]);
    }

    /** Phạm vi dữ liệu của user hiện tại */
    private function scope()
    {
        $userId = (int)Auth::user()->id;
        $roles = \App\Services\ActiveRole::roleIds($userId);
        $teacherOnly = !empty($roles) && count(array_diff($roles, self::TEACHER_ONLY_ROLES)) === 0;
        $branchIds = implode(',', array_filter(array_map('intval', explode(',', (string)Auth::user()->getBranchesHasUser())))) ?: '0';
        return (object)['user_id' => $userId, 'teacher_only' => $teacherOnly, 'branch_ids' => $branchIds];
    }

    private function scopeCond($scope, $s = 's', $cl = 'cl')
    {
        $cond = " $cl.branch_id IN ({$scope->branch_ids}) ";
        if ($scope->teacher_only) {
            $id = $scope->user_id;
            $cond .= " AND ($s.teacher_id = $id OR $cl.teacher_id = $id OR $cl.ta_id = $id) ";
        }
        return $cond;
    }

    private function validDate($v)
    {
        return is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v);
    }

    private function scheduleCols()
    {
        return "s.id AS schedule_id, s.class_id, s.class_date, s.subject_stt, s.teacher_id AS schedule_teacher_id,
                cl.cls_name, cl.branch_id, cl.product_id, cl.teacher_id AS class_teacher_id, cl.ta_id, cl.cm_id, cl.max_students";
    }

    /** Lấy buổi học (có kiểm tra quyền) */
    private function getSchedule($scheduleId)
    {
        $scheduleId = (int)$scheduleId;
        if (!$scheduleId) return null;
        $scope = $this->scope();
        return u::first("SELECT " . $this->scheduleCols() . "
            FROM schedules AS s JOIN classes AS cl ON cl.id = s.class_id
            WHERE s.id = $scheduleId AND s.status = 1 AND " . $this->scopeCond($scope));
    }

    /* ======================= Tuần học ======================= */

    /** [thứ 2, chủ nhật] của tuần chứa $date */
    private function weekRange($date)
    {
        $ts = strtotime($date);
        $monday = date('Y-m-d', strtotime('-' . ((int)date('N', $ts) - 1) . ' days', $ts));
        return [$monday, date('Y-m-d', strtotime($monday . ' +6 days'))];
    }

    /** Các buổi của lớp trong tuần chứa $date (tăng dần) */
    private function weekSessions($classId, $date)
    {
        list($from, $to) = $this->weekRange($date);
        return DB::select("SELECT id AS schedule_id, class_date, subject_stt FROM schedules
            WHERE class_id = ? AND status = 1 AND class_date BETWEEN ? AND ? ORDER BY class_date, id", [(int)$classId, $from, $to]);
    }

    /** Tuần đã có ít nhất 1 buổi diễn ra (≤ hôm nay) → mới được nhận xét học viên */
    private function weekStarted($sch)
    {
        $week = $this->weekSessions($sch->class_id, $sch->class_date);
        return $week && $week[0]->class_date <= date('Y-m-d');
    }

    /** Tuần thứ mấy của lớp (đếm số tuần có lịch học tính đến tuần này) */
    private function weekNo($classId, $date)
    {
        list(, $to) = $this->weekRange($date);
        $row = DB::selectOne("SELECT COUNT(DISTINCT YEARWEEK(class_date, 3)) AS n FROM schedules WHERE class_id = ? AND status = 1 AND class_date <= ?", [(int)$classId, $to]);
        return $row ? (int)$row->n : 0;
    }

    /**
     * Buổi gắn phiếu của tuần (= buổi cuối tuần). User đã có quyền với 1 buổi của lớp-tuần
     * thì được thao tác phiếu tuần đó (kể cả GV dạy thay buổi đầu tuần).
     */
    private function reportScheduleOf($sch)
    {
        $week = $this->weekSessions($sch->class_id, $sch->class_date);
        $last = end($week);
        if (!$last || (int)$last->schedule_id === (int)$sch->schedule_id) return $sch;
        return u::first("SELECT " . $this->scheduleCols() . " FROM schedules AS s JOIN classes AS cl ON cl.id = s.class_id WHERE s.id = " . (int)$last->schedule_id);
    }

    private function sanitizeHtml($html)
    {
        $html = strip_tags((string)$html, self::ALLOWED_TAGS);
        $html = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);
        $html = preg_replace('/(href|src)\s*=\s*("|\')?\s*(javascript|data|vbscript):[^"\'>\s]*("|\')?/i', '$1="#"', $html);
        return $html;
    }

    private function emptyHtml($html)
    {
        return trim(str_replace('&nbsp;', ' ', strip_tags((string)$html))) === '';
    }

    /* ======================= Bộ lọc ======================= */
    public function filters(Request $request)
    {
        $scope = $this->scope();
        $branches = u::query("SELECT id, name FROM branches WHERE status = 1 AND id IN ({$scope->branch_ids}) ORDER BY name");
        $classCond = " cl.status = 1 AND cl.branch_id IN ({$scope->branch_ids}) ";
        if ($scope->teacher_only) {
            $id = $scope->user_id;
            $classCond .= " AND (cl.teacher_id = $id OR cl.ta_id = $id OR EXISTS (SELECT 1 FROM schedules AS s WHERE s.class_id = cl.id AND s.teacher_id = $id))";
        }
        $groupCol = \App\Services\ProductGroup::enabled() ? "(SELECT group_id FROM products WHERE id = cl.product_id)" : "NULL";
        $classes = u::query("SELECT cl.id, cl.cls_name, cl.branch_id, cl.product_id, cl.teacher_id, $groupCol AS group_id FROM classes AS cl WHERE $classCond ORDER BY cl.cls_name");
        $teachers = [];
        if (!$scope->teacher_only) {
            $teachers = u::query("SELECT DISTINCT u.id, u.name FROM users AS u
                JOIN role_has_user AS ru ON ru.user_id = u.id
                JOIN branch_has_user AS bu ON bu.user_id = u.id
                WHERE u.status = 1 AND ru.role_id IN (36, 37, 54) AND bu.branch_id IN ({$scope->branch_ids}) ORDER BY u.name");
        }
        return response()->json((object)['status' => 1, 'message' => '', 'data' => [
            'branches' => $branches,
            'classes' => $classes,
            'teachers' => $teachers,
            'teacher_only' => $scope->teacher_only,
            'groups' => \App\Services\ProductGroup::groups(),
            'ready' => $this->tableReady(),
        ]]);
    }

    /* ======================= Danh sách buổi (lịch tuần) ======================= */
    public function sessions(Request $request)
    {
        $from = (string)$request->input('from_date');
        $to = (string)$request->input('to_date');
        if (!$this->validDate($from) || !$this->validDate($to) || $from > $to) {
            return response()->json((object)['status' => 0, 'message' => 'Khoảng ngày không hợp lệ', 'data' => []]);
        }
        if ((strtotime($to) - strtotime($from)) / 86400 > 62) {
            return response()->json((object)['status' => 0, 'message' => 'Chỉ xem tối đa 2 tháng mỗi lần', 'data' => []]);
        }
        $scope = $this->scope();
        $cond = " s.status = 1 AND s.class_date BETWEEN '$from' AND '$to' AND " . $this->scopeCond($scope);
        if ($branchId = (int)$request->input('branch_id')) $cond .= " AND cl.branch_id = $branchId ";
        if ($classId = (int)$request->input('class_id')) $cond .= " AND s.class_id = $classId ";
        if ($groupId = (int)$request->input('group_id')) {
            $cond .= " AND cl.product_id IN (" . (implode(',', \App\Services\ProductGroup::productIds($groupId)) ?: '0') . ") ";
        }
        if (!$scope->teacher_only && ($teacherId = (int)$request->input('teacher_id'))) {
            $cond .= " AND (s.teacher_id = $teacherId OR cl.teacher_id = $teacherId OR cl.ta_id = $teacherId) ";
        }

        $rows = u::query("SELECT s.id AS schedule_id, s.class_id, s.class_date, s.subject_stt, cl.cls_name, cl.shift_name, cl.branch_id,
                (SELECT name FROM branches WHERE id = cl.branch_id) AS branch_name,
                (SELECT name FROM users WHERE id = COALESCE(s.teacher_id, cl.teacher_id)) AS teacher_name,
                (SELECT count(DISTINCT ss.student_id) FROM schedule_has_student AS ss WHERE ss.class_id = s.class_id AND ss.class_date = s.class_date) AS total_students,
                (SELECT count(DISTINCT ss.student_id) FROM schedule_has_student AS ss WHERE ss.class_id = s.class_id AND ss.class_date = s.class_date AND ss.attendance_status IN (1, 3)) AS present,
                (SELECT count(DISTINCT ss.student_id) FROM schedule_has_student AS ss WHERE ss.class_id = s.class_id AND ss.class_date = s.class_date AND ss.attendance_status = 0 AND ss.status <> 2) AS pending_attendance,
                (SELECT count(DISTINCT ss.student_id) FROM schedule_has_student AS ss WHERE ss.class_id = s.class_id AND ss.class_date = s.class_date AND ss.attendance_status = 2) AS absent,
                (SELECT count(DISTINCT ss.student_id) FROM schedule_has_student AS ss WHERE ss.class_id = s.class_id AND ss.class_date = s.class_date AND (ss.attendance_status = 4 OR (ss.status = 2 AND ss.attendance_status = 0))) AS reserve,
                (SELECT count(*) FROM make_up_sessions AS m WHERE m.to_class_id = s.class_id AND m.to_class_date = s.class_date AND m.status IN (1, 2)) AS makeup_count,
                (SELECT s2.id FROM schedules AS s2 WHERE s2.class_id = s.class_id AND s2.status = 1 AND YEARWEEK(s2.class_date, 3) = YEARWEEK(s.class_date, 3)
                    ORDER BY s2.class_date DESC, s2.id DESC LIMIT 1) AS report_schedule_id,
                (SELECT count(*) FROM schedules AS s3 WHERE s3.class_id = s.class_id AND s3.status = 1 AND YEARWEEK(s3.class_date, 3) = YEARWEEK(s.class_date, 3)) AS week_session_count
            FROM schedules AS s JOIN classes AS cl ON cl.id = s.class_id
            WHERE $cond ORDER BY s.class_date, cl.cls_name");

        $ready = $this->tableReady();
        $reports = [];
        $reportIds = array_values(array_unique(array_filter(array_map(function ($r) {
            return (int)$r->report_schedule_id;
        }, $rows))));
        if ($ready && $reportIds) {
            foreach (u::query("SELECT lr.schedule_id, lr.id AS report_id, lr.status AS report_status, lr.lesson_title, lr.start_time, lr.end_time,
                    (SELECT count(*) FROM lesson_report_students AS rs WHERE rs.lesson_report_id = lr.id AND rs.comment IS NOT NULL AND rs.comment <> '') AS commented
                FROM lesson_reports AS lr WHERE lr.schedule_id IN (" . implode(',', $reportIds) . ")") as $lr) {
                $reports[(int)$lr->schedule_id] = $lr;
            }
        }
        // Tên các buổi cùng tuần (để hiển thị "gộp vào buổi ...")
        $reportDates = [];
        if ($reportIds) {
            foreach (u::query("SELECT id, class_date FROM schedules WHERE id IN (" . implode(',', $reportIds) . ")") as $x) $reportDates[(int)$x->id] = $x->class_date;
        }

        $this->loadSessionShifts(array_map(function ($r) { return (int)$r->class_id; }, $rows));
        foreach ($rows as $r) {
            $r->total_students = (int)$r->total_students + (int)$r->makeup_count;
            $r->present = (int)$r->present;
            $r->report_schedule_id = (int)$r->report_schedule_id ?: (int)$r->schedule_id;
            $r->is_report_session = $r->report_schedule_id === (int)$r->schedule_id ? 1 : 0;
            $r->week_session_count = (int)$r->week_session_count;
            $r->report_date = $reportDates[$r->report_schedule_id] ?? $r->class_date;
            $lr = $reports[$r->report_schedule_id] ?? null;
            $r->report_id = $lr ? (int)$lr->report_id : null;
            $r->report_status = $lr ? (int)$lr->report_status : null;
            $r->lesson_title = $lr->lesson_title ?? null;
            list($r->start_time, $r->end_time) = $this->resolveClassTime($lr, $r->class_id, $r->shift_name, $r->cls_name, null, $r->class_date);
            unset($r->shift_name);
            $r->commented = $lr ? (int)$lr->commented : 0;
            // ui_status của PHIẾU TUẦN: none / draft / done / sent
            if (!$lr) $r->ui_status = 'none';
            elseif ($r->report_status === self::STATUS_SENT) $r->ui_status = 'sent';
            elseif ($r->report_status === self::STATUS_DONE) $r->ui_status = 'done';
            else $r->ui_status = 'draft';
        }
        return response()->json((object)['status' => 1, 'message' => '', 'data' => $rows, 'ready' => $ready]);
    }

    /* ======================= Chi tiết phiếu tuần ======================= */

    /** Học sinh của cả tuần + điểm danh từng buổi */
    private function weekStudents($classId, $weekSessions)
    {
        $dates = array_map(function ($w) {
            return $w->class_date;
        }, $weekSessions);
        $schByDate = [];
        foreach ($weekSessions as $w) $schByDate[$w->class_date] = (int)$w->schedule_id;
        if (!$dates) return [];
        $in = implode(',', array_fill(0, count($dates), '?'));

        $students = [];
        $own = DB::select("SELECT ss.id AS shs_id, ss.student_id, ss.class_date, IF(ss.status = 2 AND ss.attendance_status = 0, 4, ss.attendance_status) AS attendance_status, ss.note, st.name, st.lms_code, st.aspiration
            FROM schedule_has_student AS ss JOIN students AS st ON st.id = ss.student_id
            WHERE ss.class_id = ? AND ss.class_date IN ($in) ORDER BY ss.id", array_merge([(int)$classId], $dates));
        foreach ($own as $o) {
            $sid = (int)$o->student_id;
            if (!isset($students[$sid])) {
                $students[$sid] = (object)['student_id' => $sid, 'name' => $o->name, 'lms_code' => $o->lms_code, 'aspiration' => $o->aspiration, 'is_makeup' => 1, 'makeup_from' => null, 'attendance' => []];
            }
            $schId = $schByDate[$o->class_date] ?? null;
            if (!$schId || isset($students[$sid]->attendance[$schId])) continue;
            $att = (int)$o->attendance_status;
            $students[$sid]->is_makeup = 0;
            $students[$sid]->attendance[$schId] = (object)[
                'shs_id' => (int)$o->shs_id, 'note' => $o->note, 'is_makeup' => 0,
                'status' => $att === 3 ? 1 : $att, // 3 (đã học bù) coi như đi học
            ];
        }
        $makeups = DB::select("SELECT m.id, m.student_id, m.to_class_date, m.status, st.name, st.lms_code, st.aspiration, cl.cls_name AS from_class
            FROM make_up_sessions AS m JOIN students AS st ON st.id = m.student_id LEFT JOIN classes AS cl ON cl.id = m.from_class_id
            WHERE m.to_class_id = ? AND m.to_class_date IN ($in) AND m.status IN (1, 2) ORDER BY m.id", array_merge([(int)$classId], $dates));
        foreach ($makeups as $m) {
            $sid = (int)$m->student_id;
            if (!isset($students[$sid])) {
                $students[$sid] = (object)['student_id' => $sid, 'name' => $m->name, 'lms_code' => $m->lms_code, 'aspiration' => $m->aspiration, 'is_makeup' => 1, 'makeup_from' => $m->from_class, 'attendance' => []];
            }
            $schId = $schByDate[$m->to_class_date] ?? null;
            if (!$schId || isset($students[$sid]->attendance[$schId])) continue;
            $students[$sid]->attendance[$schId] = (object)[
                'shs_id' => null, 'note' => null, 'is_makeup' => 1, 'makeup_id' => (int)$m->id, 'from_class' => $m->from_class,
                'status' => (int)$m->status === 2 ? 1 : 0,
            ];
            if ($students[$sid]->is_makeup && !$students[$sid]->makeup_from) $students[$sid]->makeup_from = $m->from_class;
        }
        return $students;
    }

    /**
     * @param int|null $onlyStudentId null = cả lớp; >0 = chỉ 1 học sinh (link riêng PH); -1 = không kèm học sinh (link chung lớp)
     */
    private function buildDetail($sch, $forPublic = false, $onlyStudentId = null)
    {
        $classId = (int)$sch->class_id;
        $teacherId = (int)($sch->schedule_teacher_id ?: $sch->class_teacher_id);
        $week = $this->weekSessions($classId, $sch->class_date);
        list($weekStart, $weekEnd) = $this->weekRange($sch->class_date);
        $weekNo = $this->weekNo($classId, $sch->class_date);

        $users = [];
        $ids = array_filter([$teacherId, (int)$sch->ta_id, (int)$sch->cm_id]);
        if ($ids) {
            foreach (u::query("SELECT id, name FROM users WHERE id IN (" . implode(',', $ids) . ")") as $usr) $users[$usr->id] = $usr->name;
        }
        $branch = u::first("SELECT name, address, hotline FROM branches WHERE id = " . (int)$sch->branch_id);
        $totalWeeks = DB::selectOne("SELECT COUNT(DISTINCT YEARWEEK(class_date, 3)) AS n, COUNT(*) AS total FROM schedules WHERE class_id = ? AND status = 1", [$classId]);

        $report = DB::selectOne("SELECT * FROM lesson_reports WHERE schedule_id = ?", [(int)$sch->schedule_id]);
        if (!$report) {
            // Mặc định giờ học lấy từ báo cáo gần nhất của lớp
            $tm = $this->defaultClassTime($classId, $sch->class_date);
            $report = (object)[
                'id' => null, 'lesson_title' => '', 'general_comment' => '', 'homework_deadline' => '',
                'start_time' => $tm[0] ?? '', 'end_time' => $tm[1] ?? '',
                'status' => null, 'share_token' => null, 'sent_at' => null,
            ];
        }

        $saved = [];
        if ($report->id) {
            foreach (DB::select("SELECT student_id, homework_done, homework_score, comment, share_token FROM lesson_report_students WHERE lesson_report_id = ?", [$report->id]) as $row) {
                $saved[$row->student_id] = $row;
            }
        }

        $students = $onlyStudentId === -1 ? [] : $this->weekStudents($classId, $week);
        if ($onlyStudentId > 0) {
            $students = isset($students[$onlyStudentId]) ? [$onlyStudentId => $students[$onlyStudentId]] : [];
        }
        foreach ($students as $sid => $st) {
            $sv = $saved[$sid] ?? null;
            $st->homework_done = $sv && $sv->homework_done !== null ? (int)$sv->homework_done : null;
            $st->homework_score = $sv && $sv->homework_score !== null ? (float)$sv->homework_score : null;
            $st->comment = $sv->comment ?? '';
            // Tổng hợp điểm danh của tuần: 1 có mặt ≥ 1 buổi, 2 vắng tất cả các buổi đã điểm danh, 0 chưa điểm danh
            $present = 0; $absent = 0; $pending = 0;
            foreach ($st->attendance as $a) {
                if ($a->status === 1) $present++; elseif ($a->status === 2) $absent++; elseif ($a->status !== 4) $pending++; // 4 = Bảo lưu
            }
            $st->present_count = $present;
            $st->attendance_status = $present ? 1 : ($absent && !$pending ? 2 : 0);
            if ($forPublic) {
                unset($st->lms_code, $st->aspiration); // mục tiêu gia đình chỉ cho nhân sự nội bộ
                foreach ($st->attendance as $a) unset($a->shs_id, $a->note, $a->makeup_id);
            } else {
                $st->share_token = $sv->share_token ?? null;
            }
            $st->attendance = (object)$st->attendance; // giữ key schedule_id khi encode JSON
        }
        $students = array_values($students);
        usort($students, function ($a, $b) {
            if ($a->is_makeup !== $b->is_makeup) return $a->is_makeup - $b->is_makeup;
            return strcmp((string)$a->name, (string)$b->name);
        });

        $present = 0; $homework = 0;
        foreach ($students as $st) {
            if ($st->attendance_status === 1) $present++;
            if ($st->homework_done === 1) $homework++;
        }

        $session = (object)[
            'schedule_id' => (int)$sch->schedule_id,
            'class_id' => $classId,
            'product_id' => (int)$sch->product_id,
            'cls_name' => $sch->cls_name,
            'class_date' => $sch->class_date,
            'subject_stt' => $sch->subject_stt,
            'week_start' => $weekStart,
            'week_end' => $weekEnd,
            'week_no' => $weekNo,
            'total_weeks' => $totalWeeks ? (int)$totalWeeks->n : 0,
            'total_sessions' => $totalWeeks ? (int)$totalWeeks->total : 0,
            'sessions' => array_map(function ($w) {
                return ['schedule_id' => (int)$w->schedule_id, 'class_date' => $w->class_date, 'subject_stt' => $w->subject_stt];
            }, $week),
            'teacher_name' => $users[$teacherId] ?? '',
            'ta_name' => $users[(int)$sch->ta_id] ?? '',
            'cm_name' => $users[(int)$sch->cm_id] ?? '',
            'branch_name' => $branch->name ?? '',
            'branch_address' => $branch->address ?? '',
            'branch_hotline' => $branch->hotline ?? '',
            'total_students' => count($students),
            'present' => $present,
            'homework_done' => $homework,
        ];

        $reportOut = (object)[
            'id' => $report->id,
            'lesson_title' => $report->lesson_title,
            'start_time' => $report->start_time,
            'end_time' => $report->end_time,
            'general_comment' => $report->general_comment,
            'homework_deadline' => $report->homework_deadline,
            'status' => $report->status === null ? null : (int)$report->status,
        ];
        $reportOut->images = $report->id ? $this->reportImages((int)$report->id) : [];
        if (!$forPublic) {
            $reportOut->share_token = $report->share_token;
            $reportOut->sent_at = $report->sent_at;
        }

        return (object)['session' => $session, 'report' => $reportOut, 'students' => $students];
    }

    public function show(Request $request, $schedule_id)
    {
        if (!$this->tableReady()) return $this->notReady();
        $sch = $this->getSchedule($schedule_id);
        if (!$sch) {
            return response()->json((object)['status' => 0, 'message' => 'Không tìm thấy buổi học hoặc bạn không có quyền', 'data' => null]);
        }
        $reportSch = $this->reportScheduleOf($sch);
        if ((int)$reportSch->schedule_id !== (int)$sch->schedule_id) {
            // Buổi đầu tuần → chuyển sang phiếu tuần (gắn buổi cuối tuần)
            return response()->json((object)['status' => 1, 'message' => '', 'data' => ['redirect_schedule_id' => (int)$reportSch->schedule_id]]);
        }
        $scope = $this->scope();
        $data = $this->buildDetail($sch);
        $data->plan = $this->findPlan($sch->product_id, $data->session->week_no);
        $data->can_edit_plan = !$scope->teacher_only;

        // Điều hướng theo tuần: buổi cuối của tuần trước / tuần sau (trong phạm vi được xem)
        $classId = (int)$sch->class_id;
        list($ws, $we) = $this->weekRange($sch->class_date);
        $teacherCond = $scope->teacher_only
            ? " AND (s.teacher_id = {$scope->user_id} OR cl.teacher_id = {$scope->user_id} OR cl.ta_id = {$scope->user_id})" : "";
        $prev = u::first("SELECT s.id FROM schedules AS s JOIN classes AS cl ON cl.id = s.class_id WHERE s.class_id = $classId AND s.status = 1 AND s.class_date < '$ws' $teacherCond ORDER BY s.class_date DESC, s.id DESC LIMIT 1");
        $next = u::first("SELECT s.id FROM schedules AS s JOIN classes AS cl ON cl.id = s.class_id WHERE s.class_id = $classId AND s.status = 1 AND s.class_date > '$we' $teacherCond ORDER BY s.class_date, s.id LIMIT 1");
        $data->prev_schedule_id = $prev ? (int)$prev->id : null;
        $data->next_schedule_id = $next ? (int)$next->id : null; // buổi đầu tuần sau → show() tự chuyển sang buổi cuối tuần
        return response()->json((object)['status' => 1, 'message' => '', 'data' => $data]);
    }

    /** Tạo (nếu chưa có) và trả về id báo cáo của tuần ($sch = buổi cuối tuần) */
    private function ensureReport($sch)
    {
        $existing = DB::selectOne("SELECT id, status FROM lesson_reports WHERE schedule_id = ?", [(int)$sch->schedule_id]);
        if ($existing) return $existing;
        $now = date('Y-m-d H:i:s');
        list($weekStart) = $this->weekRange($sch->class_date);
        $tm = $this->defaultClassTime((int)$sch->class_id, $sch->class_date);
        DB::insert("INSERT INTO lesson_reports (schedule_id, class_id, branch_id, class_date, week_start, week_no, subject_stt, start_time, end_time, teacher_id, ta_id, cm_id, status, share_token, creator_id, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE id = id", [
            (int)$sch->schedule_id, (int)$sch->class_id, (int)$sch->branch_id, $sch->class_date, $weekStart, $this->weekNo($sch->class_id, $sch->class_date), $sch->subject_stt,
            $tm[0], $tm[1],
            (int)($sch->schedule_teacher_id ?: $sch->class_teacher_id) ?: null, $sch->ta_id ?: null, $sch->cm_id ?: null,
            Str::random(32), Auth::user()->id, $now, $now,
        ]);
        return DB::selectOne("SELECT id, status FROM lesson_reports WHERE schedule_id = ?", [(int)$sch->schedule_id]);
    }

    /** Học sinh hợp lệ của tuần: student_id => [shs, mk] */
    private function validWeekStudents($sch)
    {
        $valid = [];
        foreach ($this->weekStudents($sch->class_id, $this->weekSessions($sch->class_id, $sch->class_date)) as $sid => $st) {
            $shs = null; $mk = null;
            foreach ($st->attendance as $a) {
                if (!$shs && !empty($a->shs_id)) $shs = (int)$a->shs_id;
                if (!$mk && !empty($a->makeup_id)) $mk = (int)$a->makeup_id;
            }
            $valid[$sid] = ['shs' => $shs, 'mk' => $shs ? null : $mk];
        }
        return $valid;
    }

    /* ======================= Lưu (autosave từng phần) ======================= */
    public function save(Request $request)
    {
        if (!$this->tableReady()) return $this->notReady();
        $sch = $this->getSchedule($request->input('schedule_id'));
        if (!$sch) {
            return response()->json((object)['status' => 0, 'message' => 'Không tìm thấy buổi học hoặc bạn không có quyền', 'data' => null]);
        }
        $sch = $this->reportScheduleOf($sch);
        $now = date('Y-m-d H:i:s');
        $userId = Auth::user()->id;

        // Validate học sinh trước khi ghi
        $studentsIn = $request->input('students');
        $rowsToSave = [];
        if (is_array($studentsIn) && count($studentsIn)) {
            if (!$this->weekStarted($sch)) {
                return response()->json((object)['status' => 0, 'message' => 'Tuần học chưa diễn ra buổi nào, chưa thể nhận xét học viên', 'data' => null]);
            }
            $valid = $this->validWeekStudents($sch);
            foreach ($studentsIn as $st) {
                $sid = (int)data_get($st, 'student_id');
                if (!isset($valid[$sid])) {
                    return response()->json((object)['status' => 0, 'message' => 'Học sinh không thuộc lớp trong tuần này', 'data' => null]);
                }
                $score = data_get($st, 'homework_score');
                if ($score === '' || $score === null) {
                    $score = null;
                } else {
                    $score = str_replace(',', '.', (string)$score);
                    if (!is_numeric($score) || $score < 0 || $score > 20) {
                        return response()->json((object)['status' => 0, 'message' => 'Điểm BTVN phải trong khoảng 0 - 20', 'data' => null]);
                    }
                    $score = round((float)$score, 1);
                }
                $hw = data_get($st, 'homework_done');
                $hw = ($hw === null || $hw === '') ? null : ((int)$hw ? 1 : 0);
                $rowsToSave[] = [
                    'student_id' => $sid, 'shs' => $valid[$sid]['shs'], 'mk' => $valid[$sid]['mk'],
                    'hw' => $hw, 'score' => $score, 'comment' => mb_substr(trim((string)data_get($st, 'comment', '')), 0, 5000),
                ];
            }
        }

        $report = $this->ensureReport($sch);
        $reportIn = $request->input('report');
        if (is_array($reportIn)) {
            $update = [];
            if (array_key_exists('lesson_title', $reportIn)) $update['lesson_title'] = mb_substr(trim((string)$reportIn['lesson_title']), 0, 255);
            foreach (['start_time', 'end_time'] as $k) {
                if (array_key_exists($k, $reportIn)) {
                    $v = (string)$reportIn[$k];
                    $update[$k] = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v) ? $v : null;
                }
            }
            if (array_key_exists('general_comment', $reportIn)) {
                $html = $this->sanitizeHtml($reportIn['general_comment']);
                $update['general_comment'] = $this->emptyHtml($html) ? null : $html;
            }
            if (array_key_exists('homework_deadline', $reportIn)) $update['homework_deadline'] = mb_substr(trim((string)$reportIn['homework_deadline']), 0, 255);
            if ($update) {
                $update['updator_id'] = $userId;
                $update['updated_at'] = $now;
                DB::table('lesson_reports')->where('id', $report->id)->update($update);
            }
        }

        foreach ($rowsToSave as $r) {
            DB::insert("INSERT INTO lesson_report_students (lesson_report_id, student_id, schedule_has_student_id, make_up_session_id, is_makeup, homework_done, homework_score, comment, updator_id, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE homework_done = VALUES(homework_done), homework_score = VALUES(homework_score), comment = VALUES(comment),
                    updator_id = VALUES(updator_id), updated_at = VALUES(updated_at)", [
                $report->id, $r['student_id'], $r['shs'], $r['mk'], $r['mk'] ? 1 : 0, $r['hw'], $r['score'], $r['comment'] === '' ? null : $r['comment'],
                $userId, $now, $now,
            ]);
        }
        if ($rowsToSave) {
            DB::update("UPDATE lesson_reports SET updator_id = ?, updated_at = ? WHERE id = ?", [$userId, $now, $report->id]);
        }

        return response()->json((object)['status' => 1, 'message' => 'Đã lưu', 'data' => ['report_id' => (int)$report->id, 'status' => (int)$report->status]]);
    }

    /** Đảm bảo mọi học sinh của tuần có dòng + link riêng; trả về [student_id => token] */
    private function ensureStudentTokens($sch, $reportId)
    {
        $now = date('Y-m-d H:i:s');
        foreach ($this->validWeekStudents($sch) as $sid => $v) {
            DB::insert("INSERT INTO lesson_report_students (lesson_report_id, student_id, schedule_has_student_id, make_up_session_id, is_makeup, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE id = id", [$reportId, $sid, $v['shs'], $v['mk'], $v['mk'] ? 1 : 0, $now, $now]);
        }
        foreach (DB::select("SELECT id FROM lesson_report_students WHERE lesson_report_id = ? AND share_token IS NULL", [$reportId]) as $row) {
            DB::update("UPDATE lesson_report_students SET share_token = ? WHERE id = ?", [Str::random(32), $row->id]);
        }
        $tokens = [];
        foreach (DB::select("SELECT student_id, share_token FROM lesson_report_students WHERE lesson_report_id = ?", [$reportId]) as $row) {
            $tokens[(int)$row->student_id] = $row->share_token;
        }
        return $tokens;
    }

    /* ======================= Trạng thái ======================= */
    public function updateStatus(Request $request)
    {
        if (!$this->tableReady()) return $this->notReady();
        $sch = $this->getSchedule($request->input('schedule_id'));
        if (!$sch) {
            return response()->json((object)['status' => 0, 'message' => 'Không tìm thấy buổi học hoặc bạn không có quyền', 'data' => null]);
        }
        $sch = $this->reportScheduleOf($sch);
        $status = (int)$request->input('status');
        if (!in_array($status, [self::STATUS_DRAFT, self::STATUS_DONE, self::STATUS_SENT], true)) {
            return response()->json((object)['status' => 0, 'message' => 'Trạng thái không hợp lệ', 'data' => null]);
        }
        if ($status >= self::STATUS_DONE && $sch->class_date > date('Y-m-d')) {
            return response()->json((object)['status' => 0, 'message' => 'Chưa học hết các buổi trong tuần, chưa thể hoàn thành phiếu nhận xét', 'data' => null]);
        }
        $report = $this->ensureReport($sch);
        $full = DB::selectOne("SELECT * FROM lesson_reports WHERE id = ?", [$report->id]);
        if ($status >= self::STATUS_DONE && $this->emptyHtml($full->general_comment) && trim((string)$full->lesson_title) === '') {
            return response()->json((object)['status' => 0, 'message' => 'Vui lòng nhập tên bài học hoặc nội dung bài học trước khi hoàn thành', 'data' => null]);
        }
        $update = ['status' => $status, 'updator_id' => Auth::user()->id, 'updated_at' => date('Y-m-d H:i:s')];
        if (!$full->share_token) $update['share_token'] = Str::random(32);
        if ($status === self::STATUS_SENT) {
            $update['sent_at'] = date('Y-m-d H:i:s');
            $update['sent_by'] = Auth::user()->id;
        }
        DB::table('lesson_reports')->where('id', $report->id)->update($update);
        $tokens = $status >= self::STATUS_DONE ? $this->ensureStudentTokens($sch, $report->id) : [];
        $token = $update['share_token'] ?? $full->share_token;
        $messages = [self::STATUS_DRAFT => 'Đã mở lại để chỉnh sửa', self::STATUS_DONE => 'Đã đánh dấu hoàn thành', self::STATUS_SENT => 'Đã đánh dấu gửi phụ huynh'];
        return response()->json((object)['status' => 1, 'message' => $messages[$status], 'data' => ['status' => $status, 'share_token' => $token, 'student_tokens' => (object)$tokens]]);
    }

    public function copySources(Request $request, $schedule_id)
    {
        if (!$this->tableReady()) return $this->notReady();
        $sch = $this->getSchedule($schedule_id);
        if (!$sch) {
            return response()->json((object)['status' => 0, 'message' => 'Không tìm thấy buổi học hoặc bạn không có quyền', 'data' => []]);
        }
        $sch = $this->reportScheduleOf($sch);
        $scope = $this->scope();
        $weekNo = $this->weekNo($sch->class_id, $sch->class_date);
        $rows = u::query("SELECT lr.schedule_id, lr.class_date, lr.week_no, lr.subject_stt, lr.lesson_title, lr.general_comment, lr.homework_deadline, cl.cls_name,
                (lr.class_id = " . (int)$sch->class_id . ") AS same_class
            FROM lesson_reports AS lr JOIN classes AS cl ON cl.id = lr.class_id
            WHERE lr.schedule_id <> " . (int)$sch->schedule_id . " AND lr.general_comment IS NOT NULL
              AND cl.product_id " . ($sch->product_id ? "= " . (int)$sch->product_id : "IS NULL") . "
              AND cl.branch_id IN ({$scope->branch_ids})
              AND lr.class_date >= DATE_SUB(CURRENT_DATE, INTERVAL 180 DAY)
            ORDER BY (lr.week_no = $weekNo) DESC, lr.class_date DESC LIMIT 30");
        return response()->json((object)['status' => 1, 'message' => '', 'data' => $rows]);
    }

    /* ======================= Lộ trình bài học (khóa học × tuần) ======================= */

    private function findPlan($productId, $weekNo)
    {
        if (!(int)$productId || !(int)$weekNo) return null;
        return DB::selectOne("SELECT id, product_id, week_no, lesson_title, content, homework_deadline FROM lesson_plans WHERE product_id = ? AND week_no = ?", [(int)$productId, (int)$weekNo]);
    }

    private function denyPlanEdit()
    {
        return $this->scope()->teacher_only
            ? response()->json((object)['status' => 0, 'message' => 'Bạn không có quyền sửa lộ trình bài học', 'data' => null])
            : null;
    }

    public function planProducts(Request $request)
    {
        if (!$this->tableReady()) return $this->notReady();
        $rows = u::query("SELECT p.id, p.name, (SELECT COUNT(*) FROM lesson_plans AS lp WHERE lp.product_id = p.id) AS plan_count
            FROM products AS p WHERE p.status = 1 ORDER BY p.name");
        return response()->json((object)['status' => 1, 'message' => '', 'data' => $rows, 'can_edit' => !$this->scope()->teacher_only]);
    }

    public function planList(Request $request)
    {
        if (!$this->tableReady()) return $this->notReady();
        $rows = DB::select("SELECT lp.id, lp.product_id, lp.week_no, lp.lesson_title, lp.content, lp.homework_deadline, lp.updated_at,
                (SELECT name FROM users WHERE id = lp.updator_id) AS updator_name
            FROM lesson_plans AS lp WHERE lp.product_id = ? ORDER BY lp.week_no", [(int)$request->input('product_id')]);
        return response()->json((object)['status' => 1, 'message' => '', 'data' => $rows]);
    }

    public function planSave(Request $request)
    {
        if (!$this->tableReady()) return $this->notReady();
        if ($deny = $this->denyPlanEdit()) return $deny;
        $productId = (int)$request->input('product_id');
        $weekNo = (int)$request->input('week_no');
        if (!$productId || !DB::selectOne("SELECT id FROM products WHERE id = ?", [$productId])) {
            return response()->json((object)['status' => 0, 'message' => 'Vui lòng chọn khóa học', 'data' => null]);
        }
        if ($weekNo < 1 || $weekNo > 200) {
            return response()->json((object)['status' => 0, 'message' => 'Tuần phải từ 1 đến 200', 'data' => null]);
        }
        $id = (int)$request->input('id');
        $dup = DB::selectOne("SELECT id FROM lesson_plans WHERE product_id = ? AND week_no = ? AND id <> ?", [$productId, $weekNo, $id]);
        if ($dup && $id) {
            return response()->json((object)['status' => 0, 'message' => "Tuần $weekNo đã có nội dung", 'data' => null]);
        }
        if ($dup) $id = (int)$dup->id; // lưu từ phiếu nhận xét → ghi đè nội dung tuần đã có
        $html = $this->sanitizeHtml($request->input('content'));
        $data = [
            'product_id' => $productId,
            'week_no' => $weekNo,
            'lesson_title' => mb_substr(trim((string)$request->input('lesson_title')), 0, 255) ?: null,
            'content' => $this->emptyHtml($html) ? null : $html,
            'homework_deadline' => mb_substr(trim((string)$request->input('homework_deadline')), 0, 255) ?: null,
            'updator_id' => Auth::user()->id,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if (!$data['lesson_title'] && !$data['content']) {
            return response()->json((object)['status' => 0, 'message' => 'Vui lòng nhập tên bài học hoặc nội dung', 'data' => null]);
        }
        if ($id) {
            DB::table('lesson_plans')->where('id', $id)->update($data);
        } else {
            $data['creator_id'] = Auth::user()->id;
            $data['created_at'] = $data['updated_at'];
            $id = DB::table('lesson_plans')->insertGetId($data);
        }
        return response()->json((object)['status' => 1, 'message' => "Đã lưu nội dung tuần $weekNo", 'data' => ['id' => $id]]);
    }

    public function planDelete(Request $request)
    {
        if (!$this->tableReady()) return $this->notReady();
        if ($deny = $this->denyPlanEdit()) return $deny;
        DB::delete("DELETE FROM lesson_plans WHERE id = ?", [(int)$request->input('id')]);
        return response()->json((object)['status' => 1, 'message' => 'Đã xóa', 'data' => null]);
    }

    /* ======================= Thời khoá biểu giáo viên (Dashboard → tab Giáo viên) ======================= */

    /**
     * Lịch dạy theo tuần của 1 giáo viên. Phân loại buổi:
     *  main = lớp được phân công dạy chính, substitute = dạy thay lớp của GV khác, ta = trợ giảng,
     *  replaced = lớp của mình nhưng buổi này GV khác dạy thay, holiday = trùng lịch học nhưng nghỉ lễ/tết.
     */
    public function teacherTimetable(Request $request)
    {
        $from = (string)$request->input('from_date');
        $to = (string)$request->input('to_date');
        if (!$this->validDate($from) || !$this->validDate($to) || $from > $to || (strtotime($to) - strtotime($from)) / 86400 > 31) {
            return response()->json((object)['status' => 0, 'message' => 'Khoảng ngày không hợp lệ (tối đa 1 tháng)', 'data' => null]);
        }
        $scope = $this->scope();
        $tid = $scope->teacher_only ? $scope->user_id : ((int)$request->input('teacher_id') ?: $scope->user_id);

        $teachers = [];
        if (!$scope->teacher_only) {
            $teachers = u::query("SELECT DISTINCT u.id, u.name FROM users AS u
                JOIN role_has_user AS ru ON ru.user_id = u.id
                JOIN branch_has_user AS bu ON bu.user_id = u.id
                WHERE u.status = 1 AND ru.role_id IN (36, 37, 54) AND bu.branch_id IN ({$scope->branch_ids}) ORDER BY u.name");
        }
        $teacher = DB::selectOne("SELECT id, name, hrm_id FROM users WHERE id = ?", [$tid]);

        $rows = DB::select("SELECT s.id AS schedule_id, s.class_id, s.class_date, s.subject_stt, s.teacher_id AS schedule_teacher_id,
                cl.cls_name, cl.shift_name, cl.branch_id, cl.teacher_id AS class_teacher_id, cl.ta_id,
                (SELECT name FROM branches WHERE id = cl.branch_id) AS branch_name,
                (SELECT name FROM products WHERE id = cl.product_id) AS product_name,
                (SELECT name FROM users WHERE id = COALESCE(NULLIF(s.teacher_id, 0), cl.teacher_id)) AS teacher_name,
                (SELECT count(DISTINCT ss.student_id) FROM schedule_has_student AS ss WHERE ss.class_id = s.class_id AND ss.class_date = s.class_date) AS total_students,
                (SELECT count(DISTINCT ss.student_id) FROM schedule_has_student AS ss WHERE ss.class_id = s.class_id AND ss.class_date = s.class_date AND ss.attendance_status IN (1, 3)) AS present,
                (SELECT count(DISTINCT ss.student_id) FROM schedule_has_student AS ss WHERE ss.class_id = s.class_id AND ss.class_date = s.class_date AND ss.attendance_status = 0 AND ss.status <> 2) AS pending_attendance,
                (SELECT count(DISTINCT c.student_id) FROM contracts AS c WHERE c.class_id = s.class_id AND c.type = 1 AND c.status = 6
                    AND (c.enrolment_start_date IS NULL OR c.enrolment_start_date <= s.class_date) AND (c.enrolment_last_date IS NULL OR c.enrolment_last_date >= s.class_date)) AS expected_students,
                (SELECT s2.id FROM schedules AS s2 WHERE s2.class_id = s.class_id AND s2.status = 1 AND YEARWEEK(s2.class_date, 3) = YEARWEEK(s.class_date, 3)
                    ORDER BY s2.class_date DESC, s2.id DESC LIMIT 1) AS report_schedule_id
            FROM schedules AS s JOIN classes AS cl ON cl.id = s.class_id
            WHERE s.status = 1 AND s.class_date BETWEEN ? AND ? AND cl.branch_id IN ({$scope->branch_ids})
              AND (s.teacher_id = ? OR cl.teacher_id = ? OR cl.ta_id = ?)
            ORDER BY s.class_date, cl.cls_name", [$from, $to, $tid, $tid, $tid]);

        // Trạng thái phiếu nhận xét tuần + giờ học (lấy theo phiếu gần nhất của lớp)
        $reports = []; $times = []; $weekTimes = [];
        if ($rows && $this->tableReady()) {
            $rids = implode(',', array_unique(array_map(function ($r) { return (int)$r->report_schedule_id; }, $rows)));
            foreach (u::query("SELECT schedule_id, status, start_time, end_time FROM lesson_reports WHERE schedule_id IN ($rids)") as $lr) {
                $reports[(int)$lr->schedule_id] = (int)$lr->status;
                if ($lr->start_time) $weekTimes[(int)$lr->schedule_id] = $lr;
            }
            $cids = implode(',', array_unique(array_map(function ($r) { return (int)$r->class_id; }, $rows)));
            foreach (u::query("SELECT lr.class_id, lr.start_time, lr.end_time FROM lesson_reports AS lr
                    JOIN (SELECT class_id, MAX(class_date) AS d FROM lesson_reports WHERE class_id IN ($cids) AND start_time IS NOT NULL GROUP BY class_id) AS x
                      ON x.class_id = lr.class_id AND x.d = lr.class_date") as $t) $times[(int)$t->class_id] = $t;
        }

        $this->loadSessionShifts(array_map(function ($r) { return (int)$r->class_id; }, $rows));
        $items = [];
        $scheduledDates = [];
        foreach ($rows as $r) {
            $schTeacher = (int)$r->schedule_teacher_id;
            $clsTeacher = (int)$r->class_teacher_id;
            if ($schTeacher === $tid && $clsTeacher !== $tid) $type = 'substitute';
            elseif ($clsTeacher === $tid && $schTeacher && $schTeacher !== $tid) $type = 'replaced';
            elseif ($clsTeacher === $tid || $schTeacher === $tid) $type = 'main';
            else $type = 'ta';
            $scheduledDates[$r->class_id . '|' . $r->class_date] = true;
            $rs = (int)$r->report_schedule_id ?: (int)$r->schedule_id;
            $st = $reports[$rs] ?? null;
            $tm = $this->resolveClassTime($weekTimes[$rs] ?? null, $r->class_id, $r->shift_name, $r->cls_name, $times[(int)$r->class_id] ?? null, $r->class_date);
            $items[] = [
                'type' => $type,
                'schedule_id' => (int)$r->schedule_id,
                'report_schedule_id' => $rs,
                'is_report_session' => $rs === (int)$r->schedule_id ? 1 : 0,
                'class_id' => (int)$r->class_id,
                'class_date' => $r->class_date,
                'subject_stt' => $r->subject_stt,
                'cls_name' => $r->cls_name,
                'branch_name' => $r->branch_name,
                'product_name' => $r->product_name,
                'teacher_name' => $r->teacher_name,
                'start_time' => $tm[0],
                'end_time' => $tm[1],
                'total_students' => (int)$r->total_students,
                'present' => (int)$r->present,
                'pending_attendance' => (int)$r->pending_attendance,
                // Chưa sinh danh sách điểm danh (schedule_has_student) → hiển thị sĩ số dự kiến theo hợp đồng đang học
                'expected_students' => (int)$r->expected_students,
                'roster_missing' => (int)$r->total_students === 0 && (int)$r->expected_students > 0 ? 1 : 0,
                'report_status' => $st === null ? 'none' : ($st === self::STATUS_SENT ? 'sent' : ($st === self::STATUS_DONE ? 'done' : 'draft')),
            ];
        }

        // Buổi nghỉ lễ/tết: ngày trùng lịch cố định của lớp (classes.class_day: 2 = T2 … 8 = CN) nhưng không có buổi học
        $classes = DB::select("SELECT cl.id, cl.cls_name, cl.shift_name, cl.branch_id, cl.product_id, cl.class_day, (SELECT name FROM branches WHERE id = cl.branch_id) AS branch_name
            FROM classes AS cl WHERE cl.status = 1 AND cl.branch_id IN ({$scope->branch_ids}) AND (cl.teacher_id = ? OR cl.ta_id = ?)
              AND (cl.cls_startdate IS NULL OR cl.cls_startdate <= ?) AND (cl.cls_enddate IS NULL OR cl.cls_enddate >= ?)", [$tid, $tid, $to, $from]);
        $holidays = DB::select("SELECT name, start_date, end_date, products, branch_id FROM public_holiday WHERE status > 0 AND start_date <= ? AND end_date >= ?", [$to, $from]);
        $this->loadSessionShifts(array_map(function ($c) { return (int)$c->id; }, $classes));
        $inList = function ($csv, $id) {
            return in_array((string)$id, array_map('trim', explode(',', (string)$csv)), true);
        };
        if ($holidays) {
            foreach ($classes as $c) {
                $days = array_filter(array_map('intval', explode(',', (string)$c->class_day)));
                for ($d = strtotime($from); $d <= strtotime($to); $d += 86400) {
                    $date = date('Y-m-d', $d);
                    if (!in_array((int)date('N', $d) + 1, $days, true) || isset($scheduledDates[$c->id . '|' . $date])) continue;
                    foreach ($holidays as $h) {
                        if ($date < $h->start_date || $date > $h->end_date || !$inList($h->branch_id, $c->branch_id)) continue;
                        if ($h->products && $c->product_id && !$inList($h->products, $c->product_id)) continue;
                        $tm = $this->resolveClassTime(null, $c->id, $c->shift_name, $c->cls_name, $times[(int)$c->id] ?? null, $date);
                        $items[] = ['type' => 'holiday', 'class_id' => (int)$c->id, 'class_date' => $date, 'cls_name' => $c->cls_name,
                            'branch_name' => $c->branch_name, 'holiday_name' => $h->name, 'start_time' => $tm[0], 'end_time' => $tm[1]];
                        break;
                    }
                }
            }
        }

        $summary = ['main' => 0, 'substitute' => 0, 'ta' => 0, 'replaced' => 0, 'holiday' => 0, 'pending_attendance' => 0, 'report_todo' => 0];
        $today = date('Y-m-d');
        foreach ($items as $it) {
            $summary[$it['type']]++;
            if ($it['type'] === 'holiday' || $it['type'] === 'replaced' || $it['class_date'] > $today) continue;
            if ($it['pending_attendance'] > 0) $summary['pending_attendance']++;
            if ($it['is_report_session'] && in_array($it['report_status'], ['none', 'draft'], true)) $summary['report_todo']++;
        }

        return response()->json((object)['status' => 1, 'message' => '', 'data' => [
            'teacher' => $teacher,
            'teacher_only' => $scope->teacher_only,
            'teachers' => $teachers,
            'items' => $items,
            'summary' => $summary,
        ]]);
    }

    /**
     * Giờ học của 1 buổi cho TKB giáo viên. Ưu tiên: giờ trên phiếu nhận xét của tuần → ca ghi trong classes.shift_name
     * → giờ ghi trong tên lớp → giờ phiếu gần nhất của lớp. Trả [start, end] dạng HH:MM (null nếu không xác định được).
     */
    private function resolveClassTime($weekReport, $classId, $shiftName, $clsName, $classLatest, $date)
    {
        $fmt = function ($t) { return $t ? substr((string)$t, 0, 5) : null; };
        if ($weekReport && !empty($weekReport->start_time)) return [$fmt($weekReport->start_time), $fmt($weekReport->end_time)];
        $dow = (int)date('N', strtotime($date)) + 1; // 2 = T2 … 8 = CN (giống classes.class_day)
        // Ca học khai báo khi tạo lớp (sessions.shift_id theo từng thứ → shifts)
        $sh = $this->sessionShifts[(int)$classId][$dow] ?? (isset($this->sessionShifts[(int)$classId]) ? reset($this->sessionShifts[(int)$classId]) : null);
        if ($sh) return [$fmt($sh->start_time), $fmt($sh->end_time)];
        foreach ([$shiftName, $clsName] as $text) {
            $t = $this->parseClassTime($text, $dow);
            if ($t) return $t;
        }
        if ($classLatest && $classLatest->start_time) return [$fmt($classLatest->start_time), $fmt($classLatest->end_time)];
        return [null, null];
    }

    /** Cache ca học theo lớp: [class_id][class_day] => {start_time, end_time} */
    private $sessionShifts = [];

    private function loadSessionShifts(array $classIds)
    {
        $ids = array_values(array_diff(array_unique(array_filter(array_map('intval', $classIds))), array_keys($this->sessionShifts)));
        if (!$ids) return;
        foreach ($ids as $id) $this->sessionShifts[$id] = [];
        foreach (DB::select("SELECT se.class_id, se.class_day, sh.start_time, sh.end_time FROM sessions AS se
                JOIN shifts AS sh ON sh.id = se.shift_id
                WHERE se.status = 1 AND sh.start_time IS NOT NULL AND se.class_id IN (" . implode(',', $ids) . ")") as $x) {
            $this->sessionShifts[(int)$x->class_id][(int)$x->class_day] = $x;
        }
        foreach ($ids as $id) if (!$this->sessionShifts[$id]) unset($this->sessionShifts[$id]);
    }

    /** Giờ mặc định cho phiếu nhận xét mới: ca học của lớp → giờ phiếu gần nhất */
    private function defaultClassTime($classId, $date)
    {
        $cl = DB::selectOne("SELECT shift_name, cls_name FROM classes WHERE id = ?", [(int)$classId]);
        $last = DB::selectOne("SELECT start_time, end_time FROM lesson_reports WHERE class_id = ? AND class_date < ? AND start_time IS NOT NULL ORDER BY class_date DESC LIMIT 1", [(int)$classId, $date]);
        $this->loadSessionShifts([(int)$classId]);
        return $this->resolveClassTime(null, $classId, $cl->shift_name ?? '', $cl->cls_name ?? '', $last, $date);
    }

    /**
     * Tách khung giờ từ text tự do, vd "17h30-19h00, thứ 3-5", "8h30-10h00 thứ7, 10h00-11h30, CN", "TTH 19h-20h30 4-6".
     * Nhiều khung giờ → chọn khung có thứ trùng $dow (thứ ghi ngay sau khung giờ), không có thì lấy khung đầu.
     */
    private function parseClassTime($text, $dow)
    {
        $text = (string)$text;
        if ($text === '' || !preg_match_all('/(\d{1,2})\s*[h:]\s*(\d{2})?\s*[-–—]\s*(\d{1,2})\s*[h:]\s*(\d{2})?/iu', $text, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            return null;
        }
        $ranges = [];
        foreach ($m as $i => $g) {
            $sh = (int)$g[1][0]; $sm = isset($g[2]) && $g[2][0] !== '' ? (int)$g[2][0] : 0;
            $eh = (int)$g[3][0]; $em = isset($g[4]) && $g[4][0] !== '' ? (int)$g[4][0] : 0;
            if ($sh > 23 || $eh > 23 || $sm > 59 || $em > 59 || $eh * 60 + $em <= $sh * 60 + $sm) continue;
            $from = $g[0][1] + strlen($g[0][0]);
            $seg = substr($text, $from, (isset($m[$i + 1]) ? $m[$i + 1][0][1] : strlen($text)) - $from);
            $seg = preg_replace('/\(.*?\)|\d{1,2}\/\d{1,2}(\/\d{2,4})?/u', ' ', $seg); // bỏ ngày khai giảng
            $days = [];
            if (preg_match_all('/(?:thứ|thu|t)\s*([2-7])(?:\s*(?:-|,|&|và)\s*(?:thứ|t)?\s*([2-7]))?/iu', $seg, $dm, PREG_SET_ORDER)) {
                foreach ($dm as $d) { $days[] = (int)$d[1]; if (!empty($d[2])) $days[] = (int)$d[2]; }
            }
            if (preg_match('/(^|[^\p{L}])cn([^\p{L}]|$)|chủ\s*nhật/iu', $seg)) $days[] = 8;
            $ranges[] = [sprintf('%02d:%02d', $sh, $sm), sprintf('%02d:%02d', $eh, $em), $days];
        }
        if (!$ranges) return null;
        if (count($ranges) > 1) {
            foreach ($ranges as $r) if (in_array($dow, $r[2], true)) return [$r[0], $r[1]];
            foreach ($ranges as $r) if (!$r[2]) return [$r[0], $r[1]];
        }
        return [$ranges[0][0], $ranges[0][1]];
    }

    /* ======================= Gửi phụ huynh qua Zalo OA (chỉ khi đã cấu hình Zalo) ======================= */

    /** Danh sách học sinh tuần + tài khoản Zalo đã liên kết + trạng thái gửi của phiếu này */
    public function zaloRecipients(Request $request, $schedule_id)
    {
        if (!$this->tableReady()) return $this->notReady();
        if (!ZaloService::enabled()) return response()->json((object)['status' => 0, 'message' => 'Chưa cấu hình Zalo OA', 'data' => null]);
        $sch = $this->getSchedule($schedule_id);
        if (!$sch) return response()->json((object)['status' => 0, 'message' => 'Không tìm thấy buổi học hoặc bạn không có quyền', 'data' => null]);
        $sch = $this->reportScheduleOf($sch);
        $report = DB::selectOne("SELECT id, status FROM lesson_reports WHERE schedule_id = ?", [(int)$sch->schedule_id]);
        $logs = [];
        if ($report) {
            foreach (DB::select("SELECT student_id, channel, status, error, created_at FROM zalo_messages
                WHERE ref_type = 'lesson_report' AND ref_id = ? ORDER BY id", [(int)$report->id]) as $l) {
                $sid = (int)$l->student_id;
                // Ưu tiên lần gửi thành công gần nhất
                if (!isset($logs[$sid]) || (int)$l->status === 1 || (int)$logs[$sid]->status !== 1) $logs[$sid] = $l;
            }
        }
        $rows = [];
        foreach ($this->weekStudents($sch->class_id, $this->weekSessions($sch->class_id, $sch->class_date)) as $sid => $st) {
            $sp = ZaloService::studentParent($sid);
            $rows[] = [
                'student_id' => (int)$sid,
                'name' => $st->name,
                'parent_id' => $sp ? $sp->parent_id : null,
                'phone' => $sp && $sp->phone ? ZaloService::maskPhone($sp->phone) : null,
                'followers' => array_map(function ($f) {
                    return ['id' => (int)$f->id, 'display_name' => $f->display_name, 'avatar' => $f->avatar];
                }, ZaloService::followersOfStudent($sid)),
                'last' => $logs[$sid] ?? null,
            ];
        }
        usort($rows, function ($a, $b) { return strcmp((string)$a['name'], (string)$b['name']); });
        $role = ZaloService::memberRole(Auth::user()->id);
        return response()->json((object)['status' => 1, 'message' => '', 'data' => [
            'connected' => ZaloService::connected(),
            'can_send' => ZaloService::connected() && $role > 0,
            'role' => $role,
            'zns' => (bool)ZaloService::setting('zns_lesson_report_template_id'),
            'oa' => ZaloService::oaInfo(),
            'report_status' => $report ? (int)$report->status : null,
            'students' => $rows,
        ]]);
    }

    /** Gửi link nhận xét riêng từng học sinh qua OA (tin tư vấn); không gửi được → ZNS (nếu cấu hình) */
    public function zaloSend(Request $request)
    {
        if (!$this->tableReady()) return $this->notReady();
        if (!ZaloService::connected()) return response()->json((object)['status' => 0, 'message' => 'Chưa liên kết Zalo OA', 'data' => null]);
        $userId = (int)Auth::user()->id;
        if (!ZaloService::memberRole($userId)) {
            return response()->json((object)['status' => 0, 'message' => 'Bạn chưa được phân quyền gửi tin Zalo OA – liên hệ quản trị OA', 'data' => null]);
        }
        $sch = $this->getSchedule($request->input('schedule_id'));
        if (!$sch) return response()->json((object)['status' => 0, 'message' => 'Không tìm thấy buổi học hoặc bạn không có quyền', 'data' => null]);
        $sch = $this->reportScheduleOf($sch);
        $report = DB::selectOne("SELECT * FROM lesson_reports WHERE schedule_id = ?", [(int)$sch->schedule_id]);
        if (!$report || (int)$report->status < self::STATUS_DONE) {
            return response()->json((object)['status' => 0, 'message' => 'Vui lòng đánh dấu hoàn thành phiếu trước khi gửi phụ huynh', 'data' => null]);
        }
        $tokens = $this->ensureStudentTokens($sch, $report->id);
        $detail = $this->buildDetail($sch);
        $s = $detail->session;
        $only = array_filter(array_map('intval', (array)$request->input('student_ids', [])));
        $resend = (bool)$request->input('resend');
        $host = rtrim($request->getSchemeAndHttpHost(), '/');
        $tpl = ZaloService::setting('lesson_report_message', ZaloService::DEFAULT_LESSON_MESSAGE);
        $znsTpl = ZaloService::setting('zns_lesson_report_template_id');
        $znsParams = ZaloService::setting('zns_lesson_report_params');
        $sentBefore = [];
        foreach (DB::select("SELECT DISTINCT student_id FROM zalo_messages WHERE ref_type = 'lesson_report' AND ref_id = ? AND status = 1", [(int)$report->id]) as $r) {
            $sentBefore[(int)$r->student_id] = true;
        }

        $results = [];
        $ok = 0;
        foreach ($detail->students as $st) {
            $sid = (int)$st->student_id;
            if ($only && !in_array($sid, $only, true)) continue;
            if (!$resend && isset($sentBefore[$sid])) {
                $results[] = ['student_id' => $sid, 'name' => $st->name, 'status' => 'skipped', 'message' => 'Đã gửi trước đó'];
                continue;
            }
            $token = $tokens[$sid] ?? null;
            if (!$token) {
                $results[] = ['student_id' => $sid, 'name' => $st->name, 'status' => 'failed', 'message' => 'Chưa có link riêng'];
                continue;
            }
            $sp = ZaloService::studentParent($sid);
            $vars = [
                'student_name' => $st->name, 'parent_name' => $sp ? $sp->parent_name : '', 'class_name' => $s->cls_name,
                'week_no' => $s->week_no, 'lesson_title' => $detail->report->lesson_title,
                'date_range' => date('d/m', strtotime($s->week_start)) . ' – ' . date('d/m/Y', strtotime($s->week_end)),
                'report_url' => $host . '/pages/lesson-report/' . $token, 'report_token' => $token,
                'branch_name' => $s->branch_name, 'oa_name' => ZaloService::setting('oa_name', ''),
            ];
            $meta = ['ref_type' => 'lesson_report', 'ref_id' => (int)$report->id, 'student_id' => $sid, 'sent_by' => $userId];
            $sent = false;
            $errors = [];
            foreach (ZaloService::followersOfStudent($sid) as $f) {
                $r = ZaloService::sendText($f, ZaloService::render($tpl, $vars), $meta);
                if ($r['ok']) {
                    $sent = true;
                    if (!$f->owner_user_id) DB::update("UPDATE zalo_followers SET owner_user_id = ? WHERE id = ? AND owner_user_id IS NULL", [$userId, $f->id]);
                } else {
                    $errors[] = $r['message'];
                }
            }
            $channel = $sent ? 'oa' : null;
            if (!$sent && $znsTpl && $sp && $sp->phone) {
                $r = ZaloService::sendZns($sp->phone, $znsTpl, ZaloService::znsParams($znsParams, $vars), $meta);
                if ($r['ok']) { $sent = true; $channel = 'zns'; } else $errors[] = 'ZNS: ' . $r['message'];
            }
            if ($sent) $ok++;
            $results[] = [
                'student_id' => $sid, 'name' => $st->name, 'status' => $sent ? 'sent' : ($errors ? 'failed' : 'no_recipient'), 'channel' => $channel,
                'message' => $sent ? '' : ($errors ? implode('; ', array_unique($errors)) : 'Phụ huynh chưa liên kết Zalo OA' . ($znsTpl ? ' và không có SĐT' : '')),
            ];
        }
        if ($ok && (int)$report->status < self::STATUS_SENT) {
            DB::table('lesson_reports')->where('id', $report->id)->update(['status' => self::STATUS_SENT, 'sent_at' => date('Y-m-d H:i:s'), 'sent_by' => $userId, 'updated_at' => date('Y-m-d H:i:s')]);
        }
        $failed = count(array_filter($results, function ($r) { return $r['status'] !== 'sent' && $r['status'] !== 'skipped'; }));
        return response()->json((object)['status' => 1, 'message' => "Đã gửi $ok phụ huynh qua Zalo" . ($failed ? " · $failed chưa gửi được" : ''), 'data' => [
            'sent' => $ok, 'failed' => $failed, 'results' => $results, 'report_status' => $ok ? self::STATUS_SENT : (int)$report->status,
        ]]);
    }

    /* ======================= Ảnh buổi học ======================= */
    const IMAGE_MAX_PER_REPORT = 40;
    const IMAGE_MAX_UPLOAD_BYTES = 15728640; // 15MB / ảnh gốc (trình duyệt đã nén trước khi gửi)
    const IMAGE_MAX_SIDE = 1600;            // cạnh dài tối đa sau khi nén
    const IMAGE_JPEG_QUALITY = 78;
    const VIDEO_MAX_PER_REPORT = 10;
    const VIDEO_MAX_BYTES = 524288000;      // 500MB / video gốc (server nén lại sau khi tải)
    const VIDEO_CHUNK_MAX = 1992294;        // ~1.9MB / phần (dưới upload_max_filesize 2M)
    const VIDEO_CHUNK_MIN = 524288;         // phần tối thiểu 512KB (giới hạn số phần)
    const VIDEO_EXTS = ['mp4', 'mov', 'm4v', 'webm', '3gp', 'avi', 'mkv'];

    private $imagesReadyCache = null;

    private function imagesReady()
    {
        if ($this->imagesReadyCache === null) {
            $this->imagesReadyCache = Schema::hasTable('lesson_report_images');
        }
        return $this->imagesReadyCache;
    }

    /** Ảnh / video của phiếu tuần (theo buổi, thứ tự tải lên) */
    private function reportImages($reportId)
    {
        if (!$this->imagesReady() || !$reportId) return [];
        $video = LessonReportMedia::videoReady();
        $cols = $video ? ", media_type, poster, duration, processing" : "";
        return array_map(function ($r) use ($video) {
            return $this->imageOut($r, $video);
        }, DB::select("SELECT id, path, schedule_id, width, height $cols FROM lesson_report_images
            WHERE lesson_report_id = ? AND status = 1 ORDER BY sort, id", [(int)$reportId]));
    }

    private function imageOut($r, $video = true)
    {
        return [
            'id' => (int)$r->id, 'url' => $r->path, 'schedule_id' => $r->schedule_id ? (int)$r->schedule_id : null,
            'width' => $r->width ? (int)$r->width : null, 'height' => $r->height ? (int)$r->height : null,
            'type' => $video && ($r->media_type ?? '') === 'video' ? 'video' : 'image',
            'poster' => $video ? ($r->poster ?? null) : null,
            'duration' => $video && isset($r->duration) ? (int)$r->duration : null,
            'processing' => $video && !empty($r->processing),
        ];
    }

    /** Kiểm tra quyền + buổi + số lượng; trả về [sch, reportId, photoScheduleId, countRow] hoặc response lỗi */
    private function prepareMediaUpload(Request $request)
    {
        if (!$this->tableReady()) return $this->notReady();
        if (!$this->imagesReady()) {
            return response()->json((object)['status' => 0, 'message' => 'Chưa khởi tạo bảng ảnh buổi học (cần chạy migration lesson_report_images).', 'data' => null]);
        }
        $sch = $this->getSchedule($request->input('schedule_id'));
        if (!$sch) {
            return response()->json((object)['status' => 0, 'message' => 'Không tìm thấy buổi học hoặc bạn không có quyền', 'data' => null]);
        }
        $sch = $this->reportScheduleOf($sch);
        // Buổi trong tuần mà ảnh/video thuộc về (mặc định: buổi gắn phiếu)
        $photoScheduleId = (int)$request->input('photo_schedule_id');
        $weekIds = array_map(function ($w) { return (int)$w->schedule_id; }, $this->weekSessions($sch->class_id, $sch->class_date));
        if (!in_array($photoScheduleId, $weekIds, true)) $photoScheduleId = (int)$sch->schedule_id;
        return [$sch, $photoScheduleId];
    }

    private function mediaCount($reportId)
    {
        $video = LessonReportMedia::videoReady() ? "SUM(media_type = 'video')" : "0";
        return DB::selectOne("SELECT COUNT(*) AS n, $video AS videos, COALESCE(MAX(sort), 0) AS mx
            FROM lesson_report_images WHERE lesson_report_id = ? AND status = 1", [(int)$reportId]);
    }

    /**
     * Tải VIDEO theo từng phần (≤ 1.9MB/phần để không vượt upload_max_filesize). Phần cuối → ghép file,
     * kiểm tra bằng ffprobe (nếu có), lưu bản ghi. Không nén video, giữ nguyên file gốc.
     * Tham số: schedule_id, photo_schedule_id, upload_id, index (0..total-1), total, size (tổng byte), filename, chunk (file)
     */
    public function uploadVideoChunk(Request $request)
    {
        if (!LessonReportMedia::videoReady()) {
            return response()->json((object)['status' => 0, 'message' => 'Chưa hỗ trợ video (cần chạy migration 2026_12_04_000003).', 'data' => null]);
        }
        $prep = $this->prepareMediaUpload($request);
        if (!is_array($prep)) return $prep;
        list($sch, $photoScheduleId) = $prep;

        $uploadId = (string)$request->input('upload_id');
        $index = (int)$request->input('index');
        $total = (int)$request->input('total');
        $size = (int)$request->input('size');
        $ext = strtolower(pathinfo((string)$request->input('filename'), PATHINFO_EXTENSION));
        if (!preg_match('/^[A-Za-z0-9]{16,40}$/', $uploadId) || $total < 1 || $index < 0 || $index >= $total) {
            return response()->json((object)['status' => 0, 'message' => 'Dữ liệu tải lên không hợp lệ', 'data' => null]);
        }
        if (!in_array($ext, self::VIDEO_EXTS, true)) {
            return response()->json((object)['status' => 0, 'message' => 'Chỉ hỗ trợ video MP4, MOV, M4V, WEBM, 3GP, AVI, MKV', 'data' => null]);
        }
        if ($size > self::VIDEO_MAX_BYTES || $total > ceil(self::VIDEO_MAX_BYTES / self::VIDEO_CHUNK_MIN) + 1) {
            return response()->json((object)['status' => 0, 'message' => 'Video vượt quá ' . round(self::VIDEO_MAX_BYTES / 1048576) . 'MB', 'data' => null]);
        }
        $chunk = $request->file('chunk');
        if (!$chunk || !$chunk->isValid() || $chunk->getSize() > self::VIDEO_CHUNK_MAX) {
            return response()->json((object)['status' => 0, 'message' => 'Không nhận được phần dữ liệu video', 'data' => null]);
        }

        // Phần đầu: kiểm tra giới hạn số lượng trước khi nhận tiếp
        $report = $this->ensureReport($sch);
        $reportId = (int)$report->id;
        if ($index === 0) {
            $cnt = $this->mediaCount($reportId);
            if ((int)$cnt->n >= self::IMAGE_MAX_PER_REPORT) {
                return response()->json((object)['status' => 0, 'message' => 'Mỗi phiếu tuần tối đa ' . self::IMAGE_MAX_PER_REPORT . ' ảnh/video', 'data' => null]);
            }
            if ((int)$cnt->videos >= self::VIDEO_MAX_PER_REPORT) {
                return response()->json((object)['status' => 0, 'message' => 'Mỗi phiếu tuần tối đa ' . self::VIDEO_MAX_PER_REPORT . ' video', 'data' => null]);
            }
        }

        if ($index === 0) {
            // Dọn các lượt tải dở dang quá 1 ngày
            foreach (glob(storage_path('app/lesson_report_chunks/*'), GLOB_ONLYDIR) ?: [] as $old) {
                if (filemtime($old) < time() - 86400) $this->cleanDir($old);
            }
        }
        $tmpDir = storage_path('app/lesson_report_chunks/' . Auth::user()->id . '_' . $uploadId);
        if (!is_dir($tmpDir) && !@mkdir($tmpDir, 0775, true) && !is_dir($tmpDir)) {
            return response()->json((object)['status' => 0, 'message' => 'Không tạo được thư mục tạm', 'data' => null]);
        }
        $chunk->move($tmpDir, sprintf('%05d.part', $index));
        $parts = glob($tmpDir . '/*.part');
        if (count($parts) < $total) {
            return response()->json((object)['status' => 1, 'message' => '', 'data' => ['done' => false, 'received' => count($parts)]]);
        }

        // Đủ phần → ghép file
        $dir = 'static/upload/lesson-reports/' . date('Ym');
        $abs = public_path($dir);
        if (!is_dir($abs) && !@mkdir($abs, 0775, true) && !is_dir($abs)) {
            return response()->json((object)['status' => 0, 'message' => 'Không tạo được thư mục lưu video', 'data' => null]);
        }
        $name = $reportId . '_' . Str::random(16) . '_src.' . $ext;
        $target = $abs . '/' . $name;
        $out = fopen($target, 'wb');
        for ($i = 0; $i < $total; $i++) {
            $part = sprintf('%s/%05d.part', $tmpDir, $i);
            if (!is_file($part)) { fclose($out); @unlink($target); $this->cleanDir($tmpDir); return response()->json((object)['status' => 0, 'message' => 'Thiếu dữ liệu video, vui lòng tải lại', 'data' => null]); }
            $in = fopen($part, 'rb');
            stream_copy_to_stream($in, $out);
            fclose($in);
        }
        fclose($out);
        $this->cleanDir($tmpDir);

        $bytes = filesize($target);
        if ($bytes > self::VIDEO_MAX_BYTES) {
            @unlink($target);
            return response()->json((object)['status' => 0, 'message' => 'Video vượt quá dung lượng cho phép', 'data' => null]);
        }
        $info = null;
        if (LessonReportMedia::bin('ffprobe')) {
            $info = LessonReportMedia::probe($target);
            if (!$info) {
                @unlink($target);
                return response()->json((object)['status' => 0, 'message' => 'File không phải video hợp lệ', 'data' => null]);
            }
        }
        // Ảnh bìa + kích thước do trình duyệt gửi kèm phần cuối (dùng khi server không có ffmpeg)
        $posterPath = null;
        $posterFile = $request->file('poster');
        if ($posterFile && $posterFile->isValid() && $posterFile->getSize() <= 2097152) {
            $pi = @getimagesize($posterFile->getRealPath());
            if ($pi && in_array($pi[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
                $posterName = preg_replace('/_src\.[^.]+$/', '', $name) . '_poster.' . ($pi[2] === IMAGETYPE_PNG ? 'png' : ($pi[2] === IMAGETYPE_WEBP ? 'webp' : 'jpg'));
                if (@copy($posterFile->getRealPath(), $abs . '/' . $posterName)) $posterPath = '/' . $dir . '/' . $posterName;
            }
        }
        if (!$info) {
            $cw = (int)$request->input('width'); $ch = (int)$request->input('height'); $cd = (int)round((float)$request->input('duration'));
            if ($cw > 0 && $ch > 0) $info = [$cw, $ch, $cd > 0 ? $cd : null];
        }
        // Trình duyệt không tạo được ảnh bìa → server cắt 1 khung hình (nếu có ffmpeg)
        if (!$posterPath) {
            $posterName = preg_replace('/_src\.[^.]+$/', '', $name) . '_poster.jpg';
            if (LessonReportMedia::makePoster($target, $abs . '/' . $posterName)) $posterPath = '/' . $dir . '/' . $posterName;
        }
        $cnt = $this->mediaCount($reportId);
        $now = date('Y-m-d H:i:s');
        $transcode = false; // Không nén video (giữ file gốc) – theo yêu cầu, tránh tốn CPU server
        $row = (object)[
            'path' => '/' . $dir . '/' . $name, 'schedule_id' => $photoScheduleId, 'media_type' => 'video', 'poster' => $posterPath,
            'width' => $info ? $info[0] : null, 'height' => $info ? $info[1] : null, 'duration' => $info ? $info[2] : null,
            'processing' => $transcode ? 1 : 0,
        ];
        $row->id = DB::table('lesson_report_images')->insertGetId([
            'lesson_report_id' => $reportId, 'schedule_id' => $photoScheduleId, 'media_type' => 'video', 'path' => $row->path, 'poster' => $posterPath,
            'width' => $row->width, 'height' => $row->height, 'duration' => $row->duration, 'size' => $bytes,
            'processing' => $row->processing, 'sort' => (int)$cnt->mx + 1,
            'creator_id' => Auth::user()->id, 'status' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
        if ($transcode) LessonReportMedia::dispatch($row->id);
        return response()->json((object)['status' => 1, 'message' => $transcode ? 'Đã tải video, đang nén...' : 'Đã tải video', 'data' => [
            'done' => true, 'report_id' => $reportId, 'image' => $this->imageOut($row),
        ]]);
    }

    /** Trạng thái các video đang nén (FE hỏi lại định kỳ) */
    public function mediaStatus(Request $request)
    {
        if (!LessonReportMedia::videoReady()) return response()->json((object)['status' => 1, 'message' => '', 'data' => []]);
        $ids = array_values(array_filter(array_map('intval', (array)$request->input('ids', []))));
        if (!$ids) return response()->json((object)['status' => 1, 'message' => '', 'data' => []]);
        $rows = DB::select("SELECT i.id, i.path, i.schedule_id, i.width, i.height, i.media_type, i.poster, i.duration, i.processing, r.schedule_id AS report_schedule_id
            FROM lesson_report_images AS i JOIN lesson_reports AS r ON r.id = i.lesson_report_id
            WHERE i.id IN (" . implode(',', array_slice($ids, 0, 50)) . ") AND i.status = 1");
        $out = [];
        $allowed = [];
        foreach ($rows as $r) {
            if (!isset($allowed[$r->report_schedule_id])) $allowed[$r->report_schedule_id] = (bool)$this->getSchedule($r->report_schedule_id);
            if ($allowed[$r->report_schedule_id]) $out[] = $this->imageOut($r);
        }
        return response()->json((object)['status' => 1, 'message' => '', 'data' => $out]);
    }

    private function cleanDir($dir)
    {
        foreach (glob($dir . '/*') ?: [] as $f) @unlink($f);
        @rmdir($dir);
    }

    /**
     * Nén ảnh phía server: thu về cạnh dài IMAGE_MAX_SIDE, lưu JPEG chất lượng IMAGE_JPEG_QUALITY.
     * Server không có GD/JPEG → giữ nguyên file (trình duyệt đã nén). Trả về [binary, ext, width, height].
     */
    private function optimizeImage($tmpPath, $type, $w, $h)
    {
        $extOf = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];
        $original = [file_get_contents($tmpPath), $extOf[$type] ?? 'jpg', $w, $h];
        if (!function_exists('imagecreatetruecolor') || !(imagetypes() & IMG_JPG)) return $original;
        $readers = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'];
        $reader = $readers[$type] ?? null;
        if (!$reader || !function_exists($reader)) return $original;
        $src = @$reader($tmpPath);
        if (!$src) return $original;
        $scale = min(1, self::IMAGE_MAX_SIDE / max($w, $h));
        $nw = max(1, (int)round($w * $scale));
        $nh = max(1, (int)round($h * $scale));
        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255)); // nền trắng cho ảnh PNG trong suốt
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imageinterlace($dst, true);
        ob_start();
        imagejpeg($dst, null, self::IMAGE_JPEG_QUALITY);
        $bin = ob_get_clean();
        imagedestroy($src);
        imagedestroy($dst);
        // Ảnh gốc đã nhỏ hơn bản nén lại (trình duyệt nén tốt hơn) → giữ ảnh gốc
        if ($scale >= 1 && $type === IMAGETYPE_JPEG && strlen($bin) >= strlen($original[0])) return $original;
        return [$bin, 'jpg', $nw, $nh];
    }

    public function uploadImage(Request $request)
    {
        $prep = $this->prepareMediaUpload($request);
        if (!is_array($prep)) return $prep;
        list($sch, $photoScheduleId) = $prep;
        $file = $request->file('image');
        if (!$file || !$file->isValid()) {
            return response()->json((object)['status' => 0, 'message' => 'Không nhận được file ảnh (có thể ảnh quá lớn)', 'data' => null]);
        }
        if ($file->getSize() > self::IMAGE_MAX_UPLOAD_BYTES) {
            return response()->json((object)['status' => 0, 'message' => 'Ảnh vượt quá 15MB', 'data' => null]);
        }
        $info = @getimagesize($file->getRealPath());
        $allowed = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF];
        if (!$info || !in_array($info[2], $allowed, true)) {
            return response()->json((object)['status' => 0, 'message' => 'Chỉ hỗ trợ ảnh JPG, PNG, WEBP, GIF', 'data' => null]);
        }

        $report = $this->ensureReport($sch);
        $reportId = (int)$report->id;
        $count = $this->mediaCount($reportId);
        if ($count && (int)$count->n >= self::IMAGE_MAX_PER_REPORT) {
            return response()->json((object)['status' => 0, 'message' => 'Mỗi phiếu tuần tối đa ' . self::IMAGE_MAX_PER_REPORT . ' ảnh/video', 'data' => null]);
        }

        list($bin, $ext, $w, $h) = $this->optimizeImage($file->getRealPath(), $info[2], (int)$info[0], (int)$info[1]);
        $dir = 'static/upload/lesson-reports/' . date('Ym');
        $abs = public_path($dir);
        if (!is_dir($abs) && !@mkdir($abs, 0775, true) && !is_dir($abs)) {
            return response()->json((object)['status' => 0, 'message' => 'Không tạo được thư mục lưu ảnh', 'data' => null]);
        }
        $name = $reportId . '_' . Str::random(16) . '.' . $ext;
        if (@file_put_contents($abs . '/' . $name, $bin) === false) {
            return response()->json((object)['status' => 0, 'message' => 'Không lưu được ảnh', 'data' => null]);
        }
        $now = date('Y-m-d H:i:s');
        $path = '/' . $dir . '/' . $name;
        $id = DB::table('lesson_report_images')->insertGetId([
            'lesson_report_id' => $reportId, 'schedule_id' => $photoScheduleId, 'path' => $path,
            'width' => $w, 'height' => $h, 'size' => strlen($bin), 'sort' => ($count ? (int)$count->mx : 0) + 1,
            'creator_id' => Auth::user()->id, 'status' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
        return response()->json((object)['status' => 1, 'message' => 'Đã tải ảnh lên', 'data' => [
            'report_id' => $reportId,
            'image' => $this->imageOut((object)['id' => $id, 'path' => $path, 'schedule_id' => $photoScheduleId, 'width' => $w, 'height' => $h], false),
        ]]);
    }

    public function deleteImage(Request $request)
    {
        if (!$this->tableReady() || !$this->imagesReady()) return $this->notReady();
        $posterCol = LessonReportMedia::videoReady() ? "i.poster" : "NULL AS poster";
        $img = DB::selectOne("SELECT i.id, i.path, $posterCol, r.schedule_id FROM lesson_report_images AS i
            JOIN lesson_reports AS r ON r.id = i.lesson_report_id WHERE i.id = ? AND i.status = 1", [(int)$request->input('id')]);
        if (!$img || !$this->getSchedule($img->schedule_id)) {
            return response()->json((object)['status' => 0, 'message' => 'Không tìm thấy ảnh hoặc bạn không có quyền', 'data' => null]);
        }
        DB::update("UPDATE lesson_report_images SET status = 0, updated_at = ? WHERE id = ?", [date('Y-m-d H:i:s'), (int)$img->id]);
        // Xoá file để giải phóng dung lượng (chỉ trong thư mục ảnh buổi học)
        LessonReportMedia::deleteFiles($img);
        return response()->json((object)['status' => 1, 'message' => 'Đã xoá ảnh', 'data' => null]);
    }

    /* ======================= Bản public cho phụ huynh ======================= */
    public function publicReport(Request $request, $token)
    {
        if (!$this->tableReady() || !preg_match('/^[A-Za-z0-9]{32}$/', (string)$token)) {
            return response()->json((object)['status' => 0, 'message' => 'Không tìm thấy báo cáo', 'data' => null]);
        }
        // Ưu tiên link riêng của học sinh; link chung của lớp chỉ hiển thị nội dung bài học
        $onlyStudent = -1;
        $lr = null;
        $own = DB::selectOne("SELECT lesson_report_id, student_id FROM lesson_report_students WHERE share_token = ?", [$token]);
        if ($own) {
            $lr = DB::selectOne("SELECT schedule_id, status FROM lesson_reports WHERE id = ?", [(int)$own->lesson_report_id]);
            $onlyStudent = (int)$own->student_id;
        } else {
            $lr = DB::selectOne("SELECT schedule_id, status FROM lesson_reports WHERE share_token = ?", [$token]);
        }
        if (!$lr) {
            return response()->json((object)['status' => 0, 'message' => 'Không tìm thấy báo cáo', 'data' => null]);
        }
        if ((int)$lr->status < self::STATUS_DONE) {
            return response()->json((object)['status' => 0, 'message' => 'Báo cáo đang được giáo viên hoàn thiện, vui lòng quay lại sau.', 'data' => null]);
        }
        $sch = u::first("SELECT " . $this->scheduleCols() . " FROM schedules AS s JOIN classes AS cl ON cl.id = s.class_id WHERE s.id = " . (int)$lr->schedule_id);
        if (!$sch) {
            return response()->json((object)['status' => 0, 'message' => 'Không tìm thấy báo cáo', 'data' => null]);
        }
        $data = $this->buildDetail($sch, true, $onlyStudent);
        $data->view = $onlyStudent > 0 ? 'student' : 'class';
        if ($onlyStudent > 0) {
            // Không lộ sĩ số / thống kê của cả lớp trên link riêng
            unset($data->session->total_students, $data->session->present, $data->session->homework_done);
        }
        return response()->json((object)['status' => 1, 'message' => '', 'data' => $data]);
    }
}
