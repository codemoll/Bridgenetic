@extends('layouts.admin')
@section('title', 'KYC Review - ' . $merchant->business_name)

@section('content')
<div x-data="{ rejectModalOpen: false }">

    {{-- Page Header --}}
    <div class="flex items-center justify-between mb-6">
        <div>
            <a href="{{ route('admin.kyc.index') }}" class="inline-flex items-center text-sm text-gray-500 dark:text-gray-400 hover:text-indigo-600 dark:hover:text-indigo-400 mb-2">
                <i class="fas fa-arrow-left mr-1.5"></i> Back to KYC List
            </a>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">KYC Review</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Review identity verification documents for {{ $merchant->business_name }}.</p>
        </div>

        {{-- Action Buttons (only for submitted status) --}}
        @if($merchant->kyc_status === 'submitted')
        <div class="flex items-center gap-3">
            <form action="{{ route('admin.kyc.approve', $merchant) }}" method="POST"
                  onsubmit="return confirm('Are you sure you want to approve this KYC submission?')">
                @csrf
                <button type="submit"
                        class="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-green-600 rounded-lg hover:bg-green-700 shadow-sm transition-colors">
                    <i class="fas fa-check mr-1.5"></i> Approve KYC
                </button>
            </form>

            <button type="button"
                    @click="rejectModalOpen = true"
                    class="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-red-600 rounded-lg hover:bg-red-700 shadow-sm transition-colors">
                <i class="fas fa-times mr-1.5"></i> Reject KYC
            </button>
        </div>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Left Column: Merchant Info & Timeline --}}
        <div class="lg:col-span-1 space-y-6">

            {{-- Merchant Info Card --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm p-6">
                <div class="flex items-center mb-4">
                    <div class="w-12 h-12 rounded-full bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center">
                        <i class="fas fa-building text-indigo-600 dark:text-indigo-400 text-lg"></i>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-white">{{ $merchant->business_name }}</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $merchant->business_email }}</p>
                    </div>
                </div>

                <div class="space-y-3 border-t border-gray-100 dark:border-gray-700 pt-4">
                    <div class="flex justify-between">
                        <span class="text-xs text-gray-500 dark:text-gray-400">Phone</span>
                        <span class="text-xs font-medium text-gray-900 dark:text-gray-200">{{ $merchant->phone ?? '—' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-xs text-gray-500 dark:text-gray-400">Business Type</span>
                        <span class="text-xs font-medium text-gray-900 dark:text-gray-200">{{ ucfirst($merchant->business_type ?? '—') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-xs text-gray-500 dark:text-gray-400">Category</span>
                        <span class="text-xs font-medium text-gray-900 dark:text-gray-200">{{ ucfirst($merchant->business_category ?? '—') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-xs text-gray-500 dark:text-gray-400">Location</span>
                        <span class="text-xs font-medium text-gray-900 dark:text-gray-200">
                            {{ collect([$merchant->city, $merchant->state, $merchant->country])->filter()->implode(', ') ?: '—' }}
                        </span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-xs text-gray-500 dark:text-gray-400">Status</span>
                        @if($merchant->kyc_status === 'submitted')
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-amber-100 dark:bg-amber-900/30 text-amber-800 dark:text-amber-300">
                                Pending Review
                            </span>
                        @elseif($merchant->kyc_status === 'approved')
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300">
                                Approved
                            </span>
                        @elseif($merchant->kyc_status === 'rejected')
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-300">
                                Rejected
                            </span>
                        @endif
                    </div>
                </div>

                {{-- KYC Details --}}
                @if($merchant->kyc)
                <div class="space-y-3 border-t border-gray-100 dark:border-gray-700 pt-4 mt-4">
                    <h4 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Identity Verification</h4>
                    @if($merchant->kyc->first_name)
                    <div class="flex justify-between">
                        <span class="text-xs text-gray-500 dark:text-gray-400">Full Name</span>
                        <span class="text-xs font-medium text-gray-900 dark:text-gray-200">{{ $merchant->kyc->first_name }} {{ $merchant->kyc->last_name }}</span>
                    </div>
                    @endif
                    @if($merchant->kyc->bvn)
                    <div class="flex justify-between">
                        <span class="text-xs text-gray-500 dark:text-gray-400">BVN</span>
                        <span class="text-xs font-medium text-gray-900 dark:text-gray-200 font-mono">{{ $merchant->kyc->bvn }}</span>
                    </div>
                    @endif
                    @if($merchant->kyc->date_of_birth)
                    <div class="flex justify-between">
                        <span class="text-xs text-gray-500 dark:text-gray-400">Date of Birth</span>
                        <span class="text-xs font-medium text-gray-900 dark:text-gray-200">{{ $merchant->kyc->date_of_birth->format('M d, Y') }}</span>
                    </div>
                    @endif
                    @if($merchant->kyc->nin)
                    <div class="flex justify-between">
                        <span class="text-xs text-gray-500 dark:text-gray-400">NIN</span>
                        <span class="text-xs font-medium text-gray-900 dark:text-gray-200 font-mono">{{ $merchant->kyc->nin }}</span>
                    </div>
                    @endif
                </div>

                @if($merchant->kyc && ($merchant->kyc->website || $merchant->kyc->business_description))
                <div class="space-y-3 border-t border-gray-100 dark:border-gray-700 pt-4 mt-4">
                    <h4 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Business Information</h4>
                    @if($merchant->kyc->website)
                    <div class="flex justify-between">
                        <span class="text-xs text-gray-500 dark:text-gray-400">Website</span>
                        <a href="{{ $merchant->kyc->website }}" target="_blank" class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline truncate max-w-[200px]">{{ $merchant->kyc->website }}</a>
                    </div>
                    @endif
                    @if($merchant->kyc->business_description)
                    <div>
                        <span class="text-xs text-gray-500 dark:text-gray-400 block mb-1">Business Description</span>
                        <p class="text-xs text-gray-900 dark:text-gray-200 leading-relaxed">{{ $merchant->kyc->business_description }}</p>
                    </div>
                    @endif
                </div>
                @endif

                <div class="space-y-3 border-t border-gray-100 dark:border-gray-700 pt-4 mt-4">
                    <h4 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Business Details</h4>
                    @if($merchant->kyc->registration_number)
                    <div class="flex justify-between">
                        <span class="text-xs text-gray-500 dark:text-gray-400">Reg. Number</span>
                        <span class="text-xs font-medium text-gray-900 dark:text-gray-200">{{ $merchant->kyc->registration_number }}</span>
                    </div>
                    @endif
                    @if($merchant->kyc->cac_registration_number)
                    <div class="flex justify-between">
                        <span class="text-xs text-gray-500 dark:text-gray-400">CAC Number</span>
                        <span class="text-xs font-medium text-gray-900 dark:text-gray-200">{{ $merchant->kyc->cac_registration_number }}</span>
                    </div>
                    @endif
                    @if($merchant->kyc->business_tin)
                    <div class="flex justify-between">
                        <span class="text-xs text-gray-500 dark:text-gray-400">TIN</span>
                        <span class="text-xs font-medium text-gray-900 dark:text-gray-200">{{ $merchant->kyc->business_tin }}</span>
                    </div>
                    @endif
                </div>

                <div class="space-y-3 border-t border-gray-100 dark:border-gray-700 pt-4 mt-4">
                    <h4 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Settlement Bank</h4>
                    @if($merchant->kyc->bank_name)
                    <div class="flex justify-between">
                        <span class="text-xs text-gray-500 dark:text-gray-400">Bank</span>
                        <span class="text-xs font-medium text-gray-900 dark:text-gray-200">{{ $merchant->kyc->bank_name }}</span>
                    </div>
                    @endif
                    @if($merchant->kyc->bank_account_number)
                    <div class="flex justify-between">
                        <span class="text-xs text-gray-500 dark:text-gray-400">Account No.</span>
                        <span class="text-xs font-medium text-gray-900 dark:text-gray-200 font-mono">{{ $merchant->kyc->bank_account_number }}</span>
                    </div>
                    @endif
                    @if($merchant->kyc->bank_account_name)
                    <div class="flex justify-between">
                        <span class="text-xs text-gray-500 dark:text-gray-400">Account Name</span>
                        <span class="text-xs font-medium text-gray-900 dark:text-gray-200">{{ $merchant->kyc->bank_account_name }}</span>
                    </div>
                    @endif
                </div>
                @endif
            </div>

            {{-- Submission Timeline --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm p-6">
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-4">
                    <i class="fas fa-history mr-1.5 text-gray-400"></i> Submission Timeline
                </h3>

                <div class="relative">
                    {{-- Timeline line --}}
                    <div class="absolute left-3 top-2 bottom-2 w-0.5 bg-gray-200 dark:bg-gray-700"></div>

                    <div class="space-y-4">
                        {{-- Registration --}}
                        <div class="relative flex items-start pl-8">
                            <div class="absolute left-1.5 w-3 h-3 rounded-full bg-blue-500 border-2 border-white dark:border-gray-800"></div>
                            <div>
                                <p class="text-xs font-medium text-gray-900 dark:text-gray-200">Merchant Registered</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $merchant->created_at->format('M d, Y \a\t h:i A') }}</p>
                            </div>
                        </div>

                        {{-- KYC Submitted --}}
                        @if($merchant->kyc && $merchant->kyc->submitted_at)
                        <div class="relative flex items-start pl-8">
                            <div class="absolute left-1.5 w-3 h-3 rounded-full bg-amber-500 border-2 border-white dark:border-gray-800"></div>
                            <div>
                                <p class="text-xs font-medium text-gray-900 dark:text-gray-200">KYC Documents Submitted</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $merchant->kyc->submitted_at->format('M d, Y \a\t h:i A') }}</p>
                            </div>
                        </div>
                        @endif

                        {{-- Reviewed --}}
                        @if($merchant->kyc && $merchant->kyc->reviewed_at)
                        <div class="relative flex items-start pl-8">
                            <div class="absolute left-1.5 w-3 h-3 rounded-full {{ $merchant->kyc_status === 'approved' ? 'bg-green-500' : 'bg-red-500' }} border-2 border-white dark:border-gray-800"></div>
                            <div>
                                <p class="text-xs font-medium text-gray-900 dark:text-gray-200">
                                    KYC {{ $merchant->kyc_status === 'approved' ? 'Approved' : 'Rejected' }}
                                </p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $merchant->kyc->reviewed_at->format('M d, Y \a\t h:i A') }}</p>
                                @if($merchant->kyc_status === 'rejected' && $merchant->kyc->rejection_reason)
                                    <p class="text-xs text-red-600 dark:text-red-400 mt-1">
                                        <i class="fas fa-info-circle mr-1"></i> {{ $merchant->kyc->rejection_reason }}
                                    </p>
                                @endif
                            </div>
                        </div>
                        @endif

                        {{-- Pending indicator --}}
                        @if($merchant->kyc_status === 'submitted')
                        <div class="relative flex items-start pl-8">
                            <div class="absolute left-1.5 w-3 h-3 rounded-full bg-gray-300 dark:bg-gray-600 border-2 border-white dark:border-gray-800 animate-pulse"></div>
                            <div>
                                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Awaiting Review</p>
                                <p class="text-xs text-gray-400 dark:text-gray-500">Pending admin action</p>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Column: Documents Grid --}}
        <div class="lg:col-span-2">
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white">
                        <i class="fas fa-file-alt mr-1.5 text-gray-400"></i> Uploaded Documents
                    </h3>
                    <span class="text-xs text-gray-500 dark:text-gray-400">{{ count($documents) }} {{ Str::plural('document', count($documents)) }}</span>
                </div>

                @if(count($documents) > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($documents as $document)
                    <div class="border border-gray-200 dark:border-gray-700 rounded-lg overflow-hidden">
                        {{-- Document Header --}}
                        <div class="px-4 py-2.5 bg-gray-50 dark:bg-gray-900/50 border-b border-gray-200 dark:border-gray-700">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-medium text-gray-700 dark:text-gray-300">{{ $document['label'] }}</span>
                                @if($document['exists'])
                                    <span class="inline-flex items-center text-xs text-green-600 dark:text-green-400">
                                        <i class="fas fa-check-circle mr-1"></i> Available
                                    </span>
                                @else
                                    <span class="inline-flex items-center text-xs text-red-600 dark:text-red-400">
                                        <i class="fas fa-exclamation-circle mr-1"></i> Missing
                                    </span>
                                @endif
                            </div>
                        </div>

                        {{-- Document Preview --}}
                        <div class="p-4">
                            @if($document['exists'])
                                @php
                                    $extension = pathinfo($document['url'], PATHINFO_EXTENSION);
                                    $isImage = in_array(strtolower($extension), ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg']);
                                    $isPdf = strtolower($extension) === 'pdf';
                                    $isDoc = in_array(strtolower($extension), ['doc', 'docx']);
                                @endphp

                                @if($isImage)
                                    {{-- Inline Image Preview --}}
                                    <a href="{{ $document['url'] }}" target="_blank" class="block">
                                        <img src="{{ $document['url'] }}"
                                             alt="{{ $document['label'] }}"
                                             class="w-full h-40 object-cover rounded-lg border border-gray-200 dark:border-gray-600 hover:opacity-90 transition-opacity cursor-pointer">
                                    </a>
                                    <a href="{{ $document['url'] }}" target="_blank"
                                       class="inline-flex items-center mt-2 text-xs text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300">
                                        <i class="fas fa-external-link-alt mr-1"></i> View Full Size
                                    </a>
                                @elseif($isPdf)
                                    {{-- PDF Link Preview --}}
                                    <div class="flex flex-col items-center justify-center h-40 bg-gray-50 dark:bg-gray-900/30 rounded-lg border border-gray-200 dark:border-gray-600">
                                        <i class="fas fa-file-pdf text-4xl text-red-500 mb-2"></i>
                                        <span class="text-xs text-gray-600 dark:text-gray-400 mb-2">PDF Document</span>
                                        <a href="{{ $document['url'] }}" target="_blank"
                                           class="inline-flex items-center px-3 py-1.5 text-xs font-medium text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 rounded-lg hover:bg-indigo-100 dark:hover:bg-indigo-900/40 transition-colors">
                                            <i class="fas fa-external-link-alt mr-1.5"></i> Open PDF
                                        </a>
                                    </div>
                                @elseif($isDoc)
                                    {{-- Word Document Preview --}}
                                    <div class="flex flex-col items-center justify-center h-40 bg-gray-50 dark:bg-gray-900/30 rounded-lg border border-gray-200 dark:border-gray-600">
                                        <i class="fas fa-file-word text-4xl text-blue-500 mb-2"></i>
                                        <span class="text-xs text-gray-600 dark:text-gray-400 mb-2">Word Document (.{{ $extension }})</span>
                                        <a href="{{ $document['url'] }}" download
                                           class="inline-flex items-center px-3 py-1.5 text-xs font-medium text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 rounded-lg hover:bg-indigo-100 dark:hover:bg-indigo-900/40 transition-colors">
                                            <i class="fas fa-download mr-1.5"></i> Download Document
                                        </a>
                                    </div>
                                @else
                                    {{-- Generic File --}}
                                    <div class="flex flex-col items-center justify-center h-40 bg-gray-50 dark:bg-gray-900/30 rounded-lg border border-gray-200 dark:border-gray-600">
                                        <i class="fas fa-file text-4xl text-gray-400 dark:text-gray-500 mb-2"></i>
                                        <span class="text-xs text-gray-600 dark:text-gray-400 mb-2">{{ strtoupper($extension) }} File</span>
                                        <a href="{{ $document['url'] }}" target="_blank"
                                           class="inline-flex items-center px-3 py-1.5 text-xs font-medium text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 rounded-lg hover:bg-indigo-100 dark:hover:bg-indigo-900/40 transition-colors">
                                            <i class="fas fa-download mr-1.5"></i> Download
                                        </a>
                                    </div>
                                @endif
                            @else
                                {{-- File Not Found --}}
                                <div class="flex flex-col items-center justify-center h-40 bg-red-50 dark:bg-red-900/10 rounded-lg border border-red-200 dark:border-red-800/30">
                                    <i class="fas fa-exclamation-triangle text-3xl text-red-400 dark:text-red-500 mb-2"></i>
                                    <span class="text-xs text-red-600 dark:text-red-400">File not found in storage</span>
                                </div>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
                @else
                {{-- No Documents --}}
                <div class="text-center py-12">
                    <div class="mx-auto w-16 h-16 flex items-center justify-center rounded-full bg-gray-100 dark:bg-gray-700 mb-4">
                        <i class="fas fa-folder-open text-2xl text-gray-400 dark:text-gray-500"></i>
                    </div>
                    <h4 class="text-sm font-medium text-gray-900 dark:text-white mb-1">No Documents Uploaded</h4>
                    <p class="text-xs text-gray-500 dark:text-gray-400">This merchant has not uploaded any KYC documents yet.</p>
                </div>
                @endif
            </div>

            {{-- Bottom Action Buttons (for submitted status, repeated for convenience) --}}
            @if($merchant->kyc_status === 'submitted')
            <div class="mt-6 flex items-center justify-end gap-3">
                <form action="{{ route('admin.kyc.approve', $merchant) }}" method="POST"
                      onsubmit="return confirm('Are you sure you want to approve this KYC submission?')">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center px-5 py-2.5 text-sm font-medium text-white bg-green-600 rounded-lg hover:bg-green-700 shadow-sm transition-colors">
                        <i class="fas fa-check-circle mr-2"></i> Approve KYC
                    </button>
                </form>

                <button type="button"
                        @click="rejectModalOpen = true"
                        class="inline-flex items-center px-5 py-2.5 text-sm font-medium text-white bg-red-600 rounded-lg hover:bg-red-700 shadow-sm transition-colors">
                    <i class="fas fa-times-circle mr-2"></i> Reject KYC
                </button>
            </div>
            @endif
        </div>
    </div>

    {{-- Reject Reason Modal --}}
    <div x-show="rejectModalOpen"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4"
         style="display: none;">

        {{-- Backdrop --}}
        <div class="fixed inset-0 bg-black bg-opacity-50" @click="rejectModalOpen = false"></div>

        {{-- Modal Content --}}
        <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-xl w-full max-w-md p-6 z-10"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             @click.away="rejectModalOpen = false">

            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Reject KYC Submission</h3>
                <button @click="rejectModalOpen = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                Please provide a reason for rejecting this KYC submission. The merchant will be notified of the rejection.
            </p>

            <form action="{{ route('admin.kyc.reject', $merchant) }}" method="POST">
                @csrf
                <div class="mb-4">
                    <label for="reject_reason" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Rejection Reason <span class="text-red-500">*</span>
                    </label>
                    <textarea name="reason" id="reject_reason" rows="4" required
                              class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 text-sm focus:ring-indigo-500 focus:border-indigo-500"
                              placeholder="e.g., Document is blurry, ID has expired, address does not match..."></textarea>
                    @error('reason')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end gap-3">
                    <button type="button" @click="rejectModalOpen = false"
                            class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-4 py-2 text-sm font-medium text-white bg-red-600 rounded-lg hover:bg-red-700 transition-colors">
                        <i class="fas fa-times mr-1.5"></i> Reject KYC
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
