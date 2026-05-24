<?php

namespace App\Services;

use App\Models\SystemSetting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

/**
 * Two-Factor Authentication (TOTP) service stub.
 *
 * Provides 2FA readiness with TOTP secret generation, verification,
 * and a configurable system setting to enable/disable enforcement.
 * Full TOTP implementation (QR code generation, time-based OTP validation)
 * can be added when 2FA is activated.
 */
class TwoFactorAuthService
{
    /**
     * Check if 2FA enforcement is enabled system-wide.
     */
    public function isEnabled(): bool
    {
        return (bool) SystemSetting::get('two_factor_enabled', false);
    }

    /**
     * Generate a new TOTP secret for the given user (admin or merchant).
     *
     * The secret is stored encrypted in the database.
     *
     * @param Model $user The admin or merchant model instance
     * @return string The plain TOTP secret (shown once to the user for setup)
     */
    public function generateSecret(Model $user): string
    {
        $secret = Str::upper(Str::random(32));

        $user->update([
            'totp_secret' => Crypt::encryptString($secret),
        ]);

        return $secret;
    }

    /**
     * Verify a TOTP code against the user's stored secret.
     *
     * Stub implementation — returns false until a TOTP library
     * (e.g., pragmarx/google2fa) is integrated.
     *
     * @param Model $user The admin or merchant model instance
     * @param string $code The 6-digit TOTP code to verify
     * @return bool Whether the code is valid
     */
    public function verify(Model $user, string $code): bool
    {
        if (!$user->totp_secret || !$user->totp_enabled) {
            return false;
        }

        // Stub: Full TOTP verification requires a library like pragmarx/google2fa.
        // When implemented, decrypt the secret and validate the time-based code:
        // $secret = Crypt::decryptString($user->totp_secret);
        // return Google2FA::verifyKey($secret, $code);

        return false;
    }

    /**
     * Enable 2FA for a user after they have verified their TOTP setup.
     *
     * @param Model $user The admin or merchant model instance
     * @return void
     */
    public function enable(Model $user): void
    {
        $user->update(['totp_enabled' => true]);
    }

    /**
     * Disable 2FA for a user.
     *
     * @param Model $user The admin or merchant model instance
     * @return void
     */
    public function disable(Model $user): void
    {
        $user->update([
            'totp_enabled' => false,
            'totp_secret' => null,
        ]);
    }

    /**
     * Check if a user has 2FA set up (secret generated).
     *
     * @param Model $user The admin or merchant model instance
     * @return bool
     */
    public function isSetUp(Model $user): bool
    {
        return !empty($user->totp_secret) && $user->totp_enabled;
    }
}
