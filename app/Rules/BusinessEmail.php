<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class BusinessEmail implements ValidationRule
{
    /**
     * List of public/free email domains that are not allowed for merchant registration.
     */
    private array $blockedDomains = [
        // Google
        'gmail.com', 'googlemail.com',
        // Microsoft
        'outlook.com', 'hotmail.com', 'live.com', 'msn.com', 'outlook.co.uk',
        // Yahoo
        'yahoo.com', 'yahoo.co.uk', 'yahoo.co.in', 'ymail.com', 'rocketmail.com',
        // Apple
        'icloud.com', 'me.com', 'mac.com',
        // AOL
        'aol.com', 'aim.com',
        // ProtonMail
        'protonmail.com', 'proton.me', 'pm.me',
        // Zoho (free tier)
        'zohomail.com',
        // Mail.com
        'mail.com', 'email.com', 'usa.com', 'post.com',
        // Yandex
        'yandex.com', 'yandex.ru',
        // GMX
        'gmx.com', 'gmx.net', 'gmx.de',
        // Tutanota
        'tutanota.com', 'tutamail.com', 'tuta.io',
        // Others
        'mail.ru', 'inbox.com', 'fastmail.com', 'hushmail.com',
        'rediffmail.com', 'qq.com', '163.com', '126.com',
        'web.de', 'freenet.de', 't-online.de',
        'libero.it', 'virgilio.it',
        'laposte.net', 'orange.fr', 'free.fr',
        'rambler.ru', 'list.ru',
        'naver.com', 'daum.net', 'hanmail.net',
        'tempmail.com', 'guerrillamail.com', 'mailinator.com',
        'throwaway.email', 'sharklasers.com', 'guerrillamailblock.com',
        'grr.la', 'dispostable.com', 'yopmail.com',
    ];

    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (empty($value)) {
            return;
        }

        $email = strtolower(trim($value));
        $parts = explode('@', $email);

        if (count($parts) !== 2) {
            $fail('Please enter a valid email address.');
            return;
        }

        $domain = $parts[1];

        if (in_array($domain, $this->blockedDomains)) {
            $fail('Please use a professional business email address (e.g., you@yourcompany.com). Public email providers like Gmail, Yahoo, and Outlook are not accepted for merchant registration.');
            return;
        }
    }
}
