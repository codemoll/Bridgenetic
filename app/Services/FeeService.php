<?php

namespace App\Services;

use App\Models\SystemSetting;

class FeeService
{
    /**
     * Calculate deposit fee with percentage + fixed + cap model.
     *
     * Returns a breakdown of fees:
     * - 'total': The total fee deducted from the deposit
     * - 'provider_fee': The portion attributed to the payment provider
     * - 'platform_fee': The portion retained by Bridgenetic
     * - 'net_amount': The amount credited to the merchant (amount - total)
     *
     * Fee formula: total_fee = min(cap, (amount × percentage / 100) + fixed_amount)
     * Net amount is guaranteed to be >= 0.
     *
     * @param float $amount The gross deposit amount
     * @return array{total: float, provider_fee: float, platform_fee: float, net_amount: float}
     */
    public function calculateDepositFee(float $amount): array
    {
        // Read fee configuration from SystemSettings with config fallbacks
        $percentage = (float) SystemSetting::get('platform_fee_percentage', config('platform.fee_percentage', 1.5));
        $fixed = (float) SystemSetting::get('platform_fee_flat', config('platform.fee_flat', 10));
        $capSetting = (float) SystemSetting::get('platform_fee_cap', 0);
        $cap = $capSetting > 0 ? $capSetting : PHP_FLOAT_MAX; // 0 means no cap

        // Provider fee settings
        $providerPercentage = (float) SystemSetting::get('provider_fee_percentage', 0);
        $providerFixed = (float) SystemSetting::get('provider_fee_fixed', 0);

        // Calculate provider fee
        $providerFee = round(($amount * $providerPercentage / 100) + $providerFixed, 2);

        // Calculate platform fee
        $platformFee = round(($amount * $percentage / 100) + $fixed, 2);

        // Calculate total fee (sum of provider + platform), then apply cap
        $rawTotal = $providerFee + $platformFee;
        $totalFee = round(min($cap, $rawTotal), 2);

        // If cap was applied, distribute proportionally between provider and platform
        if ($totalFee < $rawTotal && $rawTotal > 0) {
            $ratio = $totalFee / $rawTotal;
            $providerFee = round($providerFee * $ratio, 2);
            $platformFee = round($totalFee - $providerFee, 2);
        }

        // Ensure net_amount is never negative
        $netAmount = max(0, round($amount - $totalFee, 2));

        // Recalculate total fee if it would exceed the amount (ensure non-negative net)
        if ($totalFee > $amount) {
            $totalFee = round($amount, 2);
            // Redistribute: provider fee first, platform gets remainder
            if ($rawTotal > 0) {
                $ratio = $amount / $rawTotal;
                $providerFee = round($providerFee * $ratio, 2);
                $platformFee = round($totalFee - $providerFee, 2);
            } else {
                $providerFee = 0.0;
                $platformFee = $totalFee;
            }
            $netAmount = 0.0;
        }

        return [
            'total' => $totalFee,
            'provider_fee' => $providerFee,
            'platform_fee' => $platformFee,
            'net_amount' => $netAmount,
        ];
    }

    /**
     * Get the configured withdrawal fee.
     */
    public function getWithdrawalFee(): float
    {
        return (float) SystemSetting::get('withdrawal_fee', config('platform.withdrawal_fee', 50));
    }

    /**
     * Get the minimum withdrawal amount.
     */
    public function getMinWithdrawal(): float
    {
        return (float) SystemSetting::get('min_withdrawal', config('platform.min_withdrawal', 1000));
    }

    /**
     * Get the maximum withdrawal amount.
     */
    public function getMaxWithdrawal(): float
    {
        return (float) SystemSetting::get('max_withdrawal', config('platform.max_withdrawal', 10000000));
    }
}
