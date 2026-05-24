<?php

namespace Tests\Unit;

use App\Http\Resources\TransactionResource;
use App\Http\Resources\VirtualAccountResource;
use App\Http\Resources\WithdrawalResource;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Transaction;
use App\Models\VirtualAccount;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Feature: flutterwave-payment-infrastructure, Property 9: Provider Isolation in Merchant Responses
 *
 * For any transaction or API response returned to a merchant, the response SHALL NOT contain
 * provider-specific identifiers (flutterwave_reference, provider_transaction_id, provider error codes,
 * provider name) and SHALL use only the internal transaction_reference formatted as "TXN_{date}_{alphanumeric}".
 *
 * Validates: Requirements 19.1, 19.2, 19.5, 19.6
 */
class ProviderIsolationPropertyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Provider-specific field names that MUST NOT appear in merchant-facing responses.
     */
    private const PROVIDER_SPECIFIC_FIELDS = [
        'flutterwave_reference',
        'provider_transaction_id',
        'provider_name',
        'provider_payload',
        'provider_reference',
        'provider_error_code',
        'provider_error',
        'provider_message',
    ];

    /**
     * Provider-specific values/identifiers that MUST NOT appear in response values.
     */
    private const PROVIDER_IDENTIFIERS = [
        'flutterwave',
        'FLW-',
        'FLWSECK-',
    ];

    /**
     * Provider-specific error codes that MUST NOT appear in responses.
     */
    private const PROVIDER_ERROR_CODES = [
        'ERR_FLUTTERWAVE',
        'FLW_ERR',
        'PROVIDER_ERROR',
        'flw_error',
    ];

    // ─── Helpers ─────────────────────────────────────────────────────────

    private function createMerchant(): Merchant
    {
        return Merchant::create([
            'business_name' => 'Test Business ' . uniqid(),
            'business_email' => 'test' . uniqid() . '@example.com',
            'phone' => '080' . mt_rand(10000000, 99999999),
            'password' => 'password123',
            'status' => 'active',
            'available_balance' => mt_rand(10000, 9999999) / 100,
            'pending_balance' => 0.00,
            'withdrawn_balance' => mt_rand(0, 500000) / 100,
        ]);
    }

    private function createCustomer(Merchant $merchant): Customer
    {
        return Customer::create([
            'merchant_id' => $merchant->id,
            'customer_name' => 'Customer ' . uniqid(),
            'customer_email' => 'customer' . uniqid() . '@example.com',
            'customer_phone' => '080' . mt_rand(10000000, 99999999),
        ]);
    }

    /**
     * Generate a valid internal transaction reference in the format TXN_{date}_{alphanumeric}.
     */
    private function generateTransactionReference(): string
    {
        $date = now()->format('Ymd');
        $alphanumeric = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 10));
        return "TXN_{$date}_{$alphanumeric}";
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
     * Recursively flatten an array to check all keys and values.
     */
    private function flattenArray(array $array, string $prefix = ''): array
    {
        $result = [];
        foreach ($array as $key => $value) {
            $fullKey = $prefix ? "{$prefix}.{$key}" : $key;
            $result[] = ['key' => $fullKey, 'value' => $value];
            if (is_array($value)) {
                $result = array_merge($result, $this->flattenArray($value, $fullKey));
            }
        }
        return $result;
    }

    /**
     * Assert that a response array contains no provider-specific identifiers.
     */
    private function assertNoProviderLeakage(array $responseData, string $context): void
    {
        $flattened = $this->flattenArray($responseData);

        foreach ($flattened as $item) {
            $key = $item['key'];
            $value = $item['value'];

            // Check keys don't contain provider-specific field names
            foreach (self::PROVIDER_SPECIFIC_FIELDS as $providerField) {
                $this->assertStringNotContainsString(
                    $providerField,
                    $key,
                    "Response key '{$key}' contains provider-specific field '{$providerField}'. Context: {$context}"
                );
            }

            // Check string values don't contain provider identifiers
            if (is_string($value)) {
                foreach (self::PROVIDER_IDENTIFIERS as $identifier) {
                    // Skip checking if the value is a legitimate platform field (e.g., bank_name could contain "bank")
                    // Only check for provider-specific prefixes and names
                    $this->assertStringNotContainsString(
                        $identifier,
                        $value,
                        "Response value for '{$key}' contains provider identifier '{$identifier}': '{$value}'. Context: {$context}"
                    );
                }

                // Check for provider error codes
                foreach (self::PROVIDER_ERROR_CODES as $errorCode) {
                    $this->assertStringNotContainsString(
                        $errorCode,
                        $value,
                        "Response value for '{$key}' contains provider error code '{$errorCode}': '{$value}'. Context: {$context}"
                    );
                }
            }
        }
    }

    /**
     * Assert that a transaction_reference follows the TXN_{date}_{alphanumeric} format.
     */
    private function assertValidTransactionReference(string $reference, string $context): void
    {
        $this->assertMatchesRegularExpression(
            '/^TXN_\d{8}_[A-Z0-9]+$/',
            $reference,
            "Transaction reference '{$reference}' does not match format 'TXN_{date}_{alphanumeric}'. Context: {$context}"
        );
    }

    // ─── Property Tests ──────────────────────────────────────────────────

    /**
     * Property 9: TransactionResource excludes provider-specific fields.
     *
     * Generate 120 transaction scenarios with various provider-specific data stored internally,
     * and assert that TransactionResource never exposes them in the response.
     *
     * **Validates: Requirements 19.1, 19.2, 19.5, 19.6**
     */
    public function test_property_transaction_resource_excludes_provider_fields(): void
    {
        $merchant = $this->createMerchant();
        $customer = $this->createCustomer($merchant);

        $va = VirtualAccount::create([
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'account_number' => '99' . mt_rand(10000000, 99999999),
            'account_name' => 'Test Account',
            'bank_name' => 'Wema Bank',
            'provider_reference' => 'FLW-VA-' . uniqid(),
            'provider_name' => 'flutterwave',
            'provider_payload' => ['order_ref' => 'FLW-ORDER-123'],
            'status' => 'active',
        ]);

        $request = Request::create('/api/v1/transactions', 'GET');
        $casesChecked = 0;

        for ($i = 0; $i < 120; $i++) {
            mt_srand($i * 4271);

            $txnRef = $this->generateTransactionReference();
            $statuses = ['successful', 'failed', 'pending', 'reversed'];
            $types = ['deposit', 'withdrawal'];
            $currencies = ['NGN', 'USD', 'GBP'];
            $providerNames = ['flutterwave'];

            $amount = round(mt_rand(100, 10000000) / 100, 2);
            $fee = round($amount * mt_rand(1, 5) / 100, 2);
            $netAmount = round($amount - $fee, 2);

            // Create transaction with provider-specific data stored internally
            $transaction = Transaction::create([
                'merchant_id' => $merchant->id,
                'customer_id' => $customer->id,
                'virtual_account_id' => $va->id,
                'transaction_reference' => $txnRef,
                'provider_reference' => 'FLW-REF-' . self::randomAlphanumeric(12),
                'provider_name' => $providerNames[mt_rand(0, count($providerNames) - 1)],
                'provider_transaction_id' => 'FLW-TXN-' . mt_rand(100000, 9999999),
                'provider_payload' => [
                    'flw_ref' => 'FLW-' . self::randomAlphanumeric(10),
                    'provider_error_code' => 'ERR_FLUTTERWAVE_' . mt_rand(100, 999),
                    'provider_name' => 'flutterwave',
                ],
                'amount' => $amount,
                'fee' => $fee,
                'net_amount' => $netAmount,
                'provider_fee' => round($fee * 0.3, 2),
                'bridgenetic_fee' => round($fee * 0.7, 2),
                'flutterwave_reference' => 'FLW-CHARGE-' . self::randomAlphanumeric(15),
                'currency' => $currencies[mt_rand(0, count($currencies) - 1)],
                'payer_name' => 'Payer ' . self::randomAlphanumeric(6),
                'payer_bank' => 'GTBank',
                'narration' => 'Payment ' . $i,
                'status' => $statuses[mt_rand(0, count($statuses) - 1)],
                'type' => $types[mt_rand(0, count($types) - 1)],
                'processed_at' => now(),
                'verified_at' => now(),
            ]);

            // Transform through TransactionResource
            $resource = new TransactionResource($transaction);
            $responseData = $resource->toArray($request);

            // Assert: no provider-specific fields or values in response
            $this->assertNoProviderLeakage(
                $responseData,
                "TransactionResource case {$i} (ref={$txnRef})"
            );

            // Assert: response uses internal transaction_reference
            $this->assertArrayHasKey('transaction_reference', $responseData);
            $this->assertValidTransactionReference(
                $responseData['transaction_reference'],
                "TransactionResource case {$i}"
            );

            // Assert: specific provider fields are NOT present
            $this->assertArrayNotHasKey('flutterwave_reference', $responseData);
            $this->assertArrayNotHasKey('provider_transaction_id', $responseData);
            $this->assertArrayNotHasKey('provider_name', $responseData);
            $this->assertArrayNotHasKey('provider_payload', $responseData);
            $this->assertArrayNotHasKey('provider_reference', $responseData);
            $this->assertArrayNotHasKey('provider_fee', $responseData);
            $this->assertArrayNotHasKey('bridgenetic_fee', $responseData);

            $casesChecked++;
        }

        $this->assertGreaterThanOrEqual(
            100,
            $casesChecked,
            'Property test must check at least 100 transaction resource cases. Got: ' . $casesChecked
        );
    }

    /**
     * Property 9: VirtualAccountResource excludes provider-specific fields.
     *
     * Generate 120 virtual account scenarios and assert that VirtualAccountResource
     * never exposes provider-specific identifiers.
     *
     * **Validates: Requirements 19.1, 19.2, 19.5, 19.6**
     */
    public function test_property_virtual_account_resource_excludes_provider_fields(): void
    {
        $merchant = $this->createMerchant();
        $customer = $this->createCustomer($merchant);

        $request = Request::create('/api/v1/virtual-accounts', 'GET');
        $casesChecked = 0;

        for ($i = 0; $i < 120; $i++) {
            mt_srand($i * 6173);

            $providerNames = ['flutterwave'];
            $bankNames = ['Wema Bank', 'Sterling Bank', 'Providus Bank'];
            $statuses = ['active', 'inactive', 'closed'];

            // Create virtual account with provider-specific data stored internally
            $va = VirtualAccount::create([
                'merchant_id' => $merchant->id,
                'customer_id' => $customer->id,
                'account_number' => str_pad((string)mt_rand(0, 9999999999), 10, '0', STR_PAD_LEFT),
                'account_name' => 'Account ' . self::randomAlphanumeric(8),
                'bank_name' => $bankNames[mt_rand(0, count($bankNames) - 1)],
                'provider_reference' => 'FLW-VA-' . self::randomAlphanumeric(12),
                'provider_name' => $providerNames[mt_rand(0, count($providerNames) - 1)],
                'provider_payload' => [
                    'flw_ref' => 'FLWSECK-' . self::randomAlphanumeric(10),
                    'order_ref' => 'FLW-ORDER-' . mt_rand(1000, 9999),
                    'provider_name' => 'flutterwave',
                    'provider_error_code' => 'FLW_ERR_' . mt_rand(100, 999),
                ],
                'status' => $statuses[mt_rand(0, count($statuses) - 1)],
            ]);

            // Transform through VirtualAccountResource
            $resource = new VirtualAccountResource($va);
            $responseData = $resource->toArray($request);

            // Assert: no provider-specific fields or values in response
            $this->assertNoProviderLeakage(
                $responseData,
                "VirtualAccountResource case {$i} (account={$va->account_number})"
            );

            // Assert: specific provider fields are NOT present
            $this->assertArrayNotHasKey('provider_reference', $responseData);
            $this->assertArrayNotHasKey('provider_name', $responseData);
            $this->assertArrayNotHasKey('provider_payload', $responseData);

            $casesChecked++;
        }

        $this->assertGreaterThanOrEqual(
            100,
            $casesChecked,
            'Property test must check at least 100 virtual account resource cases. Got: ' . $casesChecked
        );
    }

    /**
     * Property 9: WithdrawalResource excludes provider-specific fields.
     *
     * Generate 120 withdrawal scenarios and assert that WithdrawalResource
     * never exposes provider-specific identifiers.
     *
     * **Validates: Requirements 19.1, 19.2, 19.5, 19.6**
     */
    public function test_property_withdrawal_resource_excludes_provider_fields(): void
    {
        $merchant = $this->createMerchant();

        $request = Request::create('/api/v1/withdrawals', 'GET');
        $casesChecked = 0;

        for ($i = 0; $i < 120; $i++) {
            mt_srand($i * 9371);

            $statuses = ['pending', 'approved', 'processing', 'completed', 'successful', 'failed', 'rejected'];
            $bankNames = ['GTBank', 'Access Bank', 'First Bank', 'UBA', 'Zenith Bank'];
            $amount = round(mt_rand(1000, 5000000) / 100, 2);
            $fee = round(mt_rand(10, 5000) / 100, 2);

            // Create withdrawal with provider-specific data stored internally
            $withdrawal = Withdrawal::create([
                'merchant_id' => $merchant->id,
                'amount' => $amount,
                'fee' => $fee,
                'bank_name' => $bankNames[mt_rand(0, count($bankNames) - 1)],
                'account_name' => 'Account ' . self::randomAlphanumeric(8),
                'account_number' => str_pad((string)mt_rand(0, 9999999999), 10, '0', STR_PAD_LEFT),
                'bank_code' => str_pad((string)mt_rand(0, 999), 3, '0', STR_PAD_LEFT),
                'flutterwave_reference' => 'FLW-TRANSFER-' . self::randomAlphanumeric(12),
                'status' => $statuses[mt_rand(0, count($statuses) - 1)],
                'reference' => 'WDR-' . self::randomAlphanumeric(10) . $i,
                'failure_reason' => mt_rand(0, 1) ? 'Flutterwave transfer failed: ERR_FLUTTERWAVE_503' : null,
                'retry_count' => mt_rand(0, 3),
            ]);

            // Transform through WithdrawalResource
            $resource = new WithdrawalResource($withdrawal);
            $responseData = $resource->toArray($request);

            // Assert: no provider-specific fields or values in response
            $this->assertNoProviderLeakage(
                $responseData,
                "WithdrawalResource case {$i} (ref={$withdrawal->reference})"
            );

            // Assert: specific provider fields are NOT present
            $this->assertArrayNotHasKey('flutterwave_reference', $responseData);
            $this->assertArrayNotHasKey('bank_code', $responseData);
            $this->assertArrayNotHasKey('retry_count', $responseData);
            $this->assertArrayNotHasKey('failure_reason', $responseData);
            $this->assertArrayNotHasKey('rejection_reason', $responseData);

            $casesChecked++;
        }

        $this->assertGreaterThanOrEqual(
            100,
            $casesChecked,
            'Property test must check at least 100 withdrawal resource cases. Got: ' . $casesChecked
        );
    }

    /**
     * Property 9: Combined resource isolation across all response types.
     *
     * Generate mixed scenarios combining transactions, virtual accounts, and withdrawals
     * to verify provider isolation holds across all merchant-facing response types.
     *
     * **Validates: Requirements 19.1, 19.2, 19.5, 19.6**
     */
    public function test_property_combined_responses_maintain_provider_isolation(): void
    {
        $merchant = $this->createMerchant();
        $customer = $this->createCustomer($merchant);
        $request = Request::create('/api/v1/data', 'GET');
        $casesChecked = 0;

        for ($i = 0; $i < 120; $i++) {
            mt_srand($i * 3517);

            $resourceType = mt_rand(0, 2);

            switch ($resourceType) {
                case 0: // Transaction
                    $txnRef = $this->generateTransactionReference();
                    $amount = round(mt_rand(100, 10000000) / 100, 2);
                    $fee = round($amount * mt_rand(1, 5) / 100, 2);

                    $va = VirtualAccount::create([
                        'merchant_id' => $merchant->id,
                        'customer_id' => $customer->id,
                        'account_number' => str_pad((string)mt_rand(0, 9999999999), 10, '0', STR_PAD_LEFT),
                        'account_name' => 'VA ' . self::randomAlphanumeric(6),
                        'bank_name' => 'Wema Bank',
                        'provider_reference' => 'FLW-VA-' . self::randomAlphanumeric(10),
                        'provider_name' => 'flutterwave',
                        'provider_payload' => ['flw_ref' => 'FLW-' . self::randomAlphanumeric(8)],
                        'status' => 'active',
                    ]);

                    $transaction = Transaction::create([
                        'merchant_id' => $merchant->id,
                        'customer_id' => $customer->id,
                        'virtual_account_id' => $va->id,
                        'transaction_reference' => $txnRef,
                        'provider_reference' => 'FLW-REF-' . self::randomAlphanumeric(10),
                        'provider_name' => 'flutterwave',
                        'provider_transaction_id' => 'FLW-' . mt_rand(100000, 9999999),
                        'provider_payload' => ['provider_name' => 'flutterwave', 'flw_ref' => 'FLW-' . self::randomAlphanumeric(8)],
                        'amount' => $amount,
                        'fee' => $fee,
                        'net_amount' => $amount - $fee,
                        'provider_fee' => round($fee * 0.4, 2),
                        'bridgenetic_fee' => round($fee * 0.6, 2),
                        'flutterwave_reference' => 'FLW-CHARGE-' . self::randomAlphanumeric(12),
                        'currency' => 'NGN',
                        'status' => 'successful',
                        'type' => 'deposit',
                        'processed_at' => now(),
                        'verified_at' => now(),
                    ]);

                    $resource = new TransactionResource($transaction);
                    $responseData = $resource->toArray($request);

                    // Verify transaction_reference format
                    $this->assertValidTransactionReference(
                        $responseData['transaction_reference'],
                        "Combined case {$i} (transaction)"
                    );
                    break;

                case 1: // Virtual Account
                    $va = VirtualAccount::create([
                        'merchant_id' => $merchant->id,
                        'customer_id' => $customer->id,
                        'account_number' => str_pad((string)mt_rand(0, 9999999999), 10, '0', STR_PAD_LEFT),
                        'account_name' => 'Account ' . self::randomAlphanumeric(8),
                        'bank_name' => 'Sterling Bank',
                        'provider_reference' => 'FLWSECK-' . self::randomAlphanumeric(15),
                        'provider_name' => 'flutterwave',
                        'provider_payload' => [
                            'order_ref' => 'FLW-ORDER-' . mt_rand(1000, 9999),
                            'flw_ref' => 'FLW-' . self::randomAlphanumeric(10),
                        ],
                        'status' => 'active',
                    ]);

                    $resource = new VirtualAccountResource($va);
                    $responseData = $resource->toArray($request);
                    break;

                case 2: // Withdrawal
                    $withdrawal = Withdrawal::create([
                        'merchant_id' => $merchant->id,
                        'amount' => round(mt_rand(1000, 5000000) / 100, 2),
                        'fee' => round(mt_rand(10, 5000) / 100, 2),
                        'bank_name' => 'Access Bank',
                        'account_name' => 'Merchant ' . self::randomAlphanumeric(6),
                        'account_number' => str_pad((string)mt_rand(0, 9999999999), 10, '0', STR_PAD_LEFT),
                        'bank_code' => '044',
                        'flutterwave_reference' => 'FLW-TRANSFER-' . self::randomAlphanumeric(12),
                        'status' => 'completed',
                        'reference' => 'WDR-' . self::randomAlphanumeric(10),
                        'failure_reason' => null,
                        'retry_count' => 0,
                    ]);

                    $resource = new WithdrawalResource($withdrawal);
                    $responseData = $resource->toArray($request);
                    break;
            }

            // Assert: no provider leakage in any response type
            $this->assertNoProviderLeakage(
                $responseData,
                "Combined case {$i} (type={$resourceType})"
            );

            $casesChecked++;
        }

        $this->assertGreaterThanOrEqual(
            100,
            $casesChecked,
            'Property test must check at least 100 combined resource cases. Got: ' . $casesChecked
        );
    }
}
