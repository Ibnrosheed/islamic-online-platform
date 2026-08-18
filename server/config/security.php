<?php
declare(strict_types=1);

return [
    'headers' => [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'SAMEORIGIN',
        'X-XSS-Protection' => '1; mode=block',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
    ],
    'uploads' => [
        'storage_path' => dirname(__DIR__) . '/storage/uploads',
        'max_file_size_bytes' => 10 * 1024 * 1024, // 10MB
        'allowed_mimes' => [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/webp',
            'audio/mpeg',
            'audio/mp3',
            'video/mp4',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ],
    ],
    'rate_limiting' => [
        'default_limit' => 60,
        'default_window_seconds' => 60,
    ]
];
