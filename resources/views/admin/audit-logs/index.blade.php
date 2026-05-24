@extends('layouts.admin')
@section('title', 'Audit Logs')

@section('content')
<div class="space-y-6">
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Audit Logs</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Track all administrative actions on the platform</p>
        </div>
        @php
            $auditTotal = \App\Models\AuditLog::count();
            $auditToday = \App\Models\AuditLog::whereDate('created_at', today())->count();
        @endphp
        <span class="text-sm text-gray-500 dark:text-gray-400 bg-gray-100 dark:bg-gray-700 px-3 py-1.5 rounded-lg">
            <i class="fas fa-clipboard-list mr-1"></i> {{ number_format($auditTotal) }} total logs
        </span>
    </div>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 border-l-4 border-l-indigo-500">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center">
                    <i class="fas fa-clipboard-list text-indigo-600 dark:text-indigo-400"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Total Logs</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format($auditTotal) }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 border-l-4 border-l-green-500">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-green-100 dark:bg-green-900/30 flex items-center justify-center">
                    <i class="fas fa-calendar-day text-green-600 dark:text-green-400"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Today</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format($auditToday) }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 border-l-4 border-l-blue-500">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center">
                    <i class="fas fa-calendar-week text-blue-600 dark:text-blue-400"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">This Week</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format(\App\Models\AuditLog::where('created_at', '>=', now()->startOfWeek())->count()) }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Search & Filters --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
    <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="flex flex-col lg:flex-row gap-4">
        {{-- Search Bar --}}
        <div class="flex-1">
            <div class="relative">
                <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Search by action, entity type, or user..."
                       class="w-full pl-10 pr-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 placeholder-gray-400 focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
            </div>
        </div>

        {{-- Action Type Filter --}}
        <select name="action" class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100">
            <option value="">All Actions</option>
            @foreach(['created', 'updated', 'deleted', 'approved', 'rejected', 'login', 'logout'] as $action)
                <option value="{{ $action }}" {{ request('action') === $action ? 'selected' : '' }}>{{ ucfirst($action) }}</option>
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

    {{-- Audit Logs Table --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden border-t-2 border-t-indigo-500">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50 dark:bg-gray-700/50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Action</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Entity Type</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Entity ID</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">User</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">IP Address</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Timestamp</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @forelse($auditLogs as $log)
                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                    <td class="px-4 py-3">
                        @include('admin.partials.status-badge', ['status' => $log->action])
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ class_basename($log->auditable_type ?? '') }}</td>
                    <td class="px-4 py-3 text-sm font-mono text-gray-900 dark:text-gray-200">{{ $log->auditable_id ?? 'N/A' }}</td>
                    <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">
                        {{ class_basename($log->user_type ?? '') }} #{{ $log->user_id ?? 'N/A' }}
                    </td>
                    <td class="px-4 py-3 text-sm font-mono text-gray-500 dark:text-gray-400">{{ $log->ip_address ?? 'N/A' }}</td>
                    <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">{{ $log->created_at->format('M d, Y H:i:s') }}</td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('admin.audit-logs.show', $log) }}"
                           class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-gray-500 dark:text-gray-400 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors"
                           title="View Details">
                            <i class="fas fa-eye text-sm"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                        <i class="fas fa-inbox text-3xl mb-2 block text-gray-300 dark:text-gray-600"></i>
                        No audit logs found.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    @if($auditLogs->hasPages())
    <div class="px-4 py-3 border-t border-gray-200 dark:border-gray-700 flex items-center justify-between">
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Showing {{ $auditLogs->firstItem() }} to {{ $auditLogs->lastItem() }} of {{ $auditLogs->total() }} logs
        </p>
        {{ $auditLogs->withQueryString()->links() }}
    </div>
    @endif
</div>
</div>
@endsection
