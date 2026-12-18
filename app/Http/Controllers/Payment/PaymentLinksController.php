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
     * Thông tin thanh toán (QR không kèm số tiền, học viên tự nhập)
     */
    public function show(Request $request, $agreementId)
    {
        $agreement = $this->links->agreementSummary((int) $agreementId);
        if (!$agreement) {
            return response()->json((object) ['status' => 0, 'message' => 'Hợp đồng không tồn tại.']);
        }

        $link = $this->links->getOrCreate((int) $agreementId, (int) Auth::user()->id);
        $error = $this->links->validatePayable($agreement);

        return response()->json((object) [
            'status' => $error ? 0 : 1,
            'message' => $error ?: '',
            'data' => [
                'agreement' => $agreement,
                'transfer' => $error ? null : $this->links->transferInfo($link, $agreement),
            ],
        ]);
    }

    public function qr(Request $request, $agreementId)
    {
        $agreement = $this->links->agreementSummary((int) $agreementId);
        if (!$agreement) {
            return response()->json((object) ['status' => 0, 'message' => 'Hợp đồng không tồn tại.'], 404);
        }
        if ($error = $this->links->validatePayable($agreement)) {
            return response()->json((object) ['status' => 0, 'message' => $error], 422);
        }

        $link = $this->links->getOrCreate((int) $agreementId, (int) Auth::user()->id);
        return $this->qrImageResponse($this->links->transferInfo($link, $agreement)['qr_url']);
    }
}
