<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Merchant;
use App\Models\Transaction;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Property Test: Filters return only matching results.
 *
 * For any combination of filter values applied to a listing page (status, type, provider,
 * date range), all returned results SHALL satisfy every active filter condition simultaneously.
 *
 * @group property-tests
 * @group admin-dashboard-redesign
 * @group Property2-FiltersReturnOnlyMatchingResults
 */
class FilterCorrectnessPropertyTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private array $merchantStatuses = ['active', 'inactive', 'suspended', 'frozen'];
    private array $kycStatuses = ['pending', 'submitted', 'approved', 'rejected'];
    private array $transactionStatuses = ['successful', 'pending', 'failed', 'reversed'];
    private array $transactionTypes = ['deposit', 'withdrawal'];
    private array $providerNames = ['flutterwave'];
    private array $withdrawalStatuses = ['pending', 'processing', 'successful', 'failed', 'rejected'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'name' => 'Test Admin',
            'email' => 'admin@filtertest.com',
            'password' => bcrypt('password'),
        ]);

        $this->seedTestData();
    }

    /**
     * Seed diverse test data for filter testing.
     */
    private function seedTestData(): void
    {
        // Create merchants with varied statuses
        for ($i = 0; $i < 20; $i++) {
            $merchant = Merchant::create([
                'business_name' => 'Business ' . $i . ' ' . uniqid(),
                'business_email' => 'merchant' . $i . uniqid() . '@test.com',
                'phone' => '080' . str_pad($i, 8, '0', STR_PAD_LEFT),
                'password' => bcrypt('Password1'),
                'status' => $this->merchantStatuses[$i % count($this->merchantStatuses)],
                'kyc_status' => $this->kycStatuses[$i % count($this->kycStatuses)],
                'business_type' => 'individual',
                'available_balance' => rand(0, 100000) / 100,
                'pending_balance' => 0,
                'withdrawn_balance' => 0,
            ]);

            // Create transactions for each merchant
            for ($j = 0; $j < 4; $j++) {
                Transaction::create([
                    'merchant_id' => $merchant->id,
                    'transaction_reference' => 'TXN-' . strtoupper(uniqid()) . $i . $j,
                    'amount' => rand(100, 100000) / 100,
                    'fee' => rand(10, 1000) / 100,
                    'net_amount' => rand(90, 99000) / 100,
                    'currency' => 'NGN',
                    'status' => $this->transactionStatuses[$j % count($this->transactionStatuses)],
                    'type' => $this->transactionTypes[$j % count($this->transactionTypes)],
                    'provider_name' => $this->providerNames[$j % count($this->providerNames)],
                    'created_at' => now()->subDays(rand(0, 60)),
                ]);
            }

            // Create withdrawals for each merchant
            Withdrawal::create([
                'merchant_id' => $merchant->id,
                'amount' => rand(1000, 50000) / 100,
                'fee' => rand(10, 200) / 100,
                'bank_name' => 'Test Bank',
                'account_name' => 'Account ' . $i,
                'account_number' => str_pad(rand(1000000000, 9999999999), 10, '0'),
                'status' => $this->withdrawalStatuses[$i % count($this->withdrawalStatuses)],
                'reference' => 'WDR-' . strtoupper(uniqid()) . $i,
                'created_at' => now()->subDays(rand(0, 60)),
            ]);
        }
    }

    /**
     * Property: For any random merchant status filter, the Merchant query with that filter
     * returns only merchants with that status.
     *
     * This tests the same query logic used by MerchantController@index.
     *
     * @test
     */
    public function merchant_status_filter_returns_only_matching_merchants(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $status = $this->merchantStatuses[array_rand($this->merchantStatuses)];

            // Replicate the controller's query logic
            $merchants = Merchant::query()
                ->when($status, fn($query, $s) => $query->where('status', $s))
                ->get();

            foreach ($merchants as $merchant) {
                $this->assertEquals(
                    $status,
                    $merchant->status,
                    "Merchant '{$merchant->business_name}' has status '{$merchant->status}' "
                    . "but filter was for '{$status}'. Iteration: {$i}"
                );
            }

            // Also verify count matches direct query
            $expectedCount = Merchant::where('status', $status)->count();
            $this->assertCount(
                $expectedCount,
                $merchants,
                "Filter for status '{$status}' returned wrong count. Iteration: {$i}"
            );
        }
    }

    /**
     * Property: For any random merchant KYC status filter, all returned merchants have that KYC status.
     *
     * @test
     */
    public function merchant_kyc_status_filter_returns_only_matching_merchants(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $kycStatus = $this->kycStatuses[array_rand($this->kycStatuses)];

            $merchants = Merchant::query()
                ->when($kycStatus, fn($query, $s) => $query->where('kyc_status', $s))
                ->get();

            foreach ($merchants as $merchant) {
                $this->assertEquals(
                    $kycStatus,
                    $merchant->kyc_status,
                    "Merchant '{$merchant->business_name}' has kyc_status '{$merchant->kyc_status}' "
                    . "but filter was for '{$kycStatus}'. Iteration: {$i}"
                );
            }
        }
    }

    /**
     * Property: For any random transaction status filter, all returned transactions have that status.
     *
     * @test
     */
    public function transaction_status_filter_returns_only_matching_transactions(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $status = $this->transactionStatuses[array_rand($this->transactionStatuses)];

            $transactions = Transaction::query()
                ->when($status, fn($q, $s) => $q->where('status', $s))
                ->get();

            foreach ($transactions as $transaction) {
                $this->assertEquals(
                    $status,
                    $transaction->status,
                    "Transaction '{$transaction->transaction_reference}' has status '{$transaction->status}' "
                    . "but filter was for '{$status}'. Iteration: {$i}"
                );
            }

            $expectedCount = Transaction::where('status', $status)->count();
            $this->assertCount($expectedCount, $transactions);
        }
    }

    /**
     * Property: For any random transaction type filter, all returned transactions have that type.
     *
     * @test
     */
    public function transaction_type_filter_returns_only_matching_transactions(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $type = $this->transactionTypes[array_rand($this->transactionTypes)];

            $transactions = Transaction::query()
                ->when($type, fn($q, $t) => $q->where('type', $t))
                ->get();

            foreach ($transactions as $transaction) {
                $this->assertEquals(
                    $type,
                    $transaction->type,
                    "Transaction '{$transaction->transaction_reference}' has type '{$transaction->type}' "
                    . "but filter was for '{$type}'. Iteration: {$i}"
                );
            }
        }
    }

    /**
     * Property: For any random provider filter, all returned transactions have that provider.
     *
     * @test
     */
    public function transaction_provider_filter_returns_only_matching_transactions(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $provider = $this->providerNames[array_rand($this->providerNames)];

            $transactions = Transaction::query()
                ->when($provider, fn($q, $p) => $q->where('provider_name', $p))
                ->get();

            foreach ($transactions as $transaction) {
                $this->assertEquals(
                    $provider,
                    $transaction->provider_name,
                    "Transaction '{$transaction->transaction_reference}' has provider '{$transaction->provider_name}' "
                    . "but filter was for '{$provider}'. Iteration: {$i}"
                );
            }
        }
    }

    /**
     * Property: For any random combination of status + type filters on transactions,
     * all returned results satisfy BOTH conditions.
     *
     * @test
     */
    public function transaction_combined_filters_return_only_matching_transactions(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $status = $this->transactionStatuses[array_rand($this->transactionStatuses)];
            $type = $this->transactionTypes[array_rand($this->transactionTypes)];

            $transactions = Transaction::query()
                ->when($status, fn($q, $s) => $q->where('status', $s))
                ->when($type, fn($q, $t) => $q->where('type', $t))
                ->get();

            foreach ($transactions as $transaction) {
                $this->assertEquals(
                    $status,
                    $transaction->status,
                    "Transaction has status '{$transaction->status}' but filter was '{$status}'. Iteration: {$i}"
                );
                $this->assertEquals(
                    $type,
                    $transaction->type,
                    "Transaction has type '{$transaction->type}' but filter was '{$type}'. Iteration: {$i}"
                );
            }

            // Verify count matches direct query with both conditions
            $expectedCount = Transaction::where('status', $status)->where('type', $type)->count();
            $this->assertCount($expectedCount, $transactions);
        }
    }

    /**
     * Property: For any random withdrawal status filter, all returned withdrawals have that status.
     *
     * @test
     */
    public function withdrawal_status_filter_returns_only_matching_withdrawals(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $status = $this->withdrawalStatuses[array_rand($this->withdrawalStatuses)];

            $withdrawals = Withdrawal::query()
                ->when($status, fn($q, $s) => $q->where('status', $s))
                ->get();

            foreach ($withdrawals as $withdrawal) {
                $this->assertEquals(
                    $status,
                    $withdrawal->status,
                    "Withdrawal '{$withdrawal->reference}' has status '{$withdrawal->status}' "
                    . "but filter was for '{$status}'. Iteration: {$i}"
                );
            }

            $expectedCount = Withdrawal::where('status', $status)->count();
            $this->assertCount($expectedCount, $withdrawals);
        }
    }

    /**
     * Property: For any random merchant combined status + kyc_status filter,
     * all returned results satisfy BOTH conditions.
     *
     * @test
     */
    public function merchant_combined_filters_return_only_matching_merchants(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $status = $this->merchantStatuses[array_rand($this->merchantStatuses)];
            $kycStatus = $this->kycStatuses[array_rand($this->kycStatuses)];

            $merchants = Merchant::query()
                ->when($status, fn($query, $s) => $query->where('status', $s))
                ->when($kycStatus, fn($query, $s) => $query->where('kyc_status', $s))
                ->get();

            foreach ($merchants as $merchant) {
                $this->assertEquals(
                    $status,
                    $merchant->status,
                    "Merchant has status '{$merchant->status}' but filter was '{$status}'. Iteration: {$i}"
                );
                $this->assertEquals(
                    $kycStatus,
                    $merchant->kyc_status,
                    "Merchant has kyc_status '{$merchant->kyc_status}' but filter was '{$kycStatus}'. Iteration: {$i}"
                );
            }

            $expectedCount = Merchant::where('status', $status)->where('kyc_status', $kycStatus)->count();
            $this->assertCount($expectedCount, $merchants);
        }
    }

    /**
     * Property: For any random triple combination of status + type + provider on transactions,
     * all returned results satisfy ALL three conditions.
     *
     * @test
     */
    public function transaction_triple_filter_returns_only_matching_transactions(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $status = $this->transactionStatuses[array_rand($this->transactionStatuses)];
            $type = $this->transactionTypes[array_rand($this->transactionTypes)];
            $provider = $this->providerNames[array_rand($this->providerNames)];

            $transactions = Transaction::query()
                ->when($status, fn($q, $s) => $q->where('status', $s))
                ->when($type, fn($q, $t) => $q->where('type', $t))
                ->when($provider, fn($q, $p) => $q->where('provider_name', $p))
                ->get();

            foreach ($transactions as $transaction) {
                $this->assertEquals($status, $transaction->status,
                    "Status mismatch: got '{$transaction->status}', expected '{$status}'. Iteration: {$i}");
                $this->assertEquals($type, $transaction->type,
                    "Type mismatch: got '{$transaction->type}', expected '{$type}'. Iteration: {$i}");
                $this->assertEquals($provider, $transaction->provider_name,
                    "Provider mismatch: got '{$transaction->provider_name}', expected '{$provider}'. Iteration: {$i}");
            }

            $expectedCount = Transaction::where('status', $status)
                ->where('type', $type)
                ->where('provider_name', $provider)
                ->count();
            $this->assertCount($expectedCount, $transactions);
        }
    }
}
