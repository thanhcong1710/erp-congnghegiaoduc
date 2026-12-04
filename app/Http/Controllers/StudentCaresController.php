<?php

namespace App\Http\Controllers;

use App\Providers\UtilityServiceProvider as u;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Chăm sóc học sinh sau nhập học (LMS Học sinh – tác vụ của Sale).
 * Bảng lms_student_cares, tách riêng khỏi chăm sóc CRM (crm_customer_care).
 * Lịch hẹn chăm sóc = next_care_date của lần chăm sóc mới nhất; quá WARN_DAYS ngày không chăm sóc → cảnh báo.
 */
class StudentCaresController extends Controller
{
    /** Số ngày không chăm sóc thì cảnh báo */
    const WARN_DAYS = 10;

    private static $enabled = null;

    public static function enabled()
    {
        if (self::$enabled === null) {
            self::$enabled = Schema::hasTable('lms_student_cares');
        }
        return self::$enabled;
    }

    /** Subquery lấy 1 cột của lần chăm sóc mới nhất của học sinh ($studentExpr = biểu thức students.id) */
    public static function latestSub($column, $studentExpr = 's.id')
    {
        if (!self::enabled()) {
            return "NULL";
        }
        return "(SELECT lsc.$column FROM lms_student_cares AS lsc WHERE lsc.student_id = $studentExpr AND lsc.status = 1
            ORDER BY lsc.care_date DESC, lsc.id DESC LIMIT 1)";
    }

    public static function countSub($studentExpr = 's.id')
    {
        if (!self::enabled()) {
            return "0";
        }
        return "(SELECT COUNT(*) FROM lms_student_cares AS lsc WHERE lsc.student_id = $studentExpr AND lsc.status = 1)";
    }

    private function isAdmin()
    {
        $row = u::first("SELECT 1 AS ok FROM role_has_user WHERE user_id = " . (int)Auth::user()->id . " AND role_id IN (999999, 99999999) LIMIT 1");
        return !empty($row);
    }

    private function notReady()
    {
        return response()->json((object)['status' => 0, 'message' => 'Chức năng chăm sóc học sinh chưa được kích hoạt (thiếu bảng lms_student_cares).', 'data' => null]);
    }

    /** Lịch sử chăm sóc của 1 học sinh */
    public function list(Request $request)
    {
        $student_id = (int)data_get($request, 'student_id', 0);
        if (!Auth::user()->canAccessStudent($student_id)) {
            return $this->denyRecordAccess();
        }
        if (!self::enabled()) {
            return response()->json((object)['status' => 1, 'message' => '', 'data' => ['list' => [], 'warn_days' => self::WARN_DAYS, 'enabled' => false]]);
        }
        $isAdmin = $this->isAdmin();
        $me = (int)Auth::user()->id;
        $list = u::query("SELECT lsc.id, lsc.care_date, lsc.note, lsc.next_care_date, lsc.method_id, lsc.contract_id, lsc.creator_id,
                (SELECT name FROM crm_contact_methods WHERE id = lsc.method_id) AS method_name,
                (SELECT CONCAT(name, ' - ', hrm_id) FROM users WHERE id = lsc.creator_id) AS creator_name,
                c.code AS contract_code, (SELECT name FROM products WHERE id = c.product_id) AS product_name
            FROM lms_student_cares AS lsc
                LEFT JOIN contracts AS c ON c.id = lsc.contract_id
            WHERE lsc.student_id = $student_id AND lsc.status = 1
            ORDER BY lsc.care_date DESC, lsc.id DESC");
        foreach ($list as $k => $row) {
            $list[$k]->can_delete = $isAdmin || (int)$row->creator_id === $me;
        }
        return response()->json((object)['status' => 1, 'message' => '', 'data' => ['list' => $list, 'warn_days' => self::WARN_DAYS, 'enabled' => true]]);
    }

    /** Thêm lần chăm sóc */
    public function add(Request $request)
    {
        $student_id = (int)data_get($request, 'student_id', 0);
        if (!Auth::user()->canAccessStudent($student_id)) {
            return $this->denyRecordAccess();
        }
        if (!self::enabled()) {
            return $this->notReady();
        }
        $student = u::first("SELECT id, branch_id FROM students WHERE id = $student_id AND status > 0");
        if (!$student) {
            return response()->json((object)['status' => 0, 'message' => 'Không tìm thấy học sinh', 'data' => null]);
        }
        $note = trim((string)data_get($request, 'note', ''));
        $method_id = (int)data_get($request, 'method_id', 0);
        if ($note === '') {
            return response()->json((object)['status' => 0, 'message' => 'Vui lòng nhập nội dung chăm sóc', 'data' => null]);
        }
        if (mb_strlen($note) > 2000) {
            return response()->json((object)['status' => 0, 'message' => 'Nội dung chăm sóc tối đa 2000 ký tự', 'data' => null]);
        }
        $now = date('Y-m-d H:i:s');
        $careDate = $now;
        $inCare = data_get($request, 'care_date');
        if ($inCare) {
            $ts = strtotime($inCare);
            if (!$ts) {
                return response()->json((object)['status' => 0, 'message' => 'Ngày chăm sóc không hợp lệ', 'data' => null]);
            }
            if ($ts > time()) {
                return response()->json((object)['status' => 0, 'message' => 'Ngày chăm sóc không được ở tương lai', 'data' => null]);
            }
            $careDate = date('Y-m-d H:i:s', $ts);
        }
        $nextCare = null;
        $inNext = data_get($request, 'next_care_date');
        if ($inNext) {
            $ts = strtotime($inNext);
            if (!$ts) {
                return response()->json((object)['status' => 0, 'message' => 'Lịch hẹn chăm sóc không hợp lệ', 'data' => null]);
            }
            if (date('Y-m-d', $ts) < date('Y-m-d')) {
                return response()->json((object)['status' => 0, 'message' => 'Lịch hẹn chăm sóc phải từ hôm nay trở đi', 'data' => null]);
            }
            $nextCare = date('Y-m-d H:i:s', $ts);
        }

        // Hợp đồng hiện tại: chưa kết thúc sớm nhất, không còn thì HĐ gần nhất (giống danh sách học sinh)
        $contract = u::first("SELECT c.id FROM contracts AS c
            WHERE c.student_id = $student_id AND c.status != 0
            ORDER BY (c.status = 7) ASC, IF(c.status = 7, -c.count_recharge, c.count_recharge) ASC LIMIT 1");
        $parent = u::first("SELECT cs.parent_id FROM crm_students AS cs WHERE cs.lms_id = $student_id ORDER BY cs.id DESC LIMIT 1");

        $id = DB::table('lms_student_cares')->insertGetId([
            'student_id' => $student_id,
            'contract_id' => $contract ? (int)$contract->id : null,
            'parent_id' => $parent ? (int)$parent->parent_id : null,
            'branch_id' => (int)$student->branch_id ?: null,
            'care_date' => $careDate,
            'method_id' => $method_id ?: null,
            'note' => $note,
            'next_care_date' => $nextCare,
            'creator_id' => (int)Auth::user()->id,
            'status' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        return response()->json((object)['status' => 1, 'message' => 'Đã lưu lần chăm sóc', 'data' => ['id' => $id]]);
    }

    /** Xoá (ẩn) lần chăm sóc – chỉ người tạo hoặc admin */
    public function delete(Request $request)
    {
        if (!self::enabled()) {
            return $this->notReady();
        }
        $id = (int)data_get($request, 'id', 0);
        $row = u::first("SELECT id, student_id, creator_id FROM lms_student_cares WHERE id = $id AND status = 1");
        if (!$row) {
            return response()->json((object)['status' => 0, 'message' => 'Không tìm thấy lần chăm sóc', 'data' => null]);
        }
        if (!Auth::user()->canAccessStudent($row->student_id)) {
            return $this->denyRecordAccess();
        }
        if ((int)$row->creator_id !== (int)Auth::user()->id && !$this->isAdmin()) {
            return response()->json((object)['status' => 0, 'message' => 'Chỉ người tạo được xoá lần chăm sóc này', 'data' => null]);
        }
        DB::table('lms_student_cares')->where('id', $id)->update(['status' => 0, 'updated_at' => date('Y-m-d H:i:s')]);
        return response()->json((object)['status' => 1, 'message' => 'Đã xoá', 'data' => null]);
    }
}
