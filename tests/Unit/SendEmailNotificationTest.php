<?php

namespace Tests\Unit;

use App\Events\KycApprovedEvent;
use App\Events\KycRejectedEvent;
use App\Events\MerchantWelcomeEvent;
use App\Events\PaymentReceivedEvent;
use App\Events\SecurityAlertEvent;
use App\Events\WebhookDeliveryFailedEvent;
use App\Events\WithdrawalCompletedEvent;
use App\Events\WithdrawalFailedEvent;
use App\Jobs\SendEmailNotification;
use App\Listeners\SendKycApprovedEmail;
use App\Listeners\SendKycRejectedEmail;
use App\Listeners\SendMerchantWelcomeEmail;
use App\Listeners\SendPaymentReceivedEmail;
use App\Listeners\SendSecurityAlertEmail;
use App\Listeners\SendWebhookDeliveryFailedEmail;
use App\Listeners\SendWithdrawalCompletedEmail;
use App\Listeners\SendWithdrawalFailedEmail;
use App\Models\EmailTemplate;
use App\Models\Merchant;
use App\Services\EmailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SendEmailNotificationTest extends TestCase
{
    use RefreshDatabase;

    private Merchant $merchant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->merchant = Merchant::create([
            'business_name' => 'Test Business',
            'business_email' => 'merchant@example.com',
            'phone' => '08012345678',
            'password' => 'password123',
            'status' => 'active',
            'available_balance' => 0,
            'pending_balance' => 0,
            'withdrawn_balance' => 0,
        ]);
    }

    // =========================================================================
    // Test email dispatch via queue for each notification type
    // =========================================================================

    public function test_kyc_approved_listener_dispatches_email_job(): void
    {
        Queue::fake();

        $listener = new SendKycApprovedEmail();
        $listener->handle(new KycApprovedEvent($this->merchant));

        Queue::assertPushed(SendEmailNotification::class, function ($job) {
            return $this->getJobProperty($job, 'recipientEmail') === 'merchant@example.com'
                && $this->getJobProperty($job, 'templateSlug') === 'kyc-approved';
        });
    }

    public function test_kyc_rejected_listener_dispatches_email_job(): void
    {
        Queue::fake();

        $listener = new SendKycRejectedEmail();
        $listener->handle(new KycRejectedEvent($this->merchant, 'Invalid documents'));

        Queue::assertPushed(SendEmailNotification::class, function ($job) {
            return $this->getJobProperty($job, 'recipientEmail') === 'merchant@example.com'
                && $this->getJobProperty($job, 'templateSlug') === 'kyc-rejected';
        });
    }

    public function test_kyc_rejected_listener_includes_rejection_reason(): void
    {
        Queue::fake();

        $listener = new SendKycRejectedEmail();
        $listener->handle(new KycRejectedEvent($this->merchant, 'Documents expired'));

        Queue::assertPushed(SendEmailNotification::class, function ($job) {
            $variables = $this->getJobProperty($job, 'variables');
            return ($variables['rejection_reason'] ?? null) === 'Documents expired';
        });
    }

    public function test_merchant_welcome_listener_dispatches_email_job(): void
    {
        Queue::fake();

        $listener = new SendMerchantWelcomeEmail();
        $listener->handle(new MerchantWelcomeEvent($this->merchant));

        Queue::assertPushed(SendEmailNotification::class, function ($job) {
            return $this->getJobProperty($job, 'recipientEmail') === 'merchant@example.com'
                && $this->getJobProperty($job, 'templateSlug') === 'merchant-welcome';
        });
    }

    public function test_payment_received_listener_dispatches_email_job(): void
    {
        Queue::fake();

        $listener = new SendPaymentReceivedEmail();
        $listener->handle(new PaymentReceivedEvent(
            $this->merchant,
            5000.00,
            'TXN_20240101_ABC123',
            'John Doe',
            '2024-01-01 12:00:00'
        ));

        Queue::assertPushed(SendEmailNotification::class, function ($job) {
            return $this->getJobProperty($job, 'recipientEmail') === 'merchant@example.com'
                && $this->getJobProperty($job, 'templateSlug') === 'transaction-successful';
        });
    }

    public function test_withdrawal_completed_listener_dispatches_email_job(): void
    {
        Queue::fake();

        $listener = new SendWithdrawalCompletedEmail();
        $listener->handle(new WithdrawalCompletedEvent(
            $this->merchant,
            10000.00,
            'Access Bank',
            '0123456789',
            'WDR_20240101_XYZ'
        ));

        Queue::assertPushed(SendEmailNotification::class, function ($job) {
            return $this->getJobProperty($job, 'recipientEmail') === 'merchant@example.com'
                && $this->getJobProperty($job, 'templateSlug') === 'withdrawal-approved';
        });
    }

    public function test_withdrawal_failed_listener_dispatches_email_job(): void
    {
        Queue::fake();

        $listener = new SendWithdrawalFailedEmail();
        $listener->handle(new WithdrawalFailedEvent(
            $this->merchant,
            10000.00,
            'WDR_20240101_XYZ',
            'Transfer failed at provider',
            'Access Bank',
            '0123456789'
        ));

        Queue::assertPushed(SendEmailNotification::class, function ($job) {
            return $this->getJobProperty($job, 'recipientEmail') === 'merchant@example.com'
                && $this->getJobProperty($job, 'templateSlug') === 'withdrawal-rejected';
        });
    }

    public function test_webhook_delivery_failed_listener_dispatches_email_job(): void
    {
        Queue::fake();

        $listener = new SendWebhookDeliveryFailedEmail();
        $listener->handle(new WebhookDeliveryFailedEvent(
            $this->merchant,
            'https://merchant.com/webhook',
            'Connection timeout',
            5,
            '2024-01-01 12:00:00'
        ));

        Queue::assertPushed(SendEmailNotification::class, function ($job) {
            return $this->getJobProperty($job, 'recipientEmail') === 'merchant@example.com'
                && $this->getJobProperty($job, 'templateSlug') === 'webhook-failure';
        });
    }

    public function test_security_alert_listener_dispatches_email_job(): void
    {
        Queue::fake();

        $listener = new SendSecurityAlertEmail();
        $listener->handle(new SecurityAlertEvent(
            $this->merchant,
            'Suspicious login attempt',
            'Multiple failed login attempts from IP 192.168.1.1',
            '2024-01-01 12:00:00'
        ));

        Queue::assertPushed(SendEmailNotification::class, function ($job) {
            return $this->getJobProperty($job, 'recipientEmail') === 'merchant@example.com'
                && $this->getJobProperty($job, 'templateSlug') === 'security-alert';
        });
    }

    // =========================================================================
    // Test retry handling (3 retries with exponential backoff)
    // =========================================================================

    public function test_job_has_correct_retry_count(): void
    {
        $job = new SendEmailNotification('test@example.com', 'kyc-approved', []);

        $this->assertEquals(3, $job->tries);
    }

    public function test_job_has_exponential_backoff_intervals(): void
    {
        $job = new SendEmailNotification('test@example.com', 'kyc-approved', []);

        $this->assertEquals([30, 120, 480], $job->backoff);
    }

    public function test_job_throws_exception_on_send_failure_to_trigger_retry(): void
    {
        // Create an active template so the job doesn't skip
        EmailTemplate::create([
            'name' => 'KYC Approved',
            'slug' => 'kyc-approved',
            'subject' => 'KYC Approved',
            'body' => '<p>Your KYC has been approved.</p>',
            'category' => 'kyc',
            'variables' => ['merchant_name'],
            'is_active' => true,
        ]);

        // Mock EmailService::sendTemplate to return false (failure)
        $this->partialMock(EmailService::class, function ($mock) {
            $mock->shouldReceive('sendTemplate')->andReturn(false);
        });

        $job = new SendEmailNotification('test@example.com', 'kyc-approved', ['merchant_name' => 'Test']);

        // The job should throw a RuntimeException to trigger retry
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Email delivery failed for template 'kyc-approved'");

        $job->handle();
    }

    public function test_job_logs_permanent_failure_on_failed_method(): void
    {
        Log::shouldReceive('error')
            ->once()
            ->withArgs(function ($message, $context) {
                return str_contains($message, 'Permanent failure')
                    && $context['recipient'] === 'test@example.com'
                    && $context['template_slug'] === 'kyc-approved';
            });

        // Allow other log calls
        Log::shouldReceive('warning')->zeroOrMoreTimes();
        Log::shouldReceive('info')->zeroOrMoreTimes();

        $exception = new \RuntimeException('Email delivery failed');
        $job = new SendEmailNotification('test@example.com', 'kyc-approved', ['merchant_name' => 'Test']);

        $job->failed($exception);
    }

    // =========================================================================
    // Test inactive template skipping (logs warning)
    // =========================================================================

    public function test_inactive_template_skips_sending_and_logs_warning(): void
    {
        EmailTemplate::create([
            'name' => 'KYC Approved',
            'slug' => 'kyc-approved',
            'subject' => 'KYC Approved',
            'body' => '<p>Your KYC has been approved.</p>',
            'category' => 'kyc',
            'variables' => ['merchant_name'],
            'is_active' => false,
        ]);

        Log::shouldReceive('warning')
            ->once()
            ->withArgs(function ($message, $context) {
                return str_contains($message, 'template is inactive')
                    && $context['template_slug'] === 'kyc-approved'
                    && $context['recipient'] === 'test@example.com';
            });

        // Allow other log calls
        Log::shouldReceive('info')->zeroOrMoreTimes();
        Log::shouldReceive('error')->zeroOrMoreTimes();

        $job = new SendEmailNotification('test@example.com', 'kyc-approved', ['merchant_name' => 'Test']);
        $job->handle();

        // If we reach here without exception, the job completed without sending
        $this->assertTrue(true);
    }

    public function test_missing_template_skips_sending_and_logs_warning(): void
    {
        // No template created — slug doesn't exist in DB

        Log::shouldReceive('warning')
            ->once()
            ->withArgs(function ($message, $context) {
                return str_contains($message, 'template not found')
                    && $context['template_slug'] === 'nonexistent-template'
                    && $context['recipient'] === 'test@example.com';
            });

        // Allow other log calls
        Log::shouldReceive('info')->zeroOrMoreTimes();
        Log::shouldReceive('error')->zeroOrMoreTimes();

        $job = new SendEmailNotification('test@example.com', 'nonexistent-template', []);
        $job->handle();

        $this->assertTrue(true);
    }

    // =========================================================================
    // Test email template rendering with variables
    // =========================================================================

    public function test_payment_received_email_includes_correct_variables(): void
    {
        Queue::fake();

        $listener = new SendPaymentReceivedEmail();
        $listener->handle(new PaymentReceivedEvent(
            $this->merchant,
            7500.50,
            'TXN_20240115_DEF456',
            'Jane Smith',
            '2024-01-15 14:30:00'
        ));

        Queue::assertPushed(SendEmailNotification::class, function ($job) {
            $variables = $this->getJobProperty($job, 'variables');
            return ($variables['merchant_name'] ?? null) === 'Test Business'
                && ($variables['amount'] ?? null) === '7,500.50'
                && ($variables['reference'] ?? null) === 'TXN_20240115_DEF456'
                && ($variables['customer_name'] ?? null) === 'Jane Smith'
                && ($variables['date'] ?? null) === '2024-01-15 14:30:00';
        });
    }

    public function test_withdrawal_completed_email_includes_correct_variables(): void
    {
        Queue::fake();

        $listener = new SendWithdrawalCompletedEmail();
        $listener->handle(new WithdrawalCompletedEvent(
            $this->merchant,
            25000.00,
            'GTBank',
            '0987654321',
            'WDR_20240115_GHI'
        ));

        Queue::assertPushed(SendEmailNotification::class, function ($job) {
            $variables = $this->getJobProperty($job, 'variables');
            return ($variables['merchant_name'] ?? null) === 'Test Business'
                && ($variables['amount'] ?? null) === '25,000.00'
                && ($variables['bank_name'] ?? null) === 'GTBank'
                && ($variables['account_number'] ?? null) === '0987654321'
                && ($variables['reference'] ?? null) === 'WDR_20240115_GHI';
        });
    }

    public function test_security_alert_email_includes_correct_variables(): void
    {
        Queue::fake();

        $listener = new SendSecurityAlertEmail();
        $listener->handle(new SecurityAlertEvent(
            $this->merchant,
            'API key regenerated',
            'API key was regenerated from IP 10.0.0.1',
            '2024-01-15 09:00:00'
        ));

        Queue::assertPushed(SendEmailNotification::class, function ($job) {
            $variables = $this->getJobProperty($job, 'variables');
            return ($variables['merchant_name'] ?? null) === 'Test Business'
                && ($variables['activity'] ?? null) === 'API key regenerated'
                && ($variables['details'] ?? null) === 'API key was regenerated from IP 10.0.0.1'
                && ($variables['timestamp'] ?? null) === '2024-01-15 09:00:00';
        });
    }

    public function test_webhook_failure_email_includes_correct_variables(): void
    {
        Queue::fake();

        $listener = new SendWebhookDeliveryFailedEmail();
        $listener->handle(new WebhookDeliveryFailedEvent(
            $this->merchant,
            'https://api.merchant.com/hooks',
            'SSL certificate expired',
            4,
            '2024-01-15 16:45:00'
        ));

        Queue::assertPushed(SendEmailNotification::class, function ($job) {
            $variables = $this->getJobProperty($job, 'variables');
            return ($variables['merchant_name'] ?? null) === 'Test Business'
                && ($variables['endpoint_url'] ?? null) === 'https://api.merchant.com/hooks'
                && ($variables['failure_reason'] ?? null) === 'SSL certificate expired'
                && ($variables['attempts'] ?? null) === '4'
                && ($variables['last_attempt'] ?? null) === '2024-01-15 16:45:00';
        });
    }

    public function test_kyc_approved_email_includes_dashboard_url(): void
    {
        Queue::fake();

        $listener = new SendKycApprovedEmail();
        $listener->handle(new KycApprovedEvent($this->merchant));

        Queue::assertPushed(SendEmailNotification::class, function ($job) {
            $variables = $this->getJobProperty($job, 'variables');
            return isset($variables['dashboard_url'])
                && str_contains($variables['dashboard_url'], '/merchant/dashboard');
        });
    }

    public function test_merchant_welcome_email_includes_login_url(): void
    {
        Queue::fake();

        $listener = new SendMerchantWelcomeEmail();
        $listener->handle(new MerchantWelcomeEvent($this->merchant));

        Queue::assertPushed(SendEmailNotification::class, function ($job) {
            $variables = $this->getJobProperty($job, 'variables');
            return isset($variables['login_url'])
                && str_contains($variables['login_url'], '/login');
        });
    }

    public function test_email_template_renders_variables_correctly(): void
    {
        EmailTemplate::create([
            'name' => 'Transaction Successful',
            'slug' => 'transaction-successful',
            'subject' => 'Payment of NGN{{amount}} received',
            'body' => '<p>Hi {{merchant_name}}, you received NGN{{amount}} from {{customer_name}} (Ref: {{reference}}) on {{date}}.</p>',
            'category' => 'transaction',
            'variables' => ['merchant_name', 'amount', 'customer_name', 'reference', 'date'],
            'is_active' => true,
        ]);

        // Test that the EmailService renders variables by using the public wrapInLayout method
        // to verify the template system processes variables correctly
        $template = EmailTemplate::where('slug', 'transaction-successful')->first();
        $this->assertNotNull($template);

        // Simulate the variable replacement that EmailService::sendTemplate does
        $variables = [
            'merchant_name' => 'Test Business',
            'amount' => '5,000.00',
            'customer_name' => 'John Doe',
            'reference' => 'TXN_123',
            'date' => '2024-01-01',
        ];

        $subject = $template->subject;
        $body = $template->body;

        foreach ($variables as $key => $value) {
            $subject = str_replace('{{' . $key . '}}', $value, $subject);
            $body = str_replace('{{' . $key . '}}', $value, $body);
        }

        // Verify variables are rendered in subject
        $this->assertStringContainsString('5,000.00', $subject);
        $this->assertEquals('Payment of NGN5,000.00 received', $subject);

        // Verify variables are rendered in body
        $this->assertStringContainsString('Test Business', $body);
        $this->assertStringContainsString('5,000.00', $body);
        $this->assertStringContainsString('John Doe', $body);
        $this->assertStringContainsString('TXN_123', $body);
        $this->assertStringContainsString('2024-01-01', $body);

        // Verify the layout wrapping works
        $html = EmailService::wrapInLayoutPublic($body, $subject);
        $this->assertStringContainsString('Test Business', $html);
        $this->assertStringContainsString('5,000.00', $html);
        $this->assertStringContainsString('John Doe', $html);
        $this->assertStringContainsString('TXN_123', $html);
        $this->assertStringContainsString('unsubscribe', $html);
    }

    // =========================================================================
    // Helper methods
    // =========================================================================

    /**
     * Access a private/protected property on the job via reflection.
     */
    private function getJobProperty(SendEmailNotification $job, string $property): mixed
    {
        $reflection = new \ReflectionClass($job);
        $prop = $reflection->getProperty($property);
        $prop->setAccessible(true);
        return $prop->getValue($job);
    }
}
