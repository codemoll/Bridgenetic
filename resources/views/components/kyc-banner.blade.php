@props(['kycStatus', 'rejectionReason' => null])

@if($kycStatus === 'pending')
<div class="mb-6 bg-amber-500/10 border border-amber-500/30 rounded-xl p-4 flex items-center space-x-4">
    <div class="flex-shrink-0">
        <div class="w-10 h-10 rounded-full bg-amber-500/20 flex items-center justify-center">
            <i class="fas fa-exclamation-triangle text-amber-400"></i>
        </div>
    </div>
    <div class="flex-1 min-w-0">
        <p class="text-sm font-medium text-amber-300">KYC Verification Required</p>
        <p class="text-sm text-amber-200/70 mt-0.5">Submit your KYC documents to activate your account and start accepting payments.</p>
    </div>
    <a href="{{ route('merchant.kyc.create') }}"
       class="flex-shrink-0 inline-flex items-center px-4 py-2 bg-amber-500 hover:bg-amber-600 text-white text-sm font-medium rounded-lg transition">
        <i class="fas fa-upload mr-2"></i>
        Submit KYC
    </a>
</div>

@elseif($kycStatus === 'submitted')
<div class="mb-6 bg-blue-500/10 border border-blue-500/30 rounded-xl p-4 flex items-center space-x-4">
    <div class="flex-shrink-0">
        <div class="w-10 h-10 rounded-full bg-blue-500/20 flex items-center justify-center">
            <i class="fas fa-clock text-blue-400"></i>
        </div>
    </div>
    <div class="flex-1 min-w-0">
        <p class="text-sm font-medium text-blue-300">KYC Under Review</p>
        <p class="text-sm text-blue-200/70 mt-0.5">Your documents are under review. We'll notify you once the verification is complete.</p>
    </div>
    <div class="flex-shrink-0">
        <span class="inline-flex items-center px-3 py-1 bg-blue-500/20 text-blue-300 text-xs font-medium rounded-full">
            <i class="fas fa-spinner fa-spin mr-1.5"></i>
            Processing
        </span>
    </div>
</div>

@elseif($kycStatus === 'rejected')
<div class="mb-6 bg-red-500/10 border border-red-500/30 rounded-xl p-4 flex items-start space-x-4">
    <div class="flex-shrink-0 mt-0.5">
        <div class="w-10 h-10 rounded-full bg-red-500/20 flex items-center justify-center">
            <i class="fas fa-times-circle text-red-400"></i>
        </div>
    </div>
    <div class="flex-1 min-w-0">
        <p class="text-sm font-medium text-red-300">KYC Verification Rejected</p>
        @if($rejectionReason)
            <p class="text-sm text-red-200/70 mt-0.5">Reason: {{ $rejectionReason }}</p>
        @endif
        <p class="text-sm text-red-200/70 mt-1">Please review the feedback and resubmit your documents.</p>
    </div>
    <a href="{{ route('merchant.kyc.create') }}"
       class="flex-shrink-0 inline-flex items-center px-4 py-2 bg-red-500 hover:bg-red-600 text-white text-sm font-medium rounded-lg transition">
        <i class="fas fa-redo mr-2"></i>
        Resubmit
    </a>
</div>
@endif
