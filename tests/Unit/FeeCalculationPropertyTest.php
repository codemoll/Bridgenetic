<?php

namespace Tests\Unit;

use App\Models\SystemSetting;
use App\Services\FeeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature: flutterwave-payment-infrastructure, Property 3: Fee Calculation Correctness
 *
 * For any positive deposit amount and any valid fee configuration (percentage rate ≥ 0,
 * fixed amount ≥ 0, optional cap > 0), the FeeService SHALL compute
 * total_fee = min(cap, (amount × percentage / 100) + fixed_amount), and net_amount SHALL
 * equal amount − total_fee, where net_amount is always ≥ 0.
 *
 * Validates: Requirements 6.1, 6.2
 */
class FeeCalculationPropertyTest extends TestCase
{
    use RefreshDatabase;

    private FeeService $feeService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->feeService = new FeeService();
    }

    // ─── Generator ───────────────────────────────────────────────────────

    /**
     * Generate 120+ random positive amounts and valid fee configurations.
     *
     * Each case: [amount, platformPercentage, platformFixed, providerPercentage, providerFixed, cap]
     */
    private function generateFeeConfigurations(): array
    {
        $cases = [];

        // ── Small amounts with various fee configs ── 20 cases
        for ($i = 0; $i < 20; $i++) {
            $amount = round(mt_rand(1, 1000) / 100, 2);
            $platformPct = round(mt_rand(0, 500) / 100, 2);
            $platformFixed = round(mt_rand(0, 100) / 100, 2);
            $providerPct = round(mt_rand(0, 300) / 100, 2);
            $providerFixed = round(mt_rand(0, 50) / 100, 2);
            $cap = PHP_FLOAT_MAX;
            $cases[] = [$amount, $platformPct, $platformFixed, $providerPct, $providerFixed, $cap];
        }

        // ── Medium amounts with no cap ── 20 cases
        for ($i = 0; $i < 20; $i++) {
            $amount = round(mt_rand(100, 100000) / 100, 2);
            $platformPct = round(mt_rand(0, 1000) / 100, 2);
            $platformFixed = round(mt_rand(0, 5000) / 100, 2);
            $providerPct = round(mt_rand(0, 500) / 100, 2);
            $providerFixed = round(mt_rand(0, 2000) / 100, 2);
            $cap = PHP_FLOAT_MAX;
            $cases[] = [$amount, $platformPct, $platformFixed, $providerPct, $providerFixed, $cap];
        }

        // ── Large amounts with no cap ── 20 cases
        for ($i = 0; $i < 20; $i++) {
            $amount = round(mt_rand(10000, 10000000) / 100, 2);
            $platformPct = round(mt_rand(0, 2000) / 100, 2);
            $platformFixed = round(mt_rand(0, 10000) / 100, 2);
            $providerPct = round(mt_rand(0, 1000) / 100, 2);
            $providerFixed = round(mt_rand(0, 5000) / 100, 2);
            $cap = PHP_FLOAT_MAX;
            $cases[] = [$amount, $platformPct, $platformFixed, $providerPct, $providerFixed, $cap];
        }

        // ── Cases WITH fee cap applied ── 30 cases
        for ($i = 0; $i < 30; $i++) {
            $amount = round(mt_rand(1000, 5000000) / 100, 2);
            $platformPct = round(mt_rand(100, 2000) / 100, 2);
            $platformFixed = round(mt_rand(100, 10000) / 100, 2);
            $providerPct = round(mt_rand(50, 1000) / 100, 2);
            $providerFixed = round(mt_rand(50, 5000) / 100, 2);
            $rawFeeEstimate = ($amount * ($platformPct + $providerPct) / 100) + $platformFixed + $providerFixed;
            $cap = round(max(0.01, $rawFeeEstimate * mt_rand(10, 80) / 100), 2);
            $cases[] = [$amount, $platformPct, $platformFixed, $providerPct, $providerFixed, $cap];
        }

        // ── Cases where fee exceeds amount (net_amount should be 0) ── 15 cases
        for ($i = 0; $i < 15; $i++) {
            $amount = round(mt_rand(1, 500) / 100, 2);
            $platformPct = round(mt_rand(5000, 10000) / 100, 2);
            $platformFixed = round(mt_rand(1000, 50000) / 100, 2);
            $providerPct = round(mt_rand(5000, 10000) / 100, 2);
            $providerFixed = round(mt_rand(1000, 50000) / 100, 2);
            $cap = PHP_FLOAT_MAX;
            $cases[] = [$amount, $platformPct, $platformFixed, $providerPct, $providerFixed, $cap];
        }

        // ── Zero fee configurations ── 10 cases
        for ($i = 0; $i < 10; $i++) {
            $amount = round(mt_rand(100, 10000000) / 100, 2);
            $cases[] = [$amount, 0.0, 0.0, 0.0, 0.0, PHP_FLOAT_MAX];
        }

        // ── Edge: cap exactly equals computed fee ── 5 cases
        for ($i = 0; $i < 5; $i++) {
            $amount = round(mt_rand(10000, 100000) / 100, 2);
            $platformPct = 2.0;
            $platformFixed = 10.0;
            $providerPct = 1.0;
            $providerFixed = 5.0;
            $rawFee = ($amount * ($platformPct + $providerPct) / 100) + $platformFixed + $providerFixed;
            $cap = round($rawFee, 2);
            $cases[] = [$amount, $platformPct, $platformFixed, $providerPct, $providerFixed, $cap];
        }

        return $cases;
    }

    // ─── Property Tests ──────────────────────────────────────────────────

    /**
     * Property 3: Fee Calculation Correctness
     *
     * For any positive amount and valid fee configuration:
     * - total_fee = min(cap, (amount × percentage / 100) + fixed_amount)
     * - net_amount = amount − total_fee
     * - net_amount ≥ 0
     *
     * Generates 120+ random test cases and asserts the fee formula holds for all.
     *
     * **Validates: Requirements 6.1, 6.2**
     */
    public function test_property_fee_calculation_correctness(): void
    {
        $cases = $this->generateFeeConfigurations();

        $this->assertGreaterThanOrEqual(
            100,
            count($cases),
            'Property test must generate at least 100 fee calculation cases. Got: ' . count($cases)
        );

        foreach ($cases as $index => $case) {
            [$amount, $platformPercentage, $platformFixed, $providerPercentage, $providerFixed, $cap] = $case;

            // Configure fee settings in the database
            SystemSetting::set('platform_fee_percentage', (string) $platformPercentage);
            SystemSetting::set('platform_fee_flat', (string) $platformFixed);
            SystemSetting::set('platform_fee_cap', (string) $cap);
            SystemSetting::set('provider_fee_percentage', (string) $providerPercentage);
            SystemSetting::set('provider_fee_fixed', (string) $providerFixed);

            // Execute fee calculation
            $result = $this->feeService->calculateDepositFee($amount);

            $caseLabel = sprintf(
                'Case %d: amount=%.2f, platformPct=%.2f, platformFixed=%.2f, providerPct=%.2f, providerFixed=%.2f, cap=%s',
                $index, $amount, $platformPercentage, $platformFixed,
                $providerPercentage, $providerFixed,
                $cap === PHP_FLOAT_MAX ? 'none' : number_format($cap, 2)
            );

            // Compute expected values per the formula
            $expectedProviderFee = round(($amount * $providerPercentage / 100) + $providerFixed, 2);
            $expectedPlatformFee = round(($amount * $platformPercentage / 100) + $platformFixed, 2);
            $expectedRawTotal = $expectedProviderFee + $expectedPlatformFee;
            $expectedTotalFee = round(min($cap, $expectedRawTotal), 2);

            // If total fee exceeds amount, it should be capped at amount (net_amount >= 0 guarantee)
            if ($expectedTotalFee > $amount) {
                $expectedTotalFee = round($amount, 2);
            }

            $expectedNetAmount = max(0, round($amount - $expectedTotalFee, 2));

            // Assert: total_fee = min(cap, (amount × percentage / 100) + fixed_amount)
            $this->assertEqualsWithDelta(
                $expectedTotalFee,
                $result['total'],
                0.01,
                "Fee total incorrect. {$caseLabel}. Expected: {$expectedTotalFee}, Got: {$result['total']}"
            );

            // Assert: net_amount = amount − total_fee
            $this->assertEqualsWithDelta(
                $expectedNetAmount,
                $result['net_amount'],
                0.01,
                "Net amount incorrect. {$caseLabel}. Expected: {$expectedNetAmount}, Got: {$result['net_amount']}"
            );

            // Assert: net_amount ≥ 0
            $this->assertGreaterThanOrEqual(
                0,
                $result['net_amount'],
                "Net amount must never be negative. {$caseLabel}. Got: {$result['net_amount']}"
            );

            // Assert: result has required keys
            $this->assertArrayHasKey('total', $result, "Missing 'total' key. {$caseLabel}");
            $this->assertArrayHasKey('provider_fee', $result, "Missing 'provider_fee' key. {$caseLabel}");
            $this->assertArrayHasKey('platform_fee', $result, "Missing 'platform_fee' key. {$caseLabel}");
            $this->assertArrayHasKey('net_amount', $result, "Missing 'net_amount' key. {$caseLabel}");

            // Assert: provider_fee + platform_fee = total (within rounding tolerance)
            $this->assertEqualsWithDelta(
                $result['total'],
                $result['provider_fee'] + $result['platform_fee'],
                0.02,
                "Fee breakdown mismatch: provider_fee({$result['provider_fee']}) + platform_fee({$result['platform_fee']}) != total({$result['total']}). {$caseLabel}"
            );

            // Assert: total_fee + net_amount = amount (within rounding tolerance)
            $this->assertEqualsWithDelta(
                $amount,
                $result['total'] + $result['net_amount'],
                0.01,
                "Amount conservation violated: total({$result['total']}) + net({$result['net_amount']}) != amount({$amount}). {$caseLabel}"
            );
        }
    }

    /**
     * Property 3 sub-assertion: Fee cap is correctly applied when configured.
     *
     * For any amount where the raw fee exceeds the cap, the total fee SHALL equal the cap.
     *
     * **Validates: Requirements 6.2**
     */
    public function test_property_fee_cap_is_applied_correctly(): void
    {
        $passedCount = 0;

        for ($i = 0; $i < 50; $i++) {
            $amount = round(mt_rand(10000, 10000000) / 100, 2); // 100.00 to 100,000.00
            $platformPct = round(mt_rand(500, 2000) / 100, 2); // 5 to 20%
            $platformFixed = round(mt_rand(1000, 10000) / 100, 2); // 10.00 to 100.00
            $providerPct = round(mt_rand(200, 1000) / 100, 2); // 2 to 10%
            $providerFixed = round(mt_rand(500, 5000) / 100, 2); // 5.00 to 50.00

            // Calculate raw fee and set cap below it
            $rawFee = ($amount * ($platformPct + $providerPct) / 100) + $platformFixed + $providerFixed;
            $cap = round($rawFee * mt_rand(20, 70) / 100, 2); // cap at 20-70% of raw fee

            // Ensure cap is less than amount (otherwise the "fee exceeds amount" logic kicks in)
            if ($cap >= $amount) {
                continue;
            }

            SystemSetting::set('platform_fee_percentage', (string) $platformPct);
            SystemSetting::set('platform_fee_flat', (string) $platformFixed);
            SystemSetting::set('platform_fee_cap', (string) $cap);
            SystemSetting::set('provider_fee_percentage', (string) $providerPct);
            SystemSetting::set('provider_fee_fixed', (string) $providerFixed);

            $result = $this->feeService->calculateDepositFee($amount);

            // When raw fee > cap and cap < amount, total should equal cap
            $this->assertEqualsWithDelta(
                $cap,
                $result['total'],
                0.01,
                sprintf(
                    'Cap not applied correctly. amount=%.2f, rawFee=%.2f, cap=%.2f, got total=%.2f',
                    $amount, $rawFee, $cap, $result['total']
                )
            );

            $passedCount++;
        }

        $this->assertGreaterThanOrEqual(30, $passedCount, 'Should have at least 30 valid cap test cases');
    }

    /**
     * Property 3 sub-assertion: Zero fees result in full amount credited.
     *
     * For any positive amount with all fee parameters set to 0, net_amount SHALL equal amount.
     *
     * **Validates: Requirements 6.1**
     */
    public function test_property_zero_fees_credit_full_amount(): void
    {
        SystemSetting::set('platform_fee_percentage', '0');
        SystemSetting::set('platform_fee_flat', '0');
        SystemSetting::set('platform_fee_cap', (string) PHP_FLOAT_MAX);
        SystemSetting::set('provider_fee_percentage', '0');
        SystemSetting::set('provider_fee_fixed', '0');

        for ($i = 0; $i < 50; $i++) {
            $amount = round(mt_rand(1, 100000000) / 100, 2); // 0.01 to 1,000,000.00

            $result = $this->feeService->calculateDepositFee($amount);

            $this->assertEquals(0.0, $result['total'], "Total fee should be 0 for zero config. Amount: {$amount}");
            $this->assertEquals(0.0, $result['provider_fee'], "Provider fee should be 0. Amount: {$amount}");
            $this->assertEquals(0.0, $result['platform_fee'], "Platform fee should be 0. Amount: {$amount}");
            $this->assertEquals($amount, $result['net_amount'], "Net amount should equal amount. Amount: {$amount}");
        }
    }
}
