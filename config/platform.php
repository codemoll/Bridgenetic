<?php

return [
    // Provider Configuration
    'default_provider' => env('DEFAULT_PROVIDER', 'flutterwave'),
    'fallback_provider' => env('FALLBACK_PROVIDER', 'flutterwave'),

    // Fee Configuration
    'fee_percentage' => env('PLATFORM_FEE_PERCENTAGE', 1.5),
    'fee_flat' => env('PLATFORM_FEE_FLAT', 10),
    'withdrawal_fee' => env('WITHDRAWAL_FEE', 50),
    'min_withdrawal' => env('MIN_WITHDRAWAL', 1000),
    'max_withdrawal' => env('MAX_WITHDRAWAL', 10000000),

    // Currency
    'currency' => 'NGN',

    // Webhook retry delays (minutes)
    'webhook_retries' => [1, 5, 15, 30],
    'max_webhook_attempts' => 4,
];
