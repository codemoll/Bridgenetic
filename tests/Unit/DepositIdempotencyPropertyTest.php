<?php

namespace Tests\Unit;

use App\Jobs\ProcessProviderWebhook;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Transaction;
use App\Models\VirtualAccount;
use App\Models\WalletLedger;
use App\Services\FeeService;
use App\Services\FraudDetectionService;
use App\Services\ProviderManager;
use App\Services\WalletService;
use App\Services\WebhookService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Tests\TestCase;

/**
 * Feature: flutterwave-payment-infrastructure, Property 7: Deposit Idempotency
 *
 * For any valid webhook payload processed successfully, processing the same payload
 * a second time (same flutterwave_reference) SHALL NOT create a duplicate transaction
 * and SHALL NOT credit the merchant balance again.
 *
 * Validates: Requirements 5.3, 14.3
 */
class DepositIdempotencyPropertyTest extends TestCase
{
    use RefreshDatabase;

    private WalletService $walletService;
    private FeeService $feeService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->walletService = new WalletService();
        $this->feeService = new FeeService();
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    // ─── Helpers ─────────────────────────────────────────────────────────

    private function createMerchant(): Merchant
    {
        return Merchant::create([
            'business_name' => 'Test Business ' . uniqid(),
            'business_email' => 'test' . uniqid() . '@example.com',
            'phone' => '080' . mt_rand(10000000, 99999999),
            'password' => 'password123',
            'status' => 'active',
            'available_balance' => 0.00,
            'pending_balance' => 0.00,
            'withdrawn_balance' => 0.00,
            'webhook_url' => null, // No webhook URL to avoid dispatch side effects
        ]);
    }

    private function createCustomer(Merchant $merchant): Customer
    {
        return Customer::create([
            'merchant_id' => $merchant->id,
            'customer_name' => 'Customer ' . uniqid(),
            'customer_email' => 'customer' . uniqid() . '@example.com',
            'customer_phone' => '080' . mt_rand(10000000, 99999999),
        ]);
    }

    private function createVirtualAccount(Merchant $merchant, Customer $customer): VirtualAccount
    {
        return VirtualAccount::create([
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'account_number' => '99' . mt_rand(10000000, 99999999),
            'account_name' => 'Test Account ' . uniqid(),
            'bank_name' => 'Wema Bank',
            'provider_reference' => 'FLW-VA-' . uniqid(),
            'provider_name' => 'flutterwave',
            'provider_payload' => ['test' => true],
            'status' => 'active',
        ]);
    }

    // ─── Generator ───────────────────────────────────────────────────────

    /**
     * Generate 120 valid webhook payloads with unique flutterwave_references.
     *
     * Each payload simulates a Flutterwave deposit webhook with realistic data.
     */
    private function generateWebhookPayloads(array $virtualAccounts): array
    {
        $payloads = [];

        for ($i = 0; $i < 120; $i++) {
            $va = $virtualAccounts[$i % count($virtualAccounts)];
            $amount = round(mt_rand(100, 5000000) / 100, 2); // 1.00 to 50000.00
            $flwRef = 'FLW-REF-' . uniqid() . '-' . $i;
            $transactionId = mt_rand(100000, 9999999);
            $txRef = $va->provider_reference;

            $payloads[] = [
                'flw_ref' => $flwRef,
                'transaction_id' => $transactionId,
                'amount' => $amount,
                'currency' => 'NGN',
                'virtual_account' => $va,
                'payload' => [
                    'event' => 'charge.completed',
                    'data' => [
                        'id' => $transactionId,
                        'tx_ref' => $txRef,
                        'flw_ref' => $flwRef,
                        'amount' => $amount,
                        'currency' => 'NGN',
                        'status' => 'successful',
                        'payment_type' => 'bank_transfer',
                        'virtual_account_number' => $va->account_number,
                        'customer' => [
                            'name' => 'Test Payer ' . $i,
                            'phone_number' => $va->account_number,
                            'bank' => 'GTBank',
                        ],
                        'narration' => 'Payment ' . $i,
                    ],
                ],
            ];
        }

        return $payloads;
    }

    // ─── Property Test ───────────────────────────────────────────────────

    /**
     * Property 7: Deposit Idempotency
     *
     * For any valid webhook payload processed successfully, processing the same
     * payload a second time (same flutterwave_reference) SHALL NOT create a
     * duplicate transaction and SHALL NOT credit the merchant balance again.
     *
     * Generates 120 random webhook payloads, processes each twice, and asserts
     * idempotency holds for every case.
     *
     * **Validates: Requirements 5.3, 14.3**
     */
    public function test_property_deposit_idempotency_no_duplicate_transactions(): void
    {
        // Create test infrastructure: merchants, customers, virtual accounts
        $merchants = [];
        $virtualAccounts = [];

        for ($i = 0; $i < 5; $i++) {
            $merchant = $this->createMerchant();
            $customer = $this->createCustomer($merchant);
            $va = $this->createVirtualAccount($merchant, $customer);
            $merchants[] = $merchant;
            $virtualAccounts[] = $va;
        }

        $payloads = $this->generateWebhookPayloads($virtualAccounts);

        $this->assertGreaterThanOrEqual(
            100,
            count($payloads),
            'Property test must generate at least 100 webhook payloads. Got: ' . count($payloads)
        );

        // Mock the ProviderManager to return successful verification matching the payload
        $mockProviderManager = Mockery::mock(ProviderManager::class);
        $this->app->instance(ProviderManager::class, $mockProviderManager);

        // Mock WebhookService to avoid side effects
        $mockWebhookService = Mockery::mock(WebhookService::class);
        $mockWebhookService->shouldReceive('dispatch')->andReturnNull();
        $this->app->instance(WebhookService::class, $mockWebhookService);

        foreach ($payloads as $index => $testCase) {
            $flwRef = $testCase['flw_ref'];
            $amount = $testCase['amount'];
            $transactionId = $testCase['transaction_id'];
            $va = $testCase['virtual_account'];
            $payload = $testCase['payload'];
            $merchant = $va->merchant;

            // Configure mock to return successful verification with matching amount
            $mockProviderManager->shouldReceive('verifyTransaction')
                ->with('flutterwave', ['id' => $transactionId])
                ->andReturn([
                    'success' => true,
                    'data' => [
                        'id' => $transactionId,
                        'tx_ref' => $va->provider_reference,
                        'flw_ref' => $flwRef,
                        'amount' => $amount,
                        'currency' => 'NGN',
                        'status' => 'successful',
                    ],
                    'message' => 'Transaction verified',
                ]);

            // Record state before first processing
            $merchant->refresh();
            $balanceBeforeFirst = (float) $merchant->available_balance;
            $transactionCountBefore = Transaction::where('flutterwave_reference', $flwRef)->count();

            // ── First processing: should create transaction and credit balance ──
            $job = new ProcessProviderWebhook('flutterwave', $payload);
            $job->handle(
                app(\App\Services\DepositService::class),
                $mockProviderManager,
                $this->feeService,
                $this->walletService,
                $mockWebhookService,
                app(FraudDetectionService::class),
            );

            // Verify first processing created exactly one transaction
            $transactionCountAfterFirst = Transaction::where('flutterwave_reference', $flwRef)->count();
            $this->assertEquals(
                1,
                $transactionCountAfterFirst,
                "First processing should create exactly 1 transaction. Case {$index} (flw_ref={$flwRef})"
            );

            // Record state after first processing
            $merchant->refresh();
            $balanceAfterFirst = (float) $merchant->available_balance;
            $ledgerCountAfterFirst = WalletLedger::where('merchant_id', $merchant->id)->count();

            // Verify balance was credited (net_amount > 0 for any positive deposit)
            $this->assertGreaterThan(
                $balanceBeforeFirst,
                $balanceAfterFirst,
                "First processing should credit merchant balance. Case {$index} (amount={$amount})"
            );

            // ── Second processing: same payload, should be idempotent ──
            $job2 = new ProcessProviderWebhook('flutterwave', $payload);
            $job2->handle(
                app(\App\Services\DepositService::class),
                $mockProviderManager,
                $this->feeService,
                $this->walletService,
                $mockWebhookService,
                app(FraudDetectionService::class),
            );

            // Assert: second processing does NOT create duplicate transaction
            $transactionCountAfterSecond = Transaction::where('flutterwave_reference', $flwRef)->count();
            $this->assertEquals(
                1,
                $transactionCountAfterSecond,
                "Second processing must NOT create duplicate transaction. Case {$index} (flw_ref={$flwRef}). " .
                "Expected 1 transaction, got {$transactionCountAfterSecond}"
            );

            // Assert: second processing does NOT credit merchant balance again
            $merchant->refresh();
            $balanceAfterSecond = (float) $merchant->available_balance;
            $this->assertEqualsWithDelta(
                $balanceAfterFirst,
                $balanceAfterSecond,
                0.01,
                "Second processing must NOT credit merchant balance again. Case {$index} (flw_ref={$flwRef}). " .
                "Balance after first: {$balanceAfterFirst}, Balance after second: {$balanceAfterSecond}"
            );

            // Assert: no additional ledger entries created
            $ledgerCountAfterSecond = WalletLedger::where('merchant_id', $merchant->id)->count();
            $this->assertEquals(
                $ledgerCountAfterFirst,
                $ledgerCountAfterSecond,
                "Second processing must NOT create additional ledger entries. Case {$index} (flw_ref={$flwRef})"
            );
        }
    }

    /**
     * Property 7 sub-assertion: Controller-level idempotency check.
     *
     * When a webhook with an existing flutterwave_reference arrives at the controller,
     * it should return HTTP 200 immediately without dispatching a job.
     *
     * **Validates: Requirements 5.3, 14.3**
     */
    public function test_property_controller_idempotency_returns_200_without_dispatching(): void
    {
        Queue::fake();

        // Disable rate limiting for this test to avoid 429 responses
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);

        $merchant = $this->createMerchant();
        $customer = $this->createCustomer($merchant);
        $va = $this->createVirtualAccount($merchant, $customer);

        $cases = 0;

        for ($i = 0; $i < 110; $i++) {
            $flwRef = 'FLW-CTRL-' . uniqid() . '-' . $i;
            $amount = round(mt_rand(100, 5000000) / 100, 2);
            $transactionId = mt_rand(100000, 9999999);

            // Pre-create a transaction with this flutterwave_reference (simulating already processed)
            Transaction::create([
                'merchant_id' => $merchant->id,
                'customer_id' => $customer->id,
                'virtual_account_id' => $va->id,
                'transaction_reference' => 'TXN_' . now()->format('Ymd') . '_' . strtoupper(substr(md5(uniqid()), 0, 10)),
                'provider_reference' => $va->provider_reference,
                'provider_name' => 'flutterwave',
                'provider_transaction_id' => (string) $transactionId,
                'provider_payload' => ['test' => true],
                'amount' => $amount,
                'fee' => 0,
                'net_amount' => $amount,
                'provider_fee' => 0,
                'bridgenetic_fee' => 0,
                'flutterwave_reference' => $flwRef,
                'currency' => 'NGN',
                'status' => 'successful',
                'type' => 'deposit',
                'processed_at' => now(),
                'verified_at' => now(),
            ]);

            $merchant->refresh();
            $balanceBefore = (float) $merchant->available_balance;
            $transactionCountBefore = Transaction::where('flutterwave_reference', $flwRef)->count();

            // Build webhook payload with the same flutterwave_reference
            $payload = [
                'event' => 'charge.completed',
                'data' => [
                    'id' => $transactionId,
                    'tx_ref' => $va->provider_reference,
                    'flw_ref' => $flwRef,
                    'amount' => $amount,
                    'currency' => 'NGN',
                    'status' => 'successful',
                    'virtual_account_number' => $va->account_number,
                    'customer' => [
                        'name' => 'Test Payer',
                        'phone_number' => $va->account_number,
                        'bank' => 'GTBank',
                    ],
                ],
            ];

            $rawBody = json_encode($payload);
            $webhookSecret = 'test-webhook-secret-' . $i;
            $signature = hash_hmac('sha512', $rawBody, $webhookSecret);

            // Configure the webhook secret for this request
            config(['flutterwave.webhook_secret_hash' => $webhookSecret]);

            // Send webhook request
            $response = $this->call(
                'POST',
                '/api/webhooks/flutterwave',
                [],
                [],
                [],
                [
                    'HTTP_VERIF_HASH' => $signature,
                    'CONTENT_TYPE' => 'application/json',
                ],
                $rawBody
            );

            // Assert: returns HTTP 200 (idempotent response)
            $this->assertEquals(
                200,
                $response->getStatusCode(),
                "Controller should return 200 for duplicate webhook. Case {$i} (flw_ref={$flwRef})"
            );

            // Assert: no duplicate transaction created
            $transactionCountAfter = Transaction::where('flutterwave_reference', $flwRef)->count();
            $this->assertEquals(
                $transactionCountBefore,
                $transactionCountAfter,
                "Controller idempotency check should prevent duplicate transaction. Case {$i} (flw_ref={$flwRef})"
            );

            // Assert: balance unchanged
            $merchant->refresh();
            $balanceAfter = (float) $merchant->available_balance;
            $this->assertEqualsWithDelta(
                $balanceBefore,
                $balanceAfter,
                0.01,
                "Controller idempotency should not credit balance. Case {$i} (flw_ref={$flwRef})"
            );

            $cases++;
        }

        $this->assertGreaterThanOrEqual(
            100,
            $cases,
            'Should have tested at least 100 controller idempotency cases. Got: ' . $cases
        );

        // Assert: no jobs were dispatched for duplicate webhooks
        Queue::assertNotPushed(ProcessProviderWebhook::class);
    }
}
