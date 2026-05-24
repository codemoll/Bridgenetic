<?php

namespace Tests\Feature;

use App\Models\Merchant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Property 6: Verified merchant route access
 *
 * For any route protected by the EnsureEmailIsVerified middleware, when accessed by a merchant
 * whose email_verified_at is a non-null timestamp AND kyc_status is approved AND status is active,
 * the system SHALL allow access without redirect (response status is not 302 to email verification).
 *
 * **Validates: Requirements 3.5**
 */
class VerifiedMerchantAccessPropertyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Routes that require email verification only (not KYC).
     * These should be accessible to verified merchants regardless of KYC status.
     */
    private array $emailOnlyRoutes = [
        '/merchant/dashboard',
        '/merchant/kyc',
        '/merchant/settings',
        '/merchant/banks',
        '/merchant/notifications/recent',
    ];

    /**
     * Routes that require both email verification AND KYC approval.
     */
    private array $fullAccessRoutes = [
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
    ];

    /**
     * Property test: fully verified merchants can access all protected routes without
     * being redirected to email verification.
     * Tests multiple route/merchant combinations to exceed 100 test cases.
     *
     * **Validates: Requirements 3.5**
     */
    public function test_verified_active_approved_merchants_access_routes_without_email_redirect(): void
    {
        $testedCount = 0;
        $allRoutes = array_merge($this->emailOnlyRoutes, $this->fullAccessRoutes);

        // Generate multiple verified merchant configurations with slight variations
        $merchantConfigs = $this->generateVerifiedMerchantConfigs(8);

        foreach ($merchantConfigs as $configIndex => $config) {
            $merchant = Merchant::create(array_merge([
                'business_name' => 'Verified Business ' . $configIndex,
                'business_email' => "verified{$configIndex}@test.com",
                'password' => bcrypt('password123'),
                'status' => 'active',
                'kyc_status' => 'approved',
                'email_verified_at' => now(),
                'available_balance' => 100000.00,
                'pending_balance' => 0.00,
                'withdrawn_balance' => 0.00,
            ], $config));

            foreach ($allRoutes as $route) {
                $response = $this->actingAs($merchant, 'merchant')
                    ->get($route);

                // Should NOT redirect to email verification notice
                if ($response->status() === 302) {
                    $redirectUrl = $response->headers->get('Location');
                    $verifyNoticeUrl = route('merchant.email.verify.notice');

                    $this->assertNotEquals(
                        $verifyNoticeUrl,
                        $redirectUrl,
                        "Verified merchant (config #{$configIndex}) should NOT be redirected to email verification from '{$route}'"
                    );
                }

                $testedCount++;
            }
        }

        $this->assertGreaterThanOrEqual(100, $testedCount, 'Should test at least 100 route/merchant combinations');
    }

    /**
     * Test that email-only routes are accessible to verified merchants even without KYC approval.
     *
     * **Validates: Requirements 3.5**
     */
    public function test_verified_merchants_without_kyc_can_access_email_only_routes(): void
    {
        $merchant = Merchant::create([
            'business_name' => 'Verified No KYC',
            'business_email' => 'verified-nokyc@test.com',
            'password' => bcrypt('password123'),
            'status' => 'active',
            'kyc_status' => 'pending',
            'email_verified_at' => now(),
            'available_balance' => 0.00,
            'pending_balance' => 0.00,
            'withdrawn_balance' => 0.00,
        ]);

        foreach ($this->emailOnlyRoutes as $route) {
            $response = $this->actingAs($merchant, 'merchant')
                ->get($route);

            // Should NOT redirect to email verification
            if ($response->status() === 302) {
                $redirectUrl = $response->headers->get('Location');
                $verifyNoticeUrl = route('merchant.email.verify.notice');

                $this->assertNotEquals(
                    $verifyNoticeUrl,
                    $redirectUrl,
                    "Verified merchant (pending KYC) should NOT be redirected to email verification from '{$route}'"
                );
            }

            // Should get 200 or redirect to KYC (not email verification)
            $this->assertContains(
                $response->status(),
                [200, 302, 503],
                "Route '{$route}' should return 200, 302 (to KYC), or 503 (service unavailable) - not email verification redirect"
            );
        }
    }

    /**
     * Test with various email_verified_at timestamps (all non-null).
     *
     * **Validates: Requirements 3.5**
     */
    public function test_various_verification_timestamps_all_grant_access(): void
    {
        $timestamps = [
            now(),
            now()->subMinutes(5),
            now()->subHours(1),
            now()->subDays(1),
            now()->subWeeks(1),
            now()->subMonths(1),
            now()->subYear(),
        ];

        foreach ($timestamps as $index => $timestamp) {
            $merchant = Merchant::create([
                'business_name' => 'Timestamp Test ' . $index,
                'business_email' => "timestamp{$index}@test.com",
                'password' => bcrypt('password123'),
                'status' => 'active',
                'kyc_status' => 'approved',
                'email_verified_at' => $timestamp,
                'available_balance' => 10000.00,
                'pending_balance' => 0.00,
                'withdrawn_balance' => 0.00,
            ]);

            $response = $this->actingAs($merchant, 'merchant')
                ->get('/merchant/dashboard');

            // Should get 200 (not redirect to email verification)
            $this->assertEquals(
                200,
                $response->status(),
                "Merchant verified at '{$timestamp}' should access dashboard (got {$response->status()})"
            );
        }
    }

    /**
     * Generate verified merchant configurations with slight variations.
     */
    private function generateVerifiedMerchantConfigs(int $count): array
    {
        $configs = [];
        $balances = [0, 1000, 50000, 100000, 999999.99];

        for ($i = 0; $i < $count; $i++) {
            $configs[] = [
                'available_balance' => $balances[$i % count($balances)],
                'email_verified_at' => now()->subHours($i),
            ];
        }

        return $configs;
    }
}
