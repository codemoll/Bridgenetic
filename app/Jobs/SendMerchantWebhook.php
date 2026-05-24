<?php

namespace App\Jobs;

use App\Models\SystemSetting;
use App\Models\WebhookDelivery;
use App\Models\WebhookLog;
use App\Services\NotificationService;
use App\Services\WebhookService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendMerchantWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Maximum number of attempts (initial + 4 retries = 5 total).
     */
    public int $tries = 5;

    /**
     * Retry delays in minutes: 1, 5, 15, 30.
     *
     * @var array<int>
     */
    public array $backoff = [60, 300, 900, 1800];

    /**
     * The maximum number of seconds the job can run.
     */
    public int $timeout = 30;

    public function __construct(private WebhookLog $webhookLog) {}

    /**
     * Execute the job.
     */
    public function handle(WebhookService $webhookService): void
    {
        $merchant = $this->webhookLog->merchant;

        // Skip delivery if merchant has no webhook_url configured (no log entry)
        if (!$merchant || !$merchant->webhook_url) {
            return;
        }

        $payload = $this->webhookLog->payload;

        // Ensure payload is a proper array (not double-encoded)
        if (is_string($payload)) {
            $payload = json_decode($payload, true) ?? [];
        }

        Log::info('SendMerchantWebhook: Sending webhook', [
            'webhook_log_id' => $this->webhookLog->id,
            'url' => $this->webhookLog->url,
            'payload_keys' => is_array($payload) ? array_keys($payload) : 'NOT_ARRAY',
            'data_keys' => isset($payload['data']) && is_array($payload['data']) ? array_keys($payload['data']) : 'NO_DATA',
            'account_number' => $payload['data']['account_number'] ?? 'MISSING',
            'virtual_account_number' => $payload['data']['virtual_account_number'] ?? 'MISSING',
            'amount' => $payload['data']['amount'] ?? 'MISSING',
        ]);

        // Decrypt the secret key (stored encrypted in DB)
        $secretKey = '';
        if ($merchant->secret_key) {
            try {
                $secretKey = Crypt::decryptString($merchant->secret_key);
            } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
                $secretKey = $merchant->secret_key; // Legacy plain text fallback
            }
        }
        $signature = $webhookService->signPayload($payload, $secretKey);
        $attemptNumber = $this->attempts();

        // Record the start time for response_time_ms calculation
        $startTime = microtime(true);
        $httpStatus = null;
        $responseBody = null;
        $deliveryStatus = 'failed';

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'User-Agent' => 'Bridgenetic-Webhook/1.0',
                WebhookService::SIGNATURE_HEADER => $signature,
                'X-Webhook-Event' => $this->webhookLog->event,
            ])
                ->connectTimeout(10)
                ->timeout(10)
                ->post($this->webhookLog->url, $payload);

            $responseTimeMs = (int) round((microtime(true) - $startTime) * 1000);
            $httpStatus = $response->status();
            $responseBody = substr($response->body(), 0, 1000);
            $deliveryStatus = $response->successful() ? 'success' : 'failed';

            // Log detailed info on failure for debugging
            if (!$response->successful()) {
                Log::error('SendMerchantWebhook: Non-2xx response from merchant', [
                    'webhook_log_id' => $this->webhookLog->id,
                    'url' => $this->webhookLog->url,
                    'http_status' => $httpStatus,
                    'response_body' => $responseBody,
                    'sent_payload_json' => json_encode($payload),
                    'attempt' => $attemptNumber,
                ]);
            }

        } catch (\Exception $e) {
            $responseTimeMs = (int) round((microtime(true) - $startTime) * 1000);
            $responseBody = substr($e->getMessage(), 0, 1000);
            $deliveryStatus = 'failed';

            Log::error('Webhook delivery failed', [
                'webhook_log_id' => $this->webhookLog->id,
                'attempt' => $attemptNumber,
                'error' => $e->getMessage(),
            ]);
        }

        // Log delivery attempt to webhook_deliveries table
        WebhookDelivery::create([
            'webhook_log_id' => $this->webhookLog->id,
            'attempt_number' => $attemptNumber,
            'http_status' => $httpStatus,
            'response_time_ms' => $responseTimeMs,
            'response_body' => $responseBody,
            'status' => $deliveryStatus,
            'scheduled_at' => now(),
            'attempted_at' => now(),
            'created_at' => now(),
        ]);

        // Update webhook_logs with delivery tracking fields
        $updateData = [
            'delivery_attempts' => $attemptNumber,
            'last_attempt_at' => now(),
        ];

        if ($deliveryStatus === 'success') {
            $updateData['status'] = 'sent';
            $updateData['completed_at'] = now();
            $updateData['response_code'] = $httpStatus;
            $updateData['response_body'] = $responseBody;
            $this->webhookLog->update($updateData);
            return;
        }

        // Update webhook_log with current attempt info
        $updateData['response_code'] = $httpStatus;
        $updateData['response_body'] = $responseBody;
        $updateData['status'] = 'failed';
        $this->webhookLog->update($updateData);

        // If we still have retries left, let Laravel handle the retry via backoff
        if ($attemptNumber < $this->tries) {
            // Only release to queue if we're actually running on a queue (not sync)
            if ($this->job && method_exists($this->job, 'release')) {
                $this->release($this->getRetryDelay($attemptNumber));
            }
            return;
        }

        // All retries exhausted — mark as permanently failed and notify admin
        $this->handleAllRetriesExhausted();
    }

    /**
     * Get the retry delay in seconds for the given attempt number.
     */
    private function getRetryDelay(int $attemptNumber): int
    {
        $delaysString = SystemSetting::get('webhook_retry_delays', '1,5,15,30');
        $retryDelays = array_map(function ($val) {
            return intval($val) * 60; // Convert minutes to seconds
        }, explode(',', $delaysString));

        // attemptNumber is 1-based; index into delays array (attempt 1 failed -> use delay[0])
        $index = $attemptNumber - 1;

        return $retryDelays[$index] ?? end($retryDelays);
    }

    /**
     * Handle the case when all retry attempts are exhausted.
     * Marks delivery as failed and creates an admin notification.
     */
    private function handleAllRetriesExhausted(): void
    {
        $this->webhookLog->update([
            'status' => 'failed',
        ]);

        // Create admin notification about exhausted webhook delivery
        $merchant = $this->webhookLog->merchant;
        $merchantName = $merchant->business_name ?? 'Unknown';

        NotificationService::notifyAllAdminsStatic(
            title: 'Webhook Delivery Failed',
            message: "All retry attempts exhausted for webhook to merchant \"{$merchantName}\" (Event: {$this->webhookLog->event}, URL: {$this->webhookLog->url}).",
            type: 'error',
            link: '/brid/webhooks'
        );

        // Dispatch email notification to merchant about webhook delivery failure
        if ($merchant) {
            \App\Events\WebhookDeliveryFailedEvent::dispatch(
                $merchant,
                $this->webhookLog->url,
                'All delivery attempts exhausted',
                $this->webhookLog->delivery_attempts ?? $this->tries,
                now()->toIso8601String()
            );
        }

        Log::warning('Webhook delivery permanently failed - all retries exhausted', [
            'webhook_log_id' => $this->webhookLog->id,
            'merchant_id' => $merchant->id ?? null,
            'event' => $this->webhookLog->event,
            'url' => $this->webhookLog->url,
            'total_attempts' => $this->webhookLog->delivery_attempts,
        ]);
    }

    /**
     * Determine if the job should be retried.
     * This prevents Laravel's automatic retry since we handle it manually via release().
     */
    public function failed(\Throwable $exception): void
    {
        // If the job fails completely (e.g., unhandled exception), ensure we still notify
        $this->handleAllRetriesExhausted();
    }
}
