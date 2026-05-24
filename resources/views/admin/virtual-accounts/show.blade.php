@extends('layouts.admin')
@section('title', 'Virtual Account Details')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <a href="{{ route('admin.virtual-accounts.index') }}" class="inline-flex items-center text-sm text-gray-500 dark:text-gray-400 hover:text-indigo-600 dark:hover:text-indigo-400 mb-2">
                <i class="fas fa-arrow-left mr-2"></i> Back to Virtual Accounts
            </a>
            <h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Virtual Account Details</h2>
        </div>
        <div>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium
                @if($virtualAccount->status === 'active') bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400
                @elseif($virtualAccount->status === 'inactive') bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-400
                @elseif($virtualAccount->status === 'closed') bg-gray-100 text-gray-800 dark:bg-gray-600 dark:text-gray-300
                @else bg-gray-100 text-gray-800 dark:bg-gray-600 dark:text-gray-300
                @endif">
                <i class="fas fa-circle text-xs mr-1.5"></i>
                {{ ucfirst($virtualAccount->status) }}
            </span>
        </div>
    </div>

    {{-- Account Details Card --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
        <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                <i class="fas fa-university text-indigo-500 mr-2"></i> Account Information
            </h3>
        </div>
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Account Number</label>
                    <p class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ $virtualAccount->account_number }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Account Name</label>
                    <p class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ $virtualAccount->account_name }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Bank Name</label>
                    <p class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ $virtualAccount->bank_name }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Provider</label>
                    <p class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ ucfirst($virtualAccount->provider_name) }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Status</label>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                        @if($virtualAccount->status === 'active') bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400
                        @elseif($virtualAccount->status === 'inactive') bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-400
                        @elseif($virtualAccount->status === 'closed') bg-gray-100 text-gray-800 dark:bg-gray-600 dark:text-gray-300
                        @else bg-gray-100 text-gray-800 dark:bg-gray-600 dark:text-gray-300
                        @endif">
                        {{ ucfirst($virtualAccount->status) }}
                    </span>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Created Date</label>
                    <p class="text-base text-gray-900 dark:text-gray-100">{{ $virtualAccount->created_at->format('M d, Y \a\t h:i A') }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Linked Customer & Merchant Info --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        {{-- Linked Customer Info --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                    <i class="fas fa-user text-blue-500 mr-2"></i> Linked Customer
                </h3>
            </div>
            <div class="p-6">
                @if($virtualAccount->customer)
                    <div class="space-y-4">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900/30 rounded-full flex items-center justify-center">
                                <span class="text-lg font-bold text-blue-600 dark:text-blue-400">
                                    {{ strtoupper(substr($virtualAccount->customer->customer_name, 0, 1)) }}
                                </span>
                            </div>
                            <div>
                                <p class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ $virtualAccount->customer->customer_name }}</p>
                                <p class="text-sm text-gray-500 dark:text-gray-400">{{ $virtualAccount->customer->customer_email ?? 'No email' }}</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-gray-100 dark:border-gray-700">
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Phone</label>
                                <p class="text-sm text-gray-900 dark:text-gray-100">{{ $virtualAccount->customer->customer_phone ?? 'N/A' }}</p>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">City</label>
                                <p class="text-sm text-gray-900 dark:text-gray-100">{{ $virtualAccount->customer->city ?? 'N/A' }}</p>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Country</label>
                                <p class="text-sm text-gray-900 dark:text-gray-100">{{ $virtualAccount->customer->country ?? 'N/A' }}</p>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Registered</label>
                                <p class="text-sm text-gray-900 dark:text-gray-100">{{ $virtualAccount->customer->created_at->format('M d, Y') }}</p>
                            </div>
                        </div>
                        @if(Route::has('admin.customers.show'))
                            <div class="pt-4">
                                <a href="{{ route('admin.customers.show', $virtualAccount->customer) }}" class="inline-flex items-center text-sm text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 font-medium">
                                    View Customer Details <i class="fas fa-arrow-right ml-2"></i>
                                </a>
                            </div>
                        @endif
                    </div>
                @else
                    <div class="flex flex-col items-center justify-center py-6">
                        <div class="w-12 h-12 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mb-3">
                            <i class="fas fa-user-slash text-gray-400 dark:text-gray-500"></i>
                        </div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">No customer linked to this account</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- Linked Merchant Info --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                    <i class="fas fa-store text-purple-500 mr-2"></i> Linked Merchant
                </h3>
            </div>
            <div class="p-6">
                @if($virtualAccount->merchant)
                    <div class="space-y-4">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 bg-purple-100 dark:bg-purple-900/30 rounded-full flex items-center justify-center">
                                <span class="text-lg font-bold text-purple-600 dark:text-purple-400">
                                    {{ strtoupper(substr($virtualAccount->merchant->business_name, 0, 1)) }}
                                </span>
                            </div>
                            <div>
                                <p class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ $virtualAccount->merchant->business_name }}</p>
                                <p class="text-sm text-gray-500 dark:text-gray-400">{{ $virtualAccount->merchant->business_email }}</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-gray-100 dark:border-gray-700">
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Phone</label>
                                <p class="text-sm text-gray-900 dark:text-gray-100">{{ $virtualAccount->merchant->phone ?? 'N/A' }}</p>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Status</label>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium
                                    @if($virtualAccount->merchant->status === 'active') bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400
                                    @elseif($virtualAccount->merchant->status === 'inactive') bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-400
                                    @elseif($virtualAccount->merchant->status === 'suspended') bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400
                                    @else bg-gray-100 text-gray-800 dark:bg-gray-600 dark:text-gray-300
                                    @endif">
                                    {{ ucfirst($virtualAccount->merchant->status) }}
                                </span>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">KYC Status</label>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium
                                    @if($virtualAccount->merchant->kyc_status === 'approved') bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400
                                    @elseif($virtualAccount->merchant->kyc_status === 'submitted') bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400
                                    @elseif($virtualAccount->merchant->kyc_status === 'rejected') bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400
                                    @else bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-400
                                    @endif">
                                    {{ ucfirst($virtualAccount->merchant->kyc_status ?? 'pending') }}
                                </span>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Registered</label>
                                <p class="text-sm text-gray-900 dark:text-gray-100">{{ $virtualAccount->merchant->created_at->format('M d, Y') }}</p>
                            </div>
                        </div>
                        <div class="pt-4">
                            <a href="{{ route('admin.merchants.show', $virtualAccount->merchant) }}" class="inline-flex items-center text-sm text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 font-medium">
                                View Merchant Details <i class="fas fa-arrow-right ml-2"></i>
                            </a>
                        </div>
                    </div>
                @else
                    <div class="flex flex-col items-center justify-center py-6">
                        <div class="w-12 h-12 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mb-3">
                            <i class="fas fa-store-slash text-gray-400 dark:text-gray-500"></i>
                        </div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">No merchant linked to this account</p>
                    </div>
                @endif
            </div>
        </div>

    </div>

    {{-- Transaction History --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                <i class="fas fa-exchange-alt text-green-500 mr-2"></i> Transaction History
            </h3>
            <span class="text-sm text-gray-500 dark:text-gray-400">
                {{ $virtualAccount->transactions->count() }} {{ Str::plural('transaction', $virtualAccount->transactions->count()) }}
            </span>
        </div>

        @if($virtualAccount->transactions->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 dark:bg-gray-700/50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Reference</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Fee</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Payer</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach($virtualAccount->transactions->sortByDesc('created_at') as $transaction)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                                <td class="px-6 py-4 text-sm font-medium text-gray-900 dark:text-gray-100">
                                    @if(Route::has('admin.transactions.show'))
                                        <a href="{{ route('admin.transactions.show', $transaction) }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">
                                            {{ $transaction->transaction_reference }}
                                        </a>
                                    @else
                                        {{ $transaction->transaction_reference }}
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm font-semibold text-gray-900 dark:text-gray-100">
                                    ₦{{ number_format($transaction->amount, 2) }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-700 dark:text-gray-300">
                                    ₦{{ number_format($transaction->fee, 2) }}
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                        @if($transaction->type === 'deposit') bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400
                                        @else bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-400
                                        @endif">
                                        {{ ucfirst($transaction->type) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                        @if($transaction->status === 'successful') bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400
                                        @elseif($transaction->status === 'pending') bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-400
                                        @elseif($transaction->status === 'failed') bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400
                                        @elseif($transaction->status === 'processing') bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400
                                        @else bg-gray-100 text-gray-800 dark:bg-gray-600 dark:text-gray-300
                                        @endif">
                                        {{ ucfirst($transaction->status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-700 dark:text-gray-300">
                                    {{ $transaction->payer_name ?? 'N/A' }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">
                                    {{ $transaction->created_at->format('M d, Y H:i') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            {{-- Empty State --}}
            <div class="flex flex-col items-center justify-center py-12">
                <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mb-4">
                    <i class="fas fa-receipt text-2xl text-gray-400 dark:text-gray-500"></i>
                </div>
                <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-1">No transactions yet</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400">Transactions for this virtual account will appear here.</p>
            </div>
        @endif
    </div>

</div>
@endsection
