<?php

namespace Tests\Unit;

use App\Services\Providers\FlutterwaveProvider;
use Tests\TestCase;

/**
 * Feature: flutterwave-payment-infrastructure, Property 6: Webhook Signature Verification
 *
 * For any raw request body and webhook secret hash, computing HMAC-SHA512 of the body
 * using the secret SHALL produce a signature that passes verification. Conversely, for any
 * body where the provided signature does not match the computed HMAC-SHA512, verification SHALL fail.
 *
 * Validates: Requirements 5.1, 20.1
 */
class FlutterwaveWebhookSignaturePropertyTest extends TestCase
{
    /**
     * Generate 120 random request bodies and secret hashes for property testing.
     */
    public static function validSignatureProvider(): array
    {
        $cases = [];

        for ($i = 0; $i < 120; $i++) {
            $body = self::generateRandomBody($i);
            $secret = self::generateRandomSecret($i);
            $cases["valid_signature_case_{$i}"] = [$body, $secret];
        }

        return $cases;
    }

    /**
     * Generate 120 cases where the signature is computed with a wrong secret.
     */
    public static function wrongSecretProvider(): array
    {
        $cases = [];

        for ($i = 0; $i < 120; $i++) {
            $body = self::generateRandomBody($i);
            $correctSecret = self::generateRandomSecret($i);
            // Generate a different secret that is guaranteed to differ
            $wrongSecret = self::generateRandomSecret($i + 1000);

            $cases["wrong_secret_case_{$i}"] = [$body, $correctSecret, $wrongSecret];
        }

        return $cases;
    }

    /**
     * Generate 120 cases where the body is tampered after signing.
     */
    public static function tamperedBodyProvider(): array
    {
        $cases = [];

        for ($i = 0; $i < 120; $i++) {
            $body = self::generateRandomBody($i);
            $secret = self::generateRandomSecret($i);
            // Tamper the body by appending or modifying content
            $tamperedBody = self::tamperBody($body, $i);

            $cases["tampered_body_case_{$i}"] = [$body, $tamperedBody, $secret];
        }

        return $cases;
    }

    /**
     * @dataProvider validSignatureProvider
     *
     * Property: HMAC-SHA512 of body with correct secret passes verifyWebhook()
     */
    public function test_correct_signature_passes_verification(string $body, string $secret): void
    {
        $provider = new FlutterwaveProvider(
            'https://api.flutterwave.com',
            'test_secret_key_123',
            $secret
        );

        // Compute the correct HMAC-SHA512 signature
        $signature = hash_hmac('sha512', $body, $secret);

        // Build payload with _raw_body
        $payload = ['_raw_body' => $body];

        $result = $provider->verifyWebhook($payload, $signature);

        $this->assertTrue(
            $result,
            "verifyWebhook() should return true when signature matches HMAC-SHA512 of body with correct secret. " .
            "Body length: " . strlen($body) . ", Secret length: " . strlen($secret)
        );
    }

    /**
     * @dataProvider wrongSecretProvider
     *
     * Property: HMAC-SHA512 with wrong secret fails verifyWebhook()
     */
    public function test_wrong_secret_fails_verification(string $body, string $correctSecret, string $wrongSecret): void
    {
        $provider = new FlutterwaveProvider(
            'https://api.flutterwave.com',
            'test_secret_key_123',
            $correctSecret
        );

        // Compute signature with the WRONG secret
        $wrongSignature = hash_hmac('sha512', $body, $wrongSecret);

        // Build payload with _raw_body
        $payload = ['_raw_body' => $body];

        $result = $provider->verifyWebhook($payload, $wrongSignature);

        $this->assertFalse(
            $result,
            "verifyWebhook() should return false when signature is computed with wrong secret. " .
            "Correct secret: '{$correctSecret}', Wrong secret: '{$wrongSecret}'"
        );
    }

    /**
     * @dataProvider tamperedBodyProvider
     *
     * Property: HMAC-SHA512 with tampered body fails verifyWebhook()
     */
    public function test_tampered_body_fails_verification(string $originalBody, string $tamperedBody, string $secret): void
    {
        $provider = new FlutterwaveProvider(
            'https://api.flutterwave.com',
            'test_secret_key_123',
            $secret
        );

        // Compute signature with the ORIGINAL body
        $signature = hash_hmac('sha512', $originalBody, $secret);

        // Verify with the TAMPERED body — should fail
        $payload = ['_raw_body' => $tamperedBody];

        $result = $provider->verifyWebhook($payload, $signature);

        $this->assertFalse(
            $result,
            "verifyWebhook() should return false when body is tampered after signing. " .
            "Original body length: " . strlen($originalBody) . ", Tampered body length: " . strlen($tamperedBody)
        );
    }

    /**
     * Edge case: null signature always fails.
     */
    public function test_null_signature_fails_verification(): void
    {
        $provider = new FlutterwaveProvider(
            'https://api.flutterwave.com',
            'test_secret_key_123',
            'webhook_secret_hash'
        );

        $payload = ['_raw_body' => '{"event":"charge.completed","data":{"id":123}}'];

        $result = $provider->verifyWebhook($payload, null);

        $this->assertFalse($result, "verifyWebhook() should return false when signature is null");
    }

    /**
     * Edge case: empty string signature always fails.
     */
    public function test_empty_signature_fails_verification(): void
    {
        $provider = new FlutterwaveProvider(
            'https://api.flutterwave.com',
            'test_secret_key_123',
            'webhook_secret_hash'
        );

        $payload = ['_raw_body' => '{"event":"charge.completed","data":{"id":123}}'];

        $result = $provider->verifyWebhook($payload, '');

        $this->assertFalse($result, "verifyWebhook() should return false when signature is empty string");
    }

    /**
     * Edge case: empty webhook secret hash always fails.
     */
    public function test_empty_webhook_secret_hash_fails_verification(): void
    {
        $provider = new FlutterwaveProvider(
            'https://api.flutterwave.com',
            'test_secret_key_123',
            '' // empty webhook secret hash
        );

        $payload = ['_raw_body' => '{"event":"charge.completed","data":{"id":123}}'];
        $signature = hash_hmac('sha512', '{"event":"charge.completed","data":{"id":123}}', '');

        $result = $provider->verifyWebhook($payload, $signature);

        $this->assertFalse($result, "verifyWebhook() should return false when webhook secret hash is empty");
    }

    // ========== Helper Methods for Random Data Generation ==========

    /**
     * Generate a random request body string (simulating JSON webhook payloads).
     */
    private static function generateRandomBody(int $seed): string
    {
        mt_srand($seed * 7919); // Use prime multiplier for better distribution

        $templates = [
            // Flutterwave-style webhook payloads
            fn() => json_encode([
                'event' => self::randomElement(['charge.completed', 'transfer.completed', 'transfer.failed']),
                'data' => [
                    'id' => mt_rand(100000, 9999999),
                    'tx_ref' => 'txn_' . self::randomAlphanumeric(12),
                    'flw_ref' => 'FLW-' . self::randomAlphanumeric(16),
                    'amount' => mt_rand(100, 1000000) / 100,
                    'currency' => self::randomElement(['NGN', 'USD', 'GBP', 'EUR']),
                    'status' => 'successful',
                    'customer' => [
                        'name' => self::randomAlphanumeric(8) . ' ' . self::randomAlphanumeric(6),
                        'email' => self::randomAlphanumeric(8) . '@example.com',
                        'phone_number' => '+234' . mt_rand(7000000000, 9099999999),
                    ],
                    'narration' => self::randomAlphanumeric(mt_rand(5, 30)),
                    'created_at' => '2024-' . str_pad(mt_rand(1, 12), 2, '0', STR_PAD_LEFT) . '-' . str_pad(mt_rand(1, 28), 2, '0', STR_PAD_LEFT),
                ],
            ]),
            // Simple JSON objects
            fn() => json_encode([
                'key_' . mt_rand(1, 100) => self::randomAlphanumeric(mt_rand(5, 50)),
                'amount' => mt_rand(1, 999999) / 100,
                'reference' => self::randomAlphanumeric(20),
                'timestamp' => time() - mt_rand(0, 86400),
            ]),
            // Raw string bodies
            fn() => self::randomAlphanumeric(mt_rand(10, 500)),
            // Nested JSON
            fn() => json_encode([
                'event' => 'charge.completed',
                'data' => [
                    'id' => mt_rand(1, 99999999),
                    'amount' => mt_rand(50, 5000000) / 100,
                    'metadata' => [
                        'custom_field_' . mt_rand(1, 10) => self::randomAlphanumeric(15),
                        'nested' => ['deep' => mt_rand(1, 1000)],
                    ],
                ],
            ]),
        ];

        $template = $templates[mt_rand(0, count($templates) - 1)];
        return $template();
    }

    /**
     * Generate a random secret hash string.
     */
    private static function generateRandomSecret(int $seed): string
    {
        mt_srand($seed * 6271); // Different prime for secret generation

        $lengths = [16, 24, 32, 40, 48, 64];
        $length = $lengths[mt_rand(0, count($lengths) - 1)];

        return self::randomAlphanumeric($length);
    }

    /**
     * Tamper a body string in various ways.
     */
    private static function tamperBody(string $body, int $seed): string
    {
        mt_srand($seed * 4517);

        $methods = [
            // Append extra character
            fn($b) => $b . chr(mt_rand(32, 126)),
            // Prepend extra character
            fn($b) => chr(mt_rand(32, 126)) . $b,
            // Flip a random byte
            function ($b) {
                if (strlen($b) === 0) return 'x';
                $pos = mt_rand(0, strlen($b) - 1);
                $b[$pos] = chr((ord($b[$pos]) + 1) % 128);
                return $b;
            },
            // Remove last character
            fn($b) => strlen($b) > 1 ? substr($b, 0, -1) : $b . 'x',
            // Replace a segment
            function ($b) {
                if (strlen($b) < 3) return $b . 'tampered';
                $pos = mt_rand(0, strlen($b) - 3);
                return substr($b, 0, $pos) . 'XX' . substr($b, $pos + 2);
            },
        ];

        $method = $methods[mt_rand(0, count($methods) - 1)];
        $tampered = $method($body);

        // Ensure tampered body is actually different
        if ($tampered === $body) {
            $tampered .= '_tampered';
        }

        return $tampered;
    }

    /**
     * Generate a random alphanumeric string.
     */
    private static function randomAlphanumeric(int $length): string
    {
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $result = '';
        for ($i = 0; $i < $length; $i++) {
            $result .= $chars[mt_rand(0, strlen($chars) - 1)];
        }
        return $result;
    }

    /**
     * Pick a random element from an array.
     */
    private static function randomElement(array $items): string
    {
        return $items[mt_rand(0, count($items) - 1)];
    }
}
