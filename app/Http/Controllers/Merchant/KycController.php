<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\MerchantKyc;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class KycController extends Controller
{
    /**
     * Show the KYC submission form.
     */
    public function create()
    {
        $merchant = Auth::guard('merchant')->user();
        $merchant->load('kyc');

        $businessType = $merchant->business_type;

        return view('merchant.kyc.create', compact('merchant', 'businessType'));
    }

    /**
     * Validate and store KYC submission.
     */
    public function store(Request $request)
    {
        $merchant = Auth::guard('merchant')->user();

        // Only allow submission if kyc_status is 'pending' or 'rejected'
        if (!in_array($merchant->kyc_status, ['pending', 'rejected'])) {
            return back()->with('error', 'KYC documents have already been submitted.');
        }

        $businessType = $merchant->business_type;

        // Validate based on business_type
        if ($businessType === 'individual') {
            $validated = $request->validate([
                'first_name' => 'required|string|max:100',
                'last_name' => 'required|string|max:100',
                'bvn' => 'required|digits:11',
                'date_of_birth' => 'required|date|before:today',
                'website' => 'required|url|max:500',
                'business_description' => 'required|string|min:10|max:1000',
                'nin' => 'required|digits:11',
                'government_id' => 'required|file|mimes:jpeg,jpg,png,pdf,doc,docx|max:5120',
                'proof_of_address' => 'required|file|mimes:jpeg,jpg,png,pdf,doc,docx|max:5120',
                'passport_photo' => 'required|file|mimes:jpeg,jpg,png,pdf,doc,docx|max:5120',
                'bank_name' => 'required|string|max:255',
                'bank_account_number' => 'required|digits:10',
                'bank_account_name' => 'required|string|max:255',
            ]);
        } else {
            $validated = $request->validate([
                'first_name' => 'required|string|max:100',
                'last_name' => 'required|string|max:100',
                'bvn' => 'required|digits:11',
                'date_of_birth' => 'required|date|before:today',
                'website' => 'required|url|max:500',
                'business_description' => 'required|string|min:10|max:1000',
                'cac_registration_number' => 'required|alpha_num',
                'cac_certificate' => 'required|file|mimes:jpeg,jpg,png,pdf,doc,docx|max:5120',
                'business_tin' => 'required|alpha_num',
                'director_id' => 'required|file|mimes:jpeg,jpg,png,pdf,doc,docx|max:5120',
                'business_address_proof' => 'required|file|mimes:jpeg,jpg,png,pdf,doc,docx|max:5120',
                'utility_bill' => 'required|file|mimes:jpeg,jpg,png,pdf,doc,docx|max:5120',
                'bank_name' => 'required|string|max:255',
                'bank_account_number' => 'required|digits:10',
                'bank_account_name' => 'required|string|max:255',
            ]);
        }

        // Upload files and build KYC data
        $kycData = [
            'merchant_id' => $merchant->id,
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'business_type' => $businessType,
            'bvn' => $validated['bvn'],
            'date_of_birth' => $validated['date_of_birth'],
            'website' => $validated['website'],
            'business_description' => $validated['business_description'],
            'bank_name' => $validated['bank_name'],
            'bank_account_number' => $validated['bank_account_number'],
            'bank_account_name' => $validated['bank_account_name'],
        ];

        if ($businessType === 'individual') {
            $kycData['nin'] = $validated['nin'];
            $kycData['government_id_path'] = $request->file('government_id')->store('kyc/' . $merchant->id, 'public');
            $kycData['proof_of_address_path'] = $request->file('proof_of_address')->store('kyc/' . $merchant->id, 'public');
            $kycData['passport_photo_path'] = $request->file('passport_photo')->store('kyc/' . $merchant->id, 'public');
        } else {
            $kycData['cac_registration_number'] = $validated['cac_registration_number'];
            $kycData['business_tin'] = $validated['business_tin'];
            $kycData['cac_certificate_path'] = $request->file('cac_certificate')->store('kyc/' . $merchant->id, 'public');
            $kycData['director_id_path'] = $request->file('director_id')->store('kyc/' . $merchant->id, 'public');
            $kycData['business_address_proof_path'] = $request->file('business_address_proof')->store('kyc/' . $merchant->id, 'public');
            $kycData['utility_bill_path'] = $request->file('utility_bill')->store('kyc/' . $merchant->id, 'public');
        }

        $kycData['submitted_at'] = now();

        // Create or update the KYC record (handles resubmission)
        MerchantKyc::updateOrCreate(
            ['merchant_id' => $merchant->id],
            $kycData
        );

        // Update merchant kyc_status and business info
        $merchant->update([
            'kyc_status' => 'submitted',
            'website' => $validated['website'],
            'business_description' => $validated['business_description'],
        ]);

        // Notify admins of KYC submission
        \App\Services\NotificationService::notifyKycSubmission($merchant);

        return redirect()->route('merchant.kyc.create')
            ->with('success', 'KYC documents submitted successfully! Your application is now under review. We will notify you once approved.');
    }
}
