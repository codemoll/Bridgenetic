@extends('layouts.admin')
@section('title', 'System Logs')

@section('content')
<div class="space-y-6">
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">System Logs</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Monitor application errors, warnings, and debug information</p>
        </div>
        <span class="text-sm text-gray-500 dark:text-gray-400 bg-gray-100 dark:bg-gray-700 px-3 py-1.5 rounded-lg">
            <i class="fas fa-server mr-1"></i> {{ $logs->total() }} {{ Str::plural('log', $logs->total()) }}
        </span>
    </div>

    {{-- Log Stats Row --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4 border border-gray-100 dark:border-gray-700 border-l-4 border-l-red-500">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-red-100 dark:bg-red-900/30 flex items-center justify-center">
                <i class="fas fa-times-circle text-red-600 dark:text-red-400"></i>
            </div>
            <div>
                <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['error_count_24h']) }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Errors (24h)</p>
            </div>
        </div>
    </div>
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4 border border-gray-100 dark:border-gray-700 border-l-4 border-l-amber-500">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center">
                <i class="fas fa-exclamation-triangle text-amber-600 dark:text-amber-400"></i>
            </div>
            <div>
                <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['warning_count_24h']) }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Warnings (24h)</p>
            </div>
        </div>
    </div>
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4 border border-gray-100 dark:border-gray-700 border-l-4 border-l-purple-500">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-purple-100 dark:bg-purple-900/30 flex items-center justify-center">
                <i class="fas fa-bug text-purple-600 dark:text-purple-400"></i>
            </div>
            <div>
                <p class="text-sm font-semibold text-gray-900 dark:text-white mb-1">Most Frequent Errors</p>
                <div class="space-y-0.5">
                    @forelse($stats['most_frequent_errors'] as $error)
                        <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ Str::limit($error->message, 35) }} ({{ $error->count }})</p>
                    @empty
                        <p class="text-xs text-gray-500 dark:text-gray-400 italic">No errors in last 24h</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Filters --}}
<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
    <form method="GET" action="{{ route('admin.system-logs.index') }}" class="flex flex-col lg:flex-row gap-4">
        {{-- Level Filter --}}
        <select name="level" class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100">
            <option value="">All Levels</option>
            @foreach(['error', 'warning', 'info', 'debug'] as $level)
                <option value="{{ $level }}" {{ request('level') === $level ? 'selected' : '' }}>{{ ucfirst($level) }}</option>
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

{{-- System Logs Table --}}
<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden border-t-2 border-t-red-500">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50 dark:bg-gray-700/50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Level</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Message</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Source</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Timestamp</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @forelse($logs as $log)
                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                    <td class="px-4 py-3">
                        @php
                            $levelColors = [
                                'error' => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400',
                                'warning' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-400',
                                'info' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400',
                                'debug' => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
                            ];
                        @endphp
                        <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium {{ $levelColors[$log->level] ?? 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300' }}">
                            {{ ucfirst($log->level) }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-900 dark:text-gray-200">{{ Str::limit($log->message, 80) }}</td>
                    <td class="px-4 py-3 text-sm font-mono text-gray-500 dark:text-gray-400">{{ $log->source ?? 'N/A' }}</td>
                    <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">{{ $log->created_at->format('M d, H:i:s') }}</td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('admin.system-logs.show', $log) }}"
                           class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-gray-500 dark:text-gray-400 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors"
                           title="View Details">
                            <i class="fas fa-eye text-sm"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                        <i class="fas fa-inbox text-3xl mb-2 block text-gray-300 dark:text-gray-600"></i>
                        No system logs found.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    @if($logs->hasPages())
    <div class="px-4 py-3 border-t border-gray-200 dark:border-gray-700 flex items-center justify-between">
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Showing {{ $logs->firstItem() }} to {{ $logs->lastItem() }} of {{ $logs->total() }} logs
        </p>
        {{ $logs->withQueryString()->links() }}
    </div>
    @endif
</div>
</div>
@endsection
