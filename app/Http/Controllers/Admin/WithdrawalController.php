<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Withdrawal;
use App\Services\NotificationService;
use App\Traits\Auditable;
use Carbon\Carbon;
use Illuminate\Http\Request;

class WithdrawalController extends Controller
{
    use Auditable;

    /**
     * Display a paginated list of withdrawals with filters and summary stats.
     */
    public function index(Request $request)
    {
        $query = Withdrawal::with('merchant')
            ->when($request->search, function ($q, $search) {
                $q->where(function ($q) use ($search) {
                    $q->where('reference', 'like', "%{$search}%")
                      ->orWhere('account_number', 'like', "%{$search}%")
                      ->orWhere('account_name', 'like', "%{$search}%")
                      ->orWhereHas('merchant', function ($mq) use ($search) {
                          $mq->where('business_name', 'like', "%{$search}%");
                      });
                });
            })
            ->when($request->status, fn($q, $status) => $q->where('status', $status))
            ->when($request->start_date, fn($q, $date) => $q->where('created_at', '>=', Carbon::parse($date)->startOfDay()))
            ->when($request->end_date, fn($q, $date) => $q->where('created_at', '<=', Carbon::parse($date)->endOfDay()));

        $withdrawals = $query->latest()->paginate(15)->withQueryString();

        $summaryStats = [
            'totalPendingAmount' => Withdrawal::whereIn('status', ['pending', 'approved', 'processing'])->sum('amount'),
            'pendingCount' => Withdrawal::whereIn('status', ['pending', 'approved', 'processing'])->count(),
            'approvedTodayAmount' => Withdrawal::whereIn('status', ['completed', 'successful', 'approved', 'processing'])
                ->where('created_at', '>=', Carbon::now()->subHours(24))->sum('amount'),
            'rejectedTodayAmount' => Withdrawal::whereIn('status', ['rejected', 'failed'])
                ->where('created_at', '>=', Carbon::now()->subHours(24))->sum('amount'),
            'totalCount' => Withdrawal::count(),
            'completedTotal' => Withdrawal::whereIn('status', ['completed', 'successful'])->sum('amount'),
        ];

        return view('admin.withdrawals.index', compact('withdrawals', 'summaryStats'));
    }

    /**
     * Approve a pending withdrawal request.
     */
    public function approve(Withdrawal $withdrawal)
    {
        if ($withdrawal->status !== 'pending') {
            return back()->with('error', 'Only pending withdrawals can be approved.');
        }

        // Use WithdrawalService if approve method exists, otherwise update directly
        if (class_exists(\App\Services\WithdrawalService::class)
            && method_exists(\App\Services\WithdrawalService::class, 'approve')
        ) {
            app(\App\Services\WithdrawalService::class)->approve($withdrawal);
        } else {
            $withdrawal->update([
                'status' => 'processing',
                'processed_at' => now(),
            ]);
        }

        self::logAudit('withdrawal_approved', $withdrawal, ['status' => 'pending'], ['status' => $withdrawal->fresh()->status]);

        // Send withdrawal approved email to merchant
        if ($withdrawal->merchant) {
            NotificationService::emailMerchant($withdrawal->merchant, 'withdrawal-approved', [
                'amount' => number_format($withdrawal->amount, 2),
                'bank_name' => $withdrawal->bank_name ?? 'N/A',
                'account_number' => $withdrawal->account_number ?? 'N/A',
                'reference' => $withdrawal->reference ?? 'N/A',
            ]);

            // Create in-app notification
            NotificationService::notifyMerchantWithdrawalStatus(
                $withdrawal->merchant, 'approved', $withdrawal->amount, $withdrawal->reference ?? ''
            );
        }

        return back()->with('success', 'Withdrawal approved successfully.');
    }

    /**
     * Reject a pending withdrawal request with a reason.
     */
    public function reject(Request $request, Withdrawal $withdrawal)
    {
        $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        if ($withdrawal->status !== 'pending') {
            return back()->with('error', 'Only pending withdrawals can be rejected.');
        }

        $withdrawal->update([
            'status' => 'rejected',
            'rejection_reason' => $request->reason,
        ]);

        self::logAudit('withdrawal_rejected', $withdrawal, ['status' => 'pending'], ['status' => 'rejected', 'reason' => $request->reason]);

        // Send withdrawal rejected email to merchant
        if ($withdrawal->merchant) {
            NotificationService::emailMerchant($withdrawal->merchant, 'withdrawal-rejected', [
                'amount' => number_format($withdrawal->amount, 2),
                'reason' => $request->reason,
                'reference' => $withdrawal->reference ?? 'N/A',
            ]);

            // Create in-app notification
            NotificationService::notifyMerchantWithdrawalStatus(
                $withdrawal->merchant, 'rejected', $withdrawal->amount, $withdrawal->reference ?? ''
            );
        }

        return back()->with('success', 'Withdrawal rejected successfully.');
    }
}
