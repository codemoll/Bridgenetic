@extends('layouts.merchant')
@section('title', 'Webhook Logs')

@section('content')
<div x-data="{
    show_webhookDetail: false,
    loading: false,
    log: null,
    async fetchLog(id) {
        this.loading = true;
        this.show_webhookDetail = true;
        try {
            const url = '{{ route('merchant.webhook-logs.show', ':id') }}'.replace(':id', id);
            const response = await fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });
            if (response.ok) {
                this.log = await response.json();
            }
        } catch (e) {
            console.error('Failed to fetch webhook log:', e);
        } finally {
            this.loading = false;
        }
    },
    formatJson(data) {
        if (!data) return 'N/A';
        try {
            if (typeof data === 'string') {
                data = JSON.parse(data);
            }
            return JSON.stringify(data, null, 2);
        } catch (e) {
            return String(data);
        }
    },
    formatDate(dateStr) {
        if (!dateStr) return 'N/A';
        const d = new Date(dateStr);
        return d.toLocaleDateString('en-NG', { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit' });
    }
}">

    <!-- Page Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-white font-display">Webhook Logs</h1>
            <p class="text-sm text-gray-400 mt-1">Track webhook deliveries to your endpoint</p>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-merchant.stat-card
            title="Total Sent"
            :value="number_format($stats['total_sent'])"
            icon="fa-solid fa-paper-plane"
            color="purple"
        />
        <x-merchant.stat-card
            title="Successful"
            :value="number_format($stats['successful'])"
            icon="fa-solid fa-check-circle"
            color="green"
        />
        <x-merchant.stat-card
            title="Failed"
            :value="number_format($stats['failed'])"
            icon="fa-solid fa-times-circle"
            color="red"
        />
        <x-merchant.stat-card
            title="Avg Response Time"
            :value="$stats['avg_response_time'] . 'ms'"
            icon="fa-solid fa-clock"
            color="blue"
        />
    </div>

    <!-- Filter Controls -->
    <div class="glass-card rounded-2xl p-4 mb-6">
        <form method="GET" action="{{ route('merchant.webhook-logs') }}" class="space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                <!-- Status Filter -->
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1.5">Status</label>
                    <select name="status" class="w-full bg-white/[0.03] border border-white/[0.08] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-accent-purple/50 transition">
                        <option value="all" {{ request('status', 'all') === 'all' ? 'selected' : '' }}>All</option>
                        <option value="delivered" {{ request('status') === 'delivered' ? 'selected' : '' }}>Delivered</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Failed</option>
                    </select>
                </div>

                <!-- Event Type Filter -->
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1.5">Event Type</label>
                    <select name="event" class="w-full bg-white/[0.03] border border-white/[0.08] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-accent-purple/50 transition">
                        <option value="all" {{ request('event', 'all') === 'all' ? 'selected' : '' }}>All Events</option>
                        @foreach($eventTypes as $eventType)
                            <option value="{{ $eventType }}" {{ request('event') === $eventType ? 'selected' : '' }}>{{ $eventType }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Date From -->
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1.5">Date From</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}" class="w-full bg-white/[0.03] border border-white/[0.08] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-accent-purple/50 transition">
                </div>

                <!-- Date To -->
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1.5">Date To</label>
                    <input type="date" name="date_to" value="{{ request('date_to') }}" class="w-full bg-white/[0.03] border border-white/[0.08] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-accent-purple/50 transition">
                </div>
            </div>

            <!-- Search and Actions Row -->
            <div class="flex flex-col sm:flex-row gap-3 items-end">
                <!-- Search -->
                <div class="flex-1">
                    <label class="block text-xs font-medium text-gray-400 mb-1.5">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by event or URL..." class="w-full bg-white/[0.03] border border-white/[0.08] rounded-lg px-3 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-accent-purple/50 transition">
                </div>

                <!-- Submit -->
                <div class="flex items-end space-x-2">
                    <button type="submit" class="min-h-[44px] px-4 flex items-center justify-center bg-gradient-to-r from-accent-purple to-accent-indigo hover:opacity-90 text-white text-sm font-medium rounded-lg transition">
                        <i class="fas fa-search mr-2"></i> Filter
                    </button>
                    @if(request()->hasAny(['status', 'event', 'date_from', 'date_to', 'search']))
                        <a href="{{ route('merchant.webhook-logs') }}" class="min-h-[44px] min-w-[44px] flex items-center justify-center bg-white/[0.03] border border-white/[0.08] text-gray-400 hover:text-white rounded-lg transition">
                            <i class="fas fa-times"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    <!-- Webhook Logs Table -->
    @if($logs->count() > 0)
        <div class="glass-card rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-white/[0.06]">
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Event</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">URL</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Response</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Attempts</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Status</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Date</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/[0.04]">
                        @foreach($logs as $log)
                        <tr class="hover:bg-white/[0.02] cursor-pointer transition-colors" @click="fetchLog({{ $log->id }})">
                            <td class="px-5 py-4 text-sm font-medium text-gray-300">{{ $log->event }}</td>
                            <td class="px-5 py-4 text-sm text-gray-400 font-mono max-w-[200px] truncate">{{ Str::limit($log->url, 40) }}</td>
                            <td class="px-5 py-4 text-sm {{ $log->response_code && $log->response_code < 300 ? 'text-green-400' : ($log->response_code >= 400 ? 'text-red-400' : 'text-gray-400') }}">
                                {{ $log->response_code ?? '—' }}
                                @if($log->response_code && $log->response_code >= 400 && $log->response_body)
                                    <span class="block text-xs text-red-400/70 mt-0.5 max-w-[200px] truncate" title="{{ $log->response_body }}">{{ Str::limit($log->response_body, 60) }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-sm text-gray-400">{{ $log->delivery_attempts ?? $log->attempts ?? 0 }}</td>
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-full
                                    @if($log->status === 'sent') bg-green-500/10 text-green-400
                                    @elseif($log->status === 'pending') bg-yellow-500/10 text-yellow-400
                                    @else bg-red-500/10 text-red-400 @endif">
                                    <span class="w-1.5 h-1.5 rounded-full mr-1.5
                                        @if($log->status === 'sent') bg-green-400
                                        @elseif($log->status === 'pending') bg-yellow-400
                                        @else bg-red-400 @endif"></span>
                                    {{ ucfirst($log->status) }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-sm text-gray-400">{{ $log->created_at->format('M d, H:i') }}</td>
                            <td class="px-5 py-4" @click.stop>
                                @if($log->status === 'failed')
                                    <form method="POST" action="{{ route('merchant.webhook-logs.retry', $log) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center px-2.5 py-1.5 text-xs font-medium text-accent-purple hover:text-white bg-accent-purple/10 hover:bg-accent-purple/20 rounded-lg transition" title="Retry webhook">
                                            <i class="fas fa-redo mr-1"></i> Retry
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="px-5 py-4 border-t border-white/[0.06]">
                {{ $logs->links() }}
            </div>
        </div>
    @else
        <!-- Empty State -->
        <div class="glass-card rounded-2xl">
            <x-merchant.empty-state
                icon="fa-solid fa-satellite-dish"
                title="No webhook logs found"
                message="No webhook logs match your current filters. Try adjusting your filter criteria or check back after webhook events are triggered."
            />
        </div>
    @endif

    <!-- Webhook Detail Modal -->
    <x-merchant.modal name="webhookDetail" title="Webhook Delivery Details" maxWidth="2xl">
        <template x-if="loading">
            <div class="flex items-center justify-center py-12">
                <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-accent-purple"></div>
            </div>
        </template>

        <template x-if="!loading && log">
            <div class="space-y-6">
                <!-- Event & Status Header -->
                <div class="flex items-center justify-between pb-4 border-b border-white/[0.06]">
                    <div>
                        <p class="text-xs text-gray-400 mb-1">Event Type</p>
                        <p class="text-sm font-medium text-white" x-text="log.event"></p>
                    </div>
                    <span class="inline-flex items-center px-3 py-1.5 text-xs font-medium rounded-full"
                          :class="{
                              'bg-green-500/10 text-green-400': log.status === 'sent',
                              'bg-yellow-500/10 text-yellow-400': log.status === 'pending',
                              'bg-red-500/10 text-red-400': log.status === 'failed'
                          }">
                        <span class="w-1.5 h-1.5 rounded-full mr-1.5"
                              :class="{
                                  'bg-green-400': log.status === 'sent',
                                  'bg-yellow-400': log.status === 'pending',
                                  'bg-red-400': log.status === 'failed'
                              }"></span>
                        <span x-text="log.status ? log.status.charAt(0).toUpperCase() + log.status.slice(1) : ''"></span>
                    </span>
                </div>

                <!-- Delivery Info -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="bg-white/[0.02] rounded-xl p-4">
                        <p class="text-xs text-gray-400 mb-1">Response Code</p>
                        <p class="text-lg font-bold" :class="log.response_code && log.response_code < 300 ? 'text-green-400' : 'text-red-400'" x-text="log.response_code || '—'"></p>
                    </div>
                    <div class="bg-white/[0.02] rounded-xl p-4">
                        <p class="text-xs text-gray-400 mb-1">Attempts</p>
                        <p class="text-lg font-bold text-white" x-text="log.attempts"></p>
                    </div>
                    <div class="bg-white/[0.02] rounded-xl p-4">
                        <p class="text-xs text-gray-400 mb-1">URL</p>
                        <p class="text-sm font-mono text-gray-300 truncate" x-text="log.url"></p>
                    </div>
                </div>

                <!-- Delivery Timeline -->
                <div class="border-t border-white/[0.06] pt-4">
                    <h4 class="text-sm font-semibold text-gray-300 mb-3">
                        <i class="fas fa-clock mr-2 text-accent-purple"></i> Delivery Timeline
                    </h4>
                    <div class="space-y-3">
                        <div class="flex items-start space-x-3">
                            <div class="flex-shrink-0 w-2 h-2 mt-1.5 rounded-full bg-green-400"></div>
                            <div>
                                <p class="text-sm text-white">Created</p>
                                <p class="text-xs text-gray-400" x-text="formatDate(log.created_at)"></p>
                            </div>
                        </div>
                        <template x-if="log.status === 'sent'">
                            <div class="flex items-start space-x-3">
                                <div class="flex-shrink-0 w-2 h-2 mt-1.5 rounded-full bg-green-400"></div>
                                <div>
                                    <p class="text-sm text-white">Delivered Successfully</p>
                                    <p class="text-xs text-gray-400">Response code: <span x-text="log.response_code"></span></p>
                                </div>
                            </div>
                        </template>
                        <template x-if="log.status === 'failed'">
                            <div class="flex items-start space-x-3">
                                <div class="flex-shrink-0 w-2 h-2 mt-1.5 rounded-full bg-red-400"></div>
                                <div>
                                    <p class="text-sm text-white">Delivery Failed</p>
                                    <p class="text-xs text-gray-400">After <span x-text="log.attempts"></span> attempt(s)</p>
                                </div>
                            </div>
                        </template>
                        <template x-if="log.status === 'pending' && log.next_retry_at">
                            <div class="flex items-start space-x-3">
                                <div class="flex-shrink-0 w-2 h-2 mt-1.5 rounded-full bg-yellow-400"></div>
                                <div>
                                    <p class="text-sm text-white">Next Retry Scheduled</p>
                                    <p class="text-xs text-gray-400" x-text="formatDate(log.next_retry_at)"></p>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- JSON Payload -->
                <div class="border-t border-white/[0.06] pt-4">
                    <h4 class="text-sm font-semibold text-gray-300 mb-3">
                        <i class="fas fa-code mr-2 text-accent-purple"></i> Request Payload
                    </h4>
                    <div class="bg-dark-950 border border-white/[0.06] rounded-xl p-4 overflow-x-auto">
                        <pre class="text-sm font-mono text-green-300 whitespace-pre-wrap break-words" x-text="formatJson(log.payload)"></pre>
                    </div>
                </div>

                <!-- Response Body -->
                <div class="border-t border-white/[0.06] pt-4">
                    <h4 class="text-sm font-semibold text-gray-300 mb-3">
                        <i class="fas fa-reply mr-2 text-accent-purple"></i> Response Body
                    </h4>
                    <div class="bg-dark-950 border border-white/[0.06] rounded-xl p-4 overflow-x-auto">
                        <pre class="text-sm font-mono text-cyan-300 whitespace-pre-wrap break-words" x-text="log.response_body || 'No response body'"></pre>
                    </div>
                </div>
            </div>
        </template>
    </x-merchant.modal>
</div>
@endsection

@push('styles')
<style>
    /* Dark theme select styling */
    select option {
        background-color: #0B1020;
        color: #fff;
    }
</style>
@endpush
