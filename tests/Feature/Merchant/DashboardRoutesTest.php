<?php

namespace Tests\Feature\Merchant;

use App\Models\Merchant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardRoutesTest extends TestCase
{
    use RefreshDatabase;

    private Merchant $merchant;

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
            'available_balance' => 10000.00,
            'pending_balance' => 0.00,
            'withdrawn_balance' => 0.00,
        ]);
    }

    public function test_authenticated_merchant_can_access_dashboard(): void
    {
        $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/dashboard')
            ->assertStatus(200);
    }

    public function test_authenticated_merchant_can_access_transactions(): void
    {
        $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/transactions')
            ->assertStatus(200);
    }

    public function test_authenticated_merchant_can_access_virtual_accounts(): void
    {
        $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/virtual-accounts')
            ->assertStatus(200);
    }

    public function test_authenticated_merchant_can_access_customers(): void
    {
        $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/customers')
            ->assertStatus(200);
    }

    public function test_authenticated_merchant_can_access_withdrawals(): void
    {
        $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/withdrawals')
            ->assertStatus(200);
    }

    public function test_authenticated_merchant_can_access_api_keys(): void
    {
        $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/api-keys')
            ->assertStatus(200);
    }

    public function test_authenticated_merchant_can_access_webhook_logs(): void
    {
        $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/webhook-logs')
            ->assertStatus(200);
    }

    public function test_authenticated_merchant_can_access_api_logs(): void
    {
        $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/api-logs')
            ->assertStatus(200);
    }

    public function test_authenticated_merchant_can_access_reports(): void
    {
        $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/reports')
            ->assertStatus(200);
    }

    public function test_authenticated_merchant_can_access_wallet_ledger(): void
    {
        $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/wallet-ledger')
            ->assertStatus(200);
    }

    public function test_authenticated_merchant_can_access_settings(): void
    {
        $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/settings')
            ->assertStatus(200);
    }

    public function test_authenticated_merchant_can_access_api_docs(): void
    {
        $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/api-docs')
            ->assertStatus(200);
    }

    public function test_unauthenticated_user_is_redirected_to_login(): void
    {
        $this->get('/merchant/dashboard')
            ->assertRedirect('/login');
    }
}
