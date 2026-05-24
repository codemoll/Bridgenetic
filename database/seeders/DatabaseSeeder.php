<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Customer;
use App\Models\Fee;
use App\Models\Merchant;
use App\Models\SystemSetting;
use App\Models\VirtualAccount;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create Admin
        Admin::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@gateway.com')],
            [
                'name' => 'Super Admin',
                'password' => env('ADMIN_PASSWORD', 'password'),
                'role' => 'super_admin',
            ]
        );

        // Create sample merchant
        $merchant = Merchant::updateOrCreate(
            ['business_email' => 'demo@business.com'],
            [
                'business_name' => 'Demo Business Ltd',
                'phone' => '08012345678',
                'password' => 'password123',
                'api_key' => 'gw_live_' . Str::random(32),
                'secret_key' => 'gw_secret_' . Str::random(40),
                'webhook_url' => 'https://example.com/webhooks/gateway',
                'available_balance' => 150000.00,
                'status' => 'active',
                'kyc_status' => 'approved',
                'email_verified_at' => now(),
            ]
        );

        // Create sample customers
        $customer = Customer::updateOrCreate(
            ['merchant_id' => $merchant->id, 'external_customer_id' => 'CUST-001'],
            [
                'customer_name' => 'John Doe',
                'customer_email' => 'john@example.com',
                'customer_phone' => '08098765432',
            ]
        );

        VirtualAccount::updateOrCreate(
            ['merchant_id' => $merchant->id, 'account_number' => '8012345678'],
            [
                'customer_id' => $customer->id,
                'account_name' => 'John Doe/Demo Business',
                'bank_name' => 'Wema Bank',
                'provider_reference' => 'BGN-REF-001',
                'provider_name' => 'flutterwave',
                'status' => 'active',
            ]
        );

        // System settings
        SystemSetting::set('platform_name', 'Bridgenetic');
        SystemSetting::set('platform_fee_percentage', '1.5', 'fees');
        SystemSetting::set('platform_fee_flat', '10', 'fees');
        SystemSetting::set('withdrawal_fee', '50', 'fees');
        SystemSetting::set('min_withdrawal', '1000', 'limits');
        SystemSetting::set('max_withdrawal', '10000000', 'limits');

        // Fees
        Fee::updateOrCreate(['name' => 'Deposit Fee'], ['type' => 'percentage', 'value' => 1.5, 'is_active' => true]);
        Fee::updateOrCreate(['name' => 'Flat Fee'], ['type' => 'flat', 'value' => 10, 'is_active' => true]);
        Fee::updateOrCreate(['name' => 'Withdrawal Fee'], ['type' => 'flat', 'value' => 50, 'is_active' => true]);
    }
}
