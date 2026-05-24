<?php

namespace Tests\Unit;

use App\DTOs\ValidationResult;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\MerchantKyc;
use App\Models\VirtualAccount;
use App\Services\NarrationValidator;
use App\Services\ProviderManager;
use App\Services\VirtualAccountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class SimplifiedVirtualAccountFlowTest extends TestCase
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

    private function createMerchantWithBvn(): Merchant
    {
        $merchant = Merchant::create([
            'business_name' => 'Test Business ' . uniqid(),
            'business_email' => 'test' . uniqid() . '@example.com',
            'phone' => '08012345678',
            'password' => 'password123',
            'status' => 'active',
            'kyc_status' => 'approved',
            'available_balance' => 0,
            'pending_balance' => 0,
            'withdrawn_balance' => 0,
        ]);

        MerchantKyc::create([
            'merchant_id' => $merchant->id,
            'bvn' => '22345678901',
            'business_type' => 'individual',
        ]);

        return $merchant;
    }

    private function createMerchantWithoutBvn(): Merchant
    {
        $merchant = Merchant::create([
            'business_name' => 'No BVN Business ' . uniqid(),
            'business_email' => 'nobvn' . uniqid() . '@example.com',
            'phone' => '08098765432',
            'password' => 'password123',
            'status' => 'active',
            'kyc_status' => 'pending',
            'available_balance' => 0,
            'pending_balance' => 0,
            'withdrawn_balance' => 0,
        ]);

        return $merchant;
    }

    // =========================================================================
    // Test successful creation with customer_name, email, phone, narration
    // =========================================================================

    public function test_successful_simplified_creation(): void
    {
        $merchant = $this->createMerchantWithBvn();

        $this->narrationValidator->shouldReceive('validate')
            ->once()
            ->with('John Doe', $merchant->id)
            ->andReturn(ValidationResult::pass());

        $this->providerManager->shouldReceive('createVirtualAccount')
            ->once()
            ->withArgs(function ($payload) {
                return $payload['email'] === 'john@example.com'
                    && $payload['is_permanent'] === true
                    && $payload['bvn'] === '22345678901'
                    && $payload['phonenumber'] === '08012345678'
                    && $payload['firstname'] === 'John'
                    && $payload['lastname'] === 'Doe'
                    && $payload['narration'] === 'John Doe'
                    && str_starts_with($payload['tx_ref'], 'BGN-');
            })
            ->andReturn([
                'success' => true,
                'data' => [
                    'account_number' => '9907083132',
                    'account_name' => 'John Doe',
                    'bank_name' => 'Wema Bank',
                    'reference' => 'FLW-VA-REF-123',
                    'provider_name' => 'flutterwave',
                    'provider_payload' => null,
                ],
                'message' => 'Virtual account created',
            ]);

        $result = $this->service->createSimplified($merchant, [
            'customer_name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '08012345678',
            'narration' => 'John Doe',
        ]);

        $this->assertTrue($result['success']);
        $this->assertEquals(201, $result['status']);
        $this->assertInstanceOf(VirtualAccount::class, $result['data']);
        $this->assertEquals('9907083132', $result['data']->account_number);
        $this->assertEquals('Wema Bank', $result['data']->bank_name);
        $this->assertEquals('John Doe', $result['data']->account_name);
    }

    // =========================================================================
    // Test merchant without BVN returns 422
    // =========================================================================

    public function test_merchant_without_bvn_returns_422(): void
    {
        $merchant = $this->createMerchantWithoutBvn();

        $result = $this->service->createSimplified($merchant, [
            'customer_name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '08012345678',
            'narration' => 'John Doe',
        ]);

        $this->assertFalse($result['success']);
        $this->assertEquals(422, $result['status']);
        $this->assertNull($result['data']);
        $this->assertEquals('KYC verification required. Please complete your BVN verification.', $result['message']);
    }

    public function test_merchant_with_kyc_but_no_bvn_returns_422(): void
    {
        $merchant = Merchant::create([
            'business_name' => 'Partial KYC ' . uniqid(),
            'business_email' => 'partial' . uniqid() . '@example.com',
            'phone' => '08012345678',
            'password' => 'password123',
            'status' => 'active',
            'kyc_status' => 'submitted',
            'available_balance' => 0,
            'pending_balance' => 0,
            'withdrawn_balance' => 0,
        ]);

        // KYC record exists but BVN is null
        MerchantKyc::create([
            'merchant_id' => $merchant->id,
            'business_type' => 'individual',
            'bvn' => null,
        ]);

        $result = $this->service->createSimplified($merchant, [
            'customer_name' => 'Jane Smith',
            'email' => 'jane@example.com',
            'phone' => '08098765432',
            'narration' => 'Jane Smith',
        ]);

        $this->assertFalse($result['success']);
        $this->assertEquals(422, $result['status']);
        $this->assertEquals('KYC verification required. Please complete your BVN verification.', $result['message']);
    }

    // =========================================================================
    // Test narration becomes account_name
    // =========================================================================

    public function test_narration_becomes_account_name(): void
    {
        $merchant = $this->createMerchantWithBvn();

        $this->narrationValidator->shouldReceive('validate')
            ->once()
            ->with('Custom Narration', $merchant->id)
            ->andReturn(ValidationResult::pass());

        $this->providerManager->shouldReceive('createVirtualAccount')
            ->once()
            ->andReturn([
                'success' => true,
                'data' => [
                    'account_number' => '1234567890',
                    'account_name' => 'Custom Narration',
                    'bank_name' => 'Wema Bank',
                    'reference' => 'FLW-REF-456',
                    'provider_name' => 'flutterwave',
                    'provider_payload' => null,
                ],
                'message' => 'Created',
            ]);

        $result = $this->service->createSimplified($merchant, [
            'customer_name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '08012345678',
            'narration' => 'Custom Narration',
        ]);

        $this->assertTrue($result['success']);
        // The narration field becomes the account_name on the virtual account
        $this->assertEquals('Custom Narration', $result['data']->account_name);
    }

    // =========================================================================
    // Test response contains only safe fields
    // =========================================================================

    public function test_response_contains_only_safe_fields(): void
    {
        $merchant = $this->createMerchantWithBvn();

        $this->narrationValidator->shouldReceive('validate')
            ->andReturn(ValidationResult::pass());

        $this->providerManager->shouldReceive('createVirtualAccount')
            ->andReturn([
                'success' => true,
                'data' => [
                    'account_number' => '9907083132',
                    'account_name' => 'John Doe',
                    'bank_name' => 'Wema Bank',
                    'reference' => 'FLW-VA-SECRET-REF',
                    'provider_name' => 'flutterwave',
                    'provider_payload' => ['secret' => 'internal_data'],
                ],
                'message' => 'Created',
            ]);

        $result = $this->service->createSimplified($merchant, [
            'customer_name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '08012345678',
            'narration' => 'John Doe',
        ]);

        $this->assertTrue($result['success']);

        // The VirtualAccount model has hidden fields that prevent exposure
        $va = $result['data'];
        $hidden = $va->getHidden();
        $this->assertContains('provider_reference', $hidden);
        $this->assertContains('provider_name', $hidden);
        $this->assertContains('provider_payload', $hidden);

        // Verify safe fields are present
        $this->assertNotEmpty($va->account_number);
        $this->assertNotEmpty($va->bank_name);
        $this->assertNotEmpty($va->account_name);
    }

    // =========================================================================
    // Test virtual account is linked to correct merchant
    // =========================================================================

    public function test_virtual_account_linked_to_correct_merchant(): void
    {
        $merchant = $this->createMerchantWithBvn();

        $this->narrationValidator->shouldReceive('validate')
            ->andReturn(ValidationResult::pass());

        $this->providerManager->shouldReceive('createVirtualAccount')
            ->andReturn([
                'success' => true,
                'data' => [
                    'account_number' => '5555555555',
                    'account_name' => 'Test User',
                    'bank_name' => 'Wema Bank',
                    'reference' => 'FLW-REF-789',
                    'provider_name' => 'flutterwave',
                    'provider_payload' => null,
                ],
                'message' => 'Created',
            ]);

        $result = $this->service->createSimplified($merchant, [
            'customer_name' => 'Test User',
            'email' => 'test@example.com',
            'phone' => '08011112222',
            'narration' => 'Test User',
        ]);

        $this->assertTrue($result['success']);
        $this->assertEquals($merchant->id, $result['data']->merchant_id);

        // Verify in database
        $this->assertDatabaseHas('virtual_accounts', [
            'merchant_id' => $merchant->id,
            'account_number' => '5555555555',
            'provider_name' => 'flutterwave',
            'status' => 'active',
        ]);

        // Verify queryable by account_number for webhook routing
        $found = VirtualAccount::where('account_number', '5555555555')->first();
        $this->assertNotNull($found);
        $this->assertEquals($merchant->id, $found->merchant_id);
    }

    // =========================================================================
    // Test auto-creates customer when customer_id not provided
    // =========================================================================

    public function test_auto_creates_customer_when_customer_id_not_provided(): void
    {
        $merchant = $this->createMerchantWithBvn();

        $this->narrationValidator->shouldReceive('validate')
            ->andReturn(ValidationResult::pass());

        $this->providerManager->shouldReceive('createVirtualAccount')
            ->andReturn([
                'success' => true,
                'data' => [
                    'account_number' => '7777777777',
                    'account_name' => 'New Customer',
                    'bank_name' => 'Wema Bank',
                    'reference' => 'FLW-REF-AUTO',
                    'provider_name' => 'flutterwave',
                    'provider_payload' => null,
                ],
                'message' => 'Created',
            ]);

        $result = $this->service->createSimplified($merchant, [
            'customer_name' => 'New Customer',
            'email' => 'newcustomer@example.com',
            'phone' => '08033334444',
            'narration' => 'New Customer',
        ]);

        $this->assertTrue($result['success']);

        // Verify customer was auto-created
        $this->assertDatabaseHas('customers', [
            'merchant_id' => $merchant->id,
            'customer_name' => 'New Customer',
            'customer_email' => 'newcustomer@example.com',
            'customer_phone' => '08033334444',
        ]);

        // Verify virtual account is linked to the auto-created customer
        $this->assertNotNull($result['data']->customer_id);
    }

    // =========================================================================
    // Test uses existing customer when customer_id provided
    // =========================================================================

    public function test_uses_existing_customer_when_customer_id_provided(): void
    {
        $merchant = $this->createMerchantWithBvn();
        $existingCustomer = Customer::create([
            'merchant_id' => $merchant->id,
            'customer_name' => 'Existing Customer',
            'customer_email' => 'existing@example.com',
            'customer_phone' => '08055556666',
        ]);

        $this->narrationValidator->shouldReceive('validate')
            ->andReturn(ValidationResult::pass());

        $this->providerManager->shouldReceive('createVirtualAccount')
            ->andReturn([
                'success' => true,
                'data' => [
                    'account_number' => '8888888888',
                    'account_name' => 'Existing Customer',
                    'bank_name' => 'Wema Bank',
                    'reference' => 'FLW-REF-EXIST',
                    'provider_name' => 'flutterwave',
                    'provider_payload' => null,
                ],
                'message' => 'Created',
            ]);

        $result = $this->service->createSimplified($merchant, [
            'customer_name' => 'Existing Customer',
            'email' => 'existing@example.com',
            'phone' => '08055556666',
            'narration' => 'Existing Customer',
            'customer_id' => $existingCustomer->id,
        ]);

        $this->assertTrue($result['success']);
        $this->assertEquals($existingCustomer->id, $result['data']->customer_id);
    }

    // =========================================================================
    // Test name parsing into first/last
    // =========================================================================

    public function test_single_name_uses_same_for_first_and_last(): void
    {
        $merchant = $this->createMerchantWithBvn();

        $this->narrationValidator->shouldReceive('validate')
            ->andReturn(ValidationResult::pass());

        $this->providerManager->shouldReceive('createVirtualAccount')
            ->once()
            ->withArgs(function ($payload) {
                return $payload['firstname'] === 'Adebayo'
                    && $payload['lastname'] === 'Adebayo';
            })
            ->andReturn([
                'success' => true,
                'data' => [
                    'account_number' => '6666666666',
                    'account_name' => 'Adebayo',
                    'bank_name' => 'Wema Bank',
                    'reference' => 'FLW-REF-SINGLE',
                    'provider_name' => 'flutterwave',
                    'provider_payload' => null,
                ],
                'message' => 'Created',
            ]);

        $result = $this->service->createSimplified($merchant, [
            'customer_name' => 'Adebayo',
            'email' => 'adebayo@example.com',
            'phone' => '08012345678',
            'narration' => 'Adebayo',
        ]);

        $this->assertTrue($result['success']);
    }

    public function test_multi_part_name_parses_correctly(): void
    {
        $merchant = $this->createMerchantWithBvn();

        $this->narrationValidator->shouldReceive('validate')
            ->andReturn(ValidationResult::pass());

        $this->providerManager->shouldReceive('createVirtualAccount')
            ->once()
            ->withArgs(function ($payload) {
                return $payload['firstname'] === 'Adebayo'
                    && $payload['lastname'] === 'Ogunlesi Junior';
            })
            ->andReturn([
                'success' => true,
                'data' => [
                    'account_number' => '4444444444',
                    'account_name' => 'Adebayo Ogunlesi Junior',
                    'bank_name' => 'Wema Bank',
                    'reference' => 'FLW-REF-MULTI',
                    'provider_name' => 'flutterwave',
                    'provider_payload' => null,
                ],
                'message' => 'Created',
            ]);

        $result = $this->service->createSimplified($merchant, [
            'customer_name' => 'Adebayo Ogunlesi Junior',
            'email' => 'adebayo@example.com',
            'phone' => '08012345678',
            'narration' => 'Adebayo Ogunlesi Junior',
        ]);

        $this->assertTrue($result['success']);
    }

    // =========================================================================
    // Test tx_ref generation format
    // =========================================================================

    public function test_tx_ref_follows_expected_format(): void
    {
        $merchant = $this->createMerchantWithBvn();

        $this->narrationValidator->shouldReceive('validate')
            ->andReturn(ValidationResult::pass());

        $this->providerManager->shouldReceive('createVirtualAccount')
            ->once()
            ->withArgs(function ($payload) use ($merchant) {
                // tx_ref should start with BGN-{merchant_id}-
                return str_starts_with($payload['tx_ref'], 'BGN-' . $merchant->id . '-');
            })
            ->andReturn([
                'success' => true,
                'data' => [
                    'account_number' => '3333333333',
                    'account_name' => 'Test',
                    'bank_name' => 'Wema Bank',
                    'reference' => 'FLW-REF-TX',
                    'provider_name' => 'flutterwave',
                    'provider_payload' => null,
                ],
                'message' => 'Created',
            ]);

        $result = $this->service->createSimplified($merchant, [
            'customer_name' => 'Test User',
            'email' => 'test@example.com',
            'phone' => '08012345678',
            'narration' => 'Test',
        ]);

        $this->assertTrue($result['success']);
    }

    // =========================================================================
    // Test narration validation failure
    // =========================================================================

    public function test_narration_validation_failure_returns_422(): void
    {
        $merchant = $this->createMerchantWithBvn();

        $this->narrationValidator->shouldReceive('validate')
            ->once()
            ->with('Bad Word', $merchant->id)
            ->andReturn(ValidationResult::fail('blacklist', 'blacklist', "Narration contains a prohibited word."));

        $this->providerManager->shouldNotReceive('createVirtualAccount');

        $result = $this->service->createSimplified($merchant, [
            'customer_name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '08012345678',
            'narration' => 'Bad Word',
        ]);

        $this->assertFalse($result['success']);
        $this->assertEquals(422, $result['status']);
        $this->assertNull($result['data']);
        $this->assertStringContainsString('prohibited word', $result['message']);
    }
}
