<?php

namespace Tests\Unit;

use App\Jobs\ProcessProviderWebhook;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\SystemSetting;
use App\Models\Transaction;
use App\Models\VirtualAccount;
use App\Services\DepositService;
use App\Services\FeeService;
use App\Services\FraudDetectionService;
use App\Services\ProviderManager;
use App\Services\WalletService;
use App\Services\WebhookService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Mockery;
use Tests\TestCase;

/**
 * Feature: flutterwave-payment-infrastructure, Property 8: Amount Mismatch Rejection
 *
 * For any webhook payload where the amount reported by Flutterwave transaction verification
 * differs from the webhook payload amount, the system SHALL reject the transaction and NOT
 * credit the merchant balance.
 *
 * Validates: Requirements 5.9
 */
class AmountMismatchRejectionPropertyTest extends TestCase
{
    use DatabaseTransactions;

    private Merchant $merchant;
    private Customer $customer;
    private VirtualAccount $virtualAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $this->merchant = Merchant::create([
            'business_name' => 'Test Merchant ' . uniqid(),
            'business_email' => 'merchant' . uniqid() . '@example.com',
            'phone' => '08012345678',
            'password' => 'password123',
            'status' => 'active',
            'available_balance' => 0.00,
            'pending_balance' => 0.00,
            'withdrawn_balance' => 0.00,
        ]);

        $this->customer = Customer::create([
            'merchant_id' => $this->merchant->id,
            'customer_name' => 'Test Customer',
            'customer_email' => 'customer' . uniqid() . '@example.com',
            'customer_phone' => '08098765432',
        ]);

        $this->virtualAccount = VirtualAccount::create([
            'merchant_id' => $this->merchant->id,
            'customer_id' => $this->customer->id,
            'account_number' => '780' . str_pad((string) mt_rand(0, 9999999), 7, '0', STR_PAD_LEFT),
            'account_name' => 'Test Account',
            'bank_name' => 'Wema Bank',
            'provider_reference' => 'TX-REF-' . uniqid(),
            'provider_name' => 'flutterwave',
            'provider_payload' => [],
            'status' => 'active',
        ]);

        // Set up fee configuration
        SystemSetting::set('platform_fee_percentage', '1.5');
        SystemSetting::set('platform_fee_flat', '10');
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    // ─── Generators ──────────────────────────────────────────────────────

    /**
     * Generate a random webhook amount between 100 and 1,000,000 NGN.
     */
    private function generateRandomAmount(): float
    {
        return round(mt_rand(10000, 100000000) / 100, 2); // 100.00 to 1,000,000.00
    }

    /**
     * Generate a mismatched verification amount that differs from the webhook amount.
     * Uses various strategies to create realistic mismatches.
     */
    private function generateMismatchedAmount(float $webhookAmount): float
    {
        $strategy = mt_rand(0, 6);

        return match ($strategy) {
            // Strategy 0: Add a random positive offset (overpayment in verification)
            0 => round($webhookAmount + mt_rand(100, 100000) / 100, 2),
            // Strategy 1: Subtract a random amount (underpayment in verification)
            1 => round(max(0.01, $webhookAmount - mt_rand(100, (int) max(1, $webhookAmount * 50)) / 100), 2),
            // Strategy 2: Double the amount
            2 => round($webhookAmount * 2, 2),
            // Strategy 3: Half the amount
            3 => round($webhookAmount / 2, 2),
            // Strategy 4: Small difference (just above tolerance of 0.01)
            4 => round($webhookAmount + (mt_rand(2, 100) / 100), 2),
            // Strategy 5: Completely different amount
            5 => round(mt_rand(10000, 100000000) / 100, 2) + $webhookAmount + 1.00,
            // Strategy 6: Very small amount from verification
            6 => 0.01,
        };
    }

    /**
     * Generate a random currency code different from the given one.
     */
    private function generateDifferentCurrency(string $baseCurrency): string
    {
        $currencies = ['USD', 'GBP', 'EUR', 'GHS', 'KES', 'ZAR', 'TZS', 'UGX'];
        $filtered = array_filter($currencies, fn($c) => strtoupper($c) !== strtoupper($baseCurrency));
        return $filtered[array_rand($filtered)];
    }

    /**
     * Generate a webhook payload with a given amount and currency.
     */
    private function generateWebhookPayload(float $amount, string $currency, int $transactionId, string $flwRef): array
    {
        return [
            'data' => [
                'id' => $transactionId,
                'tx_ref' => $this->virtualAccount->provider_reference,
                'flw_ref' => $flwRef,
                'amount' => $amount,
                'currency' => $currency,
                'status' => 'successful',
                'payment_type' => 'bank_transfer',
                'customer' => [
                    'name' => $this->customer->customer_name,
                    'phone_number' => $this->virtualAccount->account_number,
                    'bank' => 'Wema Bank',
                ],
                'virtual_account_number' => $this->virtualAccount->account_number,
                'narration' => 'Payment for services',
            ],
        ];
    }

    /**
     * Execute the ProcessProviderWebhook job with a mocked ProviderManager
     * that returns a verification response with the specified amount/currency.
     */
    private function executeJobWithMismatch(
        float $webhookAmount,
        string $webhookCurrency,
        float $verifiedAmount,
        string $verifiedCurrency,
        int $transactionId,
        string $flwRef,
    ): void {
        $webhookPayload = $this->generateWebhookPayload(
            $webhookAmount,
            $webhookCurrency,
            $transactionId,
            $flwRef
        );

        $mockProviderManager = Mockery::mock(ProviderManager::class);
        $mockProviderManager->shouldReceive('verifyTransaction')
            ->with('flutterwave', ['id' => $transactionId])
            ->once()
            ->andReturn([
                'success' => true,
                'data' => [
                    'id' => $transactionId,
                    'tx_ref' => $this->virtualAccount->provider_reference,
                    'flw_ref' => $flwRef,
                    'amount' => $verifiedAmount,
                    'currency' => $verifiedCurrency,
                    'status' => 'successful',
                    'payment_type' => 'bank_transfer',
                ],
                'message' => 'Transaction verified successfully',
            ]);

        $job = new ProcessProviderWebhook('flutterwave', $webhookPayload);
        $job->handle(
            app(DepositService::class),
            $mockProviderManager,
            app(FeeService::class),
            app(WalletService::class),
            app(WebhookService::class),
            app(FraudDetectionService::class),
        );
    }

    // ─── Property Tests ──────────────────────────────────────────────────

    /**
     * Property 8: Amount Mismatch Rejection
     *
     * For any webhook payload where the verification amount differs from the webhook
     * payload amount, the system SHALL reject the transaction and NOT credit the
     * merchant balance.
     *
     * Generates 120 random payloads with amount/currency mismatches and asserts:
     * - No transaction is created
     * - Merchant balance is NOT credited
     *
     * **Validates: Requirements 5.9**
     */
    public function test_property_amount_mismatch_rejection(): void
    {
        $totalCases = 0;

        // ── Amount mismatches (same currency) ── 60 cases
        for ($i = 0; $i < 60; $i++) {
            $webhookAmount = $this->generateRandomAmount();
            $verifiedAmount = $this->generateMismatchedAmount($webhookAmount);
            $currency = 'NGN';

            // Ensure amounts actually differ by more than tolerance
            if (abs($webhookAmount - $verifiedAmount) <= 0.01) {
                $verifiedAmount = $webhookAmount + 1.00;
            }

            $this->merchant->refresh();
            $balanceBefore = (float) $this->merchant->available_balance;
            $transactionCountBefore = Transaction::where('merchant_id', $this->merchant->id)->count();

            $transactionId = 100000 + $i;
            $flwRef = 'FLW-AMT-' . $i . '-' . uniqid();

            $this->executeJobWithMismatch(
                $webhookAmount, $currency,
                $verifiedAmount, $currency,
                $transactionId, $flwRef
            );

            // Assert: No new transaction was created
            $transactionCountAfter = Transaction::where('merchant_id', $this->merchant->id)->count();
            $this->assertEquals(
                $transactionCountBefore,
                $transactionCountAfter,
                sprintf(
                    'Case %d (amount mismatch): Transaction should NOT be created. ' .
                    'Webhook=%.2f, Verified=%.2f (diff=%.2f)',
                    $i, $webhookAmount, $verifiedAmount, abs($webhookAmount - $verifiedAmount)
                )
            );

            // Assert: Merchant balance is NOT credited
            $this->merchant->refresh();
            $balanceAfter = (float) $this->merchant->available_balance;
            $this->assertEqualsWithDelta(
                $balanceBefore,
                $balanceAfter,
                0.01,
                sprintf(
                    'Case %d (amount mismatch): Balance should NOT change. ' .
                    'Before=%.2f, After=%.2f',
                    $i, $balanceBefore, $balanceAfter
                )
            );

            Mockery::close();
            $totalCases++;
        }

        // ── Currency mismatches (same amount) ── 30 cases
        for ($i = 0; $i < 30; $i++) {
            $amount = $this->generateRandomAmount();
            $webhookCurrency = 'NGN';
            $verifiedCurrency = $this->generateDifferentCurrency($webhookCurrency);

            $this->merchant->refresh();
            $balanceBefore = (float) $this->merchant->available_balance;
            $transactionCountBefore = Transaction::where('merchant_id', $this->merchant->id)->count();

            $transactionId = 200000 + $i;
            $flwRef = 'FLW-CUR-' . $i . '-' . uniqid();

            $this->executeJobWithMismatch(
                $amount, $webhookCurrency,
                $amount, $verifiedCurrency,
                $transactionId, $flwRef
            );

            // Assert: No new transaction was created
            $transactionCountAfter = Transaction::where('merchant_id', $this->merchant->id)->count();
            $this->assertEquals(
                $transactionCountBefore,
                $transactionCountAfter,
                sprintf(
                    'Case %d (currency mismatch): Transaction should NOT be created. ' .
                    'Webhook currency=%s, Verified currency=%s',
                    $i, $webhookCurrency, $verifiedCurrency
                )
            );

            // Assert: Merchant balance is NOT credited
            $this->merchant->refresh();
            $balanceAfter = (float) $this->merchant->available_balance;
            $this->assertEqualsWithDelta(
                $balanceBefore,
                $balanceAfter,
                0.01,
                sprintf(
                    'Case %d (currency mismatch): Balance should NOT change. ' .
                    'Before=%.2f, After=%.2f',
                    $i, $balanceBefore, $balanceAfter
                )
            );

            Mockery::close();
            $totalCases++;
        }

        // ── Both amount AND currency mismatches ── 30 cases
        for ($i = 0; $i < 30; $i++) {
            $webhookAmount = $this->generateRandomAmount();
            $verifiedAmount = $this->generateMismatchedAmount($webhookAmount);
            $webhookCurrency = 'NGN';
            $verifiedCurrency = $this->generateDifferentCurrency($webhookCurrency);

            // Ensure amounts differ
            if (abs($webhookAmount - $verifiedAmount) <= 0.01) {
                $verifiedAmount = $webhookAmount + 1.00;
            }

            $this->merchant->refresh();
            $balanceBefore = (float) $this->merchant->available_balance;
            $transactionCountBefore = Transaction::where('merchant_id', $this->merchant->id)->count();

            $transactionId = 300000 + $i;
            $flwRef = 'FLW-BOTH-' . $i . '-' . uniqid();

            $this->executeJobWithMismatch(
                $webhookAmount, $webhookCurrency,
                $verifiedAmount, $verifiedCurrency,
                $transactionId, $flwRef
            );

            // Assert: No new transaction was created
            $transactionCountAfter = Transaction::where('merchant_id', $this->merchant->id)->count();
            $this->assertEquals(
                $transactionCountBefore,
                $transactionCountAfter,
                sprintf(
                    'Case %d (both mismatch): Transaction should NOT be created. ' .
                    'Webhook=%.2f %s, Verified=%.2f %s',
                    $i, $webhookAmount, $webhookCurrency, $verifiedAmount, $verifiedCurrency
                )
            );

            // Assert: Merchant balance is NOT credited
            $this->merchant->refresh();
            $balanceAfter = (float) $this->merchant->available_balance;
            $this->assertEqualsWithDelta(
                $balanceBefore,
                $balanceAfter,
                0.01,
                sprintf(
                    'Case %d (both mismatch): Balance should NOT change. ' .
                    'Before=%.2f, After=%.2f',
                    $i, $balanceBefore, $balanceAfter
                )
            );

            Mockery::close();
            $totalCases++;
        }

        $this->assertGreaterThanOrEqual(
            100,
            $totalCases,
            'Property test must generate at least 100 mismatch cases. Got: ' . $totalCases
        );
    }
}
