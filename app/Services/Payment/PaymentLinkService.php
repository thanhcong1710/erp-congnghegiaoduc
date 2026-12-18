<?php

namespace App\Services\Payment;

use App\Providers\UtilityServiceProvider as u;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Link thanh toán công khai + thông tin QR chuyển khoản (VietQR) cho hợp đồng.
 * Link không hết hạn: số tiền tối đa luôn = công nợ hiện tại của hợp đồng.
 */
class PaymentLinkService
{
    public function getOrCreate(int $agreementId, int $actorId)
    {
        $link = u::getObject(['agreement_id' => $agreementId], 'agreement_payment_links');
        if ($link) {
            return $link;
        }

        try {
            u::insertSimpleRow([
                'agreement_id' => $agreementId,
                'token' => Str::random(40),
                'transfer_code' => $this->generateTransferCode(),
                'creator_id' => $actorId,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ], 'agreement_payment_links');
        } catch (QueryException $e) {
            // 2 request tạo link cùng lúc → unique agreement_id chặn bản thứ 2, dùng lại bản đã tạo
            $link = u::getObject(['agreement_id' => $agreementId], 'agreement_payment_links');
            if (!$link) {
                throw $e;
            }
            return $link;
        }

        return u::getObject(['agreement_id' => $agreementId], 'agreement_payment_links');
    }

    public function findByToken(string $token)
    {
        if (!preg_match('/^[A-Za-z0-9]{40}$/', $token)) {
            return null;
        }
        return u::getObject(['token' => $token], 'agreement_payment_links');
    }

    public function findByTransferCode(string $code)
    {
        return u::getObject(['transfer_code' => strtoupper($code)], 'agreement_payment_links');
    }

    /**
     * Thông tin hợp đồng hiển thị cho học viên (chỉ các trường cần thiết)
     */
    public function agreementSummary(int $agreementId)
    {
        $row = DB::selectOne("SELECT a.id, a.code, a.branch_id, a.must_charge, a.total_charged, a.discount_amount,
                a.received_amount, a.transferred_amount, a.status, s.name AS student_name, s.lms_code,
                (SELECT name FROM products WHERE id = a.product_id) AS product_name,
                (SELECT name FROM tuition_fee WHERE id = a.tuition_fee_id) AS tuition_fee_name,
                (SELECT name FROM branches WHERE id = a.branch_id) AS branch_name
            FROM agreements AS a LEFT JOIN students AS s ON s.id = a.student_id
            WHERE a.id = ?", [$agreementId]);
        if ($row) {
            $row->debt = ChargeApprovalService::remainingDebt($row);
        }
        return $row;
    }

    /**
     * Tài khoản nhận tiền: ưu tiên tài khoản của chi nhánh, không có thì dùng mặc định
     */
    public function bankAccountFor($branchId)
    {
        return DB::selectOne("SELECT * FROM bank_accounts WHERE status = 1
            AND (branch_id = ? OR branch_id IS NULL) ORDER BY branch_id IS NULL, id LIMIT 1", [(int) $branchId]);
    }

    /**
     * Thông tin chuyển khoản + URL ảnh QR + đoạn text để copy gửi Zalo
     */
    /**
     * QR không gắn sẵn số tiền: học viên tự nhập, hệ thống xác định đặt cọc / đủ phí theo số tiền thực nhận
     */
    public function transferInfo($link, $agreement): array
    {
        $bank = $this->bankAccountFor($agreement->branch_id);
        $publicUrl = rtrim(config('payment.public_url'), '/') . '/pay/' . $link->token;
        $info = [
            'bank' => $bank ? [
                'bank_code' => $bank->bank_code,
                'bank_name' => $bank->bank_name,
                'account_no' => $bank->account_no,
                'account_name' => $bank->account_name,
            ] : null,
            'debt' => (int) $agreement->debt,
            'content' => $link->transfer_code,
            'public_url' => $publicUrl,
            'qr_url' => $bank ? $this->vietQrUrl($bank, $link->transfer_code) : null,
        ];
        $info['share_text'] = $this->shareText($info, $agreement);

        return $info;
    }

    /**
     * Số tiền hợp lệ: 0 < amount <= công nợ (không giới hạn mức cọc tối thiểu)
     */
    /**
     * Hợp đồng còn nhận thanh toán: còn hiệu lực và còn công nợ
     */
    public function validatePayable($agreement): ?string
    {
        // status = 0: hợp đồng không còn hiệu lực (code cũ đều lọc status > 0)
        if ((int) $agreement->status <= 0) {
            return 'Hợp đồng không còn hiệu lực, không thể thanh toán.';
        }
        if ((int) $agreement->debt <= 0) {
            return 'Hợp đồng đã thanh toán đủ, không còn công nợ.';
        }
        return null;
    }

    /**
     * Số tiền thực nhận hợp lệ: 0 < amount <= công nợ (dùng khi đối soát giao dịch)
     */
    public function validateAmount(int $amount, $agreement): ?string
    {
        if ($error = $this->validatePayable($agreement)) {
            return $error;
        }
        if ($amount <= 0) {
            return 'Số tiền thanh toán phải lớn hơn 0.';
        }
        if ($amount > (int) $agreement->debt) {
            return 'Số tiền vượt quá công nợ còn lại (' . number_format($agreement->debt) . 'đ).';
        }
        return null;
    }

    public function vietQrUrl($bank, string $content): string
    {
        // Không truyền amount → app ngân hàng để học viên tự nhập số tiền
        return sprintf(
            'https://img.vietqr.io/image/%s-%s-%s.png?addInfo=%s&accountName=%s',
            rawurlencode($bank->bank_code),
            rawurlencode($bank->account_no),
            config('payment.vietqr_template', 'compact2'),
            rawurlencode($content),
            rawurlencode($bank->account_name)
        );
    }

    private function shareText(array $info, $agreement): string
    {
        $lines = ['THÔNG TIN CHUYỂN KHOẢN HỌC PHÍ'];
        $lines[] = 'Học viên: ' . $agreement->student_name . ' - HĐ ' . $agreement->code;
        if ($info['bank']) {
            $lines[] = 'Ngân hàng: ' . $info['bank']['bank_name'];
            $lines[] = 'Số tài khoản: ' . $info['bank']['account_no'];
            $lines[] = 'Chủ tài khoản: ' . $info['bank']['account_name'];
        }
        $lines[] = 'Số tiền còn phải đóng: ' . number_format($info['debt'], 0, ',', '.') . 'đ (có thể chuyển toàn bộ hoặc một phần)';
        $lines[] = 'Nội dung CK: ' . $info['content'] . ' (vui lòng giữ nguyên)';
        $lines[] = 'Quét QR / thanh toán tại: ' . $info['public_url'];

        return implode("\n", $lines);
    }

    private function generateTransferCode(): string
    {
        // Bỏ các ký tự dễ nhầm (0/O, 1/I/L) khi khách gõ tay
        $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
        do {
            $code = config('payment.transfer_prefix', 'CHAM');
            for ($i = 0; $i < 8; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (u::getObject(['transfer_code' => $code], 'agreement_payment_links'));

        return $code;
    }
}
