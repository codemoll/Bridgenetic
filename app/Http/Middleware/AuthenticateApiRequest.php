<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use App\Traits\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Contracts\Encryption\DecryptException;

class AuthenticateApiRequest
{
    use ApiResponse;

    /**
     * Authenticate the request using either:
     * 1. Sanctum Bearer token (Authorization: Bearer {sanctum_token})
     * 2. API Key + HMAC Signature (X-Api-Key + X-Signature headers)
     */
    public function handle(Request $request, Closure $next)
    {
        // Try Sanctum Bearer token first
        if ($this->attemptSanctum($request)) {
            return $next($request);
        }

        // Try API Key + Signature
        if ($this->attemptApiKey($request)) {
            return $next($request);
        }

        return $this->error('Unauthenticated.', null, 401);
    }

    private function attemptSanctum(Request $request): bool
    {
        $bearer = $request->bearerToken();
        if (!$bearer) {
            return false;
        }

        // Check if it looks like a Sanctum token (contains |)
        // API keys start with gw_live_ or gw_test_ so we can distinguish
        if (str_starts_with($bearer, 'gw_')) {
            return false;
        }

        $user = Auth::guard('sanctum')->user();
        if ($user) {
            $request->merge(['merchant' => $user]);
            return true;
        }

        return false;
    }

    private function attemptApiKey(Request $request): bool
    {
        $apiKeyHeader = $request->header('X-Api-Key');
        if (!$apiKeyHeader) {
            return false;
        }

        $key = ApiKey::where('key', $apiKeyHeader)->first();

        if (!$key || !$key->is_active) {
            return false;
        }

        $merchant = $key->merchant;
        if (!$merchant) {
            return false;
        }

        // Verify HMAC signature
        $signature = $request->header('X-Signature');
        if (!$signature) {
            return false;
        }

        $apiSecret = $this->getMerchantSecret($merchant);
        if (!$apiSecret) {
            return false;
        }

        $requestBody = $request->getContent();
        $computedSignature = hash_hmac('sha256', $requestBody, $apiSecret);

        if (!hash_equals($computedSignature, $signature)) {
            return false;
        }

        // IP whitelist check
        $ipWhitelist = $merchant->ip_whitelist;
        if (!empty($ipWhitelist)) {
            $whitelistedIps = is_array($ipWhitelist) ? $ipWhitelist : json_decode($ipWhitelist, true);
            if (is_array($whitelistedIps) && count($whitelistedIps) > 0) {
                if (!in_array($request->ip(), $whitelistedIps)) {
                    return false;
                }
            }
        }

        $key->update(['last_used_at' => now()]);
        $request->merge(['merchant' => $merchant, 'api_key_id' => $key->id]);

        return true;
    }

    private function getMerchantSecret($merchant): ?string
    {
        $secret = $merchant->secret_key;
        if (!$secret) {
            return null;
        }

        try {
            return Crypt::decryptString($secret);
        } catch (DecryptException $e) {
            return $secret;
        }
    }
}
