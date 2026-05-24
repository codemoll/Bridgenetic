<?php

namespace App\Http\Middleware;

use App\Models\SystemSetting;
use Closure;
use Illuminate\Http\Request;

class CheckMaintenanceMode
{
    /**
     * Routes that should be accessible even during maintenance.
     */
    protected array $except = [
        'brid/*',
        'login',
        'logout',
        'admin-login',
        'admin-logout',
    ];

    /**
     * Handle an incoming request.
     * If maintenance_mode is enabled, show maintenance page for non-admin routes.
     */
    public function handle(Request $request, Closure $next)
    {
        // Skip check for excluded routes
        foreach ($this->except as $pattern) {
            if ($request->is($pattern)) {
                return $next($request);
            }
        }

        // Skip if admin is logged in (admins can always access)
        if (auth()->guard('admin')->check()) {
            return $next($request);
        }

        // Check maintenance mode from database
        try {
            $maintenanceMode = SystemSetting::get('maintenance_mode', '0');

            if ($maintenanceMode === '1') {
                $message = SystemSetting::get('maintenance_message', 'We are currently performing scheduled maintenance. Please check back soon.');
                $siteName = SystemSetting::get('site_name', config('app.name', 'Bridgenetic'));
                $siteLogo = SystemSetting::get('site_logo', '');

                return response()->view('maintenance', [
                    'message' => $message,
                    'siteName' => $siteName,
                    'siteLogo' => $siteLogo,
                ], 503);
            }
        } catch (\Exception $e) {
            // If database is unavailable, don't block access
        }

        return $next($request);
    }
}
