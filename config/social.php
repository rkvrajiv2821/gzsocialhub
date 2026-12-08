<?php

return [
    // Timestamps are stored in UTC and shown in this timezone.
    'display_timezone' => env('SOCIAL_DISPLAY_TIMEZONE', 'Asia/Kolkata'),

    'media' => [
        'max_kilobytes' => 8192,
        'max_pixels' => 40_000_000,
        // How long a signed media link stays valid for a platform to fetch it.
        'public_link_minutes' => 120,
    ],

    // Used once by `php artisan app:install` to create the first administrator.
    'admin' => [
        'name' => env('ADMIN_NAME', 'Administrator'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    // One Meta app serves both Facebook Pages and Instagram professional accounts.
    'meta' => [
        'app_id' => env('META_APP_ID'),
        'app_secret' => env('META_APP_SECRET'),
        'version' => env('META_GRAPH_VERSION', 'v27.0'),
    ],

    'threads' => [
        'app_id' => env('THREADS_APP_ID'),
        'app_secret' => env('THREADS_APP_SECRET'),
    ],

    'pinterest' => [
        'app_id' => env('PINTEREST_APP_ID'),
        'app_secret' => env('PINTEREST_APP_SECRET'),
    ],
];
