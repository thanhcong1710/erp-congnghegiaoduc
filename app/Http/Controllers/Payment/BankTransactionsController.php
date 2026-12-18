<?php

namespace App\Http\Controllers\Payment;

use App\Enums\SystemCode;
use App\Http\Controllers\Controller;
use App\Providers\UtilityServiceProvider as u;
use App\Services\Payment\BankReconcileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Màn đối soát giao dịch ngân hàng (kế toán): xem, gán hợp đồng, bỏ qua, thêm giao dịch tay
 */
class BankTransactionsController extends Controller
{
    /** @var BankReconcileService */
    private $reconcile;

    public function __construct(BankReconcileService $reconcile)
    {
        $this->reconcile = $reconcile;
    }

    public function list(Request $request)
    {
        if (!$this->canHandle()) {
            return $this->denied();
        }
        [$where, $bindings] = $this->filters($request);
        $pagination = (object) $request->pagination;
        $page = max(1, (int) ($pagination->cpage ?? 1));
        $limit = min(100, max(1, (int) ($pagination->limit ?? 20)));

        $total = DB::selectOne("SELECT COUNT(bt.id) AS total FROM bank_transactions AS bt
            LEFT JOIN agreements AS a ON a.id = bt.agreement_id
            LEFT JOIN students AS s ON s.id = a.student_id WHERE $where", $bindings)->total;

        $list = DB::select("SELECT bt.id, bt.source, bt.bank_ref, bt.amount, bt.content, bt.transacted_at, bt.status,
                bt.match_note, bt.agreement_id, bt.tmp_payment_id, bt.created_at,
                a.code AS agreement_code, s.name AS student_name, s.lms_code,
                tp.status AS tmp_status,
                (SELECT name FROM users WHERE id = bt.handler_id) AS handler_name
            FROM bank_transactions AS bt
                LEFT JOIN agreements AS a ON a.id = bt.agreement_id
                LEFT JOIN students AS s ON s.id = a.student_id
                LEFT JOIN tmp_payments AS tp ON tp.id = bt.tmp_payment_id
            WHERE $where ORDER BY bt.id DESC LIMIT " . (($page - 1) * $limit) . ", $limit", $bindings);

        $summary = DB::select('SELECT bt.status, COUNT(*) AS total FROM bank_transactions AS bt
            LEFT JOIN agreements AS a ON a.id = bt.agreement_id
            WHERE bt.agreement_id IS NULL OR a.branch_id IN (' . Auth::user()->getBranchesHasUser() . ')
            GROUP BY bt.status');

        return response()->json((object) [
            'status' => 1,
            'data' => u::makingPagination($list, (int) $total, $page, $limit),
            'summary' => $summary,
        ]);
    }

    public function show($id)
    {
        if (!$this->canHandle()) {
            return $this->denied();
        }
        $txn = DB::selectOne('SELECT * FROM bank_transactions WHERE id = ?', [(int) $id]);

        return response()->json((object) ['status' => $txn ? 1 : 0, 'message' => $txn ? '' : 'Không tìm thấy giao dịch.', 'data' => $txn]);
    }

    /**
     * Tìm hợp đồng còn công nợ để gán giao dịch
     */
    public function searchAgreements(Request $request)
    {
        if (!$this->canHandle()) {
            return $this->denied();
        }
        $keyword = '%' . trim((string) $request->keyword) . '%';
        $rows = DB::select("SELECT a.id, a.code, a.must_charge, a.total_charged, a.debt_amount, s.name AS student_name,
                s.lms_code, s.gud_mobile1, (SELECT name FROM branches WHERE id = a.branch_id) AS branch_name,
                (SELECT transfer_code FROM agreement_payment_links WHERE agreement_id = a.id) AS transfer_code
            FROM agreements AS a LEFT JOIN students AS s ON s.id = a.student_id
            WHERE a.status > 0 AND a.debt_amount > 0 AND a.branch_id IN (" . Auth::user()->getBranchesHasUser() . ")
                AND (a.code LIKE ? OR s.name LIKE ? OR s.lms_code LIKE ? OR s.gud_mobile1 LIKE ?)
            ORDER BY a.id DESC LIMIT 20", [$keyword, $keyword, $keyword, $keyword]);

        return response()->json((object) ['status' => 1, 'data' => $rows]);
    }

    public function pendingCharges($agreementId)
    {
        if (!$this->canHandle()) {
            return $this->denied();
        }
        return response()->json((object) ['status' => 1, 'data' => $this->reconcile->pendingCharges((int) $agreementId)]);
    }

    /**
     * Gán giao dịch vào hợp đồng (tạo phiếu mới hoặc gắn vào phiếu chờ duyệt) và duyệt
     */
    public function assign(Request $request, $id)
    {
        if (!$this->canHandle()) {
            return $this->denied();
        }
        $tmpId = $request->filled('tmp_payment_id') ? (int) $request->tmp_payment_id : null;
        $result = $this->reconcile->assign((int) $id, (int) $request->agreement_id, $tmpId, (int) Auth::user()->id);
        if ($result['status'] === 1) {
            u::updateSimpleRow(['handler_id' => Auth::user()->id], ['id' => (int) $id], 'bank_transactions');
        }

        return response()->json((object) $result);
    }

    public function ignore(Request $request, $id)
    {
        if (!$this->canHandle()) {
            return $this->denied();
        }
        $note = trim((string) $request->note);
        if ($note === '') {
            return response()->json((object) ['status' => 0, 'message' => 'Vui lòng nhập lý do bỏ qua.']);
        }

        return response()->json((object) $this->reconcile->ignore((int) $id, $note, (int) Auth::user()->id));
    }

    public function retry($id)
    {
        if (!$this->canHandle()) {
            return $this->denied();
        }
        return response()->json((object) $this->reconcile->autoReconcile((int) $id, true, (int) Auth::user()->id));
    }

    /**
     * Thêm giao dịch tay (email bị sót / đối chiếu sao kê) → tự khớp như giao dịch từ email
     */
    public function addManual(Request $request)
    {
        if (!$this->canHandle()) {
            return $this->denied();
        }
        $amount = (int) preg_replace('/\D/', '', (string) $request->amount);
        $bankRef = strtoupper(trim((string) $request->bank_ref));
        if ($amount <= 0 || $bankRef === '' || !$request->filled('transacted_at')) {
            return response()->json((object) ['status' => 0, 'message' => 'Vui lòng nhập số tiền, mã giao dịch ngân hàng và thời gian giao dịch.']);
        }

        $txnId = $this->reconcile->store([
            'source' => 'manual',
            'bank_ref' => $bankRef,
            'amount' => $amount,
            'content' => mb_substr((string) $request->content, 0, 500),
            'transacted_at' => date('Y-m-d H:i:s', strtotime($request->transacted_at)),
            'handler_id' => Auth::user()->id,
        ]);
        if (!$txnId) {
            return response()->json((object) ['status' => 0, 'message' => 'Mã giao dịch ngân hàng này đã có trong hệ thống.']);
        }
        $result = $this->reconcile->autoReconcile($txnId, false, (int) Auth::user()->id);

        return response()->json((object) ['status' => 1, 'message' => 'Đã thêm giao dịch. ' . $result['message'], 'data' => ['id' => $txnId]]);
    }

    private function filters(Request $request): array
    {
        // Giao dịch đã gắn hợp đồng: chỉ thấy chi nhánh mình quản lý; chưa gắn: ai có quyền đối soát cũng thấy
        $where = '(bt.agreement_id IS NULL OR a.branch_id IN (' . Auth::user()->getBranchesHasUser() . '))';
        $bindings = [];
        if ($request->filled('status')) {
            $where .= ' AND bt.status = ?';
            $bindings[] = (int) $request->status;
        }
        if ($request->filled('keyword')) {
            $kw = '%' . trim((string) $request->keyword) . '%';
            $where .= ' AND (bt.content LIKE ? OR bt.bank_ref LIKE ? OR a.code LIKE ? OR s.name LIKE ? OR s.lms_code LIKE ?)';
            array_push($bindings, $kw, $kw, $kw, $kw, $kw);
        }
        if ($request->filled('start_date')) {
            $where .= ' AND bt.transacted_at >= ?';
            $bindings[] = date('Y-m-d 00:00:00', strtotime($request->start_date));
        }
        if ($request->filled('end_date')) {
            $where .= ' AND bt.transacted_at <= ?';
            $bindings[] = date('Y-m-d 23:59:59', strtotime($request->end_date));
        }
        return [$where, $bindings];
    }

    /**
     * Cùng quyền với duyệt phiếu thu (approve_add_fee) hoặc admin
     */
    private function canHandle(): bool
    {
        $userId = (int) Auth::user()->id;
        $isAdmin = DB::selectOne('SELECT 1 AS ok FROM role_has_user WHERE user_id = ? AND role_id = ?', [$userId, SystemCode::ROLE_ADMIN]);

        return (bool) $isAdmin || in_array('approve_add_fee', u::getPermissions($userId), true);
    }

    private function denied()
    {
        return response()->json((object) ['status' => 0, 'message' => 'Bạn không có quyền đối soát giao dịch ngân hàng.']);
    }
}
