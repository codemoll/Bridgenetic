<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Traits\Auditable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SettingsController extends Controller
{
    use Auditable;
    /**
     * Settings grouped by category/tab.
     */
    protected array $settingsConfig = [
        'general' => [
            'site_name' => ['default' => 'Bridgenetic', 'type' => 'string'],
            'site_logo' => ['default' => '/logowhite.png', 'type' => 'file'],
            'contact_email' => ['default' => '', 'type' => 'email'],
            'support_phone' => ['default' => '', 'type' => 'string'],
        ],
        'platform' => [
            'default_provider' => ['default' => 'flutterwave', 'type' => 'string'],
            'fallback_provider' => ['default' => 'flutterwave', 'type' => 'string'],
            'platform_fee_percentage' => ['default' => '1.5', 'type' => 'decimal'],
            'platform_fee_flat' => ['default' => '10', 'type' => 'decimal'],
            'platform_fee_cap' => ['default' => '0', 'type' => 'decimal'],
            'provider_fee_percentage' => ['default' => '0', 'type' => 'decimal'],
            'provider_fee_fixed' => ['default' => '0', 'type' => 'decimal'],
            'withdrawal_fee' => ['default' => '50', 'type' => 'decimal'],
            'min_withdrawal' => ['default' => '1000', 'type' => 'decimal'],
            'max_withdrawal' => ['default' => '10000000', 'type' => 'decimal'],
            'currency' => ['default' => 'NGN', 'type' => 'string'],
        ],
        'email' => [
            'email_provider' => ['default' => 'smtp', 'type' => 'string'],
            'email_fallback' => ['default' => '', 'type' => 'string'],
            'mail_mailer' => ['default' => 'smtp', 'type' => 'string'],
            'mail_host' => ['default' => '', 'type' => 'string'],
            'mail_port' => ['default' => '587', 'type' => 'integer'],
            'mail_username' => ['default' => '', 'type' => 'string'],
            'mail_password' => ['default' => '', 'type' => 'password'],
            'mail_encryption' => ['default' => 'tls', 'type' => 'string'],
            'mail_from_address' => ['default' => '', 'type' => 'email'],
            'mail_from_name' => ['default' => '', 'type' => 'string'],
            'cyberpanel_api_key' => ['default' => '', 'type' => 'password'],
            'cyberpanel_from_address' => ['default' => '', 'type' => 'email'],
            'cyberpanel_from_name' => ['default' => '', 'type' => 'string'],
        ],
        'notifications' => [
            'email_notifications' => ['default' => '1', 'type' => 'boolean'],
            'sms_notifications' => ['default' => '0', 'type' => 'boolean'],
            'email_on_new_merchant' => ['default' => '1', 'type' => 'boolean'],
            'email_on_kyc_submission' => ['default' => '1', 'type' => 'boolean'],
            'email_on_withdrawal_request' => ['default' => '1', 'type' => 'boolean'],
            'email_on_failed_transaction' => ['default' => '1', 'type' => 'boolean'],
            'email_on_dispute' => ['default' => '1', 'type' => 'boolean'],
            'sms_on_critical_alert' => ['default' => '0', 'type' => 'boolean'],
        ],
        'security' => [
            'session_timeout' => ['default' => '30', 'type' => 'integer'],
            'max_login_attempts' => ['default' => '5', 'type' => 'integer'],
            'ip_whitelist' => ['default' => '', 'type' => 'text'],
            'two_factor_enabled' => ['default' => '0', 'type' => 'boolean'],
        ],
        'api' => [
            'api_rate_limit' => ['default' => '60', 'type' => 'integer'],
            'webhook_max_retries' => ['default' => '4', 'type' => 'integer'],
            'webhook_retry_delays' => ['default' => '1,5,15,30', 'type' => 'string'],
            'api_version' => ['default' => 'v1', 'type' => 'string'],
        ],
        'maintenance' => [
            'maintenance_mode' => ['default' => '0', 'type' => 'boolean'],
            'maintenance_message' => ['default' => 'We are currently performing scheduled maintenance. Please check back soon.', 'type' => 'text'],
        ],
        'access_security' => [
            'admin_access_pin' => ['default' => '', 'type' => 'pin'],
            'admin_pin_lockout_minutes' => ['default' => '5', 'type' => 'integer'],
            'admin_pin_max_attempts' => ['default' => '5', 'type' => 'integer'],
        ],
    ];

    /**
     * Display the admin settings page with all settings grouped by category.
     */
    public function index(): View
    {
        $settings = [];

        foreach ($this->settingsConfig as $group => $keys) {
            foreach ($keys as $key => $config) {
                // Don't expose the hashed PIN value to the view
                if ($key === 'admin_access_pin') {
                    $settings[$group][$key] = '';
                    continue;
                }
                $settings[$group][$key] = SystemSetting::get($key, $config['default']);
            }
        }

        return view('admin.settings', compact('settings'));
    }

    /**
     * Validate and save settings by group/tab, including logo file upload.
     */
    public function update(Request $request): RedirectResponse
    {
        $tab = $request->input('tab', 'general');

        // Validate based on the active tab
        $rules = $this->getValidationRules($tab);
        $validated = $request->validate($rules);

        // Capture old values before update for audit logging
        $oldValues = [];
        $settingsKeys = array_keys($this->settingsConfig[$tab] ?? []);
        foreach ($settingsKeys as $key) {
            $oldValues[$key] = SystemSetting::get($key);
        }

        switch ($tab) {
            case 'general':
                $this->updateGeneralSettings($request, $validated);
                break;

            case 'platform':
                $this->updatePlatformSettings($validated);
                break;

            case 'email':
                $this->updateEmailSettings($validated);
                break;

            case 'notifications':
                $this->updateNotificationSettings($request);
                break;

            case 'security':
                $this->updateSecuritySettings($validated);
                break;

            case 'api':
                $this->updateApiSettings($validated);
                break;

            case 'maintenance':
                $this->updateMaintenanceSettings($request, $validated);
                break;

            case 'access_security':
                $this->updateAccessSecuritySettings($request);
                break;

            default:
                return redirect()->back()->with('error', 'Invalid settings tab.');
        }

        // Capture new values after update for audit logging
        $newValues = [];
        foreach ($settingsKeys as $key) {
            $newValues[$key] = SystemSetting::get($key);
        }

        // Mask sensitive fields in audit log (passwords, API keys)
        $sensitiveKeys = ['mail_password', 'cyberpanel_api_key'];
        foreach ($sensitiveKeys as $sensitiveKey) {
            if (isset($oldValues[$sensitiveKey]) && $oldValues[$sensitiveKey]) {
                $oldValues[$sensitiveKey] = '********';
            }
            if (isset($newValues[$sensitiveKey]) && $newValues[$sensitiveKey]) {
                $newValues[$sensitiveKey] = '********';
            }
        }

        // Log the settings change in audit trail
        $settingModel = SystemSetting::where('key', $settingsKeys[0] ?? $tab)->first();
        if ($settingModel) {
            self::logAudit('settings_updated_' . $tab, $settingModel, $oldValues, $newValues);
        } else {
            // Fallback: create audit log directly if no setting model found
            \App\Models\AuditLog::create([
                'auditable_type' => SystemSetting::class,
                'auditable_id' => 0,
                'user_type' => auth()->guard('admin')->check() ? 'admin' : 'merchant',
                'user_id' => auth()->id(),
                'action' => 'settings_updated_' . $tab,
                'old_values' => $oldValues,
                'new_values' => $newValues,
                'ip_address' => request()->ip(),
            ]);
        }

        return redirect()->back()->with('success', ucfirst($tab) . ' settings updated successfully.');
    }

    /**
     * Get validation rules for the specified tab.
     */
    protected function getValidationRules(string $tab): array
    {
        return match ($tab) {
            'general' => [
                'site_name' => 'required|string|max:100',
                'contact_email' => 'nullable|email|max:255',
                'support_phone' => 'nullable|string|max:20',
                'logo' => 'nullable|image|mimes:png,jpg,jpeg,svg,webp|max:2048',
            ],
            'platform' => [
                'default_provider' => 'required|string|max:50',
                'fallback_provider' => 'nullable|string|max:50',
                'platform_fee_percentage' => 'required|numeric|min:0|max:100',
                'platform_fee_flat' => 'required|numeric|min:0',
                'platform_fee_cap' => 'nullable|numeric|min:0',
                'provider_fee_percentage' => 'nullable|numeric|min:0|max:100',
                'provider_fee_fixed' => 'nullable|numeric|min:0',
                'withdrawal_fee' => 'required|numeric|min:0',
                'min_withdrawal' => 'required|numeric|min:0',
                'max_withdrawal' => 'required|numeric|min:0',
                'currency' => 'required|string|max:5',
            ],
            'email' => [
                'email_provider' => 'required|string|in:smtp,cyberpanel',
                'email_fallback' => 'nullable|string|in:,smtp,cyberpanel',
                'mail_mailer' => 'required|string|in:smtp,sendmail,mailgun,ses,postmark',
                'mail_host' => 'nullable|string|max:255',
                'mail_port' => 'nullable|integer|min:1|max:65535',
                'mail_username' => 'nullable|string|max:255',
                'mail_password' => 'nullable|string|max:255',
                'mail_encryption' => 'nullable|string|in:tls,ssl,null',
                'mail_from_address' => 'nullable|email|max:255',
                'mail_from_name' => 'nullable|string|max:255',
                'cyberpanel_api_key' => 'nullable|string|max:500',
                'cyberpanel_from_address' => 'nullable|email|max:255',
                'cyberpanel_from_name' => 'nullable|string|max:255',
            ],
            'notifications' => [
                'email_notifications' => 'nullable',
                'sms_notifications' => 'nullable',
            ],
            'security' => [
                'session_timeout' => 'required|integer|min:5|max:1440',
                'max_login_attempts' => 'required|integer|min:1|max:20',
                'ip_whitelist' => 'nullable|string|max:5000',
                'two_factor_enabled' => 'nullable',
            ],
            'api' => [
                'api_rate_limit' => 'required|integer|min:10|max:1000',
                'webhook_max_retries' => 'required|integer|min:1|max:10',
                'webhook_retry_delays' => 'required|string|max:100',
                'api_version' => 'required|string|max:10',
            ],
            'maintenance' => [
                'maintenance_mode' => 'nullable',
                'maintenance_message' => 'nullable|string|max:1000',
            ],
            'access_security' => [
                'new_pin' => 'nullable|string|size:6|regex:/^[0-9]{6}$/',
                'new_pin_confirmation' => 'nullable|string|same:new_pin',
                'current_password' => 'required|string',
                'admin_pin_lockout_minutes' => 'required|integer|min:1|max:60',
                'admin_pin_max_attempts' => 'required|integer|min:1|max:20',
            ],
            default => [],
        };
    }

    /**
     * Update General settings (site_name, logo, contact_email, support_phone).
     */
    protected function updateGeneralSettings(Request $request, array $validated): void
    {
        // Handle logo upload
        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $extension = $file->getClientOriginalExtension();
            $filename = 'logo_' . time() . '_' . Str::random(8) . '.' . $extension;

            // Delete previous custom logo if it exists and is not the default
            $currentLogo = SystemSetting::get('site_logo');
            if ($currentLogo && $currentLogo !== '/logowhite.png') {
                $oldPath = public_path(ltrim($currentLogo, '/'));
                if (File::exists($oldPath)) {
                    File::delete($oldPath);
                }
            }

            // Ensure logos directory exists
            $logosDir = public_path('logos');
            if (!File::isDirectory($logosDir)) {
                File::makeDirectory($logosDir, 0755, true);
            }

            // Store new logo in public/logos/
            $file->move($logosDir, $filename);
            $logoPath = '/logos/' . $filename;

            SystemSetting::set('site_logo', $logoPath, 'general');
        }

        // Save text settings
        SystemSetting::set('site_name', $validated['site_name'], 'general');
        SystemSetting::set('contact_email', $validated['contact_email'] ?? '', 'general');
        SystemSetting::set('support_phone', $validated['support_phone'] ?? '', 'general');
    }

    /**
     * Update Platform settings (providers, fees, limits).
     */
    protected function updatePlatformSettings(array $validated): void
    {
        foreach ($validated as $key => $value) {
            // For platform_fee_cap: store '0' when empty/zero (FeeService treats missing/0 as no cap)
            if ($key === 'platform_fee_cap' && (empty($value) || (float) $value <= 0)) {
                SystemSetting::set($key, '0', 'platform');
                continue;
            }
            SystemSetting::set($key, (string) ($value ?? '0'), 'platform');
        }
    }

    /**
     * Update Email/SMTP settings.
     */
    protected function updateEmailSettings(array $validated): void
    {
        foreach ($validated as $key => $value) {
            SystemSetting::set($key, (string) ($value ?? ''), 'email');
        }
    }

    /**
     * Update Notification settings.
     */
    protected function updateNotificationSettings(Request $request): void
    {
        $notificationKeys = [
            'email_notifications', 'sms_notifications',
            'email_on_new_merchant', 'email_on_kyc_submission',
            'email_on_withdrawal_request', 'email_on_failed_transaction',
            'email_on_dispute', 'sms_on_critical_alert',
        ];

        foreach ($notificationKeys as $key) {
            SystemSetting::set($key, $request->input($key, '0'), 'notifications');
        }
    }

    /**
     * Update Security settings (session_timeout, max_login_attempts, ip_whitelist, two_factor_enabled).
     */
    protected function updateSecuritySettings(array $validated): void
    {
        SystemSetting::set('session_timeout', (string) $validated['session_timeout'], 'security');
        SystemSetting::set('max_login_attempts', (string) $validated['max_login_attempts'], 'security');
        SystemSetting::set('ip_whitelist', $validated['ip_whitelist'] ?? '', 'security');
        SystemSetting::set('two_factor_enabled', ($validated['two_factor_enabled'] ?? '0') === '1' ? '1' : '0', 'security');
    }

    /**
     * Update API settings (rate limit, webhooks, version).
     */
    protected function updateApiSettings(array $validated): void
    {
        foreach ($validated as $key => $value) {
            SystemSetting::set($key, (string) $value, 'api');
        }
    }

    /**
     * Update Maintenance settings (maintenance_mode, maintenance_message).
     */
    protected function updateMaintenanceSettings(Request $request, array $validated): void
    {
        // The hidden input sends '0', checkbox sends '1' - use the value directly
        $maintenanceMode = $request->input('maintenance_mode', '0') === '1' ? '1' : '0';
        SystemSetting::set('maintenance_mode', $maintenanceMode, 'maintenance');
        SystemSetting::set('maintenance_message', $validated['maintenance_message'] ?? '', 'maintenance');
    }

    /**
     * Update Access Security settings (PIN, lockout config).
     * Requires admin password verification for PIN changes.
     */
    protected function updateAccessSecuritySettings(Request $request): void
    {
        $admin = Auth::guard('admin')->user();

        // Verify admin password before allowing changes
        if (!Hash::check($request->input('current_password'), $admin->password)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'current_password' => ['The provided password is incorrect.'],
            ]);
        }

        // Update lockout settings
        SystemSetting::set('admin_pin_lockout_minutes', (string) $request->input('admin_pin_lockout_minutes', '5'), 'security');
        SystemSetting::set('admin_pin_max_attempts', (string) $request->input('admin_pin_max_attempts', '5'), 'security');

        // Update PIN if a new one was provided
        $newPin = $request->input('new_pin');
        if ($newPin) {
            // Hash the PIN before storing
            $hashedPin = Hash::make($newPin);
            SystemSetting::set('admin_access_pin', $hashedPin, 'security');

            // Log PIN change in audit trail
            $settingModel = SystemSetting::where('key', 'admin_access_pin')->first();
            if ($settingModel) {
                self::logAudit('admin_pin_changed', $settingModel, ['admin_access_pin' => '********'], ['admin_access_pin' => '********']);
            } else {
                \App\Models\AuditLog::create([
                    'auditable_type' => SystemSetting::class,
                    'auditable_id' => 0,
                    'user_type' => 'admin',
                    'user_id' => $admin->id,
                    'action' => 'admin_pin_changed',
                    'old_values' => ['admin_access_pin' => '********'],
                    'new_values' => ['admin_access_pin' => '********'],
                    'ip_address' => request()->ip(),
                ]);
            }
        }
    }

    /**
     * Send a test email to verify email configuration works.
     */
    public function sendTestEmail(Request $request): RedirectResponse
    {
        $request->validate([
            'test_email' => 'required|email|max:255',
        ]);

        $to = $request->input('test_email');
        $siteName = SystemSetting::get('site_name', config('app.name', 'Bridgenetic'));
        $provider = SystemSetting::get('email_provider', 'smtp');

        $subject = "Email configuration test - {$siteName}";
        $body = '<p style="color:#ffffff;font-size:20px;font-weight:700;margin:0 0 8px;">Email Configuration Test</p>'
            . '<p style="color:#94a3b8;font-size:14px;margin:0 0 20px;">Verifying your email delivery system.</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 20px;">This message was sent from ' . e($siteName) . ' to confirm your email configuration is working correctly.</p>'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 20px;background-color:#1e293b;border-radius:8px;overflow:hidden;">'
            . '<tr><td style="padding:12px 16px;border-bottom:1px solid #334155;color:#94a3b8;font-size:13px;">Provider</td><td style="padding:12px 16px;border-bottom:1px solid #334155;color:#f1f5f9;font-size:14px;text-align:right;">' . ucfirst($provider) . '</td></tr>'
            . '<tr><td style="padding:12px 16px;border-bottom:1px solid #334155;color:#94a3b8;font-size:13px;">Recipient</td><td style="padding:12px 16px;border-bottom:1px solid #334155;color:#f1f5f9;font-size:14px;text-align:right;">' . e($to) . '</td></tr>'
            . '<tr><td style="padding:12px 16px;color:#94a3b8;font-size:13px;">Sent at</td><td style="padding:12px 16px;color:#f1f5f9;font-size:14px;text-align:right;">' . now()->format('M d, Y H:i:s') . '</td></tr>'
            . '</table>'
            . '<p style="color:#94a3b8;font-size:13px;line-height:1.5;margin:0;">If you received this message in your inbox, your email system is configured correctly.</p>';

        $result = \App\Services\EmailService::send($to, $subject, \App\Services\EmailService::wrapInLayoutPublic($body, $subject));

        if ($result) {
            return redirect()->back()->with('success', "Test email sent successfully to {$to} via {$provider}.");
        }

        $fallback = SystemSetting::get('email_fallback', '');
        $errorMsg = "Failed to send test email to {$to}.";
        if ($fallback) {
            $errorMsg .= " Both {$provider} (primary) and {$fallback} (fallback) failed. Check your configuration.";
        } else {
            $errorMsg .= " Check your {$provider} configuration settings.";
        }

        return redirect()->back()->with('error', $errorMsg);
    }
}
