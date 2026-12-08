<?php

$rootDir = dirname(__DIR__, 2);

return [
    'default' => 'public',
    'disks' => [
        'public' => [
            'root' => $rootDir . '/public/storage',
            'url_prefix' => '/storage',
        ],
        'local' => [
            'root' => $rootDir . '/storage/app',
            'url_prefix' => null,
        ],
    ],
    'upload' => [
        'max_size' => 2 * 1024 * 1024, // 2 MB
        'allowed_mimes' => [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ],
    ],
];
