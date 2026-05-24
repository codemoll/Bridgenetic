<?php

namespace App\Services;

use App\Exceptions\InsufficientBalanceException;
use App\Jobs\ProcessPayout;
use App\Models\Merchant;
use App\Models\SystemSetting;
use App\Models\Withdrawal;
use App\Services\FeeService;
use App\Services\FraudDetectionService;
use App\Services\NotificationService;
use App\Services\ProviderManager;
use App\Services\WalletService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class WithdrawalService
{
    public function __construct(
        private FeeService $feeService,
        private WalletService $walletService,
        private ProviderManager $providerManager,
        private FraudDetectionService $fraudDetectionService,
    ) {}

    /**
     * Create a withdrawal request with Flutterwave payout flow.
     *
     * 1. Validate withdrawal amount + fee does not exceed available_balance
     * 2. Resolve merchant bank account via ProviderManager::resolveBankAccount()
     * 3. Debit balance via WalletService::debitForWithdrawal()
     * 4. Apply configurable approval workflow (auto-approve below threshold, manual above)
     * 5. Dispatch ProcessPayout job for approved withdrawals
     * 6. Store bank_code, flutterwave_reference, failure_reason, retry_count, approved_at, processed_at
     *
     * @param Merchant $merchant The merchant requesting the withdrawal
     * @param array $data Withdrawal data: amount, bank_name, account_number, account_name, bank_code
     * @return Withdrawal
     *
     * @throws InsufficientBalanceException
     * @throws \RuntimeException
     */
    public function create(Merchant $merchant, array $data): Withdrawal
    {
        $fee = $this->feeService->getWithdrawalFee();
        $amount = (float) $data['amount'];
        $totalDebit = $amount + $fee;

        // Step 1: Validate withdrawal amount + fee does not exceed available_balance
        if ($totalDebit > $merchant->available_balance) {
            throw new InsufficientBalanceException(
                "Insufficient funds. Available: ₦" . number_format($merchant->available_balance, 2)
                . ", Required: ₦" . number_format($totalDebit, 2)
                . " (amount + ₦" . number_format($fee, 2) . " fee)"
            );
        }

        $bankCode = $data['bank_code'] ?? null;
        $accountNumber = $data['account_number'];
        $accountName = $data['account_name'];

        // Check withdrawal failure rate for the merchant (fraud detection)
        if ($this->fraudDetectionService->checkWithdrawalFailureRate($merchant)) {
            // Create a temporary withdrawal model for flagging purposes
            $tempWithdrawal = new Withdrawal([
                'merchant_id' => $merchant->id,
                'amount' => $amount,
                'fee' => $fee,
                'status' => 'pending',
            ]);

            $failedCount = Withdrawal::where('merchant_id', $merchant->id)
                ->where('status', 'failed')
                ->where('updated_at', '>=', now()->subMinutes(
                    (int) SystemSetting::get('fraud_withdrawal_failure_window', 60)
                ))
                ->count();

            $this->fraudDetectionService->flagSuspicious('withdrawal_failure_rate', $merchant, [
                'merchant_id' => $merchant->id,
                'failure_count' => $failedCount,
                'window_minutes' => (int) SystemSetting::get('fraud_withdrawal_failure_window', 60),
            ]);
        }

        // Step 2: Resolve merchant bank account via ProviderManager::resolveBankAccount()
        if ($bankCode) {
            $resolveResult = $this->providerManager->resolveBankAccount($accountNumber, $bankCode);

            if (!$resolveResult['success']) {
                Log::warning('Bank account resolution failed during withdrawal', [
                    'merchant_id' => $merchant->id,
                    'account_number' => $accountNumber,
                    'bank_code' => $bankCode,
                    'message' => $resolveResult['message'] ?? 'Unknown error',
                ]);

                throw new \RuntimeException(
                    'Unable to verify bank account. Please check the account number and bank code.'
                );
            }

            // Use the resolved account name if available
            if (!empty($resolveResult['data']['account_name'])) {
                $accountName = $resolveResult['data']['account_name'];
            }
        }

        // Step 3: Debit balance via WalletService::debitForWithdrawal()
        $reference = 'WDR-' . Str::uuid();

        $this->walletService->debitForWithdrawal($merchant, $amount, $fee, $reference);

        // Step 4: Create withdrawal record with new fields
        $withdrawal = Withdrawal::create([
            'merchant_id' => $merchant->id,
            'amount' => $amount,
            'fee' => $fee,
            'bank_name' => $data['bank_name'],
            'account_number' => $accountNumber,
            'account_name' => $accountName,
            'bank_code' => $bankCode,
            'status' => 'pending',
            'reference' => $reference,
            'retry_count' => 0,
        ]);

        // Notify admins of new withdrawal request
        NotificationService::notifyWithdrawalRequest($withdrawal);

        // Check withdrawal amount against fraud threshold
        if ($this->fraudDetectionService->checkWithdrawalAmount($withdrawal)) {
            $this->fraudDetectionService->flagSuspicious('withdrawal_amount', $withdrawal, [
                'merchant_id' => $merchant->id,
                'amount' => (float) $withdrawal->amount,
                'threshold' => (float) SystemSetting::get(
                    'fraud_max_withdrawal_amount',
                    SystemSetting::get('max_withdrawal', config('platform.max_withdrawal', 10000000))
                ),
            ]);

            // Do not auto-approve flagged withdrawals — return early for manual review
            return $withdrawal->fresh();
        }

        // Step 5: Auto-process withdrawal via Flutterwave (no manual approval needed)
        $this->approve($withdrawal);

        return $withdrawal->fresh();
    }

    /**
     * Approve a withdrawal and dispatch the ProcessPayout job.
     */
    public function approve(Withdrawal $withdrawal): Withdrawal
    {
        $withdrawal->update([
            'status' => 'approved',
            'approved_at' => now(),
        ]);

        Log::info('Withdrawal approved, dispatching payout job', [
            'withdrawal_id' => $withdrawal->id,
            'amount' => $withdrawal->amount,
            'merchant_id' => $withdrawal->merchant_id,
        ]);

        // Notify merchant of approval
        NotificationService::notifyMerchantWithdrawalStatus(
            $withdrawal->merchant,
            'approved',
            (float) $withdrawal->amount,
            $withdrawal->reference
        );

        // Step 6: Dispatch ProcessPayout job for approved withdrawals
        ProcessPayout::dispatch($withdrawal);

        return $withdrawal->fresh();
    }

    /**
     * Reject a withdrawal and reverse the balance debit.
     */
    public function reject(Withdrawal $withdrawal, string $reason): Withdrawal
    {
        $withdrawal->update([
            'status' => 'rejected',
            'rejection_reason' => $reason,
            'failure_reason' => $reason,
        ]);

        // Reverse the balance debit
        $this->walletService->reverseWithdrawal(
            $withdrawal->merchant,
            (float) $withdrawal->amount,
            (float) $withdrawal->fee,
            $withdrawal->reference . '-REV'
        );

        // Notify merchant of rejection
        NotificationService::notifyMerchantWithdrawalStatus(
            $withdrawal->merchant,
            'rejected',
            (float) $withdrawal->amount,
            $withdrawal->reference
        );

        return $withdrawal->fresh();
    }
}
