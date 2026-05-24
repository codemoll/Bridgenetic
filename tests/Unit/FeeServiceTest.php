<?php

namespace Tests\Unit;

use App\Models\SystemSetting;
use App\Services\FeeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeeServiceTest extends TestCase
{
    use RefreshDatabase;

    private FeeService $feeService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->feeService = new FeeService();
    }

    public function test_calculate_deposit_fee_returns_array_with_required_keys(): void
    {
        $result = $this->feeService->calculateDepositFee(1000.00);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('total', $result);
        $this->assertArrayHasKey('provider_fee', $result);
        $this->assertArrayHasKey('platform_fee', $result);
        $this->assertArrayHasKey('net_amount', $result);
    }

    public function test_calculate_deposit_fee_with_default_settings(): void
    {
        // Default: 1.5% + 10 flat, no provider fee, no cap
        $result = $this->feeService->calculateDepositFee(1000.00);

        // Platform fee: (1000 * 1.5 / 100) + 10 = 15 + 10 = 25
        $this->assertEquals(25.00, $result['platform_fee']);
        $this->assertEquals(0.00, $result['provider_fee']);
        $this->assertEquals(25.00, $result['total']);
        $this->assertEquals(975.00, $result['net_amount']);
    }

    public function test_calculate_deposit_fee_with_provider_fee(): void
    {
        SystemSetting::set('platform_fee_percentage', '1.5');
        SystemSetting::set('platform_fee_flat', '0');
        SystemSetting::set('provider_fee_percentage', '1.0');
        SystemSetting::set('provider_fee_fixed', '5');

        $result = $this->feeService->calculateDepositFee(1000.00);

        // Platform fee: (1000 * 1.5 / 100) + 0 = 15
        // Provider fee: (1000 * 1.0 / 100) + 5 = 15
        // Total: 30
        $this->assertEquals(15.00, $result['platform_fee']);
        $this->assertEquals(15.00, $result['provider_fee']);
        $this->assertEquals(30.00, $result['total']);
        $this->assertEquals(970.00, $result['net_amount']);
    }

    public function test_calculate_deposit_fee_with_cap_applied(): void
    {
        SystemSetting::set('platform_fee_percentage', '5');
        SystemSetting::set('platform_fee_flat', '100');
        SystemSetting::set('provider_fee_percentage', '2');
        SystemSetting::set('provider_fee_fixed', '50');
        SystemSetting::set('platform_fee_cap', '100');

        $result = $this->feeService->calculateDepositFee(10000.00);

        // Without cap:
        // Platform fee: (10000 * 5 / 100) + 100 = 600
        // Provider fee: (10000 * 2 / 100) + 50 = 250
        // Raw total: 850
        // With cap of 100: total = 100 (cap applied)
        $this->assertEquals(100.00, $result['total']);
        $this->assertLessThanOrEqual(100.00, $result['provider_fee'] + $result['platform_fee']);
        $this->assertEquals(9900.00, $result['net_amount']);
    }

    public function test_calculate_deposit_fee_net_amount_never_negative(): void
    {
        SystemSetting::set('platform_fee_percentage', '50');
        SystemSetting::set('platform_fee_flat', '500');
        SystemSetting::set('provider_fee_percentage', '50');
        SystemSetting::set('provider_fee_fixed', '500');

        // Amount: 100
        // Platform fee: (100 * 50 / 100) + 500 = 550
        // Provider fee: (100 * 50 / 100) + 500 = 550
        // Total would be 1100, but amount is only 100
        $result = $this->feeService->calculateDepositFee(100.00);

        $this->assertGreaterThanOrEqual(0, $result['net_amount']);
        $this->assertEquals(0.00, $result['net_amount']);
        $this->assertLessThanOrEqual(100.00, $result['total']);
    }

    public function test_calculate_deposit_fee_with_zero_amount(): void
    {
        $result = $this->feeService->calculateDepositFee(0.00);

        // With 0 amount: (0 * 1.5 / 100) + 10 = 10 platform fee
        // But net_amount can't be negative, so total is capped at 0
        $this->assertGreaterThanOrEqual(0, $result['net_amount']);
    }

    public function test_calculate_deposit_fee_no_cap_by_default(): void
    {
        SystemSetting::set('platform_fee_percentage', '10');
        SystemSetting::set('platform_fee_flat', '0');
        // platform_fee_cap defaults to 0 which means no cap

        $result = $this->feeService->calculateDepositFee(100000.00);

        // 10% of 100000 = 10000, no cap
        $this->assertEquals(10000.00, $result['platform_fee']);
        $this->assertEquals(10000.00, $result['total']);
        $this->assertEquals(90000.00, $result['net_amount']);
    }

    public function test_calculate_deposit_fee_formula_correctness(): void
    {
        SystemSetting::set('platform_fee_percentage', '2.5');
        SystemSetting::set('platform_fee_flat', '25');
        SystemSetting::set('provider_fee_percentage', '1.4');
        SystemSetting::set('provider_fee_fixed', '10');
        SystemSetting::set('platform_fee_cap', '500');

        $amount = 5000.00;
        $result = $this->feeService->calculateDepositFee($amount);

        // Platform fee: (5000 * 2.5 / 100) + 25 = 125 + 25 = 150
        // Provider fee: (5000 * 1.4 / 100) + 10 = 70 + 10 = 80
        // Total: 230 (under cap of 500)
        $this->assertEquals(150.00, $result['platform_fee']);
        $this->assertEquals(80.00, $result['provider_fee']);
        $this->assertEquals(230.00, $result['total']);
        $this->assertEquals(4770.00, $result['net_amount']);

        // Verify: net_amount = amount - total
        $this->assertEquals($amount - $result['total'], $result['net_amount']);
    }

    public function test_get_withdrawal_fee_returns_configured_value(): void
    {
        SystemSetting::set('withdrawal_fee', '75');

        $this->assertEquals(75.00, $this->feeService->getWithdrawalFee());
    }

    public function test_get_min_withdrawal_returns_configured_value(): void
    {
        SystemSetting::set('min_withdrawal', '2000');

        $this->assertEquals(2000.00, $this->feeService->getMinWithdrawal());
    }

    public function test_get_max_withdrawal_returns_configured_value(): void
    {
        SystemSetting::set('max_withdrawal', '5000000');

        $this->assertEquals(5000000.00, $this->feeService->getMaxWithdrawal());
    }

    public function test_get_withdrawal_fee_returns_default_when_not_configured(): void
    {
        $this->assertEquals(50.00, $this->feeService->getWithdrawalFee());
    }

    public function test_get_min_withdrawal_returns_default_when_not_configured(): void
    {
        $this->assertEquals(1000.00, $this->feeService->getMinWithdrawal());
    }

    public function test_get_max_withdrawal_returns_default_when_not_configured(): void
    {
        $this->assertEquals(10000000.00, $this->feeService->getMaxWithdrawal());
    }
}
