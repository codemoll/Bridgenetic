<?php

namespace App\Console\Commands;

use App\Models\Provider;
use App\Models\SystemSetting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class SeedProvidersFromConfig extends Command
{
    protected $signature = 'providers:seed-from-config';
    protected $description = 'Seed provider records from .env/config files into the database';

    public function handle(): int
    {
        // Flutterwave — primary/default provider
        // Column mapping:
        //   api_key       → FLUTTERWAVE_SECRET_KEY
        //   secret_key    → FLUTTERWAVE_PUBLIC_KEY
        //   webhook_secret → FLUTTERWAVE_WEBHOOK_SECRET_HASH
        //   encryption_key → FLUTTERWAVE_ENCRYPTION_KEY
        Provider::updateOrCreate(
            ['code' => 'flutterwave'],
            [
                'name' => 'Flutterwave',
                'base_url' => config('flutterwave.base_url', 'https://api.flutterwave.com'),
                'api_key' => config('flutterwave.secret_key', ''),
                'secret_key' => config('flutterwave.public_key', ''),
                'webhook_secret' => config('flutterwave.webhook_secret_hash', ''),
                'encryption_key' => config('flutterwave.encryption_key', ''),
                'is_active' => true,
                'status' => 'operational',
                'health_status' => 'operational',
                'uptime_percentage' => 99.9,
            ]
        );

        $this->info('✓ Flutterwave provider seeded (default)');

        // Set system settings for default and fallback providers
        SystemSetting::set('default_provider', 'flutterwave', 'platform');
        SystemSetting::set('fallback_provider', 'flutterwave', 'platform');

        $this->info('✓ System settings updated: default_provider=flutterwave, fallback_provider=flutterwave');

        // Seed access security settings (PIN stored hashed)
        $existingPin = SystemSetting::get('admin_access_pin');
        if (!$existingPin) {
            SystemSetting::set('admin_access_pin', Hash::make('199609'), 'security');
            $this->info('✓ Default admin access PIN seeded (hashed)');
        } else {
            $this->info('⊘ Admin access PIN already exists, skipping');
        }

        SystemSetting::set('admin_pin_lockout_minutes', SystemSetting::get('admin_pin_lockout_minutes', '5'), 'security');
        SystemSetting::set('admin_pin_max_attempts', SystemSetting::get('admin_pin_max_attempts', '5'), 'security');
        $this->info('✓ Access security lockout settings seeded');

        $this->info('');
        $this->info('Providers have been seeded from config. You can now manage them from /admin/providers');

        return Command::SUCCESS;
    }
}
