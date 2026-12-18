<?php

namespace App\Services\Payment;

use App\Http\Controllers\ChargesController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\ReservesController;
use App\Models\LogStudents;
use App\Providers\UtilityServiceProvider as u;
use Illuminate\Support\Facades\DB;

/**
 * Duyệt / từ chối phiếu thu (tmp_payments) – dùng chung cho duyệt tay (controller)
 * và duyệt tự động (cron đối soát ngân hàng, không có Auth::user()).
 */
class ChargeApprovalService
{
    /**
     * Duyệt phiếu thu. Trả về ['status' => 1|0, 'message' => ..., 'http' => 200|422]
     */
    public function approve(int $tmpPaymentId, int $actorId): array
    {
        return DB::transaction(function () use ($tmpPaymentId, $actorId) {
            // Khoá phiếu để tránh duyệt trùng (cron + người duyệt tay cùng lúc)
            $tmp = DB::selectOne('SELECT * FROM tmp_payments WHERE id = ? FOR UPDATE', [$tmpPaymentId]);
            if (!$tmp) {
                return $this->result(0, 'Phiếu thu không tồn tại.', 422);
            }
            if ((int) data_get($tmp, 'status') !== 0) {
                return $this->result(0, 'Phiếu thu đã được xử lý trước đó.', 422);
            }

            $result = (int) data_get($tmp, 'type') === 1
                ? $this->approveAgreementCharge($tmp, $actorId)
                : $this->approveReserveCharge($tmp, $actorId);
            if ($result['status'] !== 1) {
                return $result;
            }

            u::updateSimpleRow([
                'status' => 1,
                'approver_id' => $actorId,
                'approved_at' => date('Y-m-d H:i:s'),
            ], ['id' => data_get($tmp, 'id')], 'tmp_payments');

            return $this->result(1, 'Duyệt phiếu thu thành công.');
        });
    }

    /**
     * Từ chối / đổi trạng thái phiếu thu
     */
    public function reject(int $tmpPaymentId, int $status, int $actorId): array
    {
        return DB::transaction(function () use ($tmpPaymentId, $status, $actorId) {
            // Không cho từ chối phiếu đã duyệt (đã ghi payments) – tránh lệch dữ liệu
            $tmp = DB::selectOne('SELECT * FROM tmp_payments WHERE id = ? FOR UPDATE', [$tmpPaymentId]);
            if (!$tmp || (int) data_get($tmp, 'status') !== 0) {
                return $this->result(0, 'Phiếu thu đã được xử lý trước đó.', 422);
            }

            u::updateSimpleRow([
                'status' => $status,
                'approver_id' => $actorId,
                'approved_at' => date('Y-m-d H:i:s'),
            ], ['id' => $tmpPaymentId], 'tmp_payments');

            // Phiếu gắn với giao dịch ngân hàng bị từ chối → đưa giao dịch về "Cần đối soát" để tiền không bị bỏ sót
            if ($txnId = (int) data_get($tmp, 'bank_transaction_id')) {
                DB::update("UPDATE bank_transactions SET status = 2, updated_at = NOW(),
                        match_note = CONCAT('Phiếu thu #', ?, ' đã bị từ chối – cần đối soát lại.')
                    WHERE id = ? AND status = 1", [$tmpPaymentId, $txnId]);
            }

            return $this->result(1, 'Từ chối duyệt phiếu thu thành công.');
        });
    }

    /**
     * Công nợ hiệu lực còn lại của hợp đồng (cùng công thức với lúc tạo phiếu thu)
     */
    public static function remainingDebt($agreement): int
    {
        return max(0, (int) data_get($agreement, 'must_charge', 0)
            - (int) data_get($agreement, 'total_charged', 0)
            - (int) data_get($agreement, 'discount_amount', 0)
            - (int) data_get($agreement, 'received_amount', 0)
            + (int) data_get($agreement, 'transferred_amount', 0));
    }

    private function approveAgreementCharge($tmp, int $actorId): array
    {
        $agreement = DB::selectOne('SELECT * FROM agreements WHERE id = ? FOR UPDATE', [(int) data_get($tmp, 'agreement_id')]);
        if (!$agreement) {
            return $this->result(0, 'Hợp đồng không tồn tại.', 422);
        }

        $mustCharge = (int) data_get($agreement, 'must_charge');
        $totalCharged = (int) data_get($agreement, 'total_charged');
        $chargeAmount = (int) data_get($tmp, 'charge_amount');
        $discountAmount = (int) data_get($agreement, 'discount_amount');

        // effective = tiền thực tế đã có: total_charged + received_amount - transferred_amount
        $currentEffective = $totalCharged + (int) data_get($agreement, 'received_amount', 0)
            - (int) data_get($agreement, 'transferred_amount', 0);
        $debtAfter = $mustCharge - $currentEffective - $chargeAmount - $discountAmount;
        $balance = $currentEffective + $chargeAmount + max(0, $debtAfter) + $discountAmount;
        if ($balance !== $mustCharge) {
            return $this->result(0, 'Số liệu không cân bằng: '
                . 'Đã thu ' . number_format($currentEffective)
                . ' + Thu ' . number_format($chargeAmount)
                . ' + Giảm trừ ' . number_format($discountAmount)
                . ' + Công nợ ' . number_format(max(0, $debtAfter))
                . ' = ' . number_format($balance)
                . ' ≠ Phải đóng ' . number_format($mustCharge), 422);
        }

        u::insertSimpleRow([
            'agreement_id' => data_get($agreement, 'id'),
            'student_id' => data_get($agreement, 'student_id'),
            'branch_id' => data_get($agreement, 'branch_id'),
            'cm_id' => data_get($agreement, 'cm_id'),
            'ec_id' => data_get($agreement, 'ec_id'),
            'method' => data_get($tmp, 'method'),
            'must_charge' => $mustCharge,
            'amount' => $chargeAmount,
            'total' => $totalCharged + $chargeAmount,
            'debt' => max(0, $debtAfter),
            'charge_date' => data_get($tmp, 'charge_date'),
            'note' => data_get($tmp, 'note'),
            'created_at' => date('Y-m-d H:i:s'),
            'creator_id' => $actorId,
            'type' => 1,
        ], 'payments');

        $this->updateAgreementAfterCharge($agreement, $tmp, $chargeAmount, $debtAfter, $actorId);

        (new ReportsController())->updateSalaryMonthAll(data_get($agreement, 'id'));
        u::addLogAgreements(data_get($agreement, 'id'));
        ChargesController::processContractsByAgreement(data_get($agreement, 'id'));

        return $this->result(1, 'OK');
    }

    private function updateAgreementAfterCharge($agreement, $tmp, int $chargeAmount, int $debtAfter, int $actorId): void
    {
        $chargeDate = date('Y-m-d', strtotime(data_get($tmp, 'charge_date')));
        $data = [
            'total_charged' => (int) data_get($agreement, 'total_charged') + $chargeAmount,
            'last_pay_date' => $chargeDate,
            'updated_at' => date('Y-m-d H:i:s'),
            'updator_id' => $actorId,
        ];

        if ($debtAfter <= 0) {
            // Thu đủ: count_recharge = 1 nếu đóng đủ sau buổi thứ 8
            $first8th = data_get($agreement, 'first_8th_session_date') ?? null;
            $data += [
                'status' => 3,
                'debt_amount' => 0,
                'full_fee_date' => $chargeDate,
                'count_recharge' => (!empty($first8th) && $chargeDate > $first8th) ? 1 : 0,
            ];
            $log = 'Thu đủ phí cho hợp đồng - ' . data_get($agreement, 'code');
        } else {
            $data += ['status' => 2, 'debt_amount' => $debtAfter];
            $log = 'Đặt cọc ' . u::formatCurrency($chargeAmount) . ' cho hợp đồng - ' . data_get($agreement, 'code');
        }

        u::updateSimpleRow($data, ['id' => data_get($agreement, 'id')], 'agreements');
        LogStudents::logAdd(data_get($agreement, 'student_id'), $log, $actorId);
    }

    private function approveReserveCharge($tmp, int $actorId): array
    {
        $reserve = u::getObject(['id' => data_get($tmp, 'agreement_id')], 'reserves');
        $chargeAmount = (int) data_get($tmp, 'charge_amount');
        $newTotal = (int) data_get($reserve, 'total_charged') + $chargeAmount;
        $debtAmount = (int) data_get($reserve, 'must_charge') - $newTotal;

        u::insertSimpleRow([
            'agreement_id' => data_get($reserve, 'id'),
            'student_id' => data_get($reserve, 'student_id'),
            'branch_id' => data_get($reserve, 'branch_id'),
            'method' => data_get($tmp, 'method'),
            'must_charge' => data_get($reserve, 'must_charge'),
            'amount' => $chargeAmount,
            'total' => $newTotal,
            'debt' => $debtAmount,
            'charge_date' => data_get($tmp, 'charge_date'),
            'note' => data_get($tmp, 'note'),
            'created_at' => date('Y-m-d H:i:s'),
            'creator_id' => $actorId,
            'type' => 2,
        ], 'payments');

        $data = [
            'total_charged' => $newTotal,
            'debt_amount' => $debtAmount,
            'updated_at' => date('Y-m-d H:i:s'),
            'updator_id' => $actorId,
        ];
        if ($debtAmount == 0) {
            u::updateSimpleRow($data + ['status' => 6], ['id' => data_get($reserve, 'id')], 'reserves');
            LogStudents::logAdd(data_get($reserve, 'student_id'), 'Thu đủ phí bảo lưu ', $actorId);
            $this->processPaidReserve($reserve);
        } else {
            u::updateSimpleRow($data, ['id' => data_get($reserve, 'id')], 'reserves');
            LogStudents::logAdd(data_get($reserve, 'student_id'), 'Thu phí bảo lưu ', $actorId);
        }

        return $this->result(1, 'OK');
    }

    private function processPaidReserve($reserve): void
    {
        if (data_get($reserve, 'start_date') > date('Y-m-d')) {
            u::insertSimpleRow([
                'student_id' => data_get($reserve, 'student_id'),
                'data_id' => data_get($reserve, 'id'),
                'type' => 1,
                'status' => 1,
                'created_at' => date('Y-m-d H:i:s'),
                'processed_at' => data_get($reserve, 'start_date'),
            ], 'student_waitting_process');
            return;
        }
        (new ReservesController())->processReserve(data_get($reserve, 'id'));
    }

    private function result(int $status, string $message, int $http = 200): array
    {
        return ['status' => $status, 'message' => $message, 'http' => $http];
    }
}
