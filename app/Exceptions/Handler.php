<?php

namespace App\Exceptions;

use App\Traits\ApiResponse;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    use ApiResponse;

    protected $dontFlash = ['current_password', 'password', 'password_confirmation'];

    public function register(): void
    {
        $this->renderable(function (\InvalidArgumentException $e, $request) {
            if ($request->expectsJson()) {
                // Sanitize provider-specific details from error messages
                $message = $this->sanitizeProviderDetails($e->getMessage());
                return $this->error($message, null, 400);
            }
        });

        $this->renderable(function (ValidationException $e, $request) {
            if ($request->expectsJson()) {
                return $this->error('Validation failed', $e->errors(), 422);
            }
        });

        $this->renderable(function (NotFoundHttpException $e, $request) {
            if ($request->expectsJson()) {
                return $this->error('Resource not found', null, 404);
            }
        });

        $this->renderable(function (AuthenticationException $e, $request) {
            if ($request->expectsJson()) {
                return $this->error('Unauthenticated', null, 401);
            }
        });
    }

    /**
     * Sanitize error messages to remove provider-specific details.
     * Ensures merchant-facing responses never expose legacy provider names or error codes.
     * Flutterwave is the platform's active provider and is NOT sanitized.
     */
    private function sanitizeProviderDetails(string $message): string
    {
        $providerNames = ['strowallet', 'fossapay', 'paystack', 'safehaven', 'onepipe'];

        $sanitized = $message;
        foreach ($providerNames as $provider) {
            $sanitized = str_ireplace($provider, 'provider', $sanitized);
        }

        return $sanitized;
    }
}
