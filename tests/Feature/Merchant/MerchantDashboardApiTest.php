<?php

namespace Tests\Feature\Merchant;

use App\Models\ApiLog;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Transaction;
use App\Models\VirtualAccount;
use App\Models\WalletLedger;
use App\Models\WebhookLog;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MerchantDashboardApiTest extends TestCase
{
    use RefreshDatabase;

    private Merchant $merchant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->merchant = Merchant::create([
            'business_name' => 'Dashboard Test Business',
            'business_email' => 'dashboard@merchant.com',
            'phone' => '08012345678',
            'password' => bcrypt('password123'),
            'status' => 'active',
            'kyc_status' => 'approved',
            'email_verified_at' => now(),
            'available_balance' => 50000.00,
            'pending_balance' => 5000.00,
            'withdrawn_balance' => 10000.00,
        ]);
    }

    // =========================================================================
    // Balance Overview Tests (Requirement 13.1)
    // =========================================================================

    public function test_balance_overview_returns_correct_balances(): void
    {
        $response = $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/dashboard');

        $response->assertStatus(200);
        $response->assertViewHas('stats');

        $stats = $response->viewData('stats');
        $this->assertEquals(50000.00, $stats['total_balance']);
    }

    public function test_balance_overview_includes_deposit_totals(): void
    {
        // Create some successful deposits
        Transaction::create([
            'merchant_id' => $this->merchant->id,
            'transaction_reference' => 'TXN_20240101_ABC001',
            'type' => 'deposit',
            'status' => 'successful',
            'amount' => 10000.00,
            'fee' => 100.00,
            'net_amount' => 9900.00,
            'currency' => 'NGN',
        ]);

        Transaction::create([
            'merchant_id' => $this->merchant->id,
            'transaction_reference' => 'TXN_20240101_ABC002',
            'type' => 'deposit',
            'status' => 'successful',
            'amount' => 25000.00,
            'fee' => 250.00,
            'net_amount' => 24750.00,
            'currency' => 'NGN',
        ]);

        // Create a failed deposit (should not count)
        Transaction::create([
            'merchant_id' => $this->merchant->id,
            'transaction_reference' => 'TXN_20240101_ABC003',
            'type' => 'deposit',
            'status' => 'failed',
            'amount' => 5000.00,
            'fee' => 0.00,
            'net_amount' => 0.00,
            'currency' => 'NGN',
        ]);

        $response = $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/dashboard');

        $response->assertStatus(200);
        $stats = $response->viewData('stats');

        // Only successful deposits should be summed
        $this->assertEquals(35000.00, $stats['total_deposits']);
        $this->assertEquals(10000.00, $stats['total_withdrawn']);
        $this->assertEquals(5000.00, $stats['pending_withdrawals']);
    }

    public function test_balance_overview_shows_virtual_account_and_customer_counts(): void
    {
        $customer = Customer::create([
            'merchant_id' => $this->merchant->id,
            'customer_name' => 'Test Customer',
            'customer_email' => 'customer@test.com',
        ]);

        VirtualAccount::create([
            'merchant_id' => $this->merchant->id,
            'customer_id' => $customer->id,
            'account_number' => '1234567890',
            'account_name' => 'Test Account',
            'bank_name' => 'Test Bank',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/dashboard');

        $response->assertStatus(200);
        $stats = $response->viewData('stats');

        $this->assertEquals(1, $stats['virtual_accounts_count']);
        $this->assertEquals(1, $stats['customers_count']);
    }

    // =========================================================================
    // Transaction History with Filtering Tests (Requirement 13.1)
    // =========================================================================

    public function test_transaction_history_returns_paginated_results(): void
    {
        // Create multiple transactions
        for ($i = 1; $i <= 25; $i++) {
            Transaction::create([
                'merchant_id' => $this->merchant->id,
                'transaction_reference' => "TXN_20240101_TXN{$i}",
                'type' => 'deposit',
                'status' => 'successful',
                'amount' => 1000.00 * $i,
                'fee' => 10.00 * $i,
                'net_amount' => 990.00 * $i,
                'currency' => 'NGN',
            ]);
        }

        $response = $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/transactions');

        $response->assertStatus(200);
        $response->assertViewHas('transactions');

        $transactions = $response->viewData('transactions');
        // Default pagination is 20 per page
        $this->assertEquals(20, $transactions->count());
        $this->assertEquals(25, $transactions->total());
    }

    public function test_transaction_history_filters_by_status(): void
    {
        Transaction::create([
            'merchant_id' => $this->merchant->id,
            'transaction_reference' => 'TXN_20240101_SUC001',
            'type' => 'deposit',
            'status' => 'successful',
            'amount' => 5000.00,
            'fee' => 50.00,
            'net_amount' => 4950.00,
            'currency' => 'NGN',
        ]);

        Transaction::create([
            'merchant_id' => $this->merchant->id,
            'transaction_reference' => 'TXN_20240101_FAIL01',
            'type' => 'deposit',
            'status' => 'failed',
            'amount' => 3000.00,
            'fee' => 0.00,
            'net_amount' => 0.00,
            'currency' => 'NGN',
        ]);

        $response = $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/transactions?status=successful');

        $response->assertStatus(200);
        $transactions = $response->viewData('transactions');
        $this->assertEquals(1, $transactions->total());
        $this->assertEquals('successful', $transactions->first()->status);
    }

    public function test_transaction_history_filters_by_type(): void
    {
        Transaction::create([
            'merchant_id' => $this->merchant->id,
            'transaction_reference' => 'TXN_20240101_DEP001',
            'type' => 'deposit',
            'status' => 'successful',
            'amount' => 5000.00,
            'fee' => 50.00,
            'net_amount' => 4950.00,
            'currency' => 'NGN',
        ]);

        Transaction::create([
            'merchant_id' => $this->merchant->id,
            'transaction_reference' => 'TXN_20240101_WDR001',
            'type' => 'withdrawal',
            'status' => 'successful',
            'amount' => 2000.00,
            'fee' => 50.00,
            'net_amount' => 1950.00,
            'currency' => 'NGN',
        ]);

        $response = $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/transactions?type=deposit');

        $response->assertStatus(200);
        $transactions = $response->viewData('transactions');
        $this->assertEquals(1, $transactions->total());
        $this->assertEquals('deposit', $transactions->first()->type);
    }

    public function test_transaction_history_filters_by_date_range(): void
    {
        $oldDate = Carbon::now()->subDays(30);
        $newDate = Carbon::now()->subDays(2);

        $oldTxn = Transaction::create([
            'merchant_id' => $this->merchant->id,
            'transaction_reference' => 'TXN_20240101_OLD001',
            'type' => 'deposit',
            'status' => 'successful',
            'amount' => 5000.00,
            'fee' => 50.00,
            'net_amount' => 4950.00,
            'currency' => 'NGN',
        ]);
        $oldTxn->created_at = $oldDate;
        $oldTxn->save();

        $newTxn = Transaction::create([
            'merchant_id' => $this->merchant->id,
            'transaction_reference' => 'TXN_20240201_NEW001',
            'type' => 'deposit',
            'status' => 'successful',
            'amount' => 8000.00,
            'fee' => 80.00,
            'net_amount' => 7920.00,
            'currency' => 'NGN',
        ]);
        $newTxn->created_at = $newDate;
        $newTxn->save();

        $dateFrom = $newDate->copy()->subDay()->format('Y-m-d');
        $dateTo = $newDate->copy()->addDay()->format('Y-m-d');

        $response = $this->actingAs($this->merchant, 'merchant')
            ->get("/merchant/transactions?date_from={$dateFrom}&date_to={$dateTo}");

        $response->assertStatus(200);
        $transactions = $response->viewData('transactions');
        $this->assertEquals(1, $transactions->total());
        $this->assertEquals('TXN_20240201_NEW001', $transactions->first()->transaction_reference);
    }

    public function test_transaction_history_filters_by_search(): void
    {
        Transaction::create([
            'merchant_id' => $this->merchant->id,
            'transaction_reference' => 'TXN_20240101_SEARCH1',
            'type' => 'deposit',
            'status' => 'successful',
            'amount' => 5000.00,
            'fee' => 50.00,
            'net_amount' => 4950.00,
            'currency' => 'NGN',
            'payer_name' => 'John Doe',
        ]);

        Transaction::create([
            'merchant_id' => $this->merchant->id,
            'transaction_reference' => 'TXN_20240101_SEARCH2',
            'type' => 'deposit',
            'status' => 'successful',
            'amount' => 3000.00,
            'fee' => 30.00,
            'net_amount' => 2970.00,
            'currency' => 'NGN',
            'payer_name' => 'Jane Smith',
        ]);

        $response = $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/transactions?search=John');

        $response->assertStatus(200);
        $transactions = $response->viewData('transactions');
        $this->assertEquals(1, $transactions->total());
        $this->assertEquals('John Doe', $transactions->first()->payer_name);
    }

    public function test_transaction_history_returns_stats_cards(): void
    {
        Transaction::create([
            'merchant_id' => $this->merchant->id,
            'transaction_reference' => 'TXN_20240101_STAT01',
            'type' => 'deposit',
            'status' => 'successful',
            'amount' => 10000.00,
            'fee' => 100.00,
            'net_amount' => 9900.00,
            'currency' => 'NGN',
        ]);

        Transaction::create([
            'merchant_id' => $this->merchant->id,
            'transaction_reference' => 'TXN_20240101_STAT02',
            'type' => 'deposit',
            'status' => 'failed',
            'amount' => 5000.00,
            'fee' => 0.00,
            'net_amount' => 0.00,
            'currency' => 'NGN',
        ]);

        $response = $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/transactions');

        $response->assertStatus(200);
        $stats = $response->viewData('stats');

        $this->assertEquals(2, $stats['total_count']);
        $this->assertEquals(10000.00, $stats['successful_amount']);
        $this->assertEquals(1, $stats['failed_count']);
        $this->assertEquals(100.00, $stats['fees_sum']);
    }

    // =========================================================================
    // Payment Analytics Tests (Requirement 13.4)
    // =========================================================================

    public function test_reports_returns_transaction_volume_analytics(): void
    {
        // Create transactions across different days
        Transaction::create([
            'merchant_id' => $this->merchant->id,
            'transaction_reference' => 'TXN_20240101_VOL001',
            'type' => 'deposit',
            'status' => 'successful',
            'amount' => 10000.00,
            'fee' => 100.00,
            'net_amount' => 9900.00,
            'currency' => 'NGN',
            'created_at' => Carbon::now()->subDays(5),
        ]);

        Transaction::create([
            'merchant_id' => $this->merchant->id,
            'transaction_reference' => 'TXN_20240101_VOL002',
            'type' => 'deposit',
            'status' => 'successful',
            'amount' => 20000.00,
            'fee' => 200.00,
            'net_amount' => 19800.00,
            'currency' => 'NGN',
            'created_at' => Carbon::now()->subDays(3),
        ]);

        Transaction::create([
            'merchant_id' => $this->merchant->id,
            'transaction_reference' => 'TXN_20240101_VOL003',
            'type' => 'deposit',
            'status' => 'failed',
            'amount' => 5000.00,
            'fee' => 0.00,
            'net_amount' => 0.00,
            'currency' => 'NGN',
            'created_at' => Carbon::now()->subDays(2),
        ]);

        $response = $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/reports?period=30');

        $response->assertStatus(200);
        $response->assertViewHas('stats');
        $response->assertViewHas('dailyVolumes');

        $stats = $response->viewData('stats');

        // Total revenue = sum of successful deposit amounts
        $this->assertEquals(30000.00, $stats['total_revenue']);
        // Total fees = sum of all successful transaction fees
        $this->assertEquals(300.00, $stats['total_fees']);
        // Net revenue = total_revenue - total_fees
        $this->assertEquals(29700.00, $stats['net_revenue']);
    }

    public function test_reports_calculates_success_rate(): void
    {
        // Create 3 successful and 1 failed transaction
        for ($i = 1; $i <= 3; $i++) {
            Transaction::create([
                'merchant_id' => $this->merchant->id,
                'transaction_reference' => "TXN_20240101_SR{$i}",
                'type' => 'deposit',
                'status' => 'successful',
                'amount' => 5000.00,
                'fee' => 50.00,
                'net_amount' => 4950.00,
                'currency' => 'NGN',
                'created_at' => Carbon::now()->subDays(1),
            ]);
        }

        Transaction::create([
            'merchant_id' => $this->merchant->id,
            'transaction_reference' => 'TXN_20240101_SRF1',
            'type' => 'deposit',
            'status' => 'failed',
            'amount' => 5000.00,
            'fee' => 0.00,
            'net_amount' => 0.00,
            'currency' => 'NGN',
            'created_at' => Carbon::now()->subDays(1),
        ]);

        $response = $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/reports?period=7');

        $response->assertStatus(200);
        $stats = $response->viewData('stats');

        // 3 out of 4 = 75%
        $this->assertEquals(75.0, $stats['success_rate']);
    }

    public function test_reports_returns_daily_volume_chart_data(): void
    {
        $targetDate = Carbon::now()->subDays(2);

        $txn1 = Transaction::create([
            'merchant_id' => $this->merchant->id,
            'transaction_reference' => 'TXN_20240101_DV001',
            'type' => 'deposit',
            'status' => 'successful',
            'amount' => 15000.00,
            'fee' => 150.00,
            'net_amount' => 14850.00,
            'currency' => 'NGN',
        ]);
        $txn1->created_at = $targetDate->copy();
        $txn1->save();

        $txn2 = Transaction::create([
            'merchant_id' => $this->merchant->id,
            'transaction_reference' => 'TXN_20240101_DV002',
            'type' => 'deposit',
            'status' => 'successful',
            'amount' => 8000.00,
            'fee' => 80.00,
            'net_amount' => 7920.00,
            'currency' => 'NGN',
        ]);
        $txn2->created_at = $targetDate->copy();
        $txn2->save();

        $response = $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/reports?period=7');

        $response->assertStatus(200);
        $dailyVolumes = $response->viewData('dailyVolumes');

        $this->assertIsArray($dailyVolumes);
        $this->assertNotEmpty($dailyVolumes);

        // Find the day with transactions
        $dayWithTransactions = collect($dailyVolumes)->firstWhere('date', $targetDate->format('Y-m-d'));
        $this->assertNotNull($dayWithTransactions, 'Expected to find the target date in daily volumes');
        $this->assertEquals(23000.00, $dayWithTransactions['total']);
    }

    public function test_reports_filters_by_custom_date_range(): void
    {
        $januaryDate = Carbon::now()->subDays(60);
        $marchDate = Carbon::now()->subDays(5);

        $txn1 = Transaction::create([
            'merchant_id' => $this->merchant->id,
            'transaction_reference' => 'TXN_20240115_CDR01',
            'type' => 'deposit',
            'status' => 'successful',
            'amount' => 10000.00,
            'fee' => 100.00,
            'net_amount' => 9900.00,
            'currency' => 'NGN',
        ]);
        $txn1->created_at = $januaryDate;
        $txn1->save();

        $txn2 = Transaction::create([
            'merchant_id' => $this->merchant->id,
            'transaction_reference' => 'TXN_20240301_CDR02',
            'type' => 'deposit',
            'status' => 'successful',
            'amount' => 20000.00,
            'fee' => 200.00,
            'net_amount' => 19800.00,
            'currency' => 'NGN',
        ]);
        $txn2->created_at = $marchDate;
        $txn2->save();

        // Filter to only include the older transaction
        $dateFrom = $januaryDate->copy()->subDay()->format('Y-m-d');
        $dateTo = $januaryDate->copy()->addDay()->format('Y-m-d');

        $response = $this->actingAs($this->merchant, 'merchant')
            ->get("/merchant/reports?period=custom&date_from={$dateFrom}&date_to={$dateTo}");

        $response->assertStatus(200);
        $stats = $response->viewData('stats');

        // Only the older transaction should be included
        $this->assertEquals(10000.00, $stats['total_revenue']);
        $this->assertEquals(100.00, $stats['total_fees']);
    }

    public function test_reports_returns_zero_stats_when_no_transactions(): void
    {
        $response = $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/reports?period=30');

        $response->assertStatus(200);
        $stats = $response->viewData('stats');

        $this->assertEquals(0, $stats['total_revenue']);
        $this->assertEquals(0, $stats['total_fees']);
        $this->assertEquals(0, $stats['net_revenue']);
        $this->assertEquals(0, $stats['success_rate']);
    }

    // =========================================================================
    // Fee Breakdown Analytics Tests (Requirement 13.3)
    // =========================================================================

    public function test_reports_shows_fee_breakdown(): void
    {
        Transaction::create([
            'merchant_id' => $this->merchant->id,
            'transaction_reference' => 'TXN_20240101_FEE001',
            'type' => 'deposit',
            'status' => 'successful',
            'amount' => 10000.00,
            'fee' => 150.00,
            'net_amount' => 9850.00,
            'currency' => 'NGN',
            'provider_fee' => 50.00,
            'bridgenetic_fee' => 100.00,
            'created_at' => Carbon::now()->subDays(1),
        ]);

        Transaction::create([
            'merchant_id' => $this->merchant->id,
            'transaction_reference' => 'TXN_20240101_FEE002',
            'type' => 'deposit',
            'status' => 'successful',
            'amount' => 20000.00,
            'fee' => 300.00,
            'net_amount' => 19700.00,
            'currency' => 'NGN',
            'provider_fee' => 100.00,
            'bridgenetic_fee' => 200.00,
            'created_at' => Carbon::now()->subDays(1),
        ]);

        $response = $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/reports?period=7');

        $response->assertStatus(200);
        $stats = $response->viewData('stats');

        // Total fees paid = 150 + 300 = 450
        $this->assertEquals(450.00, $stats['total_fees']);
        // Net revenue = total_revenue - total_fees = 30000 - 450 = 29550
        $this->assertEquals(29550.00, $stats['net_revenue']);
    }

    public function test_wallet_ledger_shows_fee_entries(): void
    {
        WalletLedger::create([
            'merchant_id' => $this->merchant->id,
            'type' => 'credit',
            'amount' => 9900.00,
            'balance_before' => 0.00,
            'balance_after' => 9900.00,
            'reference' => 'TXN_20240101_LED001',
            'description' => 'Deposit received (net of fees)',
        ]);

        WalletLedger::create([
            'merchant_id' => $this->merchant->id,
            'type' => 'debit',
            'amount' => 5050.00,
            'balance_before' => 9900.00,
            'balance_after' => 4850.00,
            'reference' => 'WDR_20240101_LED001',
            'description' => 'Withdrawal (amount + fee)',
        ]);

        $response = $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/wallet-ledger');

        $response->assertStatus(200);
        $response->assertViewHas('stats');

        $stats = $response->viewData('stats');
        $this->assertEquals(9900.00, $stats['total_credits']);
        $this->assertEquals(5050.00, $stats['total_debits']);
        $this->assertEquals(2, $stats['entry_count']);
    }

    public function test_wallet_ledger_filters_by_type(): void
    {
        WalletLedger::create([
            'merchant_id' => $this->merchant->id,
            'type' => 'credit',
            'amount' => 5000.00,
            'balance_before' => 0.00,
            'balance_after' => 5000.00,
            'reference' => 'TXN_20240101_FLT01',
            'description' => 'Deposit',
        ]);

        WalletLedger::create([
            'merchant_id' => $this->merchant->id,
            'type' => 'debit',
            'amount' => 2000.00,
            'balance_before' => 5000.00,
            'balance_after' => 3000.00,
            'reference' => 'WDR_20240101_FLT01',
            'description' => 'Withdrawal',
        ]);

        $response = $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/wallet-ledger?type=credit');

        $response->assertStatus(200);
        $ledgerEntries = $response->viewData('ledgerEntries');
        $this->assertEquals(1, $ledgerEntries->total());
        $this->assertEquals('credit', $ledgerEntries->first()->type);
    }

    // =========================================================================
    // API Usage Monitoring Tests (Requirement 13.2)
    // =========================================================================

    public function test_api_logs_returns_usage_stats(): void
    {
        // Create API log entries
        ApiLog::create([
            'merchant_id' => $this->merchant->id,
            'method' => 'GET',
            'endpoint' => '/api/v1/transactions',
            'response_code' => 200,
            'response_time_ms' => 150,
            'ip_address' => '127.0.0.1',
        ]);

        ApiLog::create([
            'merchant_id' => $this->merchant->id,
            'method' => 'POST',
            'endpoint' => '/api/v1/virtual-accounts/create',
            'response_code' => 201,
            'response_time_ms' => 350,
            'ip_address' => '127.0.0.1',
        ]);

        ApiLog::create([
            'merchant_id' => $this->merchant->id,
            'method' => 'POST',
            'endpoint' => '/api/v1/virtual-accounts/create',
            'response_code' => 422,
            'response_time_ms' => 50,
            'ip_address' => '127.0.0.1',
        ]);

        $response = $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/api-logs');

        $response->assertStatus(200);
        $response->assertViewHas('stats');

        $stats = $response->viewData('stats');
        $this->assertEquals(3, $stats['total_calls']);
        $this->assertEquals(2, $stats['successful']); // 200 and 201
        $this->assertEquals(1, $stats['failed']); // 422
        $this->assertGreaterThan(0, $stats['avg_response_time']);
    }

    public function test_api_logs_filters_by_method(): void
    {
        ApiLog::create([
            'merchant_id' => $this->merchant->id,
            'method' => 'GET',
            'endpoint' => '/api/v1/transactions',
            'response_code' => 200,
            'response_time_ms' => 100,
            'ip_address' => '127.0.0.1',
        ]);

        ApiLog::create([
            'merchant_id' => $this->merchant->id,
            'method' => 'POST',
            'endpoint' => '/api/v1/customers/create',
            'response_code' => 201,
            'response_time_ms' => 200,
            'ip_address' => '127.0.0.1',
        ]);

        $response = $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/api-logs?method=GET');

        $response->assertStatus(200);
        $logs = $response->viewData('logs');
        $this->assertEquals(1, $logs->total());
        $this->assertEquals('GET', $logs->first()->method);
    }

    public function test_api_logs_filters_by_status_code_range(): void
    {
        ApiLog::create([
            'merchant_id' => $this->merchant->id,
            'method' => 'GET',
            'endpoint' => '/api/v1/transactions',
            'response_code' => 200,
            'response_time_ms' => 100,
            'ip_address' => '127.0.0.1',
        ]);

        ApiLog::create([
            'merchant_id' => $this->merchant->id,
            'method' => 'POST',
            'endpoint' => '/api/v1/customers/create',
            'response_code' => 422,
            'response_time_ms' => 50,
            'ip_address' => '127.0.0.1',
        ]);

        ApiLog::create([
            'merchant_id' => $this->merchant->id,
            'method' => 'GET',
            'endpoint' => '/api/v1/virtual-accounts',
            'response_code' => 500,
            'response_time_ms' => 30,
            'ip_address' => '127.0.0.1',
        ]);

        // Filter for 4xx errors
        $response = $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/api-logs?status_code=4xx');

        $response->assertStatus(200);
        $logs = $response->viewData('logs');
        $this->assertEquals(1, $logs->total());
        $this->assertEquals(422, $logs->first()->response_code);
    }

    // =========================================================================
    // Webhook Delivery Log Tests (Requirement 13.1)
    // =========================================================================

    public function test_webhook_logs_returns_delivery_history(): void
    {
        WebhookLog::create([
            'merchant_id' => $this->merchant->id,
            'event' => 'deposit.success',
            'url' => 'https://merchant.com/webhook',
            'payload' => ['event' => 'deposit.success', 'amount' => 5000],
            'response_code' => 200,
            'status' => 'sent',
            'attempts' => 1,
        ]);

        WebhookLog::create([
            'merchant_id' => $this->merchant->id,
            'event' => 'withdrawal.completed',
            'url' => 'https://merchant.com/webhook',
            'payload' => ['event' => 'withdrawal.completed', 'amount' => 3000],
            'response_code' => null,
            'status' => 'failed',
            'attempts' => 5,
        ]);

        $response = $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/webhook-logs');

        $response->assertStatus(200);
        $response->assertViewHas('logs');
        $response->assertViewHas('stats');

        $stats = $response->viewData('stats');
        $this->assertEquals(2, $stats['total_sent']);
        $this->assertEquals(1, $stats['successful']);
        $this->assertEquals(1, $stats['failed']);
    }

    public function test_webhook_logs_filters_by_status(): void
    {
        WebhookLog::create([
            'merchant_id' => $this->merchant->id,
            'event' => 'deposit.success',
            'url' => 'https://merchant.com/webhook',
            'payload' => ['event' => 'deposit.success'],
            'response_code' => 200,
            'status' => 'sent',
            'attempts' => 1,
        ]);

        WebhookLog::create([
            'merchant_id' => $this->merchant->id,
            'event' => 'deposit.success',
            'url' => 'https://merchant.com/webhook',
            'payload' => ['event' => 'deposit.success'],
            'response_code' => 500,
            'status' => 'failed',
            'attempts' => 5,
        ]);

        $response = $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/webhook-logs?status=delivered');

        $response->assertStatus(200);
        $logs = $response->viewData('logs');
        $this->assertEquals(1, $logs->total());
        $this->assertEquals('sent', $logs->first()->status);
    }

    public function test_webhook_logs_filters_by_event_type(): void
    {
        WebhookLog::create([
            'merchant_id' => $this->merchant->id,
            'event' => 'deposit.success',
            'url' => 'https://merchant.com/webhook',
            'payload' => ['event' => 'deposit.success'],
            'response_code' => 200,
            'status' => 'sent',
            'attempts' => 1,
        ]);

        WebhookLog::create([
            'merchant_id' => $this->merchant->id,
            'event' => 'withdrawal.completed',
            'url' => 'https://merchant.com/webhook',
            'payload' => ['event' => 'withdrawal.completed'],
            'response_code' => 200,
            'status' => 'sent',
            'attempts' => 1,
        ]);

        $response = $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/webhook-logs?event=deposit.success');

        $response->assertStatus(200);
        $logs = $response->viewData('logs');
        $this->assertEquals(1, $logs->total());
        $this->assertEquals('deposit.success', $logs->first()->event);
    }

    // =========================================================================
    // Merchant API Profile Endpoint Tests (Requirement 13.1)
    // =========================================================================

    public function test_merchant_api_profile_returns_balance_overview(): void
    {
        $token = $this->merchant->createToken('test-token')->plainTextToken;

        $response = $this->getJson('/api/v1/merchant/profile', [
            'Authorization' => "Bearer {$token}",
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'data' => [
                'id',
                'business_name',
                'business_email',
                'available_balance',
                'pending_balance',
                'withdrawn_balance',
                'status',
                'kyc_status',
            ],
        ]);

        $response->assertJson([
            'data' => [
                'available_balance' => '50000.00',
                'pending_balance' => '5000.00',
                'withdrawn_balance' => '10000.00',
            ],
        ]);
    }

    public function test_merchant_api_profile_requires_authentication(): void
    {
        $response = $this->getJson('/api/v1/merchant/profile');

        $response->assertStatus(401);
    }

    // =========================================================================
    // Data Isolation Tests
    // =========================================================================

    public function test_merchant_cannot_see_other_merchants_transactions(): void
    {
        $otherMerchant = Merchant::create([
            'business_name' => 'Other Business',
            'business_email' => 'other@merchant.com',
            'phone' => '08099999999',
            'password' => bcrypt('password123'),
            'status' => 'active',
            'kyc_status' => 'approved',
            'email_verified_at' => now(),
            'available_balance' => 20000.00,
            'pending_balance' => 0.00,
            'withdrawn_balance' => 0.00,
        ]);

        Transaction::create([
            'merchant_id' => $otherMerchant->id,
            'transaction_reference' => 'TXN_20240101_OTHER1',
            'type' => 'deposit',
            'status' => 'successful',
            'amount' => 99999.00,
            'fee' => 999.00,
            'net_amount' => 99000.00,
            'currency' => 'NGN',
        ]);

        Transaction::create([
            'merchant_id' => $this->merchant->id,
            'transaction_reference' => 'TXN_20240101_MINE01',
            'type' => 'deposit',
            'status' => 'successful',
            'amount' => 5000.00,
            'fee' => 50.00,
            'net_amount' => 4950.00,
            'currency' => 'NGN',
        ]);

        $response = $this->actingAs($this->merchant, 'merchant')
            ->get('/merchant/transactions');

        $response->assertStatus(200);
        $transactions = $response->viewData('transactions');

        // Should only see own transactions
        $this->assertEquals(1, $transactions->total());
        $this->assertEquals('TXN_20240101_MINE01', $transactions->first()->transaction_reference);
    }

    public function test_merchant_cannot_access_other_merchants_transaction_detail(): void
    {
        $otherMerchant = Merchant::create([
            'business_name' => 'Other Business',
            'business_email' => 'other2@merchant.com',
            'phone' => '08088888888',
            'password' => bcrypt('password123'),
            'status' => 'active',
            'kyc_status' => 'approved',
            'email_verified_at' => now(),
            'available_balance' => 0.00,
            'pending_balance' => 0.00,
            'withdrawn_balance' => 0.00,
        ]);

        $otherTransaction = Transaction::create([
            'merchant_id' => $otherMerchant->id,
            'transaction_reference' => 'TXN_20240101_PRIV01',
            'type' => 'deposit',
            'status' => 'successful',
            'amount' => 50000.00,
            'fee' => 500.00,
            'net_amount' => 49500.00,
            'currency' => 'NGN',
        ]);

        $response = $this->actingAs($this->merchant, 'merchant')
            ->get("/merchant/transactions/{$otherTransaction->id}");

        $response->assertStatus(403);
    }
}
