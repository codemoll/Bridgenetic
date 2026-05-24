<?php

namespace App\Providers;

use App\Models\SystemSetting;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(\App\Services\ProviderManager::class);
        $this->app->singleton(\App\Services\WalletService::class);
        $this->app->singleton(\App\Services\WebhookService::class);
        $this->app->singleton(\App\Services\FeeService::class);
    }

    public function boot(): void
    {
        Schema::defaultStringLength(191);

        // Configure per-merchant API rate limiting (configurable 10-1000 req/min, default 60)
        RateLimiter::for('api', function (Request $request) {
            $defaultLimit = 60;

            try {
                $defaultLimit = (int) SystemSetting::get('api_rate_limit', 60);
            } catch (\Exception $e) {
                // Database not available, use hardcoded default
            }

            // Determine the merchant (from Sanctum auth or API key middleware)
            $merchant = $request->user('sanctum') ?? $request->get('merchant');

            if ($merchant) {
                // Use per-merchant rate limit if configured, otherwise system default
                $merchantLimit = $merchant->rate_limit ?? $defaultLimit;
                // Clamp to valid range (10-1000)
                $merchantLimit = max(10, min(1000, (int) $merchantLimit));

                return Limit::perMinute($merchantLimit)
                    ->by('merchant:' . $merchant->id)
                    ->response(function (Request $request, array $headers) {
                        return response()->json([
                            'status' => false,
                            'message' => 'Too many requests. Please try again later.',
                            'error' => [
                                'code' => 'RATE_LIMIT_EXCEEDED',
                                'retry_after' => $headers['Retry-After'] ?? null,
                            ],
                        ], 429)->withHeaders($headers);
                    });
            }

            // For unauthenticated requests, identify by IP address
            $limit = max(10, min(1000, $defaultLimit));

            return Limit::perMinute($limit)
                ->by('ip:' . $request->ip())
                ->response(function (Request $request, array $headers) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Too many requests. Please try again later.',
                        'error' => [
                            'code' => 'RATE_LIMIT_EXCEEDED',
                            'retry_after' => $headers['Retry-After'] ?? null,
                        ],
                    ], 429)->withHeaders($headers);
                });
        });

        // Share site branding settings with all views
        View::composer('*', function ($view) {
            try {
                $view->with('siteLogo', SystemSetting::get('site_logo', '/logowhite.png'));
                $view->with('siteName', SystemSetting::get('site_name', 'Bridgenetic'));
                $view->with('contactEmail', SystemSetting::get('contact_email', ''));
                $view->with('supportPhone', SystemSetting::get('support_phone', ''));
            } catch (\Exception $e) {
                $view->with('siteLogo', '/logowhite.png');
                $view->with('siteName', 'Bridgenetic');
                $view->with('contactEmail', '');
                $view->with('supportPhone', '');
            }
        });

        // Apply session timeout from database setting
        try {
            $sessionTimeout = SystemSetting::get('session_timeout');
            if ($sessionTimeout) {
                config(['session.lifetime' => (int) $sessionTimeout]);
            }
        } catch (\Exception $e) {
            // Database not available
        }
    }
}
