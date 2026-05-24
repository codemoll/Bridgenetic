<?php

namespace App\Services;

use App\Jobs\SendMerchantWebhook;
use App\Models\Merchant;
use App\Models\WebhookLog;

class WebhookService
{
    /**
     * The header name used for outbound webhook signatures.
     */
    public const SIGNATURE_HEADER = 'X-Bridgenetic-Signature';

    /**
     * Dispatch a webhook notification to the merchant's registered URL.
     *
     * Uses dispatchSync for immediate delivery (real-time).
     * If the initial delivery fails, it creates a queued retry job.
     * Skips delivery silently if the merchant has no webhook_url configured.
     */
    public function dispatch(Merchant $merchant, string $event, array $payload): void
    {
        if (!$merchant->webhook_url) return;

        $webhookLog = WebhookLog::create([
            'merchant_id' => $merchant->id,
            'event' => $event,
            'url' => $merchant->webhook_url,
            'payload' => $payload,
            'status' => 'pending',
        ]);

        // Send immediately (synchronously) for real-time delivery
        // If it fails, the job's handle() method will release it to the queue for retry
        try {
            SendMerchantWebhook::dispatchSync($webhookLog);
        } catch (\Throwable $e) {
            // If sync dispatch fails completely, fall back to queue dispatch for retry
            \Illuminate\Support\Facades\Log::warning('Webhook sync delivery failed, queuing for retry', [
                'webhook_log_id' => $webhookLog->id,
                'event' => $event,
                'error' => $e->getMessage(),
            ]);
            SendMerchantWebhook::dispatch($webhookLog);
        }
    }

    /**
     * Sign a webhook payload using HMAC-SHA512 with the merchant's secret key.
     *
     * Returns the hex-encoded signature to be included in the
     * X-Bridgenetic-Signature header.
     */
    public function signPayload(array $payload, string $secretKey): string
    {
        return hash_hmac('sha512', json_encode($payload), $secretKey);
    }
}
