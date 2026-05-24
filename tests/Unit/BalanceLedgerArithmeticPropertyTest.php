<?php

namespace Tests\Unit;

use App\Exceptions\InsufficientBalanceException;
use App\Models\Merchant;
use App\Models\WalletLedger;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature: flutterwave-payment-infrastructure, Property 4: Balance Ledger Arithmetic
 *
 * For any sequence of deposit credits and withdrawal debits applied to a merchant balance
 * starting at 0, the available_balance SHALL equal the sum of all credit amounts minus the
 * sum of all successful debit amounts, and SHALL never become negative. Each ledger entry's
 * balance_after SHALL equal balance_before plus amount (for credits) or balance_before minus
 * amount (for debits).
 *
 * Validates: Requirements 7.1, 7.2, 7.3, 7.8
 */
class BalanceLedgerArithmeticPropertyTest extends TestCase
{
    use RefreshDatabase;

    private WalletService $walletService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->walletService = new WalletService();
    }

    private function createMerchant(): Merchant
    {
        return Merchant::create([
            'business_name' => 'Test Business ' . uniqid(),
            'business_email' => 'test' . uniqid() . '@example.com',
            'phone' => '08012345678',
            'password' => 'password123',
            'status' => 'active',
            'available_balance' => 0.00,
            'pending_balance' => 0.00,
            'withdrawn_balance' => 0.00,
        ]);
    }

    // ─── Generator ───────────────────────────────────────────────────────

    /**
     * Generate 120+ random sequences of credits and debits starting from balance 0.
     *
     * Each sequence is an array of operations: ['type' => 'credit'|'debit', 'amount' => float]
     * Debits are constrained to not exceed the running balance to test successful debits.
     * Some sequences include debits that would exceed balance to test rejection.
     */
    private function generateOperationSequences(): array
    {
        $sequences = [];

        // ── Short sequences (2-5 operations) ── 30 cases
        for ($i = 0; $i < 30; $i++) {
            $ops = [];
            $runningBalance = 0.0;
            $numOps = mt_rand(2, 5);

            for ($j = 0; $j < $numOps; $j++) {
                if ($runningBalance <= 0.01 || mt_rand(0, 1) === 0) {
                    // Credit
                    $amount = round(mt_rand(100, 100000) / 100, 2); // 1.00 to 1000.00
                    $ops[] = ['type' => 'credit', 'amount' => $amount];
                    $runningBalance += $amount;
                } else {
                    // Debit (within available balance)
                    $maxDebit = floor($runningBalance * 100) / 100;
                    $amount = round(mt_rand(1, (int)($maxDebit * 100)) / 100, 2);
                    $ops[] = ['type' => 'debit', 'amount' => $amount];
                    $runningBalance -= $amount;
                }
            }
            $sequences[] = $ops;
        }

        // ── Medium sequences (6-15 operations) ── 40 cases
        for ($i = 0; $i < 40; $i++) {
            $ops = [];
            $runningBalance = 0.0;
            $numOps = mt_rand(6, 15);

            for ($j = 0; $j < $numOps; $j++) {
                if ($runningBalance <= 0.01 || mt_rand(0, 2) === 0) {
                    // Credit
                    $amount = round(mt_rand(100, 500000) / 100, 2); // 1.00 to 5000.00
                    $ops[] = ['type' => 'credit', 'amount' => $amount];
                    $runningBalance += $amount;
                } else {
                    // Debit (within available balance)
                    $maxDebit = floor($runningBalance * 100) / 100;
                    $amount = round(mt_rand(1, (int)($maxDebit * 100)) / 100, 2);
                    $ops[] = ['type' => 'debit', 'amount' => $amount];
                    $runningBalance -= $amount;
                }
            }
            $sequences[] = $ops;
        }

        // ── Long sequences (16-30 operations) ── 30 cases
        for ($i = 0; $i < 30; $i++) {
            $ops = [];
            $runningBalance = 0.0;
            $numOps = mt_rand(16, 30);

            for ($j = 0; $j < $numOps; $j++) {
                if ($runningBalance <= 0.01 || mt_rand(0, 2) === 0) {
                    // Credit
                    $amount = round(mt_rand(100, 1000000) / 100, 2); // 1.00 to 10000.00
                    $ops[] = ['type' => 'credit', 'amount' => $amount];
                    $runningBalance += $amount;
                } else {
                    // Debit (within available balance)
                    $maxDebit = floor($runningBalance * 100) / 100;
                    $amount = round(mt_rand(1, (int)($maxDebit * 100)) / 100, 2);
                    $ops[] = ['type' => 'debit', 'amount' => $amount];
                    $runningBalance -= $amount;
                }
            }
            $sequences[] = $ops;
        }

        // ── Credit-only sequences ── 10 cases
        for ($i = 0; $i < 10; $i++) {
            $ops = [];
            $numOps = mt_rand(3, 10);
            for ($j = 0; $j < $numOps; $j++) {
                $amount = round(mt_rand(1, 1000000) / 100, 2);
                $ops[] = ['type' => 'credit', 'amount' => $amount];
            }
            $sequences[] = $ops;
        }

        // ── Alternating credit-debit sequences ── 10 cases
        for ($i = 0; $i < 10; $i++) {
            $ops = [];
            $runningBalance = 0.0;
            $numPairs = mt_rand(3, 8);

            for ($j = 0; $j < $numPairs; $j++) {
                // Credit first
                $creditAmount = round(mt_rand(1000, 500000) / 100, 2);
                $ops[] = ['type' => 'credit', 'amount' => $creditAmount];
                $runningBalance += $creditAmount;

                // Then debit a portion
                $debitAmount = round(mt_rand(1, (int)($runningBalance * 80)) / 100, 2); // up to 80% of balance
                if ($debitAmount > 0 && $debitAmount <= $runningBalance) {
                    $ops[] = ['type' => 'debit', 'amount' => $debitAmount];
                    $runningBalance -= $debitAmount;
                }
            }
            $sequences[] = $ops;
        }

        // ── Sequences with exact-balance debits (drain to 0) ── 5 cases
        for ($i = 0; $i < 5; $i++) {
            $ops = [];
            $creditAmount = round(mt_rand(10000, 1000000) / 100, 2);
            $ops[] = ['type' => 'credit', 'amount' => $creditAmount];
            $ops[] = ['type' => 'debit', 'amount' => $creditAmount]; // drain to exactly 0
            // Then credit again
            $secondCredit = round(mt_rand(1000, 500000) / 100, 2);
            $ops[] = ['type' => 'credit', 'amount' => $secondCredit];
            $sequences[] = $ops;
        }

        return $sequences;
    }

    // ─── Property Tests ──────────────────────────────────────────────────

    /**
     * Property 4: Balance Ledger Arithmetic
     *
     * For any sequence of credits and debits starting from balance 0:
     * - available_balance = sum(credits) - sum(successful debits)
     * - available_balance never negative
     * - each ledger entry: balance_after = balance_before ± amount
     *
     * Generates 120+ random sequences and asserts all properties hold.
     *
     * **Validates: Requirements 7.1, 7.2, 7.3, 7.8**
     */
    public function test_property_balance_ledger_arithmetic(): void
    {
        $sequences = $this->generateOperationSequences();

        $this->assertGreaterThanOrEqual(
            100,
            count($sequences),
            'Property test must generate at least 100 operation sequences. Got: ' . count($sequences)
        );

        foreach ($sequences as $seqIndex => $operations) {
            $merchant = $this->createMerchant();

            $totalCredits = 0.0;
            $totalDebits = 0.0;
            $ledgerEntries = [];

            foreach ($operations as $opIndex => $operation) {
                $type = $operation['type'];
                $amount = $operation['amount'];
                $reference = "SEQ{$seqIndex}-OP{$opIndex}-" . strtoupper($type);

                if ($type === 'credit') {
                    $ledger = $this->walletService->credit(
                        $merchant,
                        $amount,
                        "Test credit #{$opIndex}",
                        $reference
                    );
                    $totalCredits += $amount;
                    $ledgerEntries[] = $ledger;
                } else {
                    $ledger = $this->walletService->debit(
                        $merchant,
                        $amount,
                        "Test debit #{$opIndex}",
                        $reference
                    );
                    $totalDebits += $amount;
                    $ledgerEntries[] = $ledger;
                }
            }

            // Refresh merchant to get final balance
            $merchant->refresh();

            $expectedBalance = round($totalCredits - $totalDebits, 2);
            $actualBalance = (float) $merchant->available_balance;

            $seqLabel = sprintf(
                'Sequence %d (%d ops, credits=%.2f, debits=%.2f)',
                $seqIndex, count($operations), $totalCredits, $totalDebits
            );

            // Assert: available_balance = sum(credits) - sum(successful debits)
            $this->assertEqualsWithDelta(
                $expectedBalance,
                $actualBalance,
                0.01,
                "Balance arithmetic failed. {$seqLabel}. Expected: {$expectedBalance}, Got: {$actualBalance}"
            );

            // Assert: available_balance never negative
            $this->assertGreaterThanOrEqual(
                0,
                $actualBalance,
                "Balance must never be negative. {$seqLabel}. Got: {$actualBalance}"
            );

            // Assert: each ledger entry balance_after = balance_before ± amount
            foreach ($ledgerEntries as $entryIndex => $entry) {
                $entryLabel = sprintf('%s, Entry %d (type=%s, amount=%.2f)', $seqLabel, $entryIndex, $entry->type, (float) $entry->amount);

                if ($entry->type === 'credit') {
                    $expectedAfter = round((float) $entry->balance_before + (float) $entry->amount, 2);
                    $this->assertEqualsWithDelta(
                        $expectedAfter,
                        (float) $entry->balance_after,
                        0.01,
                        "Credit ledger entry arithmetic failed. {$entryLabel}. " .
                        "Expected balance_after = {$entry->balance_before} + {$entry->amount} = {$expectedAfter}, " .
                        "Got: {$entry->balance_after}"
                    );
                } else {
                    $expectedAfter = round((float) $entry->balance_before - (float) $entry->amount, 2);
                    $this->assertEqualsWithDelta(
                        $expectedAfter,
                        (float) $entry->balance_after,
                        0.01,
                        "Debit ledger entry arithmetic failed. {$entryLabel}. " .
                        "Expected balance_after = {$entry->balance_before} - {$entry->amount} = {$expectedAfter}, " .
                        "Got: {$entry->balance_after}"
                    );
                }
            }
        }
    }

    /**
     * Property 4 sub-assertion: Rejected debits do not affect balance.
     *
     * For any debit that exceeds available_balance, the balance SHALL remain unchanged
     * and InsufficientBalanceException SHALL be thrown.
     *
     * **Validates: Requirements 7.8**
     */
    public function test_property_rejected_debits_do_not_affect_balance(): void
    {
        $cases = 0;

        for ($i = 0; $i < 50; $i++) {
            $merchant = $this->createMerchant();

            // Credit a random amount
            $creditAmount = round(mt_rand(100, 100000) / 100, 2);
            $this->walletService->credit($merchant, $creditAmount, 'Initial credit', "CR-REJECT-{$i}");
            $merchant->refresh();

            $balanceBefore = (float) $merchant->available_balance;

            // Attempt a debit that exceeds balance
            $excessDebit = round($balanceBefore + mt_rand(1, 100000) / 100, 2);

            try {
                $this->walletService->debit($merchant, $excessDebit, 'Excess debit', "DR-REJECT-{$i}");
                $this->fail("Expected InsufficientBalanceException for debit of {$excessDebit} with balance {$balanceBefore}");
            } catch (InsufficientBalanceException $e) {
                // Expected - verify balance unchanged
                $merchant->refresh();
                $this->assertEqualsWithDelta(
                    $balanceBefore,
                    (float) $merchant->available_balance,
                    0.01,
                    "Balance should not change after rejected debit. Case {$i}: " .
                    "balance={$balanceBefore}, attempted debit={$excessDebit}"
                );
                $cases++;
            }
        }

        $this->assertGreaterThanOrEqual(
            50,
            $cases,
            'Should have tested at least 50 rejected debit cases'
        );
    }

    /**
     * Property 4 sub-assertion: Ledger entries form a consistent chain.
     *
     * For any sequence of operations, each ledger entry's balance_before SHALL equal
     * the previous entry's balance_after (forming a continuous chain).
     *
     * **Validates: Requirements 7.1, 7.2, 7.3**
     */
    public function test_property_ledger_entries_form_consistent_chain(): void
    {
        $chainCases = 0;

        for ($i = 0; $i < 30; $i++) {
            $merchant = $this->createMerchant();
            $numOps = mt_rand(3, 10);
            $runningBalance = 0.0;

            for ($j = 0; $j < $numOps; $j++) {
                if ($runningBalance <= 0.01 || mt_rand(0, 1) === 0) {
                    $amount = round(mt_rand(100, 100000) / 100, 2);
                    $this->walletService->credit($merchant, $amount, "Chain credit {$j}", "CHAIN-{$i}-CR-{$j}");
                    $runningBalance += $amount;
                } else {
                    $maxDebit = floor($runningBalance * 100) / 100;
                    $amount = round(mt_rand(1, (int)($maxDebit * 100)) / 100, 2);
                    $this->walletService->debit($merchant, $amount, "Chain debit {$j}", "CHAIN-{$i}-DR-{$j}");
                    $runningBalance -= $amount;
                }
            }

            // Retrieve all ledger entries in order
            $entries = WalletLedger::where('merchant_id', $merchant->id)
                ->orderBy('id', 'asc')
                ->get();

            $this->assertGreaterThanOrEqual(3, $entries->count(), "Sequence {$i} should have at least 3 entries");

            // Verify chain: each entry's balance_before = previous entry's balance_after
            for ($k = 1; $k < $entries->count(); $k++) {
                $prevEntry = $entries[$k - 1];
                $currEntry = $entries[$k];

                $this->assertEqualsWithDelta(
                    (float) $prevEntry->balance_after,
                    (float) $currEntry->balance_before,
                    0.01,
                    sprintf(
                        'Ledger chain broken at sequence %d, entry %d. ' .
                        'Previous balance_after=%.2f, Current balance_before=%.2f',
                        $i, $k, (float) $prevEntry->balance_after, (float) $currEntry->balance_before
                    )
                );
            }

            // First entry's balance_before should be 0 (starting balance)
            $this->assertEqualsWithDelta(
                0.00,
                (float) $entries[0]->balance_before,
                0.01,
                "First ledger entry balance_before should be 0 for sequence {$i}"
            );

            $chainCases++;
        }

        $this->assertGreaterThanOrEqual(30, $chainCases, 'Should have tested at least 30 chain cases');
    }
}
