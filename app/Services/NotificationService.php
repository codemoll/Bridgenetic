<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\AdminNotification;
use App\Models\Merchant;
use App\Models\Provider;
use App\Models\SystemSetting;
use App\Models\Withdrawal;
use App\Jobs\SendEmailNotification;
use App\Services\EmailService;

class NotificationService
{
    /**
     * Check if a specific notification type is enabled.
     * Also checks the master email_notifications toggle.
     */
    private static function isEnabled(string $settingKey): bool
    {
        // Master toggle must be on
        $masterEnabled = (bool) SystemSetting::get('email_notifications', '1');
        if (!$masterEnabled) {
            return false;
        }

        // Check specific toggle
        return (bool) SystemSetting::get($settingKey, '1');
    }

    /**
     * Create an info notification for all admins when a new merchant registers.
     */
    public static function notifyMerchantRegistration(Merchant $merchant): void
    {
        if (!self::isEnabled('email_on_new_merchant')) return;

        self::notifyAllAdmins(
            title: 'New Merchant Registration',
            message: "A new merchant \"{$merchant->business_name}\" has registered and is pending review.",
            type: 'info',
            link: "/brid/merchants/{$merchant->slug}"
        );

        // Send welcome email to merchant via queue
        self::emailMerchant($merchant, 'merchant-welcome');

        // Create in-app welcome notification for merchant
        self::notifyMerchantInApp(
            $merchant,
            'Welcome to Bridgenetic!',
            'Your account has been created. Please verify your email and complete KYC to start accepting payments.',
            'info',
            'fas fa-hand-wave',
            '/merchant/dashboard'
        );
    }

    /**
     * Create an info notification for all admins when a merchant submits KYC.
     */
    public static function notifyKycSubmission(Merchant $merchant): void
    {
        if (!self::isEnabled('email_on_kyc_submission')) return;
        self::notifyAllAdmins(
            title: 'KYC Submission Received',
            message: "Merchant \"{$merchant->business_name}\" has submitted KYC documents for review.",
            type: 'info',
            link: "/brid/kyc/{$merchant->id}"
        );

        // Send KYC submitted confirmation email to merchant
        self::emailMerchant($merchant, 'kyc-submitted');
    }

    /**
     * Create a warning notification for all admins when a withdrawal is requested.
     */
    public static function notifyWithdrawalRequest(Withdrawal $withdrawal): void
    {
        if (!self::isEnabled('email_on_withdrawal_request')) return;

        $amount = number_format($withdrawal->amount, 2);
        $merchantName = $withdrawal->merchant->business_name ?? 'Unknown';

        self::notifyAllAdmins(
            title: 'New Withdrawal Request',
            message: "Merchant \"{$merchantName}\" has requested a withdrawal of ₦{$amount}.",
            type: 'warning',
            link: "/brid/withdrawals"
        );
    }

    /**
     * Create an error notification when failed transactions exceed threshold.
     */
    public static function notifyFailedTransactionThreshold(int $count): void
    {
        if (!self::isEnabled('email_on_failed_transaction')) return;

        self::notifyAllAdmins(
            title: 'Failed Transaction Threshold Exceeded',
            message: "{$count} failed transactions detected in the last hour. Immediate attention required.",
            type: 'error',
            link: "/brid/transactions?status=failed"
        );
    }

    /**
     * Create a notification when a provider's status changes.
     */
    public static function notifyProviderStatusChange(Provider $provider, string $oldStatus, string $newStatus): void
    {
        $type = in_array($newStatus, ['down', 'degraded']) ? 'error' : 'success';
        $title = "Provider Status Change: {$provider->name}";
        $message = "Provider \"{$provider->name}\" status changed from \"{$oldStatus}\" to \"{$newStatus}\".";

        self::notifyAllAdmins(
            title: $title,
            message: $message,
            type: $type,
            link: "/brid/providers"
        );
    }

    /**
     * Create a notification when a new dispute is filed.
     */
    public static function notifyNewDispute(\App\Models\Dispute $dispute): void
    {
        if (!self::isEnabled('email_on_dispute')) return;

        $merchantName = $dispute->merchant->business_name ?? 'Unknown';
        $amount = number_format($dispute->amount, 2);

        self::notifyAllAdmins(
            title: 'New Dispute Filed',
            message: "A {$dispute->type} of NGN {$amount} has been filed for merchant \"{$merchantName}\".",
            type: 'warning',
            link: "/brid/disputes/{$dispute->id}"
        );
    }

    /**
     * Create a notification for all active admins (public access).
     *
     * Use this method from jobs and services that need to create admin
     * notifications without going through a specific notification type check.
     */
    public static function notifyAllAdminsStatic(string $title, string $message, string $type, ?string $link = null): void
    {
        self::notifyAllAdmins($title, $message, $type, $link);
    }

    /**
     * Create a notification for all active admins.
     */
    private static function notifyAllAdmins(string $title, string $message, string $type, ?string $link = null): void
    {
        $admins = Admin::all();

        foreach ($admins as $admin) {
            AdminNotification::create([
                'admin_id' => $admin->id,
                'title' => $title,
                'message' => $message,
                'type' => $type,
                'is_read' => false,
                'link' => $link,
            ]);
        }
    }

    /**
     * Send email to merchant using a template via queued job.
     *
     * Dispatches the email via Laravel queue to prevent blocking API responses.
     * The SendEmailNotification job handles retry logic (3 attempts with
     * exponential backoff: 30s, 120s, 480s) and inactive template checks.
     */
    public static function emailMerchant(Merchant $merchant, string $templateSlug, array $extraVars = []): void
    {
        $variables = array_merge([
            'merchant_name' => $merchant->business_name,
            'business_name' => $merchant->business_name,
            'login_url' => url('/login'),
            'dashboard_url' => url('/merchant/dashboard'),
            'resubmit_url' => url('/merchant/kyc'),
        ], $extraVars);

        SendEmailNotification::dispatch(
            $merchant->business_email,
            $templateSlug,
            $variables,
            $merchant->business_name
        );
    }

    /**
     * Create an in-app notification for a merchant.
     */
    public static function notifyMerchantInApp(Merchant $merchant, string $title, string $message, string $type = 'info', ?string $icon = null, ?string $link = null): void
    {
        \App\Models\MerchantNotification::notify($merchant->id, $title, $message, $type, $icon, $link);
    }

    /**
     * Notify merchant of a successful deposit (in-app + email).
     */
    public static function notifyMerchantDeposit(Merchant $merchant, float $amount, string $reference, string $customerName): void
    {
        self::notifyMerchantInApp(
            $merchant,
            'Payment Received',
            "₦" . number_format($amount, 2) . " received from {$customerName} (Ref: {$reference})",
            'success',
            'fas fa-arrow-down',
            '/merchant/transactions'
        );
    }

    /**
     * Notify merchant of withdrawal status change (in-app).
     */
    public static function notifyMerchantWithdrawalStatus(Merchant $merchant, string $status, float $amount, string $reference): void
    {
        $type = match ($status) {
            'approved', 'processed' => 'success',
            'rejected' => 'error',
            default => 'info',
        };

        $title = match ($status) {
            'approved' => 'Withdrawal Approved',
            'processed' => 'Withdrawal Processed',
            'rejected' => 'Withdrawal Rejected',
            default => 'Withdrawal Update',
        };

        self::notifyMerchantInApp(
            $merchant,
            $title,
            "Your withdrawal of ₦" . number_format($amount, 2) . " (Ref: {$reference}) has been {$status}.",
            $type,
            'fas fa-money-bill-transfer',
            '/merchant/withdrawals'
        );
    }

    /**
     * Notify merchant of KYC status change (in-app).
     */
    public static function notifyMerchantKycStatus(Merchant $merchant, string $status, ?string $reason = null): void
    {
        if ($status === 'approved') {
            self::notifyMerchantInApp(
                $merchant,
                'KYC Approved',
                'Your account has been verified. You now have full access to all platform features.',
                'success',
                'fas fa-shield-halved',
                '/merchant/dashboard'
            );
        } elseif ($status === 'rejected') {
            self::notifyMerchantInApp(
                $merchant,
                'KYC Requires Attention',
                'Your verification documents need revision' . ($reason ? ": {$reason}" : '. Please resubmit.'),
                'warning',
                'fas fa-exclamation-triangle',
                '/merchant/kyc'
            );
        }
    }
}
