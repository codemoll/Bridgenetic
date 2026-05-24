@extends('layouts.admin')

@section('title', 'Transaction Details')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.transactions.index') }}" class="inline-flex items-center justify-center w-9 h-9 rounded-lg text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Transaction Details</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 font-mono mt-0.5">{{ $transaction->transaction_reference }}</p>
            </div>
            <div class="ml-2">
                @include('admin.partials.status-badge', ['status' => $transaction->status])
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.transactions.receipt', $transaction) }}" target="_blank"
               class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 text-sm font-medium rounded-lg text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors shadow-sm">
                <i class="fas fa-receipt mr-2 text-xs"></i> Print Receipt
            </a>
            @if($transaction->merchant)
                <a href="{{ route('admin.merchants.show', $transaction->merchant) }}"
                   class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition-colors shadow-sm">
                    <i class="fas fa-store mr-2 text-xs"></i> View Merchant
                </a>
            @endif
        </div>
    </div>

    {{-- Transaction Summary Card --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-5">
            <i class="fas fa-receipt text-indigo-500 mr-2"></i>Transaction Summary
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div>
                <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider font-medium">Reference</p>
                <p class="text-sm font-semibold text-gray-900 dark:text-white mt-1 font-mono">{{ $transaction->transaction_reference }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider font-medium">Amount</p>
                <p class="text-lg font-bold text-gray-900 dark:text-white mt-1">₦{{ number_format($transaction->amount, 2) }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider font-medium">Fee</p>
                <p class="text-sm font-semibold text-gray-900 dark:text-white mt-1">₦{{ number_format($transaction->fee, 2) }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider font-medium">Net Amount</p>
                <p class="text-sm font-semibold text-gray-900 dark:text-white mt-1">₦{{ number_format($transaction->amount - $transaction->fee, 2) }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider font-medium">Type</p>
                <div class="mt-1">
                    @php
                        $typeBadge = match(strtolower($transaction->type ?? '')) {
                            'deposit' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400',
                            'withdrawal' => 'bg-orange-100 text-orange-800 dark:bg-orange-900/30 dark:text-orange-400',
                            default => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
                        };
                    @endphp
                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium capitalize {{ $typeBadge }}">
                        {{ $transaction->type ?? 'unknown' }}
                    </span>
                </div>
            </div>
            <div>
                <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider font-medium">Status</p>
                <div class="mt-1">
                    @include('admin.partials.status-badge', ['status' => $transaction->status])
                </div>
            </div>
            <div>
                <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider font-medium">Currency</p>
                <p class="text-sm font-semibold text-gray-900 dark:text-white mt-1">{{ strtoupper($transaction->currency ?? 'NGN') }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider font-medium">Date</p>
                <p class="text-sm font-semibold text-gray-900 dark:text-white mt-1">{{ $transaction->created_at->format('M d, Y H:i:s') }}</p>
            </div>
            @if($transaction->narration)
            <div class="md:col-span-2">
                <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider font-medium">Narration</p>
                <p class="text-sm font-semibold text-gray-900 dark:text-white mt-1">{{ $transaction->narration }}</p>
            </div>
            @endif
        </div>
    </div>

    {{-- Merchant & Customer Info Row --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        {{-- Merchant Info --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
                <i class="fas fa-store text-green-500 mr-2"></i>Merchant Information
            </h2>
            @if($transaction->merchant)
                <div class="space-y-3">
                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider">Business Name</p>
                        <p class="text-sm font-medium text-gray-900 dark:text-white mt-1">{{ $transaction->merchant->business_name }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider">Email</p>
                        <p class="text-sm font-medium text-gray-900 dark:text-white mt-1">{{ $transaction->merchant->business_email }}</p>
                    </div>
                    @if($transaction->merchant->phone)
                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider">Phone</p>
                        <p class="text-sm font-medium text-gray-900 dark:text-white mt-1">{{ $transaction->merchant->phone }}</p>
                    </div>
                    @endif
                </div>
            @else
                <p class="text-sm text-gray-500 dark:text-gray-400">No merchant information available.</p>
            @endif
        </div>

        {{-- Customer Info --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
                <i class="fas fa-user text-blue-500 mr-2"></i>Customer Information
            </h2>
            @if($transaction->customer)
                <div class="space-y-3">
                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider">Customer Name</p>
                        <p class="text-sm font-medium text-gray-900 dark:text-white mt-1">{{ $transaction->customer->customer_name }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider">Email</p>
                        <p class="text-sm font-medium text-gray-900 dark:text-white mt-1">{{ $transaction->customer->customer_email ?? 'N/A' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider">Phone</p>
                        <p class="text-sm font-medium text-gray-900 dark:text-white mt-1">{{ $transaction->customer->customer_phone ?? 'N/A' }}</p>
                    </div>
                </div>
            @else
                <p class="text-sm text-gray-500 dark:text-gray-400">No customer information available.</p>
            @endif
        </div>

    </div>

    {{-- Provider Details & Payer Information Row --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        {{-- Provider Details --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
                <i class="fas fa-server text-purple-500 mr-2"></i>Provider Details
            </h2>
            <div class="space-y-3">
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider">Provider Name</p>
                    <p class="text-sm font-medium text-gray-900 dark:text-white mt-1">{{ ucfirst($transaction->provider_name ?? 'N/A') }}</p>
                </div>
                @if($transaction->provider_reference)
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider">Provider Reference</p>
                    <p class="text-sm font-medium text-gray-900 dark:text-white mt-1 font-mono">{{ $transaction->provider_reference }}</p>
                </div>
                @endif
                @if($transaction->provider_transaction_id)
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider">Provider Transaction ID</p>
                    <p class="text-sm font-medium text-gray-900 dark:text-white mt-1 font-mono">{{ $transaction->provider_transaction_id }}</p>
                </div>
                @endif
            </div>
        </div>

        {{-- Payer Information --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
                <i class="fas fa-credit-card text-amber-500 mr-2"></i>Payer Information
            </h2>
            @if($transaction->payer_name || $transaction->payer_bank)
                <div class="space-y-3">
                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider">Payer Name</p>
                        <p class="text-sm font-medium text-gray-900 dark:text-white mt-1">{{ $transaction->payer_name ?? 'N/A' }}</p>
                    </div>
                    @if($transaction->payer_bank)
                        <div>
                            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider">Payer Bank</p>
                            <p class="text-sm font-medium text-gray-900 dark:text-white mt-1">{{ $transaction->payer_bank }}</p>
                        </div>
                    @endif
                </div>
            @else
                <p class="text-sm text-gray-500 dark:text-gray-400">No payer information available.</p>
            @endif
        </div>

    </div>

    {{-- Timeline --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
            <i class="fas fa-clock text-gray-500 mr-2"></i>Timeline
        </h2>
        <div class="relative">
            <div class="absolute left-4 top-0 bottom-0 w-0.5 bg-gray-200 dark:bg-gray-700"></div>
            <div class="space-y-6">
                {{-- Transaction Created --}}
                <div class="relative flex items-start gap-4 pl-10">
                    <div class="absolute left-2.5 w-3 h-3 rounded-full bg-indigo-500 border-2 border-white dark:border-gray-800"></div>
                    <div>
                        <p class="text-sm font-medium text-gray-900 dark:text-white">Transaction Created</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $transaction->created_at->format('M d, Y H:i:s') }}</p>
                    </div>
                </div>

                {{-- Transaction Updated (if different from created) --}}
                @if($transaction->updated_at && $transaction->updated_at->ne($transaction->created_at))
                    <div class="relative flex items-start gap-4 pl-10">
                        <div class="absolute left-2.5 w-3 h-3 rounded-full bg-amber-500 border-2 border-white dark:border-gray-800"></div>
                        <div>
                            <p class="text-sm font-medium text-gray-900 dark:text-white">Transaction Updated</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $transaction->updated_at->format('M d, Y H:i:s') }}</p>
                        </div>
                    </div>
                @endif

                {{-- Processed At (if available) --}}
                @if($transaction->processed_at)
                    <div class="relative flex items-start gap-4 pl-10">
                        <div class="absolute left-2.5 w-3 h-3 rounded-full bg-green-500 border-2 border-white dark:border-gray-800"></div>
                        <div>
                            <p class="text-sm font-medium text-gray-900 dark:text-white">Transaction Processed</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $transaction->processed_at->format('M d, Y H:i:s') }}</p>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

</div>
@endsection
