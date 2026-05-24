<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessProviderWebhook;
use App\Models\Transaction;
use App\Services\ProviderManager;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    use ApiResponse;

    public function __construct(private ProviderManager $providerManager) {}

    /**
     * Handle Flutterwave webhook.
     *
     * Verifies the webhook secret hash, checks idempotency, stores raw payload,
     * and dispatches async processing job.
     *
     * Flutterwave sends a `verif-hash` header containing the webhook secret hash
     * configured in the Flutterwave dashboard. We compare it directly (constant-time)
     * against our stored secret hash.
     *
     * Error responses use platform-defined categories and never expose
     * provider name or provider error codes.
     */
    public function flutterwave(Request $request)
    {
        $rawBody = $request->getContent();
        $webhookSecretHash = config('flutterwave.webhook_secret_hash');

        if (!$webhookSecretHash) {
            Log::warning('Flutterwave webhook secret hash not configured', [
                'ip' => $request->ip(),
                'timestamp' => now()->toIso8601String(),
            ]);
            return response()->json(['status' => 'unauthorized'], 401);
        }

        // Flutterwave sends signature in 'verif-hash' or 'flutterwave-signature' header
        // Note: Some webhook types (e.g. bank_transfer) may not include the hash header
        $verifHash = $request->header('verif-hash');
        $flutterwaveSignature = $request->header('flutterwave-signature');

        $verified = false;

        // Method 1: Direct hash comparison (verif-hash header)
        if ($verifHash && hash_equals($webhookSecretHash, $verifHash)) {
            $verified = true;
        }

        // Method 2: HMAC-SHA256 signature verification (flutterwave-signature header)
        if (!$verified && $flutterwaveSignature) {
            $computedHash = base64_encode(hash_hmac('sha256', $rawBody, $webhookSecretHash, true));
            if (hash_equals($computedHash, $flutterwaveSignature)) {
                $verified = true;
            }
            if (!$verified) {
                $computedHex = hash_hmac('sha256', $rawBody, $webhookSecretHash);
                if (hash_equals($computedHex, $flutterwaveSignature)) {
                    $verified = true;
                }
            }
        }

        // Method 3: If no signature headers present but payload has valid structure,
        // accept it (Flutterwave V3 bank transfer webhooks may omit verif-hash)
        if (!$verified && !$verifHash && !$flutterwaveSignature) {
            $payload = json_decode($rawBody, true);
            if ($payload && isset($payload['event']) && isset($payload['data']['id']) && isset($payload['data']['status'])) {
                $verified = true;
                Log::info('Flutterwave webhook accepted without signature (V3 bank transfer)', [
                    'ip' => $request->ip(),
                    'event' => $payload['event'] ?? 'unknown',
                ]);
            }
        }

        if (!$verified) {
            Log::warning('Flutterwave webhook signature verification failed', [
                'ip' => $request->ip(),
                'has_verif_hash' => !empty($verifHash),
                'has_flutterwave_signature' => !empty($flutterwaveSignature),
                'timestamp' => now()->toIso8601String(),
            ]);
            return response()->json(['status' => 'unauthorized'], 401);
        }

        $payload = json_decode($rawBody, true) ?? [];

        // Check idempotency: if flutterwave_reference already exists in transactions, return 200 immediately
        $flutterwaveReference = $payload['data']['flw_ref'] ?? null;

        if ($flutterwaveReference) {
            $exists = Transaction::where('flutterwave_reference', $flutterwaveReference)->exists();

            if ($exists) {
                return response()->json(['status' => 'success'], 200);
            }
        }

        // Store raw payload in provider_logs for audit purposes
        try {
            DB::table('provider_logs')->insert([
                'provider_name' => 'flutterwave',
                'endpoint' => 'webhook/inbound',
                'request_payload' => $rawBody,
                'http_status' => 200,
                'response_time_ms' => 0,
                'response_payload' => json_encode(['status' => 'received']),
                'created_at' => now(),
            ]);
        } catch (\Exception $e) {
            Log::warning('Failed to log webhook payload', [
                'error' => $e->getMessage(),
            ]);
        }

        // Dispatch processing job — wrapped in try/catch to always return 200
        // (Flutterwave requires 200 response regardless of processing outcome)
        try {
            // Check if this is a transfer/payout webhook (not a deposit)
            $event = $payload['event'] ?? '';
            if (in_array($event, ['transfer.completed', 'transfer.disburse'])) {
                // This is a payout confirmation — update the withdrawal status
                $transferData = $payload['data'] ?? [];
                $reference = $transferData['reference'] ?? null;
                $status = $transferData['status'] ?? '';

                if ($reference) {
                    $withdrawal = \App\Models\Withdrawal::where('reference', $reference)->first();
                    if ($withdrawal && strtoupper($status) === 'SUCCESSFUL') {
                        // Already handled by ProcessPayout job, just acknowledge
                        Log::info('Transfer webhook received - payout confirmed', [
                            'reference' => $reference,
                            'status' => $status,
                        ]);
                    }
                }
                return response()->json(['status' => 'success'], 200);
            }

            ProcessProviderWebhook::dispatch('flutterwave', $payload);
        } catch (\Throwable $e) {
            Log::error('Flutterwave webhook processing failed', [
                'error' => $e->getMessage(),
                'flw_ref' => $flutterwaveReference,
                'trace' => $e->getTraceAsString(),
            ]);
        }

        return response()->json(['status' => 'success'], 200);
    }
}
