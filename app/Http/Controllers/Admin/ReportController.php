<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Merchant;
use App\Models\Transaction;
use App\Models\Withdrawal;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Display report index with generated report data based on type and date range.
     */
    public function index(Request $request)
    {
        $type = $request->input('type', 'transaction_summary');
        $startDate = $request->input('start_date')
            ? Carbon::parse($request->input('start_date'))->startOfDay()
            : Carbon::now()->startOfMonth();
        $endDate = $request->input('end_date')
            ? Carbon::parse($request->input('end_date'))->endOfDay()
            : Carbon::now()->endOfDay();

        $reportData = $this->generateReportData($type, $startDate, $endDate);

        return view('admin.reports.index', compact('type', 'startDate', 'endDate', 'reportData'));
    }

    /**
     * Export report data as a CSV streaming response.
     */
    public function export(Request $request): StreamedResponse
    {
        $type = $request->input('type', 'transaction_summary');
        $startDate = $request->input('start_date')
            ? Carbon::parse($request->input('start_date'))->startOfDay()
            : Carbon::now()->startOfMonth();
        $endDate = $request->input('end_date')
            ? Carbon::parse($request->input('end_date'))->endOfDay()
            : Carbon::now()->endOfDay();

        $reportData = $this->generateReportData($type, $startDate, $endDate);
        $filename = $type . '_' . $startDate->format('Y-m-d') . '_to_' . $endDate->format('Y-m-d') . '.csv';

        return new StreamedResponse(function () use ($reportData, $type) {
            $handle = fopen('php://output', 'w');

            // Write headers based on report type
            $headers = $this->getCsvHeaders($type);
            fputcsv($handle, $headers);

            // Write data rows
            foreach ($reportData['rows'] as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * Revenue analytics API endpoint.
     *
     * Returns total platform fees collected, fee breakdown by period,
     * and transaction volume trends.
     */
    public function revenue(Request $request)
    {
        $period = $request->input('period', 'daily'); // daily, weekly, monthly
        $startDate = $request->input('start_date')
            ? Carbon::parse($request->input('start_date'))->startOfDay()
            : Carbon::now()->subDays(30)->startOfDay();
        $endDate = $request->input('end_date')
            ? Carbon::parse($request->input('end_date'))->endOfDay()
            : Carbon::now()->endOfDay();

        // Total platform fees collected in the period
        $totalPlatformFees = Transaction::whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'successful')
            ->sum('bridgenetic_fee');

        $totalProviderFees = Transaction::whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'successful')
            ->sum('provider_fee');

        $totalFees = Transaction::whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'successful')
            ->sum('fee');

        $totalVolume = Transaction::whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'successful')
            ->sum('amount');

        $totalTransactions = Transaction::whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'successful')
            ->count();

        // Fee breakdown by period (daily/weekly/monthly)
        $dateFormat = match ($period) {
            'weekly' => '%x-W%v',   // ISO year-week
            'monthly' => '%Y-%m',
            default => '%Y-%m-%d',  // daily
        };

        $feeBreakdown = Transaction::whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'successful')
            ->select(
                DB::raw("DATE_FORMAT(created_at, '{$dateFormat}') as period"),
                DB::raw('SUM(bridgenetic_fee) as platform_fees'),
                DB::raw('SUM(provider_fee) as provider_fees'),
                DB::raw('SUM(fee) as total_fees'),
                DB::raw('SUM(amount) as volume'),
                DB::raw('COUNT(*) as transaction_count')
            )
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        // Transaction volume trends (daily for chart data)
        $volumeTrends = Transaction::whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'successful')
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(amount) as volume'),
                DB::raw('AVG(amount) as avg_amount')
            )
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Previous period comparison
        $periodDays = $startDate->diffInDays($endDate);
        $prevStartDate = (clone $startDate)->subDays($periodDays);
        $prevEndDate = (clone $endDate)->subDays($periodDays);

        $prevPlatformFees = Transaction::whereBetween('created_at', [$prevStartDate, $prevEndDate])
            ->where('status', 'successful')
            ->sum('bridgenetic_fee');

        $prevVolume = Transaction::whereBetween('created_at', [$prevStartDate, $prevEndDate])
            ->where('status', 'successful')
            ->sum('amount');

        $prevTransactions = Transaction::whereBetween('created_at', [$prevStartDate, $prevEndDate])
            ->where('status', 'successful')
            ->count();

        $data = [
            'summary' => [
                'total_platform_fees' => [
                    'current' => (float) $totalPlatformFees,
                    'previous' => (float) $prevPlatformFees,
                    'change' => $this->percentageChange((float) $totalPlatformFees, (float) $prevPlatformFees),
                ],
                'total_provider_fees' => (float) $totalProviderFees,
                'total_fees' => (float) $totalFees,
                'total_volume' => [
                    'current' => (float) $totalVolume,
                    'previous' => (float) $prevVolume,
                    'change' => $this->percentageChange((float) $totalVolume, (float) $prevVolume),
                ],
                'total_transactions' => [
                    'current' => $totalTransactions,
                    'previous' => $prevTransactions,
                    'change' => $this->percentageChange($totalTransactions, $prevTransactions),
                ],
                'avg_fee_per_transaction' => $totalTransactions > 0
                    ? round((float) $totalFees / $totalTransactions, 2)
                    : 0,
            ],
            'fee_breakdown' => $feeBreakdown,
            'volume_trends' => $volumeTrends,
            'period' => $period,
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
        ];

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json(['success' => true, 'data' => $data]);
        }

        return view('admin.reports.revenue', compact('data'));
    }

    /**
     * Fraud monitoring and suspicious activity alerts endpoint.
     *
     * Returns suspicious activity alerts, flagged transactions,
     * and unusual pattern summaries.
     */
    public function fraudAlerts(Request $request)
    {
        $startDate = $request->input('start_date')
            ? Carbon::parse($request->input('start_date'))->startOfDay()
            : Carbon::now()->subDays(7)->startOfDay();
        $endDate = $request->input('end_date')
            ? Carbon::parse($request->input('end_date'))->endOfDay()
            : Carbon::now()->endOfDay();
        $status = $request->input('status'); // pending, resolved, ignored
        $category = $request->input('category'); // deposit_velocity, withdrawal_amount, withdrawal_failure_rate

        // Fraud alert audit logs
        $alertsQuery = AuditLog::where('action', 'fraud_alert')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderByDesc('created_at');

        if ($category) {
            $alertsQuery->where('old_values->category', $category);
        }

        $alerts = $alertsQuery->paginate(20);

        // Flagged transactions (held for manual review)
        $flaggedTransactionsQuery = Transaction::where('status', 'flagged')
            ->orderByDesc('created_at');

        $flaggedTransactions = $flaggedTransactionsQuery->paginate(20, ['*'], 'flagged_page');

        // Suspicious activity summary
        $totalAlerts = AuditLog::where('action', 'fraud_alert')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();

        $alertsByCategory = AuditLog::where('action', 'fraud_alert')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(old_values, '$.category')) as category"), DB::raw('COUNT(*) as count'))
            ->groupBy('category')
            ->get()
            ->pluck('count', 'category');

        $flaggedCount = Transaction::where('status', 'flagged')->count();

        // Unusual patterns detection summary
        $rapidDepositAccounts = Transaction::where('type', 'deposit')
            ->where('status', 'successful')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select('virtual_account_id', DB::raw('COUNT(*) as deposit_count'))
            ->groupBy('virtual_account_id')
            ->having('deposit_count', '>', 5)
            ->count();

        $highValueWithdrawals = Withdrawal::whereBetween('created_at', [$startDate, $endDate])
            ->where('amount', '>', DB::raw('(SELECT COALESCE(value, 10000000) FROM system_settings WHERE `key` = \'fraud_max_withdrawal_amount\' LIMIT 1)'))
            ->count();

        $merchantsWithHighFailureRate = Withdrawal::where('status', 'failed')
            ->whereBetween('updated_at', [$startDate, $endDate])
            ->select('merchant_id', DB::raw('COUNT(*) as failure_count'))
            ->groupBy('merchant_id')
            ->having('failure_count', '>', 3)
            ->count();

        $data = [
            'summary' => [
                'total_alerts' => $totalAlerts,
                'alerts_by_category' => $alertsByCategory,
                'flagged_transactions' => $flaggedCount,
                'unusual_patterns' => [
                    'rapid_deposit_accounts' => $rapidDepositAccounts,
                    'high_value_withdrawals' => $highValueWithdrawals,
                    'merchants_high_failure_rate' => $merchantsWithHighFailureRate,
                ],
            ],
            'alerts' => $alerts,
            'flagged_transactions' => $flaggedTransactions,
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
        ];

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json(['success' => true, 'data' => $data]);
        }

        return view('admin.reports.fraud-alerts', compact('data'));
    }

    /**
     * Generate report data based on type and date range.
     */
    private function generateReportData(string $type, Carbon $startDate, Carbon $endDate): array
    {
        // Calculate previous period for comparison
        $periodDays = $startDate->diffInDays($endDate);
        $prevStartDate = (clone $startDate)->subDays($periodDays);
        $prevEndDate = (clone $endDate)->subDays($periodDays);

        return match ($type) {
            'transaction_summary' => $this->transactionSummaryReport($startDate, $endDate, $prevStartDate, $prevEndDate),
            'merchant_performance' => $this->merchantPerformanceReport($startDate, $endDate, $prevStartDate, $prevEndDate),
            'revenue_report' => $this->revenueReport($startDate, $endDate, $prevStartDate, $prevEndDate),
            'provider_performance' => $this->providerPerformanceReport($startDate, $endDate, $prevStartDate, $prevEndDate),
            'withdrawal_summary' => $this->withdrawalSummaryReport($startDate, $endDate, $prevStartDate, $prevEndDate),
            default => $this->transactionSummaryReport($startDate, $endDate, $prevStartDate, $prevEndDate),
        };
    }

    /**
     * Transaction summary report.
     */
    private function transactionSummaryReport(Carbon $startDate, Carbon $endDate, Carbon $prevStartDate, Carbon $prevEndDate): array
    {
        $current = Transaction::whereBetween('created_at', [$startDate, $endDate]);
        $previous = Transaction::whereBetween('created_at', [$prevStartDate, $prevEndDate]);

        $currentTotal = (clone $current)->count();
        $previousTotal = (clone $previous)->count();
        $currentVolume = (clone $current)->sum('amount');
        $previousVolume = (clone $previous)->sum('amount');
        $currentSuccessful = (clone $current)->where('status', 'successful')->count();
        $previousSuccessful = (clone $previous)->where('status', 'successful')->count();
        $currentFailed = (clone $current)->where('status', 'failed')->count();

        $rows = Transaction::whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('DATE(created_at) as date, COUNT(*) as total, SUM(amount) as volume')
            ->selectRaw("SUM(CASE WHEN status = 'successful' THEN 1 ELSE 0 END) as successful")
            ->selectRaw("SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed")
            ->groupByRaw('DATE(created_at)')
            ->orderBy('date')
            ->get()
            ->map(fn($row) => [$row->date, $row->total, number_format($row->volume, 2), $row->successful, $row->failed])
            ->toArray();

        return [
            'summary' => [
                'total_transactions' => [
                    'current' => $currentTotal,
                    'previous' => $previousTotal,
                    'change' => $this->percentageChange($currentTotal, $previousTotal),
                ],
                'total_volume' => [
                    'current' => $currentVolume,
                    'previous' => $previousVolume,
                    'change' => $this->percentageChange($currentVolume, $previousVolume),
                ],
                'successful_transactions' => [
                    'current' => $currentSuccessful,
                    'previous' => $previousSuccessful,
                    'change' => $this->percentageChange($currentSuccessful, $previousSuccessful),
                ],
                'failed_transactions' => [
                    'current' => $currentFailed,
                    'previous' => 0,
                    'change' => 0,
                ],
            ],
            'rows' => $rows,
        ];
    }

    /**
     * Merchant performance report.
     */
    private function merchantPerformanceReport(Carbon $startDate, Carbon $endDate, Carbon $prevStartDate, Carbon $prevEndDate): array
    {
        $currentMerchants = Merchant::withCount(['transactions' => function ($q) use ($startDate, $endDate) {
            $q->whereBetween('created_at', [$startDate, $endDate]);
        }])->withSum(['transactions' => function ($q) use ($startDate, $endDate) {
            $q->whereBetween('created_at', [$startDate, $endDate]);
        }], 'amount')->having('transactions_count', '>', 0)
            ->orderByDesc('transactions_sum_amount')
            ->limit(50)
            ->get();

        $currentTotalMerchants = Merchant::where('status', 'active')->count();
        $previousTotalMerchants = Merchant::where('status', 'active')
            ->where('created_at', '<=', $prevEndDate)->count();

        $rows = $currentMerchants->map(fn($m) => [
            $m->business_name,
            $m->transactions_count,
            number_format($m->transactions_sum_amount ?? 0, 2),
            $m->status,
        ])->toArray();

        return [
            'summary' => [
                'active_merchants' => [
                    'current' => $currentTotalMerchants,
                    'previous' => $previousTotalMerchants,
                    'change' => $this->percentageChange($currentTotalMerchants, $previousTotalMerchants),
                ],
                'top_merchant_volume' => [
                    'current' => $currentMerchants->first()->transactions_sum_amount ?? 0,
                    'previous' => 0,
                    'change' => 0,
                ],
            ],
            'rows' => $rows,
        ];
    }

    /**
     * Revenue report.
     */
    private function revenueReport(Carbon $startDate, Carbon $endDate, Carbon $prevStartDate, Carbon $prevEndDate): array
    {
        $currentRevenue = Transaction::whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'successful')
            ->sum('fee');
        $previousRevenue = Transaction::whereBetween('created_at', [$prevStartDate, $prevEndDate])
            ->where('status', 'successful')
            ->sum('fee');

        $currentVolume = Transaction::whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'successful')
            ->sum('amount');
        $previousVolume = Transaction::whereBetween('created_at', [$prevStartDate, $prevEndDate])
            ->where('status', 'successful')
            ->sum('amount');

        $rows = Transaction::whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'successful')
            ->selectRaw('DATE(created_at) as date, SUM(fee) as revenue, SUM(amount) as volume, COUNT(*) as transactions')
            ->groupByRaw('DATE(created_at)')
            ->orderBy('date')
            ->get()
            ->map(fn($row) => [$row->date, number_format($row->revenue, 2), number_format($row->volume, 2), $row->transactions])
            ->toArray();

        return [
            'summary' => [
                'total_revenue' => [
                    'current' => $currentRevenue,
                    'previous' => $previousRevenue,
                    'change' => $this->percentageChange($currentRevenue, $previousRevenue),
                ],
                'total_volume' => [
                    'current' => $currentVolume,
                    'previous' => $previousVolume,
                    'change' => $this->percentageChange($currentVolume, $previousVolume),
                ],
            ],
            'rows' => $rows,
        ];
    }

    /**
     * Provider performance report.
     */
    private function providerPerformanceReport(Carbon $startDate, Carbon $endDate, Carbon $prevStartDate, Carbon $prevEndDate): array
    {
        $providers = Transaction::whereBetween('created_at', [$startDate, $endDate])
            ->whereNotNull('provider_name')
            ->selectRaw('provider_name, COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status = 'successful' THEN 1 ELSE 0 END) as successful")
            ->selectRaw("SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed")
            ->selectRaw('SUM(amount) as volume')
            ->groupBy('provider_name')
            ->orderByDesc('total')
            ->get();

        $currentTotal = Transaction::whereBetween('created_at', [$startDate, $endDate])->count();
        $previousTotal = Transaction::whereBetween('created_at', [$prevStartDate, $prevEndDate])->count();

        $rows = $providers->map(fn($p) => [
            $p->provider_name,
            $p->total,
            $p->successful,
            $p->failed,
            $p->total > 0 ? round(($p->successful / $p->total) * 100, 2) . '%' : '0%',
            number_format($p->volume, 2),
        ])->toArray();

        return [
            'summary' => [
                'total_transactions' => [
                    'current' => $currentTotal,
                    'previous' => $previousTotal,
                    'change' => $this->percentageChange($currentTotal, $previousTotal),
                ],
            ],
            'rows' => $rows,
        ];
    }

    /**
     * Withdrawal summary report.
     */
    private function withdrawalSummaryReport(Carbon $startDate, Carbon $endDate, Carbon $prevStartDate, Carbon $prevEndDate): array
    {
        $currentTotal = Withdrawal::whereBetween('created_at', [$startDate, $endDate])->sum('amount');
        $previousTotal = Withdrawal::whereBetween('created_at', [$prevStartDate, $prevEndDate])->sum('amount');
        $currentCount = Withdrawal::whereBetween('created_at', [$startDate, $endDate])->count();
        $previousCount = Withdrawal::whereBetween('created_at', [$prevStartDate, $prevEndDate])->count();
        $currentApproved = Withdrawal::whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'successful')->sum('amount');
        $previousApproved = Withdrawal::whereBetween('created_at', [$prevStartDate, $prevEndDate])
            ->where('status', 'successful')->sum('amount');

        $rows = Withdrawal::whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('DATE(created_at) as date, COUNT(*) as total, SUM(amount) as volume')
            ->selectRaw("SUM(CASE WHEN status = 'successful' THEN amount ELSE 0 END) as approved_amount")
            ->selectRaw("SUM(CASE WHEN status = 'rejected' THEN amount ELSE 0 END) as rejected_amount")
            ->groupByRaw('DATE(created_at)')
            ->orderBy('date')
            ->get()
            ->map(fn($row) => [$row->date, $row->total, number_format($row->volume, 2), number_format($row->approved_amount, 2), number_format($row->rejected_amount, 2)])
            ->toArray();

        return [
            'summary' => [
                'total_amount' => [
                    'current' => $currentTotal,
                    'previous' => $previousTotal,
                    'change' => $this->percentageChange($currentTotal, $previousTotal),
                ],
                'total_count' => [
                    'current' => $currentCount,
                    'previous' => $previousCount,
                    'change' => $this->percentageChange($currentCount, $previousCount),
                ],
                'approved_amount' => [
                    'current' => $currentApproved,
                    'previous' => $previousApproved,
                    'change' => $this->percentageChange($currentApproved, $previousApproved),
                ],
            ],
            'rows' => $rows,
        ];
    }

    /**
     * Calculate percentage change between current and previous period.
     */
    private function percentageChange(float $current, float $previous): float
    {
        if ($previous == 0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / $previous) * 100, 2);
    }

    /**
     * Get CSV headers based on report type.
     */
    private function getCsvHeaders(string $type): array
    {
        return match ($type) {
            'transaction_summary' => ['Date', 'Total', 'Volume', 'Successful', 'Failed'],
            'merchant_performance' => ['Merchant', 'Transactions', 'Volume', 'Status'],
            'revenue_report' => ['Date', 'Revenue', 'Volume', 'Transactions'],
            'provider_performance' => ['Provider', 'Total', 'Successful', 'Failed', 'Success Rate', 'Volume'],
            'withdrawal_summary' => ['Date', 'Total', 'Volume', 'Approved Amount', 'Rejected Amount'],
            default => ['Date', 'Total', 'Volume', 'Successful', 'Failed'],
        };
    }
}
