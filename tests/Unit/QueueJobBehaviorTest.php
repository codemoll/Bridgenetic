<?php

namespace Tests\Unit;

use App\Jobs\ProcessPayout;
use App\Jobs\ProcessProviderWebhook;
use App\Jobs\ReconciliationJob;
use App\Jobs\SendEmailNotification;
use App\Jobs\SendMerchantWebhook;
use App\Models\Admin;
use App\Models\AdminNotification;
use App\Models\Merchant;
use App\Models\WebhookLog;
use App\Models\Withdrawal;
use App\Services\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * Unit tests for queue job behavior.
 *
 * Tests each job's $tries, $backoff, $timeout configuration,
 * failed() handler admin notification creation, retry behavior
 * on transient failures, and permanent failure handling.
 *
 * Requirements: 15.1–15.7
 */
class QueueJobBehaviorTest extends TestCase
{
    // =========================================================================
    // ProcessProviderWebhook: $tries, $backoff, $timeout
    // =========================================================================

    public function test_process_provider_webhook_has_correct_tries(): void
    {
        $job = new ProcessProviderWebhook('flutterwave', []);
        $this->assertEquals(3, $job->tries);
    }

    public function test_process_provider_webhook_has_correct_backoff(): void
    {
        $job = new ProcessProviderWebhook('flutterwave', []);
        $this->assertEquals([60, 300, 900], $job->backoff);
    }

    public function test_process_provider_webhook_has_correct_timeout(): void
    {
        $job = new ProcessProviderWebhook('flutterwave', []);
        $this->assertEquals(90, $job->timeout);
    }

    // =========================================================================
    // SendMerchantWebhook: $tries, $backoff, $timeout
    // =========================================================================

    public function test_send_merchant_webhook_has_correct_tries(): void
    {
        $webhookLog = new WebhookLog();
        $job = new SendMerchantWebhook($webhookLog);
        $this->assertEquals(5, $job->tries);
    }

    public function test_send_merchant_webhook_has_correct_backoff(): void
    {
        $webhookLog = new WebhookLog();
        $job = new SendMerchantWebhook($webhookLog);
        $this->assertEquals([60, 300, 900, 1800], $job->backoff);
    }

    public function test_send_merchant_webhook_has_correct_timeout(): void
    {
        $webhookLog = new WebhookLog();
        $job = new SendMerchantWebhook($webhookLog);
        $this->assertEquals(30, $job->timeout);
    }

    // =========================================================================
    // ProcessPayout: $tries, $backoff, $timeout
    // =========================================================================

    public function test_process_payout_has_correct_tries(): void
    {
        $withdrawal = new Withdrawal();
        $job = new ProcessPayout($withdrawal);
        $this->assertEquals(3, $job->tries);
    }

    public function test_process_payout_has_correct_backoff(): void
    {
        $withdrawal = new Withdrawal();
        $job = new ProcessPayout($withdrawal);
        $this->assertEquals([60, 300, 900], $job->backoff);
    }

    public function test_process_payout_has_correct_timeout(): void
    {
        $withdrawal = new Withdrawal();
        $job = new ProcessPayout($withdrawal);
        $this->assertEquals(90, $job->timeout);
    }

    // =========================================================================
    // ReconciliationJob: $tries, $timeout
    // =========================================================================

    public function test_reconciliation_job_has_correct_tries(): void
    {
        $job = new ReconciliationJob();
        $this->assertEquals(1, $job->tries);
    }

    public function test_reconciliation_job_has_correct_timeout(): void
    {
        $job = new ReconciliationJob();
        $this->assertEquals(90, $job->timeout);
    }

    // =========================================================================
    // SendEmailNotification: $tries, $backoff, $timeout
    // =========================================================================

    public function test_send_email_notification_has_correct_tries(): void
    {
        $job = new SendEmailNotification('test@example.com', 'test-template', []);
        $this->assertEquals(3, $job->tries);
    }

    public function test_send_email_notification_has_correct_backoff(): void
    {
        $job = new SendEmailNotification('test@example.com', 'test-template', []);
        $this->assertEquals([30, 120, 480], $job->backoff);
    }

    public function test_send_email_notification_has_correct_timeout(): void
    {
        $job = new SendEmailNotification('test@example.com', 'test-template', []);
        $this->assertEquals(30, $job->timeout);
    }

    // =========================================================================
    // All jobs implement ShouldQueue interface
    // =========================================================================

    public function test_process_provider_webhook_implements_should_queue(): void
    {
        $job = new ProcessProviderWebhook('flutterwave', []);
        $this->assertInstanceOf(ShouldQueue::class, $job);
    }

    public function test_send_merchant_webhook_implements_should_queue(): void
    {
        $job = new SendMerchantWebhook(new WebhookLog());
        $this->assertInstanceOf(ShouldQueue::class, $job);
    }

    public function test_process_payout_implements_should_queue(): void
    {
        $job = new ProcessPayout(new Withdrawal());
        $this->assertInstanceOf(ShouldQueue::class, $job);
    }

    public function test_reconciliation_job_implements_should_queue(): void
    {
        $job = new ReconciliationJob();
        $this->assertInstanceOf(ShouldQueue::class, $job);
    }

    public function test_send_email_notification_implements_should_queue(): void
    {
        $job = new SendEmailNotification('test@example.com', 'slug', []);
        $this->assertInstanceOf(ShouldQueue::class, $job);
    }

    // =========================================================================
    // Timeout enforcement: all jobs have timeout <= 90 seconds
    // =========================================================================

    public function test_all_jobs_have_timeout_at_most_90_seconds(): void
    {
        $this->assertLessThanOrEqual(90, (new ProcessProviderWebhook('flutterwave', []))->timeout);
        $this->assertLessThanOrEqual(90, (new SendMerchantWebhook(new WebhookLog()))->timeout);
        $this->assertLessThanOrEqual(90, (new ProcessPayout(new Withdrawal()))->timeout);
        $this->assertLessThanOrEqual(90, (new ReconciliationJob())->timeout);
        $this->assertLessThanOrEqual(90, (new SendEmailNotification('t@t.com', 's', []))->timeout);
    }

    // =========================================================================
    // Backoff values represent increasing delays (exponential backoff)
    // =========================================================================

    public function test_process_provider_webhook_backoff_is_increasing(): void
    {
        $job = new ProcessProviderWebhook('flutterwave', []);
        $backoff = $job->backoff;

        for ($i = 1; $i < count($backoff); $i++) {
            $this->assertGreaterThan($backoff[$i - 1], $backoff[$i]);
        }
    }

    public function test_send_merchant_webhook_backoff_is_increasing(): void
    {
        $job = new SendMerchantWebhook(new WebhookLog());
        $backoff = $job->backoff;

        for ($i = 1; $i < count($backoff); $i++) {
            $this->assertGreaterThan($backoff[$i - 1], $backoff[$i]);
        }
    }

    public function test_process_payout_backoff_is_increasing(): void
    {
        $job = new ProcessPayout(new Withdrawal());
        $backoff = $job->backoff;

        for ($i = 1; $i < count($backoff); $i++) {
            $this->assertGreaterThan($backoff[$i - 1], $backoff[$i]);
        }
    }

    public function test_send_email_notification_backoff_is_increasing(): void
    {
        $job = new SendEmailNotification('test@example.com', 'slug', []);
        $backoff = $job->backoff;

        for ($i = 1; $i < count($backoff); $i++) {
            $this->assertGreaterThan($backoff[$i - 1], $backoff[$i]);
        }
    }

    // =========================================================================
    // failed() handler creates admin notification: ProcessProviderWebhook
    // =========================================================================

    public function test_process_provider_webhook_failed_creates_admin_notification(): void
    {
        $this->migrateTestingDatabase();

        $admin = Admin::create([
            'name' => 'Test Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
        ]);

        $job = new ProcessProviderWebhook('flutterwave', ['data' => ['id' => 123]]);
        $exception = new \RuntimeException('Verification failed after all retries');

        $job->failed($exception);

        $this->assertDatabaseHas('admin_notifications', [
            'admin_id' => $admin->id,
            'title' => 'Webhook Processing Failed',
            'type' => 'error',
        ]);

        $notification = AdminNotification::where('title', 'Webhook Processing Failed')->first();
        $this->assertNotNull($notification);
        $this->assertStringContainsString('flutterwave', $notification->message);
        $this->assertStringContainsString('Verification failed after all retries', $notification->message);
    }

    // =========================================================================
    // failed() handler creates admin notification: SendMerchantWebhook
    // =========================================================================

    public function test_send_merchant_webhook_failed_creates_admin_notification(): void
    {
        $this->migrateTestingDatabase();

        $admin = Admin::create([
            'name' => 'Test Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
        ]);

        $merchant = Merchant::create([
            'business_name' => 'Test Merchant',
            'business_email' => 'merchant@test.com',
            'phone' => '08012345678',
            'password' => 'password123',
            'status' => 'active',
            'available_balance' => 0,
            'pending_balance' => 0,
            'withdrawn_balance' => 0,
            'webhook_url' => 'https://merchant.test/webhook',
            'secret_key' => 'test_secret_key',
        ]);

        $webhookLog = WebhookLog::create([
            'merchant_id' => $merchant->id,
            'event' => 'deposit.success',
            'url' => 'https://merchant.test/webhook',
            'payload' => ['event' => 'deposit.success', 'amount' => 5000],
            'status' => 'pending',
            'delivery_attempts' => 0,
        ]);

        $job = new SendMerchantWebhook($webhookLog);
        $exception = new \RuntimeException('Connection refused');

        $job->failed($exception);

        $this->assertDatabaseHas('admin_notifications', [
            'admin_id' => $admin->id,
            'title' => 'Webhook Delivery Failed',
            'type' => 'error',
        ]);

        $notification = AdminNotification::where('title', 'Webhook Delivery Failed')->first();
        $this->assertNotNull($notification);
        $this->assertStringContainsString('Test Merchant', $notification->message);
    }

    // =========================================================================
    // failed() handler creates admin notification: ProcessPayout
    // =========================================================================

    public function test_process_payout_failed_creates_admin_notification(): void
    {
        $this->migrateTestingDatabase();

        $admin = Admin::create([
            'name' => 'Test Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
        ]);

        $merchant = Merchant::create([
            'business_name' => 'Test Merchant',
            'business_email' => 'merchant@test.com',
            'phone' => '08012345678',
            'password' => 'password123',
            'status' => 'active',
            'available_balance' => 10000,
            'pending_balance' => 0,
            'withdrawn_balance' => 0,
        ]);

        $withdrawal = Withdrawal::create([
            'merchant_id' => $merchant->id,
            'amount' => 5000,
            'fee' => 50,
            'bank_name' => 'Access Bank',
            'account_number' => '0123456789',
            'account_name' => 'Test Account',
            'bank_code' => '044',
            'reference' => 'WDR_TEST_' . uniqid(),
            'status' => 'approved',
            'retry_count' => 0,
        ]);

        $job = new ProcessPayout($withdrawal);
        $exception = new \RuntimeException('Transfer API unavailable');

        $job->failed($exception);

        $this->assertDatabaseHas('admin_notifications', [
            'admin_id' => $admin->id,
            'title' => 'Payout Processing Failed',
            'type' => 'error',
        ]);

        $notification = AdminNotification::where('title', 'Payout Processing Failed')->first();
        $this->assertNotNull($notification);
        $this->assertStringContainsString('Transfer API unavailable', $notification->message);
    }

    // =========================================================================
    // failed() handler creates admin notification: ReconciliationJob
    // =========================================================================

    public function test_reconciliation_job_failed_creates_admin_notification(): void
    {
        $this->migrateTestingDatabase();

        $admin = Admin::create([
            'name' => 'Test Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
        ]);

        $job = new ReconciliationJob();
        $exception = new \RuntimeException('Database connection lost');

        $job->failed($exception);

        $this->assertDatabaseHas('admin_notifications', [
            'admin_id' => $admin->id,
            'title' => 'Reconciliation Job Failed',
            'type' => 'error',
        ]);

        $notification = AdminNotification::where('title', 'Reconciliation Job Failed')->first();
        $this->assertNotNull($notification);
        $this->assertStringContainsString('Database connection lost', $notification->message);
    }

    // =========================================================================
    // failed() handler creates admin notification: SendEmailNotification
    // =========================================================================

    public function test_send_email_notification_failed_creates_admin_notification(): void
    {
        $this->migrateTestingDatabase();

        $admin = Admin::create([
            'name' => 'Test Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
        ]);

        $job = new SendEmailNotification('user@example.com', 'kyc-approved', ['merchant_name' => 'Test']);
        $exception = new \RuntimeException('SMTP connection timeout');

        $job->failed($exception);

        $this->assertDatabaseHas('admin_notifications', [
            'admin_id' => $admin->id,
            'title' => 'Email Notification Failed',
            'type' => 'error',
        ]);

        $notification = AdminNotification::where('title', 'Email Notification Failed')->first();
        $this->assertNotNull($notification);
        $this->assertStringContainsString('kyc-approved', $notification->message);
        $this->assertStringContainsString('user@example.com', $notification->message);
    }

    // =========================================================================
    // Transient failure retry behavior: ProcessProviderWebhook
    // =========================================================================

    public function test_process_provider_webhook_throws_on_transient_failure_for_retry(): void
    {
        $payload = [
            'data' => [
                'id' => 99999,
                'flw_ref' => 'FLW-TRANSIENT-001',
                'amount' => 5000.00,
                'currency' => 'NGN',
                'status' => 'successful',
                'tx_ref' => 'nonexistent_ref',
            ],
        ];

        // Mock ProviderManager to simulate transient failure (network timeout)
        $providerManager = $this->mock(\App\Services\ProviderManager::class);
        $providerManager->shouldReceive('verifyTransaction')
            ->with('flutterwave', ['id' => 99999])
            ->once()
            ->andReturn([
                'success' => false,
                'message' => 'Network timeout',
                'data' => [],
            ]);

        $job = new ProcessProviderWebhook('flutterwave', $payload);

        // The job should throw a RuntimeException to trigger Laravel's retry mechanism
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Flutterwave verification failed for transaction 99999');

        $job->handle(
            app(\App\Services\DepositService::class),
            $providerManager,
            app(\App\Services\FeeService::class),
            app(\App\Services\WalletService::class),
            app(\App\Services\WebhookService::class),
            app(\App\Services\FraudDetectionService::class),
        );
    }

    // =========================================================================
    // Transient failure retry behavior: SendEmailNotification
    // =========================================================================

    public function test_send_email_notification_throws_on_delivery_failure_for_retry(): void
    {
        $this->migrateTestingDatabase();

        // Create an active template
        \App\Models\EmailTemplate::create([
            'name' => 'Test Template',
            'slug' => 'test-retry-template',
            'subject' => 'Test Subject',
            'body' => '<p>Test body</p>',
            'category' => 'general',
            'variables' => [],
            'is_active' => true,
        ]);

        // Mock EmailService to return false (delivery failure)
        $this->partialMock(\App\Services\EmailService::class, function ($mock) {
            $mock->shouldReceive('sendTemplate')->andReturn(false);
        });

        $job = new SendEmailNotification('test@example.com', 'test-retry-template', []);

        // The job should throw to trigger retry
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Email delivery failed for template 'test-retry-template'");

        $job->handle();
    }

    // =========================================================================
    // Permanent failure logging: ProcessProviderWebhook
    // =========================================================================

    public function test_process_provider_webhook_failed_logs_failure_details(): void
    {
        Log::shouldReceive('error')
            ->once()
            ->withArgs(function ($message, $context) {
                return str_contains($message, 'permanently failed')
                    && $context['provider'] === 'flutterwave'
                    && str_contains($context['exception'], 'Permanent failure reason');
            });

        // Allow other log calls
        Log::shouldReceive('info')->zeroOrMoreTimes();
        Log::shouldReceive('warning')->zeroOrMoreTimes();

        $job = new ProcessProviderWebhook('flutterwave', ['data' => ['id' => 456]]);
        $exception = new \RuntimeException('Permanent failure reason');

        $job->failed($exception);
    }

    // =========================================================================
    // Permanent failure logging: ReconciliationJob
    // =========================================================================

    public function test_reconciliation_job_failed_logs_failure_details(): void
    {
        Log::shouldReceive('error')
            ->once()
            ->withArgs(function ($message, $context) {
                return str_contains($message, 'permanently failed')
                    && str_contains($context['exception'], 'Query timeout');
            });

        // Allow other log calls
        Log::shouldReceive('info')->zeroOrMoreTimes();
        Log::shouldReceive('warning')->zeroOrMoreTimes();

        $job = new ReconciliationJob();
        $exception = new \RuntimeException('Query timeout');

        $job->failed($exception);
    }

    // =========================================================================
    // Permanent failure logging: SendEmailNotification
    // =========================================================================

    public function test_send_email_notification_failed_logs_failure_details(): void
    {
        Log::shouldReceive('error')
            ->once()
            ->withArgs(function ($message, $context) {
                return str_contains($message, 'Permanent failure')
                    && $context['recipient'] === 'user@example.com'
                    && $context['template_slug'] === 'kyc-approved';
            });

        // Allow other log calls
        Log::shouldReceive('info')->zeroOrMoreTimes();
        Log::shouldReceive('warning')->zeroOrMoreTimes();

        $job = new SendEmailNotification('user@example.com', 'kyc-approved', []);
        $exception = new \RuntimeException('SMTP timeout');

        $job->failed($exception);
    }

    // =========================================================================
    // failed() handler notification is created for each admin
    // =========================================================================

    public function test_failed_handler_creates_notification_for_multiple_admins(): void
    {
        $this->migrateTestingDatabase();

        $admin1 = Admin::create([
            'name' => 'Admin One',
            'email' => 'admin1@test.com',
            'password' => bcrypt('password'),
        ]);

        $admin2 = Admin::create([
            'name' => 'Admin Two',
            'email' => 'admin2@test.com',
            'password' => bcrypt('password'),
        ]);

        $job = new ProcessProviderWebhook('flutterwave', ['data' => ['id' => 789]]);
        $exception = new \RuntimeException('Test failure');

        $job->failed($exception);

        // Both admins should receive notifications
        $this->assertEquals(2, AdminNotification::where('title', 'Webhook Processing Failed')->count());
        $this->assertDatabaseHas('admin_notifications', [
            'admin_id' => $admin1->id,
            'title' => 'Webhook Processing Failed',
        ]);
        $this->assertDatabaseHas('admin_notifications', [
            'admin_id' => $admin2->id,
            'title' => 'Webhook Processing Failed',
        ]);
    }

    // =========================================================================
    // Helper methods
    // =========================================================================

    /**
     * Run migrations on the testing database if not already done.
     * Uses RefreshDatabase-like behavior for individual tests that need DB.
     */
    private function migrateTestingDatabase(): void
    {
        $this->artisan('migrate:fresh', ['--force' => true]);
    }
}
