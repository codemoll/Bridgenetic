<?php

namespace Tests\Unit;

use App\Events\DepositReceived;
use App\Jobs\ProcessProviderWebhook;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Transaction;
use App\Models\VirtualAccount;
use App\Services\DepositService;
use App\Services\FeeService;
use App\Services\FraudDetectionService;
use App\Services\ProviderManager;
use App\Services\WalletService;
use App\Services\WebhookService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class ProcessProviderWebhookTest extends TestCase
{
    use RefreshDatabase;

    private Merchant $merchant;
    private Customer $customer;
    private VirtualAccount $virtualAccount;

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
        ]);

        $this->customer = Customer::create([
            'merchant_id' => $this->merchant->id,
            'customer_name' => 'John Doe',
            'customer_email' => 'john@example.com',
            'customer_phone' => '08098765432',
        ]);

        $this->virtualAccount = VirtualAccount::create([
            'merchant_id' => $this->merchant->id,
            'customer_id' => $this->customer->id,
            'account_number' => '7824556789',
            'account_name' => 'John Doe',
            'bank_name' => 'Wema Bank',
            'provider_reference' => 'va_ref_001',
            'provider_name' => 'flutterwave',
            'status' => 'active',
        ]);
    }

    public function test_flutterwave_successful_deposit_creates_transaction_and_credits_merchant(): void
    {
        Event::fake([DepositReceived::class]);

        $payload = $this->buildFlutterwavePayload(5000.00);

        // Mock ProviderManager to return successful verification
        $providerManager = $this->mock(ProviderManager::class);
        $providerManager->shouldReceive('verifyTransaction')
            ->with('flutterwave', ['id' => 12345])
            ->once()
            ->andReturn([
                'success' => true,
                'data' => [
                    'id' => 12345,
                    'tx_ref' => 'va_ref_001',
                    'flw_ref' => 'FLW-REF-001',
                    'amount' => 5000.00,
                    'currency' => 'NGN',
                    'status' => 'successful',
                ],
                'message' => 'Transaction verified successfully',
            ]);

        $job = new ProcessProviderWebhook('flutterwave', $payload);
        $job->handle(
            app(DepositService::class),
            $providerManager,
            app(FeeService::class),
            app(WalletService::class),
            app(WebhookService::class),
            app(FraudDetectionService::class),
        );

        // Assert transaction was created
        $this->assertDatabaseHas('transactions', [
            'merchant_id' => $this->merchant->id,
            'flutterwave_reference' => 'FLW-REF-001',
            'provider_name' => 'flutterwave',
            'amount' => 5000.00,
            'status' => 'successful',
            'type' => 'deposit',
        ]);

        // Assert merchant balance was credited
        $this->merchant->refresh();
        $transaction = Transaction::where('flutterwave_reference', 'FLW-REF-001')->first();
        $this->assertNotNull($transaction);
        $this->assertEquals($transaction->net_amount, $this->merchant->available_balance);
        $this->assertNotNull($transaction->verified_at);

        // Assert deposit event was dispatched
        Event::assertDispatched(DepositReceived::class);
    }

    public function test_flutterwave_amount_mismatch_rejects_transaction(): void
    {
        Event::fake([DepositReceived::class]);

        $payload = $this->buildFlutterwavePayload(5000.00);

        // Mock ProviderManager to return different amount in verification
        $providerManager = $this->mock(ProviderManager::class);
        $providerManager->shouldReceive('verifyTransaction')
            ->with('flutterwave', ['id' => 12345])
            ->once()
            ->andReturn([
                'success' => true,
                'data' => [
                    'id' => 12345,
                    'tx_ref' => 'va_ref_001',
                    'flw_ref' => 'FLW-REF-001',
                    'amount' => 3000.00, // Different amount!
                    'currency' => 'NGN',
                    'status' => 'successful',
                ],
                'message' => 'Transaction verified successfully',
            ]);

        $job = new ProcessProviderWebhook('flutterwave', $payload);
        $job->handle(
            app(DepositService::class),
            $providerManager,
            app(FeeService::class),
            app(WalletService::class),
            app(WebhookService::class),
            app(FraudDetectionService::class),
        );

        // Assert NO transaction was created
        $this->assertDatabaseMissing('transactions', [
            'flutterwave_reference' => 'FLW-REF-001',
        ]);

        // Assert merchant balance was NOT credited
        $this->merchant->refresh();
        $this->assertEquals(0, (float) $this->merchant->available_balance);

        Event::assertNotDispatched(DepositReceived::class);
    }

    public function test_flutterwave_currency_mismatch_rejects_transaction(): void
    {
        Event::fake([DepositReceived::class]);

        $payload = $this->buildFlutterwavePayload(5000.00);

        // Mock ProviderManager to return different currency in verification
        $providerManager = $this->mock(ProviderManager::class);
        $providerManager->shouldReceive('verifyTransaction')
            ->with('flutterwave', ['id' => 12345])
            ->once()
            ->andReturn([
                'success' => true,
                'data' => [
                    'id' => 12345,
                    'tx_ref' => 'va_ref_001',
                    'flw_ref' => 'FLW-REF-001',
                    'amount' => 5000.00,
                    'currency' => 'USD', // Different currency!
                    'status' => 'successful',
                ],
                'message' => 'Transaction verified successfully',
            ]);

        $job = new ProcessProviderWebhook('flutterwave', $payload);
        $job->handle(
            app(DepositService::class),
            $providerManager,
            app(FeeService::class),
            app(WalletService::class),
            app(WebhookService::class),
            app(FraudDetectionService::class),
        );

        // Assert NO transaction was created
        $this->assertDatabaseMissing('transactions', [
            'flutterwave_reference' => 'FLW-REF-001',
        ]);

        // Assert merchant balance was NOT credited
        $this->merchant->refresh();
        $this->assertEquals(0, (float) $this->merchant->available_balance);

        Event::assertNotDispatched(DepositReceived::class);
    }

    public function test_flutterwave_verification_failure_throws_exception_for_retry(): void
    {
        $payload = $this->buildFlutterwavePayload(5000.00);

        // Mock ProviderManager to return failed verification
        $providerManager = $this->mock(ProviderManager::class);
        $providerManager->shouldReceive('verifyTransaction')
            ->with('flutterwave', ['id' => 12345])
            ->once()
            ->andReturn([
                'success' => false,
                'message' => 'Network timeout',
                'data' => [],
            ]);

        $job = new ProcessProviderWebhook('flutterwave', $payload);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Flutterwave verification failed for transaction 12345');

        $job->handle(
            app(DepositService::class),
            $providerManager,
            app(FeeService::class),
            app(WalletService::class),
            app(WebhookService::class),
            app(FraudDetectionService::class),
        );
    }

    public function test_flutterwave_idempotency_skips_duplicate_processing(): void
    {
        Event::fake([DepositReceived::class]);

        // Create an existing transaction with the same flutterwave_reference
        Transaction::create([
            'merchant_id' => $this->merchant->id,
            'transaction_reference' => 'TXN_20250101_EXISTING',
            'provider_reference' => 'va_ref_001',
            'flutterwave_reference' => 'FLW-REF-001',
            'provider_name' => 'flutterwave',
            'amount' => 5000,
            'fee' => 50,
            'net_amount' => 4950,
            'currency' => 'NGN',
            'status' => 'successful',
            'type' => 'deposit',
        ]);

        $payload = $this->buildFlutterwavePayload(5000.00);

        // ProviderManager should NOT be called since we skip early
        $providerManager = $this->mock(ProviderManager::class);
        $providerManager->shouldNotReceive('verifyTransaction');

        $job = new ProcessProviderWebhook('flutterwave', $payload);
        $job->handle(
            app(DepositService::class),
            $providerManager,
            app(FeeService::class),
            app(WalletService::class),
            app(WebhookService::class),
            app(FraudDetectionService::class),
        );

        // Assert no new transaction was created
        $this->assertEquals(1, Transaction::where('flutterwave_reference', 'FLW-REF-001')->count());

        Event::assertNotDispatched(DepositReceived::class);
    }

    public function test_flutterwave_non_successful_status_does_not_credit(): void
    {
        Event::fake([DepositReceived::class]);

        $payload = $this->buildFlutterwavePayload(5000.00);

        // Mock ProviderManager to return pending status
        $providerManager = $this->mock(ProviderManager::class);
        $providerManager->shouldReceive('verifyTransaction')
            ->with('flutterwave', ['id' => 12345])
            ->once()
            ->andReturn([
                'success' => true,
                'data' => [
                    'id' => 12345,
                    'tx_ref' => 'va_ref_001',
                    'flw_ref' => 'FLW-REF-001',
                    'amount' => 5000.00,
                    'currency' => 'NGN',
                    'status' => 'pending', // Not successful
                ],
                'message' => 'Transaction verified',
            ]);

        $job = new ProcessProviderWebhook('flutterwave', $payload);
        $job->handle(
            app(DepositService::class),
            $providerManager,
            app(FeeService::class),
            app(WalletService::class),
            app(WebhookService::class),
            app(FraudDetectionService::class),
        );

        // Assert NO transaction was created
        $this->assertDatabaseMissing('transactions', [
            'flutterwave_reference' => 'FLW-REF-001',
        ]);

        // Assert merchant balance was NOT credited
        $this->merchant->refresh();
        $this->assertEquals(0, (float) $this->merchant->available_balance);

        Event::assertNotDispatched(DepositReceived::class);
    }

    public function test_job_has_correct_retry_configuration(): void
    {
        $job = new ProcessProviderWebhook('flutterwave', []);

        $this->assertEquals(3, $job->tries);
        $this->assertEquals([60, 300, 900], $job->backoff);
    }

    public function test_flutterwave_creates_transaction_with_fee_breakdown(): void
    {
        Event::fake([DepositReceived::class]);

        $payload = $this->buildFlutterwavePayload(10000.00);

        $providerManager = $this->mock(ProviderManager::class);
        $providerManager->shouldReceive('verifyTransaction')
            ->with('flutterwave', ['id' => 12345])
            ->once()
            ->andReturn([
                'success' => true,
                'data' => [
                    'id' => 12345,
                    'tx_ref' => 'va_ref_001',
                    'flw_ref' => 'FLW-REF-001',
                    'amount' => 10000.00,
                    'currency' => 'NGN',
                    'status' => 'successful',
                ],
                'message' => 'Transaction verified successfully',
            ]);

        $job = new ProcessProviderWebhook('flutterwave', $payload);
        $job->handle(
            app(DepositService::class),
            $providerManager,
            app(FeeService::class),
            app(WalletService::class),
            app(WebhookService::class),
            app(FraudDetectionService::class),
        );

        $transaction = Transaction::where('flutterwave_reference', 'FLW-REF-001')->first();
        $this->assertNotNull($transaction);

        // Verify fee breakdown fields are populated
        $this->assertNotNull($transaction->provider_fee);
        $this->assertNotNull($transaction->bridgenetic_fee);
        $this->assertNotNull($transaction->net_amount);
        $this->assertNotNull($transaction->verified_at);

        // Verify net_amount = amount - total fee
        $this->assertEquals(
            round($transaction->amount - $transaction->fee, 2),
            round((float) $transaction->net_amount, 2)
        );
    }

    /**
     * Build a standard Flutterwave webhook payload for testing.
     */
    private function buildFlutterwavePayload(float $amount): array
    {
        return [
            'event' => 'charge.completed',
            'data' => [
                'id' => 12345,
                'tx_ref' => 'va_ref_001',
                'flw_ref' => 'FLW-REF-001',
                'amount' => $amount,
                'currency' => 'NGN',
                'status' => 'successful',
                'payment_type' => 'bank_transfer',
                'narration' => 'Payment for services',
                'customer' => [
                    'name' => 'John Doe',
                    'email' => 'john@example.com',
                    'phone_number' => '7824556789',
                ],
            ],
        ];
    }
}
