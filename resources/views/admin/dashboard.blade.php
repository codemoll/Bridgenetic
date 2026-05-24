@extends('layouts.admin')
@section('title', 'Dashboard')

@section('content')
{{-- Stats Cards Row --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 mb-6">
    @include('admin.partials.stats-card', [
        'title' => 'Total Volume (This Week)',
        'value' => '₦' . number_format($stats['totalVolume'], 2),
        'icon'  => 'fas fa-chart-line',
        'color' => 'blue',
        'trend' => $stats['volumeTrend'],
        'trendLabel' => 'from last week',
    ])
    @include('admin.partials.stats-card', [
        'title' => 'Total Transactions',
        'value' => number_format($stats['totalTransactions']),
        'icon'  => 'fas fa-exchange-alt',
        'color' => 'purple',
        'trend' => $stats['transactionsTrend'],
        'trendLabel' => 'from last week',
    ])
    @include('admin.partials.stats-card', [
        'title' => 'Total Merchants',
        'value' => number_format($stats['totalMerchants']),
        'icon'  => 'fas fa-store',
        'color' => 'teal',
        'trend' => $stats['merchantsTrend'],
        'trendLabel' => 'from last week',
    ])
    @include('admin.partials.stats-card', [
        'title' => 'Successful Deposits',
        'value' => number_format($stats['successfulDeposits']['count']),
        'icon'  => 'fas fa-arrow-down',
        'color' => 'green',
        'trend' => null,
        'subtitle' => $stats['successfulDeposits']['rate'] . '% success rate',
    ])
    @include('admin.partials.stats-card', [
        'title' => 'Pending Withdrawals',
        'value' => '₦' . number_format($stats['pendingWithdrawals']['amount'], 2),
        'icon'  => 'fas fa-clock',
        'color' => 'amber',
        'trend' => null,
        'subtitle' => $stats['pendingWithdrawals']['count'] . ' requests',
    ])
    @include('admin.partials.stats-card', [
        'title' => 'Platform Revenue',
        'value' => '₦' . number_format($stats['platformRevenue'], 2),
        'icon'  => 'fas fa-coins',
        'color' => 'purple',
        'trend' => $stats['revenueTrend'],
        'trendLabel' => 'from last week',
    ])
</div>

{{-- Row 2: Overview Chart + Recent Transactions (60/40 split) --}}
<div class="grid grid-cols-1 lg:grid-cols-5 gap-6 mb-6">
    {{-- Overview Chart (3/5 = 60%) --}}
    <div class="lg:col-span-3 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 border-t-2 border-t-indigo-500 p-6">
        <div class="flex items-center justify-between mb-4">
            <div class="flex items-center gap-3">
                <h3 class="text-base font-semibold text-gray-900 dark:text-white">Overview Chart</h3>
                <div class="flex items-center gap-4 ml-4">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-indigo-500"></span>
                        <span class="text-xs text-gray-500 dark:text-gray-400">Volume (₦)</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-green-500"></span>
                        <span class="text-xs text-gray-500 dark:text-gray-400">Transactions</span>
                    </div>
                </div>
            </div>
            <span class="text-xs font-medium text-gray-500 dark:text-gray-400 bg-gray-100 dark:bg-gray-700 px-2.5 py-1 rounded-md">This Week</span>
        </div>
        <div class="relative" style="height: 280px;">
            <canvas id="overviewChart"></canvas>
        </div>
    </div>

    {{-- Recent Transactions (2/5 = 40%) --}}
    <div class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 border-t-2 border-t-blue-500">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
            <h3 class="text-base font-semibold text-gray-900 dark:text-white">Recent Transactions</h3>
            <a href="{{ route('admin.transactions.index') }}" class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:text-indigo-700">View all &rsaquo;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-700/30">
                    <tr>
                        <th class="px-4 py-2.5 text-left text-[11px] font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Reference</th>
                        <th class="px-4 py-2.5 text-left text-[11px] font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Merchant</th>
                        <th class="px-4 py-2.5 text-left text-[11px] font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Amount</th>
                        <th class="px-4 py-2.5 text-left text-[11px] font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Type</th>
                        <th class="px-4 py-2.5 text-left text-[11px] font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                        <th class="px-4 py-2.5 text-left text-[11px] font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Time</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($recentTransactions as $txn)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/20">
                        <td class="px-4 py-2.5 text-xs font-mono text-gray-700 dark:text-gray-300">{{ Str::limit($txn->transaction_reference, 12) }}</td>
                        <td class="px-4 py-2.5">
                            <div class="flex items-center gap-2">
                                @php
                                    $merchantColors = ['bg-indigo-500', 'bg-teal-500', 'bg-purple-500', 'bg-pink-500', 'bg-amber-500'];
                                    $mColor = $merchantColors[$loop->index % count($merchantColors)];
                                @endphp
                                <div class="w-6 h-6 rounded-full {{ $mColor }} flex items-center justify-center text-white text-[10px] font-semibold flex-shrink-0">
                                    {{ strtoupper(substr($txn->merchant->business_name ?? 'M', 0, 1)) }}
                                </div>
                                <span class="text-xs text-gray-700 dark:text-gray-300 truncate max-w-[80px]">{{ $txn->merchant->business_name ?? 'N/A' }}</span>
                            </div>
                        </td>
                        <td class="px-4 py-2.5 text-xs font-semibold text-gray-900 dark:text-white">₦{{ number_format($txn->amount, 2) }}</td>
                        <td class="px-4 py-2.5">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium
                                {{ ($txn->type ?? 'deposit') === 'deposit' ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400' : 'bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400' }}">
                                {{ ucfirst($txn->type ?? 'deposit') }}
                            </span>
                        </td>
                        <td class="px-4 py-2.5">
                            @php
                                $statusStyles = [
                                    'successful' => 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400',
                                    'pending' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
                                    'failed' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',
                                    'processing' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400',
                                ];
                            @endphp
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium {{ $statusStyles[$txn->status] ?? $statusStyles['pending'] }}">
                                {{ ucfirst($txn->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-2.5 text-[11px] text-gray-500 dark:text-gray-400">{{ $txn->created_at->format('H:i') }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-xs text-gray-500 dark:text-gray-400">No transactions found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Row 3: Top Merchants + Withdrawals Overview + System Health --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    {{-- Top Merchants --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 border-t-2 border-t-teal-500">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
            <h3 class="text-base font-semibold text-gray-900 dark:text-white">Top Merchants</h3>
            <a href="{{ route('admin.merchants.index') }}" class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:text-indigo-700">View all &rsaquo;</a>
        </div>
        <div class="p-4">
            <table class="w-full">
                <thead>
                    <tr>
                        <th class="pb-2 text-left text-[11px] font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Merchant</th>
                        <th class="pb-2 text-right text-[11px] font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Total Volume</th>
                        <th class="pb-2 text-right text-[11px] font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Txns</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($topMerchants as $merchant)
                    @php
                        $colors = ['bg-indigo-500', 'bg-teal-500', 'bg-purple-500', 'bg-pink-500', 'bg-amber-500'];
                        $bgColor = $colors[$loop->index % count($colors)];
                    @endphp
                    <tr>
                        <td class="py-2.5">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-full {{ $bgColor }} flex items-center justify-center text-white text-xs font-semibold flex-shrink-0">
                                    {{ strtoupper(substr($merchant->business_name ?? 'M', 0, 2)) }}
                                </div>
                                <span class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ $merchant->business_name }}</span>
                            </div>
                        </td>
                        <td class="py-2.5 text-right text-sm font-semibold text-gray-900 dark:text-white">₦{{ number_format($merchant->total_volume, 0) }}</td>
                        <td class="py-2.5 text-right text-sm text-gray-500 dark:text-gray-400">{{ number_format($merchant->transaction_count) }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="3" class="py-6 text-center text-xs text-gray-500 dark:text-gray-400">No merchant data available.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Withdrawals Overview (Doughnut) --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 border-t-2 border-t-purple-500 p-5">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-semibold text-gray-900 dark:text-white">Withdrawals Overview</h3>
            <a href="{{ route('admin.withdrawals.index') }}" class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:text-indigo-700">View all &rsaquo;</a>
        </div>
        <div class="flex items-center gap-4">
            <div class="relative w-40 h-40 flex-shrink-0">
                <canvas id="withdrawalsChart"></canvas>
                <div class="absolute inset-0 flex flex-col items-center justify-center">
                    <span class="text-lg font-bold text-gray-900 dark:text-white">₦{{ $withdrawalTotal >= 1000000 ? number_format($withdrawalTotal / 1000000, 1) . 'M' : number_format($withdrawalTotal / 1000, 0) . 'K' }}</span>
                    <span class="text-[10px] text-gray-500 dark:text-gray-400">Total</span>
                </div>
            </div>
            <div class="flex-1 space-y-2.5">
                @php
                    $wdStatusConfig = [
                        'pending' => ['color' => 'bg-blue-500', 'label' => 'Pending'],
                        'processing' => ['color' => 'bg-purple-500', 'label' => 'Processing'],
                        'successful' => ['color' => 'bg-green-500', 'label' => 'Successful'],
                        'failed' => ['color' => 'bg-red-500', 'label' => 'Failed'],
                        'rejected' => ['color' => 'bg-gray-400', 'label' => 'Rejected'],
                    ];
                @endphp
                @foreach($wdStatusConfig as $status => $config)
                    @if(isset($withdrawalDistribution[$status]))
                    @php
                        $pct = $withdrawalTotal > 0 ? round(($withdrawalDistribution[$status]->total_amount / $withdrawalTotal) * 100, 1) : 0;
                    @endphp
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full {{ $config['color'] }}"></span>
                            <span class="text-xs text-gray-600 dark:text-gray-300">{{ $config['label'] }}</span>
                        </div>
                        <div class="text-right">
                            <span class="text-xs font-semibold text-gray-900 dark:text-white">₦{{ number_format($withdrawalDistribution[$status]->total_amount, 0) }}</span>
                            <span class="text-[10px] text-gray-400 ml-1">({{ $pct }}%)</span>
                        </div>
                    </div>
                    @endif
                @endforeach
            </div>
        </div>
    </div>

    {{-- System Health --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 border-t-2 border-t-green-500 p-5">
        <h3 class="text-base font-semibold text-gray-900 dark:text-white mb-4">System Health</h3>
        <div class="space-y-3.5">
            @foreach($systemHealth as $check)
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-gray-100 dark:bg-gray-700 flex items-center justify-center">
                        <i class="{{ $check['icon'] }} text-sm text-gray-600 dark:text-gray-400"></i>
                    </div>
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ $check['name'] }}</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs text-gray-500 dark:text-gray-400">{{ $check['metric'] }}</span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium
                        {{ $check['status'] === 'operational' ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400' : ($check['status'] === 'degraded' ? 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400' : 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400') }}">
                        {{ ucfirst($check['status']) }}
                    </span>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>

{{-- Row 4: Provider Status + Recent Activity + Quick Actions --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Provider Status --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 border-t-2 border-t-cyan-500">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
            <h3 class="text-base font-semibold text-gray-900 dark:text-white">Provider Status</h3>
            <a href="{{ route('admin.providers.index') }}" class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:text-indigo-700">View all &rsaquo;</a>
        </div>
        <div class="p-4">
            <table class="w-full">
                <thead>
                    <tr>
                        <th class="pb-2 text-left text-[11px] font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Provider</th>
                        <th class="pb-2 text-center text-[11px] font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                        <th class="pb-2 text-right text-[11px] font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Uptime</th>
                        <th class="pb-2 text-right text-[11px] font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Response</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($providerStatus as $provider)
                    @php
                        $pColors = ['bg-teal-500', 'bg-indigo-500', 'bg-purple-500', 'bg-pink-500'];
                        $pColor = $pColors[$loop->index % count($pColors)];
                    @endphp
                    <tr>
                        <td class="py-2.5">
                            <div class="flex items-center gap-2">
                                <div class="w-7 h-7 rounded-full {{ $pColor }} flex items-center justify-center text-white text-[10px] font-semibold flex-shrink-0">
                                    {{ strtoupper(substr($provider->name, 0, 2)) }}
                                </div>
                                <span class="text-sm font-medium text-gray-900 dark:text-white">{{ $provider->name }}</span>
                            </div>
                        </td>
                        <td class="py-2.5 text-center">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium
                                {{ ($provider->status ?? 'operational') === 'operational' ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400' : 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400' }}">
                                {{ ucfirst($provider->status ?? 'Active') }}
                            </span>
                        </td>
                        <td class="py-2.5 text-right text-sm text-gray-700 dark:text-gray-300">{{ number_format($provider->uptime_percentage ?? 99.9, 1) }}%</td>
                        <td class="py-2.5 text-right text-sm text-gray-500 dark:text-gray-400">{{ $provider->avg_response_time ?? 'N/A' }}ms</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="py-6 text-center text-xs text-gray-500 dark:text-gray-400">No providers configured.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Recent Activity Timeline --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 border-t-2 border-t-amber-500">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
            <h3 class="text-base font-semibold text-gray-900 dark:text-white">Recent Activity</h3>
            <a href="{{ route('admin.audit-logs.index') }}" class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:text-indigo-700">View all &rsaquo;</a>
        </div>
        <div class="p-4">
            <div class="relative">
                <div class="absolute left-3.5 top-2 bottom-2 w-0.5 bg-gray-200 dark:bg-gray-700"></div>
                <div class="space-y-4">
                    @php
                        $activityColors = [
                            'kyc_approved' => 'bg-green-500',
                            'kyc_rejected' => 'bg-red-500',
                            'status_change' => 'bg-blue-500',
                            'withdrawal_approved' => 'bg-green-500',
                            'withdrawal_rejected' => 'bg-red-500',
                            'login' => 'bg-blue-500',
                            'settings_updated' => 'bg-amber-500',
                        ];
                        $defaultColors = ['bg-green-500', 'bg-blue-500', 'bg-amber-500', 'bg-red-500', 'bg-purple-500'];
                    @endphp
                    @forelse($recentAuditLogs->take(6) as $log)
                    @php
                        $dotColor = $activityColors[$log->action] ?? $defaultColors[$loop->index % count($defaultColors)];
                    @endphp
                    <div class="relative flex items-start gap-3 pl-8">
                        <div class="absolute left-2 top-1 w-3 h-3 rounded-full {{ $dotColor }} border-2 border-white dark:border-gray-800"></div>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs text-gray-800 dark:text-gray-200 leading-relaxed">
                                <span class="font-medium">{{ ucfirst(str_replace('_', ' ', $log->action ?? 'action')) }}</span>
                                @if($log->auditable_type)
                                    <span class="text-gray-500 dark:text-gray-400">on {{ class_basename($log->auditable_type) }}</span>
                                    @if($log->auditable_id)
                                        <span class="text-gray-400 dark:text-gray-500">#{{ $log->auditable_id }}</span>
                                    @endif
                                @endif
                            </p>
                            <p class="text-[10px] text-gray-400 dark:text-gray-500 mt-0.5">{{ $log->created_at->diffForHumans() }}</p>
                        </div>
                    </div>
                    @empty
                    <p class="text-xs text-gray-500 dark:text-gray-400 text-center py-4 pl-8">No recent activity.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Quick Actions --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 border-t-2 border-t-indigo-500 p-5">
        <h3 class="text-base font-semibold text-gray-900 dark:text-white mb-4">Quick Actions</h3>
        <div class="space-y-2.5">
            <a href="{{ route('admin.kyc.index') }}"
               class="flex items-center gap-3 p-3 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors group">
                <div class="w-10 h-10 rounded-full bg-green-100 dark:bg-green-900/30 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-user-check text-green-600 dark:text-green-400"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-900 dark:text-white">Approve Merchants</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Review KYC submissions</p>
                </div>
                <svg class="w-4 h-4 text-gray-400 group-hover:text-gray-600 dark:group-hover:text-gray-300 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </a>

            <a href="{{ route('admin.withdrawals.index') }}"
               class="flex items-center gap-3 p-3 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors group">
                <div class="w-10 h-10 rounded-full bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-money-bill-wave text-amber-600 dark:text-amber-400"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-900 dark:text-white">Review Withdrawals</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Pending withdrawal requests</p>
                </div>
                <svg class="w-4 h-4 text-gray-400 group-hover:text-gray-600 dark:group-hover:text-gray-300 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </a>

            <a href="{{ route('admin.disputes.index') }}"
               class="flex items-center gap-3 p-3 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors group">
                <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-exclamation-triangle text-red-600 dark:text-red-400"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-900 dark:text-white">View Disputes</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Open disputes & chargebacks</p>
                </div>
                <svg class="w-4 h-4 text-gray-400 group-hover:text-gray-600 dark:group-hover:text-gray-300 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </a>

            <a href="{{ route('admin.settings') }}"
               class="flex items-center gap-3 p-3 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors group">
                <div class="w-10 h-10 rounded-full bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-cog text-indigo-600 dark:text-indigo-400"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-900 dark:text-white">System Settings</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Configure platform settings</p>
                </div>
                <svg class="w-4 h-4 text-gray-400 group-hover:text-gray-600 dark:group-hover:text-gray-300 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </a>

            <a href="{{ route('admin.reports.index') }}"
               class="flex items-center gap-3 p-3 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors group">
                <div class="w-10 h-10 rounded-full bg-purple-100 dark:bg-purple-900/30 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-chart-bar text-purple-600 dark:text-purple-400"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-900 dark:text-white">Generate Report</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Analytics & exports</p>
                </div>
                <svg class="w-4 h-4 text-gray-400 group-hover:text-gray-600 dark:group-hover:text-gray-300 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const isDark = document.documentElement.classList.contains('dark');
    const gridColor = isDark ? 'rgba(75, 85, 99, 0.3)' : 'rgba(229, 231, 235, 0.8)';
    const textColor = isDark ? '#9ca3af' : '#6b7280';

    // Overview Line/Area Chart
    const overviewCtx = document.getElementById('overviewChart');
    if (overviewCtx) {
        new Chart(overviewCtx.getContext('2d'), {
            type: 'line',
            data: {
                labels: @json($chartData['labels']),
                datasets: [
                    {
                        label: 'Volume (₦)',
                        data: @json($chartData['volumes']),
                        borderColor: 'rgb(99, 102, 241)',
                        backgroundColor: 'rgba(99, 102, 241, 0.08)',
                        fill: true,
                        tension: 0.4,
                        borderWidth: 2,
                        pointRadius: 3,
                        pointBackgroundColor: 'rgb(99, 102, 241)',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        yAxisID: 'y',
                    },
                    {
                        label: 'Transactions',
                        data: @json($chartData['counts']),
                        borderColor: 'rgb(34, 197, 94)',
                        backgroundColor: 'rgba(34, 197, 94, 0.05)',
                        fill: false,
                        tension: 0.4,
                        borderWidth: 2,
                        pointRadius: 3,
                        pointBackgroundColor: 'rgb(34, 197, 94)',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        yAxisID: 'y1',
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        display: false,
                    },
                    tooltip: {
                        backgroundColor: isDark ? '#1f2937' : '#fff',
                        titleColor: isDark ? '#f3f4f6' : '#111827',
                        bodyColor: isDark ? '#d1d5db' : '#4b5563',
                        borderColor: isDark ? '#374151' : '#e5e7eb',
                        borderWidth: 1,
                        padding: 12,
                        cornerRadius: 8,
                        callbacks: {
                            label: function(context) {
                                if (context.datasetIndex === 0) {
                                    return 'Volume: ₦' + context.parsed.y.toLocaleString();
                                }
                                return 'Transactions: ' + context.parsed.y.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { color: gridColor, drawBorder: false },
                        ticks: { color: textColor, font: { size: 11 } }
                    },
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        grid: { color: gridColor, drawBorder: false },
                        ticks: {
                            color: textColor,
                            font: { size: 11 },
                            callback: function(value) {
                                if (value >= 1000000000) return '₦' + (value / 1000000000).toFixed(1) + 'B';
                                if (value >= 1000000) return '₦' + (value / 1000000).toFixed(0) + 'M';
                                if (value >= 1000) return '₦' + (value / 1000).toFixed(0) + 'K';
                                return '₦' + value;
                            }
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        grid: { drawOnChartArea: false, drawBorder: false },
                        ticks: {
                            color: textColor,
                            font: { size: 11 },
                            callback: function(value) {
                                if (value >= 1000) return (value / 1000).toFixed(1) + 'K';
                                return value;
                            }
                        }
                    }
                }
            }
        });
    }

    // Withdrawals Doughnut Chart
    const withdrawalCtx = document.getElementById('withdrawalsChart');
    if (withdrawalCtx) {
        const withdrawalData = @json($withdrawalDistribution);
        const statusLabels = [];
        const statusAmounts = [];
        const statusBgColors = {
            'pending': 'rgba(59, 130, 246, 0.85)',
            'processing': 'rgba(139, 92, 246, 0.85)',
            'successful': 'rgba(34, 197, 94, 0.85)',
            'failed': 'rgba(239, 68, 68, 0.85)',
            'rejected': 'rgba(156, 163, 175, 0.85)',
        };
        const bgColors = [];

        Object.keys(withdrawalData).forEach(function(status) {
            statusLabels.push(status.charAt(0).toUpperCase() + status.slice(1).replace('_', ' '));
            statusAmounts.push(parseFloat(withdrawalData[status].total_amount));
            bgColors.push(statusBgColors[status] || 'rgba(156, 163, 175, 0.85)');
        });

        if (statusAmounts.length > 0 && statusAmounts.some(v => v > 0)) {
            new Chart(withdrawalCtx.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: statusLabels,
                    datasets: [{
                        data: statusAmounts,
                        backgroundColor: bgColors,
                        borderWidth: 0,
                        hoverOffset: 4,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    cutout: '70%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: isDark ? '#1f2937' : '#fff',
                            titleColor: isDark ? '#f3f4f6' : '#111827',
                            bodyColor: isDark ? '#d1d5db' : '#4b5563',
                            borderColor: isDark ? '#374151' : '#e5e7eb',
                            borderWidth: 1,
                            padding: 10,
                            cornerRadius: 8,
                            callbacks: {
                                label: function(context) {
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = ((context.parsed / total) * 100).toFixed(1);
                                    return context.label + ': ₦' + context.parsed.toLocaleString() + ' (' + percentage + '%)';
                                }
                            }
                        }
                    }
                }
            });
        }
    }
});
</script>
@endpush
