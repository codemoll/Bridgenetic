<?php

namespace Tests\Feature\Merchant;

use App\Models\ApiKey;
use App\Models\Merchant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiKeyTest extends TestCase
{
    use RefreshDatabase;

    private Merchant $merchant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->merchant = Merchant::create([
            'business_name' => 'Test Business',
            'business_email' => 'test@example.com',
            'phone' => '08012345678',
            'password' => bcrypt('password123'),
            'status' => 'active',
            'kyc_status' => 'approved',
            'available_balance' => 100000.00,
            'pending_balance' => 0,
            'withdrawn_balance' => 0,
            'email_verified_at' => now(),
        ]);
    }

    public function test_generate_test_key_creates_key_with_correct_prefix(): void
    {
        $response = $this->actingAs($this->merchant, 'merchant')
            ->post(route('merchant.api-keys.generate'), ['type' => 'test']);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $response->assertSessionHas('plain_secret');

        $plainSecret = session('plain_secret');
        $this->assertStringStartsWith('gw_secret_', $plainSecret);

        $this->assertDatabaseHas('api_keys', [
            'merchant_id' => $this->merchant->id,
            'is_active' => true,
        ]);

        // Verify the key in the database has the correct prefix
        $apiKey = ApiKey::where('merchant_id', $this->merchant->id)
            ->where('is_active', true)
            ->first();
        $this->assertStringStartsWith('gw_test_', $apiKey->key);
    }

    public function test_generate_live_key_creates_key_with_correct_prefix_and_updates_merchant(): void
    {
        $response = $this->actingAs($this->merchant, 'merchant')
            ->post(route('merchant.api-keys.generate'), ['type' => 'live']);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $response->assertSessionHas('plain_secret');

        $plainSecret = session('plain_secret');
        $this->assertStringStartsWith('gw_secret_', $plainSecret);

        // Verify the key in the database has the correct prefix
        $apiKey = ApiKey::where('merchant_id', $this->merchant->id)
            ->where('is_active', true)
            ->first();
        $this->assertStringStartsWith('gw_live_', $apiKey->key);

        // Verify merchant's api_key column is updated to the key (not the secret)
        $this->merchant->refresh();
        $this->assertEquals($apiKey->key, $this->merchant->api_key);
    }

    public function test_generating_new_key_deactivates_all_previous_active_keys(): void
    {
        // Generate first test key
        $this->actingAs($this->merchant, 'merchant')
            ->post(route('merchant.api-keys.generate'), ['type' => 'test']);

        $firstKey = ApiKey::where('merchant_id', $this->merchant->id)->first();
        $this->assertTrue($firstKey->is_active);

        // Generate second test key
        $this->actingAs($this->merchant, 'merchant')
            ->post(route('merchant.api-keys.generate'), ['type' => 'test']);

        // First key should now be inactive
        $firstKey->refresh();
        $this->assertFalse($firstKey->is_active);

        // Second key should be active
        $secondKey = ApiKey::where('merchant_id', $this->merchant->id)
            ->where('is_active', true)
            ->first();
        $this->assertNotNull($secondKey);
        $this->assertNotEquals($firstKey->id, $secondKey->id);
    }

    public function test_generating_key_deactivates_keys_of_all_types(): void
    {
        // Generate a test key
        $this->actingAs($this->merchant, 'merchant')
            ->post(route('merchant.api-keys.generate'), ['type' => 'test']);

        $testKey = ApiKey::where('merchant_id', $this->merchant->id)
            ->where('is_active', true)
            ->first();
        $this->assertNotNull($testKey);

        // Generate a live key — should deactivate the test key too
        $this->actingAs($this->merchant, 'merchant')
            ->post(route('merchant.api-keys.generate'), ['type' => 'live']);

        $testKey->refresh();
        $this->assertFalse($testKey->is_active);

        // Only one active key should exist (the live one)
        $activeKeys = ApiKey::where('merchant_id', $this->merchant->id)
            ->where('is_active', true)
            ->count();
        $this->assertEquals(1, $activeKeys);
    }

    public function test_revoke_sets_is_active_to_false(): void
    {
        // Generate a key first
        $this->actingAs($this->merchant, 'merchant')
            ->post(route('merchant.api-keys.generate'), ['type' => 'test']);

        $apiKey = ApiKey::where('merchant_id', $this->merchant->id)->first();
        $this->assertTrue($apiKey->is_active);

        // Revoke the key
        $response = $this->actingAs($this->merchant, 'merchant')
            ->post(route('merchant.api-keys.revoke', $apiKey));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $apiKey->refresh();
        $this->assertFalse($apiKey->is_active);
    }

    public function test_regenerate_deactivates_old_and_creates_new_of_same_type(): void
    {
        // Generate a live key
        $this->actingAs($this->merchant, 'merchant')
            ->post(route('merchant.api-keys.generate'), ['type' => 'live']);

        $oldKey = ApiKey::where('merchant_id', $this->merchant->id)
            ->where('is_active', true)
            ->first();

        // Regenerate the key
        $response = $this->actingAs($this->merchant, 'merchant')
            ->post(route('merchant.api-keys.regenerate', $oldKey));

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $response->assertSessionHas('plain_secret');

        // Old key should be inactive
        $oldKey->refresh();
        $this->assertFalse($oldKey->is_active);

        // New key should be active and of the same type (live)
        $newKey = ApiKey::where('merchant_id', $this->merchant->id)
            ->where('is_active', true)
            ->where('key', 'like', 'gw_live_%')
            ->first();
        $this->assertNotNull($newKey);
        $this->assertNotEquals($oldKey->id, $newKey->id);

        // Merchant api_key should be updated to the new key
        $this->merchant->refresh();
        $this->assertEquals($newKey->key, $this->merchant->api_key);

        // Audit trail should be logged
        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => get_class($this->merchant),
            'auditable_id' => $this->merchant->id,
            'action' => 'api_key_generated',
        ]);
    }

    public function test_inactive_merchant_cannot_generate_keys(): void
    {
        $this->merchant->update(['status' => 'inactive']);

        $response = $this->actingAs($this->merchant, 'merchant')
            ->post(route('merchant.api-keys.generate'), ['type' => 'test']);

        $response->assertRedirect();
        $response->assertSessionHas('error');

        // No key should be created
        $this->assertDatabaseMissing('api_keys', [
            'merchant_id' => $this->merchant->id,
        ]);
    }

    public function test_revoke_not_available_for_already_revoked_keys(): void
    {
        // Generate and then revoke a key
        $this->actingAs($this->merchant, 'merchant')
            ->post(route('merchant.api-keys.generate'), ['type' => 'test']);

        $apiKey = ApiKey::where('merchant_id', $this->merchant->id)->first();
        $apiKey->update(['is_active' => false]);

        // Try to revoke again
        $response = $this->actingAs($this->merchant, 'merchant')
            ->post(route('merchant.api-keys.revoke', $apiKey));

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    public function test_regenerate_not_available_for_already_revoked_keys(): void
    {
        // Generate and then revoke a key
        $this->actingAs($this->merchant, 'merchant')
            ->post(route('merchant.api-keys.generate'), ['type' => 'live']);

        $apiKey = ApiKey::where('merchant_id', $this->merchant->id)->first();
        $apiKey->update(['is_active' => false]);

        // Try to regenerate
        $response = $this->actingAs($this->merchant, 'merchant')
            ->post(route('merchant.api-keys.regenerate', $apiKey));

        $response->assertRedirect();
        $response->assertSessionHas('error');

        // No new key should be created (only the original revoked one exists)
        $activeKeys = ApiKey::where('merchant_id', $this->merchant->id)
            ->where('is_active', true)
            ->count();
        $this->assertEquals(0, $activeKeys);
    }
}
