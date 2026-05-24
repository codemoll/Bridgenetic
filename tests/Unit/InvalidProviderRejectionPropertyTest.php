<?php

namespace Tests\Unit;

use App\Services\ProviderManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Property 1: Invalid provider rejection
 *
 * For any string that is not 'flutterwave', when passed to ProviderManager::provider(),
 * the system SHALL throw an InvalidArgumentException indicating the provider is not available.
 *
 * **Validates: Requirements 1.7, 5.3**
 */
class InvalidProviderRejectionPropertyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Known removed provider names that must be rejected.
     */
    private array $knownRemovedProviders = [
        'strowallet',
        'paystack',
        'fossapay',
        'safehaven',
        'onepipe',
    ];

    /**
     * Test that all known removed provider names throw InvalidArgumentException.
     *
     * **Validates: Requirements 1.7, 5.3**
     */
    public function test_known_removed_providers_throw_invalid_argument_exception(): void
    {
        $manager = new ProviderManager();

        foreach ($this->knownRemovedProviders as $providerName) {
            try {
                $manager->provider($providerName);
                $this->fail("Expected InvalidArgumentException for provider '{$providerName}' but none was thrown.");
            } catch (\InvalidArgumentException $e) {
                $this->assertStringContainsString($providerName, $e->getMessage());
                $this->assertStringContainsString('is not available', $e->getMessage());
            }
        }
    }

    /**
     * Property test: any random string not equal to 'flutterwave' throws InvalidArgumentException.
     * Generates 100+ random strings and verifies each one is rejected.
     *
     * **Validates: Requirements 1.7, 5.3**
     */
    public function test_random_non_flutterwave_strings_throw_invalid_argument_exception(): void
    {
        $manager = new ProviderManager();
        $testedCount = 0;

        // Generate 110 random strings that are not 'flutterwave'
        for ($i = 0; $i < 110; $i++) {
            $randomString = $this->generateRandomProviderName($i);

            // Ensure we never accidentally generate 'flutterwave'
            if ($randomString === 'flutterwave') {
                $randomString = 'not_flutterwave_' . $i;
            }

            try {
                $manager->provider($randomString);
                $this->fail("Expected InvalidArgumentException for provider '{$randomString}' but none was thrown.");
            } catch (\InvalidArgumentException $e) {
                $this->assertStringContainsString($randomString, $e->getMessage());
                $this->assertStringContainsString('is not available', $e->getMessage());
                $testedCount++;
            }
        }

        $this->assertGreaterThanOrEqual(100, $testedCount, 'Should test at least 100 random provider names');
    }

    /**
     * Test that 'flutterwave' is the only accepted provider (positive case).
     *
     * **Validates: Requirements 1.7, 5.3**
     */
    public function test_flutterwave_does_not_throw_exception(): void
    {
        $manager = new ProviderManager();

        // This should NOT throw an exception
        $provider = $manager->provider('flutterwave');
        $this->assertEquals('flutterwave', $provider->name());
    }

    /**
     * Test edge cases: empty string, whitespace, case variations.
     *
     * **Validates: Requirements 1.7, 5.3**
     */
    public function test_edge_case_strings_throw_invalid_argument_exception(): void
    {
        $manager = new ProviderManager();

        $edgeCases = [
            '',
            ' ',
            'Flutterwave',   // wrong case
            'FLUTTERWAVE',   // uppercase
            'flutter_wave',  // underscore
            'flutter-wave',  // hyphen
            'flutterwave ',  // trailing space
            ' flutterwave',  // leading space
            'null',
            'undefined',
            '0',
            'false',
            'true',
            'provider',
            'default',
        ];

        foreach ($edgeCases as $edgeCase) {
            try {
                $manager->provider($edgeCase);
                $this->fail("Expected InvalidArgumentException for provider '{$edgeCase}' but none was thrown.");
            } catch (\InvalidArgumentException $e) {
                $this->assertStringContainsString('is not available', $e->getMessage());
            }
        }
    }

    /**
     * Generate a random provider name string for property testing.
     */
    private function generateRandomProviderName(int $seed): string
    {
        $strategies = [
            // Random alphabetic strings
            fn() => substr(str_shuffle('abcdefghijklmnopqrstuvwxyz'), 0, rand(3, 15)),
            // Random alphanumeric strings
            fn() => substr(str_shuffle('abcdefghijklmnopqrstuvwxyz0123456789'), 0, rand(3, 20)),
            // Strings with underscores
            fn() => substr(str_shuffle('abcdefghijklmnopqrstuvwxyz'), 0, rand(2, 8)) . '_' . substr(str_shuffle('abcdefghijklmnopqrstuvwxyz'), 0, rand(2, 8)),
            // Strings with hyphens
            fn() => substr(str_shuffle('abcdefghijklmnopqrstuvwxyz'), 0, rand(2, 8)) . '-' . substr(str_shuffle('abcdefghijklmnopqrstuvwxyz'), 0, rand(2, 8)),
            // Known provider-like names
            fn() => ['stripe', 'square', 'adyen', 'worldpay', 'braintree', 'razorpay', 'mpesa', 'interswitch', 'monnify', 'korapay'][rand(0, 9)],
        ];

        $strategy = $strategies[$seed % count($strategies)];
        return $strategy();
    }
}
