@extends('layouts.admin')
@section('title', 'API Logs')

@section('content')
{{-- Usage Stats Row --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center">
                <i class="fas fa-globe text-blue-600 dark:text-blue-400"></i>
            </div>
            <div>
                <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['total_requests']) }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Total Requests</p>
            </div>
        </div>
    </div>
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-green-100 dark:bg-green-900/30 flex items-center justify-center">
                <i class="fas fa-clock text-green-600 dark:text-green-400"></i>
            </div>
            <div>
                <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['avg_response_time'] }}ms</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Avg Response Time</p>
            </div>
        </div>
    </div>
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-red-100 dark:bg-red-900/30 flex items-center justify-center">
                <i class="fas fa-exclamation-circle text-red-600 dark:text-red-400"></i>
            </div>
            <div>
                <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['error_rate'] }}%</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Error Rate</p>
            </div>
        </div>
    </div>
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-purple-100 dark:bg-purple-900/30 flex items-center justify-center">
                <i class="fas fa-chart-bar text-purple-600 dark:text-purple-400"></i>
            </div>
            <div>
                <p class="text-sm font-semibold text-gray-900 dark:text-white">Top Endpoints</p>
                <div class="mt-1 space-y-0.5">
                    @foreach($stats['top_endpoints'] as $endpoint => $count)
                        <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ Str::limit($endpoint, 25) }} ({{ $count }})</p>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Search & Filters --}}
<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4 mb-6">
    <form method="GET" action="{{ route('admin.api-logs.index') }}" class="flex flex-col lg:flex-row gap-4">
        {{-- Search Bar --}}
        <div class="flex-1">
            <div class="relative">
                <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Search by endpoint, merchant, or IP..."
                       class="w-full pl-10 pr-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 placeholder-gray-400 focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
            </div>
        </div>

        {{-- Method Filter --}}
        <select name="method" class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100">
            <option value="">All Methods</option>
            @foreach(['GET', 'POST', 'PUT', 'PATCH', 'DELETE'] as $method)
                <option value="{{ $method }}" {{ request('method') === $method ? 'selected' : '' }}>{{ $method }}</option>
            @endforeach
        </select>

        {{-- Response Code Filter --}}
        <select name="response_code" class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100">
            <option value="">All Codes</option>
            @foreach(['2xx' => '2xx Success', '3xx' => '3xx Redirect', '4xx' => '4xx Client Error', '5xx' => '5xx Server Error'] as $code => $label)
                <option value="{{ $code }}" {{ request('response_code') === $code ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>

        {{-- Date Range --}}
        <input type="date" name="start_date" value="{{ request('start_date') }}"
               class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100">
        <input type="date" name="end_date" value="{{ request('end_date') }}"
               class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100">

        <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition-colors">
            <i class="fas fa-filter mr-1"></i> Filter
        </button>
    </form>
</div>

{{-- API Logs Table --}}
<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50 dark:bg-gray-700/50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Method</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Endpoint</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Merchant</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Response Code</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Response Time</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">IP</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Timestamp</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @forelse($apiLogs as $log)
                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 cursor-pointer" onclick="window.location='{{ route('admin.api-logs.show', $log) }}'">
                    <td class="px-4 py-3">
                        @php
                            $methodColors = [
                                'GET' => 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
                                'POST' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400',
                                'PUT' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-400',
                                'PATCH' => 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-400',
                                'DELETE' => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400',
                            ];
                        @endphp
                        <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium {{ $methodColors[$log->method] ?? 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300' }}">
                            {{ $log->method }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-sm font-mono text-gray-900 dark:text-gray-200">{{ Str::limit($log->endpoint, 40) }}</td>
                    <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ $log->merchant->business_name ?? 'N/A' }}</td>
                    <td class="px-4 py-3">
                        @php
                            $codeStatus = match(true) {
                                $log->response_code >= 500 => 'failed',
                                $log->response_code >= 400 => 'pending',
                                $log->response_code >= 200 && $log->response_code < 300 => 'successful',
                                default => 'processing',
                            };
                        @endphp
                        @include('admin.partials.status-badge', ['status' => $codeStatus])
                        <span class="ml-1 text-xs text-gray-500 dark:text-gray-400">{{ $log->response_code }}</span>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ $log->response_time_ms }}ms</td>
                    <td class="px-4 py-3 text-sm font-mono text-gray-500 dark:text-gray-400">{{ $log->ip_address }}</td>
                    <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">{{ $log->created_at->format('M d, H:i:s') }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                        <i class="fas fa-inbox text-3xl mb-2 block text-gray-300 dark:text-gray-600"></i>
                        No API logs found.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    @if($apiLogs->hasPages())
    <div class="px-4 py-3 border-t border-gray-200 dark:border-gray-700">
        {{ $apiLogs->links() }}
    </div>
    @endif
</div>
@endsection
