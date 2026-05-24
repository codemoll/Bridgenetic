<?php

namespace Tests\Feature\Merchant;

use App\Models\Merchant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    private Merchant $merchant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->merchant = Merchant::create([
            'business_name' => 'Test Business',
            'business_email' => 'merchant@test.com',
            'phone' => '08012345678',
            'password' => Hash::make('OldPassword1'),
            'status' => 'active',
            'kyc_status' => 'approved',
            'email_verified_at' => now(),
            'webhook_url' => 'https://example.com/webhook',
        ]);
    }

    /**
     * Test update profile with valid data succeeds.
     */
    public function test_update_profile_with_valid_data_succeeds(): void
    {
        $response = $this->actingAs($this->merchant, 'merchant')
            ->put(route('merchant.settings.profile'), [
                'business_name' => 'Updated Business Name',
                'phone' => '09087654321',
                'webhook_url' => 'https://newdomain.com/webhook',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('merchants', [
            'id' => $this->merchant->id,
            'business_name' => 'Updated Business Name',
            'phone' => '09087654321',
            'webhook_url' => 'https://newdomain.com/webhook',
        ]);
    }

    /**
     * Test update profile with invalid data returns errors.
     */
    public function test_update_profile_with_invalid_data_returns_errors(): void
    {
        $response = $this->actingAs($this->merchant, 'merchant')
            ->put(route('merchant.settings.profile'), [
                'business_name' => '', // required field left empty
                'phone' => '09087654321',
            ]);

        $response->assertSessionHasErrors('business_name');

        // Ensure the database was not updated
        $this->assertDatabaseHas('merchants', [
            'id' => $this->merchant->id,
            'business_name' => 'Test Business',
        ]);
    }

    /**
     * Test password change with correct current password succeeds.
     */
    public function test_password_change_with_correct_current_password_succeeds(): void
    {
        $response = $this->actingAs($this->merchant, 'merchant')
            ->put(route('merchant.settings.password'), [
                'current_password' => 'OldPassword1',
                'new_password' => 'NewPassword2',
                'new_password_confirmation' => 'NewPassword2',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Verify the new password works
        $this->merchant->refresh();
        $this->assertTrue(Hash::check('NewPassword2', $this->merchant->password));
    }

    /**
     * Test password change with wrong current password fails.
     */
    public function test_password_change_with_wrong_current_password_fails(): void
    {
        $response = $this->actingAs($this->merchant, 'merchant')
            ->put(route('merchant.settings.password'), [
                'current_password' => 'WrongPassword1',
                'new_password' => 'NewPassword2',
                'new_password_confirmation' => 'NewPassword2',
            ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('current_password');

        // Verify the password was NOT changed
        $this->merchant->refresh();
        $this->assertTrue(Hash::check('OldPassword1', $this->merchant->password));
    }

    /**
     * Test password complexity requirements enforced.
     */
    public function test_password_complexity_requirements_enforced(): void
    {
        // Too short, no uppercase, no number
        $response = $this->actingAs($this->merchant, 'merchant')
            ->put(route('merchant.settings.password'), [
                'current_password' => 'OldPassword1',
                'new_password' => 'short',
                'new_password_confirmation' => 'short',
            ]);

        $response->assertSessionHasErrors('new_password');

        // Verify the password was NOT changed
        $this->merchant->refresh();
        $this->assertTrue(Hash::check('OldPassword1', $this->merchant->password));
    }
}
