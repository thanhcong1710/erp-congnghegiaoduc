<?php

namespace App\Http\Controllers;

use App\Models\LogStudents;
use App\Providers\UtilityServiceProvider as u;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RefundsController extends Controller
{
    const PERM_VIEW = 'lms_refunds';
    const PERM_APPROVE = 'approve_refund';

    const TYPE_WITHDRAW_ONLY = 1;   // Nghỉ học không hoàn phí
    const TYPE_WITHDRAW_REFUND = 2; // Nghỉ học & hoàn phí

    const STATUS_PENDING = 1;
    const STATUS_APPROVED = 2;
    const STATUS_REJECTED = 3;

    private function enabled()
    {
        return Schema::hasTable('lms_refunds');
    }

    private function userBranchIds()
    {
        $ids = array_values(array_filter(array_map('intval', explode(',', (string)Auth::user()->getBranchesHasUser()))));
        return $ids ?: [0];
    }

    private function canView()
    {
        $user = Auth::user();
        return $user && ($user->checkPermission(self::PERM_VIEW) || $user->checkPermission(self::PERM_APPROVE));
    }

    private function canApprove()
    {
        $user = Auth::user();
        return $user && $user->checkPermission(self::PERM_APPROVE);
    }

    /** Danh sách + thống kê phiếu nghỉ học / hoàn phí */
    public function list(Request $request)
    {
        if (!$this->canView()) {
            return response()->json((object)['status' => 0, 'message' => 'Bạn không có quyền truy cập chức năng này', 'data' => null], 403);
        }
        if (!$this->enabled()) {
            return response()->json((object)[
                'status' => 1,
                'message' => 'Chưa khởi tạo bảng dữ liệu hoàn phí (chưa chạy migration)',
                'data' => [
                    'list' => [],
                    'paging' => ['cpage' => 1, 'limit' => 20, 'total' => 0, 'lpage' => 1],
                    'summary' => [
                        'total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0,
                        'total_refund_approved' => 0, 'total_refund_pending' => 0,
                    ],
                    'migration_ready' => false,
                ],
            ]);
        }

        $allowedBranches = $this->userBranchIds();
        $reqBranches = array_values(array_filter(array_map('intval', (array)$request->input('arr_branch', []))));
        if (!empty($reqBranches)) {
            $filterBranches = array_values(array_intersect($allowedBranches, $reqBranches));
            if (empty($filterBranches)) {
                $filterBranches = [0];
            }
        } else {
            $filterBranches = $allowedBranches;
        }

        $branchPlaceholders = implode(',', array_fill(0, count($filterBranches), '?'));
        $where = ["r.branch_id IN ($branchPlaceholders)"];
        $bindings = $filterBranches;

        $status = $request->input('status');
        if ($status !== null && $status !== '' && in_array((int)$status, [1, 2, 3], true)) {
            $where[] = 'r.status = ?';
            $bindings[] = (int)$status;
        }

        $type = $request->input('type');
        if ($type !== null && $type !== '' && in_array((int)$type, [1, 2], true)) {
            $where[] = 'r.type = ?';
            $bindings[] = (int)$type;
        }

        $fromDate = trim((string)$request->input('from_date', ''));
        if ($fromDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
            $where[] = 'r.withdraw_date >= ?';
            $bindings[] = $fromDate;
        }

        $toDate = trim((string)$request->input('to_date', ''));
        if ($toDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
            $where[] = 'r.withdraw_date <= ?';
            $bindings[] = $toDate;
        }

        $keyword = trim((string)$request->input('keyword', ''));
        if ($keyword !== '') {
            $like = '%' . addcslashes($keyword, '%_\\') . '%';
            $where[] = '(r.code LIKE ? OR s.name LIKE ? OR s.lms_code LIKE ? OR s.gud_mobile1 LIKE ? OR c.code LIKE ?)';
            array_push($bindings, $like, $like, $like, $like, $like);
        }

        $whereSql = implode(' AND ', $where);
        $fromSql = "FROM lms_refunds AS r
            LEFT JOIN students AS s ON s.id = r.student_id
            LEFT JOIN contracts AS c ON c.id = r.contract_id
            LEFT JOIN branches AS b ON b.id = r.branch_id
            LEFT JOIN products AS p ON p.id = r.product_id
            LEFT JOIN classes AS cl ON cl.id = r.class_id";

        $summaryRow = DB::selectOne("SELECT
                COUNT(r.id) AS total,
                SUM(CASE WHEN r.status = 1 THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN r.status = 2 THEN 1 ELSE 0 END) AS approved,
                SUM(CASE WHEN r.status = 3 THEN 1 ELSE 0 END) AS rejected,
                COALESCE(SUM(CASE WHEN r.status = 2 THEN r.refund_amount ELSE 0 END), 0) AS total_refund_approved,
                COALESCE(SUM(CASE WHEN r.status = 1 THEN r.refund_amount ELSE 0 END), 0) AS total_refund_pending
            $fromSql WHERE $whereSql", $bindings);

        $pagination = (object)$request->input('pagination', []);
        $page = max(1, (int)data_get($pagination, 'cpage', 1));
        $limit = (int)data_get($pagination, 'limit', 20);
        if ($limit <= 0 || $limit > 200) {
            $limit = 20;
        }
        $offset = ($page - 1) * $limit;
        $total = (int)data_get($summaryRow, 'total', 0);

        $list = DB::select("SELECT r.*,
                s.name AS student_name, s.lms_code, s.gud_name1 AS parent_name, s.gud_mobile1 AS parent_mobile,
                b.name AS branch_name,
                c.code AS contract_code, c.status AS contract_status, c.summary_sessions,
                p.name AS product_name,
                cl.cls_name AS class_name,
                (SELECT CONCAT(name, ' - ', hrm_id) FROM users WHERE id = r.creator_id) AS creator_name,
                (SELECT CONCAT(name, ' - ', hrm_id) FROM users WHERE id = r.approver_id) AS approver_name
            $fromSql
            WHERE $whereSql
            ORDER BY (r.status = 1) DESC, r.id DESC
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
                    'pending' => (int)data_get($summaryRow, 'pending', 0),
                    'approved' => (int)data_get($summaryRow, 'approved', 0),
                    'rejected' => (int)data_get($summaryRow, 'rejected', 0),
                    'total_refund_approved' => (int)data_get($summaryRow, 'total_refund_approved', 0),
                    'total_refund_pending' => (int)data_get($summaryRow, 'total_refund_pending', 0),
                ],
                'migration_ready' => true,
            ],
        ]);
    }

    /** Tìm học sinh có hợp đồng chưa kết thúc trong chi nhánh user */
    public function searchStudent(Request $request)
    {
        if (!$this->canView()) {
            return response()->json((object)['status' => 0, 'message' => 'Không có quyền', 'data' => []], 403);
        }
        $kw = trim((string)$request->input('keyword', ''));
        if (mb_strlen($kw) < 2) {
            return response()->json((object)['status' => 1, 'message' => '', 'data' => []]);
        }

        $branches = $this->userBranchIds();
        $branchPlaceholders = implode(',', array_fill(0, count($branches), '?'));
        $like = '%' . addcslashes($kw, '%_\\') . '%';

        $bindings = array_merge($branches, [$like, $like, $like, $like, $like, $like]);
        $rows = DB::select("SELECT DISTINCT s.id, s.name, s.lms_code, s.gud_name1, s.gud_mobile1,
                b.name AS branch_name
            FROM students AS s
            JOIN contracts AS c ON c.student_id = s.id AND c.status NOT IN (0, 7) AND c.total_charged > 0 AND c.branch_id IN ($branchPlaceholders)
            LEFT JOIN branches AS b ON b.id = c.branch_id
            WHERE (s.name LIKE ? OR s.lms_code LIKE ? OR s.gud_mobile1 LIKE ? OR s.gud_mobile2 LIKE ?
                OR EXISTS (SELECT 1 FROM crm_students AS cs JOIN crm_parents AS cp ON cp.id = cs.parent_id
                    WHERE cs.lms_id = s.id AND (cp.mobile_1 LIKE ? OR cp.name LIKE ?)))
            ORDER BY s.id DESC
            LIMIT 25", $bindings);

        return response()->json((object)['status' => 1, 'message' => 'ok', 'data' => $rows]);
    }

    /** Lấy danh sách hợp đồng còn hiệu lực của học sinh để lập đề xuất nghỉ học / hoàn phí */
    public function studentContracts(Request $request)
    {
        if (!$this->canView()) {
            return response()->json((object)['status' => 0, 'message' => 'Không có quyền', 'data' => null], 403);
        }
        $studentId = (int)$request->input('student_id');
        if ($studentId <= 0) {
            return response()->json((object)['status' => 0, 'message' => 'Thiếu học sinh', 'data' => null]);
        }

        $branches = $this->userBranchIds();
        $branchPlaceholders = implode(',', array_fill(0, count($branches), '?'));
        $bindings = array_merge([$studentId], $branches);

        $student = DB::selectOne("SELECT id, name, lms_code, gud_name1, gud_mobile1 FROM students WHERE id = ?", [$studentId]);
        if (!$student) {
            return response()->json((object)['status' => 0, 'message' => 'Không tìm thấy học sinh', 'data' => null]);
        }

        $pendingSelect = $this->enabled()
            ? "(SELECT id FROM lms_refunds WHERE contract_id = c.id AND status = 1 ORDER BY id DESC LIMIT 1) AS pending_refund_id"
            : "NULL AS pending_refund_id";

        $contracts = DB::select("SELECT c.id, c.code, c.type, c.status, c.branch_id, c.product_id, c.class_id,
                c.must_charge, c.total_charged, c.debt_amount,
                c.summary_sessions, c.done_sessions, c.left_sessions,
                c.start_date, c.enrolment_start_date, c.enrolment_last_date,
                b.name AS branch_name, p.name AS product_name,
                tf.name AS tuition_fee_name, cl.cls_name AS class_name,
                $pendingSelect
            FROM contracts AS c
            LEFT JOIN branches AS b ON b.id = c.branch_id
            LEFT JOIN products AS p ON p.id = c.product_id
            LEFT JOIN tuition_fee AS tf ON tf.id = c.tuition_fee_id
            LEFT JOIN classes AS cl ON cl.id = c.class_id
            WHERE c.student_id = ? AND c.status NOT IN (0, 7) AND c.total_charged > 0 AND c.branch_id IN ($branchPlaceholders)
            ORDER BY c.id DESC", $bindings);

        return response()->json((object)[
            'status' => 1,
            'message' => 'ok',
            'data' => [
                'student' => $student,
                'contracts' => $contracts,
            ],
        ]);
    }

    /** Tạo đề xuất nghỉ học / hoàn phí */
    public function add(Request $request)
    {
        if (!$this->canView()) {
            return response()->json((object)['status' => 0, 'message' => 'Bạn không có quyền tạo đề xuất nghỉ học / hoàn phí'], 403);
        }
        if (!$this->enabled()) {
            return response()->json((object)['status' => 0, 'message' => 'Chưa chạy migration bảng lms_refunds']);
        }

        $contractId = (int)$request->input('contract_id');
        $type = (int)$request->input('type', self::TYPE_WITHDRAW_REFUND);
        $withdrawDate = trim((string)$request->input('withdraw_date', ''));
        $refundAmount = (int)preg_replace('/[^0-9]/', '', (string)$request->input('refund_amount', 0));
        $reason = trim((string)$request->input('reason', ''));

        if ($contractId <= 0) {
            return response()->json((object)['status' => 0, 'message' => 'Vui lòng chọn hợp đồng']);
        }
        if (!in_array($type, [self::TYPE_WITHDRAW_ONLY, self::TYPE_WITHDRAW_REFUND], true)) {
            return response()->json((object)['status' => 0, 'message' => 'Phân loại không hợp lệ']);
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $withdrawDate) || !strtotime($withdrawDate)) {
            return response()->json((object)['status' => 0, 'message' => 'Vui lòng chọn ngày nghỉ học hợp lệ']);
        }
        if ($type === self::TYPE_WITHDRAW_REFUND && $refundAmount <= 0) {
            return response()->json((object)['status' => 0, 'message' => 'Vui lòng nhập số tiền hoàn lớn hơn 0']);
        }
        if ($type === self::TYPE_WITHDRAW_ONLY) {
            $refundAmount = 0;
        }
        if ($reason === '') {
            return response()->json((object)['status' => 0, 'message' => 'Vui lòng nhập lý do nghỉ học / hoàn phí']);
        }

        $contract = DB::table('contracts')->where('id', $contractId)->first();
        if (!$contract) {
            return response()->json((object)['status' => 0, 'message' => 'Hợp đồng không tồn tại']);
        }
        if (!in_array((int)$contract->branch_id, $this->userBranchIds(), true)) {
            return response()->json((object)['status' => 0, 'message' => 'Bạn không có quyền thao tác hợp đồng của cơ sở này'], 403);
        }
        if ((int)$contract->status === 7 || (int)$contract->status === 0) {
            return response()->json((object)['status' => 0, 'message' => 'Hợp đồng đã kết thúc hoặc đã huỷ']);
        }
        if ((int)$contract->total_charged <= 0) {
            return response()->json((object)['status' => 0, 'message' => 'Chỉ hợp đồng đã đóng phí (đặt cọc hoặc đóng đủ) mới được tạo đề xuất nghỉ học / hoàn phí']);
        }
        if ($type === self::TYPE_WITHDRAW_REFUND && $refundAmount > (int)$contract->total_charged) {
            return response()->json((object)['status' => 0, 'message' => 'Số tiền hoàn không được vượt quá số tiền học sinh đã đóng (' . number_format((int)$contract->total_charged) . 'đ)']);
        }

        $existsPending = DB::table('lms_refunds')
            ->where('contract_id', $contractId)
            ->where('status', self::STATUS_PENDING)
            ->exists();
        if ($existsPending) {
            return response()->json((object)['status' => 0, 'message' => 'Hợp đồng này đang có phiếu nghỉ học / hoàn phí chờ duyệt']);
        }

        $now = date('Y-m-d H:i:s');
        $userId = (int)Auth::user()->id;

        $id = DB::table('lms_refunds')->insertGetId([
            'branch_id' => (int)$contract->branch_id,
            'student_id' => (int)$contract->student_id,
            'contract_id' => $contractId,
            'product_id' => $contract->product_id ? (int)$contract->product_id : null,
            'class_id' => $contract->class_id ? (int)$contract->class_id : null,
            'type' => $type,
            'withdraw_date' => $withdrawDate,
            'refund_amount' => $refundAmount,
            'reason' => $reason,
            'done_sessions' => (int)($contract->done_sessions ?? 0),
            'left_sessions' => (int)($contract->left_sessions ?? 0),
            'total_charged' => (int)($contract->total_charged ?? 0),
            'status' => self::STATUS_PENDING,
            'creator_id' => $userId,
            'created_at' => $now,
        ]);

        $code = 'HP' . str_pad((string)$id, 6, '0', STR_PAD_LEFT);
        DB::table('lms_refunds')->where('id', $id)->update(['code' => $code]);

        $logText = $type === self::TYPE_WITHDRAW_REFUND
            ? "Tạo đề xuất nghỉ học & hoàn phí {$code} (" . number_format($refundAmount) . "đ, ngày nghỉ " . date('d/m/Y', strtotime($withdrawDate)) . ")"
            : "Tạo đề xuất nghỉ học {$code} (ngày nghỉ " . date('d/m/Y', strtotime($withdrawDate)) . ")";
        LogStudents::logAdd((int)$contract->student_id, $logText, $userId);

        return response()->json((object)[
            'status' => 1,
            'message' => "Đã tạo đề xuất {$code} thành công, chờ phê duyệt",
            'data' => ['id' => $id, 'code' => $code],
        ]);
    }

    /** Phê duyệt hoặc từ chối đề xuất nghỉ học / hoàn phí */
    public function approve(Request $request)
    {
        if (!$this->canApprove()) {
            return response()->json((object)['status' => 0, 'message' => 'Bạn không có quyền phê duyệt hoàn phí / nghỉ học'], 403);
        }
        if (!$this->enabled()) {
            return response()->json((object)['status' => 0, 'message' => 'Chưa chạy migration bảng lms_refunds']);
        }

        $id = (int)$request->input('id');
        $action = (int)$request->input('action'); // 2: Duyệt, 3: Từ chối
        $approveNote = trim((string)$request->input('approve_note', ''));

        if ($id <= 0 || !in_array($action, [self::STATUS_APPROVED, self::STATUS_REJECTED], true)) {
            return response()->json((object)['status' => 0, 'message' => 'Dữ liệu phê duyệt không hợp lệ']);
        }
        if ($action === self::STATUS_REJECTED && $approveNote === '') {
            return response()->json((object)['status' => 0, 'message' => 'Vui lòng nhập lý do từ chối']);
        }

        $refund = DB::table('lms_refunds')->where('id', $id)->first();
        if (!$refund) {
            return response()->json((object)['status' => 0, 'message' => 'Phiếu đề xuất không tồn tại']);
        }
        if (!in_array((int)$refund->branch_id, $this->userBranchIds(), true)) {
            return response()->json((object)['status' => 0, 'message' => 'Bạn không có quyền duyệt phiếu của cơ sở này'], 403);
        }
        if ((int)$refund->status !== self::STATUS_PENDING) {
            return response()->json((object)['status' => 0, 'message' => 'Phiếu này đã được xử lý trước đó']);
        }

        $now = date('Y-m-d H:i:s');
        $userId = (int)Auth::user()->id;

        if ($action === self::STATUS_REJECTED) {
            DB::table('lms_refunds')->where('id', $id)->update([
                'status' => self::STATUS_REJECTED,
                'approver_id' => $userId,
                'approved_at' => $now,
                'approve_note' => $approveNote,
                'updated_at' => $now,
                'updator_id' => $userId,
            ]);
            LogStudents::logAdd((int)$refund->student_id, "Từ chối đề xuất nghỉ học / hoàn phí {$refund->code}: {$approveNote}", $userId);
            return response()->json((object)['status' => 1, 'message' => "Đã từ chối phiếu {$refund->code}"]);
        }

        // Duyệt: kết thúc hợp đồng (status = 7) và xoá buổi tương lai chưa điểm danh sau ngày nghỉ
        $contractId = (int)$refund->contract_id;
        $error = null;

        DB::transaction(function () use ($id, $refund, $contractId, $userId, $now, $approveNote, &$error) {
            $locked = DB::table('lms_refunds')->where('id', $id)->lockForUpdate()->first();
            if (!$locked || (int)$locked->status !== self::STATUS_PENDING) {
                $error = 'Phiếu này đã được xử lý trước đó';
                return;
            }

            $contract = DB::table('contracts')->where('id', $contractId)->lockForUpdate()->first();
            if (!$contract) {
                $error = 'Không tìm thấy hợp đồng liên kết';
                return;
            }
            if ((int)$contract->status === 7) {
                $error = 'Hợp đồng đã kết thúc trước đó';
                return;
            }

            $isRefund = (int)$refund->type === self::TYPE_WITHDRAW_REFUND;
            $typeWithdraw = $isRefund ? 4 : 3; // 1: Hết phí, 2: Chuyển phí, 3: Nghỉ học, 4: Nghỉ học & hoàn phí
            $actionText = $isRefund
                ? "Nghỉ học & hoàn phí " . number_format((int)$refund->refund_amount) . "đ ({$refund->code})"
                : "Nghỉ học ({$refund->code})";

            $contractUpdate = [
                'status' => 7,
                'type_withdraw' => $typeWithdraw,
                'action' => $actionText,
                'updated_at' => $now,
                'updator_id' => $userId,
            ];
            if (!empty($contract->class_id)) {
                $contractUpdate['enrolment_last_date'] = $refund->withdraw_date;
            }

            DB::table('contracts')->where('id', $contractId)->update($contractUpdate);

            // Xoá các buổi tương lai sau ngày nghỉ mà chưa điểm danh để HS không còn xuất hiện ở lớp
            DB::table('schedule_has_student')
                ->where('contract_id', $contractId)
                ->where('class_date', '>', $refund->withdraw_date)
                ->where('attendance_status', 0)
                ->delete();

            // Cập nhật lại snapshot số buổi đã học tại thời điểm duyệt
            $doneNow = (int)DB::table('schedule_has_student')
                ->where('contract_id', $contractId)
                ->where('status', 1)
                ->count();
            $leftNow = max(0, (int)$contract->summary_sessions - $doneNow);

            DB::table('lms_refunds')->where('id', $id)->update([
                'status' => self::STATUS_APPROVED,
                'done_sessions' => $doneNow,
                'left_sessions' => $leftNow,
                'approver_id' => $userId,
                'approved_at' => $now,
                'approve_note' => $approveNote !== '' ? $approveNote : null,
                'updated_at' => $now,
                'updator_id' => $userId,
            ]);

            u::addLogContracts($contractId);
            LogStudents::logAdd(
                (int)$refund->student_id,
                "Duyệt {$actionText} – ngày nghỉ " . date('d/m/Y', strtotime($refund->withdraw_date)),
                $userId
            );
        });

        if ($error) {
            return response()->json((object)['status' => 0, 'message' => $error]);
        }

        return response()->json((object)[
            'status' => 1,
            'message' => "Đã phê duyệt {$refund->code} và kết thúc hợp đồng học sinh",
        ]);
    }

    /** Xoá đề xuất đang chờ duyệt (chỉ người tạo hoặc người có quyền duyệt) */
    public function delete(Request $request)
    {
        if (!$this->canView()) {
            return response()->json((object)['status' => 0, 'message' => 'Không có quyền'], 403);
        }
        if (!$this->enabled()) {
            return response()->json((object)['status' => 0, 'message' => 'Chưa chạy migration bảng lms_refunds']);
        }

        $id = (int)$request->input('id');
        $refund = DB::table('lms_refunds')->where('id', $id)->first();
        if (!$refund) {
            return response()->json((object)['status' => 0, 'message' => 'Phiếu không tồn tại']);
        }
        if ((int)$refund->status !== self::STATUS_PENDING) {
            return response()->json((object)['status' => 0, 'message' => 'Chỉ có thể xoá phiếu đang chờ duyệt']);
        }
        $userId = (int)Auth::user()->id;
        if ((int)$refund->creator_id !== $userId && !$this->canApprove()) {
            return response()->json((object)['status' => 0, 'message' => 'Bạn chỉ có thể xoá phiếu do mình tạo'], 403);
        }

        DB::table('lms_refunds')->where('id', $id)->delete();
        LogStudents::logAdd((int)$refund->student_id, "Xoá đề xuất nghỉ học / hoàn phí {$refund->code}", $userId);

        return response()->json((object)['status' => 1, 'message' => "Đã xoá phiếu {$refund->code}"]);
    }
}
