<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use App\Traits\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Contracts\Encryption\DecryptException;

class VerifyApiKey
{
    use ApiResponse;

    public function handle(Request $request, Closure $next)
    {
        $apiKeyHeader = $request->header('X-Api-Key') ?? $request->header('Authorization');

        if (!$apiKeyHeader) {
            return $this->error('API key is required', null, 401);
        }

        $apiKeyValue = str_replace('Bearer ', '', $apiKeyHeader);

        $key = ApiKey::where('key', $apiKeyValue)->first();

        if (!$key) {
            return $this->error('Invalid API key', null, 401);
        }

        if (!$key->is_active) {
            return $this->error('API key is inactive', null, 401);
        }

        $merchant = $key->merchant;

        if (!$merchant) {
            return $this->error('Merchant not found for this API key', null, 401);
        }

        // IP whitelist check
        $ipWhitelist = $merchant->ip_whitelist;
        if (!empty($ipWhitelist)) {
            $whitelistedIps = is_array($ipWhitelist) ? $ipWhitelist : json_decode($ipWhitelist, true);

            if (is_array($whitelistedIps) && count($whitelistedIps) > 0) {
                $requestIp = $request->ip();

                if (!in_array($requestIp, $whitelistedIps)) {
                    return $this->error('Request from non-whitelisted IP address', null, 403);
                }
            }
        }

        $key->update(['last_used_at' => now()]);
        $request->merge(['merchant' => $merchant, 'api_key_id' => $key->id]);

        return $next($request);
    }
}
