<?php

namespace App\Http\Middleware;

use App\Traits\ApiResponse;
use Closure;
use Illuminate\Http\Request;

class VerifyMerchant
{
    use ApiResponse;

    public function handle(Request $request, Closure $next)
    {
        $merchant = $request->get('merchant') ?? auth('sanctum')->user();

        if (!$merchant) {
            return $this->error('Unauthorized', null, 401);
        }

        if (!$merchant->isActive()) {
            return $this->error('Merchant account is not active', null, 403);
        }

        return $next($request);
    }
}
