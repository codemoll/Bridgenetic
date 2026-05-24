<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Merchant;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    use ApiResponse;

    public function register(Request $request)
    {
        $validated = $request->validate([
            'business_name' => 'required|string|max:255',
            'business_email' => 'required|email|unique:merchants,business_email',
            'phone' => 'nullable|string|max:20',
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
        ]);

        // Generate email verification token
        $verificationToken = Str::random(64);

        $merchant = Merchant::create([
            ...$validated,
            'password' => $validated['password'],
            'status' => 'inactive',
            'email_verification_token' => $verificationToken,
        ]);

        // Send verification email (queued, non-blocking)
        try {
            $verificationUrl = url('/merchant/email/verify/' . $verificationToken);

            \App\Jobs\SendEmailNotification::dispatch(
                $merchant->business_email,
                'email-verification',
                [
                    'merchant_name' => $merchant->business_name,
                    'verification_url' => $verificationUrl,
                ],
                $merchant->business_name
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Failed to dispatch verification email for API registration', [
                'merchant_id' => $merchant->id,
                'error' => $e->getMessage(),
            ]);
        }

        $token = $merchant->createToken('auth-token')->plainTextToken;

        return $this->success([
            'merchant' => $merchant->only('id', 'business_name', 'business_email', 'status'),
            'token' => $token,
            'email_verification_required' => true,
        ], 'Registration successful. Please verify your email address.', 201);
    }

    public function login(Request $request)
    {
        $request->validate([
            'business_email' => 'required|email',
            'password' => 'required',
        ]);

        $ip = $request->ip();

        // Check if IP is currently locked out
        if (\App\Services\LoginThrottleService::isLockedOut($ip, 'api')) {
            $seconds = \App\Services\LoginThrottleService::lockoutSecondsRemaining($ip, 'api');
            return $this->error("Too many login attempts. Please try again in {$seconds} seconds.", null, 429);
        }

        $merchant = Merchant::where('business_email', $request->business_email)->first();

        if (!$merchant || !Hash::check($request->password, $merchant->password)) {
            // Record failed attempt (triggers admin notification on lockout)
            \App\Services\LoginThrottleService::recordFailedAttempt($ip, 'api', 60);
            return $this->error('Invalid credentials', null, 401);
        }

        \App\Services\LoginThrottleService::clearAttempts($ip, 'api');

        $token = $merchant->createToken('auth-token')->plainTextToken;

        return $this->success([
            'merchant' => $merchant->only('id', 'business_name', 'business_email', 'status', 'available_balance'),
            'token' => $token,
        ], 'Login successful');
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return $this->success(null, 'Logged out successfully');
    }

    public function forgotPassword(Request $request)
    {
        $request->validate(['business_email' => 'required|email|exists:merchants,business_email']);

        $merchant = Merchant::where('business_email', $request->business_email)->first();

        if ($merchant) {
            // Generate a simple reset token and store it
            $token = Str::random(64);
            \DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $merchant->business_email],
                ['token' => Hash::make($token), 'created_at' => now()]
            );

            // Send password reset email using template (queued, non-blocking)
            $resetUrl = url('/reset-password?token=' . $token . '&email=' . urlencode($merchant->business_email));

            $sent = \App\Services\EmailService::sendTemplate(
                $merchant->business_email,
                'password-reset',
                [
                    'merchant_name' => $merchant->business_name,
                    'reset_url' => $resetUrl,
                ],
                $merchant->business_name
            );

            // Fallback to inline HTML if template fails
            if (!$sent) {
                $siteName = \App\Models\SystemSetting::get('site_name', config('app.name', 'Bridgenetic'));
                $subject = "Reset your password - {$siteName}";
                $body = '<p style="color:#ffffff;font-size:20px;font-weight:700;margin:0 0 8px;">Reset Your Password</p>'
                    . '<p style="color:#94a3b8;font-size:14px;margin:0 0 20px;">Set a new password for your account.</p>'
                    . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 16px;">Hello ' . e($merchant->business_name) . ',</p>'
                    . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 16px;">We received a request to reset your account password. Use the button below to set a new one:</p>'
                    . '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:24px 0;"><tr><td style="border-radius:8px;background-color:#4f46e5;"><a href="' . $resetUrl . '" style="display:inline-block;padding:14px 36px;color:#ffffff;font-size:14px;font-weight:600;text-decoration:none;">Reset Password</a></td></tr></table>'
                    . '<p style="color:#94a3b8;font-size:13px;line-height:1.5;margin:0;">This link will expire in 1 hour. If you did not request this, please ignore this email.</p>';

                \App\Services\EmailService::send($merchant->business_email, $subject, \App\Services\EmailService::wrapInLayoutPublic($body, $subject), $merchant->business_name);
            }
        }

        // Always return success to prevent email enumeration
        return $this->success(null, 'If the email exists, a password reset link has been sent.');
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'business_email' => 'required|email',
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        // Verify the reset token exists and is valid
        $resetRecord = \DB::table('password_reset_tokens')
            ->where('email', $request->business_email)
            ->first();

        if (!$resetRecord) {
            return $this->error('Invalid or expired reset token', null, 422);
        }

        // Verify token matches (tokens are stored hashed)
        if (!Hash::check($request->token, $resetRecord->token)) {
            return $this->error('Invalid or expired reset token', null, 422);
        }

        // Check token expiry (1 hour)
        if (now()->diffInMinutes($resetRecord->created_at) > 60) {
            \DB::table('password_reset_tokens')->where('email', $request->business_email)->delete();
            return $this->error('Reset token has expired. Please request a new one.', null, 422);
        }

        $merchant = Merchant::where('business_email', $request->business_email)->firstOrFail();
        $merchant->update(['password' => $request->password]);

        // Delete the used token
        \DB::table('password_reset_tokens')->where('email', $request->business_email)->delete();

        return $this->success(null, 'Password reset successful');
    }
}
