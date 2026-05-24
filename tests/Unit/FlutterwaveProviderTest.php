<?php

namespace Tests\Unit;

use App\Services\Providers\FlutterwaveProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FlutterwaveProviderTest extends TestCase
{
    use RefreshDatabase;

    private FlutterwaveProvider $provider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->provider = new FlutterwaveProvider(
            'https://api.flutterwave.com',
            'FLWSECK_TEST-abc123xyz',
            'my_webhook_hash_secret'
        );
    }

    // ─── createVirtualAccount ────────────────────────────────────────────

    public function test_create_virtual_account_success(): void
    {
        Http::fake([
            'api.flutterwave.com/v3/virtual-account-numbers' => Http::response([
                'status' => 'success',
                'message' => 'Virtual account created',
                'data' => [
                    'account_number' => '7824032456',
                    'bank_name' => 'Wema Bank',
                    'flw_ref' => 'FLW-VA-123456',
                    'order_ref' => 'URF_1234567890',
                ],
            ], 200),
        ]);

        $result = $this->provider->createVirtualAccount([
            'email' => 'customer@example.com',
            'bvn' => '12345678901',
            'tx_ref' => 'va_test_ref_001',
            'account_name' => 'John Doe Store',
            'first_name' => 'John',
            'last_name' => 'Doe',
            'phone' => '08012345678',
        ]);

        $this->assertTrue($result['success']);
        $this->assertEquals('7824032456', $result['data']['account_number']);
        $this->assertEquals('John Doe Store', $result['data']['account_name']);
        $this->assertEquals('Wema Bank', $result['data']['bank_name']);
        $this->assertEquals('FLW-VA-123456', $result['data']['reference']);
        $this->assertArrayHasKey('provider_payload', $result['data']);
    }

    public function test_create_virtual_account_error_response(): void
    {
        Http::fake([
            'api.flutterwave.com/v3/virtual-account-numbers' => Http::response([
                'status' => 'error',
                'message' => 'BVN is invalid',
                'data' => null,
            ], 400),
        ]);

        $result = $this->provider->createVirtualAccount([
            'email' => 'customer@example.com',
            'bvn' => 'invalid',
            'account_name' => 'Test Account',
        ]);

        $this->assertFalse($result['success']);
        $this->assertEquals('BVN is invalid', $result['message']);
    }

    // ─── verifyTransaction ───────────────────────────────────────────────

    public function test_verify_transaction_success(): void
    {
        Http::fake([
            'api.flutterwave.com/v3/transactions/12345/verify' => Http::response([
                'status' => 'success',
                'message' => 'Transaction fetched successfully',
                'data' => [
                    'id' => 12345,
                    'tx_ref' => 'TXN_20250101_ABC123',
                    'flw_ref' => 'FLW-MOCK-123',
                    'amount' => 5000.00,
                    'currency' => 'NGN',
                    'status' => 'successful',
                    'payment_type' => 'bank_transfer',
                    'created_at' => '2025-01-01T12:00:00.000Z',
                ],
            ], 200),
        ]);

        $result = $this->provider->verifyTransaction(['id' => 12345]);

        $this->assertTrue($result['success']);
        $this->assertEquals(12345, $result['data']['id']);
        $this->assertEquals('TXN_20250101_ABC123', $result['data']['tx_ref']);
        $this->assertEquals(5000.00, $result['data']['amount']);
        $this->assertEquals('NGN', $result['data']['currency']);
        $this->assertEquals('successful', $result['data']['status']);
    }

    public function test_verify_transaction_error_response(): void
    {
        Http::fake([
            'api.flutterwave.com/v3/transactions/99999/verify' => Http::response([
                'status' => 'error',
                'message' => 'Transaction not found',
                'data' => null,
            ], 404),
        ]);

        $result = $this->provider->verifyTransaction(['id' => 99999]);

        $this->assertFalse($result['success']);
        $this->assertEquals('Transaction not found', $result['message']);
    }

    public function test_verify_transaction_requires_id(): void
    {
        $result = $this->provider->verifyTransaction([]);

        $this->assertFalse($result['success']);
        $this->assertEquals('Transaction ID is required for verification', $result['message']);
    }

    // ─── initiateTransfer ────────────────────────────────────────────────

    public function test_initiate_transfer_success(): void
    {
        Http::fake([
            'api.flutterwave.com/v3/transfers' => Http::response([
                'status' => 'success',
                'message' => 'Transfer Queued Successfully',
                'data' => [
                    'id' => 67890,
                    'reference' => 'tf_test_ref_001',
                    'status' => 'NEW',
                    'amount' => 10000,
                    'currency' => 'NGN',
                    'complete_message' => 'Transfer queued successfully',
                ],
            ], 200),
        ]);

        $result = $this->provider->initiateTransfer([
            'bank_code' => '044',
            'account_number' => '0690000040',
            'amount' => 10000,
            'currency' => 'NGN',
            'narration' => 'Payout to merchant',
            'reference' => 'tf_test_ref_001',
        ]);

        $this->assertTrue($result['success']);
        $this->assertEquals(67890, $result['data']['id']);
        $this->assertEquals('tf_test_ref_001', $result['data']['reference']);
        $this->assertEquals('NEW', $result['data']['status']);
        $this->assertEquals(10000, $result['data']['amount']);
    }

    public function test_initiate_transfer_error_response(): void
    {
        Http::fake([
            'api.flutterwave.com/v3/transfers' => Http::response([
                'status' => 'error',
                'message' => 'Insufficient balance',
                'data' => null,
            ], 400),
        ]);

        $result = $this->provider->initiateTransfer([
            'bank_code' => '044',
            'account_number' => '0690000040',
            'amount' => 999999999,
            'currency' => 'NGN',
            'narration' => 'Large payout',
            'reference' => 'tf_fail_ref',
        ]);

        $this->assertFalse($result['success']);
        $this->assertEquals('Insufficient balance', $result['message']);
    }

    // ─── resolveBankAccount ──────────────────────────────────────────────

    public function test_resolve_bank_account_success(): void
    {
        Http::fake([
            'api.flutterwave.com/v3/accounts/resolve' => Http::response([
                'status' => 'success',
                'message' => 'Account details fetched',
                'data' => [
                    'account_number' => '0690000040',
                    'account_name' => 'JOHN DOE',
                ],
            ], 200),
        ]);

        $result = $this->provider->resolveBankAccount('0690000040', '044');

        $this->assertTrue($result['success']);
        $this->assertEquals('0690000040', $result['data']['account_number']);
        $this->assertEquals('JOHN DOE', $result['data']['account_name']);
        $this->assertEquals('044', $result['data']['bank_code']);
    }

    public function test_resolve_bank_account_error_response(): void
    {
        Http::fake([
            'api.flutterwave.com/v3/accounts/resolve' => Http::response([
                'status' => 'error',
                'message' => 'Could not resolve account',
                'data' => null,
            ], 400),
        ]);

        $result = $this->provider->resolveBankAccount('0000000000', '999');

        $this->assertFalse($result['success']);
        $this->assertEquals('Could not resolve account', $result['message']);
    }

    // ─── getBanks ────────────────────────────────────────────────────────

    public function test_get_banks_success(): void
    {
        Http::fake([
            'api.flutterwave.com/v3/banks/NG' => Http::response([
                'status' => 'success',
                'message' => 'Banks fetched',
                'data' => [
                    ['id' => 1, 'code' => '044', 'name' => 'Access Bank'],
                    ['id' => 2, 'code' => '058', 'name' => 'Guaranty Trust Bank'],
                    ['id' => 3, 'code' => '011', 'name' => 'First Bank of Nigeria'],
                ],
            ], 200),
        ]);

        $result = $this->provider->getBanks('NG');

        $this->assertTrue($result['success']);
        $this->assertCount(3, $result['data']);
        $this->assertEquals('Access Bank', $result['data'][0]['name']);
    }

    public function test_get_banks_error_response(): void
    {
        Http::fake([
            'api.flutterwave.com/v3/banks/XX' => Http::response([
                'status' => 'error',
                'message' => 'Country not supported',
                'data' => null,
            ], 400),
        ]);

        $result = $this->provider->getBanks('XX');

        $this->assertFalse($result['success']);
        $this->assertEquals('Country not supported', $result['message']);
    }

    public function test_get_banks_defaults_to_ng(): void
    {
        Http::fake([
            'api.flutterwave.com/v3/banks/NG' => Http::response([
                'status' => 'success',
                'message' => 'Banks fetched',
                'data' => [
                    ['id' => 1, 'code' => '044', 'name' => 'Access Bank'],
                ],
            ], 200),
        ]);

        $result = $this->provider->getBanks();

        $this->assertTrue($result['success']);
        $this->assertCount(1, $result['data']);
    }

    // ─── Provider Logs ───────────────────────────────────────────────────

    public function test_provider_log_created_on_create_virtual_account(): void
    {
        Http::fake([
            'api.flutterwave.com/v3/virtual-account-numbers' => Http::response([
                'status' => 'success',
                'data' => ['account_number' => '1234567890', 'bank_name' => 'Wema Bank'],
            ], 200),
        ]);

        $this->provider->createVirtualAccount([
            'email' => 'test@example.com',
            'bvn' => '12345678901',
            'account_name' => 'Test Store',
        ]);

        $this->assertDatabaseHas('provider_logs', [
            'provider_name' => 'flutterwave',
            'endpoint' => '/v3/virtual-account-numbers',
            'http_status' => 200,
        ]);
    }

    public function test_provider_log_created_on_verify_transaction(): void
    {
        Http::fake([
            'api.flutterwave.com/v3/transactions/555/verify' => Http::response([
                'status' => 'success',
                'data' => ['id' => 555, 'amount' => 1000, 'status' => 'successful'],
            ], 200),
        ]);

        $this->provider->verifyTransaction(['id' => 555]);

        $this->assertDatabaseHas('provider_logs', [
            'provider_name' => 'flutterwave',
            'endpoint' => '/v3/transactions/555/verify',
            'http_status' => 200,
        ]);
    }

    public function test_provider_log_created_on_initiate_transfer(): void
    {
        Http::fake([
            'api.flutterwave.com/v3/transfers' => Http::response([
                'status' => 'success',
                'data' => ['id' => 100, 'status' => 'NEW', 'reference' => 'ref_001'],
            ], 200),
        ]);

        $this->provider->initiateTransfer([
            'bank_code' => '044',
            'account_number' => '0690000040',
            'amount' => 5000,
        ]);

        $this->assertDatabaseHas('provider_logs', [
            'provider_name' => 'flutterwave',
            'endpoint' => '/v3/transfers',
            'http_status' => 200,
        ]);
    }

    public function test_provider_log_created_on_resolve_bank_account(): void
    {
        Http::fake([
            'api.flutterwave.com/v3/accounts/resolve' => Http::response([
                'status' => 'success',
                'data' => ['account_number' => '0690000040', 'account_name' => 'JOHN DOE'],
            ], 200),
        ]);

        $this->provider->resolveBankAccount('0690000040', '044');

        $this->assertDatabaseHas('provider_logs', [
            'provider_name' => 'flutterwave',
            'endpoint' => '/v3/accounts/resolve',
            'http_status' => 200,
        ]);
    }

    public function test_provider_log_created_on_get_banks(): void
    {
        Http::fake([
            'api.flutterwave.com/v3/banks/NG' => Http::response([
                'status' => 'success',
                'data' => [['id' => 1, 'code' => '044', 'name' => 'Access Bank']],
            ], 200),
        ]);

        $this->provider->getBanks('NG');

        $this->assertDatabaseHas('provider_logs', [
            'provider_name' => 'flutterwave',
            'endpoint' => '/v3/banks/NG',
            'http_status' => 200,
        ]);
    }

    public function test_provider_log_created_on_error_response(): void
    {
        Http::fake([
            'api.flutterwave.com/v3/transfers' => Http::response([
                'status' => 'error',
                'message' => 'Insufficient balance',
            ], 400),
        ]);

        $this->provider->initiateTransfer([
            'bank_code' => '044',
            'account_number' => '0690000040',
            'amount' => 999999,
        ]);

        $this->assertDatabaseHas('provider_logs', [
            'provider_name' => 'flutterwave',
            'endpoint' => '/v3/transfers',
            'http_status' => 400,
        ]);
    }

    public function test_provider_log_excludes_sensitive_fields(): void
    {
        Http::fake([
            'api.flutterwave.com/v3/transfers' => Http::response([
                'status' => 'success',
                'data' => ['id' => 1, 'status' => 'NEW'],
            ], 200),
        ]);

        $this->provider->initiateTransfer([
            'bank_code' => '044',
            'account_number' => '0690000040',
            'amount' => 5000,
            'api_key' => 'should_not_be_logged',
            'secret_key' => 'should_not_be_logged',
            'webhook_secret' => 'should_not_be_logged',
        ]);

        $log = DB::table('provider_logs')->first();
        $requestPayload = json_decode($log->request_payload, true);

        $this->assertArrayNotHasKey('api_key', $requestPayload);
        $this->assertArrayNotHasKey('secret_key', $requestPayload);
        $this->assertArrayNotHasKey('webhook_secret', $requestPayload);
        // bank_code is mapped to account_bank in the transfer payload
        $this->assertArrayHasKey('account_bank', $requestPayload);
    }

    public function test_provider_log_records_response_time(): void
    {
        Http::fake([
            'api.flutterwave.com/v3/banks/NG' => Http::response([
                'status' => 'success',
                'data' => [],
            ], 200),
        ]);

        $this->provider->getBanks('NG');

        $log = DB::table('provider_logs')->first();

        $this->assertNotNull($log);
        $this->assertGreaterThanOrEqual(0, $log->response_time_ms);
    }

    // ─── isAvailable ─────────────────────────────────────────────────────

    public function test_is_available_returns_false_when_secret_key_is_empty(): void
    {
        $provider = new FlutterwaveProvider(
            'https://api.flutterwave.com',
            '',
            'webhook_hash'
        );

        $this->assertFalse($provider->isAvailable());
    }

    public function test_is_available_returns_false_when_secret_key_is_too_short(): void
    {
        $provider = new FlutterwaveProvider(
            'https://api.flutterwave.com',
            'abc',
            'webhook_hash'
        );

        $this->assertFalse($provider->isAvailable());
    }

    public function test_is_available_returns_true_when_secret_key_is_configured(): void
    {
        $provider = new FlutterwaveProvider(
            'https://api.flutterwave.com',
            'FLWSECK_TEST-valid_key_123',
            'webhook_hash'
        );

        $this->assertTrue($provider->isAvailable());
    }

    // ─── Network Exception Handling ──────────────────────────────────────

    public function test_handles_network_exception_gracefully(): void
    {
        Http::fake([
            'api.flutterwave.com/v3/banks/NG' => function () {
                throw new \Illuminate\Http\Client\ConnectionException('Connection timed out');
            },
        ]);

        $result = $this->provider->getBanks('NG');

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Connection timed out', $result['message']);
    }

    public function test_provider_log_created_on_network_exception(): void
    {
        Http::fake([
            'api.flutterwave.com/v3/banks/NG' => function () {
                throw new \Illuminate\Http\Client\ConnectionException('Connection timed out');
            },
        ]);

        $this->provider->getBanks('NG');

        $this->assertDatabaseHas('provider_logs', [
            'provider_name' => 'flutterwave',
            'endpoint' => '/v3/banks/NG',
            'http_status' => 0,
        ]);
    }

    // ─── Response Structure ──────────────────────────────────────────────

    public function test_all_methods_return_structured_response(): void
    {
        Http::fake([
            'api.flutterwave.com/*' => Http::response([
                'status' => 'success',
                'data' => ['id' => 1],
            ], 200),
        ]);

        $methods = [
            fn () => $this->provider->createVirtualAccount(['email' => 'test@test.com', 'bvn' => '123']),
            fn () => $this->provider->verifyTransaction(['id' => 1]),
            fn () => $this->provider->initiateTransfer(['bank_code' => '044', 'account_number' => '123', 'amount' => 100]),
            fn () => $this->provider->resolveBankAccount('123', '044'),
            fn () => $this->provider->getBanks('NG'),
        ];

        foreach ($methods as $method) {
            $result = $method();
            $this->assertArrayHasKey('success', $result);
            $this->assertArrayHasKey('message', $result);
            $this->assertArrayHasKey('data', $result);
        }
    }

    // ─── name() ──────────────────────────────────────────────────────────

    public function test_name_returns_flutterwave(): void
    {
        $this->assertEquals('flutterwave', $this->provider->name());
    }
}
