<?php

namespace App\Console\Commands;

use App\Services\Payment\Gmail\GmailClient;
use Illuminate\Console\Command;

/**
 * Lấy refresh token Gmail (chạy 1 lần khi cài đặt) → dán vào PAYMENT_GMAIL_REFRESH_TOKEN
 */
class BankGmailAuth extends Command
{
    protected $signature = 'bank:gmail-auth';

    protected $description = 'Cấp quyền đọc Gmail (chỉ đọc) để lấy refresh token cho đối soát ngân hàng';

    public function handle(GmailClient $gmail)
    {
        if (!config('payment.gmail.client_id') || !config('payment.gmail.client_secret')) {
            $this->error('Thiếu PAYMENT_GMAIL_CLIENT_ID / PAYMENT_GMAIL_CLIENT_SECRET trong .env');
            return 1;
        }
        $this->line('1. Mở link sau bằng trình duyệt, đăng nhập Gmail nhận thông báo MBBank và cho phép:');
        $this->line($gmail->authUrl());
        $this->line('2. Trình duyệt chuyển tới http://localhost/?code=... (trang lỗi là bình thường) → copy giá trị code.');
        $code = trim(urldecode((string) $this->ask('Dán code')));

        $token = $gmail->exchangeCode($code);
        if (empty($token['refresh_token'])) {
            $this->error('Không nhận được refresh_token. Hãy thu hồi quyền ứng dụng trong tài khoản Google rồi chạy lại.');
            return 1;
        }
        $this->info('Thêm vào .env:');
        $this->line('PAYMENT_GMAIL_REFRESH_TOKEN=' . $token['refresh_token']);

        return 0;
    }
}
