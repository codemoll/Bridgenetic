<?php

namespace Tests\Unit;

use App\Services\ProviderManager;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ProviderManagerErrorHandlingTest extends TestCase
{
    public function test_provider_throws_invalid_argument_exception_for_fossapay(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Provider [fossapay] is not available');

        $manager = new ProviderManager();
        $manager->provider('fossapay');
    }

    public function test_provider_throws_invalid_argument_exception_for_strowallet(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Provider [strowallet] is not available');

        $manager = new ProviderManager();
        $manager->provider('strowallet');
    }

    public function test_provider_throws_invalid_argument_exception_for_paystack(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Provider [paystack] is not available');

        $manager = new ProviderManager();
        $manager->provider('paystack');
    }

    public function test_provider_throws_invalid_argument_exception_for_safehaven(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Provider [safehaven] is not available');

        $manager = new ProviderManager();
        $manager->provider('safehaven');
    }

    public function test_provider_throws_invalid_argument_exception_for_onepipe(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Provider [onepipe] is not available');

        $manager = new ProviderManager();
        $manager->provider('onepipe');
    }

    public function test_provider_throws_invalid_argument_exception_for_arbitrary_string(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Provider [nonexistent] is not available');

        $manager = new ProviderManager();
        $manager->provider('nonexistent');
    }

    public function test_exception_handler_returns_structured_json_for_invalid_argument_exception(): void
    {
        // Register a temporary test route that throws InvalidArgumentException
        Route::get('/test/provider-error', function () {
            throw new \InvalidArgumentException('Provider [fossapay] is not available');
        });

        $response = $this->getJson('/test/provider-error');

        $response->assertStatus(400);
        $response->assertJson([
            'status' => false,
            'message' => 'Provider [fossapay] is not available',
        ]);
    }

    public function test_exception_handler_returns_structured_json_for_any_unavailable_provider(): void
    {
        // Register a temporary test route that throws InvalidArgumentException
        Route::get('/test/provider-error-custom', function () {
            throw new \InvalidArgumentException('Provider [some_removed_provider] is not available');
        });

        $response = $this->getJson('/test/provider-error-custom');

        $response->assertStatus(400);
        $response->assertJson([
            'status' => false,
            'message' => 'Provider [some_removed_provider] is not available',
        ]);
    }

    public function test_exception_handler_does_not_catch_non_json_requests(): void
    {
        // For non-JSON requests, the exception should not be caught by our handler
        Route::get('/test/provider-error-html', function () {
            throw new \InvalidArgumentException('Provider [fossapay] is not available');
        });

        $response = $this->get('/test/provider-error-html');

        // Should return 500 (default error page) since we only handle JSON requests
        $response->assertStatus(500);
    }
}
