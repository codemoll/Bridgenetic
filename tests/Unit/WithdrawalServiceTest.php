<?php

namespace Tests\Unit;

use App\Exceptions\InsufficientBalanceException;
use App\Jobs\ProcessPayout;
use App\Models\Merchant;
use App\Models\SystemSetting;
use App\Models\Withdrawal;
use App\Services\FeeService;
use App\Services\FraudDetectionService;
use App\Services\ProviderManager;
use App\Services\WalletService;
use App\Services\WithdrawalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Tests\TestCase;

class WithdrawalServiceTest extends TestCase
{
    use RefreshDatabase;

    private WithdrawalService $withdrawalService;
    private WalletService $walletService;
    private FeeService $feeService;
    private ProviderManager $providerManager;
    private FraudDetectionService $fraudDetectionService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->walletService = new WalletService();

        $this->feeService = Mockery::mock(FeeService::class);
        $this->feeService->shouldReceive('getWithdrawalFee')->andReturn(50.00)->byDefault();

        $this->providerManager = Mockery::mock(ProviderManager::class);
        $this->providerManager->shouldReceive('resolveBankAccount')->andReturn([
            'success' => true,
            'data' => ['account_name' => 'John Doe'],
        ])->byDefault();

        $this->fraudDetectionService = Mockery::mock(FraudDetectionService::class);
        $this->fraudDetectionService->shouldReceive('checkWithdrawalFailureRate')->andReturn(false)->byDefault();
        $this->fraudDetectionService->shouldReceive('checkWithdrawalAmount')->andReturn(false)->byDefault();

        $this->withdrawalService = new WithdrawalService(
            $this->feeService,
            $this->walletService,
            $this->providerManager,
            $this->fraudDetectionService,
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    private function createMerchant(float $availableBalance = 0.00, float $pendingBalance = 0.00, float $withdrawnBalance = 0.00): Merchant
    {
        return Merchant::create([
            'business_name' => 'Test Business ' . uniqid(),
            'business_email' => 'test' . uniqid() . '@example.com',
            'phone' => '08012345678',
            'password' => 'password123',
            'status' => 'active',
            'available_balance' => $availableBalance,
            'pending_balance' => $pendingBalance,
            'withdrawn_balance' => $withdrawnBalance,
        ]);
    }

    private function withdrawalData(float $amount = 5000.00): array
    {
        return [
            'amount' => $amount,
            'bank_name' => 'Access Bank',
            'account_number' => '0123456789',
            'account_name' => 'John Doe',
            'bank_code' => '044',
        ];
    }

    // =========================================================================
    // Test successful withdrawal: balance debit → payout → completion → balance update
    // =========================================================================

    public function test_successful_withdrawal_debits_balance_and_creates_record(): void
    {
        Queue::fake();
        $merchant = $this->createMerchant(10000.00);

        $withdrawal = $this->withdrawalService->create($merchant, $this->withdrawalData(5000.00));

        $merchant->refresh();

        // Balance should be debited: 10000 - (5000 + 50 fee) = 4950
        $this->assertEquals(4950.00, (float) $merchant->available_balance);
        // Amount should be in pending
        $this->assertEquals(5000.00, (float) $merchant->pending_balance);
        // Withdrawal record created
        $this->assertDatabaseHas('withdrawals', [
            'id' => $withdrawal->id,
            'merchant_id' => $merchant->id,
            'amount' => 5000.00,
            'fee' => 50.00,
            'bank_name' => 'Access Bank',
            'account_number' => '0123456789',
            'bank_code' => '044',
            'retry_count' => 0,
        ]);
    }

    public function test_successful_withdrawal_creates_wallet_ledger_entry(): void
    {
        Queue::fake();
        $merchant = $this->createMerchant(10000.00);

        $this->withdrawalService->create($merchant, $this->withdrawalData(5000.00));

        $this->assertDatabaseHas('wallet_ledgers', [
            'merchant_id' => $merchant->id,
            'type' => 'debit',
            'amount' => 5050.00, // amount + fee
            'balance_before' => 10000.00,
            'balance_after' => 4950.00,
        ]);
    }

    public function test_successful_withdrawal_resolves_bank_account(): void
    {
        Queue::fake();
        $merchant = $this->createMerchant(10000.00);

        $this->providerManager->shouldReceive('resolveBankAccount')
            ->once()
            ->with('0123456789', '044')
            ->andReturn([
                'success' => true,
                'data' => ['account_name' => 'Resolved Name'],
            ]);

        $withdrawal = $this->withdrawalService->create($merchant, $this->withdrawalData(5000.00));

        // Should use the resolved account name
        $this->assertEquals('Resolved Name', $withdrawal->account_name);
    }

    public function test_successful_withdrawal_with_auto_approve_dispatches_payout_job(): void
    {
        Queue::fake();
        $merchant = $this->createMerchant(10000.00);

        // Set auto-approve threshold above the withdrawal amount
        SystemSetting::set('auto_approve_withdrawal_threshold', '10000');

        $withdrawal = $this->withdrawalService->create($merchant, $this->withdrawalData(5000.00));

        // Should be auto-approved and payout job dispatched
        $this->assertEquals('approved', $withdrawal->status);
        $this->assertNotNull($withdrawal->approved_at);
        Queue::assertPushed(ProcessPayout::class, function ($job) use ($withdrawal) {
            return $job->withdrawal->id === $withdrawal->id;
        });
    }

    public function test_full_withdrawal_lifecycle_debit_payout_completion(): void
    {
        Queue::fake();
        $merchant = $this->createMerchant(10000.00);

        // Set auto-approve threshold
        SystemSetting::set('auto_approve_withdrawal_threshold', '10000');

        // Step 1: Create withdrawal (debits balance)
        $withdrawal = $this->withdrawalService->create($merchant, $this->withdrawalData(5000.00));
        $merchant->refresh();
        $this->assertEquals(4950.00, (float) $merchant->available_balance);
        $this->assertEquals(5000.00, (float) $merchant->pending_balance);
        $this->assertEquals('approved', $withdrawal->status);

        // Step 2: Simulate payout completion (what ProcessPayout does on success)
        $this->walletService->completeWithdrawal($merchant, 5000.00, $withdrawal->reference . '-COMP');
        $withdrawal->update([
            'status' => 'completed',
            'processed_at' => now(),
        ]);

        // Step 3: Verify final balance state
        $merchant->refresh();
        $this->assertEquals(4950.00, (float) $merchant->available_balance);
        $this->assertEquals(0.00, (float) $merchant->pending_balance);
        $this->assertEquals(5000.00, (float) $merchant->withdrawn_balance);
        $this->assertEquals('completed', $withdrawal->fresh()->status);
    }

    // =========================================================================
    // Test failed payout: reversal restores balance
    // =========================================================================

    public function test_failed_payout_reversal_restores_balance(): void
    {
        Queue::fake();
        $merchant = $this->createMerchant(10000.00);

        // Set auto-approve threshold
        SystemSetting::set('auto_approve_withdrawal_threshold', '10000');

        // Step 1: Create withdrawal (debits balance)
        $withdrawal = $this->withdrawalService->create($merchant, $this->withdrawalData(5000.00));
        $merchant->refresh();
        $this->assertEquals(4950.00, (float) $merchant->available_balance);
        $this->assertEquals(5000.00, (float) $merchant->pending_balance);

        // Step 2: Simulate payout failure — reverse the withdrawal
        $this->walletService->reverseWithdrawal($merchant, 5000.00, 50.00, $withdrawal->reference . '-REV');
        $withdrawal->update([
            'status' => 'failed',
            'failure_reason' => 'Transfer failed at provider',
        ]);

        // Step 3: Verify balance is fully restored
        $merchant->refresh();
        $this->assertEquals(10000.00, (float) $merchant->available_balance);
        $this->assertEquals(0.00, (float) $merchant->pending_balance);
        $this->assertEquals(0.00, (float) $merchant->withdrawn_balance);
        $this->assertEquals('failed', $withdrawal->fresh()->status);
    }

    public function test_rejection_reverses_balance_debit(): void
    {
        Queue::fake();
        $merchant = $this->createMerchant(10000.00);

        // Create withdrawal (no auto-approve)
        $withdrawal = $this->withdrawalService->create($merchant, $this->withdrawalData(5000.00));
        $merchant->refresh();
        $this->assertEquals(4950.00, (float) $merchant->available_balance);
        $this->assertEquals(5000.00, (float) $merchant->pending_balance);

        // Admin rejects the withdrawal
        $this->withdrawalService->reject($withdrawal, 'Suspicious activity');

        // Balance should be fully restored
        $merchant->refresh();
        $this->assertEquals(10000.00, (float) $merchant->available_balance);
        $this->assertEquals(0.00, (float) $merchant->pending_balance);

        $withdrawal->refresh();
        $this->assertEquals('rejected', $withdrawal->status);
        $this->assertEquals('Suspicious activity', $withdrawal->failure_reason);
    }

    public function test_rejection_creates_reversal_ledger_entry(): void
    {
        Queue::fake();
        $merchant = $this->createMerchant(10000.00);

        $withdrawal = $this->withdrawalService->create($merchant, $this->withdrawalData(5000.00));

        $this->withdrawalService->reject($withdrawal, 'Test rejection');

        // Should have a credit ledger entry for the reversal
        $this->assertDatabaseHas('wallet_ledgers', [
            'merchant_id' => $merchant->id,
            'type' => 'credit',
            'amount' => 5050.00, // amount + fee returned
        ]);
    }

    // =========================================================================
    // Test insufficient balance rejection
    // =========================================================================

    public function test_insufficient_balance_throws_exception(): void
    {
        Queue::fake();
        $merchant = $this->createMerchant(100.00);

        $this->expectException(InsufficientBalanceException::class);

        $this->withdrawalService->create($merchant, $this->withdrawalData(5000.00));
    }

    public function test_insufficient_balance_does_not_modify_balance(): void
    {
        Queue::fake();
        $merchant = $this->createMerchant(100.00);

        try {
            $this->withdrawalService->create($merchant, $this->withdrawalData(5000.00));
        } catch (InsufficientBalanceException $e) {
            // Expected
        }

        $merchant->refresh();
        $this->assertEquals(100.00, (float) $merchant->available_balance);
        $this->assertEquals(0.00, (float) $merchant->pending_balance);
    }

    public function test_insufficient_balance_does_not_create_withdrawal_record(): void
    {
        Queue::fake();
        $merchant = $this->createMerchant(100.00);

        try {
            $this->withdrawalService->create($merchant, $this->withdrawalData(5000.00));
        } catch (InsufficientBalanceException $e) {
            // Expected
        }

        $this->assertDatabaseMissing('withdrawals', [
            'merchant_id' => $merchant->id,
        ]);
    }

    public function test_insufficient_balance_when_amount_plus_fee_exceeds_balance(): void
    {
        Queue::fake();
        // Balance is 5000, amount is 4980, fee is 50 → total 5030 > 5000
        $merchant = $this->createMerchant(5000.00);

        $this->expectException(InsufficientBalanceException::class);

        $this->withdrawalService->create($merchant, $this->withdrawalData(4980.00));
    }

    public function test_withdrawal_succeeds_when_balance_exactly_covers_amount_plus_fee(): void
    {
        Queue::fake();
        // Balance is 5050, amount is 5000, fee is 50 → total 5050 = 5050
        $merchant = $this->createMerchant(5050.00);

        $withdrawal = $this->withdrawalService->create($merchant, $this->withdrawalData(5000.00));

        $merchant->refresh();
        $this->assertEquals(0.00, (float) $merchant->available_balance);
        $this->assertEquals(5000.00, (float) $merchant->pending_balance);
        $this->assertNotNull($withdrawal->id);
    }

    // =========================================================================
    // Test auto-approve vs manual approval threshold
    // =========================================================================

    public function test_auto_approve_below_threshold(): void
    {
        Queue::fake();
        $merchant = $this->createMerchant(10000.00);

        SystemSetting::set('auto_approve_withdrawal_threshold', '6000');

        $withdrawal = $this->withdrawalService->create($merchant, $this->withdrawalData(5000.00));

        $this->assertEquals('approved', $withdrawal->status);
        $this->assertNotNull($withdrawal->approved_at);
        Queue::assertPushed(ProcessPayout::class);
    }

    public function test_manual_approval_above_threshold(): void
    {
        Queue::fake();
        $merchant = $this->createMerchant(20000.00);

        SystemSetting::set('auto_approve_withdrawal_threshold', '3000');

        $withdrawal = $this->withdrawalService->create($merchant, $this->withdrawalData(5000.00));

        $this->assertEquals('pending', $withdrawal->status);
        $this->assertNull($withdrawal->approved_at);
        Queue::assertNotPushed(ProcessPayout::class);
    }

    public function test_manual_approval_when_threshold_is_zero(): void
    {
        Queue::fake();
        $merchant = $this->createMerchant(10000.00);

        SystemSetting::set('auto_approve_withdrawal_threshold', '0');

        $withdrawal = $this->withdrawalService->create($merchant, $this->withdrawalData(5000.00));

        $this->assertEquals('pending', $withdrawal->status);
        $this->assertNull($withdrawal->approved_at);
        Queue::assertNotPushed(ProcessPayout::class);
    }

    public function test_auto_approve_at_exact_threshold(): void
    {
        Queue::fake();
        $merchant = $this->createMerchant(10000.00);

        SystemSetting::set('auto_approve_withdrawal_threshold', '5000');

        $withdrawal = $this->withdrawalService->create($merchant, $this->withdrawalData(5000.00));

        // Amount equals threshold — should be auto-approved
        $this->assertEquals('approved', $withdrawal->status);
        Queue::assertPushed(ProcessPayout::class);
    }

    public function test_manual_approval_when_no_threshold_setting_exists(): void
    {
        Queue::fake();
        $merchant = $this->createMerchant(10000.00);

        // Ensure no threshold setting exists
        SystemSetting::where('key', 'auto_approve_withdrawal_threshold')->delete();

        $withdrawal = $this->withdrawalService->create($merchant, $this->withdrawalData(5000.00));

        // Default behavior (threshold 0) means manual approval required
        $this->assertEquals('pending', $withdrawal->status);
        Queue::assertNotPushed(ProcessPayout::class);
    }

    public function test_approve_method_dispatches_payout_job(): void
    {
        Queue::fake();
        $merchant = $this->createMerchant(10000.00);

        // Create without auto-approve
        $withdrawal = $this->withdrawalService->create($merchant, $this->withdrawalData(5000.00));
        $this->assertEquals('pending', $withdrawal->status);

        // Manually approve
        $approved = $this->withdrawalService->approve($withdrawal);

        $this->assertEquals('approved', $approved->status);
        $this->assertNotNull($approved->approved_at);
        Queue::assertPushed(ProcessPayout::class, function ($job) use ($withdrawal) {
            return $job->withdrawal->id === $withdrawal->id;
        });
    }

    // =========================================================================
    // Additional edge cases
    // =========================================================================

    public function test_bank_account_resolution_failure_throws_exception(): void
    {
        Queue::fake();
        $merchant = $this->createMerchant(10000.00);

        $this->providerManager->shouldReceive('resolveBankAccount')
            ->once()
            ->andReturn([
                'success' => false,
                'message' => 'Account not found',
            ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Unable to verify bank account');

        $this->withdrawalService->create($merchant, $this->withdrawalData(5000.00));
    }

    public function test_bank_resolution_failure_does_not_debit_balance(): void
    {
        Queue::fake();
        $merchant = $this->createMerchant(10000.00);

        $this->providerManager->shouldReceive('resolveBankAccount')
            ->once()
            ->andReturn([
                'success' => false,
                'message' => 'Account not found',
            ]);

        try {
            $this->withdrawalService->create($merchant, $this->withdrawalData(5000.00));
        } catch (\RuntimeException $e) {
            // Expected
        }

        $merchant->refresh();
        $this->assertEquals(10000.00, (float) $merchant->available_balance);
        $this->assertEquals(0.00, (float) $merchant->pending_balance);
    }
}
