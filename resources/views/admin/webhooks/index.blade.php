@extends('layouts.admin')

@section('title', 'Webhook Logs')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Webhook Logs</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Monitor webhook deliveries, track failures, and retry failed attempts</p>
        </div>
        <div class="flex items-center gap-3">
            <span class="text-sm text-gray-500 dark:text-gray-400 bg-gray-100 dark:bg-gray-700 px-3 py-1.5 rounded-lg">
                <i class="fas fa-paper-plane mr-1"></i> {{ $webhooks->total() }} {{ Str::plural('webhook', $webhooks->total()) }}
            </span>
        </div>
    </div>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- Total Sent --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 border-l-4 border-l-blue-500">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center">
                    <i class="fas fa-paper-plane text-blue-600 dark:text-blue-400"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Total Sent</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['total_sent'] ?? 0) }}</p>
                </div>
            </div>
        </div>
        {{-- Success Rate --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 border-l-4 border-l-green-500">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-green-100 dark:bg-green-900/30 flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-600 dark:text-green-400"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Success Rate</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['success_rate'] ?? 0, 1) }}%</p>
                </div>
            </div>
        </div>
        {{-- Failed --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 border-l-4 border-l-red-500">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center">
                    <i class="fas fa-exclamation-triangle text-red-600 dark:text-red-400"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Failed</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['failed_count'] ?? 0) }}</p>
                </div>
            </div>
        </div>
        {{-- Avg Delivery Time --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 border-l-4 border-l-purple-500">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-purple-100 dark:bg-purple-900/30 flex items-center justify-center">
                    <i class="fas fa-clock text-purple-600 dark:text-purple-400"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Avg Delivery Time</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['avg_delivery_time'] ?? 0) }}ms</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Search & Filters --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
        <form method="GET" action="{{ route('admin.webhooks.index') }}" class="space-y-3">
            <div class="flex flex-col lg:flex-row gap-3">
                {{-- Search --}}
                <div class="flex-1">
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3">
                            <i class="fas fa-search text-gray-400"></i>
                        </span>
                        <input type="text" name="search" value="{{ request('search') }}"
                               placeholder="Search by event, URL, or merchant name..."
                               class="w-full pl-10 pr-4 py-2.5 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-200 placeholder-gray-400 dark:placeholder-gray-500 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                    </div>
                </div>
                {{-- Status --}}
                <select name="status" class="py-2.5 px-3 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-200 text-sm focus:ring-2 focus:ring-indigo-500 w-full lg:w-40">
                    <option value="">All Statuses</option>
                    <option value="sent" {{ request('status') === 'sent' ? 'selected' : '' }}>Successful</option>
                    <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Failed</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                </select>
                {{-- Event --}}
                <select name="event" class="py-2.5 px-3 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-200 text-sm focus:ring-2 focus:ring-indigo-500 w-full lg:w-48">
                    <option value="">All Events</option>
                    <option value="payment.successful" {{ request('event') === 'payment.successful' ? 'selected' : '' }}>Payment Successful</option>
                    <option value="payment.failed" {{ request('event') === 'payment.failed' ? 'selected' : '' }}>Payment Failed</option>
                    <option value="withdrawal.completed" {{ request('event') === 'withdrawal.completed' ? 'selected' : '' }}>Withdrawal Completed</option>
                    <option value="withdrawal.failed" {{ request('event') === 'withdrawal.failed' ? 'selected' : '' }}>Withdrawal Failed</option>
                </select>
                {{-- Actions --}}
                <div class="flex gap-2">
                    <button type="submit" class="px-4 py-2.5 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition-colors">
                        <i class="fas fa-search mr-1"></i> Search
                    </button>
                    @if(request()->hasAny(['search', 'status', 'event']))
                        <a href="{{ route('admin.webhooks.index') }}" class="px-4 py-2.5 bg-gray-100 dark:bg-gray-600 text-gray-700 dark:text-gray-200 text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-gray-500 transition-colors">
                            <i class="fas fa-times mr-1"></i> Clear
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    {{-- Webhooks Table --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden border-t-4 border-t-purple-500">
        @if($webhooks->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700/50 border-b border-gray-200 dark:border-gray-700">
                        <tr>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Event</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Merchant</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">URL</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Response Code</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Attempts</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Timestamp</th>
                            <th class="px-5 py-3.5 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($webhooks as $webhook)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors">
                                {{-- Event --}}
                                <td class="px-5 py-4">
                                    <a href="{{ route('admin.webhooks.show', $webhook) }}"
                                       class="text-sm font-semibold text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300">
                                        {{ $webhook->event }}
                                    </a>
                                </td>

                                {{-- Merchant --}}
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2">
                                        <div class="w-7 h-7 rounded-full bg-gradient-to-br from-indigo-400 to-purple-500 flex items-center justify-center text-white text-xs font-bold flex-shrink-0">
                                            {{ strtoupper(substr($webhook->merchant->business_name ?? 'N', 0, 1)) }}
                                        </div>
                                        <span class="text-sm text-gray-700 dark:text-gray-300">{{ $webhook->merchant->business_name ?? 'N/A' }}</span>
                                    </div>
                                </td>

                                {{-- URL --}}
                                <td class="px-5 py-4">
                                    <span class="text-sm text-gray-500 dark:text-gray-400 font-mono truncate block max-w-[200px]" title="{{ $webhook->url }}">
                                        {{ Str::limit($webhook->url, 35) }}
                                    </span>
                                </td>

                                {{-- Response Code --}}
                                <td class="px-5 py-4">
                                    @if($webhook->response_code)
                                        @php
                                            $codeColor = match(true) {
                                                $webhook->response_code >= 200 && $webhook->response_code < 300 => 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
                                                $webhook->response_code >= 400 && $webhook->response_code < 500 => 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-400',
                                                $webhook->response_code >= 500 => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400',
                                                default => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
                                            };
                                        @endphp
                                        <span class="inline-flex px-2 py-0.5 rounded text-xs font-mono font-medium {{ $codeColor }}">
                                            {{ $webhook->response_code }}
                                        </span>
                                    @else
                                        <span class="text-sm text-gray-400 dark:text-gray-500">—</span>
                                    @endif
                                </td>

                                {{-- Attempts --}}
                                <td class="px-5 py-4">
                                    <span class="text-sm font-medium text-gray-900 dark:text-white">{{ $webhook->attempts ?? 0 }}</span>
                                </td>

                                {{-- Status --}}
                                <td class="px-5 py-4">
                                    @include('admin.partials.status-badge', ['status' => $webhook->status])
                                </td>

                                {{-- Timestamp --}}
                                <td class="px-5 py-4 text-sm text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                    {{ $webhook->created_at->format('M d, Y H:i') }}
                                </td>

                                {{-- Actions --}}
                                <td class="px-5 py-4 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('admin.webhooks.show', $webhook) }}"
                                           class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-gray-500 dark:text-gray-400 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors"
                                           title="View Details">
                                            <i class="fas fa-eye text-sm"></i>
                                        </a>
                                        @if($webhook->status === 'failed')
                                            <form method="POST" action="{{ route('admin.webhooks.retry', $webhook) }}" class="inline">
                                                @csrf
                                                <button type="submit"
                                                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-gray-500 dark:text-gray-400 hover:bg-orange-50 dark:hover:bg-orange-900/20 hover:text-orange-600 dark:hover:text-orange-400 transition-colors"
                                                        title="Retry Webhook"
                                                        onclick="return confirm('Are you sure you want to retry this webhook?')">
                                                    <i class="fas fa-redo text-sm"></i>
                                                </button>
                                            </form>
                                        @endif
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
                    Showing {{ $webhooks->firstItem() }} to {{ $webhooks->lastItem() }} of {{ $webhooks->total() }} webhooks
                </p>
                {{ $webhooks->links() }}
            </div>
        @else
            {{-- Empty State --}}
            <div class="flex flex-col items-center justify-center py-16 px-6">
                <div class="w-16 h-16 bg-purple-50 dark:bg-purple-900/20 rounded-full flex items-center justify-center mb-4">
                    <i class="fas fa-paper-plane text-2xl text-purple-400"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-1">No webhook logs found</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 text-center max-w-sm">
                    @if(request()->hasAny(['search', 'status', 'event']))
                        No webhooks match your current filters. Try adjusting your search criteria.
                    @else
                        There are no webhook logs recorded yet. Logs will appear here once webhooks are dispatched to merchants.
                    @endif
                </p>
                @if(request()->hasAny(['search', 'status', 'event']))
                    <a href="{{ route('admin.webhooks.index') }}" class="mt-4 px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition-colors">
                        <i class="fas fa-times mr-1"></i> Clear Filters
                    </a>
                @endif
            </div>
        @endif
    </div>

</div>
@endsection
