<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReconciliationLog;
use App\Models\Transaction;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    /**
     * Display a paginated, searchable, filterable list of transactions with summary stats.
     */
    public function index(Request $request)
    {
        $query = Transaction::with(['merchant', 'customer']);

        // Search by reference, merchant name, or customer name
        $query->when($request->search, function ($q, $search) {
            $q->where(function ($q) use ($search) {
                $q->where('transaction_reference', 'like', "%{$search}%")
                    ->orWhereHas('merchant', function ($q) use ($search) {
                        $q->where('business_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('customer', function ($q) use ($search) {
                        $q->where('customer_name', 'like', "%{$search}%");
                    });
            });
        });

        // Filter by status
        $query->when($request->status, fn($q, $status) => $q->where('status', $status));

        // Filter by type
        $query->when($request->type, fn($q, $type) => $q->where('type', $type));

        // Filter by provider
        $query->when($request->provider_name, fn($q, $provider) => $q->where('provider_name', $provider));

        // Filter by date range
        $query->when($request->start_date, fn($q, $date) => $q->whereDate('created_at', '>=', $date));
        $query->when($request->end_date, fn($q, $date) => $q->whereDate('created_at', '<=', $date));

        // Compute summary stats based on the same filters (before pagination)
        $statsQuery = clone $query;
        $summary = [
            'total_volume' => (clone $statsQuery)->sum('amount'),
            'total_count' => (clone $statsQuery)->count(),
            'success_rate' => $this->calculateSuccessRate($statsQuery),
            'total_fees' => (clone $statsQuery)->sum('fee'),
        ];

        // Paginate results
        $transactions = $query->latest()->paginate(15)->withQueryString();

        // Get distinct providers for filter dropdown
        $providers = Transaction::distinct()->whereNotNull('provider_name')->pluck('provider_name');

        return view('admin.transactions.index', compact('transactions', 'summary', 'providers'));
    }

    /**
     * Display the details of a single transaction.
     */
    public function show(Transaction $transaction)
    {
        $transaction->load(['merchant', 'customer', 'virtualAccount']);

        return view('admin.transactions.show', compact('transaction'));
    }

    /**
     * Generate a printable receipt for a transaction.
     */
    public function receipt(Transaction $transaction)
    {
        $transaction->load(['merchant', 'customer']);

        return view('admin.transactions.receipt', compact('transaction'));
    }

    /**
     * Calculate the success rate percentage for the given query.
     */
    private function calculateSuccessRate($query): float
    {
        $total = (clone $query)->count();

        if ($total === 0) {
            return 0;
        }

        $successful = (clone $query)->where('status', 'successful')->count();

        return round(($successful / $total) * 100, 2);
    }

    /**
     * List reconciliation logs with filtering.
     *
     * Supports filtering by type, status, and date range.
     * Returns paginated reconciliation logs with associated transaction info.
     */
    public function reconciliation(Request $request)
    {
        $query = ReconciliationLog::with('transaction');

        // Filter by type (missing, mismatch, duplicate, recovered)
        $query->when($request->type, fn($q, $type) => $q->where('type', $type));

        // Filter by status (pending, resolved, ignored)
        $query->when($request->status, fn($q, $status) => $q->where('status', $status));

        // Filter by date range
        $query->when($request->start_date, fn($q, $date) => $q->whereDate('created_at', '>=', $date));
        $query->when($request->end_date, fn($q, $date) => $q->whereDate('created_at', '<=', $date));

        // Search by provider reference
        $query->when($request->search, fn($q, $search) => $q->where('provider_reference', 'like', "%{$search}%"));

        // Compute summary stats
        $statsQuery = clone $query;
        $stats = [
            'total' => (clone $statsQuery)->count(),
            'pending' => (clone $statsQuery)->where('status', 'pending')->count(),
            'resolved' => (clone $statsQuery)->where('status', 'resolved')->count(),
            'ignored' => (clone $statsQuery)->where('status', 'ignored')->count(),
            'by_type' => [
                'missing' => ReconciliationLog::where('type', 'missing')->count(),
                'mismatch' => ReconciliationLog::where('type', 'mismatch')->count(),
                'duplicate' => ReconciliationLog::where('type', 'duplicate')->count(),
                'recovered' => ReconciliationLog::where('type', 'recovered')->count(),
            ],
        ];

        $logs = $query->latest('created_at')->paginate(15)->withQueryString();

        return response()->json([
            'success' => true,
            'data' => [
                'reconciliation_logs' => $logs,
                'stats' => $stats,
            ],
        ]);
    }
}
