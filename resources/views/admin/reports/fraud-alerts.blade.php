@extends('layouts.admin')
@section('title', 'Fraud Monitoring')

@section('content')
<div class="space-y-6">
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Fraud Monitoring</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Suspicious activity alerts and flagged transactions</p>
        </div>
    </div>

    {{-- Filters --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
        <form method="GET" action="{{ route('admin.reports.fraud-alerts') }}" class="flex flex-col lg:flex-row gap-4 items-end">
            <div>
                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Category</label>
                <select name="category" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100">
                    <option value="">All Categories</option>
                    <option value="deposit_velocity" {{ request('category') === 'deposit_velocity' ? 'selected' : '' }}>Rapid Deposits</option>
                    <option value="withdrawal_amount" {{ request('category') === 'withdrawal_amount' ? 'selected' : '' }}>High Value Withdrawals</option>
                    <option value="withdrawal_failure_rate" {{ request('category') === 'withdrawal_failure_rate' ? 'selected' : '' }}>Withdrawal Failures</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Start Date</label>
                <input type="date" name="start_date" value="{{ $data['start_date'] }}" class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">End Date</label>
                <input type="date" name="end_date" value="{{ $data['end_date'] }}" class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100">
            </div>
            <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition">
                Filter
            </button>
        </form>
    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Total Alerts</p>
            <p class="text-2xl font-bold text-red-600 mt-1">{{ $data['summary']['total_alerts'] }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Flagged Transactions</p>
            <p class="text-2xl font-bold text-orange-600 mt-1">{{ $data['summary']['flagged_transactions'] }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Rapid Deposit Accounts</p>
            <p class="text-2xl font-bold text-yellow-600 mt-1">{{ $data['summary']['unusual_patterns']['rapid_deposit_accounts'] }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">High Failure Merchants</p>
            <p class="text-2xl font-bold text-yellow-600 mt-1">{{ $data['summary']['unusual_patterns']['merchants_high_failure_rate'] }}</p>
        </div>
    </div>

    {{-- Fraud Alerts Table --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-700">
            <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Suspicious Activity Alerts</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50">
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Date</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Category</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Entity</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($data['alerts'] as $alert)
                    <tr>
                        <td class="px-4 py-2 text-gray-900 dark:text-gray-100">{{ $alert->created_at->format('Y-m-d H:i') }}</td>
                        <td class="px-4 py-2">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400">
                                {{ ucfirst(str_replace('_', ' ', $alert->old_values['category'] ?? 'unknown')) }}
                            </span>
                        </td>
                        <td class="px-4 py-2 text-gray-900 dark:text-gray-100">{{ class_basename($alert->auditable_type) }} #{{ $alert->auditable_id }}</td>
                        <td class="px-4 py-2 text-gray-500 dark:text-gray-400 text-xs">{{ json_encode($alert->new_values) }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">No fraud alerts for the selected period.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($data['alerts']->hasPages())
        <div class="px-4 py-3 border-t border-gray-100 dark:border-gray-700">
            {{ $data['alerts']->links() }}
        </div>
        @endif
    </div>

    {{-- Flagged Transactions Table --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-700">
            <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Flagged Transactions</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50">
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Reference</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Merchant</th>
                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Amount</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($data['flagged_transactions'] as $txn)
                    <tr>
                        <td class="px-4 py-2 text-gray-900 dark:text-gray-100 font-mono text-xs">{{ $txn->transaction_reference }}</td>
                        <td class="px-4 py-2 text-gray-900 dark:text-gray-100">{{ $txn->merchant->business_name ?? 'N/A' }}</td>
                        <td class="px-4 py-2 text-right text-gray-900 dark:text-gray-100">₦{{ number_format($txn->amount, 2) }}</td>
                        <td class="px-4 py-2 text-gray-500 dark:text-gray-400">{{ $txn->created_at->format('Y-m-d H:i') }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">No flagged transactions.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($data['flagged_transactions']->hasPages())
        <div class="px-4 py-3 border-t border-gray-100 dark:border-gray-700">
            {{ $data['flagged_transactions']->appends(['flagged_page' => $data['flagged_transactions']->currentPage()])->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
