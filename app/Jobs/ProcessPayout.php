<?php

namespace App\Jobs;

use App\Models\Withdrawal;
use App\Services\NotificationService;
use App\Services\ProviderManager;
use App\Services\WalletService;
use App\Services\WebhookService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Process a payout (withdrawal) via the payment provider.
 *
 * This job initiates the bank transfer via Flutterwave and handles
 * success/failure outcomes including balance updates and notifications.
 */
class ProcessPayout implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The backoff intervals between retries (1, 5, 15 minutes).
     *
     * @var array<int>
     */
    public array $backoff = [60, 300, 900];

    /**
     * The maximum number of seconds the job can run.
     */
    public int $timeout = 90;

    public function __construct(
        public Withdrawal $withdrawal
    ) {}

    /**
     * Execute the job.
     *
     * - Call ProviderManager::initiateTransfer() with merchant settlement bank details
     * - On success: update withdrawal status to 'completed', call WalletService::completeWithdrawal(),
     *   set processed_at, dispatch merchant webhook withdrawal.completed
     * - On failure: increment retry_count, if retries < 3 release job with backoff,
     *   else mark withdrawal as 'failed', call WalletService::reverseWithdrawal(),
     *   set failure_reason, dispatch merchant webhook withdrawal.failed, notify merchant via email
     */
    public function handle(
        ProviderManager $providerManager,
        WalletService $walletService,
        WebhookService $webhookService
    ): void {
        $withdrawal = $this->withdrawal->fresh();
        $merchant = $withdrawal->merchant;

        Log::info('ProcessPayout: Initiating transfer', [
            'withdrawal_id' => $withdrawal->id,
            'merchant_id' => $merchant->id,
            'amount' => $withdrawal->amount,
            'attempt' => $this->attempts(),
        ]);

        // Build transfer payload from withdrawal and merchant settlement bank details
        $bankCode = $withdrawal->bank_code;

        // If bank_code is missing, we can't process the transfer
        if (empty($bankCode)) {
            Log::error('ProcessPayout: bank_code is missing, cannot process transfer', [
                'withdrawal_id' => $withdrawal->id,
                'bank_name' => $withdrawal->bank_name,
            ]);

            $withdrawal->update([
                'status' => 'failed',
                'failure_reason' => 'Bank code is missing. Please retry the withdrawal with a valid bank selection.',
            ]);

            // Reverse the balance
            $walletService->reverseWithdrawal(
                $merchant,
                (float) $withdrawal->amount,
                (float) $withdrawal->fee,
                $withdrawal->reference . '-REV'
            );

            NotificationService::notifyMerchantWithdrawalStatus($merchant, 'rejected', (float) $withdrawal->amount, $withdrawal->reference);
            return;
        }

        $transferData = [
            'account_number' => $withdrawal->account_number,
            'account_bank' => $bankCode,
            'amount' => (float) $withdrawal->amount,
            'currency' => 'NGN',
            'reference' => $withdrawal->reference,
            'narration' => "Bridgenetic payout to {$withdrawal->account_name}",
            'beneficiary_name' => $withdrawal->account_name,
        ];

        // Call ProviderManager::initiateTransfer() with merchant settlement bank details
        $result = $providerManager->initiateTransfer($transferData);

        if ($result['success']) {
            $this->handleSuccess($withdrawal, $merchant, $result, $walletService, $webhookService);
        } else {
            $this->handleFailure($withdrawal, $merchant, $result, $walletService, $webhookService);
        }
    }

    /**
     * Handle a successful transfer.
     */
    private function handleSuccess(
        Withdrawal $withdrawal,
        $merchant,
        array $result,
        WalletService $walletService,
        WebhookService $webhookService
    ): void {
        Log::info('ProcessPayout: Transfer successful', [
            'withdrawal_id' => $withdrawal->id,
            'merchant_id' => $merchant->id,
        ]);

        // Update withdrawal status to 'completed' and set processed_at
        $withdrawal->update([
            'status' => 'completed',
            'processed_at' => now(),
            'flutterwave_reference' => $result['data']['id'] ?? $result['data']['reference'] ?? null,
        ]);

        // Call WalletService::completeWithdrawal()
        $walletService->completeWithdrawal(
            $merchant,
            (float) $withdrawal->amount,
            $withdrawal->reference
        );

        // Dispatch merchant webhook withdrawal.completed
        $webhookService->dispatch($merchant, 'withdrawal.completed', [
            'event' => 'withdrawal.completed',
            'reference' => $withdrawal->reference,
            'amount' => (float) $withdrawal->amount,
            'currency' => 'NGN',
            'status' => 'completed',
            'bank_name' => $withdrawal->bank_name,
            'account_number' => $withdrawal->account_number,
            'account_name' => $withdrawal->account_name,
            'processed_at' => $withdrawal->processed_at->toIso8601String(),
        ]);

        // Notify merchant of successful withdrawal
        NotificationService::notifyMerchantWithdrawalStatus(
            $merchant,
            'processed',
            (float) $withdrawal->amount,
            $withdrawal->reference
        );

        // Send withdrawal-approved email notification (queued, non-blocking)
        try {
            \App\Jobs\SendEmailNotification::dispatch(
                $merchant->business_email,
                'withdrawal-approved',
                [
                    'merchant_name' => $merchant->business_name,
                    'amount' => number_format((float) $withdrawal->amount, 2),
                    'bank_name' => $withdrawal->bank_name ?? 'N/A',
                    'account_number' => $withdrawal->account_number,
                    'reference' => $withdrawal->reference,
                ],
                $merchant->business_name
            );
        } catch (\Throwable $e) {
            Log::warning('Failed to dispatch withdrawal-approved email', [
                'withdrawal_id' => $withdrawal->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Handle a failed transfer.
     */
    private function handleFailure(
        Withdrawal $withdrawal,
        $merchant,
        array $result,
        WalletService $walletService,
        WebhookService $webhookService
    ): void {
        $failureReason = $result['message'] ?? 'Transfer failed at payment provider';
        $currentRetryCount = $withdrawal->retry_count + 1;

        Log::warning('ProcessPayout: Transfer failed', [
            'withdrawal_id' => $withdrawal->id,
            'merchant_id' => $merchant->id,
            'retry_count' => $currentRetryCount,
            'reason' => $failureReason,
            'attempt' => $this->attempts(),
        ]);

        // Increment retry_count
        $withdrawal->update([
            'retry_count' => $currentRetryCount,
        ]);

        // If retries < 3, release job with backoff for retry
        if ($currentRetryCount < 3) {
            $backoffSeconds = $this->backoff[$currentRetryCount - 1] ?? 900;
            $this->release($backoffSeconds);
            return;
        }

        // Retries exhausted: mark withdrawal as 'failed'
        $withdrawal->update([
            'status' => 'failed',
            'failure_reason' => $failureReason,
        ]);

        // Call WalletService::reverseWithdrawal() to restore balance
        $walletService->reverseWithdrawal(
            $merchant,
            (float) $withdrawal->amount,
            (float) $withdrawal->fee,
            $withdrawal->reference . '-REV'
        );

        // Dispatch merchant webhook withdrawal.failed
        $webhookService->dispatch($merchant, 'withdrawal.failed', [
            'event' => 'withdrawal.failed',
            'reference' => $withdrawal->reference,
            'amount' => (float) $withdrawal->amount,
            'currency' => 'NGN',
            'status' => 'failed',
            'failure_reason' => $failureReason,
            'bank_name' => $withdrawal->bank_name,
            'account_number' => $withdrawal->account_number,
            'account_name' => $withdrawal->account_name,
            'failed_at' => now()->toIso8601String(),
        ]);

        // Notify merchant via email about the failed withdrawal
        NotificationService::emailMerchant($merchant, 'withdrawal-rejected', [
            'amount' => number_format((float) $withdrawal->amount, 2),
            'reference' => $withdrawal->reference,
            'failure_reason' => $failureReason,
            'bank_name' => $withdrawal->bank_name,
            'account_number' => $withdrawal->account_number,
        ]);

        // Notify merchant in-app
        NotificationService::notifyMerchantWithdrawalStatus(
            $merchant,
            'rejected',
            (float) $withdrawal->amount,
            $withdrawal->reference
        );
    }

    /**
     * Handle a job failure after all retries are exhausted.
     *
     * Logs failure details and creates an admin notification.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('ProcessPayout: Job permanently failed after all retries', [
            'withdrawal_id' => $this->withdrawal->id ?? null,
            'merchant_id' => $this->withdrawal->merchant_id ?? null,
            'amount' => $this->withdrawal->amount ?? null,
            'exception' => $exception->getMessage(),
            'attempts' => $this->attempts(),
            'timestamp' => now()->toIso8601String(),
        ]);

        NotificationService::notifyAllAdminsStatic(
            title: 'Payout Processing Failed',
            message: "ProcessPayout job failed after all retries for withdrawal #{$this->withdrawal->id} (Amount: {$this->withdrawal->amount}). Error: {$exception->getMessage()}",
            type: 'error',
            link: '/brid/withdrawals'
        );
    }
}
