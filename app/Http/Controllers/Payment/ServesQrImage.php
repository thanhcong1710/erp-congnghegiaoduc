<?php

namespace App\Http\Controllers\Payment;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Trả ảnh QR qua domain của hệ thống (proxy VietQR) để FE copy ảnh vào clipboard / chia sẻ Zalo
 */
trait ServesQrImage
{
    protected function qrImageResponse(?string $qrUrl)
    {
        if (!$qrUrl) {
            return response()->json((object) ['status' => 0, 'message' => 'Chưa cấu hình tài khoản ngân hàng nhận tiền.'], 422);
        }

        $png = Cache::remember('payment_qr_' . md5($qrUrl), 86400, function () use ($qrUrl) {
            $res = Http::timeout(10)->get($qrUrl);
            return $res->successful() ? base64_encode($res->body()) : null;
        });
        if (!$png) {
            Cache::forget('payment_qr_' . md5($qrUrl));
            return response()->json((object) ['status' => 0, 'message' => 'Không tạo được ảnh QR, vui lòng thử lại.'], 502);
        }

        return response(base64_decode($png), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
