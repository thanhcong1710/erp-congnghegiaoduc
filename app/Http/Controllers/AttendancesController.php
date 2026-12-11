<?php

namespace App\Http\Controllers;

use App\Enums\SystemCode;
use App\User;
use App\Http\Controllers\Controller;
use App\Providers\UtilityServiceProvider as u;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\AttendanceReserve;
use App\Services\ProductGroup;

class AttendancesController extends Controller
{
    /** Tìm học sinh (tên, mã, SĐT phụ huynh) → lớp đang học để mở nhanh điểm danh */
    public function searchStudents(Request $request){
        $kw = trim((string)$request->input('keyword'));
        if (mb_strlen($kw) < 2) return response()->json((object)['status' => 1, 'message' => '', 'data' => []]);
        $like = '%' . addcslashes($kw, '%_\\') . '%';
        $branchIds = $this->branchIds();
        $rows = DB::select("SELECT DISTINCT s.id AS student_id, s.name, s.lms_code, s.gud_mobile1, cl.id AS class_id, cl.cls_name, c.status AS contract_status
            FROM students AS s
            JOIN contracts AS c ON c.student_id = s.id AND c.class_id IS NOT NULL AND c.status > 0
            JOIN classes AS cl ON cl.id = c.class_id AND cl.status = 1
            WHERE cl.branch_id IN ($branchIds) AND (s.name LIKE ? OR s.lms_code LIKE ? OR s.gud_mobile1 LIKE ? OR s.gud_mobile2 LIKE ?
                OR EXISTS (SELECT 1 FROM crm_students AS cs JOIN crm_parents AS cp ON cp.id = cs.parent_id WHERE cs.lms_id = s.id AND (cp.mobile_1 LIKE ? OR cp.name LIKE ?)))
            ORDER BY (c.status = 6) DESC, s.name LIMIT 30", [$like, $like, $like, $like, $like, $like]);
        return response()->json((object)['status' => 1, 'message' => '', 'data' => $rows]);
    }

    /** Học sinh của 1 buổi (lớp + ngày) để điểm danh trên lịch tuần */
    public function sessionStudents(Request $request){
        $classId = (int)$request->input('class_id');
        $date = (string)$request->input('class_date');
        if (!$classId || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return response()->json((object)['status' => 0, 'message' => 'Thiếu lớp / ngày học', 'data' => null]);
        }
        $cls = u::first("SELECT cl.id, cl.cls_name, cl.branch_id, cl.max_students,
                (SELECT name FROM users WHERE id = cl.teacher_id) AS teacher_name,
                (SELECT name FROM products WHERE id = cl.product_id) AS product_name
            FROM classes AS cl WHERE cl.id = $classId AND cl.branch_id IN (" . $this->branchIds() . ")");
        if (!$cls) return response()->json((object)['status' => 0, 'message' => 'Không tìm thấy lớp hoặc bạn không có quyền', 'data' => null]);
        $students = DB::select("SELECT ss.id, ss.student_id, ss.contract_id, ss.note, ss.status,
                IF(ss.status = 2 AND ss.attendance_status = 0, 4, ss.attendance_status) AS attendance_status,
                (SELECT m.to_class_date FROM make_up_sessions AS m WHERE m.schedule_student_id = ss.id AND m.status = 2 ORDER BY m.id DESC LIMIT 1) AS makeup_date,
                s.name, s.lms_code,
                COALESCE(NULLIF((SELECT cp.name FROM crm_students AS cs JOIN crm_parents AS cp ON cp.id = cs.parent_id WHERE cs.lms_id = s.id ORDER BY cs.id DESC LIMIT 1), ''), s.gud_name1) AS parent_name,
                COALESCE(NULLIF((SELECT cp.mobile_1 FROM crm_students AS cs JOIN crm_parents AS cp ON cp.id = cs.parent_id WHERE cs.lms_id = s.id ORDER BY cs.id DESC LIMIT 1), ''), s.gud_mobile1) AS parent_mobile,
                (SELECT c.left_sessions FROM contracts AS c WHERE c.id = ss.contract_id) AS left_sessions
            FROM schedule_has_student AS ss JOIN students AS s ON s.id = ss.student_id
            WHERE ss.class_id = ? AND ss.class_date = ? ORDER BY s.name", [$classId, $date]);
        $sch = u::first("SELECT s.id, s.subject_stt, sj.code FROM schedules AS s LEFT JOIN subjects AS sj ON sj.id = s.subject_id
            WHERE s.class_id = $classId AND s.class_date = '$date' AND s.status = 1 ORDER BY s.id LIMIT 1");
        $makeups = DB::select("SELECT m.id, s.name, s.lms_code, m.status, (SELECT cls_name FROM classes WHERE id = m.from_class_id) AS from_class
            FROM make_up_sessions AS m JOIN students AS s ON s.id = m.student_id WHERE m.to_class_id = ? AND m.to_class_date = ? AND m.status IN (1, 2)", [$classId, $date]);
        return response()->json((object)['status' => 1, 'message' => '', 'data' => [
            'class' => $cls, 'schedule' => $sch, 'students' => $students, 'makeups' => $makeups,
        ]]);
    }

    private function branchIds(){
        return implode(',', array_filter(array_map('intval', explode(',', (string)Auth::user()->getBranchesHasUser())))) ?: '0';
    }

    /** Gắn trạng thái phiếu nhận xét tuần (none/draft/done/sent) + buổi mở phiếu cho từng buổi */
    private function attachReportStatus($classId, $shedules){
        if (!$shedules) return;
        $ready = \Illuminate\Support\Facades\Schema::hasTable('lesson_reports');
        $weeks = [];
        foreach (u::query("SELECT s.id, s.class_date, YEARWEEK(s.class_date, 3) AS yw FROM schedules AS s
                WHERE s.class_id = $classId AND s.status = 1 ORDER BY s.class_date, s.id") as $w) {
            $weeks[$w->yw] = (int)$w->id; // buổi cuối tuần = buổi gắn phiếu
        }
        $reports = [];
        if ($ready && $weeks) {
            foreach (u::query("SELECT lr.schedule_id, lr.status,
                    (SELECT count(*) FROM lesson_report_students AS rs WHERE rs.lesson_report_id = lr.id AND rs.comment IS NOT NULL AND rs.comment <> '') AS commented
                FROM lesson_reports AS lr WHERE lr.schedule_id IN (" . implode(',', array_values($weeks)) . ")") as $r) {
                $reports[(int)$r->schedule_id] = $r;
            }
        }
        foreach ($shedules as $sc) {
            $yw = date('oW', strtotime($sc->class_date));
            $rid = $weeks[$yw] ?? (int)$sc->schedule_id;
            $lr = $reports[$rid] ?? null;
            $sc->report_schedule_id = $rid;
            $sc->report_status = !$lr ? 'none' : ((int)$lr->status === 2 ? 'sent' : ((int)$lr->status === 1 ? 'done' : 'draft'));
            $sc->report_commented = $lr ? (int)$lr->commented : 0;
        }
    }

    public function loadClasses(Request $request){
        $product_id = (int)data_get($request, 'product_id');
        $branch_id = (int)data_get($request, 'branch_id');
        $data= u::query("SELECT id, cls_name FROM classes WHERE status=1 AND product_id=$product_id AND branch_id = $branch_id ");
        return response()->json($data);
    }

    public function loadStudents(Request $request){
        $class_id = (int)data_get($request, 'class_id');
        $date_select = (string)data_get($request, 'date_select');
        // date_select = 'all' → xem toàn bộ các tháng của lớp
        $allMonths = $date_select === 'all';
        if (!$class_id || (!$allMonths && !preg_match('/^\d{4}-\d{2}$/', $date_select))) {
            return response()->json(['class_info' => (object)[], 'students' => [], 'shedules' => [], 'make_up_sessions' => []]);
        }
        $class_info = u::first("SELECT cl.id AS class_id, cl.cls_name, cl.cls_startdate, cl.cls_enddate,
                (SELECT CONCAT(`name`, ' - ', hrm_id) FROM users WHERE id = cl.teacher_id) AS teacher_name,
                (SELECT CONCAT(`name`, ' - ', hrm_id) FROM users WHERE id = cl.cm_id) AS cm_name,
                cl.max_students, cl.class_day,'' AS room_text, '' AS shift_text, '' AS class_day_text,
                (SELECT count(id) FROM contracts WHERE class_id=cl.id AND status=6) AS num_students
            FROM classes AS cl WHERE id = $class_id");
        if (!$class_info) {
            return response()->json(['class_info' => (object)[], 'students' => [], 'shedules' => [], 'make_up_sessions' => []]);
        }
        $rooms = u::query("SELECT DISTINCT r.name FROM `sessions` AS s LEFT JOIN rooms AS r ON r.id=s.room_id WHERE s.status=1 AND s.class_id =".$class_id);
        $shifts = u::query("SELECT DISTINCT sh.name FROM `sessions` AS s LEFT JOIN shifts AS sh ON sh.id=s.shift_id WHERE s.status=1 AND s.class_id =".$class_id);

        $room_text = "";
        foreach($rooms AS $room){
            $room_text.= $room_text ? ", ".$room->name : $room->name;
        }
        $class_info->room_text = $room_text;
        $shift_text = "";
        foreach($shifts AS $shift){
            $shift_text.= $shift_text ? ", ".$shift->name : $shift->name;
        }
        $class_info->shift_text = $shift_text;
        $class_info->class_day_text = u::getClassDayText($class_info->class_day);
        $monthCond = function ($col) use ($allMonths, $date_select) {
            return $allMonths ? '1' : "DATE_FORMAT($col, '%Y-%m') = '$date_select'";
        };
        // Tên + SĐT phụ huynh: ưu tiên hồ sơ PH CRM, thiếu thì lấy trên hồ sơ học sinh
        $students = u::query("SELECT DISTINCT s.lastname, s.name, s.lms_code, s.id AS student_id,
                COALESCE(NULLIF((SELECT cp.name FROM crm_students AS cs JOIN crm_parents AS cp ON cp.id = cs.parent_id WHERE cs.lms_id = s.id ORDER BY cs.id DESC LIMIT 1), ''), s.gud_name1) AS parent_name,
                COALESCE(NULLIF((SELECT cp.mobile_1 FROM crm_students AS cs JOIN crm_parents AS cp ON cp.id = cs.parent_id WHERE cs.lms_id = s.id ORDER BY cs.id DESC LIMIT 1), ''), s.gud_mobile1) AS parent_mobile
            FROM schedule_has_student AS ss LEFT JOIN students AS s ON ss.student_id=s.id
            WHERE {$monthCond('ss.class_date')} AND class_id=$class_id AND s.id IS NOT NULL ORDER BY s.lastname");
        $shedules = u::query("SELECT s.id AS schedule_id, s.class_date, DATE_FORMAT(s.class_date, '%Y_%m_%d') AS date_key, sj.code, s.subject_stt
            FROM schedules AS s LEFT JOIN subjects AS sj ON sj.id=s.subject_id  WHERE s.class_id=$class_id AND {$monthCond('s.class_date')} ORDER BY class_date ");
        $this->attachReportStatus($class_id, $shedules);
        // Lấy toàn bộ điểm danh của lớp trong tháng bằng 1 query (thay vì 1 query cho mỗi học sinh × mỗi buổi)
        // Dữ liệu cũ: status 2 (bảo lưu) mà chưa điểm danh → hiển thị BL
        $rows = u::query("SELECT s.student_id, IF(s.status = 2 AND s.attendance_status = 0, 4, s.attendance_status) AS attendance_status, s.note, s.id, s.status, sj.code AS subject_code, sj.name AS subject_name, s.subject_stt, s.class_date,
                (SELECT cl.cls_name  FROM make_up_sessions AS m LEFT JOIN classes AS cl ON cl.id=m.to_class_id WHERE m.schedule_student_id =s.id ORDER BY m.id DESC LIMIT 1) AS to_class_name,
                (SELECT m.to_class_date  FROM make_up_sessions AS m WHERE m.schedule_student_id =s.id ORDER BY m.id DESC LIMIT 1) AS to_class_date,
                (SELECT m.status FROM make_up_sessions AS m WHERE m.schedule_student_id =s.id ORDER BY m.id DESC LIMIT 1) AS to_class_status
            FROM schedule_has_student AS s LEFT JOIN subjects AS sj ON sj.id=s.subject_id
            WHERE s.class_id = $class_id AND {$monthCond('s.class_date')}
            ORDER BY s.id");
        $map = [];
        foreach ($rows as $row) {
            $key = $row->student_id . '|' . date('Y-m-d', strtotime($row->class_date));
            if (!isset($map[$key])) {
                unset($row->student_id);
                $map[$key] = $row;
            }
        }
        foreach($students AS $k=>$stu){
            $attendances =[];
            foreach($shedules AS $sche){
                $key = $stu->student_id . '|' . date('Y-m-d', strtotime($sche->class_date));
                $attendances[$sche->date_key] = isset($map[$key]) ? $map[$key] : null;
            }
            $students[$k]->attendances = $attendances;
        }
        $make_up_sessions = u::query("SELECT m.id, m.student_id, s.name, s.lms_code,m.to_class_date, m.status 
            FROM make_up_sessions AS m LEFT JOIN students AS s ON s.id=m.student_id WHERE m.to_class_id = $class_id AND {$monthCond('m.to_class_date')} ORDER BY m.to_class_date");
        $data = [
            'class_info' =>$class_info,
            'students' => $students,
            'shedules' => $shedules,
            'make_up_sessions' => $make_up_sessions
        ];
        return response()->json($data);
    }

    public function save(Request $request){
        $id = (int)data_get($request, 'id');
        $attendance_status = (int)data_get($request, 'attendance_status');
        if (!in_array($attendance_status, [0, 1, 2, 3, 4], true)) { // 0: Chưa điểm danh, 1: Đi học, 2: Nghỉ học, 3: Đã học bù, 4: Bảo lưu (BL)
            return response()->json(['status' => 0, 'message' => 'Trạng thái điểm danh không hợp lệ']);
        }
        $makeup_date = null;
        if ($attendance_status === AttendanceReserve::STATUS_MAKEUP) {
            $makeup_date = (string)data_get($request, 'makeup_date');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $makeup_date) || !strtotime($makeup_date)) {
                return response()->json(['status' => 0, 'message' => 'Vui lòng chọn ngày học bù']);
            }
            if ($makeup_date > date('Y-m-d')) {
                return response()->json(['status' => 0, 'message' => 'Ngày học bù không được sau hôm nay']);
            }
        }
        $shs = DB::table('schedule_has_student')->where('id', $id)->first();
        if (!$shs) {
            return response()->json(['status' => 0, 'message' => 'Không tìm thấy buổi học của học sinh']);
        }
        // Buổi chưa diễn ra thì không được điểm danh (cho phép đưa về "chưa điểm danh")
        if ($attendance_status !== 0 && $shs->class_date > date('Y-m-d')) {
            return response()->json(['status' => 0, 'message' => 'Buổi học chưa diễn ra, chưa thể điểm danh']);
        }
        // BL ↔ bản ghi bảo lưu 1 buổi (không tính phí buổi đó); bỏ BL thì xoá bản ghi đã tạo
        list($ok, $message) = AttendanceReserve::save($shs, $attendance_status, data_get($request, 'note'), Auth::user()->id, $makeup_date);
        return response()->json(['status' => $ok ? 1 : 0, 'message' => $message]);
    }

    public function loadReSessions(Request $request, $class_id){
        $class_id = (int)$class_id;
        $data = u::query("SELECT sj.code AS subject_code, sj.name AS subject_name , s.subject_stt, s.id, s.class_date, '' AS session_label
            FROM schedules AS s LEFT JOIN subjects AS sj ON sj.id=s.subject_id 
            WHERE s.status=1 AND s.class_id=$class_id AND s.class_date >= CURRENT_DATE ORDER BY s.class_date LIMIT 8 ");
        foreach ($data AS $k=> $row){
            $data[$k]->session_label = $row->subject_code ." - buổi ". $row->subject_stt ." (".u::formatDateView($row->class_date).")";
        }
        return response()->json($data);
    }

    public function addReSession(Request $request){
        $schedule_has_student_info = u::getObject(array('id'=>data_get($request, 'schedule_student_id')), 'schedule_has_student');
        u::insertSimpleRow(array(
            'student_id' => data_get($request, 'student_id'),
            'schedule_student_id' => data_get($request, 'schedule_student_id'),
            'from_class_id' => data_get($schedule_has_student_info, 'class_id'),
            'from_class_date' => data_get($schedule_has_student_info, 'class_date'),
            'to_class_id' => data_get($request, 'to_class_id'),
            'to_class_date' => data_get($request, 'to_class_date'),
            'status' =>1,
            'created_at' => date('Y-m-d H:i:s'),
            'creator_id' => Auth::user()->id,
        ), 'make_up_sessions');
        u::updateSimpleRow(array('attendance_status'=>2),array('id'=>data_get($request, 'schedule_student_id')), 'schedule_has_student');

        $result = array(
            'status' => 1,
            'message' => 'Đăng ký học bù thành công'
        );
        return response()->json($result);
    }

    public function updateReSession(Request $request){
        $id = (int)data_get($request, 'id');
        $status = (int)data_get($request, 'status');
        if (!in_array($status, [1, 2, 3], true)) {
            return response()->json(['status' => 0, 'message' => 'Trạng thái học bù không hợp lệ']);
        }
        $make_up_session = u::first("SELECT schedule_student_id FROM make_up_sessions WHERE id =".$id);
        u::updateSimpleRow(array(
            'status'=>$status,
            'updated_at' => date('Y-m-d H:i:s'),
            'updator_id' => Auth::user()->id,
        ),array('id'=>$id), 'make_up_sessions');
        u::updateSimpleRow(array(
            'attendance_status'=>$status == 2 ? 3 : 0,
            //'status'=> data_get($request, 'status') == 2 ? 1 : 0,
            'note'=>data_get($request, 'note'),
            'updated_at' => date('Y-m-d H:i:s'),
            'updator_id' => Auth::user()->id,
        ),array('id'=>data_get($make_up_session, 'schedule_student_id')), 'schedule_has_student');
        // $schedule_has_student = u::first("SELECT contract_id FROM schedule_has_student WHERE id =".data_get($make_up_session, 'schedule_student_id'));
        // u::updateDoneSessions(data_get($schedule_has_student, 'contract_id'));
        $result = array(
            'status' => 1,
            'message' => 'Cập nhật thành công'
        );
        return response()->json($result);
    }
}