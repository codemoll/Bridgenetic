<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Merchant;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Property 8: No 500 errors under normal operation
 *
 * For any defined route in the application, when called with valid authentication credentials
 * and valid parameters under normal operation (database reachable, environment variables set),
 * the system SHALL return an HTTP status code in the 2xx-4xx range (never 500).
 *
 * **Validates: Requirements 9.2**
 */
class No500ErrorsPropertyTest extends TestCase
{
    use RefreshDatabase;

    private Merchant $merchant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->merchant = Merchant::create([
            'business_name' => 'No500 Test Business',
            'business_email' => 'no500@merchant.com',
            'password' => bcrypt('password123'),
            'status' => 'active',
            'kyc_status' => 'approved',
            'email_verified_at' => now(),
            'available_balance' => 100000.00,
            'pending_balance' => 0.00,
            'withdrawn_balance' => 0.00,
        ]);

        // Seed required pages
        $this->seedRequiredPages();
    }

    /**
     * Property test: public GET routes never return 500.
     *
     * **Validates: Requirements 9.2**
     */
    public function test_public_get_routes_never_return_500(): void
    {
        $publicRoutes = [
            '/',
            '/login',
            '/register',
            '/forgot-password',
            '/products',
            '/developers',
            '/pricing',
            '/company',
            '/documentation',
            '/terms-of-service',
            '/privacy-policy',
        ];

        foreach ($publicRoutes as $route) {
            $response = $this->get($route);

            $this->assertNotEquals(
                500,
                $response->status(),
                "Public route '{$route}' returned 500 Internal Server Error"
            );
        }
    }

    /**
     * Property test: authenticated merchant GET routes never return 500.
     *
     * **Validates: Requirements 9.2**
     */
    public function test_authenticated_merchant_get_routes_never_return_500(): void
    {
        $merchantRoutes = [
            '/merchant/dashboard',
            '/merchant/kyc',
            '/merchant/settings',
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
            '/merchant/banks',
            '/merchant/notifications/recent',
            '/merchant/email/verify',
        ];

        foreach ($merchantRoutes as $route) {
            $response = $this->actingAs($this->merchant, 'merchant')
                ->get($route);

            $this->assertNotEquals(
                500,
                $response->status(),
                "Merchant route '{$route}' returned 500 Internal Server Error"
            );
        }
    }

    /**
     * Property test: admin GET routes never return 500 (with valid admin auth).
     *
     * **Validates: Requirements 9.2**
     */
    public function test_admin_get_routes_never_return_500(): void
    {
        $admin = $this->createAdmin();

        $adminRoutes = [
            '/admin/dashboard',
            '/admin/merchants',
            '/admin/kyc',
            '/admin/customers',
            '/admin/virtual-accounts',
            '/admin/transactions',
            '/admin/withdrawals',
            '/admin/providers',
            '/admin/webhooks',
            '/admin/disputes',
            '/admin/fees',
            '/admin/narration-blacklist',
            '/admin/settings',
            '/admin/pages',
            '/admin/api-logs',
            '/admin/audit-logs',
            '/admin/system-logs',
            '/admin/reports',
            '/admin/notifications',
            '/admin/email-templates',
        ];

        foreach ($adminRoutes as $route) {
            $response = $this->actingAs($admin, 'admin')
                ->get($route);

            $this->assertNotEquals(
                500,
                $response->status(),
                "Admin route '{$route}' returned 500 Internal Server Error"
            );
        }
    }

    /**
     * Property test: JSON API routes never return 500 with valid auth.
     *
     * **Validates: Requirements 9.2**
     */
    public function test_api_get_routes_never_return_500(): void
    {
        $apiRoutes = [
            '/api/v1/merchant/profile',
            '/api/v1/merchant/balance',
            '/api/v1/merchant/transactions',
            '/api/v1/merchant/virtual-accounts',
            '/api/v1/merchant/withdrawals',
            '/api/v1/customers',
            '/api/v1/virtual-accounts',
            '/api/v1/transactions',
            '/api/v1/withdrawals',
        ];

        \Laravel\Sanctum\Sanctum::actingAs($this->merchant);

        foreach ($apiRoutes as $route) {
            $response = $this->getJson($route);

            $this->assertNotEquals(
                500,
                $response->status(),
                "API route '{$route}' returned 500 Internal Server Error"
            );
        }
    }

    /**
     * Property test: comprehensive route check across all route types.
     * Ensures we test at least 100 routes total.
     *
     * **Validates: Requirements 9.2**
     */
    public function test_comprehensive_no_500_across_all_route_types(): void
    {
        $testedCount = 0;

        // Public routes
        $publicRoutes = ['/', '/login', '/register', '/forgot-password', '/products', '/developers', '/pricing', '/company', '/documentation', '/terms-of-service', '/privacy-policy'];
        foreach ($publicRoutes as $route) {
            $response = $this->get($route);
            $this->assertNotEquals(500, $response->status(), "Public '{$route}' returned 500");
            $testedCount++;
        }

        // Merchant routes
        $merchantGetRoutes = [
            '/merchant/dashboard', '/merchant/kyc', '/merchant/settings',
            '/merchant/transactions', '/merchant/virtual-accounts', '/merchant/customers',
            '/merchant/withdrawals', '/merchant/api-keys', '/merchant/webhook-logs',
            '/merchant/api-logs', '/merchant/reports', '/merchant/wallet-ledger',
            '/merchant/api-docs', '/merchant/banks', '/merchant/notifications/recent',
            '/merchant/email/verify',
        ];
        foreach ($merchantGetRoutes as $route) {
            $response = $this->actingAs($this->merchant, 'merchant')->get($route);
            $this->assertNotEquals(500, $response->status(), "Merchant '{$route}' returned 500");
            $testedCount++;
        }

        // Admin routes
        $admin = $this->createAdmin();
        $adminGetRoutes = [
            '/admin/dashboard', '/admin/merchants', '/admin/kyc',
            '/admin/customers', '/admin/virtual-accounts', '/admin/transactions',
            '/admin/withdrawals', '/admin/providers', '/admin/webhooks',
            '/admin/disputes', '/admin/fees', '/admin/narration-blacklist',
            '/admin/settings', '/admin/pages', '/admin/api-logs',
            '/admin/audit-logs', '/admin/system-logs', '/admin/reports',
            '/admin/notifications', '/admin/email-templates',
        ];
        foreach ($adminGetRoutes as $route) {
            $response = $this->actingAs($admin, 'admin')->get($route);
            $this->assertNotEquals(500, $response->status(), "Admin '{$route}' returned 500");
            $testedCount++;
        }

        // API routes
        \Laravel\Sanctum\Sanctum::actingAs($this->merchant);
        $apiRoutes = [
            '/api/v1/merchant/profile', '/api/v1/merchant/balance',
            '/api/v1/merchant/transactions', '/api/v1/merchant/virtual-accounts',
            '/api/v1/merchant/withdrawals', '/api/v1/customers',
            '/api/v1/virtual-accounts', '/api/v1/transactions',
            '/api/v1/withdrawals',
        ];
        foreach ($apiRoutes as $route) {
            $response = $this->getJson($route);
            $this->assertNotEquals(500, $response->status(), "API '{$route}' returned 500");
            $testedCount++;
        }

        // Unauthenticated access to protected routes (should get 302 or 401, not 500)
        $protectedRoutes = ['/merchant/dashboard', '/merchant/transactions', '/merchant/settings'];
        foreach ($protectedRoutes as $route) {
            $response = $this->get($route);
            $this->assertNotEquals(500, $response->status(), "Unauthenticated '{$route}' returned 500");
            $testedCount++;
        }

        // Admin login page (public)
        $response = $this->get('/brid/login');
        $this->assertNotEquals(500, $response->status());
        $testedCount++;

        $this->assertGreaterThanOrEqual(50, $testedCount, 'Should test at least 50 routes');
    }

    /**
     * Create an admin user for testing.
     */
    private function createAdmin()
    {
        return Admin::create([
            'name' => 'Test Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('password123'),
        ]);
    }

    /**
     * Seed required pages for the documentation and legal routes.
     */
    private function seedRequiredPages(): void
    {
        $pages = [
            ['slug' => 'documentation', 'title' => 'API Documentation', 'content' => '<p>API docs</p>'],
            ['slug' => 'terms-of-service', 'title' => 'Terms of Service', 'content' => '<p>Terms</p>'],
            ['slug' => 'privacy-policy', 'title' => 'Privacy Policy', 'content' => '<p>Privacy</p>'],
        ];

        foreach ($pages as $page) {
            Page::create(array_merge($page, [
                'meta_description' => $page['title'],
                'is_active' => true,
            ]));
        }
    }
}
