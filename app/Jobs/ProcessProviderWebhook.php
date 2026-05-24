<?php

namespace App\Jobs;

use App\Events\DepositReceived;
use App\Models\Transaction;
use App\Models\VirtualAccount;
use App\Services\DepositService;
use App\Services\FeeService;
use App\Services\FraudDetectionService;
use App\Services\NotificationService;
use App\Services\ProviderManager;
use App\Services\WalletService;
use App\Services\WebhookService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ProcessProviderWebhook implements ShouldQueue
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
        private string $providerName,
        private array $normalizedPayload,
    ) {}

    public function handle(
        DepositService $depositService,
        ProviderManager $providerManager,
        FeeService $feeService,
        WalletService $walletService,
        WebhookService $webhookService,
        FraudDetectionService $fraudDetectionService,
    ): void {
        if ($this->providerName === 'flutterwave') {
            $this->handleFlutterwave($providerManager, $feeService, $walletService, $webhookService, $fraudDetectionService);
        } else {
            // Legacy flow for other providers (e.g., strowallet)
            $this->handleLegacy($depositService);
        }
    }

    /**
     * Handle Flutterwave webhook verification and processing flow.
     *
     * 1. Verify transaction with Flutterwave API (30s timeout)
     * 2. Validate amount/currency match between verification and webhook payload
     * 3. Calculate fees, create transaction, credit merchant, dispatch webhook
     */
    private function handleFlutterwave(
        ProviderManager $providerManager,
        FeeService $feeService,
        WalletService $walletService,
        WebhookService $webhookService,
        FraudDetectionService $fraudDetectionService,
    ): void {
        $webhookData = $this->normalizedPayload['data'] ?? $this->normalizedPayload;
        $transactionId = $webhookData['id'] ?? null;
        $flutterwaveReference = $webhookData['flw_ref'] ?? null;

        // Log the full raw webhook data for debugging account resolution
        Log::info('Flutterwave webhook raw data', [
            'transaction_id' => $transactionId,
            'flw_ref' => $flutterwaveReference,
            'tx_ref' => $webhookData['tx_ref'] ?? 'N/A',
            'customer' => $webhookData['customer'] ?? [],
            'meta' => $webhookData['meta'] ?? [],
            'virtual_account_number' => $webhookData['virtual_account_number'] ?? 'NOT_SET',
            'account_number' => $webhookData['account_number'] ?? 'NOT_SET',
            'all_keys' => array_keys($webhookData),
        ]);

        if (!$transactionId) {
            Log::error('Flutterwave webhook missing transaction ID', [
                'payload' => $this->normalizedPayload,
            ]);
            return;
        }

        // Idempotency check: skip if already processed
        if ($flutterwaveReference && Transaction::where('flutterwave_reference', $flutterwaveReference)->exists()) {
            Log::info('Flutterwave transaction already processed', [
                'flutterwave_reference' => $flutterwaveReference,
            ]);
            return;
        }

        // Step 1: Verify transaction with Flutterwave (30-second timeout handled by provider)
        $txRef = $webhookData['tx_ref'] ?? $webhookData['reference'] ?? null;
        $verification = $providerManager->verifyTransaction('flutterwave', ['id' => $transactionId, 'tx_ref' => $txRef]);

        if (!$verification['success']) {
            // Verification failed (network/non-success) — rely on job retry
            Log::warning('Flutterwave transaction verification failed, will retry', [
                'transaction_id' => $transactionId,
                'message' => $verification['message'] ?? 'Unknown error',
                'attempt' => $this->attempts(),
            ]);

            throw new \RuntimeException(
                "Flutterwave verification failed for transaction {$transactionId}: " . ($verification['message'] ?? 'Unknown error')
            );
        }

        $verifiedData = $verification['data'];

        // Check that verification confirms successful payment
        if (($verifiedData['status'] ?? '') !== 'successful') {
            Log::warning('Flutterwave transaction not successful', [
                'transaction_id' => $transactionId,
                'status' => $verifiedData['status'] ?? 'unknown',
            ]);
            return;
        }

        // Step 2: Validate amount and currency match between verification and webhook payload
        $webhookAmount = (float) ($webhookData['amount'] ?? 0);
        $webhookCurrency = $webhookData['currency'] ?? 'NGN';
        $verifiedAmount = (float) ($verifiedData['amount'] ?? 0);
        $verifiedCurrency = $verifiedData['currency'] ?? 'NGN';

        if (abs($webhookAmount - $verifiedAmount) > 0.01 || strtoupper($webhookCurrency) !== strtoupper($verifiedCurrency)) {
            // Mismatch: reject transaction, log details, do NOT credit balance
            Log::error('Flutterwave amount/currency mismatch — transaction rejected', [
                'transaction_id' => $transactionId,
                'flutterwave_reference' => $flutterwaveReference,
                'webhook_amount' => $webhookAmount,
                'webhook_currency' => $webhookCurrency,
                'verified_amount' => $verifiedAmount,
                'verified_currency' => $verifiedCurrency,
            ]);
            return;
        }

        // Step 3: Resolve virtual account and merchant
        // Flutterwave webhook does NOT include the virtual account number directly.
        // The only reliable identifier is tx_ref (which we generated: BGN-{merchant_id}-{timestamp}-{random})
        // stored as provider_reference in our virtual_accounts table.
        $txRef = $webhookData['tx_ref'] ?? $verifiedData['tx_ref'] ?? null;

        Log::info('Flutterwave webhook: resolving virtual account', [
            'tx_ref' => $txRef,
            'customer_phone' => $webhookData['customer']['phone_number'] ?? 'N/A',
            'customer_name' => $webhookData['customer']['name'] ?? 'N/A',
        ]);

        $virtualAccount = null;

        // Primary lookup: find by tx_ref (stored as provider_reference)
        if ($txRef) {
            $virtualAccount = VirtualAccount::where('provider_reference', $txRef)->first();
        }

        // Secondary: try by customer email (unique per virtual account creation)
        if (!$virtualAccount) {
            $customerEmail = $webhookData['customer']['email'] ?? null;
            if ($customerEmail) {
                $virtualAccount = VirtualAccount::whereHas('customer', function ($q) use ($customerEmail) {
                    $q->where('customer_email', $customerEmail);
                })->where('status', 'active')->first();
            }
        }

        // Fallback: extract merchant_id from tx_ref pattern BGN-{merchant_id}-{timestamp}-{random}
        // Then find the virtual account by matching customer details
        if (!$virtualAccount && $txRef && preg_match('/^BGN-(\d+)-/', $txRef, $matches)) {
            $merchantId = (int) $matches[1];
            $customerName = $webhookData['customer']['name'] ?? $webhookData['narration'] ?? null;

            // Try to find by merchant + narration/account_name (narration = account name on the virtual account)
            if ($customerName) {
                $virtualAccount = VirtualAccount::where('merchant_id', $merchantId)
                    ->where('account_name', $customerName)
                    ->where('status', 'active')
                    ->first();
            }

            // If still not found, try by merchant + customer email
            if (!$virtualAccount) {
                $customerEmail = $webhookData['customer']['email'] ?? null;
                if ($customerEmail) {
                    $virtualAccount = VirtualAccount::where('merchant_id', $merchantId)
                        ->whereHas('customer', function ($q) use ($customerEmail) {
                            $q->where('customer_email', $customerEmail);
                        })
                        ->where('status', 'active')
                        ->first();
                }
            }

            // Last resort: find by merchant_id + narration match
            if (!$virtualAccount) {
                $narration = $webhookData['narration'] ?? null;
                if ($narration) {
                    $virtualAccount = VirtualAccount::where('merchant_id', $merchantId)
                        ->where('account_name', $narration)
                        ->where('status', 'active')
                        ->first();
                }
            }
        }

        if (!$virtualAccount) {
            Log::error('Flutterwave webhook: virtual account not found after all lookups', [
                'transaction_id' => $transactionId,
                'tx_ref' => $txRef,
                'customer' => $webhookData['customer'] ?? [],
                'narration' => $webhookData['narration'] ?? null,
            ]);
            return;
        }

        Log::info('Flutterwave webhook: virtual account resolved', [
            'virtual_account_id' => $virtualAccount->id,
            'account_number' => $virtualAccount->account_number,
            'account_name' => $virtualAccount->account_name,
            'provider_reference' => $virtualAccount->provider_reference,
            'merchant_id' => $virtualAccount->merchant_id,
        ]);

        Log::info('Flutterwave webhook: virtual account resolved', [
            'virtual_account_id' => $virtualAccount->id,
            'account_number' => $virtualAccount->account_number,
            'merchant_id' => $virtualAccount->merchant_id,
        ]);

        if (!$virtualAccount) {
            Log::error('Flutterwave webhook: virtual account not found', [
                'transaction_id' => $transactionId,
                'account_number' => $accountNumber,
                'tx_ref' => $txRef,
            ]);
            return;
        }

        $merchant = $virtualAccount->merchant;

        if (!$merchant) {
            Log::error('Flutterwave webhook: merchant not found for virtual account', [
                'virtual_account_id' => $virtualAccount->id,
            ]);
            return;
        }

        // Step 4: Calculate fees
        $amount = $verifiedAmount;
        $feeBreakdown = $feeService->calculateDepositFee($amount);

        // Step 5: Create transaction record and credit merchant within a DB transaction
        $transaction = null;
        DB::transaction(function () use (
            $merchant,
            $virtualAccount,
            $amount,
            $feeBreakdown,
            $flutterwaveReference,
            $transactionId,
            $verifiedCurrency,
            $webhookData,
            $verifiedData,
            $walletService,
            &$transaction,
        ) {
            // Double-check idempotency inside the transaction
            if ($flutterwaveReference && Transaction::where('flutterwave_reference', $flutterwaveReference)->exists()) {
                return;
            }

            $transaction = Transaction::create([
                'merchant_id' => $merchant->id,
                'customer_id' => $virtualAccount->customer_id,
                'virtual_account_id' => $virtualAccount->id,
                'transaction_reference' => 'TXN_' . now()->format('Ymd') . '_' . Str::upper(Str::random(10)),
                'provider_reference' => $webhookData['tx_ref'] ?? $verifiedData['tx_ref'] ?? null,
                'provider_name' => 'flutterwave',
                'provider_transaction_id' => (string) $transactionId,
                'provider_payload' => $this->normalizedPayload,
                'amount' => $amount,
                'fee' => $feeBreakdown['total'],
                'provider_fee' => $feeBreakdown['provider_fee'],
                'bridgenetic_fee' => $feeBreakdown['platform_fee'],
                'net_amount' => $feeBreakdown['net_amount'],
                'flutterwave_reference' => $flutterwaveReference,
                'currency' => $verifiedCurrency,
                'payer_name' => $webhookData['customer']['name'] ?? null,
                'payer_bank' => $webhookData['customer']['bank'] ?? null,
                'narration' => $webhookData['narration'] ?? null,
                'status' => 'successful',
                'type' => 'deposit',
                'processed_at' => now(),
                'verified_at' => now(),
            ]);

            // Credit merchant with net_amount
            $walletService->credit(
                $merchant,
                $feeBreakdown['net_amount'],
                "Deposit: {$transaction->transaction_reference}",
                $transaction->transaction_reference
            );
        });

        // Dispatch merchant webhook OUTSIDE the DB transaction (so DB commit is not affected by webhook delivery)
        if ($transaction) {
            $webhookPayload = [
                'event' => 'deposit.success',
                'data' => [
                    'reference' => $transaction->transaction_reference,
                    'transaction_id' => $transaction->transaction_reference,
                    'amount' => (float) $transaction->amount,
                    'fee' => (float) $transaction->fee,
                    'net_amount' => (float) $transaction->net_amount,
                    'currency' => $transaction->currency ?? 'NGN',
                    'status' => 'successful',
                    'payer_name' => $transaction->payer_name ?? '',
                    'payer_bank' => $transaction->payer_bank ?? '',
                    'account_number' => $virtualAccount->account_number ?? '',
                    'virtual_account_number' => $virtualAccount->account_number ?? '',
                    'customer_id' => $virtualAccount->customer->external_customer_id ?? null,
                    'timestamp' => now()->toIso8601String(),
                ],
            ];

            Log::info('Dispatching merchant webhook', [
                'merchant_id' => $merchant->id,
                'webhook_url' => $merchant->webhook_url,
                'payload' => $webhookPayload,
            ]);

            try {
                $webhookService->dispatch($merchant, 'deposit.success', $webhookPayload);
            } catch (\Throwable $e) {
                // Never let webhook delivery failure affect the deposit processing
                Log::warning('Merchant webhook dispatch failed after deposit', [
                    'transaction_id' => $transaction->id,
                    'merchant_id' => $merchant->id,
                    'error' => $e->getMessage(),
                ]);
            }

            event(new DepositReceived($transaction));
        }

        Log::info('Flutterwave deposit processed successfully', [
            'transaction_id' => $transactionId,
            'flutterwave_reference' => $flutterwaveReference,
            'amount' => $amount,
            'merchant_id' => $merchant->id,
        ]);

        // Check deposit velocity after crediting (fraud detection)
        if ($fraudDetectionService->checkDepositVelocity($virtualAccount)) {
            $fraudDetectionService->flagSuspicious('deposit_velocity', $virtualAccount, [
                'account_number' => $virtualAccount->account_number,
                'merchant_id' => $merchant->id,
                'deposit_count' => Transaction::where('virtual_account_id', $virtualAccount->id)
                    ->where('type', 'deposit')
                    ->where('status', 'successful')
                    ->where('created_at', '>=', now()->subMinutes(
                        (int) \App\Models\SystemSetting::get('fraud_deposit_velocity_window', 5)
                    ))
                    ->count(),
                'window_minutes' => (int) \App\Models\SystemSetting::get('fraud_deposit_velocity_window', 5),
            ]);
        }
    }

    /**
     * Handle legacy provider webhook processing (strowallet, etc.)
     */
    private function handleLegacy(DepositService $depositService): void
    {
        try {
            $depositService->processDeposit($this->normalizedPayload, $this->providerName);
        } catch (\Exception $e) {
            Log::error("Webhook processing failed [{$this->providerName}]", [
                'payload' => $this->normalizedPayload,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Handle a job failure after all retries are exhausted.
     *
     * Logs failure details and creates an admin notification.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('ProcessProviderWebhook: Job permanently failed after all retries', [
            'provider' => $this->providerName,
            'payload' => $this->normalizedPayload,
            'exception' => $exception->getMessage(),
            'attempts' => $this->attempts(),
            'timestamp' => now()->toIso8601String(),
        ]);

        NotificationService::notifyAllAdminsStatic(
            title: 'Webhook Processing Failed',
            message: "ProcessProviderWebhook job failed after all retries for provider \"{$this->providerName}\". Error: {$exception->getMessage()}",
            type: 'error',
            link: '/brid/system-logs'
        );
    }
}
