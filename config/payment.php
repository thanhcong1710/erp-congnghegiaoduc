<?php

/**
 * Thanh toán QR chuyển khoản + tự động đối soát / duyệt phiếu thu
 */
return [
    // Tiền tố mã chuyển khoản (chỉ chữ in hoa + số, ngân hàng hay xoá ký tự đặc biệt)
    'transfer_prefix' => env('PAYMENT_TRANSFER_PREFIX', 'CHAM'),

    // Template ảnh VietQR: compact | compact2 | qr_only | print
    'vietqr_template' => env('PAYMENT_VIETQR_TEMPLATE', 'compact2'),

    // Domain FE để ghép link công khai (mặc định APP_URL)
    'public_url' => env('PAYMENT_PUBLIC_URL', env('APP_URL')),

    // User hệ thống ghi nhận là người tạo / duyệt phiếu thu tự động
    'system_user_id' => (int) env('PAYMENT_SYSTEM_USER_ID', 1),

    // Bật tự duyệt phiếu thu khi khớp giao dịch (tắt = chỉ tạo phiếu chờ KT duyệt)
    'auto_approve' => (bool) env('PAYMENT_AUTO_APPROVE', false),

    // Bật cron đọc email ngân hàng mỗi phút
    'fetch_enabled' => (bool) env('PAYMENT_FETCH_ENABLED', false),

    // Đọc email báo biến động số dư qua Gmail API (OAuth, quyền chỉ đọc)
    'gmail' => [
        'client_id' => env('PAYMENT_GMAIL_CLIENT_ID'),
        'client_secret' => env('PAYMENT_GMAIL_CLIENT_SECRET'),
        'refresh_token' => env('PAYMENT_GMAIL_REFRESH_TOKEN'),
        'redirect_uri' => env('PAYMENT_GMAIL_REDIRECT_URI', 'http://localhost'),
        // Số ngày quét lại (đã xử lý thì bỏ qua theo message_id)
        'lookback_days' => (int) env('PAYMENT_GMAIL_LOOKBACK_DAYS', 3),
        'max_messages' => 200,
    ],

    // MBBank: địa chỉ gửi + domain DKIM hợp lệ (chống email giả mạo)
    'mbbank' => [
        'senders' => array_filter(explode(',', env('PAYMENT_MBBANK_SENDERS', 'mbbank.com.vn'))),
        'dkim_domains' => array_filter(explode(',', env('PAYMENT_MBBANK_DKIM_DOMAINS', 'mbbank.com.vn'))),
    ],
];
