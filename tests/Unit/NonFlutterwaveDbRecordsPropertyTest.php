<?php

namespace Tests\Unit;

use App\Models\Provider;
use App\Services\ProviderManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Property 2: Non-flutterwave DB records are skipped
 *
 * For any active provider record in the database with a code value other than 'flutterwave',
 * the ProviderManager SHALL NOT instantiate a provider class for that record,
 * and the record SHALL NOT appear in availableProviders().
 *
 * **Validates: Requirements 1.8**
 */
class NonFlutterwaveDbRecordsPropertyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Property test: non-flutterwave active provider records never appear in availableProviders().
     * Seeds 100+ different non-flutterwave provider codes and verifies none are available.
     *
     * **Validates: Requirements 1.8**
     */
    public function test_non_flutterwave_active_providers_never_appear_in_available_providers(): void
    {
        $nonFlutterwaveCodes = $this->generateNonFlutterwaveCodes(110);
        $testedCount = 0;

        foreach ($nonFlutterwaveCodes as $code) {
            // Seed an active provider record with a non-flutterwave code
            Provider::create([
                'name' => ucfirst($code) . ' Provider',
                'code' => $code,
                'base_url' => 'https://api.' . $code . '.com',
                'api_key' => 'test_key_' . $code,
                'secret_key' => 'test_secret_' . $code,
                'is_active' => true,
                'status' => 'operational',
            ]);

            $testedCount++;
        }

        // Also ensure a flutterwave provider exists
        Provider::updateOrCreate(
            ['code' => 'flutterwave'],
            [
                'name' => 'Flutterwave',
                'code' => 'flutterwave',
                'base_url' => 'https://api.flutterwave.com',
                'api_key' => 'test_flw_key',
                'secret_key' => 'test_flw_secret_long_enough',
                'is_active' => true,
                'status' => 'operational',
            ]
        );

        // Create a fresh ProviderManager instance (it reads from DB in constructor)
        $manager = new ProviderManager();
        $available = $manager->availableProviders();

        // Verify none of the non-flutterwave codes appear
        foreach ($nonFlutterwaveCodes as $code) {
            $this->assertNotContains(
                $code,
                $available,
                "Non-flutterwave provider code '{$code}' should NOT appear in availableProviders()"
            );
        }

        // Verify flutterwave IS available
        $this->assertContains('flutterwave', $available, 'Flutterwave should be in availableProviders()');

        $this->assertGreaterThanOrEqual(100, $testedCount, 'Should test at least 100 non-flutterwave codes');
    }

    /**
     * Test that known removed providers are skipped when active in DB.
     *
     * **Validates: Requirements 1.8**
     */
    public function test_known_removed_providers_are_skipped_even_when_active(): void
    {
        $removedProviders = ['strowallet', 'paystack', 'fossapay', 'safehaven', 'onepipe'];

        foreach ($removedProviders as $code) {
            Provider::create([
                'name' => ucfirst($code),
                'code' => $code,
                'base_url' => 'https://api.' . $code . '.com',
                'api_key' => 'key_' . $code,
                'secret_key' => 'secret_' . $code,
                'is_active' => true,
                'status' => 'operational',
            ]);
        }

        // Also add flutterwave
        Provider::create([
            'name' => 'Flutterwave',
            'code' => 'flutterwave',
            'base_url' => 'https://api.flutterwave.com',
            'api_key' => 'flw_key',
            'secret_key' => 'flw_secret_long_enough',
            'is_active' => true,
            'status' => 'operational',
        ]);

        $manager = new ProviderManager();
        $available = $manager->availableProviders();

        foreach ($removedProviders as $code) {
            $this->assertNotContains(
                $code,
                $available,
                "Removed provider '{$code}' should NOT appear in availableProviders() even when active in DB"
            );
        }

        $this->assertContains('flutterwave', $available);
    }

    /**
     * Test that requesting a non-flutterwave provider from DB throws exception.
     *
     * **Validates: Requirements 1.8**
     */
    public function test_requesting_non_flutterwave_db_provider_throws_exception(): void
    {
        Provider::create([
            'name' => 'Strowallet',
            'code' => 'strowallet',
            'base_url' => 'https://api.strowallet.com',
            'api_key' => 'key_strowallet',
            'secret_key' => 'secret_strowallet',
            'is_active' => true,
            'status' => 'operational',
        ]);

        Provider::create([
            'name' => 'Flutterwave',
            'code' => 'flutterwave',
            'base_url' => 'https://api.flutterwave.com',
            'api_key' => 'flw_key',
            'secret_key' => 'flw_secret_long_enough',
            'is_active' => true,
            'status' => 'operational',
        ]);

        $manager = new ProviderManager();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Provider [strowallet] is not available');
        $manager->provider('strowallet');
    }

    /**
     * Generate a list of non-flutterwave provider codes for property testing.
     */
    private function generateNonFlutterwaveCodes(int $count): array
    {
        $codes = [
            // Known removed providers
            'strowallet', 'paystack', 'fossapay', 'safehaven', 'onepipe',
            // Other realistic provider names
            'stripe', 'square', 'adyen', 'worldpay', 'braintree',
            'razorpay', 'mpesa', 'interswitch', 'monnify', 'korapay',
            'paypal', 'skrill', 'neteller', 'wise', 'revolut',
        ];

        // Generate additional random codes to reach the count
        for ($i = count($codes); $i < $count; $i++) {
            $codes[] = 'provider_' . $i . '_' . substr(md5((string) $i), 0, 6);
        }

        return array_slice($codes, 0, $count);
    }
}
