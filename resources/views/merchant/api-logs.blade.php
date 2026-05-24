@extends('layouts.merchant')
@section('title', 'API Logs')

@section('content')
<div x-data="{
    show_apiLogDetail: false,
    loading: false,
    log: null,
    async fetchLog(id) {
        this.loading = true;
        this.show_apiLogDetail = true;
        try {
            const url = '{{ route('merchant.api-logs.show', ':id') }}'.replace(':id', id);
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
            console.error('Failed to fetch API log:', e);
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
            <h1 class="text-2xl font-bold text-white font-display">API Logs</h1>
            <p class="text-sm text-gray-400 mt-1">Monitor your API requests and responses</p>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-merchant.stat-card
            title="Total API Calls"
            :value="number_format($stats['total_calls'])"
            icon="fa-solid fa-server"
            color="purple"
        />
        <x-merchant.stat-card
            title="Successful (2xx)"
            :value="number_format($stats['successful'])"
            icon="fa-solid fa-check-circle"
            color="green"
        />
        <x-merchant.stat-card
            title="Failed (4xx/5xx)"
            :value="number_format($stats['failed'])"
            icon="fa-solid fa-times-circle"
            color="red"
        />
        <x-merchant.stat-card
            title="Avg Response Time"
            :value="number_format($stats['avg_response_time'], 1) . ' ms'"
            icon="fa-solid fa-clock"
            color="blue"
        />
    </div>

    <!-- Filter Controls -->
    <div class="glass-card rounded-2xl p-4 mb-6">
        <form method="GET" action="{{ route('merchant.api-logs') }}" class="space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <!-- HTTP Method -->
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1.5">HTTP Method</label>
                    <select name="method" class="w-full bg-white/[0.03] border border-white/[0.08] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-accent-purple/50 transition">
                        <option value="all" {{ request('method', 'all') === 'all' ? 'selected' : '' }}>All Methods</option>
                        <option value="GET" {{ request('method') === 'GET' ? 'selected' : '' }}>GET</option>
                        <option value="POST" {{ request('method') === 'POST' ? 'selected' : '' }}>POST</option>
                        <option value="PUT" {{ request('method') === 'PUT' ? 'selected' : '' }}>PUT</option>
                        <option value="DELETE" {{ request('method') === 'DELETE' ? 'selected' : '' }}>DELETE</option>
                    </select>
                </div>

                <!-- Status Code Range -->
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1.5">Status Code</label>
                    <select name="status_code" class="w-full bg-white/[0.03] border border-white/[0.08] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-accent-purple/50 transition">
                        <option value="all" {{ request('status_code', 'all') === 'all' ? 'selected' : '' }}>All Codes</option>
                        <option value="2xx" {{ request('status_code') === '2xx' ? 'selected' : '' }}>2xx (Success)</option>
                        <option value="4xx" {{ request('status_code') === '4xx' ? 'selected' : '' }}>4xx (Client Error)</option>
                        <option value="5xx" {{ request('status_code') === '5xx' ? 'selected' : '' }}>5xx (Server Error)</option>
                    </select>
                </div>

                <!-- Endpoint -->
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1.5">Endpoint</label>
                    <input type="text" name="endpoint" value="{{ request('endpoint') }}" placeholder="e.g. /api/v1/transactions"
                           class="w-full bg-white/[0.03] border border-white/[0.08] rounded-lg px-3 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-accent-purple/50 transition">
                </div>

                <!-- Date From -->
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1.5">Date From</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}"
                           class="w-full bg-white/[0.03] border border-white/[0.08] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-accent-purple/50 transition">
                </div>

                <!-- Date To -->
                <div>
                    <label class="block text-xs font-medium text-gray-400 mb-1.5">Date To</label>
                    <input type="date" name="date_to" value="{{ request('date_to') }}"
                           class="w-full bg-white/[0.03] border border-white/[0.08] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-accent-purple/50 transition">
                </div>
            </div>

            <!-- Search and Actions Row -->
            <div class="flex flex-col sm:flex-row gap-3 items-end">
                <!-- Search -->
                <div class="flex-1">
                    <label class="block text-xs font-medium text-gray-400 mb-1.5">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by endpoint or IP address..."
                           class="w-full bg-white/[0.03] border border-white/[0.08] rounded-lg px-3 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-accent-purple/50 transition">
                </div>

                <!-- Submit -->
                <div class="flex items-end space-x-2">
                    <button type="submit" class="min-h-[44px] px-4 flex items-center justify-center bg-gradient-to-r from-accent-purple to-accent-indigo hover:opacity-90 text-white text-sm font-medium rounded-lg transition">
                        <i class="fas fa-search mr-2"></i> Filter
                    </button>
                    @if(request()->hasAny(['method', 'status_code', 'endpoint', 'date_from', 'date_to', 'search']))
                        <a href="{{ route('merchant.api-logs') }}" class="min-h-[44px] min-w-[44px] flex items-center justify-center bg-white/[0.03] border border-white/[0.08] text-gray-400 hover:text-white rounded-lg transition">
                            <i class="fas fa-times"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    <!-- API Logs Table -->
    @if($logs->count() > 0)
        <div class="glass-card rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-white/[0.06]">
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Method</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Endpoint</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Status Code</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Response Time</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">IP Address</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/[0.04]">
                        @foreach($logs as $log)
                        <tr class="hover:bg-white/[0.02] cursor-pointer transition-colors" @click="fetchLog({{ $log->id }})">
                            <!-- Method Badge -->
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-bold uppercase
                                    @if($log->method === 'GET') bg-blue-500/10 text-blue-400
                                    @elseif($log->method === 'POST') bg-green-500/10 text-green-400
                                    @elseif($log->method === 'PUT') bg-yellow-500/10 text-yellow-400
                                    @elseif($log->method === 'DELETE') bg-red-500/10 text-red-400
                                    @else bg-gray-500/10 text-gray-400
                                    @endif">
                                    {{ $log->method }}
                                </span>
                            </td>

                            <!-- Endpoint -->
                            <td class="px-5 py-4">
                                <span class="text-sm text-gray-300 font-mono">{{ Str::limit($log->endpoint, 50) }}</span>
                            </td>

                            <!-- Status Code -->
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium
                                    @if($log->response_code >= 200 && $log->response_code < 300) bg-green-500/10 text-green-400
                                    @elseif($log->response_code >= 400 && $log->response_code < 500) bg-yellow-500/10 text-yellow-400
                                    @elseif($log->response_code >= 500) bg-red-500/10 text-red-400
                                    @else bg-gray-500/10 text-gray-400
                                    @endif">
                                    {{ $log->response_code }}
                                </span>
                            </td>

                            <!-- Response Time -->
                            <td class="px-5 py-4">
                                <span class="text-sm text-gray-400">{{ $log->response_time_ms ?? '—' }} ms</span>
                            </td>

                            <!-- IP Address -->
                            <td class="px-5 py-4">
                                <span class="text-sm text-gray-400 font-mono">{{ $log->ip_address }}</span>
                            </td>

                            <!-- Date -->
                            <td class="px-5 py-4">
                                <span class="text-sm text-gray-400">{{ $log->created_at->format('M d, H:i') }}</span>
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
                icon="fa-solid fa-server"
                title="No API logs found"
                message="No API requests match your current filters. Try adjusting your filter criteria or check back after API calls are made."
            />
        </div>
    @endif

    <!-- API Log Detail Modal -->
    <x-merchant.modal name="apiLogDetail" title="API Log Detail" maxWidth="2xl">
        <template x-if="loading">
            <div class="flex items-center justify-center py-12">
                <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-accent-purple"></div>
            </div>
        </template>

        <template x-if="!loading && log">
            <div class="space-y-6">
                <!-- Summary Info -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    <div class="bg-white/[0.02] rounded-xl p-4">
                        <p class="text-xs text-gray-400 mb-1">Method</p>
                        <p class="text-sm font-bold text-white" x-text="log.method"></p>
                    </div>
                    <div class="bg-white/[0.02] rounded-xl p-4">
                        <p class="text-xs text-gray-400 mb-1">Response Code</p>
                        <p class="text-sm font-bold" :class="log.response_code >= 200 && log.response_code < 300 ? 'text-green-400' : 'text-red-400'" x-text="log.response_code"></p>
                    </div>
                    <div class="bg-white/[0.02] rounded-xl p-4">
                        <p class="text-xs text-gray-400 mb-1">Response Time</p>
                        <p class="text-sm font-bold text-white" x-text="(log.response_time_ms || '—') + ' ms'"></p>
                    </div>
                    <div class="bg-white/[0.02] rounded-xl p-4">
                        <p class="text-xs text-gray-400 mb-1">IP Address</p>
                        <p class="text-sm font-mono text-gray-300" x-text="log.ip_address || '—'"></p>
                    </div>
                </div>

                <!-- Endpoint -->
                <div class="border-t border-white/[0.06] pt-4">
                    <h4 class="text-sm font-semibold text-gray-300 mb-2">
                        <i class="fas fa-link mr-2 text-accent-purple"></i> Endpoint
                    </h4>
                    <p class="text-sm font-mono text-gray-300 bg-white/[0.02] rounded-lg px-4 py-3" x-text="log.endpoint"></p>
                </div>

                <!-- Timestamp -->
                <div class="border-t border-white/[0.06] pt-4">
                    <h4 class="text-sm font-semibold text-gray-300 mb-2">
                        <i class="fas fa-clock mr-2 text-accent-purple"></i> Timestamp
                    </h4>
                    <p class="text-sm text-gray-400" x-text="formatDate(log.created_at)"></p>
                </div>

                <!-- Request Headers -->
                <div class="border-t border-white/[0.06] pt-4">
                    <h4 class="text-sm font-semibold text-gray-300 mb-3">
                        <i class="fas fa-arrow-up mr-2 text-accent-purple"></i> Request Headers
                    </h4>
                    <div class="bg-dark-950 border border-white/[0.06] rounded-xl p-4 overflow-x-auto">
                        <pre class="text-sm font-mono text-cyan-300 whitespace-pre-wrap break-words" x-text="formatJson(log.request_headers)"></pre>
                    </div>
                </div>

                <!-- Request Body -->
                <div class="border-t border-white/[0.06] pt-4">
                    <h4 class="text-sm font-semibold text-gray-300 mb-3">
                        <i class="fas fa-code mr-2 text-accent-purple"></i> Request Body
                    </h4>
                    <div class="bg-dark-950 border border-white/[0.06] rounded-xl p-4 overflow-x-auto">
                        <pre class="text-sm font-mono text-green-300 whitespace-pre-wrap break-words" x-text="formatJson(log.request_body)"></pre>
                    </div>
                </div>

                <!-- Response Body -->
                <div class="border-t border-white/[0.06] pt-4">
                    <h4 class="text-sm font-semibold text-gray-300 mb-3">
                        <i class="fas fa-reply mr-2 text-accent-purple"></i> Response Body
                    </h4>
                    <div class="bg-dark-950 border border-white/[0.06] rounded-xl p-4 overflow-x-auto">
                        <pre class="text-sm font-mono text-yellow-300 whitespace-pre-wrap break-words" x-text="formatJson(log.response_body)"></pre>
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
