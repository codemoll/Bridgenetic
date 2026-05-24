<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Merchant;
use App\Traits\Auditable;
use Illuminate\Http\Request;

class MerchantController extends Controller
{
    use Auditable;

    /**
     * Display a paginated, searchable, filterable list of merchants.
     */
    public function index(Request $request)
    {
        $query = Merchant::withCount('transactions')
            ->when($request->search, function ($q, $search) {
                $q->where(function ($q) use ($search) {
                    $q->where('business_name', 'like', "%{$search}%")
                      ->orWhere('business_email', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($request->status, fn($q, $status) => $q->where('status', $status))
            ->when($request->kyc_status, fn($q, $kycStatus) => $q->where('kyc_status', $kycStatus));

        // Summary stats (before pagination)
        $stats = [
            'total' => Merchant::count(),
            'active' => Merchant::where('status', 'active')->count(),
            'pending_kyc' => Merchant::where('kyc_status', 'submitted')->count(),
            'total_balance' => Merchant::sum('available_balance'),
        ];

        $merchants = $query->latest()->paginate(15)->withQueryString();

        return view('admin.merchants.index', compact('merchants', 'stats'));
    }

    /**
     * Display merchant detail page with loaded relationships and computed stats.
     */
    public function show(Merchant $merchant)
    {
        $merchant->load(['transactions' => function ($q) {
            $q->latest()->take(20);
        }, 'withdrawals' => function ($q) {
            $q->latest()->take(20);
        }, 'apiKeys', 'kyc', 'customers', 'virtualAccounts']);

        $stats = [
            'total_volume' => $merchant->transactions()->where('status', 'successful')->sum('amount'),
            'transaction_count' => $merchant->transactions()->count(),
            'success_rate' => $merchant->transactions()->count() > 0
                ? round(($merchant->transactions()->where('status', 'successful')->count() / $merchant->transactions()->count()) * 100, 1)
                : 0,
            'avg_transaction' => $merchant->transactions()->where('status', 'successful')->avg('amount') ?? 0,
            'total_customers' => $merchant->customers()->count(),
            'total_virtual_accounts' => $merchant->virtualAccounts()->count(),
            'pending_withdrawals' => $merchant->withdrawals()->where('status', 'pending')->count(),
            'total_withdrawn' => $merchant->withdrawals()->where('status', 'successful')->sum('amount'),
        ];

        return view('admin.merchants.show', compact('merchant', 'stats'));
    }

    /**
     * Update merchant status and log to audit.
     */
    public function updateStatus(Request $request, Merchant $merchant)
    {
        $request->validate([
            'status' => 'required|in:active,inactive,suspended,frozen',
        ]);

        $oldStatus = $merchant->status;
        $merchant->update(['status' => $request->status]);

        self::logAudit('status_change', $merchant, ['status' => $oldStatus], ['status' => $request->status]);

        // Send merchant-approved email when admin activates a merchant
        if ($request->status === 'active' && $oldStatus !== 'active') {
            try {
                \App\Jobs\SendEmailNotification::dispatch(
                    $merchant->business_email,
                    'merchant-approved',
                    [
                        'merchant_name' => $merchant->business_name,
                        'business_name' => $merchant->business_name,
                        'dashboard_url' => url('/merchant/dashboard'),
                    ],
                    $merchant->business_name
                );
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Failed to dispatch merchant-approved email', [
                    'merchant_id' => $merchant->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return redirect()->back()->with('success', 'Merchant status updated successfully.');
    }

    /**
     * Update merchant KYC status (approve/reject/reset to pending).
     */
    public function updateKycStatus(Request $request, Merchant $merchant)
    {
        $request->validate([
            'kyc_status' => 'required|in:pending,submitted,approved,rejected',
            'reason' => 'nullable|string|max:1000',
        ]);

        $oldKycStatus = $merchant->kyc_status;
        $newKycStatus = $request->kyc_status;

        $merchant->update(['kyc_status' => $newKycStatus]);

        // If rejecting, store the reason
        if ($newKycStatus === 'rejected' && $request->reason && $merchant->kyc) {
            $merchant->kyc->update([
                'rejection_reason' => $request->reason,
                'reviewed_at' => now(),
            ]);
        }

        // If approving, also activate the merchant and clear rejection reason
        if ($newKycStatus === 'approved') {
            $merchant->update(['status' => 'active']);
            if ($merchant->kyc) {
                $merchant->kyc->update([
                    'rejection_reason' => null,
                    'reviewed_at' => now(),
                ]);
            }

            // Send KYC approved email
            try {
                \App\Services\NotificationService::emailMerchant($merchant, 'kyc-approved');
                \App\Services\NotificationService::notifyMerchantKycStatus($merchant, 'approved');
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Failed to send KYC approved notification', ['error' => $e->getMessage()]);
            }
        }

        // If resetting to pending, deactivate the merchant
        if ($newKycStatus === 'pending' && $oldKycStatus === 'approved') {
            $merchant->update(['status' => 'inactive']);
        }

        // If rejecting, send rejection email
        if ($newKycStatus === 'rejected') {
            try {
                \App\Services\NotificationService::emailMerchant($merchant, 'kyc-rejected', [
                    'rejection_reason' => $request->reason ?? 'Your KYC has been revoked. Please contact support.',
                ]);
                \App\Services\NotificationService::notifyMerchantKycStatus($merchant, 'rejected', $request->reason);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Failed to send KYC rejected notification', ['error' => $e->getMessage()]);
            }
        }

        self::logAudit('kyc_status_change', $merchant, ['kyc_status' => $oldKycStatus], ['kyc_status' => $newKycStatus, 'reason' => $request->reason]);

        return redirect()->back()->with('success', "Merchant KYC status changed from '{$oldKycStatus}' to '{$newKycStatus}'.");
    }
}
