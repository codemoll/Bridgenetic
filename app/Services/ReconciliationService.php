<?php

namespace App\Services;

use App\Models\ReconciliationLog;
use App\Models\SystemSetting;
use App\Models\Transaction;
use App\Services\NotificationService;
use App\Services\ProviderManager;
use App\Services\WalletService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReconciliationService
{
    public function __construct(
        private ProviderManager $providerManager,
        private WalletService $walletService,
    ) {}

    /**
     * Run full reconciliation: compare internal transactions with Flutterwave records
     * for the configurable lookback period.
     *
     * @return array Summary of reconciliation results
     */
    public function reconcile(): array
    {
        $lookbackMinutes = (int) SystemSetting::get('reconciliation_lookback_minutes', 60);
        $since = Carbon::now()->subMinutes($lookbackMinutes);

        Log::info('Reconciliation started', [
            'lookback_minutes' => $lookbackMinutes,
            'since' => $since->toIso8601String(),
        ]);

        $discrepancies = $this->detectDiscrepancies($since);

        $summary = [
            'total_discrepancies' => $discrepancies->count(),
            'missing' => $discrepancies->where('type', 'missing')->count(),
            'mismatch' => $discrepancies->where('type', 'mismatch')->count(),
            'duplicate' => $discrepancies->where('type', 'duplicate')->count(),
            'recovered' => 0,
            'lookback_minutes' => $lookbackMinutes,
            'ran_at' => now()->toIso8601String(),
        ];

        // Attempt auto-recovery for missing transactions
        $missingLogs = $discrepancies->where('type', 'missing');
        foreach ($missingLogs as $log) {
            if ($log->transaction_id) {
                $transaction = Transaction::find($log->transaction_id);
                if ($transaction && $this->autoRecover($transaction)) {
                    $summary['recovered']++;
                }
            }
        }

        // Notify administrators if discrepancies were found
        if ($discrepancies->count() > 0) {
            $this->notifyAdministrators($summary);
        }

        Log::info('Reconciliation completed', $summary);

        return $summary;
    }

    /**
     * Detect discrepancies between internal records and provider records.
     *
     * Finds:
     * - Missing: webhook received (in provider_logs) but no corresponding transaction
     * - Mismatch: transaction exists but amounts differ from provider verification
     * - Duplicate: multiple transactions with the same flutterwave_reference
     *
     * @param Carbon|null $since Only check records after this timestamp
     * @return Collection Collection of ReconciliationLog entries created
     */
    public function detectDiscrepancies(?Carbon $since = null): Collection
    {
        $lookbackMinutes = (int) SystemSetting::get('reconciliation_lookback_minutes', 60);
        $since = $since ?? Carbon::now()->subMinutes($lookbackMinutes);

        $discrepancies = collect();

        // 1. Detect missing transactions (webhook received but no transaction recorded)
        $missingDiscrepancies = $this->detectMissing($since);
        $discrepancies = $discrepancies->merge($missingDiscrepancies);

        // 2. Detect amount mismatches
        $mismatchDiscrepancies = $this->detectMismatches($since);
        $discrepancies = $discrepancies->merge($mismatchDiscrepancies);

        // 3. Detect duplicates (same flutterwave_reference appearing multiple times)
        $duplicateDiscrepancies = $this->detectDuplicates($since);
        $discrepancies = $discrepancies->merge($duplicateDiscrepancies);

        return $discrepancies;
    }

    /**
     * Auto-recover a transaction where the webhook was received but balance was not updated.
     *
     * Re-verifies with Flutterwave and credits the merchant balance if confirmed.
     *
     * @param Transaction $transaction The transaction to attempt recovery on
     * @return bool True if recovery was successful
     */
    public function autoRecover(Transaction $transaction): bool
    {
        try {
            // Only attempt recovery for transactions that are not already successful
            if ($transaction->status === 'successful' && $transaction->verified_at) {
                return false;
            }

            // Re-verify with Flutterwave
            $providerName = $transaction->provider_name ?? 'flutterwave';
            $verificationData = ['id' => $transaction->provider_transaction_id ?? $transaction->flutterwave_reference];

            $result = $this->providerManager->verifyTransaction($providerName, $verificationData);

            if (!$result['success']) {
                $this->logDiscrepancy('missing', $transaction->id, $transaction->flutterwave_reference, [
                    'action' => 'auto_recover_failed',
                    'reason' => 'verification_failed',
                    'provider_response' => $result['message'] ?? 'Unknown error',
                ]);

                return false;
            }

            $verifiedData = $result['data'] ?? [];
            $verifiedAmount = (float) ($verifiedData['amount'] ?? 0);
            $verifiedStatus = $verifiedData['status'] ?? '';

            // Confirm the payment is successful at the provider
            if (strtolower($verifiedStatus) !== 'successful') {
                $this->logDiscrepancy('missing', $transaction->id, $transaction->flutterwave_reference, [
                    'action' => 'auto_recover_failed',
                    'reason' => 'payment_not_successful_at_provider',
                    'provider_status' => $verifiedStatus,
                ]);

                return false;
            }

            // Verify amount matches
            if (abs($verifiedAmount - (float) $transaction->amount) > 0.01) {
                $this->logDiscrepancy('mismatch', $transaction->id, $transaction->flutterwave_reference, [
                    'action' => 'auto_recover_failed',
                    'reason' => 'amount_mismatch',
                    'internal_amount' => (float) $transaction->amount,
                    'provider_amount' => $verifiedAmount,
                ]);

                return false;
            }

            // Credit the merchant balance
            $merchant = $transaction->merchant;
            if (!$merchant) {
                return false;
            }

            $netAmount = (float) $transaction->net_amount;
            if ($netAmount <= 0) {
                // Recalculate net amount if not set
                $feeService = app(FeeService::class);
                $fees = $feeService->calculateDepositFee((float) $transaction->amount);
                $netAmount = $fees['net_amount'];

                // Update transaction with fee details
                $transaction->update([
                    'provider_fee' => $fees['provider_fee'],
                    'bridgenetic_fee' => $fees['platform_fee'],
                    'fee' => $fees['total'],
                    'net_amount' => $netAmount,
                ]);
            }

            // Credit the merchant
            $this->walletService->credit(
                $merchant,
                $netAmount,
                "Auto-recovered deposit: {$transaction->transaction_reference}",
                $transaction->transaction_reference
            );

            // Update transaction status
            $transaction->update([
                'status' => 'successful',
                'verified_at' => now(),
            ]);

            // Log the recovery
            $this->logDiscrepancy('recovered', $transaction->id, $transaction->flutterwave_reference, [
                'action' => 'auto_recovered',
                'amount_credited' => $netAmount,
                'verified_at' => now()->toIso8601String(),
            ], 'resolved');

            Log::info('Transaction auto-recovered', [
                'transaction_id' => $transaction->id,
                'reference' => $transaction->transaction_reference,
                'amount' => $netAmount,
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('Auto-recovery failed', [
                'transaction_id' => $transaction->id,
                'error' => $e->getMessage(),
            ]);

            $this->logDiscrepancy('missing', $transaction->id, $transaction->flutterwave_reference, [
                'action' => 'auto_recover_exception',
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Detect missing transactions: webhooks received but no corresponding transaction.
     */
    private function detectMissing(Carbon $since): Collection
    {
        $discrepancies = collect();

        // Find inbound webhook logs that don't have a matching transaction
        $webhookLogs = DB::table('provider_logs')
            ->where('provider_name', 'flutterwave')
            ->where('endpoint', 'webhook/inbound')
            ->where('created_at', '>=', $since)
            ->get();

        foreach ($webhookLogs as $log) {
            $requestPayload = json_decode($log->request_payload, true);
            if (!$requestPayload) {
                continue;
            }

            $flwRef = $requestPayload['data']['flw_ref'] ?? null;
            $transactionId = $requestPayload['data']['id'] ?? null;

            if (!$flwRef && !$transactionId) {
                continue;
            }

            // Check if a transaction exists for this webhook
            $transactionExists = Transaction::query()
                ->when($flwRef, fn($q) => $q->where('flutterwave_reference', $flwRef))
                ->when(!$flwRef && $transactionId, fn($q) => $q->where('provider_transaction_id', $transactionId))
                ->exists();

            if (!$transactionExists) {
                // Check if we already logged this discrepancy
                $alreadyLogged = ReconciliationLog::where('provider_reference', $flwRef ?? $transactionId)
                    ->where('type', 'missing')
                    ->where('created_at', '>=', $since)
                    ->exists();

                if (!$alreadyLogged) {
                    $entry = $this->logDiscrepancy('missing', null, $flwRef ?? (string) $transactionId, [
                        'webhook_received_at' => $log->created_at,
                        'provider_log_id' => $log->id,
                        'payload_summary' => [
                            'flw_ref' => $flwRef,
                            'transaction_id' => $transactionId,
                            'amount' => $requestPayload['data']['amount'] ?? null,
                            'currency' => $requestPayload['data']['currency'] ?? null,
                        ],
                    ]);

                    $discrepancies->push($entry);
                }
            }
        }

        return $discrepancies;
    }

    /**
     * Detect amount mismatches: transaction recorded but amount differs from provider.
     */
    private function detectMismatches(Carbon $since): Collection
    {
        $discrepancies = collect();

        // Find transactions that have a flutterwave_reference but haven't been verified recently
        $transactions = Transaction::where('provider_name', 'flutterwave')
            ->where('status', 'successful')
            ->where('created_at', '>=', $since)
            ->whereNotNull('flutterwave_reference')
            ->get();

        foreach ($transactions as $transaction) {
            try {
                $result = $this->providerManager->verifyTransaction('flutterwave', [
                    'id' => $transaction->provider_transaction_id ?? $transaction->flutterwave_reference,
                ]);

                if (!$result['success']) {
                    continue; // Skip if verification call fails (provider issue, not a discrepancy)
                }

                $verifiedData = $result['data'] ?? [];
                $verifiedAmount = (float) ($verifiedData['amount'] ?? 0);
                $internalAmount = (float) $transaction->amount;

                // Check for amount mismatch (tolerance of 0.01 for floating point)
                if (abs($verifiedAmount - $internalAmount) > 0.01) {
                    $alreadyLogged = ReconciliationLog::where('transaction_id', $transaction->id)
                        ->where('type', 'mismatch')
                        ->where('created_at', '>=', $since)
                        ->exists();

                    if (!$alreadyLogged) {
                        $entry = $this->logDiscrepancy('mismatch', $transaction->id, $transaction->flutterwave_reference, [
                            'internal_amount' => $internalAmount,
                            'provider_amount' => $verifiedAmount,
                            'difference' => round($verifiedAmount - $internalAmount, 2),
                            'transaction_reference' => $transaction->transaction_reference,
                        ]);

                        $discrepancies->push($entry);
                    }
                }
            } catch (\Exception $e) {
                Log::warning('Reconciliation: failed to verify transaction', [
                    'transaction_id' => $transaction->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $discrepancies;
    }

    /**
     * Detect duplicate transactions: same flutterwave_reference appearing multiple times.
     */
    private function detectDuplicates(Carbon $since): Collection
    {
        $discrepancies = collect();

        $duplicates = Transaction::where('created_at', '>=', $since)
            ->whereNotNull('flutterwave_reference')
            ->select('flutterwave_reference')
            ->groupBy('flutterwave_reference')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('flutterwave_reference');

        foreach ($duplicates as $reference) {
            $alreadyLogged = ReconciliationLog::where('provider_reference', $reference)
                ->where('type', 'duplicate')
                ->where('created_at', '>=', $since)
                ->exists();

            if ($alreadyLogged) {
                continue;
            }

            $duplicateTransactions = Transaction::where('flutterwave_reference', $reference)
                ->where('created_at', '>=', $since)
                ->get();

            $entry = $this->logDiscrepancy('duplicate', $duplicateTransactions->first()->id, $reference, [
                'duplicate_count' => $duplicateTransactions->count(),
                'transaction_ids' => $duplicateTransactions->pluck('id')->toArray(),
                'amounts' => $duplicateTransactions->pluck('amount')->toArray(),
                'statuses' => $duplicateTransactions->pluck('status')->toArray(),
            ]);

            $discrepancies->push($entry);
        }

        return $discrepancies;
    }

    /**
     * Log a discrepancy to the reconciliation_logs table.
     */
    private function logDiscrepancy(
        string $type,
        ?int $transactionId,
        ?string $providerReference,
        array $details,
        string $status = 'pending'
    ): ReconciliationLog {
        return ReconciliationLog::create([
            'type' => $type,
            'transaction_id' => $transactionId,
            'provider_reference' => $providerReference,
            'details' => $details,
            'status' => $status,
            'resolved_at' => $status === 'resolved' ? now() : null,
            'created_at' => now(),
        ]);
    }

    /**
     * Notify administrators about reconciliation discrepancies.
     */
    private function notifyAdministrators(array $summary): void
    {
        $message = sprintf(
            'Reconciliation found %d discrepancies: %d missing, %d mismatched, %d duplicates. %d auto-recovered.',
            $summary['total_discrepancies'],
            $summary['missing'],
            $summary['mismatch'],
            $summary['duplicate'],
            $summary['recovered']
        );

        NotificationService::notifyAllAdminsStatic(
            'Reconciliation Alert',
            $message,
            $summary['total_discrepancies'] > 5 ? 'error' : 'warning',
            '/admin/reconciliation'
        );

        Log::warning('Reconciliation discrepancies detected', $summary);
    }
}
