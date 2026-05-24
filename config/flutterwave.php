<?php

// NOTE: These are fallback values. Provider credentials are now managed
// from the admin panel (/admin/providers). These config values are only
// used if no database record exists for this provider.

return [
    'base_url' => env('FLUTTERWAVE_BASE_URL', 'https://api.flutterwave.com'),
    'secret_key' => env('FLUTTERWAVE_SECRET_KEY', ''),
    'public_key' => env('FLUTTERWAVE_PUBLIC_KEY', ''),
    'webhook_secret_hash' => env('FLUTTERWAVE_WEBHOOK_SECRET_HASH', ''),
    'encryption_key' => env('FLUTTERWAVE_ENCRYPTION_KEY', ''),
];
