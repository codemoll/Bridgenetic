@extends('layouts.admin')
@section('title', 'Revenue Analytics')

@section('content')
<div class="space-y-6">
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Revenue Analytics</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Platform fee collection and transaction volume trends</p>
        </div>
    </div>

    {{-- Date Range & Period Selector --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
        <form method="GET" action="{{ route('admin.reports.revenue') }}" class="flex flex-col lg:flex-row gap-4 items-end">
            <div>
                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Period</label>
                <select name="period" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100">
                    <option value="daily" {{ ($data['period'] ?? 'daily') === 'daily' ? 'selected' : '' }}>Daily</option>
                    <option value="weekly" {{ ($data['period'] ?? '') === 'weekly' ? 'selected' : '' }}>Weekly</option>
                    <option value="monthly" {{ ($data['period'] ?? '') === 'monthly' ? 'selected' : '' }}>Monthly</option>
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
                Generate
            </button>
        </form>
    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Platform Fees</p>
            <p class="text-2xl font-bold text-gray-900 dark:text-white mt-1">₦{{ number_format($data['summary']['total_platform_fees']['current'], 2) }}</p>
            <p class="text-sm {{ $data['summary']['total_platform_fees']['change'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                {{ $data['summary']['total_platform_fees']['change'] >= 0 ? '+' : '' }}{{ $data['summary']['total_platform_fees']['change'] }}% vs previous period
            </p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Transaction Volume</p>
            <p class="text-2xl font-bold text-gray-900 dark:text-white mt-1">₦{{ number_format($data['summary']['total_volume']['current'], 2) }}</p>
            <p class="text-sm {{ $data['summary']['total_volume']['change'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                {{ $data['summary']['total_volume']['change'] >= 0 ? '+' : '' }}{{ $data['summary']['total_volume']['change'] }}% vs previous period
            </p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Transactions</p>
            <p class="text-2xl font-bold text-gray-900 dark:text-white mt-1">{{ number_format($data['summary']['total_transactions']['current']) }}</p>
            <p class="text-sm {{ $data['summary']['total_transactions']['change'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                {{ $data['summary']['total_transactions']['change'] >= 0 ? '+' : '' }}{{ $data['summary']['total_transactions']['change'] }}% vs previous period
            </p>
        </div>
    </div>

    {{-- Fee Breakdown Table --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-700">
            <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Fee Breakdown by Period</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50">
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Period</th>
                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Platform Fees</th>
                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Provider Fees</th>
                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Total Fees</th>
                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Volume</th>
                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Transactions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($data['fee_breakdown'] as $row)
                    <tr>
                        <td class="px-4 py-2 text-gray-900 dark:text-gray-100">{{ $row->period }}</td>
                        <td class="px-4 py-2 text-right text-gray-900 dark:text-gray-100">₦{{ number_format($row->platform_fees, 2) }}</td>
                        <td class="px-4 py-2 text-right text-gray-900 dark:text-gray-100">₦{{ number_format($row->provider_fees, 2) }}</td>
                        <td class="px-4 py-2 text-right text-gray-900 dark:text-gray-100">₦{{ number_format($row->total_fees, 2) }}</td>
                        <td class="px-4 py-2 text-right text-gray-900 dark:text-gray-100">₦{{ number_format($row->volume, 2) }}</td>
                        <td class="px-4 py-2 text-right text-gray-900 dark:text-gray-100">{{ number_format($row->transaction_count) }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">No data available for the selected period.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
