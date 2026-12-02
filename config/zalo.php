<?php

/*
|--------------------------------------------------------------------------
| Tích hợp Zalo Official Account (OA)
|--------------------------------------------------------------------------
| Bật khi khai báo đủ ZALO_APP_ID + ZALO_APP_SECRET trong .env.
| Không khai báo (hoặc ZALO_ENABLED=false) → toàn bộ tính năng Zalo bị ẩn,
| hệ thống giữ nguyên luồng cũ (sao chép link / tin nhắn gửi thủ công).
|
| - ZALO_APP_ID / ZALO_APP_SECRET: ứng dụng tạo tại developers.zalo.me (mục "Thông tin ứng dụng").
| - ZALO_OA_SECRET_KEY: "OA Secret Key" ở mục Webhook của ứng dụng – dùng xác thực chữ ký webhook.
|   Không có key này thì webhook bị bỏ qua (không nhận tin nhắn / không tự liên kết).
| - ZALO_SITE_VERIFICATION: mã xác thực tên miền (file zalo_verifier<MÃ>.html) – không bắt buộc.
| Token truy cập OA KHÔNG đặt ở .env: quản trị viên bấm "Liên kết OA" trên màn Cấu hình Zalo OA,
| hệ thống tự lưu (mã hoá) và tự làm mới (cron zalo:refreshToken).
*/

return [
    'enabled' => env('ZALO_ENABLED', true),
    'app_id' => env('ZALO_APP_ID', ''),
    'app_secret' => env('ZALO_APP_SECRET', ''),
    'oa_secret_key' => env('ZALO_OA_SECRET_KEY', ''),
    'site_verification' => env('ZALO_SITE_VERIFICATION', ''),

    'oauth_url' => 'https://oauth.zaloapp.com/v4/oa/permission',
    'token_url' => 'https://oauth.zaloapp.com/v4/oa/access_token',
    'openapi_url' => 'https://openapi.zalo.me',
    'zns_url' => 'https://business.openapi.zalo.me/message/template',
    'timeout' => 20,
];
