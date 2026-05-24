<?php

namespace App\Services\Providers;

use App\Contracts\PaymentProviderInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FlutterwaveProvider implements PaymentProviderInterface
{
    private string $baseUrl;
    private string $secretKey;
    private string $webhookSecretHash;

    public function __construct(
        ?string $baseUrl = null,
        ?string $secretKey = null,
        ?string $webhookSecretHash = null
    ) {
        $this->baseUrl = $baseUrl ?: config('flutterwave.base_url', 'https://api.flutterwave.com');
        $this->secretKey = $secretKey ?: config('flutterwave.secret_key', '');
        $this->webhookSecretHash = $webhookSecretHash ?: config('flutterwave.webhook_secret_hash', '');
    }

    public function name(): string
    {
        return 'flutterwave';
    }

    public function createVirtualAccount(array $data): array
    {
        $payload = [
            'email' => $data['email'] ?? '',
            'is_permanent' => true,
            'bvn' => $data['bvn'] ?? '',
            'tx_ref' => $data['tx_ref'] ?? $data['reference'] ?? 'va_' . uniqid(),
            'narration' => $data['account_name'] ?? $data['narration'] ?? '',
            'firstname' => $data['first_name'] ?? $data['firstname'] ?? '',
            'lastname' => $data['last_name'] ?? $data['lastname'] ?? '',
            'phonenumber' => $data['phone'] ?? $data['phonenumber'] ?? '',
        ];

        $response = $this->post('/v3/virtual-account-numbers', $payload);

        if (!$response['success']) {
            return $response;
        }

        $responseData = $response['data'];

        return [
            'success' => true,
            'data' => [
                'account_number' => $responseData['account_number'] ?? null,
                'account_name' => $payload['narration'],
                'bank_name' => $responseData['bank_name'] ?? 'Flutterwave',
                'reference' => $responseData['flw_ref'] ?? $responseData['order_ref'] ?? $payload['tx_ref'],
                'provider_payload' => $responseData,
            ],
            'message' => 'Virtual account created successfully',
        ];
    }

    public function verifyTransaction(array $data): array
    {
        $transactionId = $data['id'] ?? $data['transaction_id'] ?? null;
        $txRef = $data['tx_ref'] ?? null;

        if (!$transactionId && !$txRef) {
            return ['success' => false, 'message' => 'Transaction ID or tx_ref is required for verification', 'data' => []];
        }

        // Try verify by ID first
        $response = null;
        if ($transactionId) {
            $response = $this->get("/v3/transactions/{$transactionId}/verify");
        }

        // If ID verification fails, try by tx_ref
        if ((!$response || !$response['success']) && $txRef) {
            $response = $this->get("/v3/transactions/verify_by_reference?tx_ref={$txRef}");
        }

        if (!$response || !$response['success']) {
            return $response ?? ['success' => false, 'message' => 'Verification failed', 'data' => []];
        }

        $responseData = $response['data'];

        return [
            'success' => true,
            'data' => [
                'id' => $responseData['id'] ?? $transactionId,
                'tx_ref' => $responseData['tx_ref'] ?? $txRef,
                'flw_ref' => $responseData['flw_ref'] ?? null,
                'amount' => $responseData['amount'] ?? 0,
                'currency' => $responseData['currency'] ?? 'NGN',
                'status' => $responseData['status'] ?? 'unknown',
                'payment_type' => $responseData['payment_type'] ?? null,
                'created_at' => $responseData['created_at'] ?? null,
                'raw' => $responseData,
            ],
            'message' => 'Transaction verified successfully',
        ];
    }

    public function initiateTransfer(array $data): array
    {
        $payload = [
            'account_bank' => $data['bank_code'] ?? $data['account_bank'] ?? '',
            'account_number' => $data['account_number'] ?? '',
            'amount' => $data['amount'] ?? 0,
            'currency' => $data['currency'] ?? 'NGN',
            'narration' => $data['narration'] ?? $data['remarks'] ?? 'Transfer',
            'reference' => $data['reference'] ?? 'tf_' . uniqid(),
            'debit_currency' => $data['debit_currency'] ?? 'NGN',
        ];

        if (isset($data['beneficiary_name'])) {
            $payload['beneficiary_name'] = $data['beneficiary_name'];
        }

        $response = $this->post('/v3/transfers', $payload);

        if (!$response['success']) {
            return $response;
        }

        $responseData = $response['data'];

        return [
            'success' => true,
            'data' => [
                'id' => $responseData['id'] ?? null,
                'reference' => $responseData['reference'] ?? $payload['reference'],
                'status' => $responseData['status'] ?? 'pending',
                'amount' => $responseData['amount'] ?? $payload['amount'],
                'currency' => $responseData['currency'] ?? $payload['currency'],
                'raw' => $responseData,
            ],
            'message' => $responseData['complete_message'] ?? 'Transfer initiated',
        ];
    }

    public function resolveBankAccount(string $accountNumber, string $bankCode): array
    {
        $payload = [
            'account_number' => $accountNumber,
            'account_bank' => $bankCode,
        ];

        $response = $this->post('/v3/accounts/resolve', $payload);

        if (!$response['success']) {
            return $response;
        }

        $responseData = $response['data'];

        return [
            'success' => true,
            'data' => [
                'account_number' => $responseData['account_number'] ?? $accountNumber,
                'account_name' => $responseData['account_name'] ?? '',
                'bank_code' => $bankCode,
            ],
            'message' => 'Account resolved successfully',
        ];
    }

    public function getBanks(?string $country = 'NG'): array
    {
        $response = $this->get("/v3/banks/{$country}");

        if (!$response['success']) {
            return $response;
        }

        return [
            'success' => true,
            'data' => $response['data'] ?? [],
            'message' => 'Banks retrieved successfully',
        ];
    }

    public function verifyWebhook(array $payload, ?string $signature = null): bool
    {
        if (!$signature || !$this->webhookSecretHash) {
            return false;
        }

        // The payload should contain a '_raw_body' key with the raw request body string
        // for HMAC-SHA512 verification. If not available, fall back to JSON encoding the payload.
        $rawBody = $payload['_raw_body'] ?? json_encode($payload);

        $computedHash = hash_hmac('sha512', $rawBody, $this->webhookSecretHash);

        return hash_equals($computedHash, $signature);
    }

    public function parseWebhookPayload(array $raw): array
    {
        $data = $raw['data'] ?? $raw;

        return [
            'session_id' => $data['tx_ref'] ?? $data['id'] ?? null,
            'account_number' => $data['customer']['phone_number'] ?? null,
            'amount' => (string) ($data['amount'] ?? '0'),
            'currency' => $data['currency'] ?? 'NGN',
            'source_account_name' => $data['customer']['name'] ?? null,
            'source_bank_name' => null,
            'remarks' => $data['narration'] ?? null,
            'provider_transaction_id' => (string) ($data['id'] ?? ''),
            'flutterwave_reference' => $data['flw_ref'] ?? null,
            'tx_ref' => $data['tx_ref'] ?? null,
            'status' => $data['status'] ?? null,
            'raw' => $raw,
        ];
    }

    public function isAvailable(): bool
    {
        return !empty($this->secretKey) && strlen($this->secretKey) > 5;
    }

    /**
     * Make a POST request to the Flutterwave API.
     */
    private function post(string $endpoint, array $data): array
    {
        $startTime = microtime(true);
        $url = rtrim($this->baseUrl, '/') . '/' . ltrim($endpoint, '/');

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->secretKey,
                'Content-Type' => 'application/json',
            ])->timeout(30)->post($url, $data);

            $body = $response->json() ?? [];
            $responseTime = (int) ((microtime(true) - $startTime) * 1000);

            $this->logApiCall($endpoint, $data, $response->status(), $responseTime, $body);

            if (!$response->successful() || ($body['status'] ?? '') === 'error') {
                return [
                    'success' => false,
                    'message' => $body['message'] ?? 'Request failed',
                    'data' => $body['data'] ?? [],
                ];
            }

            return [
                'success' => true,
                'data' => $body['data'] ?? $body,
                'message' => $body['message'] ?? 'Success',
            ];
        } catch (\Exception $e) {
            $responseTime = (int) ((microtime(true) - $startTime) * 1000);
            $this->logApiCall($endpoint, $data, 0, $responseTime, ['error' => $e->getMessage()]);

            Log::error('Flutterwave API Exception', [
                'endpoint' => $endpoint,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage(),
                'data' => [],
            ];
        }
    }

    /**
     * Make a GET request to the Flutterwave API.
     */
    private function get(string $endpoint, array $params = []): array
    {
        $startTime = microtime(true);
        $url = rtrim($this->baseUrl, '/') . '/' . ltrim($endpoint, '/');

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->secretKey,
            ])->timeout(30)->get($url, $params);

            $body = $response->json() ?? [];
            $responseTime = (int) ((microtime(true) - $startTime) * 1000);

            $this->logApiCall($endpoint, $params, $response->status(), $responseTime, $body);

            if (!$response->successful() || ($body['status'] ?? '') === 'error') {
                return [
                    'success' => false,
                    'message' => $body['message'] ?? 'Request failed',
                    'data' => $body['data'] ?? [],
                ];
            }

            return [
                'success' => true,
                'data' => $body['data'] ?? $body,
                'message' => $body['message'] ?? 'Success',
            ];
        } catch (\Exception $e) {
            $responseTime = (int) ((microtime(true) - $startTime) * 1000);
            $this->logApiCall($endpoint, $params, 0, $responseTime, ['error' => $e->getMessage()]);

            Log::error('Flutterwave API Exception', [
                'endpoint' => $endpoint,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage(),
                'data' => [],
            ];
        }
    }

    /**
     * Log API calls to provider_logs table for monitoring and debugging.
     * Excludes sensitive fields from the request payload.
     */
    private function logApiCall(string $endpoint, array $requestPayload, int $httpStatus, int $responseTimeMs, array $responsePayload): void
    {
        try {
            // Remove sensitive fields from request payload before logging
            $sanitizedPayload = $requestPayload;
            unset($sanitizedPayload['api_key'], $sanitizedPayload['secret_key'], $sanitizedPayload['webhook_secret']);

            DB::table('provider_logs')->insert([
                'provider_name' => 'flutterwave',
                'endpoint' => $endpoint,
                'request_payload' => json_encode($sanitizedPayload),
                'http_status' => $httpStatus,
                'response_time_ms' => $responseTimeMs,
                'response_payload' => json_encode($responsePayload),
                'created_at' => now(),
            ]);
        } catch (\Exception $e) {
            // Don't let logging failures break the main flow
            Log::warning('Failed to log Flutterwave API call', [
                'endpoint' => $endpoint,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
