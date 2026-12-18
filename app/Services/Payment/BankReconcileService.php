<?php

namespace App\Services\Payment;

use App\Http\Controllers\ChargesController;
use App\Providers\UtilityServiceProvider as u;
use Illuminate\Support\Facades\DB;

/**
 * Đối soát giao dịch ngân hàng ↔ hợp đồng, tạo phiếu thu và duyệt.
 * Đi đúng luồng dữ liệu thủ công: tmp_payments → ChargeApprovalService::approve → payments/agreements.
 *
 * Nguyên tắc: chỉ tự xử lý khi chắc chắn; mọi trường hợp lệch → STATUS_REVIEW cho kế toán.
 * Không bao giờ sửa / huỷ phiếu thủ công của người khác.
 */
class BankReconcileService
{
    const STATUS_NEW = 0;
    const STATUS_MATCHED = 1;
    const STATUS_REVIEW = 2;
    const STATUS_IGNORED = 3;

    /** @var ChargeApprovalService */
    private $approval;
    /** @var PaymentLinkService */
    private $links;

    public function __construct(ChargeApprovalService $approval, PaymentLinkService $links)
    {
        $this->approval = $approval;
        $this->links = $links;
    }

    /**
     * Lưu giao dịch (bỏ qua nếu trùng message_id / bank_ref). Trả về id hoặc null nếu đã có.
     */
    public function store(array $data): ?int
    {
        foreach (['message_id', 'bank_ref'] as $key) {
            if (!empty($data[$key]) && u::getObject([$key => $data[$key]], 'bank_transactions')) {
                return null;
            }
        }
        $now = date('Y-m-d H:i:s');

        return (int) u::insertSimpleRow($data + [
            'status' => self::STATUS_NEW,
            'created_at' => $now,
            'updated_at' => $now,
        ], 'bank_transactions');
    }

    /**
     * Tự động khớp theo mã CK trong nội dung (cron)
     */
    public function autoReconcile(int $txnId, bool $retry = false, ?int $actorId = null): array
    {
        // actorId: KT bấm "Chạy lại"/"Thêm GD tay" → ghi nhận đúng người thao tác; cron → user hệ thống
        $actorId = $actorId ?: (int) config('payment.system_user_id');
        // retry: KT bấm "Chạy lại tự khớp" sau khi đã xử lý nguyên nhân (vd duyệt/từ chối phiếu thủ công)
        $allowed = $retry ? [self::STATUS_NEW, self::STATUS_REVIEW] : [self::STATUS_NEW];

        return $this->withLockedTxn($txnId, $allowed, function ($txn) use ($actorId) {
            if ($dup = $this->findSuspectedDuplicate($txn)) {
                return $this->review($txn, 'Nghi trùng với giao dịch #' . $dup->id . ' (cùng số tiền, nội dung, thời gian). Kiểm tra sao kê trước khi xử lý.');
            }
            $link = $this->findLinkInContent((string) $txn->content);
            if (!$link) {
                return $this->review($txn, 'Không tìm thấy mã thanh toán hợp lệ trong nội dung chuyển khoản.');
            }
            $approve = (bool) config('payment.auto_approve');

            return $this->process($txn, (int) $link->agreement_id, null, $actorId, $approve, true);
        });
    }

    /**
     * Kế toán gán thủ công giao dịch vào hợp đồng (màn đối soát) → luôn duyệt bằng tài khoản kế toán
     */
    public function assign(int $txnId, int $agreementId, ?int $tmpPaymentId, int $actorId): array
    {
        return $this->withLockedTxn($txnId, [self::STATUS_NEW, self::STATUS_REVIEW], function ($txn) use ($agreementId, $tmpPaymentId, $actorId) {
            return $this->process($txn, $agreementId, $tmpPaymentId, $actorId, true, false);
        });
    }

    public function ignore(int $txnId, string $note, int $actorId): array
    {
        return $this->withLockedTxn($txnId, [self::STATUS_NEW, self::STATUS_REVIEW], function ($txn) use ($note, $actorId) {
            $this->updateTxn($txn->id, [
                'status' => self::STATUS_IGNORED,
                'match_note' => 'Bỏ qua: ' . $note,
                'handler_id' => $actorId,
            ]);
            return ['status' => 1, 'message' => 'Đã bỏ qua giao dịch.'];
        });
    }

    /**
     * Phiếu chờ duyệt (status 0) của hợp đồng – để KT chọn gắn giao dịch vào
     */
    public function pendingCharges(int $agreementId): array
    {
        return DB::select('SELECT id, charge_amount, charge_date, method, note, source, creator_id, bank_transaction_id,
                (SELECT CONCAT(name, "-", hrm_id) FROM users WHERE id = tmp_payments.creator_id) AS creator_name
            FROM tmp_payments WHERE agreement_id = ? AND type = 1 AND status = 0 ORDER BY id', [$agreementId]);
    }

    /**
     * Lõi xử lý: kiểm tra hợp đồng → chọn/tạo phiếu → (duyệt) → cập nhật giao dịch
     */
    private function process($txn, int $agreementId, ?int $tmpPaymentId, int $actorId, bool $approve, bool $strict): array
    {
        $approved = DB::selectOne('SELECT id, agreement_id FROM tmp_payments WHERE bank_transaction_id = ? AND status = 1 LIMIT 1', [$txn->id]);
        if ($approved) {
            return $this->finish($txn, (int) $approved->agreement_id, (int) $approved->id,
                'Giao dịch đã được ghi nhận vào phiếu thu #' . $approved->id . ' (đã duyệt).');
        }
        $agreement = $this->links->agreementSummary($agreementId);
        if (!$agreement) {
            return $this->review($txn, 'Hợp đồng không tồn tại.');
        }
        $amount = (int) $txn->amount;
        if ($error = $this->links->validateAmount($amount, $agreement)) {
            return $this->review($txn, $error, $agreementId);
        }
        $fullAgreement = u::getObject(['id' => $agreementId], 'agreements');
        $comboError = (new ChargesController())->checkComboOverdue8thSession($fullAgreement, $this->chargeDate($txn));
        if ($comboError) {
            return $this->review($txn, $comboError, $agreementId);
        }

        if ($strict && ($manual = $this->findApprovedManualCharge($txn, $agreementId))) {
            // KT đã duyệt phiếu CK thủ công cùng số tiền (email ngân hàng đến sau) → không tự thu lần 2
            return $this->review($txn, 'Hợp đồng đã có phiếu thu CK thủ công #' . $manual->id . ' cùng số tiền đã duyệt ngày '
                . $manual->charge_date . ' – nghi trùng, kiểm tra trước khi gán.', $agreementId);
        }

        $tmp = $this->resolveCharge($txn, $agreementId, $tmpPaymentId, $strict);
        if (is_string($tmp)) {
            return $this->review($txn, $tmp, $agreementId);
        }
        $tmpId = $tmp ? (int) $tmp->id : $this->createCharge($txn, $fullAgreement, $actorId);
        if ($tmp) {
            // Gắn giao dịch vào phiếu thủ công sẵn có (không tạo phiếu mới → không trùng tiền)
            u::updateSimpleRow(['bank_transaction_id' => $txn->id, 'updated_at' => date('Y-m-d H:i:s')], ['id' => $tmpId], 'tmp_payments');
        }

        return $approve
            ? $this->approveAndFinish($txn, $agreementId, $tmpId, $actorId)
            : $this->finish($txn, $agreementId, $tmpId, 'Đã khớp, tạo phiếu thu #' . $tmpId . ' chờ kế toán duyệt.');
    }

    /**
     * Chọn phiếu chờ duyệt có sẵn. Trả về: object phiếu | null (tạo mới) | string (lý do cần đối soát)
     */
    private function resolveCharge($txn, int $agreementId, ?int $tmpPaymentId, bool $strict)
    {
        // Phiếu đã gắn giao dịch khác → không dùng (tránh 2 khoản CK chỉ ghi 1 phiếu)
        $pending = array_values(array_filter($this->pendingCharges($agreementId), function ($p) use ($txn) {
            return empty($p->bank_transaction_id) || (int) $p->bank_transaction_id === (int) $txn->id;
        }));
        if (!$tmpPaymentId) {
            // Lần xử lý trước đã tạo phiếu cho chính giao dịch này (duyệt lỗi) → dùng lại, không tạo phiếu mới
            foreach ($pending as $p) {
                if ((int) $p->bank_transaction_id === (int) $txn->id) {
                    return $p;
                }
            }
        }
        if ($tmpPaymentId) {
            foreach ($pending as $p) {
                if ((int) $p->id === $tmpPaymentId) {
                    return (int) $p->charge_amount === (int) $txn->amount
                        ? $p : 'Số tiền phiếu #' . $p->id . ' (' . number_format($p->charge_amount) . 'đ) khác số tiền giao dịch.';
                }
            }
            return 'Phiếu thu #' . $tmpPaymentId . ' không còn chờ duyệt hoặc đã gắn với giao dịch ngân hàng khác.';
        }
        if (!$pending || !$strict) {
            // Kế toán chủ động chọn tạo phiếu mới (màn đối soát đã cảnh báo phiếu chờ duyệt cùng số tiền)
            return null;
        }
        $sameAmount = array_values(array_filter($pending, function ($p) use ($txn) {
            return (int) $p->charge_amount === (int) $txn->amount && (int) $p->method === 1;
        }));
        if (count($sameAmount) === 1) {
            return $sameAmount[0];
        }
        // Có phiếu thủ công chờ duyệt nhưng không xác định được phiếu nào → để KT quyết định
        $ids = implode(', #', array_column($pending, 'id'));
        return 'Hợp đồng đang có phiếu thu chờ duyệt (#' . $ids . ') không khớp duy nhất với giao dịch.';
    }

    private function createCharge($txn, $agreement, int $actorId): int
    {
        $debtAfter = max(0, ChargeApprovalService::remainingDebt($agreement) - (int) $txn->amount);

        return (int) u::insertSimpleRow([
            'agreement_id' => $agreement->id,
            'charge_amount' => (int) $txn->amount,
            'debt_amount' => $debtAfter,
            'total_charged' => (int) $agreement->total_charged + (int) $txn->amount,
            'charge_date' => $this->chargeDate($txn),
            'method' => 1,
            'note' => mb_substr('Tự động: CK MBBank' . ($txn->bank_ref ? ' ' . $txn->bank_ref : '') . ' - ' . $txn->content, 0, 1000),
            'meta_data' => json_encode(['bank_transaction_id' => $txn->id], JSON_UNESCAPED_UNICODE),
            'created_at' => date('Y-m-d H:i:s'),
            'creator_id' => $actorId,
            'type' => 1,
            'status' => 0,
            'source' => 'auto_bank',
            'bank_transaction_id' => $txn->id,
        ], 'tmp_payments');
    }

    private function approveAndFinish($txn, int $agreementId, int $tmpId, int $actorId): array
    {
        $result = $this->approval->approve($tmpId, $actorId);
        if ($result['status'] !== 1 && (int) DB::selectOne('SELECT status FROM tmp_payments WHERE id = ?', [$tmpId])->status === 1) {
            return $this->finish($txn, $agreementId, $tmpId, 'Đã khớp với phiếu thu #' . $tmpId . ' (phiếu đã được duyệt thủ công).');
        }
        if ($result['status'] !== 1) {
            // Phiếu vẫn ở trạng thái chờ duyệt để KT xử lý tay
            $this->updateTxn($txn->id, ['tmp_payment_id' => $tmpId]);
            return $this->review($txn, 'Không duyệt được phiếu #' . $tmpId . ': ' . $result['message'], $agreementId);
        }

        return $this->finish($txn, $agreementId, $tmpId, 'Đã khớp và duyệt phiếu thu #' . $tmpId . '.');
    }

    private function finish($txn, int $agreementId, int $tmpId, string $note): array
    {
        DB::update("UPDATE tmp_payments SET status = 2, approved_at = NOW(), updated_at = NOW(),
                note = CONCAT(IFNULL(note, ''), ' [Huỷ tự động: giao dịch đã ghi nhận vào phiếu #', ?, ']')
            WHERE bank_transaction_id = ? AND id <> ? AND status = 0 AND source = 'auto_bank'", [$tmpId, $txn->id, $tmpId]);

        $this->updateTxn($txn->id, [
            'status' => self::STATUS_MATCHED,
            'agreement_id' => $agreementId,
            'tmp_payment_id' => $tmpId,
            'match_note' => $note,
        ]);
        return ['status' => 1, 'message' => $note];
    }

    private function review($txn, string $note, ?int $agreementId = null): array
    {
        $data = ['status' => self::STATUS_REVIEW, 'match_note' => mb_substr($note, 0, 500)];
        if ($agreementId) {
            $data['agreement_id'] = $agreementId;
        }
        $this->updateTxn($txn->id, $data);

        return ['status' => 0, 'message' => $note];
    }

    /**
     * Tìm mã CK trong nội dung: ngân hàng có thể xoá dấu cách / nối chữ → bỏ ký tự không phải chữ số
     */
    private function findLinkInContent(string $content)
    {
        $normalized = preg_replace('/[^A-Z0-9]/', '', strtoupper($content));
        $prefix = preg_quote(config('payment.transfer_prefix', 'CHAM'), '/');
        preg_match_all('/(?=(' . $prefix . '[A-Z0-9]{8}))/', $normalized, $m);
        foreach (array_unique($m[1]) as $code) {
            if ($link = $this->links->findByTransferCode($code)) {
                return $link;
            }
        }
        return null;
    }

    /**
     * Phiếu CK thủ công đã duyệt, cùng số tiền, chưa gắn giao dịch ngân hàng, ngày thu gần ngày giao dịch
     */
    private function findApprovedManualCharge($txn, int $agreementId)
    {
        return DB::selectOne('SELECT id, charge_date FROM tmp_payments
            WHERE agreement_id = ? AND type = 1 AND status = 1 AND method = 1 AND charge_amount = ?
                AND bank_transaction_id IS NULL
                AND charge_date BETWEEN DATE_SUB(?, INTERVAL 7 DAY) AND DATE_ADD(?, INTERVAL 1 DAY)
            ORDER BY id DESC LIMIT 1', [$agreementId, (int) $txn->amount, $this->chargeDate($txn), $this->chargeDate($txn)]);
    }

    private function findSuspectedDuplicate($txn)
    {
        if (!$txn->transacted_at) {
            return null;
        }
        return DB::selectOne('SELECT id FROM bank_transactions
            WHERE id < ? AND amount = ? AND IFNULL(content, "") = IFNULL(?, "") AND status IN (0, 1, 2)
                AND transacted_at BETWEEN DATE_SUB(?, INTERVAL 2 MINUTE) AND DATE_ADD(?, INTERVAL 2 MINUTE)
                AND (bank_ref IS NULL OR ? IS NULL OR bank_ref = ?)
            ORDER BY id LIMIT 1', [
            $txn->id, $txn->amount, $txn->content, $txn->transacted_at, $txn->transacted_at, $txn->bank_ref, $txn->bank_ref,
        ]);
    }

    private function chargeDate($txn): string
    {
        return date('Y-m-d', strtotime($txn->transacted_at ?: $txn->created_at));
    }

    /**
     * Khoá dòng giao dịch (tránh cron + KT xử lý cùng lúc), chỉ xử lý khi đúng trạng thái
     */
    private function withLockedTxn(int $txnId, array $allowedStatus, callable $fn): array
    {
        return DB::transaction(function () use ($txnId, $allowedStatus, $fn) {
            $txn = DB::selectOne('SELECT * FROM bank_transactions WHERE id = ? FOR UPDATE', [$txnId]);
            if (!$txn) {
                return ['status' => 0, 'message' => 'Giao dịch không tồn tại.'];
            }
            if (!in_array((int) $txn->status, $allowedStatus, true) || (int) $txn->amount <= 0) {
                return ['status' => 0, 'message' => 'Giao dịch đã được xử lý hoặc không phải giao dịch ghi có.'];
            }
            return $fn($txn);
        });
    }

    private function updateTxn(int $id, array $data): void
    {
        u::updateSimpleRow($data + ['updated_at' => date('Y-m-d H:i:s')], ['id' => $id], 'bank_transactions');
    }
}
