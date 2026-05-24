@extends('layouts.admin')
@section('title', 'Payment Providers')

@section('content')
{{-- Page Header --}}
<div class="flex items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Payment Providers</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Manage your Flutterwave payment provider integration</p>
    </div>
    @if($providers->isEmpty())
    <a href="{{ route('admin.providers.create') }}"
       class="inline-flex items-center px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg transition-colors shadow-sm">
        <i class="fas fa-plus mr-2"></i> Add Flutterwave
    </a>
    @endif
</div>

{{-- Stats Cards --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    @include('admin.partials.stats-card', [
        'title' => 'Total Providers',
        'value' => number_format($stats['total']),
        'icon'  => 'fas fa-server',
        'color' => 'cyan',
        'trend' => null,
        'subtitle' => 'Configured integrations',
    ])
    @include('admin.partials.stats-card', [
        'title' => 'Active Providers',
        'value' => number_format($stats['active']),
        'icon'  => 'fas fa-toggle-on',
        'color' => 'green',
        'trend' => null,
        'subtitle' => 'Currently enabled',
    ])
    @include('admin.partials.stats-card', [
        'title' => 'Operational',
        'value' => number_format($stats['operational']),
        'icon'  => 'fas fa-check-circle',
        'color' => 'blue',
        'trend' => null,
        'subtitle' => 'Healthy & responding',
    ])
    @include('admin.partials.stats-card', [
        'title' => 'Degraded / Down',
        'value' => number_format($stats['degraded']),
        'icon'  => 'fas fa-exclamation-triangle',
        'color' => 'red',
        'trend' => null,
        'subtitle' => 'Needs attention',
    ])
</div>

{{-- Providers Table --}}
<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 border-t-2 border-t-indigo-500 overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-lg bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center">
                <i class="fas fa-server text-indigo-600 dark:text-indigo-400 text-sm"></i>
            </div>
            <h3 class="text-base font-semibold text-gray-900 dark:text-white">All Providers</h3>
            <span class="text-xs font-medium text-gray-500 dark:text-gray-400 bg-gray-100 dark:bg-gray-700 px-2.5 py-1 rounded-md">{{ $providers->count() }} total</span>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50 dark:bg-gray-700/30">
                <tr>
                    <th class="px-5 py-3 text-left text-[11px] font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Provider</th>
                    <th class="px-5 py-3 text-left text-[11px] font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                    <th class="px-5 py-3 text-center text-[11px] font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Active</th>
                    <th class="px-5 py-3 text-left text-[11px] font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Uptime</th>
                    <th class="px-5 py-3 text-left text-[11px] font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Response Time</th>
                    <th class="px-5 py-3 text-left text-[11px] font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Transactions</th>
                    <th class="px-5 py-3 text-left text-[11px] font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Last Health Check</th>
                    <th class="px-5 py-3 text-right text-[11px] font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($providers as $provider)
                @php
                    $providerColors = ['bg-teal-500', 'bg-indigo-500', 'bg-purple-500', 'bg-pink-500', 'bg-cyan-500', 'bg-amber-500'];
                    $pColor = $providerColors[$loop->index % count($providerColors)];
                    $uptime = $provider->uptime_percentage ?? 0;
                    $uptimeBarColor = $uptime >= 99 ? 'bg-green-500' : ($uptime >= 95 ? 'bg-amber-500' : 'bg-red-500');
                    $uptimeTextColor = $uptime >= 99 ? 'text-green-600 dark:text-green-400' : ($uptime >= 95 ? 'text-amber-600 dark:text-amber-400' : 'text-red-600 dark:text-red-400');
                @endphp
                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/20 transition-colors">
                    {{-- Provider Name + Icon --}}
                    <td class="px-5 py-3.5">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-lg {{ $pColor }} flex items-center justify-center text-white text-xs font-bold flex-shrink-0 shadow-sm">
                                {{ strtoupper(substr($provider->name, 0, 2)) }}
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $provider->name }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400 font-mono">{{ $provider->code }}</p>
                            </div>
                        </div>
                    </td>

                    {{-- Status Badge --}}
                    <td class="px-5 py-3.5">
                        @include('admin.partials.status-badge', ['status' => $provider->status ?? 'unknown'])
                    </td>

                    {{-- Active Toggle Indicator --}}
                    <td class="px-5 py-3.5 text-center">
                        @if($provider->is_active)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400">
                                <span class="w-1.5 h-1.5 rounded-full bg-green-500 animate-pulse"></span>
                                Enabled
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400">
                                <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>
                                Disabled
                            </span>
                        @endif
                    </td>

                    {{-- Uptime with Mini Progress Bar --}}
                    <td class="px-5 py-3.5">
                        <div class="flex flex-col gap-1.5">
                            <span class="text-sm font-semibold {{ $uptimeTextColor }}">{{ number_format($uptime, 2) }}%</span>
                            <div class="w-20 h-1.5 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden">
                                <div class="h-full {{ $uptimeBarColor }} rounded-full transition-all duration-300" style="width: {{ min($uptime, 100) }}%"></div>
                            </div>
                        </div>
                    </td>

                    {{-- Response Time --}}
                    <td class="px-5 py-3.5">
                        @if($provider->avg_response_time)
                            <span class="text-sm font-medium text-gray-900 dark:text-gray-200">{{ $provider->avg_response_time }}ms</span>
                        @else
                            <span class="text-sm text-gray-400 dark:text-gray-500">—</span>
                        @endif
                    </td>

                    {{-- Transactions Count --}}
                    <td class="px-5 py-3.5">
                        <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ number_format($provider->transactions_count) }}</span>
                    </td>

                    {{-- Last Health Check --}}
                    <td class="px-5 py-3.5">
                        @if($provider->last_health_check)
                            <div class="flex flex-col">
                                <span class="text-xs text-gray-700 dark:text-gray-300">{{ $provider->last_health_check->diffForHumans() }}</span>
                                <span class="text-[10px] text-gray-400 dark:text-gray-500">{{ $provider->last_health_check->format('M d, H:i') }}</span>
                            </div>
                        @else
                            <span class="text-xs text-gray-400 dark:text-gray-500 italic">Never checked</span>
                        @endif
                    </td>

                    {{-- Actions --}}
                    <td class="px-5 py-3.5 text-right">
                        <div class="flex items-center justify-end gap-2">
                            <a href="{{ route('admin.providers.edit', $provider) }}"
                               class="inline-flex items-center px-3 py-1.5 text-xs font-medium text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 rounded-lg hover:bg-indigo-100 dark:hover:bg-indigo-900/40 transition-colors"
                               title="Edit Provider">
                                <i class="fas fa-edit mr-1.5"></i> Edit
                            </a>
                            <form action="{{ route('admin.providers.destroy', $provider) }}" method="POST"
                                  onsubmit="return confirm('Are you sure you want to delete {{ $provider->name }}? This action cannot be undone.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="inline-flex items-center px-3 py-1.5 text-xs font-medium text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/20 rounded-lg hover:bg-red-100 dark:hover:bg-red-900/40 transition-colors"
                                        title="Delete Provider">
                                    <i class="fas fa-trash mr-1.5"></i> Delete
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="px-5 py-12 text-center">
                        <div class="flex flex-col items-center">
                            <div class="w-16 h-16 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center mb-4">
                                <i class="fas fa-server text-gray-400 dark:text-gray-500 text-2xl"></i>
                            </div>
                            <h4 class="text-sm font-semibold text-gray-900 dark:text-white mb-1">No providers configured</h4>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mb-4 max-w-sm">Configure Flutterwave as your payment provider to start accepting payments.</p>
                            <a href="{{ route('admin.providers.create') }}"
                               class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg transition-colors shadow-sm">
                                <i class="fas fa-plus mr-2"></i> Add Flutterwave Provider
                            </a>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
