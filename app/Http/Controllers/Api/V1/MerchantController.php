<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ApiLog;
use App\Models\WebhookDelivery;
use App\Models\WebhookLog;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\Request;

class MerchantController extends Controller
{
    use ApiResponse;

    public function profile(Request $request)
    {
        $merchant = $request->user();
        return $this->success([
            'id' => $merchant->id,
            'business_name' => $merchant->business_name,
            'business_email' => $merchant->business_email,
            'phone' => $merchant->phone,
            'webhook_url' => $merchant->webhook_url,
            'available_balance' => $merchant->available_balance,
            'pending_balance' => $merchant->pending_balance,
            'withdrawn_balance' => $merchant->withdrawn_balance,
            'status' => $merchant->status,
            'kyc_status' => $merchant->kyc_status,
        ]);
    }

    public function updateProfile(Request $request)
    {
        $validated = $request->validate([
            'business_name' => 'sometimes|string|max:255',
            'phone' => 'sometimes|string|max:20',
        ]);

        $request->user()->update($validated);
        return $this->success($request->user()->fresh()->only('id', 'business_name', 'phone'), 'Profile updated');
    }

    public function updateWebhook(Request $request)
    {
        $request->validate(['webhook_url' => 'required|url|max:500']);
        $request->user()->update(['webhook_url' => $request->webhook_url]);
        return $this->success(['webhook_url' => $request->webhook_url], 'Webhook URL updated');
    }

    /**
     * Balance overview for the authenticated merchant.
     */
    public function balanceOverview(Request $request)
    {
        $merchant = $request->user();

        $totalDeposits = (float) $merchant->transactions()
            ->where('type', 'deposit')
            ->where('status', 'successful')
            ->sum('amount');

        $totalWithdrawn = (float) $merchant->withdrawals()
            ->whereIn('status', ['approved', 'processed', 'completed'])
            ->sum('amount');

        $pendingWithdrawals = (float) $merchant->withdrawals()
            ->where('status', 'pending')
            ->sum('amount');

        return $this->success([
            'available_balance' => (float) $merchant->available_balance,
            'pending_balance' => (float) $merchant->pending_balance,
            'withdrawn_balance' => (float) $merchant->withdrawn_balance,
            'total_deposits' => $totalDeposits,
            'total_withdrawn' => $totalWithdrawn,
            'pending_withdrawals' => $pendingWithdrawals,
        ]);
    }

    /**
     * Transaction history with filtering.
     */
    public function transactionHistory(Request $request)
    {
        $merchant = $request->user();

        $query = $merchant->transactions();

        $query->when($request->filled('status'), fn($q) => $q->where('status', $request->status));
        $query->when($request->filled('type'), fn($q) => $q->where('type', $request->type));
        $query->when($request->filled('date_from'), fn($q) => $q->whereDate('created_at', '>=', $request->date_from));
        $query->when($request->filled('date_to'), fn($q) => $q->whereDate('created_at', '<=', $request->date_to));
        $query->when($request->filled('min_amount'), fn($q) => $q->where('amount', '>=', (float) $request->min_amount));
        $query->when($request->filled('max_amount'), fn($q) => $q->where('amount', '<=', (float) $request->max_amount));
        $query->when($request->filled('search'), function ($q) use ($request) {
            $search = $request->search;
            $q->where(function ($q) use ($search) {
                $q->where('transaction_reference', 'like', "%{$search}%")
                    ->orWhere('payer_name', 'like', "%{$search}%");
            });
        });

        $transactions = $query->latest()->paginate($request->input('per_page', 20));

        return $this->success($transactions);
    }

    /**
     * Virtual account listing for the authenticated merchant.
     */
    public function virtualAccountList(Request $request)
    {
        $merchant = $request->user();

        $query = $merchant->virtualAccounts()->with('customer:id,customer_name,customer_email');

        $query->when($request->filled('status'), fn($q) => $q->where('status', $request->status));
        $query->when($request->filled('bank'), fn($q) => $q->where('bank_name', $request->bank));
        $query->when($request->filled('search'), function ($q) use ($request) {
            $search = $request->search;
            $q->where(function ($q) use ($search) {
                $q->where('account_number', 'like', "%{$search}%")
                    ->orWhere('account_name', 'like', "%{$search}%");
            });
        });

        $accounts = $query->latest()->paginate($request->input('per_page', 20));

        return $this->success($accounts);
    }

    /**
     * Withdrawal management: list withdrawals with filtering.
     */
    public function withdrawalList(Request $request)
    {
        $merchant = $request->user();

        $query = $merchant->withdrawals();

        $query->when($request->filled('status'), fn($q) => $q->where('status', $request->status));
        $query->when($request->filled('date_from'), fn($q) => $q->whereDate('created_at', '>=', $request->date_from));
        $query->when($request->filled('date_to'), fn($q) => $q->whereDate('created_at', '<=', $request->date_to));

        $withdrawals = $query->latest()->paginate($request->input('per_page', 20));

        return $this->success($withdrawals);
    }

    /**
     * Settlement logs (wallet ledger entries).
     */
    public function settlementLogs(Request $request)
    {
        $merchant = $request->user();

        $query = $merchant->walletLedgers();

        $query->when($request->filled('type'), fn($q) => $q->where('type', $request->type));
        $query->when($request->filled('date_from'), fn($q) => $q->whereDate('created_at', '>=', $request->date_from));
        $query->when($request->filled('date_to'), fn($q) => $q->whereDate('created_at', '<=', $request->date_to));

        $ledgerEntries = $query->latest()->paginate($request->input('per_page', 20));

        return $this->success($ledgerEntries);
    }

    /**
     * Webhook delivery logs for the authenticated merchant.
     */
    public function webhookDeliveryLogs(Request $request)
    {
        $merchant = $request->user();

        $query = WebhookDelivery::whereHas('webhookLog', function ($q) use ($merchant) {
            $q->where('merchant_id', $merchant->id);
        })->with(['webhookLog:id,event,url,status']);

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

        $deliveries = $query->latest('created_at')->paginate($request->input('per_page', 20));

        return $this->success($deliveries);
    }

    /**
     * API usage monitoring: request counts, error rates, rate limit status.
     */
    public function apiUsage(Request $request)
    {
        $merchant = $request->user();

        $dateFrom = $request->filled('date_from')
            ? Carbon::parse($request->date_from)->startOfDay()
            : Carbon::now()->subDays(30)->startOfDay();
        $dateTo = $request->filled('date_to')
            ? Carbon::parse($request->date_to)->endOfDay()
            : Carbon::now()->endOfDay();

        $baseQuery = $merchant->apiLogs()
            ->where('created_at', '>=', $dateFrom)
            ->where('created_at', '<=', $dateTo);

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

        // Daily breakdown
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

        return $this->success([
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
                'remaining' => max(0, $rateLimit - $requestsLastMinute),
            ],
            'date_from' => $dateFrom->toDateString(),
            'date_to' => $dateTo->toDateString(),
            'daily_usage' => $dailyUsage,
        ]);
    }

    /**
     * Fee breakdown analytics: total fees paid, fee per transaction, fee trends.
     */
    public function feeBreakdown(Request $request)
    {
        $merchant = $request->user();

        $period = $request->input('period', 'daily');
        $dateFrom = $request->filled('date_from')
            ? Carbon::parse($request->date_from)->startOfDay()
            : Carbon::now()->subDays(30)->startOfDay();
        $dateTo = $request->filled('date_to')
            ? Carbon::parse($request->date_to)->endOfDay()
            : Carbon::now()->endOfDay();

        $baseQuery = $merchant->transactions()
            ->where('status', 'successful')
            ->where('created_at', '>=', $dateFrom)
            ->where('created_at', '<=', $dateTo);

        $totalFees = (float) (clone $baseQuery)->sum('fee');
        $totalProviderFees = (float) (clone $baseQuery)->sum('provider_fee');
        $totalPlatformFees = (float) (clone $baseQuery)->sum('bridgenetic_fee');
        $transactionCount = (clone $baseQuery)->count();
        $avgFeePerTransaction = $transactionCount > 0
            ? round($totalFees / $transactionCount, 2)
            : 0;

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

        return $this->success([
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
        ]);
    }

    /**
     * Payment analytics: daily/weekly/monthly transaction volumes, success rates, average amounts.
     */
    public function paymentAnalytics(Request $request)
    {
        $merchant = $request->user();

        $period = $request->input('period', 'daily');
        $dateFrom = $request->filled('date_from')
            ? Carbon::parse($request->date_from)->startOfDay()
            : Carbon::now()->subDays(30)->startOfDay();
        $dateTo = $request->filled('date_to')
            ? Carbon::parse($request->date_to)->endOfDay()
            : Carbon::now()->endOfDay();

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

        $groupFormat = match ($period) {
            'weekly' => '%x-W%v',
            'monthly' => '%Y-%m',
            default => '%Y-%m-%d',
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

        return $this->success([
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
        ]);
    }
}
