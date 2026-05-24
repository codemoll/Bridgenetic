<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Merchant\UpdateProfileRequest;
use App\Http\Requests\Merchant\UpdatePasswordRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Display the settings page with merchant data, recent webhook logs, and notification preferences.
     */
    public function index(): View
    {
        $merchant = auth()->guard('merchant')->user();
        $merchant->load('kyc');

        // Load recent webhook logs (last 5)
        $webhookLogs = $merchant->webhookLogs()
            ->latest()
            ->take(5)
            ->get();

        // Load notification preferences (defaults if not set)
        $notificationPreferences = $merchant->notification_preferences ?? [
            'deposits' => true,
            'withdrawals' => true,
            'failed_webhooks' => true,
        ];

        return view('merchant.settings', compact('merchant', 'webhookLogs', 'notificationPreferences'));
    }

    /**
     * Update the merchant's business profile.
     */
    public function updateProfile(UpdateProfileRequest $request): RedirectResponse
    {
        $merchant = auth()->guard('merchant')->user();

        $merchant->update($request->validated());

        return redirect()->back()->with('success', 'Profile updated successfully.');
    }

    /**
     * Update the merchant's password.
     */
    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $merchant = auth()->guard('merchant')->user();

        if (!Hash::check($request->current_password, $merchant->password)) {
            return redirect()->back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $merchant->update([
            'password' => Hash::make($request->new_password),
        ]);

        return redirect()->back()->with('success', 'Password updated successfully.');
    }

    /**
     * Update the merchant's webhook URL.
     */
    public function updateWebhook(Request $request): RedirectResponse
    {
        $request->validate([
            'webhook_url' => ['required', 'url'],
        ]);

        $merchant = auth()->guard('merchant')->user();

        $merchant->update([
            'webhook_url' => $request->webhook_url,
        ]);

        return redirect()->back()->with('success', 'Webhook URL updated successfully.');
    }

    /**
     * Update the merchant's notification preferences.
     */
    public function updateNotifications(Request $request): RedirectResponse
    {
        $merchant = auth()->guard('merchant')->user();

        $merchant->update([
            'notification_preferences' => [
                'deposits' => $request->boolean('deposits'),
                'withdrawals' => $request->boolean('withdrawals'),
                'failed_webhooks' => $request->boolean('failed_webhooks'),
            ],
        ]);

        return redirect()->back()->with('success', 'Notification preferences updated successfully.');
    }

    /**
     * Send a test webhook to the merchant's configured webhook URL.
     */
    public function testWebhook(): RedirectResponse
    {
        $merchant = auth()->guard('merchant')->user();

        if (empty($merchant->webhook_url)) {
            return redirect()->back()->with('error', 'No webhook URL configured. Please set a webhook URL first.');
        }

        try {
            $response = Http::timeout(10)->post($merchant->webhook_url, [
                'event' => 'test',
                'timestamp' => now()->toIso8601String(),
                'data' => [
                    'message' => 'Test webhook from Bridgenetic',
                ],
            ]);

            if ($response->successful()) {
                return redirect()->back()->with('success', 'Test webhook sent successfully. Response: HTTP ' . $response->status());
            }

            return redirect()->back()->with('error', 'Webhook test failed. Response: HTTP ' . $response->status());
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Webhook test failed: ' . $e->getMessage());
        }
    }
}
