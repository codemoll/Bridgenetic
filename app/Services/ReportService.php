<?php

namespace App\Services;

use App\Models\Merchant;
use App\Models\Transaction;
use App\Models\Withdrawal;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * Get revenue summary for a merchant over a given period.
     *
     * Returns total_deposits, total_fees, net_revenue, and total_withdrawals.
     * Only includes successful transactions and completed/approved withdrawals.
     *
     * @param Merchant $merchant
     * @param int $days Number of days to look back. 0 means all time.
     * @return array
     */
    public function getRevenueSummary(Merchant $merchant, int $days): array
    {
        $transactionQuery = Transaction::where('merchant_id', $merchant->id)
            ->where('status', 'successful')
            ->where('type', 'deposit');

        $withdrawalQuery = Withdrawal::where('merchant_id', $merchant->id)
            ->whereIn('status', ['completed', 'approved']);

        if ($days > 0) {
            $startDate = Carbon::now()->subDays($days);
            $transactionQuery->where('created_at', '>=', $startDate);
            $withdrawalQuery->where('created_at', '>=', $startDate);
        }

        $totalDeposits = (float) $transactionQuery->sum('amount');

        // Fees from all successful transactions (not just deposits)
        $feeQuery = Transaction::where('merchant_id', $merchant->id)
            ->where('status', 'successful');

        if ($days > 0) {
            $feeQuery->where('created_at', '>=', Carbon::now()->subDays($days));
        }

        $totalFees = (float) $feeQuery->sum('fee');
        $totalWithdrawals = (float) $withdrawalQuery->sum('amount');
        $netRevenue = $totalDeposits - $totalFees;

        return [
            'total_deposits' => $totalDeposits,
            'total_fees' => $totalFees,
            'net_revenue' => $netRevenue,
            'total_withdrawals' => $totalWithdrawals,
        ];
    }

    /**
     * Get daily deposit totals for a merchant over a given period.
     *
     * Returns a collection of ['date' => 'Y-m-d', 'total' => sum] for each day,
     * filling in zero for days with no deposits.
     *
     * @param Merchant $merchant
     * @param int $days Number of days to look back. 0 means all time.
     * @return Collection
     */
    public function getDailyDeposits(Merchant $merchant, int $days): Collection
    {
        if ($days === 0) {
            // For all time, find the earliest transaction date
            $earliest = Transaction::where('merchant_id', $merchant->id)
                ->where('status', 'successful')
                ->where('type', 'deposit')
                ->min('created_at');

            $startDate = $earliest ? Carbon::parse($earliest)->startOfDay() : Carbon::now()->subDays(30)->startOfDay();
        } else {
            $startDate = Carbon::now()->subDays($days)->startOfDay();
        }

        $endDate = Carbon::now()->endOfDay();

        // Query daily totals from the database
        $dailyTotals = Transaction::where('merchant_id', $merchant->id)
            ->where('status', 'successful')
            ->where('type', 'deposit')
            ->where('created_at', '>=', $startDate)
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('SUM(amount) as total'))
            ->groupBy(DB::raw('DATE(created_at)'))
            ->pluck('total', 'date')
            ->toArray();

        // Fill in all days in the period, including days with zero deposits
        $period = CarbonPeriod::create($startDate, $endDate);
        $result = collect();

        foreach ($period as $date) {
            $dateStr = $date->format('Y-m-d');
            $result->push([
                'date' => $dateStr,
                'total' => (float) ($dailyTotals[$dateStr] ?? 0),
            ]);
        }

        return $result;
    }

    /**
     * Get transaction breakdown by provider for a merchant.
     *
     * Returns array of ['provider' => name, 'count' => int, 'total_amount' => float]
     * from successful deposit transactions.
     *
     * @param Merchant $merchant
     * @param int $days Number of days to look back. 0 means all time.
     * @return array
     */
    public function getProviderBreakdown(Merchant $merchant, int $days): array
    {
        $query = Transaction::where('merchant_id', $merchant->id)
            ->where('status', 'successful')
            ->where('type', 'deposit');

        if ($days > 0) {
            $query->where('created_at', '>=', Carbon::now()->subDays($days));
        }

        $breakdown = $query->select(
                'provider_name',
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(amount) as total_amount')
            )
            ->groupBy('provider_name')
            ->get();

        return $breakdown->map(function ($item) {
            return [
                'provider' => $item->provider_name,
                'count' => (int) $item->count,
                'total_amount' => (float) $item->total_amount,
            ];
        })->toArray();
    }

    /**
     * Get top customers by total successful deposit amount.
     *
     * Joins with customers table and returns customer_name, total_deposits, transaction_count.
     *
     * @param Merchant $merchant
     * @param int $days Number of days to look back. 0 means all time.
     * @param int $limit Maximum number of customers to return.
     * @return Collection
     */
    public function getTopCustomers(Merchant $merchant, int $days, int $limit = 10): Collection
    {
        $query = Transaction::where('transactions.merchant_id', $merchant->id)
            ->where('transactions.status', 'successful')
            ->where('transactions.type', 'deposit')
            ->whereNotNull('transactions.customer_id')
            ->join('customers', 'transactions.customer_id', '=', 'customers.id');

        if ($days > 0) {
            $query->where('transactions.created_at', '>=', Carbon::now()->subDays($days));
        }

        return $query->select(
                'customers.customer_name',
                DB::raw('SUM(transactions.amount) as total_deposits'),
                DB::raw('COUNT(transactions.id) as transaction_count')
            )
            ->groupBy('customers.id', 'customers.customer_name')
            ->orderByDesc('total_deposits')
            ->limit($limit)
            ->get();
    }

    /**
     * Get monthly comparison of deposits, withdrawals, fees, and net.
     *
     * Returns collection of ['month' => 'Y-m', 'deposits' => sum, 'withdrawals' => sum,
     * 'fees' => sum, 'net' => deposits - withdrawals - fees] for each month in the period.
     *
     * @param Merchant $merchant
     * @param int $days Number of days to look back. 0 means all time.
     * @return Collection
     */
    public function getMonthlyComparison(Merchant $merchant, int $days): Collection
    {
        if ($days === 0) {
            $earliest = Transaction::where('merchant_id', $merchant->id)->min('created_at');
            $startDate = $earliest ? Carbon::parse($earliest)->startOfMonth() : Carbon::now()->subMonths(12)->startOfMonth();
        } else {
            $startDate = Carbon::now()->subDays($days)->startOfMonth();
        }

        $endDate = Carbon::now()->endOfMonth();

        // Monthly deposits from successful deposit transactions
        $depositsQuery = Transaction::where('merchant_id', $merchant->id)
            ->where('status', 'successful')
            ->where('type', 'deposit')
            ->where('created_at', '>=', $startDate)
            ->select(
                DB::raw("DATE_FORMAT(created_at, '%Y-%m') as month"),
                DB::raw('SUM(amount) as total')
            )
            ->groupBy(DB::raw("DATE_FORMAT(created_at, '%Y-%m')"))
            ->pluck('total', 'month')
            ->toArray();

        // Monthly fees from all successful transactions
        $feesQuery = Transaction::where('merchant_id', $merchant->id)
            ->where('status', 'successful')
            ->where('created_at', '>=', $startDate)
            ->select(
                DB::raw("DATE_FORMAT(created_at, '%Y-%m') as month"),
                DB::raw('SUM(fee) as total')
            )
            ->groupBy(DB::raw("DATE_FORMAT(created_at, '%Y-%m')"))
            ->pluck('total', 'month')
            ->toArray();

        // Monthly withdrawals from completed/approved withdrawals
        $withdrawalsQuery = Withdrawal::where('merchant_id', $merchant->id)
            ->whereIn('status', ['completed', 'approved'])
            ->where('created_at', '>=', $startDate)
            ->select(
                DB::raw("DATE_FORMAT(created_at, '%Y-%m') as month"),
                DB::raw('SUM(amount) as total')
            )
            ->groupBy(DB::raw("DATE_FORMAT(created_at, '%Y-%m')"))
            ->pluck('total', 'month')
            ->toArray();

        // Build result for each month in the period
        $result = collect();
        $current = $startDate->copy()->startOfMonth();

        while ($current->lte($endDate)) {
            $monthStr = $current->format('Y-m');
            $deposits = (float) ($depositsQuery[$monthStr] ?? 0);
            $withdrawals = (float) ($withdrawalsQuery[$monthStr] ?? 0);
            $fees = (float) ($feesQuery[$monthStr] ?? 0);

            $result->push([
                'month' => $monthStr,
                'deposits' => $deposits,
                'withdrawals' => $withdrawals,
                'fees' => $fees,
                'net' => $deposits - $withdrawals - $fees,
            ]);

            $current->addMonth();
        }

        return $result;
    }
}
