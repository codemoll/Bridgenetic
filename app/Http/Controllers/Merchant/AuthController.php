<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\Merchant;
use App\Services\EmailService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::guard('merchant')->check()) {
            return redirect()->route('merchant.dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'business_email' => 'required|email',
            'password' => 'required',
        ]);

        $ip = $request->ip();

        // Check if IP is currently locked out
        if (\App\Services\LoginThrottleService::isLockedOut($ip, 'merchant')) {
            $seconds = \App\Services\LoginThrottleService::lockoutSecondsRemaining($ip, 'merchant');
            return back()->withErrors([
                'business_email' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ]);
        }

        if (Auth::guard('merchant')->attempt(['business_email' => $credentials['business_email'], 'password' => $credentials['password']], $request->remember)) {
            $merchant = Auth::guard('merchant')->user();

            // Block suspended/frozen merchants from logging in
            if (in_array($merchant->status, ['suspended', 'frozen'])) {
                Auth::guard('merchant')->logout();
                $request->session()->invalidate();
                $statusMessage = $merchant->status === 'suspended'
                    ? 'Your account has been suspended. Please contact support for assistance.'
                    : 'Your account has been frozen. Please contact support for assistance.';
                return back()->withErrors(['business_email' => $statusMessage]);
            }

            \App\Services\LoginThrottleService::clearAttempts($ip, 'merchant');
            $request->session()->regenerate();

            // Send login alert email (queued, non-blocking)
            try {
                $userAgent = $request->header('User-Agent', 'Unknown');
                $browser = $this->parseBrowserFromUserAgent($userAgent);

                \App\Jobs\SendEmailNotification::dispatch(
                    $merchant->business_email,
                    'login-alert',
                    [
                        'merchant_name' => $merchant->business_name,
                        'ip_address' => $ip,
                        'location' => 'Unknown',
                        'browser' => $browser,
                        'login_time' => now()->format('M d, Y h:i A T'),
                    ],
                    $merchant->business_name
                );
            } catch (\Throwable $e) {
                // Never block login for email failures
                \Illuminate\Support\Facades\Log::warning('Failed to dispatch login-alert email', [
                    'error' => $e->getMessage(),
                ]);
            }

            return redirect()->intended(route('merchant.dashboard'));
        }

        // Record failed attempt (triggers admin notification on lockout)
        \App\Services\LoginThrottleService::recordFailedAttempt($ip, 'merchant', 60);

        return back()->withErrors(['business_email' => 'Invalid credentials'])->onlyInput('business_email');
    }

    public function showRegister()
    {
        if (Auth::guard('merchant')->check()) {
            return redirect()->route('merchant.dashboard');
        }
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'business_name' => 'required|string|max:255',
            'business_email' => ['required', 'email', 'unique:merchants,business_email', new \App\Rules\BusinessEmail],
            'phone' => 'required|string|max:20',
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
            'business_type' => 'required|in:individual,registered_business',
            'business_category' => 'required|string|max:255',
            'business_address' => 'required|string|max:255',
            'city' => 'required|string|max:100',
            'state' => 'required|string|max:100',
            'country' => 'required|string|max:100',
        ]);

        // Generate email verification token
        $verificationToken = Str::random(64);

        $merchant = Merchant::create([
            ...$validated,
            'status' => 'inactive',
            'kyc_status' => 'pending',
            'email_verification_token' => $verificationToken,
        ]);

        // Send verification email (never block registration if email fails)
        try {
            $this->sendVerificationEmail($merchant);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Failed to send verification email during registration', [
                'merchant_id' => $merchant->id,
                'email' => $merchant->business_email,
                'error' => $e->getMessage(),
            ]);
        }

        // Notify admins of new merchant registration (never block registration)
        try {
            \App\Services\NotificationService::notifyMerchantRegistration($merchant);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Failed to notify admins of new registration', [
                'merchant_id' => $merchant->id,
                'error' => $e->getMessage(),
            ]);
        }

        Auth::guard('merchant')->login($merchant);

        return redirect()->route('merchant.email.verify.notice');
    }

    /**
     * Show the email verification notice page.
     */
    public function showVerificationNotice()
    {
        $merchant = Auth::guard('merchant')->user();

        if ($merchant->email_verified_at) {
            return redirect()->route('merchant.dashboard');
        }

        return view('auth.verify-email', ['merchant' => $merchant]);
    }

    /**
     * Verify the merchant's email address.
     */
    public function verifyEmail(Request $request, string $token)
    {
        $merchant = Merchant::where('email_verification_token', $token)->first();

        if (!$merchant) {
            return redirect()->route('login')->with('error', 'Invalid or expired verification link. Please request a new one.');
        }

        $merchant->update([
            'email_verified_at' => now(),
            'email_verification_token' => null,
        ]);

        // Log in the merchant if not already
        if (!Auth::guard('merchant')->check()) {
            Auth::guard('merchant')->login($merchant);
        }

        return redirect()->route('merchant.dashboard')->with('success', 'Email verified successfully! Your account is now active.');
    }

    /**
     * Resend the email verification link.
     */
    public function resendVerification()
    {
        $merchant = Auth::guard('merchant')->user();

        if ($merchant->email_verified_at) {
            return redirect()->route('merchant.dashboard');
        }

        // Generate new token
        $token = Str::random(64);
        $merchant->update(['email_verification_token' => $token]);

        try {
            $this->sendVerificationEmail($merchant);
            return redirect()->back()->with('success', 'A new verification link has been sent to your email address.');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Failed to resend verification email', [
                'merchant_id' => $merchant->id,
                'error' => $e->getMessage(),
            ]);
            return redirect()->back()->with('error', 'Unable to send verification email at this time. Please try again later.');
        }
    }

    /**
     * Send the verification email to the merchant.
     */
    private function sendVerificationEmail(Merchant $merchant): void
    {
        $verificationUrl = route('merchant.email.verify', ['token' => $merchant->email_verification_token]);
        $siteName = \App\Models\SystemSetting::get('site_name', config('app.name', 'Bridgenetic'));

        // Try template first, fall back to inline
        $sent = EmailService::sendTemplate($merchant->business_email, 'email-verification', [
            'merchant_name' => $merchant->business_name,
            'verification_url' => $verificationUrl,
        ], $merchant->business_name);

        if (!$sent) {
            // Fallback: send inline email
            $subject = "Verify your email address - {$siteName}";
            $body = '<p style="color:#ffffff;font-size:20px;font-weight:700;margin:0 0 8px;letter-spacing:-0.5px;">Verify Your Email Address</p>'
                . '<p style="color:#94a3b8;font-size:14px;margin:0 0 20px;">Confirm your email to activate your account.</p>'
                . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 16px;">Hello ' . e($merchant->business_name) . ',</p>'
                . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 16px;">Please verify your email address to complete your account setup. Click the button below to confirm:</p>'
                . '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:24px 0;"><tr><td style="border-radius:8px;background-color:#4f46e5;"><a href="' . $verificationUrl . '" style="display:inline-block;padding:14px 36px;color:#ffffff;font-size:14px;font-weight:600;text-decoration:none;">Verify Email Address</a></td></tr></table>'
                . '<p style="color:#94a3b8;font-size:13px;line-height:1.5;margin:0 0 8px;">This link will expire in 24 hours.</p>'
                . '<p style="color:#94a3b8;font-size:13px;line-height:1.5;margin:0;">If you did not create an account, you can safely ignore this email.</p>';

            EmailService::send($merchant->business_email, $subject, EmailService::wrapInLayoutPublic($body, $subject), $merchant->business_name);
        }
    }

    public function logout(Request $request)
    {
        Auth::guard('merchant')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    /**
     * Send a password reset link to the merchant's email.
     */
    public function sendResetLink(Request $request)
    {
        $request->validate([
            'business_email' => 'required|email',
        ]);

        $merchant = Merchant::where('business_email', $request->business_email)->first();

        if ($merchant) {
            // Generate token
            $token = Str::random(64);

            // Store token in password_reset_tokens table
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $merchant->business_email],
                ['token' => Hash::make($token), 'created_at' => now()]
            );

            // Send reset email using template (queued)
            $resetUrl = route('password.reset', ['token' => $token]) . '?email=' . urlencode($merchant->business_email);

            $sent = EmailService::sendTemplate($merchant->business_email, 'password-reset', [
                'merchant_name' => $merchant->business_name,
                'reset_url' => $resetUrl,
            ], $merchant->business_name);

            // Fallback to inline HTML if template fails
            if (!$sent) {
                $siteName = \App\Models\SystemSetting::get('site_name', config('app.name', 'Bridgenetic'));
                $subject = "Reset your password - {$siteName}";
                $body = '<p style="color:#ffffff;font-size:20px;font-weight:700;margin:0 0 8px;">Reset Your Password</p>'
                    . '<p style="color:#94a3b8;font-size:14px;margin:0 0 20px;">Set a new password for your account.</p>'
                    . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 16px;">Hello ' . e($merchant->business_name) . ',</p>'
                    . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 16px;">We received a request to reset your account password. Use the button below to set a new one:</p>'
                    . '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:24px 0;"><tr><td style="border-radius:8px;background-color:#4f46e5;"><a href="' . $resetUrl . '" style="display:inline-block;padding:14px 36px;color:#ffffff;font-size:14px;font-weight:600;text-decoration:none;">Reset Password</a></td></tr></table>'
                    . '<p style="color:#94a3b8;font-size:13px;line-height:1.5;margin:0 0 8px;">This link will expire in 1 hour.</p>'
                    . '<p style="color:#94a3b8;font-size:13px;line-height:1.5;margin:0;">If you did not request this, please ignore this email.</p>';

                EmailService::send($merchant->business_email, $subject, EmailService::wrapInLayoutPublic($body, $subject), $merchant->business_name);
            }
        }

        // Always redirect with success to prevent email enumeration
        return redirect()->route('password.request')->with('success', 'sent');
    }

    /**
     * Show the reset password form.
     */
    public function showResetPassword(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    /**
     * Handle the password reset.
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
            'business_email' => 'required|email',
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
        ]);

        // Find the reset token
        $record = DB::table('password_reset_tokens')
            ->where('email', $request->business_email)
            ->first();

        if (!$record) {
            return back()->withErrors(['business_email' => 'No password reset request found for this email.']);
        }

        // Verify token
        if (!Hash::check($request->token, $record->token)) {
            return back()->withErrors(['token' => 'This password reset link is invalid or has already been used.']);
        }

        // Check expiration (60 minutes)
        if (now()->diffInMinutes($record->created_at) > 60) {
            DB::table('password_reset_tokens')->where('email', $request->business_email)->delete();
            return back()->withErrors(['token' => 'This password reset link has expired. Please request a new one.']);
        }

        // Reset the password
        $merchant = Merchant::where('business_email', $request->business_email)->first();

        if (!$merchant) {
            return back()->withErrors(['business_email' => 'No account found with this email address.']);
        }

        $merchant->update(['password' => Hash::make($request->password)]);

        // Delete the used token
        DB::table('password_reset_tokens')->where('email', $request->business_email)->delete();

        return redirect()->route('login')->with('success', 'Your password has been reset successfully. You can now sign in with your new password.');
    }

    /**
     * Parse browser name from User-Agent string.
     */
    private function parseBrowserFromUserAgent(string $userAgent): string
    {
        if (str_contains($userAgent, 'Firefox')) {
            return 'Firefox';
        } elseif (str_contains($userAgent, 'Edg')) {
            return 'Microsoft Edge';
        } elseif (str_contains($userAgent, 'Chrome')) {
            return 'Chrome';
        } elseif (str_contains($userAgent, 'Safari')) {
            return 'Safari';
        } elseif (str_contains($userAgent, 'Opera') || str_contains($userAgent, 'OPR')) {
            return 'Opera';
        }

        return 'Unknown Browser';
    }
}
