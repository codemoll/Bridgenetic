<?php

namespace Tests\Feature\Registration;

use App\Models\Merchant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Valid registration data for an individual merchant.
     */
    private function individualMerchantData(array $overrides = []): array
    {
        return array_merge([
            'business_name' => 'John Doe Enterprises',
            'business_email' => 'john@example.com',
            'phone' => '08012345678',
            'password' => 'Password1',
            'password_confirmation' => 'Password1',
            'business_type' => 'individual',
            'business_category' => 'Retail',
            'business_address' => '123 Lagos Street',
            'city' => 'Lagos',
            'state' => 'Lagos',
            'country' => 'Nigeria',
        ], $overrides);
    }

    /**
     * Valid registration data for a registered business merchant.
     */
    private function registeredBusinessData(array $overrides = []): array
    {
        return array_merge([
            'business_name' => 'Acme Corp Ltd',
            'business_email' => 'info@acmecorp.ng',
            'phone' => '08098765432',
            'password' => 'SecurePass9',
            'password_confirmation' => 'SecurePass9',
            'business_type' => 'registered_business',
            'business_category' => 'Technology',
            'business_address' => '456 Victoria Island',
            'city' => 'Lagos',
            'state' => 'Lagos',
            'country' => 'Nigeria',
        ], $overrides);
    }

    // =========================================================================
    // Successful Registration Tests
    // =========================================================================

    public function test_individual_merchant_can_register_with_all_fields(): void
    {
        $data = $this->individualMerchantData();

        $response = $this->post('/register', $data);

        $response->assertRedirect(route('merchant.email.verify.notice'));

        $this->assertDatabaseHas('merchants', [
            'business_name' => 'John Doe Enterprises',
            'business_email' => 'john@example.com',
            'phone' => '08012345678',
            'business_type' => 'individual',
            'business_category' => 'Retail',
            'business_address' => '123 Lagos Street',
            'city' => 'Lagos',
            'state' => 'Lagos',
            'country' => 'Nigeria',
        ]);
    }

    public function test_registered_business_merchant_can_register_with_all_fields(): void
    {
        $data = $this->registeredBusinessData();

        $response = $this->post('/register', $data);

        $response->assertRedirect(route('merchant.email.verify.notice'));

        $this->assertDatabaseHas('merchants', [
            'business_name' => 'Acme Corp Ltd',
            'business_email' => 'info@acmecorp.ng',
            'phone' => '08098765432',
            'business_type' => 'registered_business',
            'business_category' => 'Technology',
            'business_address' => '456 Victoria Island',
            'city' => 'Lagos',
            'state' => 'Lagos',
            'country' => 'Nigeria',
        ]);
    }

    // =========================================================================
    // Duplicate Email Rejection
    // =========================================================================

    public function test_duplicate_email_is_rejected(): void
    {
        // Create an existing merchant with the same email
        Merchant::create([
            'business_name' => 'Existing Business',
            'business_email' => 'john@example.com',
            'phone' => '08011111111',
            'password' => bcrypt('Password1'),
            'status' => 'inactive',
            'kyc_status' => 'pending',
        ]);

        $data = $this->individualMerchantData(['business_email' => 'john@example.com']);

        $response = $this->post('/register', $data);

        $response->assertSessionHasErrors('business_email');

        // Only one merchant with that email should exist
        $this->assertDatabaseCount('merchants', 1);
    }

    // =========================================================================
    // Password Complexity Validation
    // =========================================================================

    public function test_password_too_short_is_rejected(): void
    {
        $data = $this->individualMerchantData([
            'password' => 'Pass1',
            'password_confirmation' => 'Pass1',
        ]);

        $response = $this->post('/register', $data);

        $response->assertSessionHasErrors('password');
        $this->assertDatabaseCount('merchants', 0);
    }

    public function test_password_without_uppercase_is_rejected(): void
    {
        $data = $this->individualMerchantData([
            'password' => 'password1',
            'password_confirmation' => 'password1',
        ]);

        $response = $this->post('/register', $data);

        $response->assertSessionHasErrors('password');
        $this->assertDatabaseCount('merchants', 0);
    }

    public function test_password_without_lowercase_is_rejected(): void
    {
        $data = $this->individualMerchantData([
            'password' => 'PASSWORD1',
            'password_confirmation' => 'PASSWORD1',
        ]);

        $response = $this->post('/register', $data);

        $response->assertSessionHasErrors('password');
        $this->assertDatabaseCount('merchants', 0);
    }

    public function test_password_without_number_is_rejected(): void
    {
        $data = $this->individualMerchantData([
            'password' => 'Passwords',
            'password_confirmation' => 'Passwords',
        ]);

        $response = $this->post('/register', $data);

        $response->assertSessionHasErrors('password');
        $this->assertDatabaseCount('merchants', 0);
    }

    public function test_password_confirmation_mismatch_is_rejected(): void
    {
        $data = $this->individualMerchantData([
            'password' => 'Password1',
            'password_confirmation' => 'DifferentPass2',
        ]);

        $response = $this->post('/register', $data);

        $response->assertSessionHasErrors('password');
        $this->assertDatabaseCount('merchants', 0);
    }

    // =========================================================================
    // Initial Status Tests
    // =========================================================================

    public function test_merchant_has_inactive_status_after_registration(): void
    {
        $data = $this->individualMerchantData();

        $this->post('/register', $data);

        $merchant = Merchant::where('business_email', 'john@example.com')->first();

        $this->assertNotNull($merchant);
        $this->assertEquals('inactive', $merchant->status);
    }

    public function test_merchant_has_pending_kyc_status_after_registration(): void
    {
        $data = $this->registeredBusinessData();

        $this->post('/register', $data);

        $merchant = Merchant::where('business_email', 'info@acmecorp.ng')->first();

        $this->assertNotNull($merchant);
        $this->assertEquals('pending', $merchant->kyc_status);
    }

    // =========================================================================
    // Authentication After Registration
    // =========================================================================

    public function test_merchant_is_authenticated_after_registration(): void
    {
        $data = $this->individualMerchantData();

        $this->post('/register', $data);

        $this->assertAuthenticated('merchant');
    }

    public function test_merchant_is_redirected_to_dashboard_after_registration(): void
    {
        $data = $this->individualMerchantData();

        $response = $this->post('/register', $data);

        $response->assertRedirect(route('merchant.email.verify.notice'));
    }
}
