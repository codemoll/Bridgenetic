<?php

namespace Tests\Feature;

use App\Models\Merchant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Property 5: Unverified merchant route blocking
 *
 * For any route protected by the EnsureEmailIsVerified middleware, when accessed by a merchant
 * whose email_verified_at is null, the system SHALL redirect to merchant.email.verify.notice
 * with HTTP 302 status.
 *
 * **Validates: Requirements 3.3**
 */
class UnverifiedMerchantBlockingPropertyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Routes protected by the verified.email middleware that require email verification.
     * These are GET routes that an unverified merchant should be blocked from accessing.
     */
    private array $emailVerifiedRoutes = [
        '/merchant/dashboard',
        '/merchant/kyc',
        '/merchant/settings',
        '/merchant/banks',
        '/merchant/verify-bank-account',
        '/merchant/transactions',
        '/merchant/virtual-accounts',
        '/merchant/customers',
        '/merchant/withdrawals',
        '/merchant/api-keys',
        '/merchant/webhook-logs',
        '/merchant/api-logs',
        '/merchant/reports',
        '/merchant/wallet-ledger',
        '/merchant/api-docs',
        '/merchant/notifications/recent',
    ];

    /**
     * Property test: unverified merchants are always redirected to email verification notice.
     * Tests all protected routes with multiple unverified merchant configurations.
     *
     * **Validates: Requirements 3.3**
     */
    public function test_unverified_merchants_are_always_redirected_to_verification_notice(): void
    {
        $testedCount = 0;

        // Generate multiple unverified merchant configurations
        $merchantConfigs = $this->generateUnverifiedMerchantConfigs(8);

        foreach ($merchantConfigs as $configIndex => $config) {
            $merchant = Merchant::create(array_merge([
                'business_name' => 'Unverified Business ' . $configIndex,
                'business_email' => "unverified{$configIndex}@test.com",
                'password' => bcrypt('password123'),
                'available_balance' => 10000.00,
                'pending_balance' => 0.00,
                'withdrawn_balance' => 0.00,
                'email_verified_at' => null, // Always unverified
            ], $config));

            foreach ($this->emailVerifiedRoutes as $route) {
                $response = $this->actingAs($merchant, 'merchant')
                    ->get($route);

                $response->assertRedirect(
                    route('merchant.email.verify.notice'),
                    "Unverified merchant (config #{$configIndex}) should be redirected from '{$route}' to email verification notice"
                );

                $testedCount++;
            }
        }

        $this->assertGreaterThanOrEqual(100, $testedCount, 'Should test at least 100 route/merchant combinations');
    }

    /**
     * Test that POST routes also block unverified merchants.
     *
     * **Validates: Requirements 3.3**
     */
    public function test_unverified_merchants_blocked_from_post_routes(): void
    {
        $merchant = Merchant::create([
            'business_name' => 'Unverified Post Test',
            'business_email' => 'unverified-post@test.com',
            'password' => bcrypt('password123'),
            'status' => 'active',
            'kyc_status' => 'approved',
            'email_verified_at' => null,
            'available_balance' => 10000.00,
            'pending_balance' => 0.00,
            'withdrawn_balance' => 0.00,
        ]);

        $postRoutes = [
            '/merchant/kyc' => ['bvn' => '12345678901'],
            '/merchant/virtual-accounts' => ['customer_id' => 1],
            '/merchant/customers' => ['name' => 'Test', 'email' => 'test@test.com'],
            '/merchant/withdrawals' => ['amount' => 1000, 'bank_code' => '044', 'account_number' => '0123456789'],
        ];

        foreach ($postRoutes as $route => $data) {
            $response = $this->actingAs($merchant, 'merchant')
                ->post($route, $data);

            $response->assertRedirect(
                route('merchant.email.verify.notice'),
                "Unverified merchant should be redirected from POST '{$route}' to email verification notice"
            );
        }
    }

    /**
     * Test that routes NOT requiring email verification are still accessible.
     * (Negative test to ensure we're not over-blocking)
     *
     * **Validates: Requirements 3.3**
     */
    public function test_unverified_merchants_can_access_verification_routes(): void
    {
        $merchant = Merchant::create([
            'business_name' => 'Unverified Access Test',
            'business_email' => 'unverified-access@test.com',
            'password' => bcrypt('password123'),
            'status' => 'active',
            'kyc_status' => 'pending',
            'email_verified_at' => null,
            'available_balance' => 0.00,
            'pending_balance' => 0.00,
            'withdrawn_balance' => 0.00,
        ]);

        // The email verification notice page should be accessible
        $response = $this->actingAs($merchant, 'merchant')
            ->get('/merchant/email/verify');

        // Should NOT redirect to itself (would be infinite loop)
        $this->assertNotEquals(302, $response->status(), 'Verification notice page should be accessible to unverified merchants');
    }

    /**
     * Generate various unverified merchant configurations for property testing.
     */
    private function generateUnverifiedMerchantConfigs(int $count): array
    {
        $statuses = ['active', 'inactive', 'suspended', 'frozen'];
        $kycStatuses = ['pending', 'submitted', 'approved', 'rejected'];

        $configs = [];
        for ($i = 0; $i < $count; $i++) {
            $configs[] = [
                'status' => $statuses[$i % count($statuses)],
                'kyc_status' => $kycStatuses[$i % count($kycStatuses)],
            ];
        }

        return $configs;
    }
}
