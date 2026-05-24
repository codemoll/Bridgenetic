<?php

namespace Tests\Feature\Merchant;

use App\Models\Customer;
use App\Models\Merchant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    private function createMerchant(array $overrides = []): Merchant
    {
        return Merchant::create(array_merge([
            'business_name' => 'Test Business',
            'business_email' => 'merchant' . uniqid() . '@example.com',
            'phone' => '08012345678',
            'password' => bcrypt('password123'),
            'status' => 'active',
            'kyc_status' => 'approved',
            'email_verified_at' => now(),
            'available_balance' => 100000.00,
            'pending_balance' => 0,
            'withdrawn_balance' => 0,
        ], $overrides));
    }

    private function createCustomer(Merchant $merchant, array $overrides = []): Customer
    {
        return Customer::create(array_merge([
            'merchant_id' => $merchant->id,
            'customer_name' => 'John Doe',
            'customer_email' => 'customer' . uniqid() . '@example.com',
            'customer_phone' => '08098765432',
            'date_of_birth' => '1990-05-15',
            'address' => '123 Test Street',
            'city' => 'Lagos',
            'country' => 'Nigeria',
        ], $overrides));
    }

    private function validCustomerData(array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'Jane Smith',
            'customer_email' => 'jane' . uniqid() . '@example.com',
            'customer_phone' => '08011112222',
            'date_of_birth' => '1985-03-20',
            'address' => '456 Main Avenue',
            'city' => 'Abuja',
            'country' => 'Nigeria',
            'external_customer_id' => 'EXT-001',
        ], $overrides);
    }

    // -------------------------------------------------------
    // 1. Test create customer with valid data succeeds
    // -------------------------------------------------------

    public function test_create_customer_with_valid_data_succeeds(): void
    {
        $merchant = $this->createMerchant();
        $data = $this->validCustomerData();

        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.customers.store'), $data);

        $response->assertRedirect(route('merchant.customers'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('customers', [
            'merchant_id' => $merchant->id,
            'customer_name' => $data['customer_name'],
            'customer_email' => $data['customer_email'],
            'customer_phone' => $data['customer_phone'],
            'address' => $data['address'],
            'city' => $data['city'],
            'country' => $data['country'],
            'external_customer_id' => $data['external_customer_id'],
        ]);
    }

    // -------------------------------------------------------
    // 2. Test create customer with invalid data returns validation errors
    // -------------------------------------------------------

    public function test_create_customer_with_missing_required_fields_returns_validation_errors(): void
    {
        $merchant = $this->createMerchant();

        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.customers.store'), []);

        $response->assertSessionHasErrors([
            'customer_name',
            'customer_email',
            'customer_phone',
            'date_of_birth',
            'address',
            'city',
        ]);

        $this->assertDatabaseCount('customers', 0);
    }

    public function test_create_customer_with_invalid_email_returns_validation_error(): void
    {
        $merchant = $this->createMerchant();
        $data = $this->validCustomerData(['customer_email' => 'not-an-email']);

        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.customers.store'), $data);

        $response->assertSessionHasErrors(['customer_email']);
        $this->assertDatabaseCount('customers', 0);
    }

    public function test_create_customer_with_future_date_of_birth_returns_validation_error(): void
    {
        $merchant = $this->createMerchant();
        $data = $this->validCustomerData(['date_of_birth' => now()->addDay()->toDateString()]);

        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.customers.store'), $data);

        $response->assertSessionHasErrors(['date_of_birth']);
        $this->assertDatabaseCount('customers', 0);
    }

    // -------------------------------------------------------
    // 3. Test duplicate email for same merchant rejected
    // -------------------------------------------------------

    public function test_duplicate_email_for_same_merchant_is_rejected(): void
    {
        $merchant = $this->createMerchant();
        $existingEmail = 'existing@example.com';

        $this->createCustomer($merchant, ['customer_email' => $existingEmail]);

        $data = $this->validCustomerData(['customer_email' => $existingEmail]);

        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.customers.store'), $data);

        $response->assertSessionHasErrors(['customer_email']);

        // Only the original customer should exist
        $this->assertDatabaseCount('customers', 1);
    }

    public function test_same_email_allowed_for_different_merchants(): void
    {
        $merchantA = $this->createMerchant();
        $merchantB = $this->createMerchant();
        $sharedEmail = 'shared@example.com';

        $this->createCustomer($merchantA, ['customer_email' => $sharedEmail]);

        $data = $this->validCustomerData(['customer_email' => $sharedEmail]);

        $response = $this->actingAs($merchantB, 'merchant')
            ->post(route('merchant.customers.store'), $data);

        $response->assertRedirect(route('merchant.customers'));
        $response->assertSessionHas('success');

        // Both merchants should have a customer with the same email
        $this->assertEquals(2, Customer::where('customer_email', $sharedEmail)->count());
    }

    // -------------------------------------------------------
    // 4. Test update customer with valid data succeeds
    // -------------------------------------------------------

    public function test_update_customer_with_valid_data_succeeds(): void
    {
        $merchant = $this->createMerchant();
        $customer = $this->createCustomer($merchant);

        $updateData = [
            'customer_name' => 'Updated Name',
            'customer_email' => $customer->customer_email,
            'customer_phone' => '08099998888',
            'date_of_birth' => '1992-07-10',
            'address' => '789 New Street',
            'city' => 'Port Harcourt',
            'country' => 'Nigeria',
        ];

        $response = $this->actingAs($merchant, 'merchant')
            ->put(route('merchant.customers.update', $customer), $updateData);

        $response->assertRedirect(route('merchant.customers.show', $customer->fresh()));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'customer_name' => 'Updated Name',
            'customer_phone' => '08099998888',
            'address' => '789 New Street',
            'city' => 'Port Harcourt',
        ]);
    }

    // -------------------------------------------------------
    // 5. Test customer detail page shows customer data
    // -------------------------------------------------------

    public function test_customer_detail_page_shows_customer_data(): void
    {
        $merchant = $this->createMerchant();
        $customer = $this->createCustomer($merchant, [
            'customer_name' => 'Detail Test Customer',
            'customer_email' => 'detail@example.com',
        ]);

        $response = $this->actingAs($merchant, 'merchant')
            ->get(route('merchant.customers.show', $customer));

        $response->assertStatus(200);
        $response->assertSee('Detail Test Customer');
        $response->assertSee('detail@example.com');
    }

    // -------------------------------------------------------
    // 6. Test cross-merchant access denied (403)
    // -------------------------------------------------------

    public function test_merchant_cannot_view_another_merchants_customer(): void
    {
        $merchantA = $this->createMerchant();
        $merchantB = $this->createMerchant();

        $customerOfA = $this->createCustomer($merchantA);

        $response = $this->actingAs($merchantB, 'merchant')
            ->get(route('merchant.customers.show', $customerOfA));

        // Controller returns 404 to avoid revealing resource existence
        $response->assertStatus(404);
    }

    public function test_merchant_cannot_update_another_merchants_customer(): void
    {
        $merchantA = $this->createMerchant();
        $merchantB = $this->createMerchant();

        $customerOfA = $this->createCustomer($merchantA);

        $updateData = [
            'customer_name' => 'Hacked Name',
            'customer_email' => $customerOfA->customer_email,
            'customer_phone' => '08011111111',
            'date_of_birth' => '1990-01-01',
            'address' => 'Hacked Address',
            'city' => 'Hacked City',
        ];

        $response = $this->actingAs($merchantB, 'merchant')
            ->put(route('merchant.customers.update', $customerOfA), $updateData);

        // Controller returns 404 to avoid revealing resource existence
        $response->assertStatus(404);

        // Ensure customer data was not modified
        $this->assertDatabaseHas('customers', [
            'id' => $customerOfA->id,
            'customer_name' => $customerOfA->customer_name,
        ]);
    }
}
