<?php

return [
    'defaults' => [
        'guard' => 'merchant',
        'passwords' => 'merchants',
    ],

    'guards' => [
        'merchant' => [
            'driver' => 'session',
            'provider' => 'merchants',
        ],
        'admin' => [
            'driver' => 'session',
            'provider' => 'admins',
        ],
        'sanctum' => [
            'driver' => 'sanctum',
            'provider' => 'merchants',
        ],
    ],

    'providers' => [
        'merchants' => [
            'driver' => 'eloquent',
            'model' => App\Models\Merchant::class,
        ],
        'admins' => [
            'driver' => 'eloquent',
            'model' => App\Models\Admin::class,
        ],
    ],

    'passwords' => [
        'merchants' => [
            'provider' => 'merchants',
            'table' => 'password_reset_tokens',
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    'password_timeout' => 10800,
];
