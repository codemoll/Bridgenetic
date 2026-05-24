<?php

namespace App\Services;

use App\Events\DepositReceived;
use App\Models\Transaction;
use App\Models\VirtualAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DepositService
{
    public function __construct(
        private WalletService $walletService,
        private WebhookService $webhookService,
        private FeeService $feeService,
        private ProviderManager $providerManager,
    ) {}

    /**
     * Process a deposit from any provider using normalized payload.
     * Payload must contain: session_id, account_number, amount
     */
    public function processDeposit(array $data, string $providerName = 'flutterwave'): Transaction
    {
        // Idempotency: prevent duplicate processing
        $existing = Transaction::where('provider_reference', $data['session_id'])->first();
        if ($existing) return $existing;

        return DB::transaction(function () use ($data, $providerName) {
            $virtualAccount = VirtualAccount::where('account_number', $data['account_number'])->first();

            if (!$virtualAccount) {
                throw new \Exception("Virtual account not found: {$data['account_number']}");
            }

            $merchant = $virtualAccount->merchant;
            $amount = (float) $data['amount'];
            $feeBreakdown = $this->feeService->calculateDepositFee($amount);
            $netAmount = $feeBreakdown['net_amount'];

            $transaction = Transaction::create([
                'merchant_id' => $merchant->id,
                'customer_id' => $virtualAccount->customer_id,
                'virtual_account_id' => $virtualAccount->id,
                'transaction_reference' => 'TXN-' . Str::uuid(),
                'provider_reference' => $data['session_id'],
                'provider_name' => $providerName,
                'provider_transaction_id' => $data['provider_transaction_id'] ?? null,
                'provider_payload' => $data['raw'] ?? null,
                'amount' => $amount,
                'fee' => $feeBreakdown['total'],
                'provider_fee' => $feeBreakdown['provider_fee'],
                'bridgenetic_fee' => $feeBreakdown['platform_fee'],
                'net_amount' => $netAmount,
                'currency' => $data['currency'] ?? 'NGN',
                'payer_name' => $data['source_account_name'] ?? null,
                'payer_bank' => $data['source_bank_name'] ?? null,
                'narration' => $data['remarks'] ?? null,
                'status' => 'successful',
                'type' => 'deposit',
                'processed_at' => now(),
            ]);

            $this->walletService->credit(
                $merchant,
                $netAmount,
                "Deposit: {$transaction->transaction_reference}",
                $transaction->transaction_reference
            );

            $this->webhookService->dispatch($merchant, 'deposit.success', [
                'event' => 'deposit.success',
                'data' => [
                    'reference' => $transaction->transaction_reference,
                    'amount' => $transaction->amount,
                    'fee' => $transaction->fee,
                    'provider_fee' => $transaction->provider_fee,
                    'platform_fee' => $transaction->bridgenetic_fee,
                    'net_amount' => $transaction->net_amount,
                    'currency' => $transaction->currency,
                    'payer_name' => $transaction->payer_name,
                    'payer_bank' => $transaction->payer_bank,
                    'account_number' => $virtualAccount->account_number,
                    'virtual_account_number' => $virtualAccount->account_number,
                    'customer_id' => $virtualAccount->customer->external_customer_id ?? null,
                    'status' => 'successful',
                    'timestamp' => now()->toIso8601String(),
                ],
            ]);

            event(new DepositReceived($transaction));

            return $transaction;
        });
    }

    public function verifyAndProcess(string $providerName, array $verifyData, string $accountNumber): Transaction
    {
        $result = $this->providerManager->verifyTransaction($providerName, $verifyData);

        if (!$result['success']) {
            throw new \Exception('Transaction verification failed with provider');
        }

        return $this->processDeposit([
            'session_id' => $verifyData['session_id'],
            'account_number' => $accountNumber,
            'amount' => $verifyData['amount'],
            'currency' => 'NGN',
        ], $providerName);
    }
}
