<?php

namespace App\Services;

use App\Models\ApiKey;
use App\Models\AuditLog;
use App\Models\Merchant;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

class ApiKeyService
{
    /**
     * Generate a new API key and secret for the merchant.
     *
     * Deactivates ALL previous active keys for the merchant,
     * generates a prefixed key and a separate secret,
     * stores the encrypted secret, updates the merchant record,
     * and logs the event in the audit trail.
     *
     * @param Merchant $merchant
     * @param string $type "test" or "live"
     * @return array{key: ApiKey, api_key: string, secret_key: string}
     *
     * @throws \RuntimeException If merchant status is not active
     */
    public function generate(Merchant $merchant, string $type): array
    {
        if (!$merchant->isActive()) {
            throw new \RuntimeException('API keys can only be generated for active merchants.');
        }

        // Deactivate ALL previous active keys for this merchant
        ApiKey::where('merchant_id', $merchant->id)
            ->where('is_active', true)
            ->update(['is_active' => false]);

        // Generate the new key and secret
        $prefix = $type === 'test' ? 'gw_test_' : 'gw_live_';
        $apiKey = $prefix . Str::random(32);
        $secretKey = 'gw_secret_' . Str::random(40);

        // Store the secret encrypted
        $encryptedSecret = Crypt::encryptString($secretKey);

        // Create the API key record with encrypted secret
        $apiKeyRecord = ApiKey::create([
            'merchant_id' => $merchant->id,
            'key' => $apiKey,
            'secret' => $encryptedSecret,
            'is_active' => true,
        ]);

        // Update merchant's api_key and secret_key columns for live keys
        if ($type === 'live') {
            $merchant->update([
                'api_key' => $apiKey,
                'secret_key' => Crypt::encryptString($secretKey),
            ]);
        }

        // Log the regeneration event in audit trail
        AuditLog::create([
            'auditable_type' => get_class($merchant),
            'auditable_id' => $merchant->id,
            'user_type' => get_class($merchant),
            'user_id' => $merchant->id,
            'action' => 'api_key_generated',
            'new_values' => [
                'merchant_id' => $merchant->id,
                'action' => 'api_key_generated',
                'type' => $type,
                'api_key_id' => $apiKeyRecord->id,
                'timestamp' => now()->toISOString(),
            ],
        ]);

        // Send API key generated notification email (queued, non-blocking)
        try {
            \App\Jobs\SendEmailNotification::dispatch(
                $merchant->business_email,
                'api-key-generated',
                [
                    'merchant_name' => $merchant->business_name,
                    'key_type' => $type,
                    'masked_key' => substr($apiKey, 0, 12) . '***',
                    'dashboard_url' => url('/merchant/dashboard'),
                ],
                $merchant->business_name
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Failed to dispatch api-key-generated email', [
                'merchant_id' => $merchant->id,
                'error' => $e->getMessage(),
            ]);
        }

        return [
            'key' => $apiKeyRecord,
            'api_key' => $apiKey,
            'secret_key' => $secretKey,
            // Keep backward compatibility
            'plain_secret' => $secretKey,
        ];
    }

    /**
     * Revoke an API key by setting is_active to false.
     *
     * @param ApiKey $key
     * @return void
     */
    public function revoke(ApiKey $key): void
    {
        $key->update(['is_active' => false]);
    }

    /**
     * Regenerate an API key.
     *
     * Deactivates ALL previous active keys for the merchant and generates
     * a new key/secret pair. Logs the regeneration event in the audit trail.
     *
     * @param ApiKey $key
     * @return array{key: ApiKey, api_key: string, secret_key: string}
     */
    public function regenerate(ApiKey $key): array
    {
        // Determine type from the key prefix
        $type = str_starts_with($key->key, 'gw_test_') ? 'test' : 'live';

        // Generate a new key (this deactivates ALL previous keys and logs the event)
        return $this->generate($key->merchant, $type);
    }
}
