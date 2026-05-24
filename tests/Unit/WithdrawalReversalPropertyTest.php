<?php

namespace Tests\Unit;

use App\Models\Merchant;
use App\Models\WalletLedger;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature: flutterwave-payment-infrastructure, Property 5: Withdrawal Reversal Restores Balance
 *
 * For any merchant with a pending withdrawal that fails, the reversal SHALL return the
 * withdrawal amount from pending_balance to available_balance and return the withdrawal fee
 * to available_balance, such that available_balance after reversal equals available_balance
 * before the original withdrawal was initiated.
 *
 * Validates: Requirements 7.5, 8.5
 */
class WithdrawalReversalPropertyTest extends TestCase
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

    // ─── Generator ───────────────────────────────────────────────────────

    /**
     * Generate 120+ scenarios: credit merchant, initiate withdrawal, then reverse.
     *
     * Each case: [creditAmount, withdrawalAmount, fee]
     * Constraint: withdrawalAmount + fee <= creditAmount (so withdrawal succeeds)
     */
    private function generateWithdrawalReversalScenarios(): array
    {
        $cases = [];

        // ── Small amounts ── 30 cases
        for ($i = 0; $i < 30; $i++) {
            $creditAmount = round(mt_rand(500, 50000) / 100, 2); // 5.00 to 500.00
            $fee = round(mt_rand(10, 2000) / 100, 2); // 0.10 to 20.00
            $maxWithdrawal = $creditAmount - $fee;
            if ($maxWithdrawal <= 0.01) {
                $fee = round($creditAmount * 0.05, 2); // 5% fee
                $maxWithdrawal = $creditAmount - $fee;
            }
            $withdrawalAmount = round(mt_rand(1, (int)($maxWithdrawal * 100)) / 100, 2);
            $cases[] = [$creditAmount, $withdrawalAmount, $fee];
        }

        // ── Medium amounts ── 30 cases
        for ($i = 0; $i < 30; $i++) {
            $creditAmount = round(mt_rand(50000, 500000) / 100, 2); // 500.00 to 5,000.00
            $fee = round(mt_rand(100, 10000) / 100, 2); // 1.00 to 100.00
            $maxWithdrawal = $creditAmount - $fee;
            $withdrawalAmount = round(mt_rand(100, (int)($maxWithdrawal * 100)) / 100, 2);
            $cases[] = [$creditAmount, $withdrawalAmount, $fee];
        }

        // ── Large amounts ── 25 cases
        for ($i = 0; $i < 25; $i++) {
            $creditAmount = round(mt_rand(500000, 10000000) / 100, 2); // 5,000.00 to 100,000.00
            $fee = round(mt_rand(1000, 50000) / 100, 2); // 10.00 to 500.00
            $maxWithdrawal = $creditAmount - $fee;
            $withdrawalAmount = round(mt_rand(10000, (int)($maxWithdrawal * 100)) / 100, 2);
            $cases[] = [$creditAmount, $withdrawalAmount, $fee];
        }

        // ── Withdrawal of entire balance minus fee ── 15 cases
        for ($i = 0; $i < 15; $i++) {
            $creditAmount = round(mt_rand(10000, 1000000) / 100, 2); // 100.00 to 10,000.00
            $fee = round(mt_rand(100, 5000) / 100, 2); // 1.00 to 50.00
            $withdrawalAmount = round($creditAmount - $fee, 2); // withdraw everything possible
            $cases[] = [$creditAmount, $withdrawalAmount, $fee];
        }

        // ── Zero fee scenarios ── 10 cases
        for ($i = 0; $i < 10; $i++) {
            $creditAmount = round(mt_rand(1000, 500000) / 100, 2); // 10.00 to 5,000.00
            $fee = 0.00;
            $withdrawalAmount = round(mt_rand(100, (int)($creditAmount * 100)) / 100, 2);
            $cases[] = [$creditAmount, $withdrawalAmount, $fee];
        }

        // ── Very small fee scenarios ── 10 cases
        for ($i = 0; $i < 10; $i++) {
            $creditAmount = round(mt_rand(5000, 100000) / 100, 2); // 50.00 to 1,000.00
            $fee = 0.01; // minimum fee
            $maxWithdrawal = $creditAmount - $fee;
            $withdrawalAmount = round(mt_rand(100, (int)($maxWithdrawal * 100)) / 100, 2);
            $cases[] = [$creditAmount, $withdrawalAmount, $fee];
        }

        // ── Multiple credits before withdrawal ── 10 cases (represented as single credit sum)
        for ($i = 0; $i < 10; $i++) {
            $credit1 = round(mt_rand(1000, 100000) / 100, 2);
            $credit2 = round(mt_rand(1000, 100000) / 100, 2);
            $creditAmount = round($credit1 + $credit2, 2);
            $fee = round(mt_rand(100, 5000) / 100, 2);
            $maxWithdrawal = $creditAmount - $fee;
            if ($maxWithdrawal <= 0) {
                $fee = round($creditAmount * 0.02, 2);
                $maxWithdrawal = $creditAmount - $fee;
            }
            $withdrawalAmount = round(mt_rand(100, (int)($maxWithdrawal * 100)) / 100, 2);
            $cases[] = [$creditAmount, $withdrawalAmount, $fee];
        }

        // Filter out any invalid cases
        $cases = array_filter($cases, function ($case) {
            [$credit, $amount, $fee] = $case;
            return $credit > 0 && $amount > 0 && $fee >= 0 && ($amount + $fee) <= $credit;
        });

        return array_values($cases);
    }

    // ─── Property Tests ──────────────────────────────────────────────────

    /**
     * Property 5: Withdrawal Reversal Restores Balance
     *
     * For any merchant with a pending withdrawal that fails:
     * - available_balance after reversal = available_balance before withdrawal
     * - pending_balance returns to 0 after reversal
     *
     * Flow: credit → debitForWithdrawal → reverseWithdrawal
     * Assert balance is fully restored.
     *
     * Generates 120+ random test cases and asserts the property holds for all.
     *
     * **Validates: Requirements 7.5, 8.5**
     */
    public function test_property_withdrawal_reversal_restores_balance(): void
    {
        $cases = $this->generateWithdrawalReversalScenarios();

        $this->assertGreaterThanOrEqual(
            100,
            count($cases),
            'Property test must generate at least 100 withdrawal reversal cases. Got: ' . count($cases)
        );

        foreach ($cases as $index => $case) {
            [$creditAmount, $withdrawalAmount, $fee] = $case;

            $merchant = $this->createMerchant();

            $caseLabel = sprintf(
                'Case %d: credit=%.2f, withdrawal=%.2f, fee=%.2f',
                $index, $creditAmount, $withdrawalAmount, $fee
            );

            // Step 1: Credit the merchant
            $this->walletService->credit(
                $merchant,
                $creditAmount,
                "Initial credit for case {$index}",
                "CR-PROP5-{$index}"
            );

            $merchant->refresh();
            $balanceBeforeWithdrawal = (float) $merchant->available_balance;

            // Verify credit was applied correctly
            $this->assertEqualsWithDelta(
                $creditAmount,
                $balanceBeforeWithdrawal,
                0.01,
                "Credit not applied correctly. {$caseLabel}"
            );

            // Step 2: Initiate withdrawal (debitForWithdrawal)
            $this->walletService->debitForWithdrawal(
                $merchant,
                $withdrawalAmount,
                $fee,
                "WD-PROP5-{$index}"
            );

            $merchant->refresh();

            // Verify withdrawal debit was applied
            $expectedAvailableAfterDebit = round($creditAmount - $withdrawalAmount - $fee, 2);
            $this->assertEqualsWithDelta(
                $expectedAvailableAfterDebit,
                (float) $merchant->available_balance,
                0.01,
                "Withdrawal debit not applied correctly. {$caseLabel}"
            );

            $this->assertEqualsWithDelta(
                $withdrawalAmount,
                (float) $merchant->pending_balance,
                0.01,
                "Pending balance not set correctly after withdrawal. {$caseLabel}"
            );

            // Step 3: Reverse the withdrawal (simulating failure)
            $this->walletService->reverseWithdrawal(
                $merchant,
                $withdrawalAmount,
                $fee,
                "REV-PROP5-{$index}"
            );

            $merchant->refresh();

            // Assert: available_balance after reversal = available_balance before withdrawal
            $this->assertEqualsWithDelta(
                $balanceBeforeWithdrawal,
                (float) $merchant->available_balance,
                0.01,
                "available_balance after reversal should equal balance before withdrawal. {$caseLabel}. " .
                "Expected: {$balanceBeforeWithdrawal}, Got: {$merchant->available_balance}"
            );

            // Assert: pending_balance returns to 0 after reversal
            $this->assertEqualsWithDelta(
                0.00,
                (float) $merchant->pending_balance,
                0.01,
                "pending_balance should be 0 after reversal. {$caseLabel}. " .
                "Got: {$merchant->pending_balance}"
            );
        }
    }

    /**
     * Property 5 sub-assertion: Reversal creates correct ledger entry.
     *
     * For any withdrawal reversal, the reversal ledger entry SHALL be of type 'credit'
     * with amount = withdrawal_amount + fee, and balance_after = balance_before + amount.
     *
     * **Validates: Requirements 7.5, 8.5**
     */
    public function test_property_reversal_ledger_entry_correctness(): void
    {
        $cases = $this->generateWithdrawalReversalScenarios();
        $testedCases = 0;

        // Test a subset of 50 cases for ledger entry correctness
        $subset = array_slice($cases, 0, 50);

        foreach ($subset as $index => $case) {
            [$creditAmount, $withdrawalAmount, $fee] = $case;

            $merchant = $this->createMerchant();

            // Credit → Withdraw → Reverse
            $this->walletService->credit($merchant, $creditAmount, "Credit {$index}", "CR-LED-{$index}");
            $this->walletService->debitForWithdrawal($merchant, $withdrawalAmount, $fee, "WD-LED-{$index}");
            $reversalLedger = $this->walletService->reverseWithdrawal($merchant, $withdrawalAmount, $fee, "REV-LED-{$index}");

            $caseLabel = sprintf(
                'Case %d: credit=%.2f, withdrawal=%.2f, fee=%.2f',
                $index, $creditAmount, $withdrawalAmount, $fee
            );

            // Assert: reversal ledger entry type is 'credit'
            $this->assertEquals(
                'credit',
                $reversalLedger->type,
                "Reversal ledger entry should be type 'credit'. {$caseLabel}"
            );

            // Assert: reversal amount = withdrawal_amount + fee
            $expectedReversalAmount = round($withdrawalAmount + $fee, 2);
            $this->assertEqualsWithDelta(
                $expectedReversalAmount,
                (float) $reversalLedger->amount,
                0.01,
                "Reversal amount should be withdrawal + fee. {$caseLabel}. " .
                "Expected: {$expectedReversalAmount}, Got: {$reversalLedger->amount}"
            );

            // Assert: balance_after = balance_before + amount
            $expectedBalanceAfter = round((float) $reversalLedger->balance_before + $expectedReversalAmount, 2);
            $this->assertEqualsWithDelta(
                $expectedBalanceAfter,
                (float) $reversalLedger->balance_after,
                0.01,
                "Reversal balance_after should equal balance_before + amount. {$caseLabel}. " .
                "Expected: {$expectedBalanceAfter}, Got: {$reversalLedger->balance_after}"
            );

            $testedCases++;
        }

        $this->assertGreaterThanOrEqual(
            50,
            $testedCases,
            'Should have tested at least 50 reversal ledger entry cases'
        );
    }

    /**
     * Property 5 sub-assertion: Withdrawn balance is unaffected by reversal.
     *
     * For any withdrawal that is reversed (failed before completion), the withdrawn_balance
     * SHALL remain unchanged since the withdrawal never completed.
     *
     * **Validates: Requirements 7.5, 8.5**
     */
    public function test_property_reversal_does_not_affect_withdrawn_balance(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $initialWithdrawnBalance = round(mt_rand(0, 1000000) / 100, 2);
            $creditAmount = round(mt_rand(10000, 500000) / 100, 2);
            $fee = round(mt_rand(100, 5000) / 100, 2);
            $maxWithdrawal = $creditAmount - $fee;
            if ($maxWithdrawal <= 0) {
                $fee = round($creditAmount * 0.05, 2);
                $maxWithdrawal = $creditAmount - $fee;
            }
            $withdrawalAmount = round(mt_rand(100, (int)($maxWithdrawal * 100)) / 100, 2);

            $merchant = $this->createMerchant(0.00, 0.00, $initialWithdrawnBalance);

            // Credit → Withdraw → Reverse
            $this->walletService->credit($merchant, $creditAmount, "Credit {$i}", "CR-WB-{$i}");
            $this->walletService->debitForWithdrawal($merchant, $withdrawalAmount, $fee, "WD-WB-{$i}");
            $this->walletService->reverseWithdrawal($merchant, $withdrawalAmount, $fee, "REV-WB-{$i}");

            $merchant->refresh();

            $this->assertEqualsWithDelta(
                $initialWithdrawnBalance,
                (float) $merchant->withdrawn_balance,
                0.01,
                sprintf(
                    'Case %d: withdrawn_balance should remain %.2f after reversal, got %.2f',
                    $i, $initialWithdrawnBalance, (float) $merchant->withdrawn_balance
                )
            );
        }
    }
}
