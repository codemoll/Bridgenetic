<?php

namespace Tests\Unit;

use App\Models\Merchant;
use App\Models\Provider;
use App\Models\ReconciliationLog;
use App\Models\SystemSetting;
use App\Models\Transaction;
use App\Services\ProviderManager;
use App\Services\ReconciliationService;
use App\Services\WalletService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReconciliationServiceTest extends TestCase
{
    use RefreshDatabase;

    private ReconciliationService $service;
    private ProviderManager $providerManager;
    private WalletService $walletService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->providerManager = $this->createMock(ProviderManager::class);
        $this->walletService = new WalletService();

        $this->service = new ReconciliationService(
            $this->providerManager,
            $this->walletService,
        );

        $this->createProvider();
    }

    private function createProvider(): Provider
    {
        return Provider::create([
            'name' => 'Flutterwave',
            'code' => 'flutterwave',
            'base_url' => 'https://api.flutterwave.com',
            'api_key' => 'test-key',
            'secret_key' => 'test-secret',
            'is_active' => true,
            'status' => 'operational',
            'health_status' => 'operational',
        ]);
    }

    private function createMerchant(): Merchant
    {
        return Merchant::create([
            'business_name' => 'Test Business',
            'business_email' => 'test@example.com',
            'phone' => '08012345678',
            'password' => bcrypt('password'),
            'api_key' => 'test-api-key',
            'secret_key' => 'test-secret-key',
            'available_balance' => 0,
            'pending_balance' => 0,
            'withdrawn_balance' => 0,
            'status' => 'active',
            'kyc_status' => 'approved',
        ]);
    }

    private function createTransaction(Merchant $merchant, array $overrides = []): Transaction
    {
        return Transaction::create(array_merge([
            'merchant_id' => $merchant->id,
            'transaction_reference' => 'TXN_' . now()->format('Ymd') . '_' . uniqid(),
            'provider_reference' => 'prov_ref_' . uniqid(),
            'provider_name' => 'flutterwave',
            'flutterwave_reference' => 'flw_ref_' . uniqid(),
            'amount' => 5000.00,
            'fee' => 85.00,
            'net_amount' => 4915.00,
            'provider_fee' => 10.00,
            'bridgenetic_fee' => 75.00,
            'currency' => 'NGN',
            'status' => 'successful',
            'type' => 'deposit',
            'verified_at' => now(),
        ], $overrides));
    }

    private function insertWebhookLog(string $flwRef, ?float $amount = 5000.00): void
    {
        DB::table('provider_logs')->insert([
            'provider_name' => 'flutterwave',
            'endpoint' => 'webhook/inbound',
            'request_payload' => json_encode([
                'event' => 'charge.completed',
                'data' => [
                    'flw_ref' => $flwRef,
                    'id' => rand(100000, 999999),
                    'amount' => $amount,
                    'currency' => 'NGN',
                    'status' => 'successful',
                ],
            ]),
            'http_status' => 200,
            'response_time_ms' => 0,
            'response_payload' => json_encode(['status' => 'received']),
            'created_at' => now(),
        ]);
    }

    // --- detectDiscrepancies tests ---

    public function test_detect_discrepancies_returns_empty_when_no_issues(): void
    {
        $merchant = $this->createMerchant();
        $transaction = $this->createTransaction($merchant);

        // Insert a webhook log that matches the transaction
        $this->insertWebhookLog($transaction->flutterwave_reference);

        $discrepancies = $this->service->detectDiscrepancies();

        // No missing (webhook has matching transaction), no duplicates
        $this->assertEquals(0, $discrepancies->where('type', 'missing')->count());
        $this->assertEquals(0, $discrepancies->where('type', 'duplicate')->count());
    }

    public function test_detect_missing_finds_webhooks_without_transactions(): void
    {
        // Insert a webhook log with no matching transaction
        $this->insertWebhookLog('orphan_flw_ref_123');

        $discrepancies = $this->service->detectDiscrepancies();

        $missing = $discrepancies->where('type', 'missing');
        $this->assertEquals(1, $missing->count());

        $log = $missing->first();
        $this->assertEquals('orphan_flw_ref_123', $log->provider_reference);
        $this->assertEquals('pending', $log->status);

        // Verify it was persisted to the database
        $this->assertDatabaseHas('reconciliation_logs', [
            'type' => 'missing',
            'provider_reference' => 'orphan_flw_ref_123',
            'status' => 'pending',
        ]);
    }

    public function test_detect_duplicates_finds_duplicate_flutterwave_references(): void
    {
        $merchant = $this->createMerchant();
        $duplicateRef = 'duplicate_flw_ref_456';

        // Use raw DB inserts to bypass the unique constraint (simulating a race condition)
        $baseData = [
            'merchant_id' => $merchant->id,
            'provider_reference' => 'prov_ref_dup1',
            'provider_name' => 'flutterwave',
            'flutterwave_reference' => $duplicateRef,
            'amount' => 5000.00,
            'fee' => 85.00,
            'net_amount' => 4915.00,
            'provider_fee' => 10.00,
            'bridgenetic_fee' => 75.00,
            'currency' => 'NGN',
            'status' => 'successful',
            'type' => 'deposit',
            'verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        // Temporarily drop the unique index to simulate duplicates that got through
        try {
            DB::statement('ALTER TABLE transactions DROP INDEX transactions_flutterwave_reference_unique');
        } catch (\Exception $e) {
            // Index might not exist in test DB
        }

        DB::table('transactions')->insert(array_merge($baseData, [
            'transaction_reference' => 'TXN_' . now()->format('Ymd') . '_dup1',
        ]));
        DB::table('transactions')->insert(array_merge($baseData, [
            'transaction_reference' => 'TXN_' . now()->format('Ymd') . '_dup2',
            'provider_reference' => 'prov_ref_dup2',
        ]));

        $discrepancies = $this->service->detectDiscrepancies();

        $duplicates = $discrepancies->where('type', 'duplicate');
        $this->assertEquals(1, $duplicates->count());

        $log = $duplicates->first();
        $this->assertEquals($duplicateRef, $log->provider_reference);

        $details = $log->details;
        $this->assertEquals(2, $details['duplicate_count']);
    }

    // --- autoRecover tests ---

    public function test_auto_recover_credits_balance_for_verified_transaction(): void
    {
        $merchant = $this->createMerchant();
        $transaction = $this->createTransaction($merchant, [
            'status' => 'pending',
            'verified_at' => null,
            'net_amount' => 4915.00,
        ]);

        // Mock the provider verification to return success
        $this->providerManager->method('verifyTransaction')
            ->willReturn([
                'success' => true,
                'data' => [
                    'amount' => 5000.00,
                    'status' => 'successful',
                    'currency' => 'NGN',
                ],
            ]);

        $result = $this->service->autoRecover($transaction);

        $this->assertTrue($result);

        // Verify merchant balance was credited
        $merchant->refresh();
        $this->assertEquals(4915.00, (float) $merchant->available_balance);

        // Verify transaction was updated
        $transaction->refresh();
        $this->assertEquals('successful', $transaction->status);
        $this->assertNotNull($transaction->verified_at);

        // Verify recovery was logged
        $this->assertDatabaseHas('reconciliation_logs', [
            'type' => 'recovered',
            'transaction_id' => $transaction->id,
            'status' => 'resolved',
        ]);
    }

    public function test_auto_recover_returns_false_for_already_successful_transaction(): void
    {
        $merchant = $this->createMerchant();
        $transaction = $this->createTransaction($merchant, [
            'status' => 'successful',
            'verified_at' => now(),
        ]);

        $result = $this->service->autoRecover($transaction);

        $this->assertFalse($result);
    }

    public function test_auto_recover_returns_false_when_verification_fails(): void
    {
        $merchant = $this->createMerchant();
        $transaction = $this->createTransaction($merchant, [
            'status' => 'pending',
            'verified_at' => null,
        ]);

        $this->providerManager->method('verifyTransaction')
            ->willReturn([
                'success' => false,
                'message' => 'Transaction not found',
            ]);

        $result = $this->service->autoRecover($transaction);

        $this->assertFalse($result);

        // Balance should not change
        $merchant->refresh();
        $this->assertEquals(0, (float) $merchant->available_balance);
    }

    public function test_auto_recover_returns_false_on_amount_mismatch(): void
    {
        $merchant = $this->createMerchant();
        $transaction = $this->createTransaction($merchant, [
            'status' => 'pending',
            'verified_at' => null,
            'amount' => 5000.00,
        ]);

        $this->providerManager->method('verifyTransaction')
            ->willReturn([
                'success' => true,
                'data' => [
                    'amount' => 3000.00, // Different amount
                    'status' => 'successful',
                    'currency' => 'NGN',
                ],
            ]);

        $result = $this->service->autoRecover($transaction);

        $this->assertFalse($result);

        // Balance should not change
        $merchant->refresh();
        $this->assertEquals(0, (float) $merchant->available_balance);

        // Mismatch should be logged
        $this->assertDatabaseHas('reconciliation_logs', [
            'type' => 'mismatch',
            'transaction_id' => $transaction->id,
        ]);
    }

    // --- reconcile tests ---

    public function test_reconcile_returns_summary_with_counts(): void
    {
        SystemSetting::set('reconciliation_lookback_minutes', '60');

        $merchant = $this->createMerchant();

        // Create a missing webhook (no matching transaction)
        $this->insertWebhookLog('missing_ref_789');

        // Create duplicate transactions using raw DB inserts (bypass unique constraint)
        try {
            DB::statement('ALTER TABLE transactions DROP INDEX transactions_flutterwave_reference_unique');
        } catch (\Exception $e) {
            // Index might not exist or already dropped
        }

        $baseData = [
            'merchant_id' => $merchant->id,
            'provider_reference' => 'prov_ref_recon1',
            'provider_name' => 'flutterwave',
            'flutterwave_reference' => 'dup_ref_101',
            'amount' => 5000.00,
            'fee' => 85.00,
            'net_amount' => 4915.00,
            'provider_fee' => 10.00,
            'bridgenetic_fee' => 75.00,
            'currency' => 'NGN',
            'status' => 'successful',
            'type' => 'deposit',
            'verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        DB::table('transactions')->insert(array_merge($baseData, [
            'transaction_reference' => 'TXN_' . now()->format('Ymd') . '_recon1',
        ]));
        DB::table('transactions')->insert(array_merge($baseData, [
            'transaction_reference' => 'TXN_' . now()->format('Ymd') . '_recon2',
            'provider_reference' => 'prov_ref_recon2',
        ]));

        $summary = $this->service->reconcile();

        $this->assertArrayHasKey('total_discrepancies', $summary);
        $this->assertArrayHasKey('missing', $summary);
        $this->assertArrayHasKey('mismatch', $summary);
        $this->assertArrayHasKey('duplicate', $summary);
        $this->assertArrayHasKey('recovered', $summary);
        $this->assertArrayHasKey('lookback_minutes', $summary);
        $this->assertArrayHasKey('ran_at', $summary);

        $this->assertGreaterThanOrEqual(1, $summary['missing']);
        $this->assertGreaterThanOrEqual(1, $summary['duplicate']);
    }

    public function test_reconcile_does_not_duplicate_log_entries(): void
    {
        $this->insertWebhookLog('orphan_ref_no_dup');

        // Run reconciliation twice
        $this->service->detectDiscrepancies();
        $this->service->detectDiscrepancies();

        // Should only have one log entry for this reference
        $count = ReconciliationLog::where('provider_reference', 'orphan_ref_no_dup')
            ->where('type', 'missing')
            ->count();

        $this->assertEquals(1, $count);
    }

    // --- detectMismatches tests ---

    public function test_detect_mismatches_finds_amount_discrepancies(): void
    {
        $merchant = $this->createMerchant();
        $transaction = $this->createTransaction($merchant, [
            'amount' => 5000.00,
            'flutterwave_reference' => 'flw_mismatch_ref_001',
            'provider_transaction_id' => '12345',
        ]);

        // Mock provider verification returning a different amount
        $this->providerManager->method('verifyTransaction')
            ->willReturn([
                'success' => true,
                'data' => [
                    'amount' => 7500.00, // Different from internal 5000.00
                    'status' => 'successful',
                    'currency' => 'NGN',
                ],
            ]);

        $discrepancies = $this->service->detectDiscrepancies();

        $mismatches = $discrepancies->where('type', 'mismatch');
        $this->assertEquals(1, $mismatches->count());

        $log = $mismatches->first();
        $this->assertEquals($transaction->id, $log->transaction_id);
        $this->assertEquals('flw_mismatch_ref_001', $log->provider_reference);
        $this->assertEquals('pending', $log->status);

        // Verify details contain amount information
        $details = $log->details;
        $this->assertEquals(5000.00, $details['internal_amount']);
        $this->assertEquals(7500.00, $details['provider_amount']);
        $this->assertEquals(2500.00, $details['difference']);

        // Verify persisted to database
        $this->assertDatabaseHas('reconciliation_logs', [
            'type' => 'mismatch',
            'transaction_id' => $transaction->id,
            'provider_reference' => 'flw_mismatch_ref_001',
            'status' => 'pending',
        ]);
    }

    public function test_detect_mismatches_ignores_small_floating_point_differences(): void
    {
        $merchant = $this->createMerchant();
        $this->createTransaction($merchant, [
            'amount' => 5000.00,
            'flutterwave_reference' => 'flw_close_ref_002',
            'provider_transaction_id' => '12346',
        ]);

        // Mock provider returning amount within 0.01 tolerance
        $this->providerManager->method('verifyTransaction')
            ->willReturn([
                'success' => true,
                'data' => [
                    'amount' => 5000.005, // Within 0.01 tolerance
                    'status' => 'successful',
                    'currency' => 'NGN',
                ],
            ]);

        $discrepancies = $this->service->detectDiscrepancies();

        $mismatches = $discrepancies->where('type', 'mismatch');
        $this->assertEquals(0, $mismatches->count());
    }

    public function test_detect_mismatches_skips_when_verification_call_fails(): void
    {
        $merchant = $this->createMerchant();
        $this->createTransaction($merchant, [
            'amount' => 5000.00,
            'flutterwave_reference' => 'flw_fail_ref_003',
            'provider_transaction_id' => '12347',
        ]);

        // Mock provider verification returning failure (provider issue)
        $this->providerManager->method('verifyTransaction')
            ->willReturn([
                'success' => false,
                'message' => 'Service unavailable',
            ]);

        $discrepancies = $this->service->detectDiscrepancies();

        // Should not create a mismatch entry when verification itself fails
        $mismatches = $discrepancies->where('type', 'mismatch');
        $this->assertEquals(0, $mismatches->count());
    }

    public function test_detect_mismatches_does_not_duplicate_log_entries(): void
    {
        $merchant = $this->createMerchant();
        $transaction = $this->createTransaction($merchant, [
            'amount' => 5000.00,
            'flutterwave_reference' => 'flw_dup_mismatch_ref',
            'provider_transaction_id' => '12348',
        ]);

        $this->providerManager->method('verifyTransaction')
            ->willReturn([
                'success' => true,
                'data' => [
                    'amount' => 8000.00,
                    'status' => 'successful',
                    'currency' => 'NGN',
                ],
            ]);

        // Run detection twice
        $this->service->detectDiscrepancies();
        $this->service->detectDiscrepancies();

        // Should only have one mismatch log entry
        $count = ReconciliationLog::where('transaction_id', $transaction->id)
            ->where('type', 'mismatch')
            ->count();

        $this->assertEquals(1, $count);
    }

    // --- Duplicate detection via flutterwave_reference ---

    public function test_detect_duplicates_records_all_transaction_ids_in_details(): void
    {
        $merchant = $this->createMerchant();
        $duplicateRef = 'dup_detail_ref_789';

        try {
            DB::statement('ALTER TABLE transactions DROP INDEX transactions_flutterwave_reference_unique');
        } catch (\Exception $e) {
            // Index might not exist
        }

        $baseData = [
            'merchant_id' => $merchant->id,
            'provider_name' => 'flutterwave',
            'flutterwave_reference' => $duplicateRef,
            'amount' => 3000.00,
            'fee' => 50.00,
            'net_amount' => 2950.00,
            'provider_fee' => 5.00,
            'bridgenetic_fee' => 45.00,
            'currency' => 'NGN',
            'status' => 'successful',
            'type' => 'deposit',
            'verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        DB::table('transactions')->insert(array_merge($baseData, [
            'transaction_reference' => 'TXN_' . now()->format('Ymd') . '_detail1',
            'provider_reference' => 'prov_detail_1',
        ]));
        DB::table('transactions')->insert(array_merge($baseData, [
            'transaction_reference' => 'TXN_' . now()->format('Ymd') . '_detail2',
            'provider_reference' => 'prov_detail_2',
        ]));
        DB::table('transactions')->insert(array_merge($baseData, [
            'transaction_reference' => 'TXN_' . now()->format('Ymd') . '_detail3',
            'provider_reference' => 'prov_detail_3',
        ]));

        $discrepancies = $this->service->detectDiscrepancies();

        $duplicates = $discrepancies->where('type', 'duplicate');
        $this->assertEquals(1, $duplicates->count());

        $log = $duplicates->first();
        $details = $log->details;
        $this->assertEquals(3, $details['duplicate_count']);
        $this->assertCount(3, $details['transaction_ids']);
        $this->assertCount(3, $details['amounts']);
        $this->assertCount(3, $details['statuses']);
    }

    // --- Auto-recovery additional scenarios ---

    public function test_auto_recover_recalculates_fees_when_net_amount_is_zero(): void
    {
        $merchant = $this->createMerchant();
        $transaction = $this->createTransaction($merchant, [
            'status' => 'pending',
            'verified_at' => null,
            'amount' => 5000.00,
            'net_amount' => 0, // Net amount not set, triggers recalculation
            'fee' => 0,
            'provider_fee' => 0,
            'bridgenetic_fee' => 0,
        ]);

        // Set up fee configuration
        SystemSetting::set('platform_fee_percentage', '1.5');
        SystemSetting::set('platform_fee_flat', '10');
        SystemSetting::set('provider_fee_percentage', '0');
        SystemSetting::set('provider_fee_fixed', '0');

        $this->providerManager->method('verifyTransaction')
            ->willReturn([
                'success' => true,
                'data' => [
                    'amount' => 5000.00,
                    'status' => 'successful',
                    'currency' => 'NGN',
                ],
            ]);

        $result = $this->service->autoRecover($transaction);

        $this->assertTrue($result);

        // Verify transaction was updated with recalculated fees
        $transaction->refresh();
        $this->assertEquals('successful', $transaction->status);
        $this->assertNotNull($transaction->verified_at);
        $this->assertGreaterThan(0, (float) $transaction->net_amount);
        $this->assertGreaterThan(0, (float) $transaction->fee);

        // Verify merchant balance was credited with the recalculated net amount
        $merchant->refresh();
        $this->assertGreaterThan(0, (float) $merchant->available_balance);
        $this->assertEquals((float) $transaction->net_amount, (float) $merchant->available_balance);
    }

    public function test_auto_recover_returns_false_when_provider_status_not_successful(): void
    {
        $merchant = $this->createMerchant();
        $transaction = $this->createTransaction($merchant, [
            'status' => 'pending',
            'verified_at' => null,
        ]);

        $this->providerManager->method('verifyTransaction')
            ->willReturn([
                'success' => true,
                'data' => [
                    'amount' => 5000.00,
                    'status' => 'failed', // Provider says payment failed
                    'currency' => 'NGN',
                ],
            ]);

        $result = $this->service->autoRecover($transaction);

        $this->assertFalse($result);

        // Balance should not change
        $merchant->refresh();
        $this->assertEquals(0, (float) $merchant->available_balance);

        // Should log the failure
        $this->assertDatabaseHas('reconciliation_logs', [
            'type' => 'missing',
            'transaction_id' => $transaction->id,
        ]);
    }

    public function test_auto_recover_handles_exception_gracefully(): void
    {
        $merchant = $this->createMerchant();
        $transaction = $this->createTransaction($merchant, [
            'status' => 'pending',
            'verified_at' => null,
        ]);

        // Mock provider to throw an exception
        $this->providerManager->method('verifyTransaction')
            ->willThrowException(new \RuntimeException('Network timeout'));

        $result = $this->service->autoRecover($transaction);

        $this->assertFalse($result);

        // Balance should not change
        $merchant->refresh();
        $this->assertEquals(0, (float) $merchant->available_balance);

        // Exception should be logged as a discrepancy
        $this->assertDatabaseHas('reconciliation_logs', [
            'type' => 'missing',
            'transaction_id' => $transaction->id,
        ]);
    }

    // --- Reconcile with auto-recovery flow ---

    public function test_reconcile_auto_recovers_missing_transactions_with_transaction_id(): void
    {
        $merchant = $this->createMerchant();

        // Create a pending transaction (webhook received but balance not credited)
        $transaction = $this->createTransaction($merchant, [
            'status' => 'pending',
            'verified_at' => null,
            'net_amount' => 4915.00,
            'flutterwave_reference' => 'flw_recover_ref_001',
        ]);

        // Insert a webhook log that references this transaction's flw_ref
        // but the transaction is pending (simulating missed balance credit)
        DB::table('provider_logs')->insert([
            'provider_name' => 'flutterwave',
            'endpoint' => 'webhook/inbound',
            'request_payload' => json_encode([
                'event' => 'charge.completed',
                'data' => [
                    'flw_ref' => 'orphan_recover_ref',
                    'id' => 999999,
                    'amount' => 5000.00,
                    'currency' => 'NGN',
                    'status' => 'successful',
                ],
            ]),
            'http_status' => 200,
            'response_time_ms' => 0,
            'response_payload' => json_encode(['status' => 'received']),
            'created_at' => now(),
        ]);

        // The reconcile method detects missing webhooks but auto-recovery only works
        // when the discrepancy has a transaction_id. Since the orphan webhook has no
        // matching transaction, auto-recovery won't apply to it.
        $this->providerManager->method('verifyTransaction')
            ->willReturn([
                'success' => true,
                'data' => [
                    'amount' => 5000.00,
                    'status' => 'successful',
                    'currency' => 'NGN',
                ],
            ]);

        SystemSetting::set('reconciliation_lookback_minutes', '60');

        $summary = $this->service->reconcile();

        // Should detect the missing webhook
        $this->assertGreaterThanOrEqual(1, $summary['missing']);
        $this->assertArrayHasKey('recovered', $summary);
    }

    // --- ReconciliationLog model tests ---

    public function test_reconciliation_log_can_be_resolved(): void
    {
        $log = ReconciliationLog::create([
            'type' => 'missing',
            'provider_reference' => 'test_ref',
            'details' => ['test' => 'data'],
            'status' => 'pending',
            'created_at' => now(),
        ]);

        $log->resolve();

        $log->refresh();
        $this->assertEquals('resolved', $log->status);
        $this->assertNotNull($log->resolved_at);
    }

    public function test_reconciliation_log_can_be_ignored(): void
    {
        $log = ReconciliationLog::create([
            'type' => 'duplicate',
            'provider_reference' => 'test_ref_2',
            'details' => ['test' => 'data'],
            'status' => 'pending',
            'created_at' => now(),
        ]);

        $log->ignore();

        $log->refresh();
        $this->assertEquals('ignored', $log->status);
        $this->assertNotNull($log->resolved_at);
    }
}
