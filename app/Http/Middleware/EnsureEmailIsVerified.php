<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmailIsVerified
{
    /**
     * Redirect unverified merchants to the email verification notice page.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $merchant = auth()->guard('merchant')->user();

        if ($merchant && !$merchant->email_verified_at) {
            return redirect()->route('merchant.email.verify.notice');
        }

        return $next($request);
    }
}
