<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Provider;
use App\Models\ReconciliationLog;
use App\Models\WebhookDelivery;
use App\Models\WebhookLog;
use App\Models\Merchant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProviderHealthAndQueueMonitoringTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'name' => 'Test Admin',
            'email' => 'admin@healthtest.com',
            'password' => bcrypt('password'),
        ]);
    }

    public function test_provider_health_endpoint_returns_metrics_for_all_active_providers(): void
    {
        Provider::create([
            'name' => 'Flutterwave',
            'code' => 'flutterwave',
            'base_url' => 'https://api.flutterwave.com',
            'api_key' => 'test_key',
            'secret_key' => 'test_secret',
            'is_active' => true,
            'status' => 'operational',
            'health_status' => 'operational',
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->getJson(route('admin.providers.health'));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                '*' => [
                    'provider',
                    'name',
                    'metrics' => [
                        'availability',
                        'avg_response_time',
                        'error_rate',
                        'status',
                        'request_count',
                        'last_check',
                    ],
                ],
            ],
        ]);
        $response->assertJson(['success' => true]);
    }

    public function test_provider_health_endpoint_returns_metrics_for_specific_provider(): void
    {
        Provider::create([
            'name' => 'Flutterwave',
            'code' => 'flutterwave',
            'base_url' => 'https://api.flutterwave.com',
            'api_key' => 'test_key',
            'secret_key' => 'test_secret',
            'is_active' => true,
            'status' => 'operational',
            'health_status' => 'operational',
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->getJson(route('admin.providers.health', ['provider' => 'flutterwave']));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                'provider',
                'metrics' => [
                    'availability',
                    'avg_response_time',
                    'error_rate',
                    'status',
                    'request_count',
                    'last_check',
                ],
            ],
        ]);
        $response->assertJson([
            'success' => true,
            'data' => [
                'provider' => 'flutterwave',
            ],
        ]);
    }

    public function test_provider_health_endpoint_returns_404_for_unknown_provider(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->getJson(route('admin.providers.health', ['provider' => 'nonexistent']));

        $response->assertStatus(404);
        $response->assertJson(['success' => false]);
    }

    public function test_queue_health_endpoint_returns_metrics(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->getJson(route('admin.dashboard.queue-health'));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                'pending_jobs',
                'failed_jobs_24h',
                'avg_processing_time_seconds',
                'status',
            ],
        ]);
        $response->assertJson([
            'success' => true,
            'data' => [
                'pending_jobs' => 0,
                'failed_jobs_24h' => 0,
                'status' => 'normal',
            ],
        ]);
    }

    public function test_queue_health_shows_degraded_when_failed_jobs_exceed_5(): void
    {
        // Insert 6 failed jobs in the last 24 hours
        for ($i = 0; $i < 6; $i++) {
            DB::table('failed_jobs')->insert([
                'uuid' => \Illuminate\Support\Str::uuid()->toString(),
                'connection' => 'database',
                'queue' => 'default',
                'payload' => json_encode(['job' => 'TestJob']),
                'exception' => 'Test exception',
                'failed_at' => now()->subHours(rand(1, 23)),
            ]);
        }

        $response = $this->actingAs($this->admin, 'admin')
            ->getJson(route('admin.dashboard.queue-health'));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data' => [
                'failed_jobs_24h' => 6,
                'status' => 'degraded',
            ],
        ]);
    }

    public function test_queue_health_shows_normal_when_failed_jobs_at_or_below_5(): void
    {
        // Insert exactly 5 failed jobs in the last 24 hours
        for ($i = 0; $i < 5; $i++) {
            DB::table('failed_jobs')->insert([
                'uuid' => \Illuminate\Support\Str::uuid()->toString(),
                'connection' => 'database',
                'queue' => 'default',
                'payload' => json_encode(['job' => 'TestJob']),
                'exception' => 'Test exception',
                'failed_at' => now()->subHours(rand(1, 23)),
            ]);
        }

        $response = $this->actingAs($this->admin, 'admin')
            ->getJson(route('admin.dashboard.queue-health'));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data' => [
                'failed_jobs_24h' => 5,
                'status' => 'normal',
            ],
        ]);
    }

    public function test_webhook_deliveries_endpoint_returns_paginated_results(): void
    {
        $merchant = Merchant::create([
            'business_name' => 'Test Business',
            'business_email' => 'merchant@test.com',
            'phone' => '08012345678',
            'password' => bcrypt('Password1'),
            'status' => 'active',
            'kyc_status' => 'approved',
            'business_type' => 'individual',
            'available_balance' => 0,
            'pending_balance' => 0,
            'withdrawn_balance' => 0,
        ]);

        $webhookLog = WebhookLog::create([
            'merchant_id' => $merchant->id,
            'event' => 'deposit.success',
            'url' => 'https://merchant.com/webhook',
            'payload' => json_encode(['test' => true]),
            'status' => 'sent',
        ]);

        WebhookDelivery::create([
            'webhook_log_id' => $webhookLog->id,
            'attempt_number' => 1,
            'http_status' => 200,
            'response_time_ms' => 150,
            'response_body' => '{"received": true}',
            'status' => 'success',
            'scheduled_at' => now(),
            'attempted_at' => now(),
            'created_at' => now(),
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->getJson(route('admin.webhooks.deliveries'));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                'deliveries',
                'stats' => [
                    'total_attempts',
                    'successful',
                    'failed',
                    'pending',
                ],
            ],
        ]);
        $response->assertJson([
            'success' => true,
            'data' => [
                'stats' => [
                    'total_attempts' => 1,
                    'successful' => 1,
                    'failed' => 0,
                    'pending' => 0,
                ],
            ],
        ]);
    }

    public function test_webhook_deliveries_filters_by_status(): void
    {
        $merchant = Merchant::create([
            'business_name' => 'Test Business',
            'business_email' => 'merchant2@test.com',
            'phone' => '08012345679',
            'password' => bcrypt('Password1'),
            'status' => 'active',
            'kyc_status' => 'approved',
            'business_type' => 'individual',
            'available_balance' => 0,
            'pending_balance' => 0,
            'withdrawn_balance' => 0,
        ]);

        $webhookLog = WebhookLog::create([
            'merchant_id' => $merchant->id,
            'event' => 'deposit.success',
            'url' => 'https://merchant.com/webhook',
            'payload' => json_encode(['test' => true]),
            'status' => 'sent',
        ]);

        WebhookDelivery::create([
            'webhook_log_id' => $webhookLog->id,
            'attempt_number' => 1,
            'http_status' => 200,
            'response_time_ms' => 150,
            'status' => 'success',
            'scheduled_at' => now(),
            'attempted_at' => now(),
            'created_at' => now(),
        ]);

        WebhookDelivery::create([
            'webhook_log_id' => $webhookLog->id,
            'attempt_number' => 2,
            'http_status' => 500,
            'response_time_ms' => 3000,
            'status' => 'failed',
            'scheduled_at' => now(),
            'attempted_at' => now(),
            'created_at' => now(),
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->getJson(route('admin.webhooks.deliveries', ['status' => 'failed']));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data' => [
                'stats' => [
                    'total_attempts' => 1,
                    'failed' => 1,
                ],
            ],
        ]);
    }

    public function test_reconciliation_endpoint_returns_paginated_logs(): void
    {
        ReconciliationLog::create([
            'type' => 'missing',
            'provider_reference' => 'FLW-REF-001',
            'details' => ['reason' => 'Webhook received but no transaction recorded'],
            'status' => 'pending',
            'created_at' => now(),
        ]);

        ReconciliationLog::create([
            'type' => 'mismatch',
            'provider_reference' => 'FLW-REF-002',
            'details' => ['expected_amount' => 5000, 'actual_amount' => 4500],
            'status' => 'resolved',
            'resolved_at' => now(),
            'created_at' => now(),
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->getJson(route('admin.transactions.reconciliation'));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                'reconciliation_logs',
                'stats' => [
                    'total',
                    'pending',
                    'resolved',
                    'ignored',
                    'by_type' => [
                        'missing',
                        'mismatch',
                        'duplicate',
                        'recovered',
                    ],
                ],
            ],
        ]);
        $response->assertJson([
            'success' => true,
            'data' => [
                'stats' => [
                    'total' => 2,
                    'pending' => 1,
                    'resolved' => 1,
                ],
            ],
        ]);
    }

    public function test_reconciliation_endpoint_filters_by_type(): void
    {
        ReconciliationLog::create([
            'type' => 'missing',
            'provider_reference' => 'FLW-REF-003',
            'details' => ['reason' => 'Missing transaction'],
            'status' => 'pending',
            'created_at' => now(),
        ]);

        ReconciliationLog::create([
            'type' => 'duplicate',
            'provider_reference' => 'FLW-REF-004',
            'details' => ['reason' => 'Duplicate reference'],
            'status' => 'pending',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->getJson(route('admin.transactions.reconciliation', ['type' => 'missing']));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data' => [
                'stats' => [
                    'total' => 1,
                ],
            ],
        ]);
    }

    public function test_reconciliation_endpoint_filters_by_status(): void
    {
        ReconciliationLog::create([
            'type' => 'missing',
            'provider_reference' => 'FLW-REF-005',
            'details' => ['reason' => 'Missing'],
            'status' => 'pending',
            'created_at' => now(),
        ]);

        ReconciliationLog::create([
            'type' => 'mismatch',
            'provider_reference' => 'FLW-REF-006',
            'details' => ['reason' => 'Mismatch'],
            'status' => 'resolved',
            'resolved_at' => now(),
            'created_at' => now(),
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->getJson(route('admin.transactions.reconciliation', ['status' => 'pending']));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data' => [
                'stats' => [
                    'total' => 1,
                    'pending' => 1,
                ],
            ],
        ]);
    }
}
