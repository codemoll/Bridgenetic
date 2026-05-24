<?php

namespace App\Services;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;

class EmailService
{
    /**
     * Configure mail settings from database before sending.
     */
    public static function configureFromDatabase(): void
    {
        $mailer = SystemSetting::get('mail_mailer');
        if ($mailer) Config::set('mail.default', $mailer);

        $host = SystemSetting::get('mail_host');
        if ($host) Config::set('mail.mailers.smtp.host', $host);

        $port = SystemSetting::get('mail_port');
        if ($port) Config::set('mail.mailers.smtp.port', (int) $port);

        $username = SystemSetting::get('mail_username');
        if ($username) Config::set('mail.mailers.smtp.username', $username);

        $password = SystemSetting::get('mail_password');
        if ($password) Config::set('mail.mailers.smtp.password', $password);

        $encryption = SystemSetting::get('mail_encryption');
        if ($encryption && $encryption !== 'null') Config::set('mail.mailers.smtp.encryption', $encryption);

        $fromAddress = SystemSetting::get('mail_from_address');
        if ($fromAddress) Config::set('mail.from.address', $fromAddress);

        $fromName = SystemSetting::get('mail_from_name');
        if ($fromName) Config::set('mail.from.name', $fromName);
    }

    /**
     * Send an email using the configured provider with fallback support.
     */
    public static function send(string $to, string $subject, string $body, ?string $toName = null): bool
    {
        $primaryProvider = SystemSetting::get('email_provider', 'smtp');
        $fallbackProvider = SystemSetting::get('email_fallback', '');

        $result = self::sendViaProvider($primaryProvider, $to, $subject, $body, $toName);

        if (!$result && $fallbackProvider && $fallbackProvider !== $primaryProvider) {
            \Log::info("Email primary ({$primaryProvider}) failed, trying fallback ({$fallbackProvider})", ['to' => $to]);
            $result = self::sendViaProvider($fallbackProvider, $to, $subject, $body, $toName);
        }

        return $result;
    }

    /**
     * Route email sending to the appropriate provider.
     */
    private static function sendViaProvider(string $provider, string $to, string $subject, string $body, ?string $toName): bool
    {
        return match ($provider) {
            'cyberpanel' => self::sendViaCyberPanel($to, $subject, $body, $toName),
            'smtp' => self::sendViaSmtp($to, $subject, $body, $toName),
            default => self::sendViaSmtp($to, $subject, $body, $toName),
        };
    }

    /**
     * Send email via SMTP with proper headers for deliverability.
     */
    private static function sendViaSmtp(string $to, string $subject, string $body, ?string $toName): bool
    {
        self::configureFromDatabase();

        $fromAddress = config('mail.from.address', '');
        $fromName = config('mail.from.name', '');
        $contactEmail = SystemSetting::get('contact_email', $fromAddress);
        $baseUrl = rtrim(config('app.url', 'http://localhost'), '/');

        try {
            Mail::html($body, function ($message) use ($to, $subject, $toName, $fromAddress, $contactEmail, $baseUrl) {
                $message->to($to, $toName)
                    ->subject($subject);

                // Set Reply-To so recipients can reply
                if ($contactEmail) {
                    $message->replyTo($contactEmail);
                }

                // Add List-Unsubscribe header (required by Gmail for inbox delivery)
                $unsubscribeUrl = $baseUrl . '/unsubscribe?email=' . urlencode($to);
                $message->getHeaders()->addTextHeader('List-Unsubscribe', '<' . $unsubscribeUrl . '>');
                $message->getHeaders()->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');

                // Precedence header for transactional emails
                $message->getHeaders()->addTextHeader('X-Priority', '3');
                $message->getHeaders()->addTextHeader('X-Mailer', 'Bridgenetic-Mailer');
            });
            return true;
        } catch (\Exception $e) {
            \Log::error('SMTP email send failed', ['to' => $to, 'subject' => $subject, 'error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * Send email via CyberPanel Email API.
     */
    private static function sendViaCyberPanel(string $to, string $subject, string $html, ?string $toName = null): bool
    {
        $apiKey = SystemSetting::get('cyberpanel_api_key', '');
        $fromAddress = SystemSetting::get('cyberpanel_from_address', SystemSetting::get('mail_from_address', ''));
        $fromName = SystemSetting::get('cyberpanel_from_name', SystemSetting::get('mail_from_name', ''));
        $contactEmail = SystemSetting::get('contact_email', $fromAddress);

        if (empty($apiKey) || empty($fromAddress)) {
            \Log::error('CyberPanel email: API key or from address not configured');
            return false;
        }

        try {
            $response = \Illuminate\Support\Facades\Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type' => 'application/json',
            ])->timeout(30)->post('https://platform.cyberpersons.com/email/v1/send', [
                'from' => $fromAddress,
                'from_name' => $fromName,
                'to' => $to,
                'subject' => $subject,
                'html' => $html,
                'text' => strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</li>'], "\n", $html)),
                'reply_to' => $contactEmail ?: $fromAddress,
            ]);

            $body = $response->json();

            if ($response->successful() && ($body['success'] ?? false)) {
                \Log::info('CyberPanel email sent', ['to' => $to, 'message_id' => $body['data']['message_id'] ?? null]);
                return true;
            }

            \Log::error('CyberPanel email failed', ['to' => $to, 'response' => $body]);
            return false;
        } catch (\Exception $e) {
            \Log::error('CyberPanel email exception', ['to' => $to, 'error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * Send a templated email.
     */
    public static function sendTemplate(string $to, string $templateSlug, array $variables = [], ?string $toName = null): bool
    {
        $template = \App\Models\EmailTemplate::where('slug', $templateSlug)->where('is_active', true)->first();

        if (!$template) {
            \Log::warning("Email template '{$templateSlug}' not found or inactive");
            return false;
        }

        $subject = self::replaceVariables($template->subject, $variables);
        $body = self::replaceVariables($template->body, $variables);

        $html = self::wrapInLayout($body, $subject);

        return self::send($to, $subject, $html, $toName);
    }

    /**
     * Replace template variables.
     */
    private static function replaceVariables(string $content, array $variables): string
    {
        foreach ($variables as $key => $value) {
            $content = str_replace('{{' . $key . '}}', $value, $content);
        }
        $content = str_replace('{{site_name}}', SystemSetting::get('site_name', config('app.name', 'Bridgenetic')), $content);
        $content = str_replace('{{support_email}}', SystemSetting::get('contact_email', ''), $content);
        $content = str_replace('{{support_phone}}', SystemSetting::get('support_phone', ''), $content);
        return $content;
    }

    /**
     * Public access to wrap in layout (for test emails).
     */
    public static function wrapInLayoutPublic(string $body, string $subject): string
    {
        return self::wrapInLayout($body, $subject);
    }

    /**
     * Professional dark fintech email layout with proper deliverability elements.
     * Key anti-spam: List-Unsubscribe link, physical address, proper text ratio, Reply-To.
     */
    private static function wrapInLayout(string $body, string $subject): string
    {
        $siteName = SystemSetting::get('site_name', config('app.name', 'Bridgenetic'));
        $contactEmail = SystemSetting::get('contact_email', SystemSetting::get('mail_from_address', ''));
        $year = date('Y');
        $baseUrl = rtrim(config('app.url', 'http://localhost'), '/');
        $siteLogo = SystemSetting::get('site_logo', '');
        $illustrationUrl = $baseUrl . '/illustrition.png';

        // Logo: use uploaded logo if available, otherwise show site name text
        $logoHtml = '';
        if ($siteLogo) {
            $logoHtml = '<img src="' . $baseUrl . $siteLogo . '" alt="' . htmlspecialchars($siteName) . '" style="height:36px;max-width:160px;display:block;" />';
        } else {
            $logoHtml = '<span style="font-size:20px;font-weight:700;color:#ffffff;">' . htmlspecialchars($siteName) . '</span>';
        }

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="color-scheme" content="dark light">
    <meta name="supported-color-schemes" content="dark light">
    <title>{$subject}</title>
</head>
<body style="margin:0;padding:0;background-color:#050816;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif;color:#e2e8f0;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#050816;">
        <tr>
            <td align="center" style="padding:40px 16px;">
                <!-- Main Card -->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;background-color:#0f172a;border:1px solid #1e293b;border-radius:12px;overflow:hidden;">
                    <!-- Header: Logo left, Illustration right -->
                    <tr>
                        <td style="padding:24px 32px;background-color:#0f172a;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td style="vertical-align:middle;">{$logoHtml}</td>
                                    <td style="vertical-align:middle;text-align:right;"><img src="{$illustrationUrl}" alt="" width="160" style="display:inline-block;max-width:160px;height:auto;" /></td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <!-- Accent Line -->
                    <tr>
                        <td style="height:2px;background-color:#4f46e5;font-size:0;line-height:0;">&nbsp;</td>
                    </tr>
                    <!-- Body -->
                    <tr>
                        <td style="padding:32px;background-color:#0f172a;">
                            {$body}
                        </td>
                    </tr>
                    <!-- Footer -->
                    <tr>
                        <td style="padding:24px 32px;background-color:#0f172a;border-top:1px solid #1e293b;">
                            <p style="margin:0 0 8px;color:#94a3b8;font-size:12px;line-height:1.5;">{$siteName} - Modern payment infrastructure for growing businesses.</p>
                            <p style="margin:0 0 8px;color:#64748b;font-size:11px;line-height:1.5;">You are receiving this email because you have an account with {$siteName}. If you no longer wish to receive these emails, you can <a href="{$baseUrl}/unsubscribe" style="color:#818cf8;text-decoration:underline;">unsubscribe here</a>.</p>
                            <p style="margin:0;color:#64748b;font-size:11px;">&copy; {$year} {$siteName}. All rights reserved.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
    }
}
