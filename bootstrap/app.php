<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Global web middleware - maintenance mode check
        $middleware->web(append: [
            \App\Http\Middleware\CheckMaintenanceMode::class,
        ]);

        $middleware->alias([
            'auth.api' => \App\Http\Middleware\AuthenticateApiRequest::class,
            'verify.api_key' => \App\Http\Middleware\VerifyApiKey::class,
            'verify.merchant' => \App\Http\Middleware\VerifyMerchant::class,
            'verify.signature' => \App\Http\Middleware\VerifySignature::class,
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            'log.api' => \App\Http\Middleware\LogApiRequest::class,
            'verified.email' => \App\Http\Middleware\EnsureEmailIsVerified::class,
            'verified.kyc' => \App\Http\Middleware\EnsureKycIsApproved::class,
        ]);

        // API rate limit (per-merchant configurable, reads from DB via RateLimiter 'api' definition)
        $middleware->throttleApi('api');

        // Redirect unauthenticated users to the correct login page based on guard
        $middleware->redirectGuestsTo(function ($request) {
            if ($request->is('brid/*') || $request->is('brid')) {
                return route('admin.login');
            }
            return route('login');
        });

        // Redirect authenticated users away from guest-only pages (login/register)
        $middleware->redirectUsersTo(function ($request) {
            if (\Illuminate\Support\Facades\Auth::guard('admin')->check()) {
                return route('admin.dashboard');
            }
            if (\Illuminate\Support\Facades\Auth::guard('merchant')->check()) {
                $merchant = \Illuminate\Support\Facades\Auth::guard('merchant')->user();
                // If email not verified, send to verification page
                if (!$merchant->email_verified_at) {
                    return route('merchant.email.verify.notice');
                }
                return route('merchant.dashboard');
            }
            return '/';
        });
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->renderable(function (\InvalidArgumentException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => false,
                    'message' => $e->getMessage(),
                ], 400);
            }
        });
    })->create();
