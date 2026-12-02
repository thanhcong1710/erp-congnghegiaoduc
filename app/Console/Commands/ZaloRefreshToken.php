<?php

namespace App\Console\Commands;

use App\Services\Zalo\ZaloService;
use Illuminate\Console\Command;

/**
 * Làm mới access token Zalo OA (token sống ~25h, refresh token ~3 tháng và chỉ dùng được 1 lần).
 * Chạy mỗi giờ; chỉ gọi Zalo khi token sắp hết hạn (< 3h) hoặc có --force.
 * Chưa cấu hình / chưa liên kết OA → bỏ qua.
 */
class ZaloRefreshToken extends Command
{
    protected $signature = 'zalo:refreshToken {--force : Làm mới ngay}';
    protected $description = 'Làm mới access token Zalo OA';

    public function handle()
    {
        if (!ZaloService::connected()) {
            $this->line('Zalo OA chưa cấu hình hoặc chưa liên kết – bỏ qua');
            return 0;
        }
        $exp = strtotime((string)ZaloService::setting('access_expires_at'));
        if (!$this->option('force') && $exp && $exp > time() + 3 * 3600) {
            $this->line('Token còn hạn tới ' . date('d/m/Y H:i', $exp));
            return 0;
        }
        $r = ZaloService::refreshToken(true);
        $this->line($r['ok'] ? 'Đã làm mới token Zalo OA' : 'Lỗi: ' . $r['message']);
        return $r['ok'] ? 0 : 1;
    }
}
