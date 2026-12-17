<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Services\Payment\PaymentLinkService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Nhân viên lấy link / QR thanh toán của hợp đồng (trong ERP)
 */
class PaymentLinksController extends Controller
{
    use ServesQrImage;

    /** @var PaymentLinkService */
    private $links;

    public function __construct(PaymentLinkService $links)
    {
        $this->links = $links;
    }

    /**
     * Thông tin thanh toán; amount bỏ trống = thanh toán toàn bộ công nợ
     */
    public function show(Request $request, $agreementId)
    {
        $agreement = $this->links->agreementSummary((int) $agreementId);
        if (!$agreement) {
            return response()->json((object) ['status' => 0, 'message' => 'Hợp đồng không tồn tại.']);
        }

        $link = $this->links->getOrCreate((int) $agreementId, (int) Auth::user()->id);
        $amount = $request->filled('amount') ? (int) $request->amount : (int) $agreement->debt;
        $error = $this->links->validateAmount($amount, $agreement);

        return response()->json((object) [
            'status' => $error ? 0 : 1,
            'message' => $error ?: '',
            'data' => [
                'agreement' => $agreement,
                'transfer' => $error ? null : $this->links->transferInfo($link, $agreement, $amount),
            ],
        ]);
    }

    public function qr(Request $request, $agreementId)
    {
        $agreement = $this->links->agreementSummary((int) $agreementId);
        if (!$agreement) {
            return response()->json((object) ['status' => 0, 'message' => 'Hợp đồng không tồn tại.'], 404);
        }
        $amount = $request->filled('amount') ? (int) $request->amount : (int) $agreement->debt;
        if ($error = $this->links->validateAmount($amount, $agreement)) {
            return response()->json((object) ['status' => 0, 'message' => $error], 422);
        }

        $link = $this->links->getOrCreate((int) $agreementId, (int) Auth::user()->id);
        return $this->qrImageResponse($this->links->transferInfo($link, $agreement, $amount)['qr_url']);
    }
}
