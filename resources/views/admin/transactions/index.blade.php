@extends('layouts.admin')

@section('title', 'Transactions')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Transactions</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Monitor and manage all payment transactions</p>
        </div>
        <div class="flex items-center gap-3">
            <span class="text-sm text-gray-500 dark:text-gray-400 bg-gray-100 dark:bg-gray-700 px-3 py-1.5 rounded-lg">
                <i class="fas fa-exchange-alt mr-1"></i> {{ $transactions->total() }} {{ Str::plural('transaction', $transactions->total()) }}
            </span>
        </div>
    </div>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 border-l-4 border-l-blue-500">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center">
                    <i class="fas fa-coins text-blue-600 dark:text-blue-400"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Total Volume</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">₦{{ number_format($summary['total_volume'], 2) }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 border-l-4 border-l-purple-500">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-purple-100 dark:bg-purple-900/30 flex items-center justify-center">
                    <i class="fas fa-exchange-alt text-purple-600 dark:text-purple-400"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Total Transactions</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format($summary['total_count']) }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 border-l-4 border-l-green-500">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-green-100 dark:bg-green-900/30 flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-600 dark:text-green-400"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Success Rate</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ $summary['success_rate'] }}%</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 border-l-4 border-l-amber-500">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center">
                    <i class="fas fa-receipt text-amber-600 dark:text-amber-400"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Total Fees</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">₦{{ number_format($summary['total_fees'], 2) }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Search & Filters --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
        <form method="GET" action="{{ route('admin.transactions.index') }}" class="space-y-3">
            <div class="flex flex-col lg:flex-row gap-3">
                {{-- Search --}}
                <div class="flex-1">
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3">
                            <i class="fas fa-search text-gray-400"></i>
                        </span>
                        <input type="text" name="search" value="{{ request('search') }}"
                               placeholder="Search by reference, merchant, or customer..."
                               class="w-full pl-10 pr-4 py-2.5 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-200 placeholder-gray-400 dark:placeholder-gray-500 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                    </div>
                </div>
                {{-- Status --}}
                <select name="status" class="py-2.5 px-3 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-200 text-sm focus:ring-2 focus:ring-indigo-500 w-full lg:w-36">
                    <option value="">All Status</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="successful" {{ request('status') === 'successful' ? 'selected' : '' }}>Successful</option>
                    <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Failed</option>
                </select>
                {{-- Type --}}
                <select name="type" class="py-2.5 px-3 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-200 text-sm focus:ring-2 focus:ring-indigo-500 w-full lg:w-36">
                    <option value="">All Types</option>
                    <option value="deposit" {{ request('type') === 'deposit' ? 'selected' : '' }}>Deposit</option>
                    <option value="withdrawal" {{ request('type') === 'withdrawal' ? 'selected' : '' }}>Withdrawal</option>
                </select>
                {{-- Provider --}}
                <select name="provider_name" class="py-2.5 px-3 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-200 text-sm focus:ring-2 focus:ring-indigo-500 w-full lg:w-40">
                    <option value="">All Providers</option>
                    @foreach($providers as $provider)
                        <option value="{{ $provider }}" {{ request('provider_name') === $provider ? 'selected' : '' }}>
                            {{ ucfirst($provider) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-col lg:flex-row gap-3 items-end">
                {{-- Start Date --}}
                <div class="w-full lg:w-44">
                    <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">From Date</label>
                    <input type="date" name="start_date" value="{{ request('start_date') }}"
                           class="w-full py-2.5 px-3 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-200 text-sm focus:ring-2 focus:ring-indigo-500">
                </div>
                {{-- End Date --}}
                <div class="w-full lg:w-44">
                    <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">To Date</label>
                    <input type="date" name="end_date" value="{{ request('end_date') }}"
                           class="w-full py-2.5 px-3 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-200 text-sm focus:ring-2 focus:ring-indigo-500">
                </div>
                {{-- Actions --}}
                <div class="flex gap-2">
                    <button type="submit" class="px-4 py-2.5 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition-colors">
                        <i class="fas fa-search mr-1"></i> Search
                    </button>
                    @if(request()->hasAny(['search', 'status', 'type', 'provider_name', 'start_date', 'end_date']))
                        <a href="{{ route('admin.transactions.index') }}" class="px-4 py-2.5 bg-gray-100 dark:bg-gray-600 text-gray-700 dark:text-gray-200 text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-gray-500 transition-colors">
                            <i class="fas fa-times mr-1"></i> Clear
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    {{-- Transactions Table --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden border-t-4 border-t-blue-500">
        @if($transactions->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700/50 border-b border-gray-200 dark:border-gray-700">
                        <tr>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Reference</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Merchant</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Customer</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Amount</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Fee</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Type</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Provider</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Date</th>
                            <th class="px-5 py-3.5 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($transactions as $transaction)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors">
                                {{-- Reference --}}
                                <td class="px-5 py-4">
                                    <a href="{{ route('admin.transactions.show', $transaction) }}"
                                       class="text-sm font-semibold text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300">
                                        {{ Str::limit($transaction->transaction_reference, 16) }}
                                    </a>
                                </td>

                                {{-- Merchant --}}
                                <td class="px-5 py-4 text-sm text-gray-700 dark:text-gray-300">
                                    {{ $transaction->merchant->business_name ?? '—' }}
                                </td>

                                {{-- Customer --}}
                                <td class="px-5 py-4 text-sm text-gray-700 dark:text-gray-300">
                                    {{ $transaction->customer->customer_name ?? '—' }}
                                </td>

                                {{-- Amount --}}
                                <td class="px-5 py-4">
                                    <span class="text-sm font-semibold text-gray-900 dark:text-white">₦{{ number_format($transaction->amount, 2) }}</span>
                                </td>

                                {{-- Fee --}}
                                <td class="px-5 py-4 text-sm text-gray-500 dark:text-gray-400">
                                    ₦{{ number_format($transaction->fee, 2) }}
                                </td>

                                {{-- Type Badge --}}
                                <td class="px-5 py-4">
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
                                </td>

                                {{-- Status Badge --}}
                                <td class="px-5 py-4">
                                    @include('admin.partials.status-badge', ['status' => $transaction->status])
                                </td>

                                {{-- Provider --}}
                                <td class="px-5 py-4 text-sm text-gray-500 dark:text-gray-400">
                                    {{ ucfirst($transaction->provider_name ?? '—') }}
                                </td>

                                {{-- Date --}}
                                <td class="px-5 py-4 text-sm text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                    {{ $transaction->created_at->format('M d, Y H:i') }}
                                </td>

                                {{-- Actions --}}
                                <td class="px-5 py-4 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('admin.transactions.show', $transaction) }}"
                                           class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-gray-500 dark:text-gray-400 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors"
                                           title="View Details">
                                            <i class="fas fa-eye text-sm"></i>
                                        </a>
                                        <a href="{{ route('admin.transactions.receipt', $transaction) }}" target="_blank"
                                           class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-gray-500 dark:text-gray-400 hover:bg-green-50 dark:hover:bg-green-900/20 hover:text-green-600 dark:hover:text-green-400 transition-colors"
                                           title="Print Receipt">
                                            <i class="fas fa-receipt text-sm"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-700 flex items-center justify-between">
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Showing {{ $transactions->firstItem() }} to {{ $transactions->lastItem() }} of {{ $transactions->total() }} transactions
                </p>
                {{ $transactions->links() }}
            </div>
        @else
            {{-- Empty State --}}
            <div class="flex flex-col items-center justify-center py-16 px-6">
                <div class="w-16 h-16 bg-indigo-50 dark:bg-indigo-900/20 rounded-full flex items-center justify-center mb-4">
                    <i class="fas fa-exchange-alt text-2xl text-indigo-400"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-1">No transactions found</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 text-center max-w-sm">
                    @if(request()->hasAny(['search', 'status', 'type', 'provider_name', 'start_date', 'end_date']))
                        No transactions match your current filters. Try adjusting your search criteria.
                    @else
                        There are no transactions recorded yet. Transactions will appear here once merchants start processing payments.
                    @endif
                </p>
                @if(request()->hasAny(['search', 'status', 'type', 'provider_name', 'start_date', 'end_date']))
                    <a href="{{ route('admin.transactions.index') }}" class="mt-4 px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition-colors">
                        <i class="fas fa-times mr-1"></i> Clear Filters
                    </a>
                @endif
            </div>
        @endif
    </div>

</div>
@endsection
