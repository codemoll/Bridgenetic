<?php

namespace App\Console\Commands;

use App\Models\EmailTemplate;
use Illuminate\Console\Command;

class SeedEmailTemplates extends Command
{
    protected $signature = 'email:seed-templates';
    protected $description = 'Seed default email templates with dark fintech theme';

    public function handle(): int
    {
        $templates = [
            // 1. Welcome Email
            [
                'name' => 'Merchant Welcome',
                'slug' => 'merchant-welcome',
                'subject' => 'Welcome to {{site_name}}',
                'category' => 'merchant',
                'variables' => ['merchant_name', 'business_name', 'login_url'],
                'body' => $this->welcomeBody(),
            ],
            // 2. Email Verification
            [
                'name' => 'Email Verification',
                'slug' => 'email-verification',
                'subject' => 'Verify your email address - {{site_name}}',
                'category' => 'merchant',
                'variables' => ['merchant_name', 'verification_url'],
                'body' => $this->emailVerificationBody(),
            ],
            // 3. Password Reset
            [
                'name' => 'Password Reset',
                'slug' => 'password-reset',
                'subject' => 'Reset your password - {{site_name}}',
                'category' => 'security',
                'variables' => ['merchant_name', 'reset_url'],
                'body' => $this->passwordResetBody(),
            ],
            // 4. Deposit Notification
            [
                'name' => 'Deposit Notification',
                'slug' => 'transaction-successful',
                'subject' => 'Payment received on your account - {{site_name}}',
                'category' => 'transaction',
                'variables' => ['merchant_name', 'amount', 'reference', 'customer_name', 'date'],
                'body' => $this->depositBody(),
            ],
            // 5. Withdrawal Approved
            [
                'name' => 'Withdrawal Completed',
                'slug' => 'withdrawal-approved',
                'subject' => 'Your withdrawal has been processed - {{site_name}}',
                'category' => 'withdrawal',
                'variables' => ['merchant_name', 'amount', 'bank_name', 'account_number', 'reference'],
                'body' => $this->withdrawalApprovedBody(),
            ],
            // 5b. Withdrawal Rejected
            [
                'name' => 'Withdrawal Rejected',
                'slug' => 'withdrawal-rejected',
                'subject' => 'Update on your withdrawal request - {{site_name}}',
                'category' => 'withdrawal',
                'variables' => ['merchant_name', 'amount', 'reason', 'reference'],
                'body' => $this->withdrawalRejectedBody(),
            ],
            // 6. KYC Approved
            [
                'name' => 'KYC Approved',
                'slug' => 'kyc-approved',
                'subject' => 'Your account has been verified - {{site_name}}',
                'category' => 'kyc',
                'variables' => ['merchant_name', 'business_name', 'dashboard_url'],
                'body' => $this->kycApprovedBody(),
            ],
            // 7. KYC Rejected
            [
                'name' => 'KYC Rejected',
                'slug' => 'kyc-rejected',
                'subject' => 'Additional information required - {{site_name}}',
                'category' => 'kyc',
                'variables' => ['merchant_name', 'business_name', 'rejection_reason', 'resubmit_url'],
                'body' => $this->kycRejectedBody(),
            ],
            // 7b. KYC Submitted
            [
                'name' => 'KYC Submitted',
                'slug' => 'kyc-submitted',
                'subject' => 'Documents received - {{site_name}}',
                'category' => 'kyc',
                'variables' => ['merchant_name', 'business_name'],
                'body' => $this->kycSubmittedBody(),
            ],
            // 8. API Key Generated
            [
                'name' => 'API Key Generated',
                'slug' => 'api-key-generated',
                'subject' => 'New API key created - {{site_name}}',
                'category' => 'security',
                'variables' => ['merchant_name', 'key_type', 'masked_key', 'dashboard_url'],
                'body' => $this->apiKeyGeneratedBody(),
            ],
            // 9. Login Alert
            [
                'name' => 'Login Alert',
                'slug' => 'login-alert',
                'subject' => 'New sign-in to your account - {{site_name}}',
                'category' => 'security',
                'variables' => ['merchant_name', 'ip_address', 'location', 'browser', 'login_time'],
                'body' => $this->loginAlertBody(),
            ],
            // 10. Webhook Failure Alert
            [
                'name' => 'Webhook Failure Alert',
                'slug' => 'webhook-failure',
                'subject' => 'Webhook delivery failed - {{site_name}}',
                'category' => 'developer',
                'variables' => ['merchant_name', 'endpoint_url', 'failure_reason', 'attempts', 'last_attempt', 'dashboard_url'],
                'body' => $this->webhookFailureBody(),
            ],
            // 11. Merchant Approval
            [
                'name' => 'Merchant Approval',
                'slug' => 'merchant-approved',
                'subject' => 'Your account is ready - {{site_name}}',
                'category' => 'merchant',
                'variables' => ['merchant_name', 'business_name', 'dashboard_url'],
                'body' => $this->merchantApprovedBody(),
            ],
            // 12. Security Alert
            [
                'name' => 'Security Alert',
                'slug' => 'security-alert',
                'subject' => 'Security notice for your account - {{site_name}}',
                'category' => 'security',
                'variables' => ['merchant_name', 'activity', 'details', 'timestamp', 'dashboard_url'],
                'body' => $this->securityAlertBody(),
            ],
            // Custom / Bulk Email
            [
                'name' => 'Custom / Bulk Email',
                'slug' => 'custom-email',
                'subject' => '{{subject}}',
                'category' => 'custom',
                'variables' => ['merchant_name', 'subject', 'content'],
                'body' => '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 16px;">Hello {{merchant_name}},</p><div style="color:#cbd5e1;font-size:15px;line-height:1.6;">{{content}}</div>',
            ],
        ];

        foreach ($templates as $template) {
            EmailTemplate::updateOrCreate(
                ['slug' => $template['slug']],
                $template
            );
        }

        $this->info('Done: ' . count($templates) . ' email templates seeded.');
        return Command::SUCCESS;
    }

    // Helper: CTA button (solid color, full width, professional)
    private function btn(string $url, string $label, string $color = ''): string
    {
        $bg = $color ?: '#4f46e5';
        return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:28px 0;"><tr><td align="center"><table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr><td style="border-radius:8px;background-color:' . $bg . ';"><a href="' . $url . '" style="display:inline-block;padding:14px 36px;color:#ffffff;font-size:14px;font-weight:600;text-decoration:none;">' . $label . '</a></td></tr></table></td></tr></table>';
    }

    // Helper: Info table row
    private function row(string $label, string $value, bool $last = false): string
    {
        $border = $last ? '' : 'border-bottom:1px solid #334155;';
        return '<tr><td style="padding:12px 16px;' . $border . 'color:#94a3b8;font-size:13px;">' . $label . '</td><td style="padding:12px 16px;' . $border . 'color:#f1f5f9;font-size:14px;text-align:right;">' . $value . '</td></tr>';
    }

    // Helper: Data table wrapper
    private function dataTable(string $rows): string
    {
        return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:20px 0;background-color:#1e293b;border-radius:8px;overflow:hidden;">' . $rows . '</table>';
    }

    // Helper: Alert box
    private function alertBox(string $text, string $type = 'info'): string
    {
        $colors = [
            'info' => ['bg' => '#1e293b', 'border' => '#3b82f6', 'text' => '#93c5fd'],
            'warning' => ['bg' => '#1e293b', 'border' => '#f59e0b', 'text' => '#fcd34d'],
            'error' => ['bg' => '#1e293b', 'border' => '#ef4444', 'text' => '#fca5a5'],
            'success' => ['bg' => '#1e293b', 'border' => '#22c55e', 'text' => '#86efac'],
        ];
        $c = $colors[$type] ?? $colors['info'];
        return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:16px 0;"><tr><td style="background-color:' . $c['bg'] . ';border-left:3px solid ' . $c['border'] . ';padding:14px 16px;border-radius:0 8px 8px 0;"><p style="color:' . $c['text'] . ';font-size:13px;margin:0;line-height:1.5;">' . $text . '</p></td></tr></table>';
    }

    private function welcomeBody(): string
    {
        return '<p style="color:#ffffff;font-size:20px;font-weight:700;margin:0 0 8px;letter-spacing:-0.5px;">Welcome to {{site_name}}</p>'
            . '<p style="color:#94a3b8;font-size:14px;margin:0 0 20px;">Modern payment infrastructure for growing businesses.</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 16px;">Hello {{merchant_name}},</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 16px;">Your merchant account for <strong style="color:#ffffff;">{{business_name}}</strong> has been created. We are ready to help you build, scale, and automate your payments.</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 8px;">To get started, complete your account verification to activate all features.</p>'
            . $this->btn('{{login_url}}', 'Go to Dashboard')
            . '<p style="color:#64748b;font-size:12px;line-height:1.5;margin:16px 0 0;padding-top:16px;border-top:1px solid #1f2937;">Need help getting started? Check our documentation or contact our support team.</p>';
    }

    private function emailVerificationBody(): string
    {
        return '<p style="color:#ffffff;font-size:20px;font-weight:700;margin:0 0 8px;letter-spacing:-0.5px;">Verify Your Email Address</p>'
            . '<p style="color:#94a3b8;font-size:14px;margin:0 0 20px;">Confirm your email to activate your account.</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 16px;">Hello {{merchant_name}},</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 16px;">Please verify your email address to complete your account setup. Use the button below to confirm:</p>'
            . $this->btn('{{verification_url}}', 'Verify Email Address')
            . '<p style="color:#94a3b8;font-size:13px;line-height:1.5;margin:0 0 8px;">This link will expire in 24 hours.</p>'
            . '<p style="color:#94a3b8;font-size:13px;line-height:1.5;margin:0;">If you did not create an account, you can ignore this email.</p>';
    }

    private function passwordResetBody(): string
    {
        return '<p style="color:#ffffff;font-size:20px;font-weight:700;margin:0 0 8px;letter-spacing:-0.5px;">Reset Your Password</p>'
            . '<p style="color:#94a3b8;font-size:14px;margin:0 0 20px;">Set a new password for your account.</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 16px;">Hello {{merchant_name}},</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 16px;">We received a request to reset your {{site_name}} account password. Use the button below to set a new one:</p>'
            . $this->btn('{{reset_url}}', 'Reset Password')
            . '<p style="color:#94a3b8;font-size:13px;line-height:1.5;margin:0 0 8px;">This link will expire in 1 hour.</p>'
            . '<p style="color:#94a3b8;font-size:13px;line-height:1.5;margin:0;">If you did not request this, please ignore this email or contact support immediately.</p>';
    }

    private function depositBody(): string
    {
        return '<p style="color:#ffffff;font-size:20px;font-weight:700;margin:0 0 8px;letter-spacing:-0.5px;">Payment Received</p>'
            . '<p style="color:#94a3b8;font-size:14px;margin:0 0 20px;">A new payment has been received into your account.</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 16px;">Hello {{merchant_name}},</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 4px;">A payment has been credited to your account.</p>'
            . $this->dataTable(
                $this->row('Amount', '<strong>NGN {{amount}}</strong>')
                . $this->row('From', '{{customer_name}}')
                . $this->row('Reference', '<span style="font-family:monospace;font-size:12px;">{{reference}}</span>')
                . $this->row('Date', '{{date}}', true)
            )
            . '<p style="color:#94a3b8;font-size:13px;line-height:1.5;margin:0;">This amount has been added to your available balance.</p>';
    }

    private function withdrawalApprovedBody(): string
    {
        return '<p style="color:#ffffff;font-size:20px;font-weight:700;margin:0 0 8px;letter-spacing:-0.5px;">Withdrawal Completed</p>'
            . '<p style="color:#94a3b8;font-size:14px;margin:0 0 20px;">Your withdrawal request has been processed.</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 16px;">Hello {{merchant_name}},</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 4px;">Your withdrawal has been approved and is being sent to your bank.</p>'
            . $this->dataTable(
                $this->row('Amount', '<strong>NGN {{amount}}</strong>')
                . $this->row('Bank', '{{bank_name}}')
                . $this->row('Account', '{{account_number}}')
                . $this->row('Reference', '<span style="font-family:monospace;font-size:12px;">{{reference}}</span>', true)
            )
            . '<p style="color:#94a3b8;font-size:13px;line-height:1.5;margin:0;">Funds are typically credited within 1-24 hours depending on your bank.</p>';
    }

    private function withdrawalRejectedBody(): string
    {
        return '<p style="color:#ffffff;font-size:20px;font-weight:700;margin:0 0 8px;letter-spacing:-0.5px;">Withdrawal Update</p>'
            . '<p style="color:#94a3b8;font-size:14px;margin:0 0 20px;">Your withdrawal request could not be processed.</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 16px;">Hello {{merchant_name}},</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 4px;">Your withdrawal for <strong style="color:#ffffff;">NGN {{amount}}</strong> (Ref: {{reference}}) could not be completed.</p>'
            . $this->alertBox('<strong>Reason:</strong> {{reason}}', 'error')
            . '<p style="color:#cbd5e1;font-size:14px;line-height:1.6;margin:16px 0 0;">The funds have been returned to your available balance. You may submit a new request after addressing the issue above.</p>';
    }

    private function kycApprovedBody(): string
    {
        return '<p style="color:#ffffff;font-size:20px;font-weight:700;margin:0 0 8px;letter-spacing:-0.5px;">Your Account Has Been Verified</p>'
            . '<p style="color:#94a3b8;font-size:14px;margin:0 0 20px;">Your verification is complete. Full access is now enabled.</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 16px;">Hello {{merchant_name}},</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 16px;">Your KYC documents for <strong style="color:#ffffff;">{{business_name}}</strong> have been reviewed and approved. Your account now has full access to all features.</p>'
            . '<p style="color:#cbd5e1;font-size:14px;line-height:1.6;margin:0 0 4px;">You can now:</p>'
            . '<ul style="color:#cbd5e1;font-size:14px;line-height:2;margin:0 0 16px;padding-left:20px;"><li>Create virtual accounts for your customers</li><li>Accept payments via bank transfer</li><li>Process withdrawals to your bank account</li><li>Access the full API</li></ul>'
            . $this->btn('{{dashboard_url}}', 'Go to Dashboard', '#22c55e');
    }

    private function kycRejectedBody(): string
    {
        return '<p style="color:#ffffff;font-size:20px;font-weight:700;margin:0 0 8px;letter-spacing:-0.5px;">Additional Information Required</p>'
            . '<p style="color:#94a3b8;font-size:14px;margin:0 0 20px;">We need more information to complete your verification.</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 16px;">Hello {{merchant_name}},</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 4px;">We were unable to verify the documents submitted for <strong style="color:#ffffff;">{{business_name}}</strong>. Please review the reason below and upload the correct documents.</p>'
            . $this->alertBox('<strong>Reason:</strong> {{rejection_reason}}', 'warning')
            . $this->btn('{{resubmit_url}}', 'Upload Documents');
    }

    private function kycSubmittedBody(): string
    {
        return '<p style="color:#ffffff;font-size:20px;font-weight:700;margin:0 0 8px;letter-spacing:-0.5px;">Documents Received</p>'
            . '<p style="color:#94a3b8;font-size:14px;margin:0 0 20px;">Your verification documents are being reviewed.</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 16px;">Hello {{merchant_name}},</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 16px;">We have received the verification documents for <strong style="color:#ffffff;">{{business_name}}</strong>. Our team will review them within 24-48 business hours.</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0;">You will receive an email once the review is complete. No further action is needed from you at this time.</p>';
    }

    private function apiKeyGeneratedBody(): string
    {
        return '<p style="color:#ffffff;font-size:20px;font-weight:700;margin:0 0 8px;letter-spacing:-0.5px;">New API Key Generated</p>'
            . '<p style="color:#94a3b8;font-size:14px;margin:0 0 20px;">A new API key has been created for your account.</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 16px;">Hello {{merchant_name}},</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 4px;">A new API key has been generated for your account.</p>'
            . $this->dataTable(
                $this->row('API Key', '<span style="font-family:monospace;font-size:12px;">{{masked_key}}</span>')
                . $this->row('Permissions', '{{key_type}}', true)
            )
            . $this->alertBox('Keep your API keys secure. Do not share them publicly or commit them to version control.', 'warning')
            . $this->btn('{{dashboard_url}}', 'View API Keys');
    }

    private function loginAlertBody(): string
    {
        return '<p style="color:#ffffff;font-size:20px;font-weight:700;margin:0 0 8px;letter-spacing:-0.5px;">New Login Detected</p>'
            . '<p style="color:#94a3b8;font-size:14px;margin:0 0 20px;">We detected a new sign-in to your account.</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 16px;">Hello {{merchant_name}},</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 4px;">A new login was recorded on your {{site_name}} account.</p>'
            . $this->dataTable(
                $this->row('IP Address', '{{ip_address}}')
                . $this->row('Location', '{{location}}')
                . $this->row('Browser', '{{browser}}')
                . $this->row('Time', '{{login_time}}', true)
            )
            . '<p style="color:#94a3b8;font-size:13px;line-height:1.5;margin:16px 0 0;">If this was not you, please change your password immediately and contact support.</p>';
    }

    private function webhookFailureBody(): string
    {
        return '<p style="color:#ffffff;font-size:20px;font-weight:700;margin:0 0 8px;letter-spacing:-0.5px;">Webhook Delivery Failed</p>'
            . '<p style="color:#94a3b8;font-size:14px;margin:0 0 20px;">We were unable to deliver data to your webhook endpoint.</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 16px;">Hello {{merchant_name}},</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 4px;">A webhook delivery to your endpoint has failed.</p>'
            . $this->dataTable(
                $this->row('Endpoint', '<span style="font-family:monospace;font-size:11px;word-break:break-all;">{{endpoint_url}}</span>')
                . $this->row('Reason', '{{failure_reason}}')
                . $this->row('Attempts', '{{attempts}}')
                . $this->row('Last Attempt', '{{last_attempt}}', true)
            )
            . $this->btn('{{dashboard_url}}', 'View Webhooks');
    }

    private function merchantApprovedBody(): string
    {
        return '<p style="color:#ffffff;font-size:20px;font-weight:700;margin:0 0 8px;letter-spacing:-0.5px;">Your Account is Ready</p>'
            . '<p style="color:#94a3b8;font-size:14px;margin:0 0 20px;">Your merchant application has been approved.</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 16px;">Hello {{merchant_name}},</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 16px;">Your merchant account for <strong style="color:#ffffff;">{{business_name}}</strong> has been approved. You can now start using {{site_name}} infrastructure to accept payments.</p>'
            . $this->btn('{{dashboard_url}}', 'Get Started', '#22c55e');
    }

    private function securityAlertBody(): string
    {
        return '<p style="color:#ffffff;font-size:20px;font-weight:700;margin:0 0 8px;letter-spacing:-0.5px;">Security Alert</p>'
            . '<p style="color:#94a3b8;font-size:14px;margin:0 0 20px;">We noticed a security-related change to your account.</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 16px;">Hello {{merchant_name}},</p>'
            . '<p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 4px;">A security-related activity was recorded on your account.</p>'
            . $this->dataTable(
                $this->row('Activity', '{{activity}}')
                . $this->row('Details', '{{details}}')
                . $this->row('Time', '{{timestamp}}', true)
            )
            . $this->alertBox('If you did not perform this action, please secure your account immediately by changing your password.', 'error')
            . $this->btn('{{dashboard_url}}', 'Secure My Account', '#ef4444');
    }
}
