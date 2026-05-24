<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Merchant;
use App\Models\MerchantKyc;
use App\Services\NotificationService;
use App\Traits\Auditable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class KycController extends Controller
{
    use Auditable;

    /**
     * Display a filterable list of KYC submissions.
     * Filterable by status tabs: submitted, approved, rejected.
     */
    public function index(Request $request)
    {
        $status = $request->query('status', 'submitted');

        if (!in_array($status, ['submitted', 'approved', 'rejected', 'pending'])) {
            $status = 'submitted';
        }

        // Stats
        $stats = [
            'submitted' => Merchant::where('kyc_status', 'submitted')->whereHas('kyc')->count(),
            'approved' => Merchant::where('kyc_status', 'approved')->count(),
            'rejected' => Merchant::where('kyc_status', 'rejected')->count(),
            'pending' => Merchant::where('kyc_status', 'pending')->count(),
        ];

        if ($status === 'pending') {
            // Not submitted: merchants with kyc_status = 'pending' (never submitted KYC)
            $query = Merchant::where('kyc_status', 'pending')->doesntHave('kyc');
        } else {
            $query = Merchant::where('kyc_status', $status)->with('kyc');

            // Only require KYC record for "submitted" tab (pending review needs documents)
            if ($status === 'submitted') {
                $query->whereHas('kyc');
            }
        }

        $merchants = $query->latest()->paginate(15);

        return view('admin.kyc.index', compact('merchants', 'status', 'stats'));
    }

    /**
     * Show KYC submission details with document preview URLs.
     */
    public function show(Merchant $merchant)
    {
        $merchant->load('kyc');

        $kyc = $merchant->kyc;

        // Build document preview URLs for all uploaded documents
        $documents = [];

        if ($kyc) {
            $documentFields = [
                'government_id_path' => 'Government ID',
                'proof_of_address_path' => 'Proof of Address',
                'passport_photo_path' => 'Passport Photo',
                'cac_certificate_path' => 'CAC Certificate',
                'director_id_path' => 'Director ID',
                'business_address_proof_path' => 'Business Address Proof',
                'utility_bill_path' => 'Utility Bill',
            ];

            foreach ($documentFields as $field => $label) {
                if ($kyc->{$field}) {
                    $documents[] = [
                        'label' => $label,
                        'field' => $field,
                        'url' => Storage::disk('public')->url($kyc->{$field}),
                        'exists' => Storage::disk('public')->exists($kyc->{$field}),
                    ];
                }
            }
        }

        return view('admin.kyc.show', compact('merchant', 'documents'));
    }

    /**
     * Approve a merchant's KYC submission.
     * Updates kyc_status to 'approved' and status to 'active'.
     */
    public function approve(Merchant $merchant)
    {
        if ($merchant->kyc_status !== 'submitted') {
            return back()->with('error', 'Merchant KYC is not in submitted state.');
        }

        $merchant->update([
            'kyc_status' => 'approved',
            'status' => 'active',
        ]);

        $merchant->kyc?->update(['reviewed_at' => now()]);

        self::logAudit('kyc_approved', $merchant);

        // Send KYC approved email to merchant
        NotificationService::emailMerchant($merchant, 'kyc-approved');

        // Create in-app notification
        NotificationService::notifyMerchantKycStatus($merchant, 'approved');

        return redirect()->back()->with('success', 'KYC has been approved successfully.');
    }

    /**
     * Reject a merchant's KYC submission.
     * Requires a rejection reason.
     */
    public function reject(Request $request, Merchant $merchant)
    {
        $request->validate([
            'reason' => 'required|string|max:1000',
        ]);

        if ($merchant->kyc_status !== 'submitted') {
            return back()->with('error', 'Merchant KYC is not in submitted state.');
        }

        $merchant->update([
            'kyc_status' => 'rejected',
        ]);

        $merchant->kyc?->update([
            'rejection_reason' => $request->reason,
            'reviewed_at' => now(),
        ]);

        self::logAudit('kyc_rejected', $merchant, null, ['reason' => $request->reason]);

        // Send KYC rejected email to merchant
        NotificationService::emailMerchant($merchant, 'kyc-rejected', [
            'rejection_reason' => $request->reason,
        ]);

        // Create in-app notification
        NotificationService::notifyMerchantKycStatus($merchant, 'rejected', $request->reason);

        return redirect()->back()->with('success', 'KYC has been rejected.');
    }
}
