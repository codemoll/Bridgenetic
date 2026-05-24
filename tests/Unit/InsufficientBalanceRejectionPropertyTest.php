<?php

namespace Tests\Unit;

use App\Exceptions\InsufficientBalanceException;
use App\Models\Merchant;
use App\Models\WalletLedger;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature: flutterwave-payment-infrastructure, Property 14: Insufficient Balance Rejection
 *
 * For any withdrawal request where the requested amount plus withdrawal fee exceeds the
 * merchant's available_balance, the system SHALL reject the request without modifying any
 * balance and return an error indicating insufficient funds with the available balance
 * and required amount.
 *
 * Validates: Requirements 7.7, 8.1
 */
class InsufficientBalanceRejectionPropertyTest extends TestCase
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
     * Generate 120+ scenarios where withdrawal amount + fee > available_balance.
     *
     * Each case: [availableBalance, withdrawalAmount, fee]
     * Constraint: withdrawalAmount + fee > availableBalance
     */
    private function generateInsufficientBalanceScenarios(): array
    {
        $cases = [];

        // ── Zero balance with any positive withdrawal ── 20 cases
        for ($i = 0; $i < 20; $i++) {
            $amount = round(mt_rand(1, 1000000) / 100, 2); // 0.01 to 10,000.00
            $fee = round(mt_rand(0, 10000) / 100, 2); // 0.00 to 100.00
            $cases[] = [0.00, $amount, $fee];
        }

        // ── Small balance, larger withdrawal ── 25 cases
        for ($i = 0; $i < 25; $i++) {
            $availableBalance = round(mt_rand(1, 10000) / 100, 2); // 0.01 to 100.00
            $excess = round(mt_rand(1, 50000) / 100, 2); // 0.01 to 500.00
            $fee = round(mt_rand(0, 5000) / 100, 2); // 0.00 to 50.00
            $amount = $availableBalance + $excess - $fee;
            // Ensure amount + fee > availableBalance
            if ($amount <= 0) {
                $amount = round(mt_rand(1, 10000) / 100, 2);
            }
            // Recalculate to guarantee the constraint
            if ($amount + $fee <= $availableBalance) {
                $amount = $availableBalance + 0.01;
            }
            $cases[] = [$availableBalance, round($amount, 2), $fee];
        }

        // ── Medium balance, withdrawal exceeds by small margin ── 25 cases
        for ($i = 0; $i < 25; $i++) {
            $availableBalance = round(mt_rand(10000, 500000) / 100, 2); // 100.00 to 5,000.00
            $fee = round(mt_rand(100, 10000) / 100, 2); // 1.00 to 100.00
            // Amount that when combined with fee exceeds balance by a small margin
            $excess = round(mt_rand(1, 100) / 100, 2); // 0.01 to 1.00
            $amount = $availableBalance - $fee + $excess;
            if ($amount <= 0) {
                $amount = $availableBalance + 0.01;
                $fee = 0.00;
            }
            $cases[] = [$availableBalance, round($amount, 2), $fee];
        }

        // ── Large balance, much larger withdrawal ── 20 cases
        for ($i = 0; $i < 20; $i++) {
            $availableBalance = round(mt_rand(100000, 10000000) / 100, 2); // 1,000.00 to 100,000.00
            $multiplier = mt_rand(2, 10); // 2x to 10x the balance
            $amount = round($availableBalance * $multiplier, 2);
            $fee = round(mt_rand(100, 100000) / 100, 2); // 1.00 to 1,000.00
            $cases[] = [$availableBalance, $amount, $fee];
        }

        // ── Fee alone exceeds balance ── 15 cases
        for ($i = 0; $i < 15; $i++) {
            $availableBalance = round(mt_rand(1, 5000) / 100, 2); // 0.01 to 50.00
            $amount = round(mt_rand(1, 100) / 100, 2); // 0.01 to 1.00
            $fee = $availableBalance + round(mt_rand(1, 10000) / 100, 2); // fee alone > balance
            $cases[] = [$availableBalance, $amount, round($fee, 2)];
        }

        // ── Exact boundary: amount + fee exceeds by exactly 0.01 ── 15 cases
        for ($i = 0; $i < 15; $i++) {
            $availableBalance = round(mt_rand(1000, 1000000) / 100, 2); // 10.00 to 10,000.00
            $fee = round(mt_rand(100, 10000) / 100, 2); // 1.00 to 100.00
            $amount = round($availableBalance - $fee + 0.01, 2); // exceeds by exactly 0.01
            if ($amount <= 0) {
                $amount = 0.01;
                $fee = $availableBalance + 0.01;
            }
            $cases[] = [$availableBalance, round($amount, 2), round($fee, 2)];
        }

        // Filter out any cases that don't satisfy the constraint (safety check)
        $cases = array_filter($cases, function ($case) {
            [$balance, $amount, $fee] = $case;
            return ($amount + $fee) > $balance && $amount > 0;
        });

        return array_values($cases);
    }

    // ─── Property Tests ──────────────────────────────────────────────────

    /**
     * Property 14: Insufficient Balance Rejection
     *
     * For any withdrawal request where amount + fee > available_balance:
     * - The request is rejected (InsufficientBalanceException thrown)
     * - No balance is modified (available, pending, withdrawn all unchanged)
     * - The error indicates insufficient funds with available and required amounts
     *
     * Generates 120+ random test cases and asserts the property holds for all.
     *
     * **Validates: Requirements 7.7, 8.1**
     */
    public function test_property_insufficient_balance_rejection(): void
    {
        $cases = $this->generateInsufficientBalanceScenarios();

        $this->assertGreaterThanOrEqual(
            100,
            count($cases),
            'Property test must generate at least 100 insufficient balance cases. Got: ' . count($cases)
        );

        foreach ($cases as $index => $case) {
            [$availableBalance, $withdrawalAmount, $fee] = $case;

            $pendingBalance = round(mt_rand(0, 100000) / 100, 2);
            $withdrawnBalance = round(mt_rand(0, 500000) / 100, 2);

            $merchant = $this->createMerchant($availableBalance, $pendingBalance, $withdrawnBalance);

            $caseLabel = sprintf(
                'Case %d: available=%.2f, amount=%.2f, fee=%.2f, total_required=%.2f',
                $index, $availableBalance, $withdrawalAmount, $fee, $withdrawalAmount + $fee
            );

            $reference = 'WD-PROP14-' . $index;

            // Assert: request is rejected with InsufficientBalanceException
            $exceptionThrown = false;
            $caughtException = null;

            try {
                $this->walletService->debitForWithdrawal($merchant, $withdrawalAmount, $fee, $reference);
            } catch (InsufficientBalanceException $e) {
                $exceptionThrown = true;
                $caughtException = $e;
            }

            $this->assertTrue(
                $exceptionThrown,
                "Expected InsufficientBalanceException was NOT thrown. {$caseLabel}"
            );

            // Assert: no balance was modified
            $merchant->refresh();

            $this->assertEqualsWithDelta(
                $availableBalance,
                (float) $merchant->available_balance,
                0.001,
                "available_balance was modified after rejection. {$caseLabel}"
            );

            $this->assertEqualsWithDelta(
                $pendingBalance,
                (float) $merchant->pending_balance,
                0.001,
                "pending_balance was modified after rejection. {$caseLabel}"
            );

            $this->assertEqualsWithDelta(
                $withdrawnBalance,
                (float) $merchant->withdrawn_balance,
                0.001,
                "withdrawn_balance was modified after rejection. {$caseLabel}"
            );

            // Assert: no ledger entry was created for this reference
            $this->assertDatabaseMissing('wallet_ledgers', [
                'reference' => $reference,
            ]);

            // Assert: error indicates insufficient funds with available and required amounts
            $this->assertEqualsWithDelta(
                $availableBalance,
                $caughtException->getAvailableBalance(),
                0.001,
                "Exception available balance incorrect. {$caseLabel}"
            );

            $expectedRequired = round($withdrawalAmount + $fee, 2);
            $this->assertEqualsWithDelta(
                $expectedRequired,
                $caughtException->getRequiredAmount(),
                0.001,
                "Exception required amount incorrect. {$caseLabel}"
            );

            // Assert: exception message contains both amounts (using sprintf %.2f format without thousands separator)
            $this->assertStringContainsString(
                sprintf('%.2f', $availableBalance),
                $caughtException->getMessage(),
                "Exception message should contain available balance. {$caseLabel}"
            );

            $this->assertStringContainsString(
                sprintf('%.2f', $expectedRequired),
                $caughtException->getMessage(),
                "Exception message should contain required amount. {$caseLabel}"
            );
        }
    }
}
