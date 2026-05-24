@extends('layouts.admin')
@section('title', 'KYC Verification')

@section('content')
<div class="space-y-6">
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">KYC Verification</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Review and manage merchant identity verification submissions</p>
        </div>
    </div>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 border-l-4 border-l-amber-500">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center">
                    <i class="fas fa-clock text-amber-600 dark:text-amber-400"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Pending Review</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ $stats['submitted'] }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 border-l-4 border-l-green-500">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-green-100 dark:bg-green-900/30 flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-600 dark:text-green-400"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Approved</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ $stats['approved'] }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 border-l-4 border-l-red-500">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center">
                    <i class="fas fa-times-circle text-red-600 dark:text-red-400"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Rejected</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ $stats['rejected'] }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 border-l-4 border-l-gray-400">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center">
                    <i class="fas fa-user-clock text-gray-500 dark:text-gray-400"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Not Submitted</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ $stats['pending'] }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Tab Navigation --}}
    <div class="flex items-center gap-2 border-b border-gray-200 dark:border-gray-700 pb-0">
        <a href="{{ route('admin.kyc.index', ['status' => 'submitted']) }}"
           class="inline-flex items-center gap-2 px-4 py-3 text-sm font-medium border-b-2 transition-colors {{ $status === 'submitted' ? 'border-amber-500 text-amber-600 dark:text-amber-400' : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:border-gray-300' }}">
            <i class="fas fa-clock text-xs"></i> Pending Review
            @if($stats['submitted'] > 0)
                <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $status === 'submitted' ? 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400' }}">{{ $stats['submitted'] }}</span>
            @endif
        </a>
        <a href="{{ route('admin.kyc.index', ['status' => 'approved']) }}"
           class="inline-flex items-center gap-2 px-4 py-3 text-sm font-medium border-b-2 transition-colors {{ $status === 'approved' ? 'border-green-500 text-green-600 dark:text-green-400' : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:border-gray-300' }}">
            <i class="fas fa-check-circle text-xs"></i> Approved
            @if($stats['approved'] > 0)
                <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $status === 'approved' ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400' }}">{{ $stats['approved'] }}</span>
            @endif
        </a>
        <a href="{{ route('admin.kyc.index', ['status' => 'rejected']) }}"
           class="inline-flex items-center gap-2 px-4 py-3 text-sm font-medium border-b-2 transition-colors {{ $status === 'rejected' ? 'border-red-500 text-red-600 dark:text-red-400' : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:border-gray-300' }}">
            <i class="fas fa-times-circle text-xs"></i> Rejected
            @if($stats['rejected'] > 0)
                <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $status === 'rejected' ? 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400' }}">{{ $stats['rejected'] }}</span>
            @endif
        </a>
        <a href="{{ route('admin.kyc.index', ['status' => 'pending']) }}"
           class="inline-flex items-center gap-2 px-4 py-3 text-sm font-medium border-b-2 transition-colors {{ $status === 'pending' ? 'border-gray-500 text-gray-700 dark:text-gray-300' : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:border-gray-300' }}">
            <i class="fas fa-user-clock text-xs"></i> Not Submitted
            @if($stats['pending'] > 0)
                <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $status === 'pending' ? 'bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-300' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400' }}">{{ $stats['pending'] }}</span>
            @endif
        </a>
    </div>

    {{-- Table --}}
    @if($merchants->count() > 0)
    @php
        $borderColor = match($status) {
            'submitted' => 'border-t-amber-500',
            'approved' => 'border-t-green-500',
            'rejected' => 'border-t-red-500',
            'pending' => 'border-t-gray-400',
            default => 'border-t-gray-300',
        };
    @endphp
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm overflow-hidden border-t-2 {{ $borderColor }}">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50 border-b border-gray-200 dark:border-gray-700">
                    <tr>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Merchant</th>
                        @if($status === 'pending')
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Registered</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Email Verified</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Business Type</th>
                        @else
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Submitted</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Documents</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                        @endif
                        <th class="px-5 py-3.5 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @foreach($merchants as $merchant)
                    @php
                        $avatarColors = ['bg-indigo-500', 'bg-teal-500', 'bg-purple-500', 'bg-pink-500', 'bg-amber-500', 'bg-blue-500'];
                        $avatarColor = $avatarColors[$merchant->id % count($avatarColors)];
                        $documentFields = ['government_id_path', 'proof_of_address_path', 'passport_photo_path', 'cac_certificate_path', 'director_id_path', 'business_address_proof_path', 'utility_bill_path'];
                        $docCount = 0;
                        if ($merchant->kyc) {
                            foreach ($documentFields as $field) {
                                if ($merchant->kyc->{$field}) $docCount++;
                            }
                        }
                        $docPercentage = round(($docCount / 7) * 100);
                    @endphp
                    <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors">
                        <td class="px-5 py-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-full {{ $avatarColor }} flex items-center justify-center text-white text-sm font-semibold flex-shrink-0">
                                    {{ strtoupper(substr($merchant->business_name, 0, 2)) }}
                                </div>
                                <div class="min-w-0">
                                    <a href="{{ route('admin.kyc.show', $merchant) }}" class="text-sm font-semibold text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 truncate block">
                                        {{ $merchant->business_name }}
                                    </a>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ $merchant->business_email }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-4">
                            @if($status === 'pending')
                                <p class="text-sm text-gray-900 dark:text-white">{{ $merchant->created_at->format('M d, Y') }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $merchant->created_at->diffForHumans() }}</p>
                            @elseif($merchant->kyc && $merchant->kyc->submitted_at)
                                <p class="text-sm text-gray-900 dark:text-white">{{ $merchant->kyc->submitted_at->format('M d, Y') }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $merchant->kyc->submitted_at->diffForHumans() }}</p>
                            @else
                                <span class="text-sm text-gray-400 dark:text-gray-500">—</span>
                            @endif
                        </td>
                        <td class="px-5 py-4">
                            @if($status === 'pending')
                                @if($merchant->email_verified_at)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-green-50 text-green-700 dark:bg-green-900/30 dark:text-green-400 ring-1 ring-green-600/10">
                                        <i class="fas fa-check mr-1"></i> Verified
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400 ring-1 ring-gray-300/20">
                                        <i class="fas fa-clock mr-1"></i> Not Verified
                                    </span>
                                @endif
                            @else
                                <div class="flex items-center gap-2">
                                    <div class="flex-1 max-w-[80px]">
                                        <div class="flex items-center justify-between mb-1">
                                            <span class="text-xs font-medium text-gray-700 dark:text-gray-300">{{ $docCount }}/7</span>
                                        </div>
                                        <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-1.5">
                                            <div class="h-1.5 rounded-full {{ $docPercentage === 100 ? 'bg-green-500' : ($docPercentage >= 50 ? 'bg-amber-500' : 'bg-red-500') }}" style="width: {{ $docPercentage }}%"></div>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </td>
                        <td class="px-5 py-4">
                            @if($status === 'pending')
                                <span class="text-sm text-gray-700 dark:text-gray-300">{{ ucfirst(str_replace('_', ' ', $merchant->business_type ?? 'N/A')) }}</span>
                            @elseif($status === 'submitted')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400 ring-1 ring-amber-600/10">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 mr-1.5 animate-pulse"></span>
                                    Pending Review
                                </span>
                            @elseif($status === 'approved')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-green-50 text-green-700 dark:bg-green-900/30 dark:text-green-400 ring-1 ring-green-600/10">
                                    <span class="w-1.5 h-1.5 rounded-full bg-green-500 mr-1.5"></span>
                                    Approved
                                </span>
                            @elseif($status === 'rejected')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-400 ring-1 ring-red-600/10">
                                    <span class="w-1.5 h-1.5 rounded-full bg-red-500 mr-1.5"></span>
                                    Rejected
                                </span>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-right">
                            @if($status === 'pending')
                                <a href="{{ route('admin.merchants.show', $merchant) }}"
                                   class="inline-flex items-center px-3.5 py-2 text-xs font-medium rounded-lg transition-colors text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 hover:bg-indigo-100 dark:hover:bg-indigo-900/40">
                                    <i class="fas fa-eye mr-1.5"></i> View Merchant
                                </a>
                            @else
                                <a href="{{ route('admin.kyc.show', $merchant) }}"
                                   class="inline-flex items-center px-3.5 py-2 text-xs font-medium rounded-lg transition-colors {{ $status === 'submitted' ? 'bg-indigo-600 text-white hover:bg-indigo-700 shadow-sm' : 'text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 hover:bg-indigo-100 dark:hover:bg-indigo-900/40' }}">
                                    <i class="fas {{ $status === 'submitted' ? 'fa-clipboard-check' : 'fa-eye' }} mr-1.5"></i>
                                    {{ $status === 'submitted' ? 'Review' : 'View' }}
                                </a>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($merchants->hasPages())
        <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-700 flex items-center justify-between">
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Showing {{ $merchants->firstItem() }} to {{ $merchants->lastItem() }} of {{ $merchants->total() }}
            </p>
            {{ $merchants->appends(['status' => $status])->links() }}
        </div>
        @endif
    </div>
    @else
    {{-- Empty State --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm p-16 text-center">
        <div class="mx-auto w-16 h-16 flex items-center justify-center rounded-full {{ $status === 'submitted' ? 'bg-amber-50 dark:bg-amber-900/20' : ($status === 'approved' ? 'bg-green-50 dark:bg-green-900/20' : 'bg-red-50 dark:bg-red-900/20') }} mb-4">
            @if($status === 'submitted')
                <i class="fas fa-inbox text-2xl text-amber-400"></i>
            @elseif($status === 'approved')
                <i class="fas fa-check-circle text-2xl text-green-400"></i>
            @else
                <i class="fas fa-times-circle text-2xl text-red-400"></i>
            @endif
        </div>
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-1">
            @if($status === 'submitted') No pending submissions
            @elseif($status === 'approved') No approved submissions
            @else No rejected submissions
            @endif
        </h3>
        <p class="text-sm text-gray-500 dark:text-gray-400 max-w-sm mx-auto">
            @if($status === 'submitted')
                All KYC submissions have been reviewed. Check back later for new submissions.
            @elseif($status === 'approved')
                No merchants have been approved yet. Review pending submissions to approve them.
            @else
                No KYC submissions have been rejected.
            @endif
        </p>
        @if($status !== 'submitted' && $stats['submitted'] > 0)
            <a href="{{ route('admin.kyc.index', ['status' => 'submitted']) }}" class="inline-flex items-center mt-4 px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition-colors">
                <i class="fas fa-clipboard-check mr-2"></i> Review Pending ({{ $stats['submitted'] }})
            </a>
        @endif
    </div>
    @endif
</div>
@endsection
