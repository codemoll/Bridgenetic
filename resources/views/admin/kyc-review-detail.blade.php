@extends('layouts.admin')
@section('title', 'KYC Review: ' . $merchant->business_name)

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.kyc-review') }}" class="text-indigo-600 hover:underline text-sm">
        <i class="fas fa-arrow-left mr-1"></i> Back to KYC Review List
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Merchant Information --}}
    <div class="bg-white rounded-xl border shadow-sm p-6">
        <h3 class="text-lg font-semibold mb-4">Merchant Information</h3>
        <div class="space-y-3 text-sm">
            <div><span class="text-gray-500">Business Name:</span> <span class="font-medium">{{ $merchant->business_name }}</span></div>
            <div><span class="text-gray-500">Email:</span> <span class="font-medium">{{ $merchant->business_email }}</span></div>
            <div><span class="text-gray-500">Phone:</span> <span class="font-medium">{{ $merchant->phone ?? 'N/A' }}</span></div>
            <div><span class="text-gray-500">Business Type:</span> <span class="font-medium">{{ $merchant->business_type ? ucfirst(str_replace('_', ' ', $merchant->business_type)) : 'N/A' }}</span></div>
            <div><span class="text-gray-500">Business Category:</span> <span class="font-medium">{{ $merchant->business_category ?? 'N/A' }}</span></div>
            <div><span class="text-gray-500">Address:</span> <span class="font-medium">{{ $merchant->business_address ?? 'N/A' }}</span></div>
            <div><span class="text-gray-500">City:</span> <span class="font-medium">{{ $merchant->city ?? 'N/A' }}</span></div>
            <div><span class="text-gray-500">State:</span> <span class="font-medium">{{ $merchant->state ?? 'N/A' }}</span></div>
            <div><span class="text-gray-500">Country:</span> <span class="font-medium">{{ $merchant->country ?? 'N/A' }}</span></div>
        </div>
    </div>

    {{-- KYC Identity & Bank Details --}}
    <div class="bg-white rounded-xl border shadow-sm p-6">
        <h3 class="text-lg font-semibold mb-4">KYC Data</h3>
        @if($merchant->kyc)
            <div class="space-y-3 text-sm">
                @if($merchant->business_type === 'individual')
                    <div><span class="text-gray-500">BVN:</span> <span class="font-medium font-mono">******* {{ substr($merchant->kyc->bvn ?? '', -4) ?: 'N/A' }}</span></div>
                    <div><span class="text-gray-500">NIN:</span> <span class="font-medium font-mono">******* {{ substr($merchant->kyc->nin ?? '', -4) ?: 'N/A' }}</span></div>
                @elseif($merchant->business_type === 'registered_business')
                    <div><span class="text-gray-500">CAC Number:</span> <span class="font-medium">{{ $merchant->kyc->cac_registration_number ?? 'N/A' }}</span></div>
                    <div><span class="text-gray-500">TIN:</span> <span class="font-medium">{{ $merchant->kyc->business_tin ?? 'N/A' }}</span></div>
                @endif

                <div class="pt-4 border-t mt-4">
                    <h4 class="font-semibold text-gray-700 mb-3">Settlement Bank Details</h4>
                    <div><span class="text-gray-500">Bank Name:</span> <span class="font-medium">{{ $merchant->kyc->bank_name ?? 'N/A' }}</span></div>
                    <div><span class="text-gray-500">Account Number:</span> <span class="font-medium font-mono">{{ $merchant->kyc->bank_account_number ?? 'N/A' }}</span></div>
                    <div><span class="text-gray-500">Account Name:</span> <span class="font-medium">{{ $merchant->kyc->bank_account_name ?? 'N/A' }}</span></div>
                </div>
            </div>
        @else
            <p class="text-sm text-gray-500">No KYC data submitted yet.</p>
        @endif
    </div>

    {{-- KYC History --}}
    <div class="bg-white rounded-xl border shadow-sm p-6">
        <h3 class="text-lg font-semibold mb-4">KYC History</h3>
        <div class="space-y-3 text-sm">
            <div>
                <span class="text-gray-500">Current Status:</span>
                <span class="ml-2 px-2 py-1 text-xs rounded-full
                    @if($merchant->kyc_status === 'approved') bg-green-100 text-green-700
                    @elseif($merchant->kyc_status === 'submitted') bg-blue-100 text-blue-700
                    @elseif($merchant->kyc_status === 'rejected') bg-red-100 text-red-700
                    @else bg-amber-100 text-amber-700
                    @endif">{{ ucfirst($merchant->kyc_status) }}</span>
            </div>
            <div><span class="text-gray-500">Submitted At:</span> <span class="font-medium">{{ $merchant->kyc && $merchant->kyc->submitted_at ? $merchant->kyc->submitted_at->format('M d, Y H:i') : 'N/A' }}</span></div>
            <div><span class="text-gray-500">Reviewed At:</span> <span class="font-medium">{{ $merchant->kyc && $merchant->kyc->reviewed_at ? $merchant->kyc->reviewed_at->format('M d, Y H:i') : 'N/A' }}</span></div>
            @if($merchant->kyc && $merchant->kyc->rejection_reason)
                <div class="pt-3 border-t">
                    <span class="text-gray-500">Rejection Reason:</span>
                    <p class="mt-1 text-red-600 font-medium">{{ $merchant->kyc->rejection_reason }}</p>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Documents Section --}}
@if($merchant->kyc)
<div class="mt-6 bg-white rounded-xl border shadow-sm p-6">
    <h3 class="text-lg font-semibold mb-4">Submitted Documents</h3>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @php
            $documents = [];
            if ($merchant->business_type === 'individual') {
                $documents = [
                    'government_id_path' => 'Government ID',
                    'proof_of_address_path' => 'Proof of Address',
                    'passport_photo_path' => 'Passport Photo',
                ];
            } elseif ($merchant->business_type === 'registered_business') {
                $documents = [
                    'cac_certificate_path' => 'CAC Certificate',
                    'director_id_path' => "Director's ID",
                    'business_address_proof_path' => 'Business Address Proof',
                    'utility_bill_path' => 'Utility Bill',
                ];
            }
        @endphp

        @foreach($documents as $field => $label)
            <div class="border rounded-lg p-4">
                <h4 class="text-sm font-medium text-gray-700 mb-2">{{ $label }}</h4>
                @if($merchant->kyc->{$field})
                    @php
                        $path = $merchant->kyc->{$field};
                        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                        $isImage = in_array($extension, ['jpg', 'jpeg', 'png']);
                    @endphp

                    @if($isImage)
                        <img src="{{ route('admin.kyc-document', [$merchant, $field]) }}" alt="{{ $label }}" class="w-full h-48 object-contain rounded border bg-gray-50">
                    @else
                        <div class="flex items-center justify-center h-48 bg-gray-50 rounded border">
                            <a href="{{ route('admin.kyc-document', [$merchant, $field]) }}" target="_blank" class="flex flex-col items-center text-indigo-600 hover:text-indigo-800">
                                <i class="fas fa-file-pdf text-3xl mb-2"></i>
                                <span class="text-sm font-medium">Download PDF</span>
                            </a>
                        </div>
                    @endif
                @else
                    <div class="flex items-center justify-center h-48 bg-gray-50 rounded border">
                        <span class="text-sm text-gray-400">Not uploaded</span>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>
@endif

{{-- Approve / Reject Actions --}}
@if($merchant->kyc_status === 'submitted')
<div class="mt-6 bg-white rounded-xl border shadow-sm p-6" x-data="{ showReject: false }">
    <h3 class="text-lg font-semibold mb-4">Review Actions</h3>
    <div class="flex flex-col sm:flex-row gap-4">
        {{-- Approve --}}
        <form method="POST" action="{{ route('admin.merchants.kyc.approve', $merchant) }}">
            @csrf
            <button type="submit" class="px-6 py-3 bg-green-600 text-white text-sm font-medium rounded-lg hover:bg-green-700 transition-colors" onclick="return confirm('Are you sure you want to approve this KYC submission?')">
                <i class="fas fa-check mr-2"></i> Approve KYC
            </button>
        </form>

        {{-- Reject Toggle --}}
        <button type="button" @click="showReject = !showReject" class="px-6 py-3 bg-red-600 text-white text-sm font-medium rounded-lg hover:bg-red-700 transition-colors">
            <i class="fas fa-times mr-2"></i> Reject KYC
        </button>
    </div>

    {{-- Rejection Reason Form --}}
    <div x-show="showReject" x-transition class="mt-4 p-4 bg-red-50 border border-red-200 rounded-lg">
        <form method="POST" action="{{ route('admin.merchants.kyc.reject', $merchant) }}">
            @csrf
            <label for="reason" class="block text-sm font-medium text-red-700 mb-2">Rejection Reason</label>
            <textarea name="reason" id="reason" rows="3" required placeholder="Provide a reason for rejecting this KYC submission..." class="w-full px-3 py-2 border border-red-300 rounded-lg text-sm focus:ring-red-500 focus:border-red-500"></textarea>
            <button type="submit" class="mt-3 px-4 py-2 bg-red-600 text-white text-sm font-medium rounded-lg hover:bg-red-700 transition-colors" onclick="return confirm('Are you sure you want to reject this KYC submission?')">
                Confirm Rejection
            </button>
        </form>
    </div>
</div>
@endif

@if(session('error'))
<div class="mt-4 p-4 bg-red-50 border border-red-200 rounded-lg text-red-700 text-sm">{{ session('error') }}</div>
@endif
@endsection
