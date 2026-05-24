<?php

namespace App\Http\Controllers\Merchant;

use App\Exceptions\InsufficientBalanceException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Merchant\StoreCustomerRequest;
use App\Http\Requests\Merchant\StoreWithdrawalRequest;
use App\Http\Requests\Merchant\UpdateCustomerRequest;
use App\Models\ApiLog;
use App\Models\Customer;
use App\Models\Transaction;
use App\Models\VirtualAccount;
use App\Models\WalletLedger;
use App\Models\WebhookDelivery;
use App\Models\WebhookLog;
use App\Services\FeeService;
use App\Services\ProviderManager;
use App\Services\VirtualAccountService;
use App\Services\WithdrawalService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class DashboardController extends Controller
{
    public function __construct(
        private WithdrawalService $withdrawalService
    ) {}

    /**
     * Dashboard overview with stats, charts, recent activity.
     */
    public function index()
    {
        $merchant = auth()->guard('merchant')->user();

        // 6 stat cards
        $stats = [
            'total_balance' => $merchant->available_balance,
            'total_deposits' => (float) $merchant->transactions()
                ->where('type', 'deposit')
                ->where('status', 'successful')
                ->sum('amount'),
            'total_withdrawn' => $merchant->withdrawn_balance,
            'pending_withdrawals' => $merchant->pending_balance,
            'virtual_accounts_count' => $merchant->virtualAccounts()->count(),
            'customers_count' => $merchant->customers()->count(),
        ];

        // Recent 5 deposits
        $recentDeposits = $merchant->transactions()
            ->with('virtualAccount', 'customer')
            ->where('type', 'deposit')
            ->latest()
            ->take(5)
            ->get();

        // Recent 3 withdrawals
        $recentWithdrawals = $merchant->withdrawals()
            ->latest()
            ->take(3)
            ->get();

        // VA status counts for donut chart
        $vaStatusCounts = [
            'active' => $merchant->virtualAccounts()->where('status', 'active')->count(),
            'pending' => $merchant->virtualAccounts()->where('status', 'pending')->count(),
            'inactive' => $merchant->virtualAccounts()->where('status', 'inactive')->count(),
        ];

        // Daily deposits for bar chart (default: this week)
        $startOfWeek = Carbon::now()->startOfWeek();
        $endOfWeek = Carbon::now()->endOfWeek();
        $dailyDeposits = [];

        for ($date = $startOfWeek->copy(); $date->lte($endOfWeek); $date->addDay()) {
            $dayTotal = (float) $merchant->transactions()
                ->where('type', 'deposit')
                ->where('status', 'successful')
                ->whereDate('created_at', $date->toDateString())
                ->sum('amount');

            $dailyDeposits[] = [
                'date' => $date->format('Y-m-d'),
                'label' => $date->format('D'),
                'total' => $dayTotal,
            ];
        }

        // System status (all operational)
        $systemStatus = [
            'collections' => 'Operational',
            'webhooks' => 'Operational',
            'api' => 'Operational',
            'withdrawals' => 'Operational',
        ];

        // Quick actions
        $quickActions = [
            ['label' => 'Create Virtual Account', 'route' => route('merchant.virtual-accounts')],
            ['label' => 'Request Withdrawal', 'route' => route('merchant.withdrawals')],
            ['label' => 'Generate API Key', 'route' => route('merchant.api-keys')],
            ['label' => 'View API Docs', 'route' => route('merchant.api-docs')],
        ];

        // Empty state detection
        $isEmpty = $stats['total_deposits'] == 0
            && $stats['virtual_accounts_count'] == 0
            && $stats['customers_count'] == 0;

        return view('merchant.dashboard', compact(
            'merchant',
            'stats',
            'recentDeposits',
            'recentWithdrawals',
            'vaStatusCounts',
            'dailyDeposits',
            'systemStatus',
            'quickActions',
            'isEmpty'
        ));
    }

    /**
     * Paginated transactions with filters and summary cards.
     */
    public function transactions(Request $request)
    {
        $merchant = auth()->guard('merchant')->user();

        $query = $merchant->transactions()->with('customer', 'virtualAccount');

        // Apply filters
        $query->when($request->filled('status') && $request->status !== 'all', function ($q) use ($request) {
            $q->where('status', $request->status);
        });

        $query->when($request->filled('type') && $request->type !== 'all', function ($q) use ($request) {
            $q->where('type', $request->type);
        });

        $query->when($request->filled('date_from'), function ($q) use ($request) {
            $q->whereDate('created_at', '>=', $request->date_from);
        });

        $query->when($request->filled('date_to'), function ($q) use ($request) {
            $q->whereDate('created_at', '<=', $request->date_to);
        });

        $query->when($request->filled('provider') && $request->provider !== 'all', function ($q) use ($request) {
            $q->where('provider_name', $request->provider);
        });

        $query->when($request->filled('search'), function ($q) use ($request) {
            $search = $request->search;
            $q->where(function ($q) use ($search) {
                $q->where('transaction_reference', 'like', "%{$search}%")
                    ->orWhere('payer_name', 'like', "%{$search}%")
                    ->orWhere('amount', 'like', "%{$search}%");
            });
        });

        // Stats cards from filtered query
        $statsQuery = clone $query;
        $stats = [
            'total_count' => $statsQuery->count(),
            'successful_amount' => (float) (clone $statsQuery)->where('status', 'successful')->sum('amount'),
            'failed_count' => (clone $statsQuery)->where('status', 'failed')->count(),
            'fees_sum' => (float) (clone $statsQuery)->sum('fee'),
        ];

        $transactions = $query->latest()->paginate(20)->withQueryString();

        // Get distinct provider names for the filter dropdown
        $providers = $merchant->transactions()
            ->whereNotNull('provider_name')
            ->distinct()
            ->pluck('provider_name')
            ->sort()
            ->values();

        return view('merchant.transactions', compact('transactions', 'stats', 'providers'));
    }

    /**
     * Transaction detail JSON for modal. Verify merchant ownership.
     */
    public function transactionDetail(Transaction $transaction)
    {
        $merchant = auth()->guard('merchant')->user();

        if ((int) $transaction->merchant_id !== (int) $merchant->id) {
            abort(403);
        }

        $transaction->load('customer', 'virtualAccount');

        return response()->json([
            'id' => $transaction->id,
            'transaction_reference' => $transaction->transaction_reference,
            'type' => $transaction->type,
            'amount' => $transaction->amount,
            'fee' => $transaction->fee,
            'net_amount' => $transaction->net_amount,
            'currency' => $transaction->currency,
            'payer_name' => $transaction->payer_name,
            'payer_bank' => $transaction->payer_bank,
            'narration' => $transaction->narration,
            'status' => $transaction->status,
            'processed_at' => $transaction->processed_at?->toIso8601String(),
            'created_at' => $transaction->created_at->toIso8601String(),
            'customer' => $transaction->customer ? [
                'id' => $transaction->customer->id,
                'name' => $transaction->customer->customer_name,
                'email' => $transaction->customer->customer_email,
            ] : null,
            'virtual_account' => $transaction->virtualAccount ? [
                'id' => $transaction->virtualAccount->id,
                'account_number' => $transaction->virtualAccount->account_number,
                'account_name' => $transaction->virtualAccount->account_name,
                'bank_name' => $transaction->virtualAccount->bank_name,
            ] : null,
        ]);
    }

    /**
     * Paginated virtual accounts with search, filters, and summary cards.
     */
    public function virtualAccounts(Request $request)
    {
        $merchant = auth()->guard('merchant')->user();

        $query = $merchant->virtualAccounts()->with('customer');

        // Apply status filter
        $query->when($request->filled('status') && $request->status !== 'all', function ($q) use ($request) {
            $q->where('status', $request->status);
        });

        // Apply bank filter
        $query->when($request->filled('bank') && $request->bank !== 'all', function ($q) use ($request) {
            $q->where('bank_name', $request->bank);
        });

        // Apply customer filter
        $query->when($request->filled('customer') && $request->customer !== 'all', function ($q) use ($request) {
            $q->where('customer_id', $request->customer);
        });

        // Apply search across account_number, account_name, and customer name
        $query->when($request->filled('search'), function ($q) use ($request) {
            $search = $request->search;
            $q->where(function ($q) use ($search) {
                $q->where('account_number', 'like', "%{$search}%")
                    ->orWhere('account_name', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('customer_name', 'like', "%{$search}%");
                    });
            });
        });

        // Stats cards
        $stats = [
            'total' => $merchant->virtualAccounts()->count(),
            'active' => $merchant->virtualAccounts()->where('status', 'active')->count(),
            'inactive' => $merchant->virtualAccounts()->where('status', 'inactive')->count(),
            'total_deposits' => (float) Transaction::whereIn(
                'virtual_account_id',
                $merchant->virtualAccounts()->select('id')
            )->where('type', 'deposit')
              ->where('status', 'successful')
              ->sum('amount'),
        ];

        $accounts = $query->latest()->paginate(20)->withQueryString();

        // Available banks for filter dropdown
        $banks = $merchant->virtualAccounts()
            ->whereNotNull('bank_name')
            ->distinct()
            ->pluck('bank_name')
            ->sort()
            ->values();

        // Available customers for filter dropdown
        $customers = $merchant->customers()
            ->orderBy('customer_name')
            ->get(['id', 'customer_name']);

        return view('merchant.virtual-accounts', compact('accounts', 'stats', 'banks', 'customers'));
    }

    /**
     * Virtual account detail JSON for modal. Verify ownership.
     */
    public function virtualAccountDetail(VirtualAccount $account)
    {
        $merchant = auth()->guard('merchant')->user();

        if ((int) $account->merchant_id !== (int) $merchant->id) {
            abort(403);
        }

        $account->load('customer');
        $recentTransactions = $account->transactions()->latest()->take(10)->get();

        return response()->json([
            'id' => $account->id,
            'account_number' => $account->account_number,
            'account_name' => $account->account_name,
            'bank_name' => $account->bank_name,
            'provider_name' => $account->provider_name,
            'status' => $account->status,
            'created_at' => $account->created_at->toIso8601String(),
            'customer' => $account->customer ? [
                'id' => $account->customer->id,
                'name' => $account->customer->customer_name,
                'email' => $account->customer->customer_email,
                'phone' => $account->customer->customer_phone,
            ] : null,
            'recent_transactions' => $recentTransactions->map(function ($txn) {
                return [
                    'id' => $txn->id,
                    'reference' => $txn->transaction_reference,
                    'amount' => $txn->amount,
                    'status' => $txn->status,
                    'payer_name' => $txn->payer_name,
                    'created_at' => $txn->created_at->toIso8601String(),
                ];
            }),
        ]);
    }

    /**
     * Create virtual account. Validate customer_id and provider, call VirtualAccountService.
     */
    public function createVirtualAccount(Request $request, VirtualAccountService $vaService)
    {
        $merchant = auth()->guard('merchant')->user();

        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'provider' => 'nullable|string|in:flutterwave',
        ]);

        $result = $vaService->create($merchant, $request->customer_id, [
            'provider' => $request->provider,
        ]);

        if (!$result['success']) {
            return back()->with('error', 'Failed to create virtual account: ' . $result['message']);
        }

        $account = $result['data'];

        return redirect()->route('merchant.virtual-accounts')
            ->with('success', "Virtual account {$account->account_number} ({$account->bank_name}) created!");
    }

    /**
     * Paginated customers with search, filters, and summary stats.
     */
    public function customers(Request $request)
    {
        $merchant = auth()->guard('merchant')->user();

        $query = $merchant->customers()->withCount('virtualAccounts');

        // Apply search across customer_name, customer_email, customer_phone
        $query->when($request->filled('search'), function ($q) use ($request) {
            $search = $request->search;
            $q->where(function ($q) use ($search) {
                $q->where('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_email', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%");
            });
        });

        // Apply date filters
        $query->when($request->filled('date_from'), function ($q) use ($request) {
            $q->whereDate('created_at', '>=', $request->date_from);
        });

        $query->when($request->filled('date_to'), function ($q) use ($request) {
            $q->whereDate('created_at', '<=', $request->date_to);
        });

        // Apply has_accounts filter
        $query->when($request->input('has_accounts') === 'yes', function ($q) {
            $q->whereHas('virtualAccounts');
        });

        // Apply has_transactions filter
        $query->when($request->input('has_transactions') === 'yes', function ($q) {
            $q->whereHas('transactions');
        });

        // Summary stats
        $stats = [
            'total' => $merchant->customers()->count(),
            'this_month' => $merchant->customers()
                ->whereMonth('created_at', Carbon::now()->month)
                ->whereYear('created_at', Carbon::now()->year)
                ->count(),
            'with_accounts' => $merchant->customers()->whereHas('virtualAccounts')->count(),
            'with_transactions' => $merchant->customers()->whereHas('transactions')->count(),
        ];

        $customers = $query->latest()->paginate(20)->withQueryString();

        return view('merchant.customers', compact('customers', 'stats', 'merchant'));
    }

    /**
     * Create customer with validated data.
     */
    public function storeCustomer(StoreCustomerRequest $request)
    {
        $merchant = auth()->guard('merchant')->user();

        $validated = $request->validated();

        Customer::create([
            ...$validated,
            'merchant_id' => $merchant->id,
            'country' => $validated['country'] ?? 'Nigeria',
        ]);

        return redirect()->route('merchant.customers')
            ->with('success', 'Customer created successfully!');
    }

    /**
     * Update customer. Resolves by slug via route model binding.
     * Verifies the customer belongs to the authenticated merchant.
     */
    public function updateCustomer(UpdateCustomerRequest $request, Customer $customer)
    {
        $merchant = auth()->guard('merchant')->user();

        if ((int) $customer->merchant_id !== (int) $merchant->id) {
            abort(404);
        }

        $customer->update($request->validated());

        return redirect()->route('merchant.customers.show', $customer)
            ->with('success', 'Customer updated successfully!');
    }

    /**
     * Customer detail page with VAs and recent transactions.
     * Resolves customer by slug (via route model binding) and verifies merchant ownership.
     */
    public function customerDetail(Customer $customer)
    {
        $merchant = auth()->guard('merchant')->user();

        // Ensure the customer belongs to the authenticated merchant (scoped binding)
        if ((int) $customer->merchant_id !== (int) $merchant->id) {
            abort(404);
        }

        $customer->load('virtualAccounts');
        $recentTransactions = $customer->transactions()
            ->with('virtualAccount')
            ->latest()
            ->take(10)
            ->get();

        return view('merchant.customer-detail', compact('customer', 'recentTransactions'));
    }

    /**
     * Create virtual account for a specific customer.
     * Resolves customer by slug via route model binding.
     * Verifies the customer belongs to the authenticated merchant.
     */
    public function createVirtualAccountForCustomer(Request $request, Customer $customer, VirtualAccountService $vaService)
    {
        $merchant = auth()->guard('merchant')->user();

        // Ensure the customer belongs to the authenticated merchant (scoped binding)
        if ((int) $customer->merchant_id !== (int) $merchant->id) {
            abort(404);
        }

        $request->validate([
            'provider' => 'nullable|string|in:flutterwave',
        ]);

        $result = $vaService->create($merchant, $customer->id, [
            'provider' => $request->provider,
        ]);

        if (!$result['success']) {
            return back()->with('error', 'Failed to create virtual account: ' . $result['message']);
        }

        $account = $result['data'];

        return redirect()->route('merchant.customers.show', $customer)
            ->with('success', "Virtual account {$account->account_number} ({$account->bank_name}) created successfully!");
    }

    /**
     * Paginated withdrawals with stats cards and filters.
     */
    public function withdrawals(Request $request)
    {
        $merchant = auth()->guard('merchant')->user();

        // Stats cards
        $stats = [
            'available_balance' => (float) $merchant->available_balance,
            'total_withdrawn' => (float) $merchant->withdrawals()
                ->whereIn('status', ['approved', 'processed'])
                ->sum('amount'),
            'pending' => (float) $merchant->withdrawals()
                ->where('status', 'pending')
                ->sum('amount'),
            'count' => $merchant->withdrawals()->count(),
        ];

        // Build query with filters
        $query = $merchant->withdrawals();

        $query->when($request->filled('status') && $request->status !== 'all', function ($q) use ($request) {
            $q->where('status', $request->status);
        });

        $query->when($request->filled('date_from'), function ($q) use ($request) {
            $q->whereDate('created_at', '>=', $request->date_from);
        });

        $query->when($request->filled('date_to'), function ($q) use ($request) {
            $q->whereDate('created_at', '<=', $request->date_to);
        });

        $merchantActive = $merchant->isActive();
        $withdrawals = $query->latest()->paginate(20)->withQueryString();

        // Pass fee settings to the view
        $feeService = app(FeeService::class);
        $withdrawalFee = $feeService->getWithdrawalFee();
        $minWithdrawal = $feeService->getMinWithdrawal();
        $maxWithdrawal = $feeService->getMaxWithdrawal();

        return view('merchant.withdrawals', compact('withdrawals', 'stats', 'merchantActive', 'merchant', 'withdrawalFee', 'minWithdrawal', 'maxWithdrawal'));
    }

    /**
     * Create withdrawal request. Check merchant active. Handle InsufficientBalanceException.
     */
    public function storeWithdrawal(StoreWithdrawalRequest $request)
    {
        $merchant = auth()->guard('merchant')->user();

        if (!$merchant->isActive()) {
            return back()->with('error', 'Your account must be active to perform this action. Please complete KYC verification.');
        }

        try {
            $this->withdrawalService->create($merchant, $request->validated());

            return redirect()->route('merchant.withdrawals')
                ->with('success', 'Withdrawal request submitted successfully! It will be processed shortly.');
        } catch (InsufficientBalanceException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Verify a bank account number using Flutterwave via ProviderManager.
     * Returns the account name if valid.
     */
    public function verifyBankAccount(Request $request, ProviderManager $providerManager)
    {
        $request->validate([
            'account_number' => 'required|digits:10',
            'bank_code' => 'required|string',
        ]);

        try {
            $result = $providerManager->resolveBankAccount(
                $request->account_number,
                $request->bank_code
            );

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'account_name' => $result['data']['account_name'] ?? '',
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => $result['message'] ?? 'Could not resolve account. Please verify the details.',
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Account verification service is temporarily unavailable. Please try again.',
            ], 500);
        }
    }

    /**
     * Paginated webhook logs with status/event filters, search, and summary cards.
     */
    public function webhookLogs(Request $request)
    {
        $merchant = auth()->guard('merchant')->user();

        $query = $merchant->webhookLogs();

        // Apply filters using when() pattern
        $query->when($request->filled('status') && $request->status !== 'all', function ($q) use ($request) {
            $status = $request->status;
            if ($status === 'delivered') {
                $q->where('status', 'sent');
            } elseif ($status === 'failed') {
                $q->where('status', 'failed');
            } elseif ($status === 'pending') {
                $q->where('status', 'pending');
            }
        });

        $query->when($request->filled('event') && $request->event !== 'all', function ($q) use ($request) {
            $q->where('event', $request->event);
        });

        $query->when($request->filled('date_from'), function ($q) use ($request) {
            $q->whereDate('created_at', '>=', $request->date_from);
        });

        $query->when($request->filled('date_to'), function ($q) use ($request) {
            $q->whereDate('created_at', '<=', $request->date_to);
        });

        $query->when($request->filled('search'), function ($q) use ($request) {
            $search = $request->search;
            $q->where(function ($q) use ($search) {
                $q->where('event', 'like', "%{$search}%")
                    ->orWhere('url', 'like', "%{$search}%");
            });
        });

        // Stats cards: total sent, successful (2xx response_code), failed (4xx/5xx or null), avg response time
        $totalSent = $merchant->webhookLogs()->count();
        $successfulCount = $merchant->webhookLogs()
            ->whereBetween('response_code', [200, 299])
            ->count();
        $failedCount = $merchant->webhookLogs()
            ->where(function ($q) {
                $q->where('response_code', '>=', 400)
                    ->orWhereNull('response_code');
            })
            ->where('status', '!=', 'pending')
            ->count();
        // Average response time - webhook_logs doesn't have response_time_ms, so we use 0
        $avgResponseTime = 0;

        $stats = [
            'total_sent' => $totalSent,
            'successful' => $successfulCount,
            'failed' => $failedCount,
            'avg_response_time' => $avgResponseTime,
        ];

        $logs = $query->latest()->paginate(20)->withQueryString();

        // Get distinct event types for filter dropdown
        $eventTypes = $merchant->webhookLogs()
            ->distinct()
            ->pluck('event')
            ->sort()
            ->values();

        return view('merchant.webhook-logs', compact('logs', 'stats', 'eventTypes'));
    }

    /**
     * Webhook log detail JSON. Verify ownership.
     */
    public function webhookLogDetail(WebhookLog $webhookLog)
    {
        $merchant = auth()->guard('merchant')->user();

        if ((int) $webhookLog->merchant_id !== (int) $merchant->id) {
            abort(403);
        }

        return response()->json([
            'id' => $webhookLog->id,
            'event' => $webhookLog->event,
            'url' => $webhookLog->url,
            'payload' => $webhookLog->payload,
            'response_code' => $webhookLog->response_code,
            'response_body' => $webhookLog->response_body,
            'attempts' => $webhookLog->attempts,
            'status' => $webhookLog->status,
            'next_retry_at' => $webhookLog->next_retry_at?->toIso8601String(),
            'created_at' => $webhookLog->created_at->toIso8601String(),
        ]);
    }

    /**
     * Retry a failed webhook. Re-sends the payload to the configured URL and updates the log.
     */
    public function retryWebhook(WebhookLog $webhookLog)
    {
        $merchant = auth()->guard('merchant')->user();

        // Verify the webhook log belongs to the authenticated merchant
        if ((int) $webhookLog->merchant_id !== (int) $merchant->id) {
            abort(403);
        }

        try {
            $url = $merchant->webhook_url ?: $webhookLog->url;
            $payload = $webhookLog->payload;

            // Fix the payload: if it has transaction data, rebuild with correct account number
            if (isset($payload['data']['reference']) && isset($payload['event'])) {
                $transaction = \App\Models\Transaction::where('transaction_reference', $payload['data']['reference'])
                    ->where('merchant_id', $merchant->id)
                    ->first();

                if ($transaction && $transaction->virtual_account_id) {
                    $virtualAccount = \App\Models\VirtualAccount::find($transaction->virtual_account_id);
                    if ($virtualAccount) {
                        // Rebuild payload with correct account number from the actual virtual account
                        $payload['data']['account_number'] = $virtualAccount->account_number;
                        $payload['data']['virtual_account_number'] = $virtualAccount->account_number;

                        // Also update the stored payload so future retries use the correct data
                        $webhookLog->update(['payload' => $payload]);
                    }
                }
            }

            // Decrypt secret key and sign the corrected payload
            $secretKey = '';
            if ($merchant->secret_key) {
                try {
                    $secretKey = \Illuminate\Support\Facades\Crypt::decryptString($merchant->secret_key);
                } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
                    $secretKey = $merchant->secret_key;
                }
            }
            $signature = hash_hmac('sha512', json_encode($payload), $secretKey);

            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'User-Agent' => 'Bridgenetic-Webhook/1.0',
                'X-Bridgenetic-Signature' => $signature,
                'X-Webhook-Event' => $webhookLog->event,
            ])->timeout(10)->post($url, $payload);

            // Update the webhook log entry with the new response
            $webhookLog->update([
                'url' => $url,
                'response_code' => $response->status(),
                'response_body' => substr($response->body(), 0, 1000),
                'delivery_attempts' => ($webhookLog->delivery_attempts ?? 0) + 1,
                'last_attempt_at' => now(),
                'status' => $response->successful() ? 'sent' : 'failed',
                'completed_at' => $response->successful() ? now() : null,
            ]);

            if ($response->successful()) {
                return redirect()->back()->with('success', 'Webhook retried successfully! Response: HTTP ' . $response->status());
            }

            $errorBody = substr($response->body(), 0, 500);
            return redirect()->back()->with('error', 'Webhook retry failed — HTTP ' . $response->status() . '. Server response: ' . $errorBody);
        } catch (\Exception $e) {
            $webhookLog->update([
                'delivery_attempts' => ($webhookLog->delivery_attempts ?? 0) + 1,
                'last_attempt_at' => now(),
                'status' => 'failed',
                'response_body' => $e->getMessage(),
            ]);

            return redirect()->back()->with('error', 'Webhook retry failed: ' . $e->getMessage());
        }
    }

    /**
     * Paginated API logs with method/status_code/endpoint/date/search filters and stats cards.
     */
    public function apiLogs(Request $request)
    {
        $merchant = auth()->guard('merchant')->user();

        $query = $merchant->apiLogs();

        // Apply filters using when() pattern
        $query->when($request->filled('method') && $request->method !== 'all', function ($q) use ($request) {
            $q->where('method', $request->method);
        });

        $query->when($request->filled('status_code') && $request->status_code !== 'all', function ($q) use ($request) {
            $codeRange = $request->status_code;
            if ($codeRange === '2xx') {
                $q->whereBetween('response_code', [200, 299]);
            } elseif ($codeRange === '4xx') {
                $q->whereBetween('response_code', [400, 499]);
            } elseif ($codeRange === '5xx') {
                $q->whereBetween('response_code', [500, 599]);
            }
        });

        $query->when($request->filled('endpoint'), function ($q) use ($request) {
            $q->where('endpoint', 'like', "%{$request->endpoint}%");
        });

        $query->when($request->filled('date_from'), function ($q) use ($request) {
            $q->whereDate('created_at', '>=', $request->date_from);
        });

        $query->when($request->filled('date_to'), function ($q) use ($request) {
            $q->whereDate('created_at', '<=', $request->date_to);
        });

        $query->when($request->filled('search'), function ($q) use ($request) {
            $search = $request->search;
            $q->where(function ($q) use ($search) {
                $q->where('endpoint', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%");
            });
        });

        // Stats cards: total calls, successful (2xx), failed (4xx/5xx), avg response time
        $totalCalls = $merchant->apiLogs()->count();
        $successfulCount = $merchant->apiLogs()
            ->whereBetween('response_code', [200, 299])
            ->count();
        $failedCount = $merchant->apiLogs()
            ->where(function ($q) {
                $q->whereBetween('response_code', [400, 499])
                    ->orWhereBetween('response_code', [500, 599]);
            })
            ->count();
        $avgResponseTime = $totalCalls > 0
            ? round((float) $merchant->apiLogs()->avg('response_time_ms'), 1)
            : 0;

        $stats = [
            'total_calls' => $totalCalls,
            'successful' => $successfulCount,
            'failed' => $failedCount,
            'avg_response_time' => $avgResponseTime,
        ];

        $logs = $query->latest()->paginate(20)->withQueryString();

        return view('merchant.api-logs', compact('logs', 'stats'));
    }

    /**
     * API log detail JSON. Verify ownership.
     */
    public function apiLogDetail(ApiLog $apiLog)
    {
        $merchant = auth()->guard('merchant')->user();

        if ((int) $apiLog->merchant_id !== (int) $merchant->id) {
            abort(403);
        }

        return response()->json([
            'id' => $apiLog->id,
            'method' => $apiLog->method,
            'endpoint' => $apiLog->endpoint,
            'request_headers' => $apiLog->request_headers,
            'request_body' => $apiLog->request_body,
            'response_body' => $apiLog->response_body,
            'response_code' => $apiLog->response_code,
            'response_time_ms' => $apiLog->response_time_ms,
            'ip_address' => $apiLog->ip_address,
            'created_at' => $apiLog->created_at->toIso8601String(),
        ]);
    }

    /**
     * Reports page with summary stats, chart data, and date range filtering.
     *
     * Accepts: period (7, 30, 90, custom) or date_from/date_to for custom range.
     * Computes: revenue, fees, net, success rate, daily volumes, provider breakdown,
     * status distribution, and top customers.
     */
    public function reports(Request $request)
    {
        $merchant = auth()->guard('merchant')->user();

        // Determine date range from period preset or custom dates
        $period = $request->input('period', '30');

        if ($period === 'custom' && $request->filled('date_from') && $request->filled('date_to')) {
            $dateFrom = Carbon::parse($request->date_from)->startOfDay();
            $dateTo = Carbon::parse($request->date_to)->endOfDay();
        } else {
            $days = (int) $period;
            $dateTo = Carbon::now()->endOfDay();
            $dateFrom = $days > 0 ? Carbon::now()->subDays($days)->startOfDay() : null;
        }

        // Base query for transactions in the date range
        $txnQuery = $merchant->transactions();
        if ($dateFrom) {
            $txnQuery->where('transactions.created_at', '>=', $dateFrom);
        }
        $txnQuery->where('transactions.created_at', '<=', $dateTo);

        // Summary stats
        $totalTransactions = (clone $txnQuery)->count();
        $successfulTransactions = (clone $txnQuery)->where('status', 'successful')->count();
        $totalRevenue = (float) (clone $txnQuery)->where('status', 'successful')->where('type', 'deposit')->sum('amount');
        $totalFees = (float) (clone $txnQuery)->where('status', 'successful')->sum('fee');
        $netRevenue = $totalRevenue - $totalFees;
        $successRate = $totalTransactions > 0 ? round(($successfulTransactions / $totalTransactions) * 100, 1) : 0;

        $stats = [
            'total_revenue' => $totalRevenue,
            'total_fees' => $totalFees,
            'net_revenue' => $netRevenue,
            'success_rate' => $successRate,
        ];

        // Chart data: Daily volumes (line chart)
        $startDate = $dateFrom ?? Carbon::now()->subDays(30)->startOfDay();
        $dailyVolumes = [];
        $dailyTotals = (clone $txnQuery)
            ->where('status', 'successful')
            ->where('type', 'deposit')
            ->selectRaw('DATE(created_at) as date, SUM(amount) as total')
            ->groupByRaw('DATE(created_at)')
            ->pluck('total', 'date')
            ->toArray();

        $currentDate = $startDate->copy();
        while ($currentDate->lte($dateTo)) {
            $dateStr = $currentDate->format('Y-m-d');
            $dailyVolumes[] = [
                'date' => $dateStr,
                'total' => (float) ($dailyTotals[$dateStr] ?? 0),
            ];
            $currentDate->addDay();
        }

        // Chart data: Provider breakdown (bar chart)
        $providerBreakdown = (clone $txnQuery)
            ->where('status', 'successful')
            ->where('type', 'deposit')
            ->whereNotNull('provider_name')
            ->selectRaw('provider_name, SUM(amount) as total_amount, COUNT(*) as count')
            ->groupBy('provider_name')
            ->get()
            ->map(fn ($item) => [
                'provider' => $item->provider_name,
                'total_amount' => (float) $item->total_amount,
                'count' => (int) $item->count,
            ])
            ->toArray();

        // Chart data: Status distribution (pie chart)
        $statusDistribution = [
            'successful' => (clone $txnQuery)->where('status', 'successful')->count(),
            'pending' => (clone $txnQuery)->where('status', 'pending')->count(),
            'failed' => (clone $txnQuery)->where('status', 'failed')->count(),
        ];

        // Top customers by transaction volume
        $topCustomers = (clone $txnQuery)
            ->where('transactions.status', 'successful')
            ->where('transactions.type', 'deposit')
            ->whereNotNull('transactions.customer_id')
            ->join('customers', 'transactions.customer_id', '=', 'customers.id')
            ->selectRaw('customers.customer_name, SUM(transactions.amount) as total_deposits, COUNT(transactions.id) as transaction_count')
            ->groupBy('customers.id', 'customers.customer_name')
            ->orderByDesc('total_deposits')
            ->limit(10)
            ->get();

        return view('merchant.reports', compact(
            'merchant',
            'period',
            'stats',
            'dailyVolumes',
            'providerBreakdown',
            'statusDistribution',
            'topCustomers'
        ));
    }

    /**
     * Wallet ledger with type/date/amount/search filters, stats cards, and pagination.
     */
    public function walletLedger(Request $request)
    {
        $merchant = auth()->guard('merchant')->user();

        $query = $merchant->walletLedgers();

        // Apply filters using when() pattern
        $query->when($request->filled('type') && $request->type !== 'all', function ($q) use ($request) {
            $q->where('type', $request->type);
        });

        $query->when($request->filled('date_from'), function ($q) use ($request) {
            $q->whereDate('created_at', '>=', $request->date_from);
        });

        $query->when($request->filled('date_to'), function ($q) use ($request) {
            $q->whereDate('created_at', '<=', $request->date_to);
        });

        $query->when($request->filled('min_amount'), function ($q) use ($request) {
            $q->where('amount', '>=', (float) $request->min_amount);
        });

        $query->when($request->filled('search'), function ($q) use ($request) {
            $search = $request->search;
            $q->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        });

        // Stats cards
        $stats = [
            'current_balance' => (float) $merchant->available_balance,
            'total_credits' => (float) $merchant->walletLedgers()->where('type', 'credit')->sum('amount'),
            'total_debits' => (float) $merchant->walletLedgers()->where('type', 'debit')->sum('amount'),
            'entry_count' => $merchant->walletLedgers()->count(),
        ];

        $ledgerEntries = $query->latest()->paginate(20)->withQueryString();

        return view('merchant.wallet-ledger', compact('ledgerEntries', 'stats'));
    }

    /**
     * API documentation page.
     */
    public function apiDocs()
    {
        $merchant = auth()->guard('merchant')->user();
        $page = \App\Models\Page::where('slug', 'documentation')->where('is_active', true)->first();

        return view('merchant.api-docs', compact('merchant', 'page'));
    }

    /**
     * Payment analytics: daily/weekly/monthly transaction volumes, success rates, average amounts.
     *
     * Accepts: period (daily, weekly, monthly), date_from, date_to
     * Returns JSON with volume data, success rates, and averages.
     */
    public function analytics(Request $request)
    {
        $merchant = auth()->guard('merchant')->user();

        $period = $request->input('period', 'daily');
        $dateFrom = $request->filled('date_from')
            ? Carbon::parse($request->date_from)->startOfDay()
            : Carbon::now()->subDays(30)->startOfDay();
        $dateTo = $request->filled('date_to')
            ? Carbon::parse($request->date_to)->endOfDay()
            : Carbon::now()->endOfDay();

        // Base query scoped to merchant and date range
        $baseQuery = $merchant->transactions()
            ->where('created_at', '>=', $dateFrom)
            ->where('created_at', '<=', $dateTo);

        // Overall summary
        $totalTransactions = (clone $baseQuery)->count();
        $successfulTransactions = (clone $baseQuery)->where('status', 'successful')->count();
        $failedTransactions = (clone $baseQuery)->where('status', 'failed')->count();
        $totalVolume = (float) (clone $baseQuery)->where('status', 'successful')->sum('amount');
        $averageAmount = $successfulTransactions > 0
            ? round($totalVolume / $successfulTransactions, 2)
            : 0;
        $successRate = $totalTransactions > 0
            ? round(($successfulTransactions / $totalTransactions) * 100, 2)
            : 0;

        // Group by period
        $groupFormat = match ($period) {
            'weekly' => '%x-W%v',   // ISO year-week
            'monthly' => '%Y-%m',
            default => '%Y-%m-%d',  // daily
        };

        $volumeData = (clone $baseQuery)
            ->where('status', 'successful')
            ->selectRaw("DATE_FORMAT(created_at, '{$groupFormat}') as period_label, SUM(amount) as total_volume, COUNT(*) as transaction_count, AVG(amount) as avg_amount")
            ->groupByRaw("DATE_FORMAT(created_at, '{$groupFormat}')")
            ->orderByRaw("MIN(created_at)")
            ->get()
            ->map(fn($item) => [
                'period' => $item->period_label,
                'total_volume' => round((float) $item->total_volume, 2),
                'transaction_count' => (int) $item->transaction_count,
                'avg_amount' => round((float) $item->avg_amount, 2),
            ]);

        // Success rate over time
        $successRateData = (clone $baseQuery)
            ->selectRaw("DATE_FORMAT(created_at, '{$groupFormat}') as period_label, COUNT(*) as total, SUM(CASE WHEN status = 'successful' THEN 1 ELSE 0 END) as successful")
            ->groupByRaw("DATE_FORMAT(created_at, '{$groupFormat}')")
            ->orderByRaw("MIN(created_at)")
            ->get()
            ->map(fn($item) => [
                'period' => $item->period_label,
                'total' => (int) $item->total,
                'successful' => (int) $item->successful,
                'success_rate' => $item->total > 0 ? round(($item->successful / $item->total) * 100, 2) : 0,
            ]);

        return response()->json([
            'status' => true,
            'data' => [
                'summary' => [
                    'total_transactions' => $totalTransactions,
                    'successful_transactions' => $successfulTransactions,
                    'failed_transactions' => $failedTransactions,
                    'total_volume' => $totalVolume,
                    'average_amount' => $averageAmount,
                    'success_rate' => $successRate,
                ],
                'period' => $period,
                'date_from' => $dateFrom->toDateString(),
                'date_to' => $dateTo->toDateString(),
                'volume_data' => $volumeData,
                'success_rate_data' => $successRateData,
            ],
        ]);
    }

    /**
     * Fee breakdown analytics: total fees paid, fee per transaction, fee trends over time.
     *
     * Accepts: period (daily, weekly, monthly), date_from, date_to
     * Returns JSON with fee summary and trend data.
     */
    public function feeBreakdown(Request $request)
    {
        $merchant = auth()->guard('merchant')->user();

        $period = $request->input('period', 'daily');
        $dateFrom = $request->filled('date_from')
            ? Carbon::parse($request->date_from)->startOfDay()
            : Carbon::now()->subDays(30)->startOfDay();
        $dateTo = $request->filled('date_to')
            ? Carbon::parse($request->date_to)->endOfDay()
            : Carbon::now()->endOfDay();

        // Base query: successful transactions in date range
        $baseQuery = $merchant->transactions()
            ->where('status', 'successful')
            ->where('created_at', '>=', $dateFrom)
            ->where('created_at', '<=', $dateTo);

        // Summary
        $totalFees = (float) (clone $baseQuery)->sum('fee');
        $totalProviderFees = (float) (clone $baseQuery)->sum('provider_fee');
        $totalPlatformFees = (float) (clone $baseQuery)->sum('bridgenetic_fee');
        $transactionCount = (clone $baseQuery)->count();
        $avgFeePerTransaction = $transactionCount > 0
            ? round($totalFees / $transactionCount, 2)
            : 0;

        // Fee trends grouped by period
        $groupFormat = match ($period) {
            'weekly' => '%x-W%v',
            'monthly' => '%Y-%m',
            default => '%Y-%m-%d',
        };

        $feeTrends = (clone $baseQuery)
            ->selectRaw("DATE_FORMAT(created_at, '{$groupFormat}') as period_label, SUM(fee) as total_fee, SUM(provider_fee) as provider_fee, SUM(bridgenetic_fee) as platform_fee, COUNT(*) as transaction_count, AVG(fee) as avg_fee")
            ->groupByRaw("DATE_FORMAT(created_at, '{$groupFormat}')")
            ->orderByRaw("MIN(created_at)")
            ->get()
            ->map(fn($item) => [
                'period' => $item->period_label,
                'total_fee' => round((float) $item->total_fee, 2),
                'provider_fee' => round((float) $item->provider_fee, 2),
                'platform_fee' => round((float) $item->platform_fee, 2),
                'transaction_count' => (int) $item->transaction_count,
                'avg_fee' => round((float) $item->avg_fee, 2),
            ]);

        return response()->json([
            'status' => true,
            'data' => [
                'summary' => [
                    'total_fees' => round($totalFees, 2),
                    'total_provider_fees' => round($totalProviderFees, 2),
                    'total_platform_fees' => round($totalPlatformFees, 2),
                    'transaction_count' => $transactionCount,
                    'avg_fee_per_transaction' => $avgFeePerTransaction,
                ],
                'period' => $period,
                'date_from' => $dateFrom->toDateString(),
                'date_to' => $dateTo->toDateString(),
                'fee_trends' => $feeTrends,
            ],
        ]);
    }

    /**
     * API usage monitoring: request counts, error rates, rate limit status.
     *
     * Accepts: date_from, date_to
     * Returns JSON with API usage metrics for the authenticated merchant.
     */
    public function apiUsage(Request $request)
    {
        $merchant = auth()->guard('merchant')->user();

        $dateFrom = $request->filled('date_from')
            ? Carbon::parse($request->date_from)->startOfDay()
            : Carbon::now()->subDays(30)->startOfDay();
        $dateTo = $request->filled('date_to')
            ? Carbon::parse($request->date_to)->endOfDay()
            : Carbon::now()->endOfDay();

        // Base query scoped to merchant and date range
        $baseQuery = $merchant->apiLogs()
            ->where('created_at', '>=', $dateFrom)
            ->where('created_at', '<=', $dateTo);

        // Overall metrics
        $totalRequests = (clone $baseQuery)->count();
        $successfulRequests = (clone $baseQuery)->whereBetween('response_code', [200, 299])->count();
        $clientErrors = (clone $baseQuery)->whereBetween('response_code', [400, 499])->count();
        $serverErrors = (clone $baseQuery)->whereBetween('response_code', [500, 599])->count();
        $errorRate = $totalRequests > 0
            ? round((($clientErrors + $serverErrors) / $totalRequests) * 100, 2)
            : 0;
        $avgResponseTime = $totalRequests > 0
            ? round((float) (clone $baseQuery)->avg('response_time_ms'), 1)
            : 0;

        // Rate limit status
        $rateLimit = $merchant->rate_limit ?? 60;
        $requestsLastMinute = $merchant->apiLogs()
            ->where('created_at', '>=', Carbon::now()->subMinute())
            ->count();
        $rateLimitRemaining = max(0, $rateLimit - $requestsLastMinute);

        // Daily request counts for trend
        $dailyUsage = (clone $baseQuery)
            ->selectRaw("DATE(created_at) as date, COUNT(*) as total_requests, SUM(CASE WHEN response_code BETWEEN 200 AND 299 THEN 1 ELSE 0 END) as successful, SUM(CASE WHEN response_code BETWEEN 400 AND 599 THEN 1 ELSE 0 END) as errors, AVG(response_time_ms) as avg_response_time")
            ->groupByRaw("DATE(created_at)")
            ->orderBy('date')
            ->get()
            ->map(fn($item) => [
                'date' => $item->date,
                'total_requests' => (int) $item->total_requests,
                'successful' => (int) $item->successful,
                'errors' => (int) $item->errors,
                'error_rate' => $item->total_requests > 0 ? round(($item->errors / $item->total_requests) * 100, 2) : 0,
                'avg_response_time' => round((float) $item->avg_response_time, 1),
            ]);

        // Top endpoints by request count
        $topEndpoints = (clone $baseQuery)
            ->selectRaw("endpoint, method, COUNT(*) as request_count, AVG(response_time_ms) as avg_response_time, SUM(CASE WHEN response_code BETWEEN 400 AND 599 THEN 1 ELSE 0 END) as error_count")
            ->groupBy('endpoint', 'method')
            ->orderByDesc('request_count')
            ->limit(10)
            ->get()
            ->map(fn($item) => [
                'endpoint' => $item->endpoint,
                'method' => $item->method,
                'request_count' => (int) $item->request_count,
                'avg_response_time' => round((float) $item->avg_response_time, 1),
                'error_count' => (int) $item->error_count,
            ]);

        return response()->json([
            'status' => true,
            'data' => [
                'summary' => [
                    'total_requests' => $totalRequests,
                    'successful_requests' => $successfulRequests,
                    'client_errors' => $clientErrors,
                    'server_errors' => $serverErrors,
                    'error_rate' => $errorRate,
                    'avg_response_time_ms' => $avgResponseTime,
                ],
                'rate_limit' => [
                    'limit_per_minute' => $rateLimit,
                    'requests_last_minute' => $requestsLastMinute,
                    'remaining' => $rateLimitRemaining,
                ],
                'date_from' => $dateFrom->toDateString(),
                'date_to' => $dateTo->toDateString(),
                'daily_usage' => $dailyUsage,
                'top_endpoints' => $topEndpoints,
            ],
        ]);
    }

    /**
     * Webhook delivery logs: paginated delivery history for the merchant.
     *
     * Accepts: status, event, date_from, date_to, page
     * Returns JSON with delivery log entries.
     */
    public function webhookDeliveryLogs(Request $request)
    {
        $merchant = auth()->guard('merchant')->user();

        $query = WebhookDelivery::whereHas('webhookLog', function ($q) use ($merchant) {
            $q->where('merchant_id', $merchant->id);
        })->with(['webhookLog:id,event,url,status']);

        // Apply filters
        $query->when($request->filled('status') && $request->status !== 'all', function ($q) use ($request) {
            $q->where('status', $request->status);
        });

        $query->when($request->filled('event'), function ($q) use ($request) {
            $q->whereHas('webhookLog', function ($wq) use ($request) {
                $wq->where('event', $request->event);
            });
        });

        $query->when($request->filled('date_from'), function ($q) use ($request) {
            $q->where('created_at', '>=', Carbon::parse($request->date_from)->startOfDay());
        });

        $query->when($request->filled('date_to'), function ($q) use ($request) {
            $q->where('created_at', '<=', Carbon::parse($request->date_to)->endOfDay());
        });

        // Summary stats
        $merchantWebhookLogs = WebhookLog::where('merchant_id', $merchant->id);
        $totalDeliveries = WebhookDelivery::whereIn('webhook_log_id', (clone $merchantWebhookLogs)->select('id'))->count();
        $successfulDeliveries = WebhookDelivery::whereIn('webhook_log_id', (clone $merchantWebhookLogs)->select('id'))
            ->where('status', 'success')->count();
        $failedDeliveries = WebhookDelivery::whereIn('webhook_log_id', (clone $merchantWebhookLogs)->select('id'))
            ->where('status', 'failed')->count();
        $avgResponseTime = WebhookDelivery::whereIn('webhook_log_id', (clone $merchantWebhookLogs)->select('id'))
            ->whereNotNull('response_time_ms')
            ->avg('response_time_ms');

        $deliveries = $query->latest('created_at')->paginate(20);

        return response()->json([
            'status' => true,
            'data' => [
                'summary' => [
                    'total_deliveries' => $totalDeliveries,
                    'successful' => $successfulDeliveries,
                    'failed' => $failedDeliveries,
                    'avg_response_time_ms' => $avgResponseTime ? round((float) $avgResponseTime, 1) : 0,
                ],
                'deliveries' => $deliveries,
            ],
        ]);
    }
}
