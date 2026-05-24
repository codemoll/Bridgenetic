<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Services\ExportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function __construct(
        private ExportService $exportService
    ) {}

    /**
     * Export transactions as CSV with current filters applied.
     *
     * Filters: status, type, date_from, date_to, provider, search
     */
    public function exportTransactions(Request $request): StreamedResponse
    {
        $merchant = auth()->guard('merchant')->user();

        $query = $merchant->transactions()->with('customer', 'virtualAccount');

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('provider') && $request->provider !== 'all') {
            $query->where('provider_name', $request->provider);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('transaction_reference', 'like', "%{$search}%")
                    ->orWhere('payer_name', 'like', "%{$search}%")
                    ->orWhere('amount', 'like', "%{$search}%");
            });
        }

        $headers = [
            'Reference',
            'Type',
            'Amount',
            'Fee',
            'Net Amount',
            'Currency',
            'Status',
            'Payer Name',
            'Payer Bank',
            'Provider',
            'Customer',
            'Narration',
            'Date',
        ];

        $rows = $query->latest()->cursor()->map(function ($transaction) {
            return [
                $transaction->transaction_reference,
                $transaction->type,
                $transaction->amount,
                $transaction->fee,
                $transaction->net_amount,
                $transaction->currency,
                $transaction->status,
                $transaction->payer_name,
                $transaction->payer_bank,
                $transaction->provider_name,
                $transaction->customer?->customer_name ?? '',
                $transaction->narration,
                $transaction->created_at->format('Y-m-d H:i:s'),
            ];
        });

        $filename = 'transactions_' . now()->format('Y-m-d_His') . '.csv';

        return $this->exportService->streamCsv($filename, $headers, $rows);
    }

    /**
     * Export customers as CSV with current filters applied.
     *
     * Filters: search, date_from, date_to, has_accounts, has_transactions
     */
    public function exportCustomers(Request $request): StreamedResponse
    {
        $merchant = auth()->guard('merchant')->user();

        $query = $merchant->customers()->withCount('virtualAccounts', 'transactions');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_email', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->input('has_accounts') === 'yes') {
            $query->whereHas('virtualAccounts');
        }

        if ($request->input('has_transactions') === 'yes') {
            $query->whereHas('transactions');
        }

        $headers = [
            'Name',
            'Email',
            'Phone',
            'Date of Birth',
            'Address',
            'City',
            'Country',
            'Virtual Accounts',
            'Transactions',
            'Date Added',
        ];

        $rows = $query->latest()->cursor()->map(function ($customer) {
            return [
                $customer->customer_name,
                $customer->customer_email,
                $customer->customer_phone,
                $customer->date_of_birth?->format('Y-m-d') ?? '',
                $customer->address ?? '',
                $customer->city ?? '',
                $customer->country ?? '',
                $customer->virtual_accounts_count ?? 0,
                $customer->transactions_count ?? 0,
                $customer->created_at->format('Y-m-d H:i:s'),
            ];
        });

        $filename = 'customers_' . now()->format('Y-m-d_His') . '.csv';

        return $this->exportService->streamCsv($filename, $headers, $rows);
    }

    /**
     * Export withdrawals as CSV with current filters applied.
     *
     * Filters: status, date_from, date_to
     */
    public function exportWithdrawals(Request $request): StreamedResponse
    {
        $merchant = auth()->guard('merchant')->user();

        $query = $merchant->withdrawals();

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $headers = [
            'Reference',
            'Amount',
            'Fee',
            'Bank Name',
            'Account Name',
            'Account Number',
            'Status',
            'Rejection Reason',
            'Processed At',
            'Date',
        ];

        $rows = $query->latest()->cursor()->map(function ($withdrawal) {
            return [
                $withdrawal->reference,
                $withdrawal->amount,
                $withdrawal->fee,
                $withdrawal->bank_name,
                $withdrawal->account_name,
                $withdrawal->account_number,
                $withdrawal->status,
                $withdrawal->rejection_reason ?? '',
                $withdrawal->processed_at?->format('Y-m-d H:i:s') ?? '',
                $withdrawal->created_at->format('Y-m-d H:i:s'),
            ];
        });

        $filename = 'withdrawals_' . now()->format('Y-m-d_His') . '.csv';

        return $this->exportService->streamCsv($filename, $headers, $rows);
    }

    /**
     * Export wallet ledger entries as CSV with current filters applied.
     *
     * Filters: type, date_from, date_to, min_amount, search
     */
    public function exportWalletLedger(Request $request): StreamedResponse
    {
        $merchant = auth()->guard('merchant')->user();

        $query = $merchant->walletLedgers();

        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('min_amount')) {
            $query->where('amount', '>=', (float) $request->min_amount);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $headers = [
            'Type',
            'Amount',
            'Balance Before',
            'Balance After',
            'Reference',
            'Description',
            'Date',
        ];

        $rows = $query->latest()->cursor()->map(function ($entry) {
            return [
                $entry->type,
                $entry->amount,
                $entry->balance_before,
                $entry->balance_after,
                $entry->reference,
                $entry->description,
                $entry->created_at->format('Y-m-d H:i:s'),
            ];
        });

        $filename = 'wallet_ledger_' . now()->format('Y-m-d_His') . '.csv';

        return $this->exportService->streamCsv($filename, $headers, $rows);
    }

    /**
     * Download a PDF report for the selected period.
     *
     * Accepts: period (preset days) or date_from/date_to (custom range)
     * Generates a PDF with summary stats, provider breakdown, and top customers.
     */
    public function downloadReport(Request $request)
    {
        $merchant = auth()->guard('merchant')->user();

        // Determine date range from period preset or custom dates
        $period = $request->input('period', '30');

        if ($period === 'custom' && $request->filled('date_from') && $request->filled('date_to')) {
            $dateFrom = Carbon::parse($request->date_from)->startOfDay();
            $dateTo = Carbon::parse($request->date_to)->endOfDay();
            $periodLabel = $dateFrom->format('M d, Y') . ' - ' . $dateTo->format('M d, Y');
        } else {
            $days = (int) $period;
            $dateTo = Carbon::now()->endOfDay();
            $dateFrom = $days > 0 ? Carbon::now()->subDays($days)->startOfDay() : null;
            $periodLabel = $days > 0 ? "Last {$days} days" : 'All Time';
        }

        // Build base query
        $txnQuery = $merchant->transactions();
        if ($dateFrom) {
            $txnQuery->where('created_at', '>=', $dateFrom);
        }
        $txnQuery->where('created_at', '<=', $dateTo);

        // Summary stats
        $totalTransactions = (clone $txnQuery)->count();
        $successfulTransactions = (clone $txnQuery)->where('status', 'successful')->count();
        $totalRevenue = (float) (clone $txnQuery)->where('status', 'successful')->where('type', 'deposit')->sum('amount');
        $totalFees = (float) (clone $txnQuery)->where('status', 'successful')->sum('fee');
        $netRevenue = $totalRevenue - $totalFees;
        $successRate = $totalTransactions > 0 ? round(($successfulTransactions / $totalTransactions) * 100, 1) : 0;

        // Provider breakdown
        $providerBreakdown = (clone $txnQuery)
            ->where('status', 'successful')
            ->where('type', 'deposit')
            ->whereNotNull('provider_name')
            ->selectRaw('provider_name, SUM(amount) as total_amount, COUNT(*) as count')
            ->groupBy('provider_name')
            ->get();

        // Top customers
        $topCustomers = (clone $txnQuery)
            ->where('status', 'successful')
            ->where('type', 'deposit')
            ->whereNotNull('customer_id')
            ->join('customers', 'transactions.customer_id', '=', 'customers.id')
            ->selectRaw('customers.customer_name, SUM(transactions.amount) as total_deposits, COUNT(transactions.id) as transaction_count')
            ->groupBy('customers.id', 'customers.customer_name')
            ->orderByDesc('total_deposits')
            ->limit(10)
            ->get();

        $data = [
            'merchant' => $merchant,
            'periodLabel' => $periodLabel,
            'totalRevenue' => $totalRevenue,
            'totalFees' => $totalFees,
            'netRevenue' => $netRevenue,
            'successRate' => $successRate,
            'totalTransactions' => $totalTransactions,
            'providerBreakdown' => $providerBreakdown,
            'topCustomers' => $topCustomers,
            'generatedAt' => now()->format('Y-m-d H:i:s'),
        ];

        $filename = 'report_' . now()->format('Y-m-d_His') . '.pdf';

        return $this->exportService->generatePdf('merchant.reports-pdf', $data, $filename);
    }
}
