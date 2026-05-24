<?php

namespace Tests\Feature\Api;

use App\Jobs\ProcessProviderWebhook;
use App\Models\Merchant;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class FlutterwaveWebhookTest extends TestCase
{
    use RefreshDatabase;

    private string $webhookSecret = 'test_webhook_secret_hash';

    protected function setUp(): void
    {
        parent::setUp();
        config(['flutterwave.webhook_secret_hash' => $this->webhookSecret]);
    }

    public function test_valid_webhook_returns_200_and_dispatches_job(): void
    {
        Queue::fake();

        $payload = json_encode([
            'event' => 'charge.completed',
            'data' => [
                'id' => 12345,
                'tx_ref' => 'TXN_20250101_abc123',
                'flw_ref' => 'FLW-MOCK-REF-001',
                'amount' => 5000,
                'currency' => 'NGN',
                'status' => 'successful',
                'customer' => [
                    'name' => 'John Doe',
                    'email' => 'john@example.com',
                ],
            ],
        ]);

        $signature = hash_hmac('sha512', $payload, $this->webhookSecret);

        $response = $this->postJson('/api/webhooks/flutterwave', json_decode($payload, true), [
            'verif-hash' => $signature,
            'CONTENT_TYPE' => 'application/json',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'success']);

        Queue::assertPushed(ProcessProviderWebhook::class);
    }

    public function test_invalid_signature_returns_401(): void
    {
        Queue::fake();

        $payload = json_encode([
            'event' => 'charge.completed',
            'data' => ['id' => 12345, 'amount' => 5000],
        ]);

        $response = $this->postJson('/api/webhooks/flutterwave', json_decode($payload, true), [
            'verif-hash' => 'invalid_signature_here',
            'CONTENT_TYPE' => 'application/json',
        ]);

        $response->assertStatus(401);
        $response->assertJson(['status' => 'unauthorized']);

        Queue::assertNotPushed(ProcessProviderWebhook::class);
    }

    public function test_missing_signature_returns_401(): void
    {
        Queue::fake();

        $payload = ['event' => 'charge.completed', 'data' => ['id' => 12345]];

        $response = $this->postJson('/api/webhooks/flutterwave', $payload);

        $response->assertStatus(401);
        $response->assertJson(['status' => 'unauthorized']);

        Queue::assertNotPushed(ProcessProviderWebhook::class);
    }

    public function test_idempotency_returns_200_without_dispatching_job_for_existing_reference(): void
    {
        Queue::fake();

        $merchant = Merchant::create([
            'business_name' => 'Test Business',
            'business_email' => 'webhook-test@example.com',
            'phone' => '08012345678',
            'password' => 'password123',
            'status' => 'active',
            'kyc_status' => 'approved',
        ]);

        Transaction::create([
            'merchant_id' => $merchant->id,
            'transaction_reference' => 'TXN_20250101_abc123',
            'provider_reference' => 'FLW-MOCK-REF-002',
            'flutterwave_reference' => 'FLW-MOCK-REF-002',
            'provider_name' => 'flutterwave',
            'amount' => 5000,
            'fee' => 50,
            'net_amount' => 4950,
            'currency' => 'NGN',
            'status' => 'successful',
            'type' => 'deposit',
        ]);

        $payload = json_encode([
            'event' => 'charge.completed',
            'data' => [
                'id' => 12345,
                'tx_ref' => 'TXN_20250101_abc123',
                'flw_ref' => 'FLW-MOCK-REF-002',
                'amount' => 5000,
                'currency' => 'NGN',
                'status' => 'successful',
            ],
        ]);

        $signature = hash_hmac('sha512', $payload, $this->webhookSecret);

        $response = $this->postJson('/api/webhooks/flutterwave', json_decode($payload, true), [
            'verif-hash' => $signature,
            'CONTENT_TYPE' => 'application/json',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'success']);

        Queue::assertNotPushed(ProcessProviderWebhook::class);
    }

    public function test_valid_webhook_stores_payload_in_provider_logs(): void
    {
        Queue::fake();

        $payload = json_encode([
            'event' => 'charge.completed',
            'data' => [
                'id' => 99999,
                'tx_ref' => 'TXN_20250101_xyz789',
                'flw_ref' => 'FLW-MOCK-REF-003',
                'amount' => 10000,
                'currency' => 'NGN',
                'status' => 'successful',
            ],
        ]);

        $signature = hash_hmac('sha512', $payload, $this->webhookSecret);

        $response = $this->postJson('/api/webhooks/flutterwave', json_decode($payload, true), [
            'verif-hash' => $signature,
            'CONTENT_TYPE' => 'application/json',
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('provider_logs', [
            'provider_name' => 'flutterwave',
            'endpoint' => 'webhook/inbound',
        ]);
    }
}
