<?php

namespace Tests\Feature\Gating;

use App\Models\Merchant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MerchantGatingTest extends TestCase
{
    use RefreshDatabase;

    private function createInactiveMerchant(array $overrides = []): Merchant
    {
        return Merchant::create(array_merge([
            'business_name' => 'Inactive Business',
            'business_email' => 'inactive@example.com',
            'phone' => '08012345678',
            'password' => bcrypt('Password1'),
            'status' => 'inactive',
            'kyc_status' => 'pending',
            'available_balance' => 100000.00,
            'pending_balance' => 0,
            'withdrawn_balance' => 0,
        ], $overrides));
    }

    private function createActiveMerchant(array $overrides = []): Merchant
    {
        return Merchant::create(array_merge([
            'business_name' => 'Active Business',
            'business_email' => 'active@example.com',
            'phone' => '08098765432',
            'password' => bcrypt('Password1'),
            'status' => 'active',
            'kyc_status' => 'approved',
            'email_verified_at' => now(),
            'available_balance' => 100000.00,
            'pending_balance' => 0,
            'withdrawn_balance' => 0,
        ], $overrides));
    }

    /**
     * Test inactive merchant without verified email is redirected to email verification notice.
     * Validates: Requirements 3.3, 3.6
     */
    public function test_inactive_merchant_without_verified_email_is_redirected_to_verification(): void
    {
        $merchant = $this->createInactiveMerchant();

        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.api-keys.generate'), ['type' => 'test']);

        $response->assertRedirect(route('merchant.email.verify.notice'));

        // Verify no API key was created
        $this->assertDatabaseMissing('api_keys', [
            'merchant_id' => $merchant->id,
        ]);
    }

    /**
     * Test inactive merchant with verified email cannot generate API keys (gated by KYC middleware).
     * Validates: Requirements 7.2
     */
    public function test_inactive_merchant_cannot_generate_api_keys(): void
    {
        $merchant = $this->createInactiveMerchant(['email_verified_at' => now()]);

        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.api-keys.generate'), ['type' => 'test']);

        // KYC middleware redirects to KYC form since kyc_status is 'pending'
        $response->assertRedirect(route('merchant.kyc.create'));

        // Verify no API key was created
        $this->assertDatabaseMissing('api_keys', [
            'merchant_id' => $merchant->id,
        ]);
    }

    /**
     * Test inactive merchant without verified email cannot initiate withdrawals (redirected to verification).
     * Validates: Requirements 3.3, 3.6
     */
    public function test_inactive_merchant_without_verified_email_cannot_initiate_withdrawals(): void
    {
        $merchant = $this->createInactiveMerchant();

        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.withdrawals.store'), [
                'bank_name' => 'Access Bank',
                'account_number' => '0123456789',
                'account_name' => 'John Doe',
                'amount' => 50000,
            ]);

        $response->assertRedirect(route('merchant.email.verify.notice'));

        // Verify no withdrawal was created
        $this->assertDatabaseMissing('withdrawals', [
            'merchant_id' => $merchant->id,
        ]);
    }

    /**
     * Test inactive merchant with verified email cannot initiate withdrawals (gated by KYC middleware).
     * Validates: Requirements 7.3
     */
    public function test_inactive_merchant_cannot_initiate_withdrawals(): void
    {
        $merchant = $this->createInactiveMerchant(['email_verified_at' => now()]);

        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.withdrawals.store'), [
                'bank_name' => 'Access Bank',
                'account_number' => '0123456789',
                'account_name' => 'John Doe',
                'amount' => 50000,
            ]);

        // KYC middleware redirects to KYC form since kyc_status is 'pending'
        $response->assertRedirect(route('merchant.kyc.create'));

        // Verify no withdrawal was created
        $this->assertDatabaseMissing('withdrawals', [
            'merchant_id' => $merchant->id,
        ]);
    }

    /**
     * Test active merchant can generate API keys.
     * Validates: Requirements 7.4
     */
    public function test_active_merchant_can_generate_api_keys(): void
    {
        $merchant = $this->createActiveMerchant();

        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.api-keys.generate'), ['type' => 'test']);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $response->assertSessionHas('plain_secret');

        // Verify API key was created
        $this->assertDatabaseHas('api_keys', [
            'merchant_id' => $merchant->id,
            'is_active' => true,
        ]);
    }

    /**
     * Test active merchant can initiate withdrawals.
     * Validates: Requirements 7.4
     */
    public function test_active_merchant_can_initiate_withdrawals(): void
    {
        $merchant = $this->createActiveMerchant();

        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.withdrawals.store'), [
                'bank_name' => 'Access Bank',
                'account_number' => '0123456789',
                'account_name' => 'John Doe',
                'amount' => 50000,
            ]);

        $response->assertRedirect(route('merchant.withdrawals'));
        $response->assertSessionHas('success');

        // Verify withdrawal was created
        $this->assertDatabaseHas('withdrawals', [
            'merchant_id' => $merchant->id,
            'amount' => 50000,
            'status' => 'pending',
        ]);
    }
}
