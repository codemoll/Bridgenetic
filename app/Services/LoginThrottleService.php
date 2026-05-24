<?php

namespace App\Services;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\RateLimiter;

class LoginThrottleService
{
    /**
     * Check if the given IP is currently locked out.
     *
     * @param string $ip The IP address to check
     * @param string $guard The authentication guard (e.g., 'merchant', 'admin')
     * @return bool True if the IP is locked out
     */
    public static function isLockedOut(string $ip, string $guard = 'merchant'): bool
    {
        $maxAttempts = (int) SystemSetting::get('max_login_attempts', 5);
        $key = self::throttleKey($ip, $guard);

        return RateLimiter::tooManyAttempts($key, $maxAttempts);
    }

    /**
     * Get the number of seconds remaining until the lockout expires.
     *
     * @param string $ip The IP address
     * @param string $guard The authentication guard
     * @return int Seconds remaining
     */
    public static function lockoutSecondsRemaining(string $ip, string $guard = 'merchant'): int
    {
        $key = self::throttleKey($ip, $guard);

        return RateLimiter::availableIn($key);
    }

    /**
     * Record a failed login attempt for the given IP.
     * If the threshold is exceeded, creates an admin notification.
     *
     * @param string $ip The IP address
     * @param string $guard The authentication guard
     * @param int $decaySeconds Lockout duration in seconds (default: 60)
     */
    public static function recordFailedAttempt(string $ip, string $guard = 'merchant', int $decaySeconds = 60): void
    {
        $key = self::throttleKey($ip, $guard);
        $maxAttempts = (int) SystemSetting::get('max_login_attempts', 5);

        RateLimiter::hit($key, $decaySeconds);

        // If this hit caused the lockout (attempts now exceed threshold), notify admins
        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            self::notifyAdminsOfLockout($ip, $guard);
        }
    }

    /**
     * Clear the failed login attempts for the given IP (on successful login).
     *
     * @param string $ip The IP address
     * @param string $guard The authentication guard
     */
    public static function clearAttempts(string $ip, string $guard = 'merchant'): void
    {
        $key = self::throttleKey($ip, $guard);

        RateLimiter::clear($key);
    }

    /**
     * Generate the throttle key for the given IP and guard.
     *
     * @param string $ip The IP address
     * @param string $guard The authentication guard
     * @return string The throttle key
     */
    private static function throttleKey(string $ip, string $guard): string
    {
        return "{$guard}-login:{$ip}";
    }

    /**
     * Create an admin notification when an IP is locked out due to excessive failed login attempts.
     *
     * @param string $ip The locked-out IP address
     * @param string $guard The authentication guard
     */
    private static function notifyAdminsOfLockout(string $ip, string $guard): void
    {
        $guardLabel = ucfirst($guard);

        NotificationService::notifyAllAdminsStatic(
            title: "Login Lockout: {$guardLabel}",
            message: "IP address {$ip} has been locked out for 60 seconds after exceeding the maximum failed login attempts on the {$guardLabel} login.",
            type: 'warning',
            link: '/brid/audit-logs'
        );
    }
}
