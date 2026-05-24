<?php

namespace Tests\Unit;

use App\Jobs\SendMerchantWebhook;
use App\Models\Admin;
use App\Models\AdminNotification;
use App\Models\Merchant;
use App\Models\WebhookDelivery;
use App\Models\WebhookLog;
use App\Services\WebhookService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SendMerchantWebhookTest extends TestCase
{
    use RefreshDatabase;

    private Merchant $merchant;
    private WebhookLog $webhookLog;

    protected function setUp(): void
    {
        parent::setUp();

        $this->merchant = Merchant::create([
            'business_name' => 'Test Merchant',
            'business_email' => 'test@merchant.com',
            'phone' => '08012345678',
            'password' => 'password123',
            'status' => 'active',
            'kyc_status' => 'approved',
            'available_balance' => 0,
            'pending_balance' => 0,
            'withdrawn_balance' => 0,
            'webhook_url' => 'https://merchant.test/webhook',
            'secret_key' => 'test_secret_key_123',
        ]);

        $this->webhookLog = WebhookLog::create([
            'merchant_id' => $this->merchant->id,
            'event' => 'deposit.success',
            'url' => 'https://merchant.test/webhook',
            'payload' => ['event' => 'deposit.success', 'amount' => 5000],
            'status' => 'pending',
            'delivery_attempts' => 0,
        ]);
    }

    public function test_successful_delivery_logs_to_webhook_deliveries(): void
    {
        Http::fake([
            'merchant.test/webhook' => Http::response('OK', 200),
        ]);

        $job = new SendMerchantWebhook($this->webhookLog);
        $job->handle(app(WebhookService::class));

        // Assert delivery was logged
        $this->assertDatabaseHas('webhook_deliveries', [
            'webhook_log_id' => $this->webhookLog->id,
            'http_status' => 200,
            'status' => 'success',
        ]);

        // Assert webhook_log was updated
        $this->webhookLog->refresh();
        $this->assertEquals('sent', $this->webhookLog->status);
        $this->assertNotNull($this->webhookLog->completed_at);
        $this->assertNotNull($this->webhookLog->last_attempt_at);
        $this->assertGreaterThan(0, $this->webhookLog->delivery_attempts);
    }

    public function test_failed_delivery_logs_attempt_with_failed_status(): void
    {
        Http::fake([
            'merchant.test/webhook' => Http::response('Server Error', 500),
        ]);

        $job = new SendMerchantWebhook($this->webhookLog);
        $job->handle(app(WebhookService::class));

        // Assert delivery was logged as failed
        $this->assertDatabaseHas('webhook_deliveries', [
            'webhook_log_id' => $this->webhookLog->id,
            'http_status' => 500,
            'status' => 'failed',
        ]);

        // Assert webhook_log status is failed
        $this->webhookLog->refresh();
        $this->assertEquals('failed', $this->webhookLog->status);
        $this->assertNotNull($this->webhookLog->last_attempt_at);
    }

    public function test_skips_delivery_when_merchant_has_no_webhook_url(): void
    {
        // Remove webhook_url from merchant
        $this->merchant->update(['webhook_url' => null]);

        Http::fake();

        $job = new SendMerchantWebhook($this->webhookLog);
        $job->handle(app(WebhookService::class));

        // Assert no delivery was logged
        $this->assertDatabaseMissing('webhook_deliveries', [
            'webhook_log_id' => $this->webhookLog->id,
        ]);

        // Assert no HTTP request was made
        Http::assertNothingSent();
    }

    public function test_response_body_truncated_to_1000_chars(): void
    {
        $longResponse = str_repeat('x', 2000);
        Http::fake([
            'merchant.test/webhook' => Http::response($longResponse, 200),
        ]);

        $job = new SendMerchantWebhook($this->webhookLog);
        $job->handle(app(WebhookService::class));

        $delivery = WebhookDelivery::where('webhook_log_id', $this->webhookLog->id)->first();
        $this->assertNotNull($delivery);
        $this->assertEquals(1000, strlen($delivery->response_body));
    }

    public function test_connection_timeout_logs_failed_delivery(): void
    {
        Http::fake([
            'merchant.test/webhook' => function () {
                throw new \Illuminate\Http\Client\ConnectionException('Connection timed out');
            },
        ]);

        $job = new SendMerchantWebhook($this->webhookLog);
        $job->handle(app(WebhookService::class));

        // Assert delivery was logged as failed
        $this->assertDatabaseHas('webhook_deliveries', [
            'webhook_log_id' => $this->webhookLog->id,
            'status' => 'failed',
        ]);

        $delivery = WebhookDelivery::where('webhook_log_id', $this->webhookLog->id)->first();
        $this->assertNull($delivery->http_status);
        $this->assertStringContainsString('Connection timed out', $delivery->response_body);
    }

    public function test_all_retries_exhausted_creates_admin_notification(): void
    {
        // Create an admin to receive notifications
        Admin::create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
        ]);

        Http::fake([
            'merchant.test/webhook' => Http::response('Server Error', 500),
        ]);

        // Simulate the 5th (final) attempt
        $job = new SendMerchantWebhook($this->webhookLog);

        // Use reflection to set attempts to max (simulating final attempt)
        $reflection = new \ReflectionClass($job);

        // We need to simulate the job being on its last attempt
        // The job's tries is 5, so we need to make attempts() return 5
        // We'll call the failed() method directly to test the notification
        $job->failed(new \Exception('All retries exhausted'));

        // Assert admin notification was created
        $this->assertDatabaseHas('admin_notifications', [
            'title' => 'Webhook Delivery Failed',
            'type' => 'error',
        ]);
    }

    public function test_job_has_correct_retry_configuration(): void
    {
        $job = new SendMerchantWebhook($this->webhookLog);

        $this->assertEquals(5, $job->tries);
        $this->assertEquals([60, 300, 900, 1800], $job->backoff);
    }

    public function test_successful_delivery_records_response_time(): void
    {
        Http::fake([
            'merchant.test/webhook' => Http::response('OK', 200),
        ]);

        $job = new SendMerchantWebhook($this->webhookLog);
        $job->handle(app(WebhookService::class));

        $delivery = WebhookDelivery::where('webhook_log_id', $this->webhookLog->id)->first();
        $this->assertNotNull($delivery);
        $this->assertNotNull($delivery->response_time_ms);
        $this->assertGreaterThanOrEqual(0, $delivery->response_time_ms);
    }
}
