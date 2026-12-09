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
];
