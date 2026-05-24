<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureKycIsApproved
{
    /**
     * Redirect merchants without approved KYC to the KYC submission page.
     * Allows access to KYC routes, settings, logout, and dashboard (for status display).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $merchant = auth()->guard('merchant')->user();

        if ($merchant && $merchant->kyc_status !== 'approved') {
            // Routes accessible without KYC approval
            $allowedRoutes = [
                'merchant.kyc.create',
                'merchant.kyc.store',
                'merchant.logout',
                'merchant.settings',
                'merchant.settings.profile',
                'merchant.settings.password',
                'merchant.dashboard',
            ];

            if (!in_array($request->route()->getName(), $allowedRoutes)) {
                if ($merchant->kyc_status === 'submitted') {
                    // KYC submitted but not yet approved - show dashboard with pending message
                    return redirect()->route('merchant.dashboard');
                }
                // KYC not submitted - redirect to KYC form
                return redirect()->route('merchant.kyc.create');
            }
        }

        return $next($request);
    }
}
