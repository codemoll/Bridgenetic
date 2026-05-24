<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Merchant;
use App\Models\Transaction;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Property Test: Search returns only matching results.
 *
 * For any search term and any searchable entity (merchants, transactions, withdrawals),
 * all returned results SHALL contain the search term in at least one of the entity's
 * searchable fields.
 *
 * @group property-tests
 * @group admin-dashboard-redesign
 * @group Property1-SearchReturnsOnlyMatchingResults
 */
class SearchCorrectnessPropertyTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'name' => 'Test Admin',
            'email' => 'admin@propertytest.com',
            'password' => bcrypt('password'),
        ]);

        // Seed test data with diverse values
        $this->seedTestData();
    }

    /**
     * Seed merchants, transactions, and withdrawals with varied data.
     */
    private function seedTestData(): void
    {
        $merchants = [];
        $businessNames = [
            'Acme Corporation', 'Beta Solutions', 'Gamma Industries',
            'Delta Services', 'Epsilon Tech', 'Zeta Payments',
            'Theta Commerce', 'Iota Digital', 'Kappa Finance',
            'Lambda Trading',
        ];

        foreach ($businessNames as $i => $name) {
            $merchants[] = Merchant::create([
                'business_name' => $name,
                'business_email' => strtolower(str_replace(' ', '', $name)) . '@example.com',
                'phone' => '080' . str_pad($i + 1, 8, '0', STR_PAD_LEFT),
                'password' => bcrypt('Password1'),
                'status' => ['active', 'inactive', 'suspended'][$i % 3],
                'kyc_status' => 'approved',
                'business_type' => 'individual',
                'available_balance' => rand(1000, 50000),
                'pending_balance' => 0,
                'withdrawn_balance' => 0,
            ]);
        }

        // Create transactions with unique references
        foreach ($merchants as $merchant) {
            for ($j = 0; $j < 3; $j++) {
                Transaction::create([
                    'merchant_id' => $merchant->id,
                    'transaction_reference' => 'TXN-' . strtoupper(substr(md5($merchant->id . $j . microtime()), 0, 12)),
                    'amount' => rand(100, 10000) / 100,
                    'fee' => rand(10, 500) / 100,
                    'net_amount' => rand(90, 9500) / 100,
                    'currency' => 'NGN',
                    'status' => ['successful', 'pending', 'failed'][$j % 3],
                    'type' => 'deposit',
                ]);
            }
        }

        // Create withdrawals with unique references
        foreach ($merchants as $merchant) {
            Withdrawal::create([
                'merchant_id' => $merchant->id,
                'amount' => rand(1000, 50000) / 100,
                'fee' => rand(10, 100) / 100,
                'bank_name' => 'First Bank',
                'account_name' => $merchant->business_name,
                'account_number' => '0' . str_pad(rand(100000000, 999999999), 9, '0'),
                'status' => ['pending', 'successful', 'rejected'][$merchant->id % 3],
                'reference' => 'WDR-' . strtoupper(substr(md5($merchant->id . microtime()), 0, 12)),
            ]);
        }
    }

    /**
     * Generate a random alphanumeric string of given length.
     */
    private function randomString(int $length): string
    {
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $result = '';
        for ($i = 0; $i < $length; $i++) {
            $result .= $chars[rand(0, strlen($chars) - 1)];
        }
        return $result;
    }

    /**
     * Helper: Extract results by type from the flat results array.
     */
    private function getResultsByType(array $data, string $type): array
    {
        $results = $data['results'] ?? [];
        return array_filter($results, fn($r) => $r['type'] === $type);
    }

    /**
     * Property: For any search term of length >= 2, all returned merchants contain
     * the search term in business_name or business_email.
     *
     * @test
     */
    public function search_results_always_contain_search_term_in_searchable_fields(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            // Strategy: pick a random substring from existing data to ensure we get results
            $strategy = rand(0, 2);

            $searchTerm = match ($strategy) {
                0 => $this->getRandomMerchantSubstring(),
                1 => $this->getRandomTransactionSubstring(),
                2 => $this->getRandomWithdrawalSubstring(),
            };

            if (strlen($searchTerm) < 2) {
                continue; // SearchController requires min 2 chars
            }

            $response = $this->actingAs($this->admin, 'admin')
                ->getJson(route('admin.search', ['q' => $searchTerm]));

            $response->assertStatus(200);
            $data = $response->json();

            $merchantResults = $this->getResultsByType($data, 'Merchant');
            $transactionResults = $this->getResultsByType($data, 'Transaction');
            $withdrawalResults = $this->getResultsByType($data, 'Withdrawal');

            // Verify all merchant results contain the search term in any searchable field
            // The search matches on business_name, business_email, and phone
            foreach ($merchantResults as $merchant) {
                $dbMerchant = Merchant::where('business_name', $merchant['title'])->first();

                if ($dbMerchant) {
                    $matchesAnyField = str_contains(strtolower($dbMerchant->business_name ?? ''), strtolower($searchTerm))
                        || str_contains(strtolower($dbMerchant->business_email ?? ''), strtolower($searchTerm))
                        || str_contains(strtolower($dbMerchant->phone ?? ''), strtolower($searchTerm));

                    $this->assertTrue(
                        $matchesAnyField,
                        "Merchant '{$merchant['title']}' does not contain search term '{$searchTerm}' in any searchable field (business_name, business_email, phone). Iteration: {$i}"
                    );
                }
            }

            // Verify all transaction results contain the search term in title
            foreach ($transactionResults as $transaction) {
                $matchesAnyField = str_contains(
                    strtolower($transaction['title']),
                    strtolower($searchTerm)
                );

                $this->assertTrue(
                    $matchesAnyField,
                    "Transaction '{$transaction['title']}' "
                    . "does not contain search term '{$searchTerm}'. Iteration: {$i}"
                );
            }

            // Verify all withdrawal results contain the search term in any searchable field
            // The search matches on reference, account_number, and account_name
            foreach ($withdrawalResults as $withdrawal) {
                // Look up the actual withdrawal from DB to check all searchable fields
                $wRef = $withdrawal['title']; // title is the reference
                $dbWithdrawal = Withdrawal::where('reference', $wRef)->first();

                if ($dbWithdrawal) {
                    $matchesAnyField = str_contains(strtolower($dbWithdrawal->reference ?? ''), strtolower($searchTerm))
                        || str_contains(strtolower($dbWithdrawal->account_number ?? ''), strtolower($searchTerm))
                        || str_contains(strtolower($dbWithdrawal->account_name ?? ''), strtolower($searchTerm));

                    $this->assertTrue(
                        $matchesAnyField,
                        "Withdrawal '{$wRef}' does not contain search term '{$searchTerm}' in any searchable field (reference, account_number, account_name). Iteration: {$i}"
                    );
                }
            }
        }
    }

    /**
     * Property: Random strings that don't exist in any data should return empty results.
     *
     * @test
     */
    public function random_nonexistent_search_terms_return_empty_results(): void
    {
        $iterations = 50;

        for ($i = 0; $i < $iterations; $i++) {
            // Generate a random string unlikely to match any data
            $searchTerm = 'ZZQ' . $this->randomString(rand(5, 15)) . 'XYW';

            $response = $this->actingAs($this->admin, 'admin')
                ->getJson(route('admin.search', ['q' => $searchTerm]));

            $response->assertStatus(200);
            $data = $response->json();

            $results = $data['results'] ?? [];

            $this->assertEmpty(
                $results,
                "Expected no results for random term '{$searchTerm}' but got " . count($results) . " results. Iteration: {$i}"
            );
        }
    }

    /**
     * Property: Search terms shorter than 2 characters always return empty results.
     *
     * @test
     */
    public function short_search_terms_return_empty_results(): void
    {
        $shortTerms = ['', 'a', 'B', '1', ' ', '@'];

        foreach ($shortTerms as $term) {
            $response = $this->actingAs($this->admin, 'admin')
                ->getJson(route('admin.search', ['q' => $term]));

            $response->assertStatus(200);
            $data = $response->json();

            $results = $data['results'] ?? [];

            $this->assertEmpty($results, "Short term '{$term}' should return no results.");
        }
    }

    /**
     * Get a random substring from an existing merchant's searchable fields.
     */
    private function getRandomMerchantSubstring(): string
    {
        $merchant = Merchant::inRandomOrder()->first();
        if (!$merchant) {
            return $this->randomString(4);
        }

        $fields = [$merchant->business_name, $merchant->business_email];
        $field = $fields[array_rand($fields)];
        $len = strlen($field);

        if ($len < 3) {
            return $field;
        }

        $start = rand(0, max(0, $len - 3));
        $length = rand(2, min(8, $len - $start));

        return substr($field, $start, $length);
    }

    /**
     * Get a random substring from an existing transaction's reference.
     */
    private function getRandomTransactionSubstring(): string
    {
        $transaction = Transaction::inRandomOrder()->first();
        if (!$transaction) {
            return $this->randomString(4);
        }

        $ref = $transaction->transaction_reference;
        $len = strlen($ref);

        if ($len < 3) {
            return $ref;
        }

        $start = rand(0, max(0, $len - 3));
        $length = rand(2, min(8, $len - $start));

        return substr($ref, $start, $length);
    }

    /**
     * Get a random substring from an existing withdrawal's reference.
     */
    private function getRandomWithdrawalSubstring(): string
    {
        $withdrawal = Withdrawal::inRandomOrder()->first();
        if (!$withdrawal) {
            return $this->randomString(4);
        }

        $ref = $withdrawal->reference;
        $len = strlen($ref);

        if ($len < 3) {
            return $ref;
        }

        $start = rand(0, max(0, $len - 3));
        $length = rand(2, min(8, $len - $start));

        return substr($ref, $start, $length);
    }
}
