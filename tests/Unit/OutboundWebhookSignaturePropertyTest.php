<?php

namespace Tests\Unit;

use App\Services\WebhookService;
use Tests\TestCase;

/**
 * Feature: flutterwave-payment-infrastructure, Property 10: Outbound Webhook Signature Correctness
 *
 * For any webhook payload and merchant secret_key, the X-Bridgenetic-Signature header SHALL
 * contain the hex-encoded HMAC-SHA512 of the JSON-encoded payload using the merchant's secret_key,
 * and a recipient computing the same HMAC SHALL be able to verify the signature matches.
 *
 * Validates: Requirements 9.2
 */
class OutboundWebhookSignaturePropertyTest extends TestCase
{
    private WebhookService $webhookService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->webhookService = new WebhookService();
    }

    /**
     * Generate 120 random payloads and merchant secret keys for signature correctness testing.
     */
    public static function signatureCorrectnessProvider(): array
    {
        $cases = [];

        for ($i = 0; $i < 120; $i++) {
            $payload = self::generateRandomPayload($i);
            $secretKey = self::generateRandomSecretKey($i);
            $cases["signature_correctness_case_{$i}"] = [$payload, $secretKey];
        }

        return $cases;
    }

    /**
     * Generate 120 random payloads and secret keys for recipient verification testing.
     */
    public static function recipientVerificationProvider(): array
    {
        $cases = [];

        for ($i = 0; $i < 120; $i++) {
            $payload = self::generateRandomPayload($i + 500);
            $secretKey = self::generateRandomSecretKey($i + 500);
            $cases["recipient_verification_case_{$i}"] = [$payload, $secretKey];
        }

        return $cases;
    }

    /**
     * @dataProvider signatureCorrectnessProvider
     *
     * Property: X-Bridgenetic-Signature = hex HMAC-SHA512 of JSON payload with merchant secret_key
     */
    public function test_signature_equals_hmac_sha512_of_json_payload(array $payload, string $secretKey): void
    {
        $signature = $this->webhookService->signPayload($payload, $secretKey);

        // Independently compute the expected HMAC-SHA512
        $expectedSignature = hash_hmac('sha512', json_encode($payload), $secretKey);

        $this->assertSame(
            $expectedSignature,
            $signature,
            "signPayload() must return hex HMAC-SHA512 of JSON-encoded payload with merchant secret_key. " .
            "Payload keys: [" . implode(', ', array_keys($payload)) . "], " .
            "Secret length: " . strlen($secretKey)
        );

        // Verify the signature is a valid hex string (128 chars for SHA-512)
        $this->assertMatchesRegularExpression(
            '/^[a-f0-9]{128}$/',
            $signature,
            "Signature must be a 128-character lowercase hex string (SHA-512 output)"
        );
    }

    /**
     * @dataProvider recipientVerificationProvider
     *
     * Property: recipient can verify signature by recomputing same HMAC
     */
    public function test_recipient_can_verify_signature_by_recomputing_hmac(array $payload, string $secretKey): void
    {
        // Sender signs the payload
        $signature = $this->webhookService->signPayload($payload, $secretKey);

        // Simulate recipient receiving the payload and signature
        // Recipient recomputes HMAC-SHA512 using the same payload and their copy of the secret key
        $recipientComputed = hash_hmac('sha512', json_encode($payload), $secretKey);

        // Recipient verifies using hash_equals (timing-safe comparison)
        $verified = hash_equals($recipientComputed, $signature);

        $this->assertTrue(
            $verified,
            "Recipient must be able to verify the signature by recomputing HMAC-SHA512 " .
            "of the JSON payload with the shared merchant secret_key. " .
            "Sender signature: {$signature}, Recipient computed: {$recipientComputed}"
        );
    }

    /**
     * Verify the signature header constant is correctly defined.
     */
    public function test_signature_header_constant_is_defined(): void
    {
        $this->assertSame(
            'X-Bridgenetic-Signature',
            WebhookService::SIGNATURE_HEADER,
            "SIGNATURE_HEADER constant must be 'X-Bridgenetic-Signature'"
        );
    }

    /**
     * Verify that different payloads produce different signatures with the same key.
     */
    public function test_different_payloads_produce_different_signatures(): void
    {
        $secretKey = 'merchant_secret_key_test_12345';

        for ($i = 0; $i < 50; $i++) {
            $payload1 = self::generateRandomPayload($i);
            $payload2 = self::generateRandomPayload($i + 1000);

            // Only assert if payloads are actually different
            if (json_encode($payload1) !== json_encode($payload2)) {
                $sig1 = $this->webhookService->signPayload($payload1, $secretKey);
                $sig2 = $this->webhookService->signPayload($payload2, $secretKey);

                $this->assertNotSame(
                    $sig1,
                    $sig2,
                    "Different payloads must produce different signatures with the same key"
                );
            }
        }
    }

    /**
     * Verify that same payload with different keys produces different signatures.
     */
    public function test_same_payload_different_keys_produce_different_signatures(): void
    {
        $payload = ['event' => 'deposit.success', 'amount' => 5000, 'reference' => 'TXN_20240101_ABC123'];

        for ($i = 0; $i < 50; $i++) {
            $key1 = self::generateRandomSecretKey($i);
            $key2 = self::generateRandomSecretKey($i + 2000);

            if ($key1 !== $key2) {
                $sig1 = $this->webhookService->signPayload($payload, $key1);
                $sig2 = $this->webhookService->signPayload($payload, $key2);

                $this->assertNotSame(
                    $sig1,
                    $sig2,
                    "Same payload with different keys must produce different signatures"
                );
            }
        }
    }

    // ========== Helper Methods for Random Data Generation ==========

    /**
     * Generate a random webhook payload simulating outbound merchant webhook events.
     */
    private static function generateRandomPayload(int $seed): array
    {
        mt_srand($seed * 8831);

        $events = ['deposit.success', 'deposit.failed', 'withdrawal.completed', 'withdrawal.failed', 'settlement.completed'];
        $currencies = ['NGN', 'USD', 'GBP', 'EUR'];
        $statuses = ['successful', 'failed', 'pending', 'completed'];

        $templates = [
            // Deposit success payload
            function () use ($events, $currencies, $statuses) {
                return [
                    'event' => $events[mt_rand(0, count($events) - 1)],
                    'transaction_reference' => 'TXN_' . date('Ymd') . '_' . self::randomAlphanumeric(8),
                    'amount' => mt_rand(100, 10000000) / 100,
                    'currency' => $currencies[mt_rand(0, count($currencies) - 1)],
                    'status' => $statuses[mt_rand(0, count($statuses) - 1)],
                    'timestamp' => date('Y-m-d\TH:i:s\Z', time() - mt_rand(0, 86400)),
                ];
            },
            // Withdrawal update payload
            function () use ($events, $currencies) {
                return [
                    'event' => 'withdrawal.' . (mt_rand(0, 1) ? 'completed' : 'failed'),
                    'transaction_reference' => 'WDR_' . self::randomAlphanumeric(12),
                    'amount' => mt_rand(500, 5000000) / 100,
                    'fee' => mt_rand(10, 5000) / 100,
                    'currency' => $currencies[mt_rand(0, count($currencies) - 1)],
                    'status' => mt_rand(0, 1) ? 'completed' : 'failed',
                    'bank_name' => self::randomAlphanumeric(mt_rand(5, 15)) . ' Bank',
                    'account_number' => str_pad((string)mt_rand(0, 9999999999), 10, '0', STR_PAD_LEFT),
                    'timestamp' => date('Y-m-d\TH:i:s\Z', time() - mt_rand(0, 3600)),
                ];
            },
            // Minimal payload
            function () use ($events) {
                return [
                    'event' => $events[mt_rand(0, count($events) - 1)],
                    'reference' => self::randomAlphanumeric(16),
                    'amount' => mt_rand(1, 999999) / 100,
                    'status' => 'successful',
                ];
            },
            // Complex nested payload
            function () use ($events, $currencies) {
                return [
                    'event' => $events[mt_rand(0, count($events) - 1)],
                    'transaction_reference' => 'TXN_' . self::randomAlphanumeric(10),
                    'amount' => mt_rand(100, 50000000) / 100,
                    'currency' => $currencies[mt_rand(0, count($currencies) - 1)],
                    'status' => 'successful',
                    'customer' => [
                        'name' => self::randomAlphanumeric(6) . ' ' . self::randomAlphanumeric(8),
                        'email' => self::randomAlphanumeric(8) . '@' . self::randomAlphanumeric(5) . '.com',
                    ],
                    'metadata' => [
                        'merchant_id' => mt_rand(1, 10000),
                        'virtual_account' => self::randomAlphanumeric(10),
                        'narration' => self::randomAlphanumeric(mt_rand(5, 30)),
                    ],
                    'timestamp' => date('Y-m-d\TH:i:s\Z'),
                ];
            },
        ];

        $template = $templates[mt_rand(0, count($templates) - 1)];
        return $template();
    }

    /**
     * Generate a random merchant secret key.
     */
    private static function generateRandomSecretKey(int $seed): string
    {
        mt_srand($seed * 7393);

        // Merchant secret keys vary in length and composition
        $formats = [
            // Standard alphanumeric keys
            fn() => 'sk_' . self::randomAlphanumeric(mt_rand(24, 48)),
            // Hex-encoded keys
            fn() => bin2hex(random_bytes(mt_rand(16, 32))),
            // Base64-style keys
            fn() => self::randomAlphanumeric(mt_rand(32, 64)),
            // Short keys (still valid)
            fn() => self::randomAlphanumeric(mt_rand(8, 16)),
        ];

        $format = $formats[mt_rand(0, count($formats) - 1)];
        return $format();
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
}
