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
        // Câu tả tranh đơn giản → model rẻ hơn (để trống = dùng model chính).
        // Lưu ý 12/2026: gemini-2.5-flash-lite (rẻ) không còn cho tài khoản mới; gemini-3.5-flash-lite giá bằng 2.5-flash → để trống.
        'model_picture' => env('HOMEWORK_AI_MODEL_PICTURE', ''),
        'prompt_version' => 'v3',
        'thinking_budget' => (int) env('HOMEWORK_AI_THINKING_BUDGET', 0), // 0 = tắt "suy nghĩ" để tiết kiệm token
        'thinking_budget_essay' => (int) env('HOMEWORK_AI_THINKING_ESSAY', 1024), // chỉ essay mới bật suy nghĩ
        'sync_max_calls' => 2, // ≤ N lần gọi AI thì trả kết quả ngay, nhiều hơn thì chạy nền
        // Số câu tối đa trong 1 lần gọi theo dạng (essay chấm riêng từng bài để soát kỹ)
        'call_group_size' => ['picture' => 10, 'email' => 3, 'text' => 3, 'essay' => 1],
        // Mô tả tranh lưu sẵn thay cho gửi ảnh: approved = chỉ dùng mô tả đã duyệt | any = cả bản nháp | off
        'caption_mode' => env('HOMEWORK_AI_CAPTION_MODE', 'approved'),

        // Luật giới hạn điểm bằng code (sau khi AI chấm) – để điểm sát thực tế, không "rộng tay"
        'rules' => [
            'essay_words' => [150 => 3, 250 => 4],      // < 150 từ tối đa 3, < 250 từ tối đa 4
            'essay_lang_errors' => [10 => 3, 5 => 4],   // ≥ 10 lỗi ngữ pháp/từ vựng tối đa 3, ≥ 5 tối đa 4
            'essay_idea_errors' => [4 => 4],            // ≥ 4 lỗi mạch ý/nội dung tối đa 4
            'email_lang_errors' => [8 => 2, 4 => 3],
            'email_task_missing_max' => 2,              // thiếu yêu cầu Directions tối đa 2
            'picture_grammar_max' => 2,                 // có lỗi ngữ pháp tối đa 2
            'picture_keyword_missing_max' => 1,         // thiếu từ khoá / sai tranh tối đa 1
        ],

        // Chấm sẵn ban đêm bằng Gemini Batch API (rẻ hơn ~50%, trả kết quả trong vòng 24h)
        'batch_enabled' => (bool) env('HOMEWORK_AI_BATCH', false),
        'batch_lookback_days' => 3,
        'batch_max_requests' => 300,
        'batch_discount' => 0.5,

        // Đơn giá bán cho khách (VNĐ/lượt) – 1 lượt = 1 bài nộp; VIDEO tối đa video_minutes_per_unit phút/lượt
        'price_text_vnd' => (int) env('HOMEWORK_AI_PRICE_TEXT', 1000),
        'price_video_vnd' => (int) env('HOMEWORK_AI_PRICE_VIDEO', 3000),
        'video_minutes_per_unit' => 10,

        // Bảng giá (trang Hướng dẫn – chỉ admin/CEO xem). Giá gói là GIÁ TRỌN GÓI, đã gồm phí lưu trữ.
        // Lượt: 1 TEXT = 1 bài Writing của 1 học viên trong 1 buổi (mọi câu nhỏ); 1 VIDEO = 1 bài Speaking ≤ video_minutes_per_unit phút.
        'pricing' => [
            'active_package' => env('HOMEWORK_AI_PACKAGE', 'basic'), // gói trung tâm đang dùng
            'storage_vnd' => (int) env('HOMEWORK_STORAGE_PRICE', 1300000), // phần lưu trữ nằm trong mọi gói
            'storage' => [
                'capacity_gb' => 1024,       // dung lượng tối đa (1 TB)
                'avg_video_mb' => 120,       // dung lượng TB 1 video bài nộp (ước tính)
                'retention_months' => 12,    // giữ tối thiểu N tháng sau khi khoá kết thúc
            ],
            'packages' => [
                // Lượt số tròn; giá tính từ đơn giá lẻ (TEXT 1.000đ, VIDEO 3.000đ): Tiêu chuẩn giảm ~30% phần AI,
                // Nâng cao giảm ~41% (rẻ hơn thêm ~16%/lượt so với Tiêu chuẩn). Chi phí Gemini ước tính ≤ 60% phần AI.
                ['code' => 'basic', 'name' => 'Cơ bản', 'total_vnd' => 1300000, 'text' => 100, 'video' => 50, 'free' => true,
                    'fit' => 'Dùng thử AI hoặc chỉ chấm AI cho bài khó (~15% số bài)'],
                ['code' => 'standard', 'name' => 'Tiêu chuẩn', 'total_vnd' => 2490000, 'text' => 500, 'video' => 400, 'recommended' => true,
                    'fit' => 'Giáo viên dùng AI cho khoảng 60% số bài'],
                ['code' => 'pro', 'name' => 'Nâng cao', 'total_vnd' => 3290000, 'text' => 1000, 'video' => 800,
                    'fit' => 'Dùng AI cho mọi bài của khoảng 400 học viên (~185 Speaking + 230 Writing)'],
            ],
            'vat_note' => 'Giá chưa bao gồm VAT. Lượt chưa dùng hết không cộng dồn sang tháng sau.',
        ],

        // Hạn mức lượt tính tiền mỗi tháng (0 = không giới hạn)
        'quota_text_monthly' => (int) env('HOMEWORK_AI_QUOTA_TEXT', 0),
        'quota_video_monthly' => (int) env('HOMEWORK_AI_QUOTA_VIDEO', 0),

        // Giá Gemini (USD / 1 triệu token) để tính chi phí thực tế nội bộ
        'usd_per_m_input' => (float) env('HOMEWORK_AI_USD_INPUT', 0.30),
        'usd_per_m_audio' => (float) env('HOMEWORK_AI_USD_AUDIO', 1.00),
        'usd_per_m_output' => (float) env('HOMEWORK_AI_USD_OUTPUT', 2.50),
        'usd_per_m_cached' => (float) env('HOMEWORK_AI_USD_CACHED', 0.075), // token vào được cache (implicit caching)
        // Giá riêng model rẻ (USD / 1 triệu token) – model không có trong danh sách dùng giá mặc định ở trên
        'model_prices' => [
            'gemini-2.5-flash-lite' => ['input' => 0.10, 'audio' => 0.30, 'output' => 0.40, 'cached' => 0.01],
            'gemini-3.5-flash-lite' => ['input' => 0.30, 'audio' => 0.30, 'output' => 2.50, 'cached' => 0.03],
        ],
        'usd_vnd_rate' => (int) env('HOMEWORK_AI_USD_VND', 26000),
    ],
];
