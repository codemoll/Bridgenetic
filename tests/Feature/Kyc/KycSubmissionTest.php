<?php

namespace Tests\Feature\Kyc;

use App\Models\Merchant;
use App\Models\MerchantKyc;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KycSubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function createIndividualMerchant(array $overrides = []): Merchant
    {
        return Merchant::create(array_merge([
            'business_name' => 'Individual Business',
            'business_email' => 'individual@example.com',
            'phone' => '08012345678',
            'password' => bcrypt('Password1'),
            'status' => 'inactive',
            'kyc_status' => 'pending',
            'email_verified_at' => now(),
            'business_type' => 'individual',
            'business_category' => 'Retail',
            'business_address' => '123 Main St',
            'city' => 'Lagos',
            'state' => 'Lagos',
            'country' => 'Nigeria',
            'available_balance' => 0,
            'pending_balance' => 0,
            'withdrawn_balance' => 0,
        ], $overrides));
    }

    private function createRegisteredBusinessMerchant(array $overrides = []): Merchant
    {
        return Merchant::create(array_merge([
            'business_name' => 'Registered Corp',
            'business_email' => 'registered@example.com',
            'phone' => '08098765432',
            'password' => bcrypt('Password1'),
            'status' => 'inactive',
            'kyc_status' => 'pending',
            'email_verified_at' => now(),
            'business_type' => 'registered_business',
            'business_category' => 'Technology',
            'business_address' => '456 Business Ave',
            'city' => 'Abuja',
            'state' => 'FCT',
            'country' => 'Nigeria',
            'available_balance' => 0,
            'pending_balance' => 0,
            'withdrawn_balance' => 0,
        ], $overrides));
    }

    private function individualKycData(): array
    {
        return [
            'bvn' => '12345678901',
            'nin' => '98765432101',
            'government_id' => UploadedFile::fake()->create('government_id.pdf', 1024, 'application/pdf'),
            'proof_of_address' => UploadedFile::fake()->create('address_proof.pdf', 1024, 'application/pdf'),
            'passport_photo' => UploadedFile::fake()->image('passport.jpg'),
            'bank_name' => 'First Bank',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'John Doe',
        ];
    }

    private function registeredBusinessKycData(): array
    {
        return [
            'cac_registration_number' => 'RC123456',
            'cac_certificate' => UploadedFile::fake()->create('cac_cert.pdf', 1024, 'application/pdf'),
            'business_tin' => 'TIN12345678',
            'director_id' => UploadedFile::fake()->create('director_id.pdf', 1024, 'application/pdf'),
            'business_address_proof' => UploadedFile::fake()->create('address_proof.pdf', 1024, 'application/pdf'),
            'utility_bill' => UploadedFile::fake()->create('utility_bill.pdf', 1024, 'application/pdf'),
            'bank_name' => 'GTBank',
            'bank_account_number' => '0987654321',
            'bank_account_name' => 'Registered Corp Ltd',
        ];
    }

    /**
     * Test individual merchant KYC submission with valid data.
     * Validates: Requirements 2.1–2.7, 5.2
     */
    public function test_individual_merchant_can_submit_kyc_with_valid_data(): void
    {
        $merchant = $this->createIndividualMerchant();
        $data = $this->individualKycData();

        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.kyc.store'), $data);

        $response->assertRedirect(route('merchant.kyc.create'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('merchant_kyc', [
            'merchant_id' => $merchant->id,
            'business_type' => 'individual',
            'bank_name' => 'First Bank',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'John Doe',
        ]);
    }

    /**
     * Test registered business KYC submission with valid data.
     * Validates: Requirements 3.1–3.7, 5.2
     */
    public function test_registered_business_merchant_can_submit_kyc_with_valid_data(): void
    {
        $merchant = $this->createRegisteredBusinessMerchant();
        $data = $this->registeredBusinessKycData();

        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.kyc.store'), $data);

        $response->assertRedirect(route('merchant.kyc.create'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('merchant_kyc', [
            'merchant_id' => $merchant->id,
            'business_type' => 'registered_business',
            'cac_registration_number' => 'RC123456',
            'business_tin' => 'TIN12345678',
            'bank_name' => 'GTBank',
            'bank_account_number' => '0987654321',
            'bank_account_name' => 'Registered Corp Ltd',
        ]);
    }

    /**
     * Test BVN validation - must be exactly 11 digits.
     * Validates: Requirements 2.2
     */
    public function test_bvn_must_be_exactly_11_digits(): void
    {
        $merchant = $this->createIndividualMerchant();

        // Too short (10 digits)
        $data = $this->individualKycData();
        $data['bvn'] = '1234567890';
        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.kyc.store'), $data);
        $response->assertSessionHasErrors('bvn');

        // Too long (12 digits)
        $data = $this->individualKycData();
        $data['bvn'] = '123456789012';
        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.kyc.store'), $data);
        $response->assertSessionHasErrors('bvn');

        // Non-numeric characters
        $data = $this->individualKycData();
        $data['bvn'] = '1234567890a';
        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.kyc.store'), $data);
        $response->assertSessionHasErrors('bvn');
    }

    /**
     * Test NIN validation - must be exactly 11 digits.
     * Validates: Requirements 2.3
     */
    public function test_nin_must_be_exactly_11_digits(): void
    {
        $merchant = $this->createIndividualMerchant();

        // Too short (10 digits)
        $data = $this->individualKycData();
        $data['nin'] = '1234567890';
        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.kyc.store'), $data);
        $response->assertSessionHasErrors('nin');

        // Too long (12 digits)
        $data = $this->individualKycData();
        $data['nin'] = '123456789012';
        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.kyc.store'), $data);
        $response->assertSessionHasErrors('nin');

        // Non-numeric characters
        $data = $this->individualKycData();
        $data['nin'] = 'abcdefghijk';
        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.kyc.store'), $data);
        $response->assertSessionHasErrors('nin');
    }

    /**
     * Test bank account number validation - must be exactly 10 digits.
     * Validates: Requirements 4.2
     */
    public function test_bank_account_number_must_be_exactly_10_digits(): void
    {
        $merchant = $this->createIndividualMerchant();

        // Too short (9 digits)
        $data = $this->individualKycData();
        $data['bank_account_number'] = '123456789';
        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.kyc.store'), $data);
        $response->assertSessionHasErrors('bank_account_number');

        // Too long (11 digits)
        $data = $this->individualKycData();
        $data['bank_account_number'] = '12345678901';
        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.kyc.store'), $data);
        $response->assertSessionHasErrors('bank_account_number');

        // Non-numeric characters
        $data = $this->individualKycData();
        $data['bank_account_number'] = '123456789a';
        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.kyc.store'), $data);
        $response->assertSessionHasErrors('bank_account_number');
    }

    /**
     * Test file upload validation - rejects oversized files (>5MB).
     * Validates: Requirements 2.4, 2.7, 3.4, 3.7
     */
    public function test_file_upload_validation_rejects_oversized_files(): void
    {
        $merchant = $this->createIndividualMerchant();

        $data = $this->individualKycData();
        $data['government_id'] = UploadedFile::fake()->create('large_file.pdf', 6000, 'application/pdf');

        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.kyc.store'), $data);

        $response->assertSessionHasErrors('government_id');
    }

    /**
     * Test file upload validation - rejects invalid mime type.
     * Validates: Requirements 2.4, 2.7
     */
    public function test_file_upload_validation_rejects_invalid_mime_type(): void
    {
        $merchant = $this->createIndividualMerchant();

        $data = $this->individualKycData();
        $data['government_id'] = UploadedFile::fake()->create('document.txt', 1024, 'text/plain');

        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.kyc.store'), $data);

        $response->assertSessionHasErrors('government_id');
    }

    /**
     * Test kyc_status transitions to "submitted" after successful submission.
     * Validates: Requirements 2.5, 5.2, 5.5
     */
    public function test_kyc_status_transitions_to_submitted_after_successful_submission(): void
    {
        $merchant = $this->createIndividualMerchant();
        $data = $this->individualKycData();

        $this->assertEquals('pending', $merchant->kyc_status);

        $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.kyc.store'), $data);

        $merchant->refresh();
        $this->assertEquals('submitted', $merchant->kyc_status);

        // Verify submitted_at is set
        $kyc = MerchantKyc::where('merchant_id', $merchant->id)->first();
        $this->assertNotNull($kyc);
        $this->assertNotNull($kyc->submitted_at);
    }

    /**
     * Test resubmission from "rejected" state.
     * Validates: Requirements 5.5
     */
    public function test_merchant_can_resubmit_kyc_from_rejected_state(): void
    {
        $merchant = $this->createIndividualMerchant([
            'kyc_status' => 'rejected',
        ]);

        // Create an existing KYC record (from previous submission)
        MerchantKyc::create([
            'merchant_id' => $merchant->id,
            'business_type' => 'individual',
            'bank_name' => 'Old Bank',
            'bank_account_number' => '0000000000',
            'bank_account_name' => 'Old Name',
            'submitted_at' => now()->subDays(5),
        ]);

        $data = $this->individualKycData();

        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.kyc.store'), $data);

        $response->assertRedirect(route('merchant.kyc.create'));

        $merchant->refresh();
        $this->assertEquals('submitted', $merchant->kyc_status);

        // Verify the KYC record was updated with new data
        $kyc = MerchantKyc::where('merchant_id', $merchant->id)->first();
        $this->assertEquals('First Bank', $kyc->bank_name);
    }

    /**
     * Test BVN/NIN encryption at rest.
     * Validates: Requirements 9.3
     */
    public function test_bvn_and_nin_are_encrypted_at_rest(): void
    {
        $merchant = $this->createIndividualMerchant();
        $data = $this->individualKycData();

        $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.kyc.store'), $data);

        $kyc = MerchantKyc::where('merchant_id', $merchant->id)->first();
        $this->assertNotNull($kyc, 'KYC record should exist after submission');

        // Read raw database values (bypass model accessors)
        $rawBvn = \DB::table('merchant_kyc')
            ->where('id', $kyc->id)
            ->value('bvn');
        $rawNin = \DB::table('merchant_kyc')
            ->where('id', $kyc->id)
            ->value('nin');

        // Raw values should differ from plaintext (proving encryption)
        $this->assertNotEquals('12345678901', $rawBvn);
        $this->assertNotEquals('98765432101', $rawNin);

        // Raw values should not be empty
        $this->assertNotEmpty($rawBvn);
        $this->assertNotEmpty($rawNin);

        // Model accessor should return the original plaintext
        $this->assertEquals('12345678901', $kyc->bvn);
        $this->assertEquals('98765432101', $kyc->nin);
    }
}
