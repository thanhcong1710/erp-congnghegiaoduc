<?php

namespace App\Http\Controllers;

use App\Enums\SystemCode;
use App\Models\LogStudents;
use App\Providers\UtilityServiceProvider as u;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ExtraSessionsController extends Controller
{
    const STATUS_ATTENDED = 1; // Đi học
    const STATUS_ABSENT = 2;   // Nghỉ

    private function enabled()
    {
        return Schema::hasTable('lms_extra_sessions');
    }

    private function userBranchIds()
    {
        $ids = array_values(array_filter(array_map('intval', explode(',', (string)Auth::user()->getBranchesHasUser()))));
        return $ids ?: [0];
    }

    /** Danh sách + thống kê các buổi bổ túc tặng (không tính phí) */
    public function list(Request $request)
    {
        if (!$this->enabled()) {
            return response()->json((object)[
                'status' => 1,
                'message' => 'Chưa khởi tạo bảng lms_extra_sessions (chưa chạy migration)',
                'data' => [
                    'list' => [],
                    'paging' => ['cpage' => 1, 'limit' => 20, 'total' => 0, 'lpage' => 1],
                    'summary' => ['total' => 0, 'attended' => 0, 'absent' => 0, 'unique_students' => 0],
                    'migration_ready' => false,
                ],
            ]);
        }

        $allowedBranches = $this->userBranchIds();
        $branchId = (int)$request->input('branch_id', 0);
        if ($branchId > 0) {
            $filterBranches = in_array($branchId, $allowedBranches, true) ? [$branchId] : [0];
        } else {
            $filterBranches = $allowedBranches;
        }

        $branchPlaceholders = implode(',', array_fill(0, count($filterBranches), '?'));
        $where = ["e.branch_id IN ($branchPlaceholders)"];
        $bindings = $filterBranches;

        $studentId = (int)$request->input('student_id', 0);
        if ($studentId > 0) {
            $where[] = 'e.student_id = ?';
            $bindings[] = $studentId;
        }

        $teacherId = (int)$request->input('teacher_id', 0);
        if ($teacherId > 0) {
            $where[] = 'e.teacher_id = ?';
            $bindings[] = $teacherId;
        }

        $attStatus = $request->input('attendance_status');
        if ($attStatus !== null && $attStatus !== '' && in_array((int)$attStatus, [1, 2], true)) {
            $where[] = 'e.attendance_status = ?';
            $bindings[] = (int)$attStatus;
        }

        $fromDate = trim((string)$request->input('from_date', ''));
        if ($fromDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
            $where[] = 'e.session_date >= ?';
            $bindings[] = $fromDate;
        }

        $toDate = trim((string)$request->input('to_date', ''));
        if ($toDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
            $where[] = 'e.session_date <= ?';
            $bindings[] = $toDate;
        }

        $keyword = trim((string)$request->input('keyword', ''));
        if ($keyword !== '') {
            $like = '%' . addcslashes($keyword, '%_\\') . '%';
            $where[] = '(s.name LIKE ? OR s.lms_code LIKE ? OR s.gud_mobile1 LIKE ? OR e.note LIKE ?)';
            array_push($bindings, $like, $like, $like, $like);
        }

        $whereSql = implode(' AND ', $where);
        $fromSql = "FROM lms_extra_sessions AS e
            LEFT JOIN students AS s ON s.id = e.student_id
            LEFT JOIN branches AS b ON b.id = e.branch_id
            LEFT JOIN users AS t ON t.id = e.teacher_id";

        $summaryRow = DB::selectOne("SELECT
                COUNT(e.id) AS total,
                SUM(CASE WHEN e.attendance_status = 1 THEN 1 ELSE 0 END) AS attended,
                SUM(CASE WHEN e.attendance_status = 2 THEN 1 ELSE 0 END) AS absent,
                COUNT(DISTINCT CASE WHEN e.attendance_status = 1 THEN e.student_id ELSE NULL END) AS unique_students
            $fromSql WHERE $whereSql", $bindings);

        $pagination = (object)$request->input('pagination', []);
        $page = max(1, (int)data_get($pagination, 'cpage', 1));
        $limit = (int)data_get($pagination, 'limit', 20);
        if ($limit <= 0 || $limit > 200) {
            $limit = 20;
        }
        $offset = ($page - 1) * $limit;
        $total = (int)data_get($summaryRow, 'total', 0);

        $list = DB::select("SELECT e.*,
                s.name AS student_name, s.lms_code,
                COALESCE(NULLIF((SELECT cp.mobile_1 FROM crm_students AS cs JOIN crm_parents AS cp ON cp.id = cs.parent_id WHERE cs.lms_id = s.id ORDER BY cs.id DESC LIMIT 1), ''), s.gud_mobile1) AS parent_mobile,
                b.name AS branch_name,
                t.name AS teacher_name, t.hrm_id AS teacher_hrm_id,
                (SELECT CONCAT(u2.name, ' - ', u2.hrm_id) FROM users AS u2 WHERE u2.id = e.creator_id) AS creator_name,
                (SELECT COUNT(e2.id) FROM lms_extra_sessions AS e2 WHERE e2.student_id = e.student_id AND e2.attendance_status = 1) AS student_total_attended
            $fromSql
            WHERE $whereSql
            ORDER BY e.session_date DESC, e.id DESC
            LIMIT $offset, $limit", $bindings);

        $paged = u::makingPagination($list, $total, $page, $limit);
        return response()->json((object)[
            'status' => 1,
            'message' => 'ok',
            'data' => [
                'list' => $paged->list,
                'paging' => $paged->paging,
                'summary' => [
                    'total' => $total,
                    'attended' => (int)data_get($summaryRow, 'attended', 0),
                    'absent' => (int)data_get($summaryRow, 'absent', 0),
                    'unique_students' => (int)data_get($summaryRow, 'unique_students', 0),
                ],
                'migration_ready' => true,
            ],
        ]);
    }

    /** Tìm học sinh trong cơ sở user (không yêu cầu đã xếp lớp) */
    public function searchStudents(Request $request)
    {
        $kw = trim((string)$request->input('keyword', ''));
        if (mb_strlen($kw) < 2) {
            return response()->json((object)['status' => 1, 'message' => '', 'data' => []]);
        }

        $branches = $this->userBranchIds();
        $branchPlaceholders = implode(',', array_fill(0, count($branches), '?'));
        $like = '%' . addcslashes($kw, '%_\\') . '%';

        $countSelect = $this->enabled()
            ? "(SELECT COUNT(e.id) FROM lms_extra_sessions AS e WHERE e.student_id = s.id AND e.attendance_status = 1) AS total_extra_attended"
            : "0 AS total_extra_attended";

        $bindings = array_merge($branches, $branches, [$like, $like, $like, $like, $like, $like]);
        $rows = DB::select("SELECT DISTINCT s.id, s.name, s.lms_code,
                COALESCE(NULLIF(s.branch_id, 0), (SELECT tsu.branch_id FROM term_student_user AS tsu WHERE tsu.student_id = s.id ORDER BY tsu.id DESC LIMIT 1)) AS branch_id,
                (SELECT b.name FROM branches AS b WHERE b.id = COALESCE(NULLIF(s.branch_id, 0), (SELECT tsu.branch_id FROM term_student_user AS tsu WHERE tsu.student_id = s.id ORDER BY tsu.id DESC LIMIT 1)) LIMIT 1) AS branch_name,
                COALESCE(NULLIF((SELECT cp.mobile_1 FROM crm_students AS cs JOIN crm_parents AS cp ON cp.id = cs.parent_id WHERE cs.lms_id = s.id ORDER BY cs.id DESC LIMIT 1), ''), s.gud_mobile1) AS parent_mobile,
                $countSelect
            FROM students AS s
            WHERE (s.branch_id IN ($branchPlaceholders)
                OR EXISTS (SELECT 1 FROM term_student_user AS tsu WHERE tsu.student_id = s.id AND tsu.branch_id IN ($branchPlaceholders)))
              AND (s.name LIKE ? OR s.lms_code LIKE ? OR s.gud_mobile1 LIKE ? OR s.gud_mobile2 LIKE ?
                OR EXISTS (SELECT 1 FROM crm_students AS cs JOIN crm_parents AS cp ON cp.id = cs.parent_id
                    WHERE cs.lms_id = s.id AND (cp.mobile_1 LIKE ? OR cp.name LIKE ?)))
            ORDER BY s.id DESC
            LIMIT 25", $bindings);

        return response()->json((object)['status' => 1, 'message' => 'ok', 'data' => $rows]);
    }

    /** Danh sách giáo viên / trợ giảng thuộc cơ sở user */
    public function teachers(Request $request)
    {
        $branches = $this->userBranchIds();
        $branchPlaceholders = implode(',', array_fill(0, count($branches), '?'));
        $teacherRoles = [SystemCode::ROLE_TEACHER, SystemCode::ROLE_TEACHER_LEADER, SystemCode::ROLE_TA];
        $rolePlaceholders = implode(',', array_fill(0, count($teacherRoles), '?'));

        $rows = DB::select("SELECT DISTINCT u.id, u.name, u.hrm_id
            FROM users AS u
            JOIN branch_has_user AS bu ON bu.user_id = u.id AND bu.branch_id IN ($branchPlaceholders)
            JOIN role_has_user AS ru ON ru.user_id = u.id
            JOIN roles AS r ON r.id = ru.role_id AND r.code IN ($rolePlaceholders)
            WHERE u.status = 1
            ORDER BY u.name ASC", array_merge($branches, $teacherRoles));

        return response()->json((object)['status' => 1, 'message' => 'ok', 'data' => $rows]);
    }

    /** Tạo mới hoặc cập nhật điểm danh buổi bổ túc (không trừ buổi hợp đồng) */
    public function save(Request $request)
    {
        if (!$this->enabled()) {
            return response()->json((object)['status' => 0, 'message' => 'Chưa chạy migration bảng lms_extra_sessions']);
        }

        $id = (int)$request->input('id', 0);
        $studentId = (int)$request->input('student_id', 0);
        $teacherId = (int)$request->input('teacher_id', 0);
        $sessionDate = trim((string)$request->input('session_date', ''));
        $attStatus = (int)$request->input('attendance_status', self::STATUS_ATTENDED);
        $note = trim((string)$request->input('note', ''));

        if (!in_array($attStatus, [self::STATUS_ATTENDED, self::STATUS_ABSENT], true)) {
            return response()->json((object)['status' => 0, 'message' => 'Trạng thái điểm danh không hợp lệ']);
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sessionDate) || !strtotime($sessionDate)) {
            return response()->json((object)['status' => 0, 'message' => 'Vui lòng chọn ngày học hợp lệ']);
        }

        $allowedBranches = $this->userBranchIds();
        $userId = (int)Auth::user()->id;
        $now = date('Y-m-d H:i:s');

        if ($id > 0) {
            $existing = DB::table('lms_extra_sessions')->where('id', $id)->first();
            if (!$existing) {
                return response()->json((object)['status' => 0, 'message' => 'Không tìm thấy buổi bổ túc']);
            }
            if (!in_array((int)$existing->branch_id, $allowedBranches, true)) {
                return response()->json((object)['status' => 0, 'message' => 'Bạn không có quyền sửa buổi bổ túc của cơ sở này'], 403);
            }

            DB::table('lms_extra_sessions')->where('id', $id)->update([
                'teacher_id' => $teacherId > 0 ? $teacherId : null,
                'session_date' => $sessionDate,
                'attendance_status' => $attStatus,
                'note' => $note !== '' ? mb_substr($note, 0, 500) : null,
                'updator_id' => $userId,
                'updated_at' => $now,
            ]);

            return response()->json((object)[
                'status' => 1,
                'message' => 'Đã cập nhật điểm danh buổi bổ túc',
                'data' => ['id' => $id],
            ]);
        }

        if ($studentId <= 0) {
            return response()->json((object)['status' => 0, 'message' => 'Vui lòng chọn học sinh']);
        }

        $student = DB::selectOne("SELECT s.id, s.name,
                COALESCE(NULLIF(s.branch_id, 0), (SELECT tsu.branch_id FROM term_student_user AS tsu WHERE tsu.student_id = s.id ORDER BY tsu.id DESC LIMIT 1)) AS branch_id
            FROM students AS s WHERE s.id = ?", [$studentId]);
        if (!$student) {
            return response()->json((object)['status' => 0, 'message' => 'Không tìm thấy học sinh']);
        }

        $branchId = (int)$student->branch_id ?: $allowedBranches[0];
        if (!in_array($branchId, $allowedBranches, true)) {
            return response()->json((object)['status' => 0, 'message' => 'Bạn không có quyền điểm danh học sinh của cơ sở này'], 403);
        }

        $newId = DB::table('lms_extra_sessions')->insertGetId([
            'branch_id' => $branchId,
            'student_id' => $studentId,
            'teacher_id' => $teacherId > 0 ? $teacherId : null,
            'session_date' => $sessionDate,
            'attendance_status' => $attStatus,
            'note' => $note !== '' ? mb_substr($note, 0, 500) : null,
            'creator_id' => $userId,
            'created_at' => $now,
        ]);

        $statusLabel = $attStatus === self::STATUS_ATTENDED ? 'Đi học' : 'Nghỉ';
        LogStudents::logAdd(
            $studentId,
            "Điểm danh buổi bổ túc (tặng) ngày " . date('d/m/Y', strtotime($sessionDate)) . ": {$statusLabel}" . ($note !== '' ? " – {$note}" : ''),
            $userId
        );

        return response()->json((object)[
            'status' => 1,
            'message' => 'Đã ghi nhận điểm danh buổi bổ túc (không tính phí)',
            'data' => ['id' => $newId],
        ]);
    }

    /** Xoá bản ghi điểm danh buổi bổ túc */
    public function delete(Request $request)
    {
        if (!$this->enabled()) {
            return response()->json((object)['status' => 0, 'message' => 'Chưa chạy migration bảng lms_extra_sessions']);
        }

        $id = (int)$request->input('id', 0);
        $existing = DB::table('lms_extra_sessions')->where('id', $id)->first();
        if (!$existing) {
            return response()->json((object)['status' => 0, 'message' => 'Không tìm thấy bản ghi']);
        }
        if (!in_array((int)$existing->branch_id, $this->userBranchIds(), true)) {
            return response()->json((object)['status' => 0, 'message' => 'Không có quyền xoá bản ghi của cơ sở này'], 403);
        }

        DB::table('lms_extra_sessions')->where('id', $id)->delete();
        return response()->json((object)['status' => 1, 'message' => 'Đã xoá buổi bổ túc']);
    }
}
