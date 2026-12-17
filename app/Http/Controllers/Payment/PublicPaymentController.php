<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Providers\UtilityServiceProvider as u;
use App\Services\Payment\PaymentLinkService;
use Illuminate\Http\Request;

/**
 * Trang thanh toán công khai cho học viên: /pay/{token} (không cần đăng nhập)
 */
class PublicPaymentController extends Controller
{
    use ServesQrImage;

    /** @var PaymentLinkService */
    private $links;

    public function __construct(PaymentLinkService $links)
    {
        $this->links = $links;
    }

    public function show(Request $request, $token)
    {
        [$link, $agreement] = $this->resolve($token);
        if (!$link) {
            return response()->json((object) ['status' => 0, 'message' => 'Link thanh toán không hợp lệ.']);
        }
        u::updateSimpleRow(['last_accessed_at' => date('Y-m-d H:i:s')], ['id' => $link->id], 'agreement_payment_links');

        $amount = $request->filled('amount') ? (int) $request->amount : (int) $agreement->debt;
        $error = $this->links->validateAmount($amount, $agreement);

        return response()->json((object) [
            'status' => 1,
            'message' => $error ?: '',
            'data' => [
                'agreement' => [
                    'code' => $agreement->code,
                    'student_name' => $agreement->student_name,
                    'product_name' => $agreement->product_name,
                    'tuition_fee_name' => $agreement->tuition_fee_name,
                    'branch_name' => $agreement->branch_name,
                    'must_charge' => (int) $agreement->must_charge,
                    'debt' => (int) $agreement->debt,
                ],
                'transfer' => $error ? null : $this->links->transferInfo($link, $agreement, $amount),
            ],
        ]);
    }

    public function qr(Request $request, $token)
    {
        [$link, $agreement] = $this->resolve($token);
        if (!$link) {
            return response()->json((object) ['status' => 0, 'message' => 'Link thanh toán không hợp lệ.'], 404);
        }
        $amount = $request->filled('amount') ? (int) $request->amount : (int) $agreement->debt;
        if ($error = $this->links->validateAmount($amount, $agreement)) {
            return response()->json((object) ['status' => 0, 'message' => $error], 422);
        }

        return $this->qrImageResponse($this->links->transferInfo($link, $agreement, $amount)['qr_url']);
    }

    private function resolve($token): array
    {
        $link = $this->links->findByToken((string) $token);
        $agreement = $link ? $this->links->agreementSummary((int) $link->agreement_id) : null;

        return $agreement ? [$link, $agreement] : [null, null];
    }
}
