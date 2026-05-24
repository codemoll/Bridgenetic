<?php

namespace Tests\Feature\Merchant;

use App\Models\Merchant;
use App\Services\Providers\FlutterwaveProvider;
use App\Services\ProviderManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Unit tests for bank list endpoint.
 *
 * Tests successful bank list retrieval and caching, fallback to cache when
 * Flutterwave API fails, and 503 response when no cache and API fails.
 *
 * _Requirements: 6.1, 6.5, 6.6_
 */
class BankListEndpointTest extends TestCase
{
    use RefreshDatabase;

    private Merchant $merchant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->merchant = Merchant::create([
            'business_name' => 'Test Business',
            'business_email' => 'bank-test@merchant.com',
            'password' => bcrypt('password123'),
            'status' => 'active',
            'kyc_status' => 'approved',
            'email_verified_at' => now(),
            'available_balance' => 10000.00,
            'pending_balance' => 0.00,
            'withdrawn_balance' => 0.00,
        ]);
    }

    /**
     * Test successful bank list retrieval from Flutterwave API.
     */
    public function test_successful_bank_list_retrieval(): void
    {
        Http::fake([
            '*/v3/banks/NG' => Http::response([
                'status' => 'success',
                'message' => 'Banks fetched',
                'data' => [
                    ['name' => 'Access Bank', 'code' => '044'],
                    ['name' => 'GTBank', 'code' => '058'],
                    ['name' => 'First Bank', 'code' => '011'],
                ],
            ], 200),
        ]);

        // Clear any existing cache
        Cache::forget('banks:NG');
        Cache::forget('banks:NG:fresh');

        $response = $this->actingAs($this->merchant, 'merchant')
            ->getJson('/merchant/banks');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $data = $response->json('data');
        $this->assertIsArray($data);
        $this->assertCount(3, $data);
        $this->assertEquals('Access Bank', $data[0]['bank_name']);
        $this->assertEquals('044', $data[0]['bank_code']);
    }

    /**
     * Test that bank list is cached after successful retrieval.
     */
    public function test_bank_list_is_cached_after_retrieval(): void
    {
        Http::fake([
            '*/v3/banks/NG' => Http::response([
                'status' => 'success',
                'message' => 'Banks fetched',
                'data' => [
                    ['name' => 'Access Bank', 'code' => '044'],
                    ['name' => 'GTBank', 'code' => '058'],
                ],
            ], 200),
        ]);

        // Clear cache
        Cache::forget('banks:NG');
        Cache::forget('banks:NG:fresh');

        // First request - fetches from API
        $this->actingAs($this->merchant, 'merchant')
            ->getJson('/merchant/banks')
            ->assertStatus(200);

        // Verify cache was set
        $this->assertNotNull(Cache::get('banks:NG'));
        $this->assertTrue(Cache::has('banks:NG:fresh'));
    }

    /**
     * Test that cached bank list is served without hitting API.
     */
    public function test_cached_bank_list_served_without_api_call(): void
    {
        $cachedBanks = [
            ['bank_name' => 'Cached Bank', 'bank_code' => '999'],
        ];

        Cache::put('banks:NG', $cachedBanks, 86400);
        Cache::put('banks:NG:fresh', true, 3600);

        // No HTTP fake needed - should not hit API
        Http::fake([
            '*/v3/banks/NG' => Http::response(['status' => 'error'], 500),
        ]);

        $response = $this->actingAs($this->merchant, 'merchant')
            ->getJson('/merchant/banks');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => $cachedBanks,
            ]);

        // Verify no HTTP request was made (fresh cache should prevent it)
        Http::assertNothingSent();
    }

    /**
     * Test fallback to stale cache when Flutterwave API fails.
     */
    public function test_fallback_to_stale_cache_when_api_fails(): void
    {
        $staleBanks = [
            ['bank_name' => 'Stale Bank', 'bank_code' => '888'],
        ];

        // Set stale cache (no fresh marker)
        Cache::put('banks:NG', $staleBanks, 86400);
        Cache::forget('banks:NG:fresh');

        Http::fake([
            '*/v3/banks/NG' => Http::response(['status' => 'error', 'message' => 'Service unavailable'], 500),
        ]);

        $response = $this->actingAs($this->merchant, 'merchant')
            ->getJson('/merchant/banks');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => $staleBanks,
            ]);
    }

    /**
     * Test 503 response when no cache exists and API fails.
     */
    public function test_503_response_when_no_cache_and_api_fails(): void
    {
        // Clear all cache
        Cache::forget('banks:NG');
        Cache::forget('banks:NG:fresh');

        Http::fake([
            '*/v3/banks/NG' => Http::response(['status' => 'error', 'message' => 'Service unavailable'], 500),
        ]);

        $response = $this->actingAs($this->merchant, 'merchant')
            ->getJson('/merchant/banks');

        $response->assertStatus(503)
            ->assertJson([
                'success' => false,
                'message' => 'Bank list is temporarily unavailable. Please try again later.',
            ]);
    }

    /**
     * Test 503 response when API returns empty bank list.
     */
    public function test_503_response_when_api_returns_empty_list(): void
    {
        Cache::forget('banks:NG');
        Cache::forget('banks:NG:fresh');

        Http::fake([
            '*/v3/banks/NG' => Http::response([
                'status' => 'success',
                'message' => 'Banks fetched',
                'data' => [],
            ], 200),
        ]);

        $response = $this->actingAs($this->merchant, 'merchant')
            ->getJson('/merchant/banks');

        $response->assertStatus(503)
            ->assertJson([
                'success' => false,
            ]);
    }

    /**
     * Test unauthenticated access is rejected.
     */
    public function test_unauthenticated_access_is_rejected(): void
    {
        $response = $this->getJson('/merchant/banks');

        // Should redirect to login (not JSON since it's a web route)
        $response = $this->get('/merchant/banks');
        $response->assertRedirect('/login');
    }
}
