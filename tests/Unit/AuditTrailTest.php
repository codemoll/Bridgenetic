<?php

namespace Tests\Unit;

use App\Models\Admin;
use App\Models\ApiKey;
use App\Models\AuditLog;
use App\Models\Merchant;
use App\Models\MerchantKyc;
use App\Models\SystemSetting;
use App\Models\Withdrawal;
use App\Services\ApiKeyService;
use App\Traits\Auditable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuditTrailTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        // Prevent actual email/notification sending during tests
        Mail::fake();
        Notification::fake();
    }

    private function createAdmin(): Admin
    {
        return Admin::create([
            'name' => 'Test Admin',
            'email' => 'admin' . uniqid() . '@example.com',
            'password' => 'password123',
            'role' => 'super_admin',
        ]);
    }

    private function createMerchant(string $kycStatus = 'submitted'): Merchant
    {
        return Merchant::create([
            'business_name' => 'Test Business ' . uniqid(),
            'business_email' => 'test' . uniqid() . '@example.com',
            'phone' => '08012345678',
            'password' => 'password123',
            'status' => 'active',
            'kyc_status' => $kycStatus,
            'available_balance' => 10000.00,
            'pending_balance' => 0.00,
            'withdrawn_balance' => 0.00,
        ]);
    }

    // =========================================================================
    // Test audit log creation for KYC approvals
    // =========================================================================

    public function test_kyc_approval_creates_audit_log(): void
    {
        $admin = $this->createAdmin();

        $merchant = $this->createMerchant('submitted');
        MerchantKyc::create([
            'merchant_id' => $merchant->id,
            'business_type' => 'individual',
            'submitted_at' => now(),
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.kyc.approve', $merchant->slug));

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => Merchant::class,
            'auditable_id' => $merchant->id,
            'user_type' => 'admin',
            'user_id' => $admin->id,
            'action' => 'kyc_approved',
        ]);
    }

    public function test_kyc_approval_audit_log_captures_correct_fields(): void
    {
        $admin = $this->createAdmin();

        $merchant = $this->createMerchant('submitted');
        MerchantKyc::create([
            'merchant_id' => $merchant->id,
            'business_type' => 'individual',
            'submitted_at' => now(),
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.kyc.approve', $merchant->slug));

        $auditLog = AuditLog::where('action', 'kyc_approved')
            ->where('auditable_id', $merchant->id)
            ->first();

        $this->assertNotNull($auditLog);
        $this->assertEquals('admin', $auditLog->user_type);
        $this->assertEquals($admin->id, $auditLog->user_id);
        $this->assertEquals(Merchant::class, $auditLog->auditable_type);
        $this->assertEquals($merchant->id, $auditLog->auditable_id);
        $this->assertNotNull($auditLog->ip_address);
    }

    // =========================================================================
    // Test audit log creation for KYC rejections
    // =========================================================================

    public function test_kyc_rejection_creates_audit_log(): void
    {
        $admin = $this->createAdmin();

        $merchant = $this->createMerchant('submitted');
        MerchantKyc::create([
            'merchant_id' => $merchant->id,
            'business_type' => 'individual',
            'submitted_at' => now(),
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.kyc.reject', $merchant->slug), [
                'reason' => 'Invalid documents provided',
            ]);

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => Merchant::class,
            'auditable_id' => $merchant->id,
            'user_type' => 'admin',
            'user_id' => $admin->id,
            'action' => 'kyc_rejected',
        ]);
    }

    public function test_kyc_rejection_audit_log_records_reason_in_new_values(): void
    {
        $admin = $this->createAdmin();

        $merchant = $this->createMerchant('submitted');
        MerchantKyc::create([
            'merchant_id' => $merchant->id,
            'business_type' => 'individual',
            'submitted_at' => now(),
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.kyc.reject', $merchant->slug), [
                'reason' => 'Documents are blurry and unreadable',
            ]);

        $auditLog = AuditLog::where('action', 'kyc_rejected')
            ->where('auditable_id', $merchant->id)
            ->first();

        $this->assertNotNull($auditLog);
        $this->assertIsArray($auditLog->new_values);
        $this->assertEquals('Documents are blurry and unreadable', $auditLog->new_values['reason']);
    }

    // =========================================================================
    // Test audit log creation for API key generation
    // =========================================================================

    public function test_api_key_generation_creates_audit_log(): void
    {
        $merchant = $this->createMerchant('approved');

        $apiKeyService = new ApiKeyService();
        $result = $apiKeyService->generate($merchant, 'live');

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => Merchant::class,
            'auditable_id' => $merchant->id,
            'action' => 'api_key_generated',
        ]);
    }

    public function test_api_key_generation_audit_log_captures_correct_fields(): void
    {
        $merchant = $this->createMerchant('approved');

        $apiKeyService = new ApiKeyService();
        $result = $apiKeyService->generate($merchant, 'live');

        $auditLog = AuditLog::where('action', 'api_key_generated')
            ->where('auditable_id', $merchant->id)
            ->first();

        $this->assertNotNull($auditLog);
        $this->assertEquals(Merchant::class, $auditLog->auditable_type);
        $this->assertEquals($merchant->id, $auditLog->auditable_id);
        $this->assertEquals(Merchant::class, $auditLog->user_type);
        $this->assertEquals($merchant->id, $auditLog->user_id);
        $this->assertIsArray($auditLog->new_values);
        $this->assertEquals($merchant->id, $auditLog->new_values['merchant_id']);
        $this->assertEquals('api_key_generated', $auditLog->new_values['action']);
        $this->assertEquals('live', $auditLog->new_values['type']);
        $this->assertArrayHasKey('api_key_id', $auditLog->new_values);
        $this->assertArrayHasKey('timestamp', $auditLog->new_values);
    }

    public function test_api_key_generation_does_not_log_secret_in_plaintext(): void
    {
        $merchant = $this->createMerchant('approved');

        $apiKeyService = new ApiKeyService();
        $result = $apiKeyService->generate($merchant, 'live');

        $auditLog = AuditLog::where('action', 'api_key_generated')
            ->where('auditable_id', $merchant->id)
            ->first();

        $this->assertNotNull($auditLog);

        // Ensure the secret key is NOT stored in the audit log
        $serialized = json_encode($auditLog->new_values) . json_encode($auditLog->old_values);
        $this->assertStringNotContainsString($result['secret_key'], $serialized);
        $this->assertStringNotContainsString($result['api_key'], $serialized);
    }

    // =========================================================================
    // Test audit log creation for withdrawal approvals/rejections
    // =========================================================================

    public function test_withdrawal_approval_creates_audit_log(): void
    {
        $admin = $this->createAdmin();

        $merchant = $this->createMerchant('approved');
        $withdrawal = Withdrawal::create([
            'merchant_id' => $merchant->id,
            'amount' => 5000.00,
            'fee' => 50.00,
            'bank_name' => 'Access Bank',
            'account_number' => '0123456789',
            'account_name' => 'John Doe',
            'bank_code' => '044',
            'status' => 'pending',
            'reference' => 'WDR_' . uniqid(),
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.withdrawals.approve', $withdrawal->id));

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => Withdrawal::class,
            'auditable_id' => $withdrawal->id,
            'user_type' => 'admin',
            'user_id' => $admin->id,
            'action' => 'withdrawal_approved',
        ]);
    }

    public function test_withdrawal_approval_audit_log_records_old_and_new_status(): void
    {
        $admin = $this->createAdmin();

        $merchant = $this->createMerchant('approved');
        $withdrawal = Withdrawal::create([
            'merchant_id' => $merchant->id,
            'amount' => 5000.00,
            'fee' => 50.00,
            'bank_name' => 'Access Bank',
            'account_number' => '0123456789',
            'account_name' => 'John Doe',
            'bank_code' => '044',
            'status' => 'pending',
            'reference' => 'WDR_' . uniqid(),
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.withdrawals.approve', $withdrawal->id));

        $auditLog = AuditLog::where('action', 'withdrawal_approved')
            ->where('auditable_id', $withdrawal->id)
            ->first();

        $this->assertNotNull($auditLog);
        $this->assertIsArray($auditLog->old_values);
        $this->assertEquals('pending', $auditLog->old_values['status']);
        $this->assertIsArray($auditLog->new_values);
        $this->assertArrayHasKey('status', $auditLog->new_values);
    }

    public function test_withdrawal_rejection_creates_audit_log(): void
    {
        $admin = $this->createAdmin();

        $merchant = $this->createMerchant('approved');
        $withdrawal = Withdrawal::create([
            'merchant_id' => $merchant->id,
            'amount' => 5000.00,
            'fee' => 50.00,
            'bank_name' => 'Access Bank',
            'account_number' => '0123456789',
            'account_name' => 'John Doe',
            'bank_code' => '044',
            'status' => 'pending',
            'reference' => 'WDR_' . uniqid(),
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.withdrawals.reject', $withdrawal->id), [
                'reason' => 'Suspicious activity detected',
            ]);

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => Withdrawal::class,
            'auditable_id' => $withdrawal->id,
            'user_type' => 'admin',
            'user_id' => $admin->id,
            'action' => 'withdrawal_rejected',
        ]);
    }

    public function test_withdrawal_rejection_audit_log_records_reason(): void
    {
        $admin = $this->createAdmin();

        $merchant = $this->createMerchant('approved');
        $withdrawal = Withdrawal::create([
            'merchant_id' => $merchant->id,
            'amount' => 5000.00,
            'fee' => 50.00,
            'bank_name' => 'Access Bank',
            'account_number' => '0123456789',
            'account_name' => 'John Doe',
            'bank_code' => '044',
            'status' => 'pending',
            'reference' => 'WDR_' . uniqid(),
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.withdrawals.reject', $withdrawal->id), [
                'reason' => 'Suspicious activity detected',
            ]);

        $auditLog = AuditLog::where('action', 'withdrawal_rejected')
            ->where('auditable_id', $withdrawal->id)
            ->first();

        $this->assertNotNull($auditLog);
        $this->assertIsArray($auditLog->new_values);
        $this->assertEquals('rejected', $auditLog->new_values['status']);
        $this->assertEquals('Suspicious activity detected', $auditLog->new_values['reason']);
    }

    // =========================================================================
    // Test audit log creation for system setting changes
    // =========================================================================

    public function test_settings_change_creates_audit_log(): void
    {
        $admin = $this->createAdmin();

        // Set initial values
        SystemSetting::set('platform_fee_percentage', '1.5', 'platform');
        SystemSetting::set('platform_fee_flat', '10', 'platform');
        SystemSetting::set('withdrawal_fee', '50', 'platform');
        SystemSetting::set('min_withdrawal', '1000', 'platform');
        SystemSetting::set('max_withdrawal', '10000000', 'platform');
        SystemSetting::set('default_provider', 'flutterwave', 'platform');
        SystemSetting::set('fallback_provider', 'flutterwave', 'platform');
        SystemSetting::set('currency', 'NGN', 'platform');

        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update'), [
                'tab' => 'platform',
                'default_provider' => 'flutterwave',
                'fallback_provider' => 'flutterwave',
                'platform_fee_percentage' => '2.0',
                'platform_fee_flat' => '15',
                'withdrawal_fee' => '75',
                'min_withdrawal' => '500',
                'max_withdrawal' => '5000000',
                'currency' => 'NGN',
            ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'settings_updated_platform',
            'user_type' => 'admin',
            'user_id' => $admin->id,
        ]);
    }

    public function test_settings_change_records_old_and_new_values(): void
    {
        $admin = $this->createAdmin();

        // Set initial values
        SystemSetting::set('platform_fee_percentage', '1.5', 'platform');
        SystemSetting::set('platform_fee_flat', '10', 'platform');
        SystemSetting::set('withdrawal_fee', '50', 'platform');
        SystemSetting::set('min_withdrawal', '1000', 'platform');
        SystemSetting::set('max_withdrawal', '10000000', 'platform');
        SystemSetting::set('default_provider', 'flutterwave', 'platform');
        SystemSetting::set('fallback_provider', 'flutterwave', 'platform');
        SystemSetting::set('currency', 'NGN', 'platform');

        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update'), [
                'tab' => 'platform',
                'default_provider' => 'flutterwave',
                'fallback_provider' => 'flutterwave',
                'platform_fee_percentage' => '2.5',
                'platform_fee_flat' => '20',
                'withdrawal_fee' => '100',
                'min_withdrawal' => '2000',
                'max_withdrawal' => '8000000',
                'currency' => 'NGN',
            ]);

        $auditLog = AuditLog::where('action', 'settings_updated_platform')->first();

        $this->assertNotNull($auditLog);
        $this->assertIsArray($auditLog->old_values);
        $this->assertIsArray($auditLog->new_values);
        $this->assertEquals('1.5', $auditLog->old_values['platform_fee_percentage']);
        $this->assertEquals('2.5', $auditLog->new_values['platform_fee_percentage']);
        $this->assertEquals('10', $auditLog->old_values['platform_fee_flat']);
        $this->assertEquals('20', $auditLog->new_values['platform_fee_flat']);
    }

    public function test_settings_change_masks_sensitive_fields(): void
    {
        $admin = $this->createAdmin();

        // Set initial email settings
        SystemSetting::set('email_provider', 'smtp', 'email');
        SystemSetting::set('email_fallback', '', 'email');
        SystemSetting::set('mail_mailer', 'smtp', 'email');
        SystemSetting::set('mail_host', 'smtp.example.com', 'email');
        SystemSetting::set('mail_port', '587', 'email');
        SystemSetting::set('mail_username', 'user@example.com', 'email');
        SystemSetting::set('mail_password', 'old_secret_password', 'email');
        SystemSetting::set('mail_encryption', 'tls', 'email');
        SystemSetting::set('mail_from_address', 'from@example.com', 'email');
        SystemSetting::set('mail_from_name', 'Test', 'email');
        SystemSetting::set('cyberpanel_api_key', 'old_api_key_123', 'email');
        SystemSetting::set('cyberpanel_from_address', '', 'email');
        SystemSetting::set('cyberpanel_from_name', '', 'email');

        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update'), [
                'tab' => 'email',
                'email_provider' => 'smtp',
                'email_fallback' => '',
                'mail_mailer' => 'smtp',
                'mail_host' => 'smtp.example.com',
                'mail_port' => '587',
                'mail_username' => 'user@example.com',
                'mail_password' => 'new_secret_password',
                'mail_encryption' => 'tls',
                'mail_from_address' => 'from@example.com',
                'mail_from_name' => 'Test',
                'cyberpanel_api_key' => 'new_api_key_456',
                'cyberpanel_from_address' => '',
                'cyberpanel_from_name' => '',
            ]);

        $auditLog = AuditLog::where('action', 'settings_updated_email')->first();

        $this->assertNotNull($auditLog);
        // Sensitive fields should be masked
        $this->assertEquals('********', $auditLog->old_values['mail_password']);
        $this->assertEquals('********', $auditLog->new_values['mail_password']);
        $this->assertEquals('********', $auditLog->old_values['cyberpanel_api_key']);
        $this->assertEquals('********', $auditLog->new_values['cyberpanel_api_key']);
        // Non-sensitive fields should NOT be masked
        $this->assertEquals('smtp.example.com', $auditLog->new_values['mail_host']);
    }

    // =========================================================================
    // Test audit log captures correct fields (user_type, user_id, action, old_values, new_values, ip_address)
    // =========================================================================

    public function test_audit_log_captures_ip_address(): void
    {
        $admin = $this->createAdmin();

        $merchant = $this->createMerchant('submitted');
        MerchantKyc::create([
            'merchant_id' => $merchant->id,
            'business_type' => 'individual',
            'submitted_at' => now(),
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.kyc.approve', $merchant->slug));

        $auditLog = AuditLog::where('action', 'kyc_approved')
            ->where('auditable_id', $merchant->id)
            ->first();

        $this->assertNotNull($auditLog);
        $this->assertNotNull($auditLog->ip_address);
        $this->assertNotEmpty($auditLog->ip_address);
    }

    public function test_audit_log_uses_auditable_morph_relationship(): void
    {
        $admin = $this->createAdmin();

        $merchant = $this->createMerchant('submitted');
        MerchantKyc::create([
            'merchant_id' => $merchant->id,
            'business_type' => 'individual',
            'submitted_at' => now(),
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.kyc.approve', $merchant->slug));

        $auditLog = AuditLog::where('action', 'kyc_approved')
            ->where('auditable_id', $merchant->id)
            ->first();

        $this->assertNotNull($auditLog);
        // Test the morph relationship resolves correctly
        $this->assertInstanceOf(Merchant::class, $auditLog->auditable);
        $this->assertEquals($merchant->id, $auditLog->auditable->id);
    }

    public function test_audit_log_supports_system_user_type_for_automated_actions(): void
    {
        $merchant = $this->createMerchant('approved');

        // Simulate what FraudDetectionService::flagSuspicious does
        AuditLog::create([
            'auditable_type' => Merchant::class,
            'auditable_id' => $merchant->id,
            'user_type' => 'system',
            'user_id' => null,
            'action' => 'fraud_alert',
            'old_values' => ['category' => 'withdrawal_amount'],
            'new_values' => [
                'amount' => 5000.00,
                'threshold' => 3000.00,
                'merchant_id' => $merchant->id,
            ],
            'ip_address' => '127.0.0.1',
        ]);

        $auditLog = AuditLog::where('action', 'fraud_alert')
            ->where('auditable_id', $merchant->id)
            ->where('auditable_type', Merchant::class)
            ->first();

        $this->assertNotNull($auditLog);
        $this->assertEquals('system', $auditLog->user_type);
        $this->assertNull($auditLog->user_id);
        $this->assertEquals(Merchant::class, $auditLog->auditable_type);
        $this->assertIsArray($auditLog->old_values);
        $this->assertEquals('withdrawal_amount', $auditLog->old_values['category']);
        $this->assertIsArray($auditLog->new_values);
        $this->assertEquals(5000.00, $auditLog->new_values['amount']);
    }
}
