<?php

namespace App\Jobs;

use App\Services\DepositService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessStrowalletWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(private array $payload) {}

    public function handle(DepositService $depositService): void
    {
        try {
            // Map Strowallet webhook fields to our internal format
            $depositService->processDeposit([
                'session_id' => $this->payload['sessionId'] ?? null,
                'account_number' => $this->payload['accountNumber'] ?? null,
                'amount' => $this->payload['settledAmount'] ?? $this->payload['transactionAmount'] ?? 0,
                'currency' => $this->payload['currency'] ?? 'NGN',
                'source_account_name' => $this->payload['sourceAccountName'] ?? null,
                'source_bank_name' => $this->payload['sourceBankName'] ?? null,
                'remarks' => $this->payload['tranRemarks'] ?? null,
            ]);
        } catch (\Exception $e) {
            Log::error('Strowallet webhook processing failed', [
                'payload' => $this->payload,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
