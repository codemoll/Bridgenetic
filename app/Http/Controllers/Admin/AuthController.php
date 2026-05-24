<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Services\LoginThrottleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Show the PIN entry page (security gate).
     */
    public function showPin(Request $request)
    {
        // If already PIN-verified and logged in, go to dashboard
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }

        // If already PIN-verified, go to login form
        if (session('admin_pin_verified')) {
            return redirect()->route('admin.login-form');
        }

        return view('admin.auth.pin');
    }

    /**
     * Verify the access PIN.
     */
    public function verifyPin(Request $request)
    {
        $request->validate([
            'pin' => 'required|string|size:6',
        ]);

        $ip = $request->ip();
        $cacheKey = 'admin_pin_lockout_' . md5($ip);
        $attemptsKey = 'admin_pin_attempts_' . md5($ip);

        // Read lockout settings from database
        $maxAttempts = (int) SystemSetting::get('admin_pin_max_attempts', '5');
        $lockoutMinutes = (int) SystemSetting::get('admin_pin_lockout_minutes', '5');

        // Check if locked out
        if (Cache::has($cacheKey)) {
            $seconds = Cache::get($cacheKey) - now()->timestamp;
            if ($seconds > 0) {
                return response()->json([
                    'success' => false,
                    'locked' => true,
                    'message' => 'Too many failed attempts. Please try again in ' . ceil($seconds / 60) . ' minute(s).',
                    'seconds' => $seconds,
                ], 429);
            }
            Cache::forget($cacheKey);
            Cache::forget($attemptsKey);
        }

        // Read hashed PIN from database, fall back to env/default
        $storedHashedPin = SystemSetting::get('admin_access_pin');
        $pinValid = false;

        if ($storedHashedPin) {
            // PIN is stored hashed in the database — use Hash::check
            $pinValid = Hash::check($request->pin, $storedHashedPin);
        } else {
            // No hashed PIN in DB (first time / legacy) — fall back to plain comparison with env/default
            $fallbackPin = config('app.admin_access_pin', '199609');
            $pinValid = ($request->pin === $fallbackPin);
        }

        if ($pinValid) {
            // Clear attempts on success
            Cache::forget($attemptsKey);
            Cache::forget($cacheKey);

            // Set session flag
            session(['admin_pin_verified' => true]);

            return response()->json([
                'success' => true,
                'redirect' => route('admin.login-form'),
            ]);
        }

        // Record failed attempt
        $attempts = Cache::get($attemptsKey, 0) + 1;
        Cache::put($attemptsKey, $attempts, now()->addMinutes(10));

        // Lock out after max failed attempts
        if ($attempts >= $maxAttempts) {
            $lockoutSeconds = $lockoutMinutes * 60;
            Cache::put($cacheKey, now()->addMinutes($lockoutMinutes)->timestamp, now()->addMinutes($lockoutMinutes));
            return response()->json([
                'success' => false,
                'locked' => true,
                'message' => 'Too many failed attempts. Please try again in ' . $lockoutMinutes . ' minutes.',
                'seconds' => $lockoutSeconds,
            ], 429);
        }

        return response()->json([
            'success' => false,
            'locked' => false,
            'message' => 'Invalid access code',
            'remaining' => $maxAttempts - $attempts,
        ]);
    }

    /**
     * Show the actual login form (only if PIN verified).
     */
    public function showLogin(Request $request)
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }

        // Require PIN verification first
        if (!session('admin_pin_verified')) {
            return redirect()->route('admin.login');
        }

        return view('admin.auth.login');
    }

    /**
     * Handle login form submission.
     */
    public function login(Request $request)
    {
        // Require PIN verification
        if (!session('admin_pin_verified')) {
            return redirect()->route('admin.login');
        }

        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $ip = $request->ip();

        // Check if IP is currently locked out
        if (LoginThrottleService::isLockedOut($ip, 'admin')) {
            $seconds = LoginThrottleService::lockoutSecondsRemaining($ip, 'admin');
            return back()->withErrors([
                'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ]);
        }

        if (Auth::guard('admin')->attempt($credentials, $request->remember)) {
            LoginThrottleService::clearAttempts($ip, 'admin');
            $request->session()->regenerate();
            return redirect()->intended(route('admin.dashboard'));
        }

        // Record failed attempt (triggers admin notification on lockout)
        LoginThrottleService::recordFailedAttempt($ip, 'admin', 60);

        return back()->withErrors(['email' => 'Invalid credentials']);
    }

    /**
     * Handle logout.
     */
    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('admin.login');
    }
}
