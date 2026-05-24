<?php

namespace App\Http\Middleware;

use App\Models\ApiLog;
use Closure;
use Illuminate\Http\Request;

class LogApiRequest
{
    public function handle(Request $request, Closure $next)
    {
        $startTime = microtime(true);
        $response = $next($request);
        $duration = round((microtime(true) - $startTime) * 1000);

        ApiLog::create([
            'merchant_id' => $request->get('merchant')?->id ?? auth('sanctum')->id(),
            'method' => $request->method(),
            'endpoint' => $request->path(),
            'request_headers' => collect($request->headers->all())->except(['authorization', 'cookie'])->toArray(),
            'request_body' => $request->except(['password', 'secret_key']),
            'response_body' => json_decode($response->getContent(), true),
            'response_code' => $response->getStatusCode(),
            'ip_address' => $request->ip(),
            'response_time_ms' => $duration,
        ]);

        return $response;
    }
}
