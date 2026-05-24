<?php

namespace Tests\Unit;

use App\Models\Admin;
use App\Models\AdminNotification;
use App\Models\SystemSetting;
use App\Services\LoginThrottleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class LoginThrottleServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create an admin so notifications can be created
        Admin::create([
            'name' => 'Test Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
        ]);
    }

    public function test_is_not_locked_out_initially(): void
    {
        $this->assertFalse(LoginThrottleService::isLockedOut('192.168.1.1', 'merchant'));
    }

    public function test_is_not_locked_out_after_fewer_than_max_attempts(): void
    {
        $ip = '192.168.1.2';

        // Record 4 failed attempts (below default threshold of 5)
        for ($i = 0; $i < 4; $i++) {
            LoginThrottleService::recordFailedAttempt($ip, 'merchant', 60);
        }

        $this->assertFalse(LoginThrottleService::isLockedOut($ip, 'merchant'));
    }

    public function test_is_locked_out_after_exceeding_max_attempts(): void
    {
        $ip = '192.168.1.3';

        // Record 5 failed attempts (meets default threshold of 5)
        for ($i = 0; $i < 5; $i++) {
            LoginThrottleService::recordFailedAttempt($ip, 'merchant', 60);
        }

        $this->assertTrue(LoginThrottleService::isLockedOut($ip, 'merchant'));
    }

    public function test_lockout_seconds_remaining_returns_positive_value_when_locked(): void
    {
        $ip = '192.168.1.4';

        for ($i = 0; $i < 6; $i++) {
            LoginThrottleService::recordFailedAttempt($ip, 'merchant', 60);
        }

        $seconds = LoginThrottleService::lockoutSecondsRemaining($ip, 'merchant');
        $this->assertGreaterThan(0, $seconds);
        $this->assertLessThanOrEqual(60, $seconds);
    }

    public function test_clear_attempts_resets_lockout(): void
    {
        $ip = '192.168.1.5';

        // Lock out the IP
        for ($i = 0; $i < 6; $i++) {
            LoginThrottleService::recordFailedAttempt($ip, 'merchant', 60);
        }

        $this->assertTrue(LoginThrottleService::isLockedOut($ip, 'merchant'));

        // Clear attempts
        LoginThrottleService::clearAttempts($ip, 'merchant');

        $this->assertFalse(LoginThrottleService::isLockedOut($ip, 'merchant'));
    }

    public function test_admin_notification_created_on_lockout(): void
    {
        $ip = '10.0.0.1';

        // Record enough attempts to trigger lockout
        for ($i = 0; $i < 5; $i++) {
            LoginThrottleService::recordFailedAttempt($ip, 'merchant', 60);
        }

        // Verify admin notification was created
        $this->assertDatabaseHas('admin_notifications', [
            'title' => 'Login Lockout: Merchant',
            'type' => 'warning',
        ]);

        $notification = AdminNotification::where('title', 'Login Lockout: Merchant')->first();
        $this->assertStringContains($ip, $notification->message);
    }

    public function test_admin_notification_created_for_admin_guard_lockout(): void
    {
        $ip = '10.0.0.2';

        for ($i = 0; $i < 5; $i++) {
            LoginThrottleService::recordFailedAttempt($ip, 'admin', 60);
        }

        $this->assertDatabaseHas('admin_notifications', [
            'title' => 'Login Lockout: Admin',
            'type' => 'warning',
        ]);

        $notification = AdminNotification::where('title', 'Login Lockout: Admin')->first();
        $this->assertStringContains($ip, $notification->message);
    }

    public function test_different_guards_have_separate_throttle_keys(): void
    {
        $ip = '10.0.0.3';

        // Lock out merchant guard
        for ($i = 0; $i < 6; $i++) {
            LoginThrottleService::recordFailedAttempt($ip, 'merchant', 60);
        }

        // Admin guard should not be locked out
        $this->assertTrue(LoginThrottleService::isLockedOut($ip, 'merchant'));
        $this->assertFalse(LoginThrottleService::isLockedOut($ip, 'admin'));
    }

    public function test_different_ips_have_separate_throttle_tracking(): void
    {
        $ip1 = '10.0.0.4';
        $ip2 = '10.0.0.5';

        // Lock out IP1
        for ($i = 0; $i < 6; $i++) {
            LoginThrottleService::recordFailedAttempt($ip1, 'merchant', 60);
        }

        // IP2 should not be locked out
        $this->assertTrue(LoginThrottleService::isLockedOut($ip1, 'merchant'));
        $this->assertFalse(LoginThrottleService::isLockedOut($ip2, 'merchant'));
    }

    /**
     * Helper to assert a string contains a substring.
     */
    private function assertStringContains(string $needle, string $haystack): void
    {
        $this->assertTrue(
            str_contains($haystack, $needle),
            "Failed asserting that '{$haystack}' contains '{$needle}'"
        );
    }
}
