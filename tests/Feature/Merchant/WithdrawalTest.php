<?php

namespace Tests\Feature\Merchant;

use App\Models\Merchant;
use App\Models\WalletLedger;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WithdrawalTest extends TestCase
{
    use RefreshDatabase;

    private function createMerchant(array $overrides = []): Merchant
    {
        return Merchant::create(array_merge([
            'business_name' => 'Test Business',
            'business_email' => 'test@example.com',
            'phone' => '08012345678',
            'password' => 'password123',
            'status' => 'active',
            'kyc_status' => 'approved',
            'email_verified_at' => now(),
            'available_balance' => 100000,
            'pending_balance' => 0,
            'withdrawn_balance' => 0,
        ], $overrides));
    }

    private function validWithdrawalData(array $overrides = []): array
    {
        return array_merge([
            'bank_name' => 'Access Bank',
            'account_number' => '0123456789',
            'account_name' => 'John Doe',
            'amount' => 50000,
        ], $overrides);
    }

    /**
     * Test valid withdrawal creates record, debits balance, creates ledger entry.
     */
    public function test_valid_withdrawal_creates_record_debits_balance_and_creates_ledger_entry(): void
    {
        $merchant = $this->createMerchant(['available_balance' => 100000]);

        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.withdrawals.store'), $this->validWithdrawalData([
                'amount' => 50000,
            ]));

        $response->assertRedirect(route('merchant.withdrawals'));
        $response->assertSessionHas('success');

        // Assert balance decreased by amount + fee (50000 + 50 = 50050)
        $merchant->refresh();
        $this->assertEquals(49950.00, (float) $merchant->available_balance);
        $this->assertEquals(50000.00, (float) $merchant->pending_balance);

        // Assert withdrawal record exists with status pending
        $this->assertDatabaseHas('withdrawals', [
            'merchant_id' => $merchant->id,
            'amount' => 50000,
            'fee' => 50,
            'status' => 'pending',
            'bank_name' => 'Access Bank',
            'account_number' => '0123456789',
            'account_name' => 'John Doe',
        ]);

        // Assert wallet_ledger entry exists
        $this->assertDatabaseHas('wallet_ledgers', [
            'merchant_id' => $merchant->id,
            'type' => 'debit',
            'amount' => 50050,
        ]);
    }

    /**
     * Test insufficient funds returns error without creating withdrawal.
     */
    public function test_insufficient_funds_returns_error_without_creating_withdrawal(): void
    {
        $merchant = $this->createMerchant(['available_balance' => 1000]);

        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.withdrawals.store'), $this->validWithdrawalData([
                'amount' => 50000,
            ]));

        $response->assertRedirect();
        $response->assertSessionHas('error');

        // Assert no withdrawal was created
        $this->assertDatabaseMissing('withdrawals', [
            'merchant_id' => $merchant->id,
        ]);

        // Assert balance unchanged
        $merchant->refresh();
        $this->assertEquals(1000.00, (float) $merchant->available_balance);
    }

    /**
     * Test inactive merchant cannot submit withdrawal.
     */
    public function test_inactive_merchant_cannot_submit_withdrawal(): void
    {
        $merchant = $this->createMerchant([
            'status' => 'inactive',
            'available_balance' => 100000,
            'business_email' => 'inactive@example.com',
        ]);

        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.withdrawals.store'), $this->validWithdrawalData());

        $response->assertRedirect();
        $response->assertSessionHas('error');

        // Assert no withdrawal was created
        $this->assertDatabaseMissing('withdrawals', [
            'merchant_id' => $merchant->id,
        ]);
    }

    /**
     * Test validation: account_number must be 10 digits.
     */
    public function test_account_number_must_be_10_digits(): void
    {
        $merchant = $this->createMerchant([
            'business_email' => 'digits@example.com',
        ]);

        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.withdrawals.store'), $this->validWithdrawalData([
                'account_number' => '012345678', // 9 digits
            ]));

        $response->assertSessionHasErrors('account_number');
    }

    /**
     * Test validation: amount min 1000 max 10000000.
     */
    public function test_amount_must_be_within_allowed_range(): void
    {
        $merchant = $this->createMerchant([
            'business_email' => 'range@example.com',
        ]);

        // Test below minimum (500)
        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.withdrawals.store'), $this->validWithdrawalData([
                'amount' => 500,
            ]));

        $response->assertSessionHasErrors('amount');

        // Test above maximum (20000000)
        $response = $this->actingAs($merchant, 'merchant')
            ->post(route('merchant.withdrawals.store'), $this->validWithdrawalData([
                'amount' => 20000000,
            ]));

        $response->assertSessionHasErrors('amount');
    }
}
