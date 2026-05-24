@extends('layouts.admin')
@section('title', 'Reports & Analytics')

@section('content')
<div class="space-y-6">
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Reports & Analytics</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Generate and export platform performance reports</p>
        </div>
    </div>

{{-- Report Type & Date Range Selector --}}
<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
    <form method="GET" action="{{ route('admin.reports.index') }}" class="flex flex-col lg:flex-row gap-4 items-end">
        {{-- Report Type --}}
        <div class="flex-1">
            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Report Type</label>
            <select name="type" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100">
                @foreach([
                    'transaction_summary' => 'Transaction Summary',
                    'merchant_performance' => 'Merchant Performance',
                    'revenue_report' => 'Revenue Report',
                    'provider_performance' => 'Provider Performance',
                    'withdrawal_summary' => 'Withdrawal Summary',
                ] as $value => $label)
                    <option value="{{ $value }}" {{ $type === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        {{-- Date Range --}}
        <div>
            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Start Date</label>
            <input type="date" name="start_date" value="{{ $startDate->format('Y-m-d') }}"
                   class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">End Date</label>
            <input type="date" name="end_date" value="{{ $endDate->format('Y-m-d') }}"
                   class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100">
        </div>

        <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition-colors">
            <i class="fas fa-chart-bar mr-1"></i> Generate
        </button>

        <a href="{{ route('admin.reports.export', ['type' => $type, 'start_date' => $startDate->format('Y-m-d'), 'end_date' => $endDate->format('Y-m-d')]) }}"
           class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
            <i class="fas fa-download mr-1"></i> Export CSV
        </a>
    </form>
</div>

{{-- Summary Metrics with Comparison --}}
@if(isset($reportData['summary']))
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-{{ min(count($reportData['summary']), 4) }} gap-4 mb-6">
    @foreach($reportData['summary'] as $key => $metric)
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4 border border-gray-100 dark:border-gray-700 border-l-4 border-l-indigo-500">
        <p class="text-xs text-gray-500 dark:text-gray-400 uppercase mb-1">{{ str_replace('_', ' ', ucfirst($key)) }}</p>
        <p class="text-2xl font-bold text-gray-900 dark:text-white">
            @if(str_contains($key, 'volume') || str_contains($key, 'revenue') || str_contains($key, 'amount'))
                ₦{{ number_format($metric['current'], 2) }}
            @else
                {{ number_format($metric['current']) }}
            @endif
        </p>
        @if($metric['change'] != 0)
        <div class="flex items-center mt-1">
            @if($metric['change'] > 0)
                <i class="fas fa-arrow-up text-green-500 text-xs mr-1"></i>
                <span class="text-xs text-green-600 dark:text-green-400">{{ $metric['change'] }}%</span>
            @else
                <i class="fas fa-arrow-down text-red-500 text-xs mr-1"></i>
                <span class="text-xs text-red-600 dark:text-red-400">{{ abs($metric['change']) }}%</span>
            @endif
            <span class="text-xs text-gray-400 ml-1">vs previous period</span>
        </div>
        @endif
    </div>
    @endforeach
</div>
@endif

{{-- Report Data Table --}}
<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden border-t-2 border-t-green-500">
    <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
            {{ str_replace('_', ' ', ucfirst($type)) }}
        </h3>
        <p class="text-sm text-gray-500 dark:text-gray-400">
            {{ $startDate->format('M d, Y') }} — {{ $endDate->format('M d, Y') }}
        </p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50 dark:bg-gray-700/50">
                <tr>
                    @php
                        $headers = match($type) {
                            'transaction_summary' => ['Date', 'Total', 'Volume', 'Successful', 'Failed'],
                            'merchant_performance' => ['Merchant', 'Transactions', 'Volume', 'Status'],
                            'revenue_report' => ['Date', 'Revenue', 'Volume', 'Transactions'],
                            'provider_performance' => ['Provider', 'Total', 'Successful', 'Failed', 'Success Rate', 'Volume'],
                            'withdrawal_summary' => ['Date', 'Total', 'Volume', 'Approved', 'Rejected'],
                            default => ['Date', 'Total', 'Volume', 'Successful', 'Failed'],
                        };
                    @endphp
                    @foreach($headers as $header)
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @forelse($reportData['rows'] as $row)
                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                    @foreach($row as $cell)
                        <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ $cell }}</td>
                    @endforeach
                </tr>
                @empty
                <tr>
                    <td colspan="{{ count($headers) }}" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                        <i class="fas fa-inbox text-3xl mb-2 block text-gray-300 dark:text-gray-600"></i>
                        No data available for the selected period.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
</div>
@endsection
