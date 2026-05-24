<?php

namespace Tests\Unit;

use App\Exceptions\InsufficientBalanceException;
use App\Models\Merchant;
use App\Models\WalletLedger;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletServiceTest extends TestCase
{
    use RefreshDatabase;

    private WalletService $walletService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->walletService = new WalletService();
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

    // --- debitForWithdrawal tests ---

    public function test_debit_for_withdrawal_debits_amount_plus_fee_from_available_balance(): void
    {
        $merchant = $this->createMerchant(1000.00);

        $ledger = $this->walletService->debitForWithdrawal($merchant, 500.00, 50.00, 'WD-001');

        $merchant->refresh();
        $this->assertEquals(450.00, (float) $merchant->available_balance);
        $this->assertEquals(500.00, (float) $merchant->pending_balance);
        $this->assertEquals('debit', $ledger->type);
        $this->assertEquals(550.00, (float) $ledger->amount);
        $this->assertEquals(1000.00, (float) $ledger->balance_before);
        $this->assertEquals(450.00, (float) $ledger->balance_after);
        $this->assertEquals('WD-001', $ledger->reference);
    }

    public function test_debit_for_withdrawal_throws_insufficient_balance_when_not_enough_funds(): void
    {
        $merchant = $this->createMerchant(100.00);

        $this->expectException(InsufficientBalanceException::class);

        $this->walletService->debitForWithdrawal($merchant, 500.00, 50.00, 'WD-002');
    }

    public function test_debit_for_withdrawal_does_not_modify_balance_on_insufficient_funds(): void
    {
        $merchant = $this->createMerchant(100.00);

        try {
            $this->walletService->debitForWithdrawal($merchant, 500.00, 50.00, 'WD-003');
        } catch (InsufficientBalanceException $e) {
            // Expected
        }

        $merchant->refresh();
        $this->assertEquals(100.00, (float) $merchant->available_balance);
        $this->assertEquals(0.00, (float) $merchant->pending_balance);
    }

    public function test_debit_for_withdrawal_with_exact_balance(): void
    {
        $merchant = $this->createMerchant(550.00);

        $ledger = $this->walletService->debitForWithdrawal($merchant, 500.00, 50.00, 'WD-004');

        $merchant->refresh();
        $this->assertEquals(0.00, (float) $merchant->available_balance);
        $this->assertEquals(500.00, (float) $merchant->pending_balance);
        $this->assertEquals(550.00, (float) $ledger->amount);
    }

    public function test_debit_for_withdrawal_with_zero_fee(): void
    {
        $merchant = $this->createMerchant(1000.00);

        $ledger = $this->walletService->debitForWithdrawal($merchant, 500.00, 0.00, 'WD-005');

        $merchant->refresh();
        $this->assertEquals(500.00, (float) $merchant->available_balance);
        $this->assertEquals(500.00, (float) $merchant->pending_balance);
        $this->assertEquals(500.00, (float) $ledger->amount);
    }

    // --- completeWithdrawal tests ---

    public function test_complete_withdrawal_moves_amount_from_pending_to_withdrawn(): void
    {
        $merchant = $this->createMerchant(500.00, 300.00, 200.00);

        $ledger = $this->walletService->completeWithdrawal($merchant, 300.00, 'WD-006');

        $merchant->refresh();
        $this->assertEquals(500.00, (float) $merchant->available_balance);
        $this->assertEquals(0.00, (float) $merchant->pending_balance);
        $this->assertEquals(500.00, (float) $merchant->withdrawn_balance);
        $this->assertEquals('debit', $ledger->type);
        $this->assertEquals(300.00, (float) $ledger->amount);
        $this->assertEquals('WD-006', $ledger->reference);
    }

    public function test_complete_withdrawal_partial_pending(): void
    {
        $merchant = $this->createMerchant(500.00, 1000.00, 0.00);

        $ledger = $this->walletService->completeWithdrawal($merchant, 400.00, 'WD-007');

        $merchant->refresh();
        $this->assertEquals(500.00, (float) $merchant->available_balance);
        $this->assertEquals(600.00, (float) $merchant->pending_balance);
        $this->assertEquals(400.00, (float) $merchant->withdrawn_balance);
    }

    // --- reverseWithdrawal tests ---

    public function test_reverse_withdrawal_returns_amount_and_fee_to_available_balance(): void
    {
        $merchant = $this->createMerchant(450.00, 500.00, 0.00);

        $ledger = $this->walletService->reverseWithdrawal($merchant, 500.00, 50.00, 'WD-008');

        $merchant->refresh();
        $this->assertEquals(1000.00, (float) $merchant->available_balance);
        $this->assertEquals(0.00, (float) $merchant->pending_balance);
        $this->assertEquals('credit', $ledger->type);
        $this->assertEquals(550.00, (float) $ledger->amount);
        $this->assertEquals(450.00, (float) $ledger->balance_before);
        $this->assertEquals(1000.00, (float) $ledger->balance_after);
        $this->assertEquals('WD-008', $ledger->reference);
    }

    public function test_reverse_withdrawal_with_zero_fee(): void
    {
        $merchant = $this->createMerchant(500.00, 300.00, 0.00);

        $ledger = $this->walletService->reverseWithdrawal($merchant, 300.00, 0.00, 'WD-009');

        $merchant->refresh();
        $this->assertEquals(800.00, (float) $merchant->available_balance);
        $this->assertEquals(0.00, (float) $merchant->pending_balance);
        $this->assertEquals(300.00, (float) $ledger->amount);
    }

    // --- Full lifecycle test ---

    public function test_full_withdrawal_lifecycle_debit_then_complete(): void
    {
        $merchant = $this->createMerchant(1000.00);

        // Step 1: Debit for withdrawal
        $this->walletService->debitForWithdrawal($merchant, 500.00, 50.00, 'WD-LIFE-1-DEBIT');
        $merchant->refresh();
        $this->assertEquals(450.00, (float) $merchant->available_balance);
        $this->assertEquals(500.00, (float) $merchant->pending_balance);

        // Step 2: Complete withdrawal
        $this->walletService->completeWithdrawal($merchant, 500.00, 'WD-LIFE-1-COMPLETE');
        $merchant->refresh();
        $this->assertEquals(450.00, (float) $merchant->available_balance);
        $this->assertEquals(0.00, (float) $merchant->pending_balance);
        $this->assertEquals(500.00, (float) $merchant->withdrawn_balance);
    }

    public function test_full_withdrawal_lifecycle_debit_then_reverse(): void
    {
        $merchant = $this->createMerchant(1000.00);

        // Step 1: Debit for withdrawal
        $this->walletService->debitForWithdrawal($merchant, 500.00, 50.00, 'WD-LIFE-2-DEBIT');
        $merchant->refresh();
        $this->assertEquals(450.00, (float) $merchant->available_balance);
        $this->assertEquals(500.00, (float) $merchant->pending_balance);

        // Step 2: Reverse withdrawal (failure scenario)
        $this->walletService->reverseWithdrawal($merchant, 500.00, 50.00, 'WD-LIFE-2-REVERSE');
        $merchant->refresh();
        $this->assertEquals(1000.00, (float) $merchant->available_balance);
        $this->assertEquals(0.00, (float) $merchant->pending_balance);
        $this->assertEquals(0.00, (float) $merchant->withdrawn_balance);
    }

    // --- InsufficientBalanceException tests ---

    public function test_insufficient_balance_exception_contains_available_and_required_amounts(): void
    {
        $merchant = $this->createMerchant(100.00);

        try {
            $this->walletService->debitForWithdrawal($merchant, 500.00, 50.00, 'WD-EXC');
            $this->fail('Expected InsufficientBalanceException was not thrown');
        } catch (InsufficientBalanceException $e) {
            $this->assertEquals(100.00, $e->getAvailableBalance());
            $this->assertEquals(550.00, $e->getRequiredAmount());
            $this->assertStringContainsString('100.00', $e->getMessage());
            $this->assertStringContainsString('550.00', $e->getMessage());
        }
    }

    // --- Ledger entry validation ---

    public function test_debit_for_withdrawal_creates_ledger_entry(): void
    {
        $merchant = $this->createMerchant(1000.00);

        $this->walletService->debitForWithdrawal($merchant, 500.00, 50.00, 'WD-LEDGER');

        $this->assertDatabaseHas('wallet_ledgers', [
            'merchant_id' => $merchant->id,
            'type' => 'debit',
            'amount' => 550.00,
            'balance_before' => 1000.00,
            'balance_after' => 450.00,
            'reference' => 'WD-LEDGER',
        ]);
    }

    public function test_complete_withdrawal_creates_ledger_entry(): void
    {
        $merchant = $this->createMerchant(500.00, 300.00);

        $this->walletService->completeWithdrawal($merchant, 300.00, 'WD-COMP-LEDGER');

        $this->assertDatabaseHas('wallet_ledgers', [
            'merchant_id' => $merchant->id,
            'type' => 'debit',
            'amount' => 300.00,
            'reference' => 'WD-COMP-LEDGER',
        ]);
    }

    public function test_reverse_withdrawal_creates_ledger_entry(): void
    {
        $merchant = $this->createMerchant(450.00, 500.00);

        $this->walletService->reverseWithdrawal($merchant, 500.00, 50.00, 'WD-REV-LEDGER');

        $this->assertDatabaseHas('wallet_ledgers', [
            'merchant_id' => $merchant->id,
            'type' => 'credit',
            'amount' => 550.00,
            'balance_before' => 450.00,
            'balance_after' => 1000.00,
            'reference' => 'WD-REV-LEDGER',
        ]);
    }
}
