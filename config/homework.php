<?php

/**
 * Cấu hình module Bài tập về nhà (Homework)
 */
return [
    // Sản phẩm áp dụng
    'products' => [
        'speaking' => 28, // Toeic Speaking
        'writing' => 29,  // Toeic Writing
    ],

    // Disk lưu media (xem config/filesystems.php)
    'disk' => env('HOMEWORK_DISK', 'r2'),

    // Giới hạn upload bài nộp
    'max_upload_mb' => (int) env('HOMEWORK_MAX_UPLOAD_MB', 200),
    'allowed_mimes' => [
        'video/mp4', 'video/webm', 'video/quicktime',
        'audio/mpeg', 'audio/mp4', 'audio/webm', 'audio/wav', 'audio/x-m4a',
        'image/jpeg', 'image/png', 'image/webp',
    ],
    'max_uploads_per_day' => (int) env('HOMEWORK_MAX_UPLOADS_PER_DAY', 30),

    // Thời hạn presigned URL (phút)
    'presign_upload_ttl' => 15,
    'presign_download_ttl' => 30,

    // Thời hạn link học viên (ngày, 0 = không hết hạn)
    'student_link_ttl_days' => (int) env('HOMEWORK_LINK_TTL_DAYS', 180),

    // AI gợi ý chấm bài (Gemini – API key theo config/ai.php)
    'ai' => [
        // Key Gemini riêng cho chấm bài (tài khoản tính tiền theo lượt), tách khỏi AI chatbot
        'api_key' => env('HOMEWORK_AI_API_KEY', env('GEMINI_API_KEY')),
        // Gọi thẳng Google (File API upload video không đi qua proxy được)
        'api_url' => env('HOMEWORK_AI_API_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        // Proxy riêng (nếu thật sự cần) – KHÔNG dùng chung proxy của chatbot
        'http_proxy' => env('HOMEWORK_AI_HTTP_PROXY'),
        'model' => env('HOMEWORK_AI_MODEL', env('GEMINI_MODEL', 'gemini-2.5-flash')),
        'prompt_version' => 'v1',
        'thinking_budget' => (int) env('HOMEWORK_AI_THINKING_BUDGET', 0), // 0 = tắt "suy nghĩ" để tiết kiệm token
        'sync_max_questions' => 6, // chấm ≤ N câu thì trả kết quả ngay, nhiều hơn thì chạy nền

        // Đơn giá bán cho khách (VNĐ/lượt) – 1 lượt = 1 bài nộp; VIDEO tối đa video_minutes_per_unit phút/lượt
        'price_text_vnd' => (int) env('HOMEWORK_AI_PRICE_TEXT', 2000),
        'price_video_vnd' => (int) env('HOMEWORK_AI_PRICE_VIDEO', 5000),
        'video_minutes_per_unit' => 10,

        // Hạn mức lượt tính tiền mỗi tháng (0 = không giới hạn)
        'quota_text_monthly' => (int) env('HOMEWORK_AI_QUOTA_TEXT', 0),
        'quota_video_monthly' => (int) env('HOMEWORK_AI_QUOTA_VIDEO', 0),

        // Giá Gemini (USD / 1 triệu token) để tính chi phí thực tế nội bộ
        'usd_per_m_input' => (float) env('HOMEWORK_AI_USD_INPUT', 0.30),
        'usd_per_m_audio' => (float) env('HOMEWORK_AI_USD_AUDIO', 1.00),
        'usd_per_m_output' => (float) env('HOMEWORK_AI_USD_OUTPUT', 2.50),
        'usd_vnd_rate' => (int) env('HOMEWORK_AI_USD_VND', 26000),
    ],
];
