<?php

namespace Tests\Unit;

use App\DTOs\ValidationResult;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\NarrationBlacklist;
use App\Models\VirtualAccount;
use App\Services\NarrationValidator;
use App\Services\ProviderManager;
use App\Services\VirtualAccountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class VirtualAccountServiceTest extends TestCase
{
    use RefreshDatabase;

    private VirtualAccountService $service;
    private ProviderManager $providerManager;
    private NarrationValidator $narrationValidator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->providerManager = Mockery::mock(ProviderManager::class);
        $this->narrationValidator = Mockery::mock(NarrationValidator::class);

        $this->service = new VirtualAccountService(
            $this->providerManager,
            $this->narrationValidator,
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    private function createMerchant(): Merchant
    {
        return Merchant::create([
            'business_name' => 'Test Business ' . uniqid(),
            'business_email' => 'test' . uniqid() . '@example.com',
            'phone' => '08012345678',
            'password' => 'password123',
            'status' => 'active',
            'available_balance' => 0,
            'pending_balance' => 0,
            'withdrawn_balance' => 0,
        ]);
    }

    private function createCustomer(Merchant $merchant, array $overrides = []): Customer
    {
        return Customer::create(array_merge([
            'merchant_id' => $merchant->id,
            'customer_name' => 'John Doe',
            'customer_email' => 'john' . uniqid() . '@example.com',
            'customer_phone' => '08098765432',
        ], $overrides));
    }

    // =========================================================================
    // Test successful creation with valid narration
    // =========================================================================

    public function test_successful_virtual_account_creation_with_valid_narration(): void
    {
        $merchant = $this->createMerchant();
        $customer = $this->createCustomer($merchant);

        $this->narrationValidator->shouldReceive('validate')
            ->once()
            ->with('John Doe', $merchant->id)
            ->andReturn(ValidationResult::pass());

        $this->providerManager->shouldReceive('createVirtualAccount')
            ->once()
            ->andReturn([
                'success' => true,
                'data' => [
                    'account_number' => '7824567890',
                    'account_name' => 'John Doe',
                    'bank_name' => 'Wema Bank',
                    'reference' => 'FLW-VA-REF-123',
                    'provider_name' => 'flutterwave',
                    'provider_payload' => ['order_ref' => 'xyz'],
                ],
                'message' => 'Virtual account created',
            ]);

        $result = $this->service->create($merchant, $customer->id);

        $this->assertTrue($result['success']);
        $this->assertEquals(201, $result['status']);
        $this->assertEquals('Virtual account created successfully.', $result['message']);
        $this->assertInstanceOf(VirtualAccount::class, $result['data']);
        $this->assertEquals('7824567890', $result['data']->account_number);
        $this->assertEquals('John Doe', $result['data']->account_name);
        $this->assertEquals('Wema Bank', $result['data']->bank_name);
        $this->assertEquals('FLW-VA-REF-123', $result['data']->provider_reference);
        $this->assertEquals('flutterwave', $result['data']->provider_name);
        $this->assertEquals('active', $result['data']->status);
        $this->assertEquals($merchant->id, $result['data']->merchant_id);
        $this->assertEquals($customer->id, $result['data']->customer_id);
    }

    public function test_successful_creation_with_custom_account_name(): void
    {
        $merchant = $this->createMerchant();
        $customer = $this->createCustomer($merchant);

        $this->narrationValidator->shouldReceive('validate')
            ->once()
            ->with('My Custom Name', $merchant->id)
            ->andReturn(ValidationResult::pass());

        $this->providerManager->shouldReceive('createVirtualAccount')
            ->once()
            ->andReturn([
                'success' => true,
                'data' => [
                    'account_number' => '1234567890',
                    'account_name' => 'My Custom Name',
                    'bank_name' => 'Wema Bank',
                    'reference' => 'FLW-VA-REF-456',
                    'provider_name' => 'flutterwave',
                    'provider_payload' => null,
                ],
                'message' => 'Virtual account created',
            ]);

        $result = $this->service->create($merchant, $customer->id, ['account_name' => 'My Custom Name']);

        $this->assertTrue($result['success']);
        $this->assertEquals(201, $result['status']);
        $this->assertEquals('My Custom Name', $result['data']->account_name);
    }

    public function test_successful_creation_stores_record_in_database(): void
    {
        $merchant = $this->createMerchant();
        $customer = $this->createCustomer($merchant);

        $this->narrationValidator->shouldReceive('validate')
            ->andReturn(ValidationResult::pass());

        $this->providerManager->shouldReceive('createVirtualAccount')
            ->andReturn([
                'success' => true,
                'data' => [
                    'account_number' => '9876543210',
                    'account_name' => 'John Doe',
                    'bank_name' => 'Wema Bank',
                    'reference' => 'FLW-VA-REF-789',
                    'provider_name' => 'flutterwave',
                    'provider_payload' => ['some' => 'data'],
                ],
                'message' => 'Created',
            ]);

        $this->service->create($merchant, $customer->id);

        $this->assertDatabaseHas('virtual_accounts', [
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'account_number' => '9876543210',
            'account_name' => 'John Doe',
            'bank_name' => 'Wema Bank',
            'provider_reference' => 'FLW-VA-REF-789',
            'provider_name' => 'flutterwave',
            'status' => 'active',
        ]);
    }

    // =========================================================================
    // Test narration validation rejection
    // =========================================================================

    public function test_narration_rejection_for_blacklisted_word(): void
    {
        $merchant = $this->createMerchant();
        $customer = $this->createCustomer($merchant);

        $this->narrationValidator->shouldReceive('validate')
            ->once()
            ->andReturn(ValidationResult::fail('blacklist', 'blacklist', "Narration contains a prohibited word: 'scam'."));

        $result = $this->service->create($merchant, $customer->id, ['account_name' => 'scam account']);

        $this->assertFalse($result['success']);
        $this->assertEquals(422, $result['status']);
        $this->assertNull($result['data']);
        $this->assertStringContainsString('prohibited word', $result['message']);
    }

    public function test_narration_rejection_for_institution_name(): void
    {
        $merchant = $this->createMerchant();
        $customer = $this->createCustomer($merchant);

        $this->narrationValidator->shouldReceive('validate')
            ->once()
            ->andReturn(ValidationResult::fail('institution_name', 'bank', "Narration contains a prohibited bank name: 'GTBank'."));

        $result = $this->service->create($merchant, $customer->id, ['account_name' => 'GTBank Savings']);

        $this->assertFalse($result['success']);
        $this->assertEquals(422, $result['status']);
        $this->assertNull($result['data']);
        $this->assertStringContainsString('prohibited bank name', $result['message']);
    }

    public function test_narration_rejection_for_fraud_pattern(): void
    {
        $merchant = $this->createMerchant();
        $customer = $this->createCustomer($merchant);

        $this->narrationValidator->shouldReceive('validate')
            ->once()
            ->andReturn(ValidationResult::fail('fraud_pattern', 'fraud', "Narration appears to combine a personal name with an institutional keyword ('bank')."));

        $result = $this->service->create($merchant, $customer->id, ['account_name' => 'John Bank']);

        $this->assertFalse($result['success']);
        $this->assertEquals(422, $result['status']);
        $this->assertNull($result['data']);
        $this->assertStringContainsString('institutional keyword', $result['message']);
    }

    public function test_narration_rejection_for_length_violation(): void
    {
        $merchant = $this->createMerchant();
        $customer = $this->createCustomer($merchant);

        $this->narrationValidator->shouldReceive('validate')
            ->once()
            ->andReturn(ValidationResult::fail('length', 'format', 'Narration must be at least 3 characters long.'));

        $result = $this->service->create($merchant, $customer->id, ['account_name' => 'AB']);

        $this->assertFalse($result['success']);
        $this->assertEquals(422, $result['status']);
        $this->assertNull($result['data']);
        $this->assertStringContainsString('at least 3 characters', $result['message']);
    }

    public function test_narration_rejection_for_invalid_charset(): void
    {
        $merchant = $this->createMerchant();
        $customer = $this->createCustomer($merchant);

        $this->narrationValidator->shouldReceive('validate')
            ->once()
            ->andReturn(ValidationResult::fail('character_set', 'format', 'Narration contains invalid characters. Only alphanumeric characters, spaces, hyphens, and apostrophes are allowed.'));

        $result = $this->service->create($merchant, $customer->id, ['account_name' => 'John@Doe!']);

        $this->assertFalse($result['success']);
        $this->assertEquals(422, $result['status']);
        $this->assertNull($result['data']);
        $this->assertStringContainsString('invalid characters', $result['message']);
    }

    public function test_narration_rejection_does_not_call_provider(): void
    {
        $merchant = $this->createMerchant();
        $customer = $this->createCustomer($merchant);

        $this->narrationValidator->shouldReceive('validate')
            ->once()
            ->andReturn(ValidationResult::fail('blacklist', 'blacklist', 'Prohibited word.'));

        $this->providerManager->shouldNotReceive('createVirtualAccount');

        $result = $this->service->create($merchant, $customer->id, ['account_name' => 'bad word']);

        $this->assertFalse($result['success']);
        $this->assertEquals(422, $result['status']);
    }

    // =========================================================================
    // Test customer not found (404)
    // =========================================================================

    public function test_customer_not_found_returns_404(): void
    {
        $merchant = $this->createMerchant();

        $result = $this->service->create($merchant, 99999);

        $this->assertFalse($result['success']);
        $this->assertEquals(404, $result['status']);
        $this->assertNull($result['data']);
        $this->assertEquals('Customer not found.', $result['message']);
    }

    public function test_customer_belonging_to_different_merchant_returns_404(): void
    {
        $merchant1 = $this->createMerchant();
        $merchant2 = $this->createMerchant();
        $customer = $this->createCustomer($merchant2);

        $result = $this->service->create($merchant1, $customer->id);

        $this->assertFalse($result['success']);
        $this->assertEquals(404, $result['status']);
        $this->assertNull($result['data']);
        $this->assertEquals('Customer not found.', $result['message']);
    }

    public function test_customer_not_found_does_not_call_validator_or_provider(): void
    {
        $merchant = $this->createMerchant();

        $this->narrationValidator->shouldNotReceive('validate');
        $this->providerManager->shouldNotReceive('createVirtualAccount');

        $result = $this->service->create($merchant, 99999);

        $this->assertFalse($result['success']);
        $this->assertEquals(404, $result['status']);
    }

    // =========================================================================
    // Test provider failure (422 without internal details)
    // =========================================================================

    public function test_provider_failure_returns_422_without_internal_details(): void
    {
        $merchant = $this->createMerchant();
        $customer = $this->createCustomer($merchant);

        $this->narrationValidator->shouldReceive('validate')
            ->andReturn(ValidationResult::pass());

        $this->providerManager->shouldReceive('createVirtualAccount')
            ->once()
            ->andReturn([
                'success' => false,
                'message' => 'Flutterwave API error: invalid BVN format (code: FLW-ERR-123)',
            ]);

        $result = $this->service->create($merchant, $customer->id);

        $this->assertFalse($result['success']);
        $this->assertEquals(422, $result['status']);
        $this->assertNull($result['data']);
        // Should NOT expose provider-specific error details
        $this->assertEquals('Virtual account creation failed. Please try again later.', $result['message']);
        $this->assertStringNotContainsString('Flutterwave', $result['message']);
        $this->assertStringNotContainsString('FLW-ERR', $result['message']);
    }

    public function test_provider_returns_success_but_empty_account_number(): void
    {
        $merchant = $this->createMerchant();
        $customer = $this->createCustomer($merchant);

        $this->narrationValidator->shouldReceive('validate')
            ->andReturn(ValidationResult::pass());

        $this->providerManager->shouldReceive('createVirtualAccount')
            ->once()
            ->andReturn([
                'success' => true,
                'data' => [
                    'account_number' => '',
                    'account_name' => 'John Doe',
                    'bank_name' => 'Wema Bank',
                ],
                'message' => 'Created',
            ]);

        $result = $this->service->create($merchant, $customer->id);

        $this->assertFalse($result['success']);
        $this->assertEquals(422, $result['status']);
        $this->assertNull($result['data']);
        $this->assertEquals('Virtual account creation failed. Please try again later.', $result['message']);
    }

    public function test_provider_failure_does_not_create_virtual_account_record(): void
    {
        $merchant = $this->createMerchant();
        $customer = $this->createCustomer($merchant);

        $this->narrationValidator->shouldReceive('validate')
            ->andReturn(ValidationResult::pass());

        $this->providerManager->shouldReceive('createVirtualAccount')
            ->andReturn([
                'success' => false,
                'message' => 'Provider error',
            ]);

        $this->service->create($merchant, $customer->id);

        $this->assertDatabaseMissing('virtual_accounts', [
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
        ]);
    }

    // =========================================================================
    // Test provider fallback when primary is unavailable
    // =========================================================================

    public function test_provider_fallback_uses_provider_manager_ordering(): void
    {
        $merchant = $this->createMerchant();
        $customer = $this->createCustomer($merchant);

        $this->narrationValidator->shouldReceive('validate')
            ->andReturn(ValidationResult::pass());

        // ProviderManager handles fallback internally — we verify it's called
        // with the correct payload including the provider preference
        $this->providerManager->shouldReceive('createVirtualAccount')
            ->once()
            ->withArgs(function ($payload) {
                return isset($payload['provider']) && $payload['provider'] === 'flutterwave';
            })
            ->andReturn([
                'success' => true,
                'data' => [
                    'account_number' => '5555555555',
                    'account_name' => 'John Doe',
                    'bank_name' => 'Wema Bank',
                    'reference' => 'FLW-REF-001',
                    'provider_name' => 'flutterwave',
                    'provider_payload' => null,
                ],
                'message' => 'Created via fallback',
            ]);

        $result = $this->service->create($merchant, $customer->id, ['provider' => 'flutterwave']);

        $this->assertTrue($result['success']);
        $this->assertEquals(201, $result['status']);
        $this->assertEquals('flutterwave', $result['data']->provider_name);
    }

    public function test_all_providers_fail_returns_422(): void
    {
        $merchant = $this->createMerchant();
        $customer = $this->createCustomer($merchant);

        $this->narrationValidator->shouldReceive('validate')
            ->andReturn(ValidationResult::pass());

        // ProviderManager tried all providers and all failed
        $this->providerManager->shouldReceive('createVirtualAccount')
            ->once()
            ->andReturn([
                'success' => false,
                'message' => 'All providers failed to create virtual account',
            ]);

        $result = $this->service->create($merchant, $customer->id);

        $this->assertFalse($result['success']);
        $this->assertEquals(422, $result['status']);
        $this->assertNull($result['data']);
        $this->assertEquals('Virtual account creation failed. Please try again later.', $result['message']);
    }

    public function test_provider_payload_is_passed_to_provider_manager(): void
    {
        $merchant = $this->createMerchant();
        $customer = $this->createCustomer($merchant, [
            'customer_name' => 'Jane Smith',
            'customer_email' => 'jane@example.com',
            'customer_phone' => '08011112222',
        ]);

        $this->narrationValidator->shouldReceive('validate')
            ->andReturn(ValidationResult::pass());

        $this->providerManager->shouldReceive('createVirtualAccount')
            ->once()
            ->withArgs(function ($payload) {
                return $payload['email'] === 'jane@example.com'
                    && $payload['narration'] === 'Jane Smith'
                    && $payload['is_permanent'] === true
                    && $payload['firstname'] === 'Jane'
                    && $payload['lastname'] === 'Smith'
                    && $payload['phone'] === '08011112222';
            })
            ->andReturn([
                'success' => true,
                'data' => [
                    'account_number' => '1111111111',
                    'account_name' => 'Jane Smith',
                    'bank_name' => 'Wema Bank',
                    'reference' => 'REF-001',
                    'provider_name' => 'flutterwave',
                    'provider_payload' => null,
                ],
                'message' => 'Created',
            ]);

        $result = $this->service->create($merchant, $customer->id);

        $this->assertTrue($result['success']);
    }
}
