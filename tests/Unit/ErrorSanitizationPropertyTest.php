<?php

namespace Tests\Unit;

use App\Exceptions\Handler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Property 3: Error message sanitization
 *
 * For any error message string, the exception handler's sanitizeProviderDetails method
 * SHALL replace occurrences of strowallet, fossapay, paystack, safehaven, and onepipe
 * (case-insensitive) with a generic term, while preserving the string flutterwave unchanged.
 *
 * **Validates: Requirements 2.7**
 */
class ErrorSanitizationPropertyTest extends TestCase
{
    use RefreshDatabase;

    private array $sanitizedProviders = ['strowallet', 'fossapay', 'paystack', 'safehaven', 'onepipe'];

    /**
     * Invoke the private sanitizeProviderDetails method via reflection.
     */
    private function callSanitizeProviderDetails(string $message): string
    {
        $handler = app(Handler::class);
        $reflection = new \ReflectionClass($handler);
        $method = $reflection->getMethod('sanitizeProviderDetails');
        $method->setAccessible(true);

        return $method->invoke($handler, $message);
    }

    /**
     * Property test: random error messages containing provider names are sanitized correctly.
     * Generates 100+ random error messages and verifies sanitization behavior.
     *
     * **Validates: Requirements 2.7**
     */
    public function test_random_error_messages_with_provider_names_are_sanitized(): void
    {
        $testedCount = 0;

        for ($i = 0; $i < 110; $i++) {
            $providerName = $this->sanitizedProviders[$i % count($this->sanitizedProviders)];
            $errorMessage = $this->generateRandomErrorMessage($providerName, $i);

            $sanitized = $this->callSanitizeProviderDetails($errorMessage);

            // The provider name should be replaced (case-insensitive)
            $this->assertStringNotContainsStringIgnoringCase(
                $providerName,
                $sanitized,
                "Provider name '{$providerName}' should be sanitized from error message. Input: '{$errorMessage}', Got: '{$sanitized}'"
            );

            $testedCount++;
        }

        $this->assertGreaterThanOrEqual(100, $testedCount, 'Should test at least 100 error messages');
    }

    /**
     * Property test: flutterwave is never sanitized from error messages.
     *
     * **Validates: Requirements 2.7**
     */
    public function test_flutterwave_is_preserved_in_error_messages(): void
    {
        $flutterwaveMessages = [
            'Provider [flutterwave] encountered an error',
            'flutterwave API timeout',
            'Connection to flutterwave failed',
            'Flutterwave returned invalid response',
            'FLUTTERWAVE service unavailable',
            'Error from flutterwave: rate limit exceeded',
            'flutterwave webhook verification failed',
            'Transfer via flutterwave was rejected',
            'flutterwave: insufficient funds',
            'flutterwave account resolution failed',
        ];

        foreach ($flutterwaveMessages as $message) {
            $sanitized = $this->callSanitizeProviderDetails($message);

            $this->assertStringContainsStringIgnoringCase(
                'flutterwave',
                $sanitized,
                "The string 'flutterwave' should be preserved in error messages. Input: '{$message}', Got: '{$sanitized}'"
            );
        }
    }

    /**
     * Property test: case variations of provider names are all sanitized.
     *
     * **Validates: Requirements 2.7**
     */
    public function test_case_variations_of_provider_names_are_sanitized(): void
    {
        $testedCount = 0;

        foreach ($this->sanitizedProviders as $provider) {
            $caseVariations = [
                strtoupper($provider),
                ucfirst($provider),
                strtolower($provider),
                strtoupper(substr($provider, 0, 2)) . substr($provider, 2),
                strtoupper(substr($provider, 0, 1)) . strtolower(substr($provider, 1)),
            ];

            foreach ($caseVariations as $variation) {
                $message = "Error from {$variation}: connection timeout";
                $sanitized = $this->callSanitizeProviderDetails($message);

                $this->assertStringNotContainsStringIgnoringCase(
                    $provider,
                    $sanitized,
                    "Case variation '{$variation}' should be sanitized. Input: '{$message}', Got: '{$sanitized}'"
                );

                // The replacement should be 'provider'
                $this->assertStringContainsString(
                    'provider',
                    $sanitized,
                    "Sanitized message should contain 'provider' as replacement. Got: '{$sanitized}'"
                );

                $testedCount++;
            }
        }

        $this->assertGreaterThanOrEqual(20, $testedCount, 'Should test at least 20 case variations');
    }

    /**
     * Test messages containing both sanitized providers and flutterwave.
     *
     * **Validates: Requirements 2.7**
     */
    public function test_mixed_provider_messages_sanitize_correctly(): void
    {
        $mixedMessages = [
            'Fallback from strowallet to flutterwave failed',
            'paystack unavailable, using flutterwave instead',
            'fossapay and flutterwave both returned errors',
            'safehaven timeout, onepipe timeout, flutterwave success',
            'Tried strowallet, paystack, fossapay - only flutterwave works',
        ];

        foreach ($mixedMessages as $message) {
            $sanitized = $this->callSanitizeProviderDetails($message);

            // Flutterwave should be preserved
            $this->assertStringContainsStringIgnoringCase(
                'flutterwave',
                $sanitized,
                "Flutterwave should be preserved in: '{$message}'. Got: '{$sanitized}'"
            );

            // Other providers should be sanitized
            foreach ($this->sanitizedProviders as $provider) {
                if (stripos($message, $provider) !== false) {
                    $this->assertStringNotContainsStringIgnoringCase(
                        $provider,
                        $sanitized,
                        "Provider '{$provider}' should be sanitized from mixed message. Input: '{$message}', Got: '{$sanitized}'"
                    );
                }
            }
        }
    }

    /**
     * Test that messages without any provider names are unchanged.
     *
     * **Validates: Requirements 2.7**
     */
    public function test_messages_without_provider_names_are_unchanged(): void
    {
        $neutralMessages = [
            'Connection timeout after 30 seconds',
            'Invalid API key provided',
            'Rate limit exceeded',
            'Insufficient balance for withdrawal',
            'Account number not found',
            'Database connection failed',
            'Queue worker timeout',
        ];

        foreach ($neutralMessages as $message) {
            $sanitized = $this->callSanitizeProviderDetails($message);
            $this->assertEquals($message, $sanitized, "Neutral message should be unchanged");
        }
    }

    /**
     * Property test: multiple provider names in one message are all sanitized.
     *
     * **Validates: Requirements 2.7**
     */
    public function test_multiple_provider_names_in_one_message_all_sanitized(): void
    {
        $multiProviderMessages = [];

        // Generate messages with 2-5 provider names
        for ($i = 0; $i < 20; $i++) {
            $numProviders = ($i % 4) + 2;
            $selectedProviders = array_slice($this->sanitizedProviders, 0, $numProviders);
            $message = 'Tried providers: ' . implode(', ', $selectedProviders) . ' - all failed';
            $multiProviderMessages[] = ['message' => $message, 'providers' => $selectedProviders];
        }

        foreach ($multiProviderMessages as $item) {
            $sanitized = $this->callSanitizeProviderDetails($item['message']);

            foreach ($item['providers'] as $provider) {
                $this->assertStringNotContainsStringIgnoringCase(
                    $provider,
                    $sanitized,
                    "Provider '{$provider}' should be sanitized from multi-provider message. Got: '{$sanitized}'"
                );
            }
        }
    }

    /**
     * Generate a random error message containing a provider name.
     */
    private function generateRandomErrorMessage(string $providerName, int $seed): string
    {
        $templates = [
            "Provider [{$providerName}] is not available",
            "{$providerName} API returned error code 500",
            "Connection to {$providerName} timed out after 30 seconds",
            "Failed to create virtual account via {$providerName}",
            "{$providerName} webhook verification failed",
            "Transfer to {$providerName} was rejected",
            "Invalid response from {$providerName} endpoint",
            "{$providerName} service is currently unavailable",
            "Authentication failed for {$providerName} API",
            "Rate limit exceeded on {$providerName}",
            "{$providerName}: insufficient funds",
            "Error processing {$providerName} callback",
            "Timeout waiting for {$providerName} response",
            "{$providerName} returned HTTP 503",
            "Cannot reach {$providerName} servers",
            "Invalid credentials for {$providerName}",
            "{$providerName} account not found",
            "Duplicate reference sent to {$providerName}",
            "{$providerName} bank resolution failed",
            "Virtual account creation failed on {$providerName}",
            "{$providerName} transfer limit exceeded",
            "Webhook from {$providerName} has invalid signature",
        ];

        return $templates[$seed % count($templates)];
    }
}
