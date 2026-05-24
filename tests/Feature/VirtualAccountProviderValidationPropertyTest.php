<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Merchant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Property 4: Virtual Account API provider validation
 *
 * For any string value submitted as the provider parameter to the Virtual Account creation
 * endpoint that is not 'flutterwave', the system SHALL return a 422 validation error response.
 *
 * **Validates: Requirements 2.8**
 */
class VirtualAccountProviderValidationPropertyTest extends TestCase
{
    use RefreshDatabase;

    private Merchant $merchant;
    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->merchant = Merchant::create([
            'business_name' => 'Test Business',
            'business_email' => 'test@merchant.com',
            'password' => bcrypt('password123'),
            'status' => 'active',
            'kyc_status' => 'approved',
            'email_verified_at' => now(),
            'available_balance' => 100000.00,
            'pending_balance' => 0.00,
            'withdrawn_balance' => 0.00,
        ]);

        $this->customer = Customer::create([
            'merchant_id' => $this->merchant->id,
            'customer_name' => 'Test Customer',
            'customer_email' => 'customer@test.com',
            'customer_phone' => '08012345678',
        ]);
    }

    /**
     * Property test: any non-flutterwave provider string returns 422.
     * Tests 100+ different invalid provider values.
     *
     * **Validates: Requirements 2.8**
     */
    public function test_non_flutterwave_provider_strings_return_422(): void
    {
        Sanctum::actingAs($this->merchant);

        $invalidProviders = $this->generateInvalidProviderNames(110);
        $testedCount = 0;

        // Disable rate limiting for this test
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);

        foreach ($invalidProviders as $providerName) {
            $response = $this->postJson('/api/v1/virtual-accounts/create', [
                'customer_id' => $this->customer->id,
                'provider' => $providerName,
            ]);

            $this->assertContains(
                $response->status(),
                [422],
                "Provider '{$providerName}' should return 422 but got {$response->status()}"
            );
            $testedCount++;
        }

        $this->assertGreaterThanOrEqual(100, $testedCount, 'Should test at least 100 invalid provider names');
    }

    /**
     * Test that known removed providers are rejected with 422.
     *
     * **Validates: Requirements 2.8**
     */
    public function test_known_removed_providers_return_422(): void
    {
        Sanctum::actingAs($this->merchant);
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);

        $removedProviders = ['strowallet', 'paystack', 'fossapay', 'safehaven', 'onepipe'];

        foreach ($removedProviders as $providerName) {
            $response = $this->postJson('/api/v1/virtual-accounts/create', [
                'customer_id' => $this->customer->id,
                'provider' => $providerName,
            ]);

            $response->assertStatus(422, "Removed provider '{$providerName}' should return 422");
        }
    }

    /**
     * Test that 'flutterwave' is accepted as a valid provider (positive case).
     * Note: The actual API call may fail due to missing Flutterwave credentials in test env,
     * but it should NOT return a 422 validation error for the provider field.
     *
     * **Validates: Requirements 2.8**
     */
    public function test_flutterwave_provider_does_not_return_422_validation_error(): void
    {
        Sanctum::actingAs($this->merchant);
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);

        $response = $this->postJson('/api/v1/virtual-accounts/create', [
            'customer_id' => $this->customer->id,
            'provider' => 'flutterwave',
        ]);

        // Should not be a 422 for provider validation - may be another error (e.g., provider unavailable)
        // but the provider field itself should pass validation
        if ($response->status() === 422) {
            $errors = $response->json('errors') ?? $response->json('data') ?? [];
            if (is_array($errors)) {
                $this->assertArrayNotHasKey(
                    'provider',
                    $errors,
                    "'flutterwave' should be accepted as a valid provider value"
                );
            }
        }
    }

    /**
     * Test edge case provider values return 422.
     *
     * **Validates: Requirements 2.8**
     */
    public function test_edge_case_provider_values_return_422(): void
    {
        Sanctum::actingAs($this->merchant);
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);

        $edgeCases = [
            'Flutterwave',   // wrong case
            'FLUTTERWAVE',   // uppercase
            'flutter_wave',  // underscore
            ' flutterwave',  // leading space
            'flutterwave ',  // trailing space
        ];

        foreach ($edgeCases as $providerName) {
            $response = $this->postJson('/api/v1/virtual-accounts/create', [
                'customer_id' => $this->customer->id,
                'provider' => $providerName,
            ]);

            $response->assertStatus(422, "Edge case provider '{$providerName}' should return 422");
        }
    }

    /**
     * Generate a list of invalid provider names for property testing.
     */
    private function generateInvalidProviderNames(int $count): array
    {
        $names = [
            // Known removed providers
            'strowallet', 'paystack', 'fossapay', 'safehaven', 'onepipe',
            // Case variations
            'Strowallet', 'PAYSTACK', 'FossaPay', 'SafeHaven', 'OnePipe',
            // Other realistic provider names
            'stripe', 'square', 'adyen', 'worldpay', 'braintree',
            'razorpay', 'mpesa', 'interswitch', 'monnify', 'korapay',
            'paypal', 'skrill', 'neteller', 'wise', 'revolut',
            // Edge cases
            'Flutterwave', 'FLUTTERWAVE', 'flutter_wave', 'flutter-wave',
            'null', 'undefined', 'none', 'default', 'test',
        ];

        // Generate additional random names
        for ($i = count($names); $i < $count; $i++) {
            $names[] = 'provider_' . substr(md5((string) $i), 0, 8);
        }

        return array_slice($names, 0, $count);
    }
}
