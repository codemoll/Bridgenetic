<?php

namespace App\Http\Middleware;

use App\Traits\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Contracts\Encryption\DecryptException;

class VerifySignature
{
    use ApiResponse;

    public function handle(Request $request, Closure $next)
    {
        $signature = $request->header('X-Signature');

        if (!$signature) {
            return $this->error('Request signature is required', null, 401);
        }

        $merchant = $request->get('merchant');

        if (!$merchant) {
            return $this->error('Merchant context not available for signature verification', null, 401);
        }

        // Get the merchant's API secret for HMAC computation
        $apiSecret = $this->getMerchantSecret($merchant);

        if (!$apiSecret) {
            return $this->error('Merchant API secret not configured', null, 401);
        }

        // Compute HMAC-SHA256 of the request body using the merchant's API secret
        $requestBody = $request->getContent();
        $computedSignature = hash_hmac('sha256', $requestBody, $apiSecret);

        // Constant-time comparison to prevent timing attacks
        if (!hash_equals($computedSignature, $signature)) {
            return $this->error('Invalid request signature', null, 401);
        }

        return $next($request);
    }

    /**
     * Get the merchant's API secret, attempting decryption if encrypted.
     */
    private function getMerchantSecret($merchant): ?string
    {
        $secret = $merchant->secret_key;

        if (!$secret) {
            return null;
        }

        // Try to decrypt the secret (it may be stored encrypted)
        try {
            return Crypt::decryptString($secret);
        } catch (DecryptException $e) {
            // If decryption fails, the secret is stored in plain text (legacy)
            return $secret;
        }
    }
}
