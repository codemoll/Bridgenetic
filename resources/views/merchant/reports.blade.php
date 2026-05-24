@extends('layouts.merchant')
@section('title', 'Reports & Analytics')

@section('content')
<!-- Page Header -->
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white font-display">Reports & Analytics</h1>
        <p class="text-sm text-gray-400 mt-1">Insights and performance metrics for your business.</p>
    </div>
    <div class="mt-4 sm:mt-0">
        <a href="{{ route('merchant.reports.download', ['period' => $period, 'date_from' => request('date_from'), 'date_to' => request('date_to')]) }}"
           class="inline-flex items-center px-4 py-2 bg-gradient-to-r from-purple-600 to-blue-500 text-white text-sm font-medium rounded-lg hover:from-purple-700 hover:to-blue-600 transition-all shadow-lg shadow-purple-500/20">
            <i class="fa-solid fa-file-pdf mr-2"></i>
            Download PDF
        </a>
    </div>
</div>

<!-- Date Range Selector -->
<div x-data="{ showCustom: {{ $period === 'custom' ? 'true' : 'false' }} }" class="mb-6">
    <div class="flex flex-wrap items-center gap-2 mb-3">
        @php
            $periods = [
                '7' => '7 Days',
                '30' => '30 Days',
                '90' => '90 Days',
            ];
        @endphp
        @foreach($periods as $value => $label)
            <a href="{{ route('merchant.reports', ['period' => $value]) }}"
               @click="showCustom = false"
               class="px-4 py-2 rounded-lg text-sm font-medium transition-all duration-150
                   {{ $period == $value
                       ? 'bg-gradient-to-r from-purple-600 to-blue-500 text-white shadow-lg shadow-purple-500/20'
                       : 'bg-white/[0.03] border border-white/[0.08] text-gray-400 hover:text-white hover:border-white/[0.15]' }}">
                {{ $label }}
            </a>
        @endforeach
        <button @click="showCustom = !showCustom"
                class="px-4 py-2 rounded-lg text-sm font-medium transition-all duration-150
                    {{ $period === 'custom'
                        ? 'bg-gradient-to-r from-purple-600 to-blue-500 text-white shadow-lg shadow-purple-500/20'
                        : 'bg-white/[0.03] border border-white/[0.08] text-gray-400 hover:text-white hover:border-white/[0.15]' }}">
            <i class="fa-solid fa-calendar-days mr-1"></i> Custom
        </button>
    </div>

    <!-- Custom Date Range Form -->
    <div x-show="showCustom" x-transition class="bg-white/[0.03] border border-white/[0.08] rounded-xl p-4">
        <form method="GET" action="{{ route('merchant.reports') }}" class="flex flex-wrap items-end gap-3">
            <input type="hidden" name="period" value="custom">
            <div>
                <label class="block text-xs text-gray-400 mb-1">From</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}"
                       class="bg-white/[0.05] border border-white/[0.1] rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-purple-500">
            </div>
            <div>
                <label class="block text-xs text-gray-400 mb-1">To</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}"
                       class="bg-white/[0.05] border border-white/[0.1] rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-purple-500">
            </div>
            <button type="submit"
                    class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white text-sm font-medium rounded-lg transition-colors">
                Apply
            </button>
        </form>
    </div>
</div>

<!-- Stats Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
    <x-merchant.stat-card
        title="Total Revenue"
        value="₦{{ number_format($stats['total_revenue'], 2) }}"
        icon="fa-solid fa-arrow-trend-up"
        color="green"
    />
    <x-merchant.stat-card
        title="Total Fees"
        value="₦{{ number_format($stats['total_fees'], 2) }}"
        icon="fa-solid fa-receipt"
        color="purple"
    />
    <x-merchant.stat-card
        title="Net Revenue"
        value="₦{{ number_format($stats['net_revenue'], 2) }}"
        icon="fa-solid fa-coins"
        color="blue"
    />
    <x-merchant.stat-card
        title="Success Rate"
        value="{{ $stats['success_rate'] }}%"
        icon="fa-solid fa-chart-pie"
        color="cyan"
    />
</div>

@if($stats['total_revenue'] == 0 && $statusDistribution['successful'] == 0 && $statusDistribution['pending'] == 0 && $statusDistribution['failed'] == 0)
    <!-- Empty State -->
    <x-merchant.empty-state
        icon="fa-solid fa-chart-bar"
        title="No data for this period"
        message="There are no transactions or activity to report for the selected time period. Try selecting a different period or wait for new transactions."
    />
@else

<!-- Charts Row: Line Chart + Pie Chart -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    <!-- Daily Volume Line Chart -->
    <div class="lg:col-span-2 bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-semibold text-white">Daily Volume</h3>
            <span class="text-xs text-gray-500">Revenue over time</span>
        </div>
        <div class="relative h-[280px]">
            <canvas id="dailyVolumeChart"></canvas>
        </div>
    </div>

    <!-- Status Distribution Pie Chart -->
    <div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-semibold text-white">Status Distribution</h3>
        </div>
        <div class="relative h-[280px] flex items-center justify-center">
            <canvas id="statusChart"></canvas>
        </div>
        <div class="flex justify-center gap-4 mt-4">
            <div class="flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                <span class="text-xs text-gray-400">Successful ({{ $statusDistribution['successful'] }})</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                <span class="text-xs text-gray-400">Pending ({{ $statusDistribution['pending'] }})</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-red-500"></span>
                <span class="text-xs text-gray-400">Failed ({{ $statusDistribution['failed'] }})</span>
            </div>
        </div>
    </div>
</div>

<!-- Provider Breakdown Bar Chart -->
@if(!empty($providerBreakdown))
<div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl p-6 mb-6">
    <div class="flex items-center justify-between mb-4">
        <h3 class="text-sm font-semibold text-white">Revenue by Provider</h3>
        <span class="text-xs text-gray-500">Successful deposits breakdown</span>
    </div>
    <div class="relative h-[250px]">
        <canvas id="providerChart"></canvas>
    </div>
</div>
@endif

<!-- Top Customers Table -->
@if($topCustomers->isNotEmpty())
<div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl p-6 mb-6">
    <h3 class="text-sm font-semibold text-white mb-4">Top 10 Customers</h3>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="border-b border-white/[0.06]">
                    <th class="text-left text-xs font-medium text-gray-500 pb-3">#</th>
                    <th class="text-left text-xs font-medium text-gray-500 pb-3">Customer Name</th>
                    <th class="text-right text-xs font-medium text-gray-500 pb-3">Total Deposits (₦)</th>
                    <th class="text-right text-xs font-medium text-gray-500 pb-3">Transactions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($topCustomers as $index => $customer)
                <tr class="border-b border-white/[0.04] last:border-0">
                    <td class="py-3">
                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full text-[10px] font-bold
                            {{ $index < 3 ? 'bg-purple-500/20 text-purple-300' : 'bg-white/[0.05] text-gray-400' }}">
                            {{ $index + 1 }}
                        </span>
                    </td>
                    <td class="py-3">
                        <span class="text-sm text-white">{{ $customer->customer_name }}</span>
                    </td>
                    <td class="py-3 text-right">
                        <span class="text-sm font-medium text-white">₦{{ number_format($customer->total_deposits, 2) }}</span>
                    </td>
                    <td class="py-3 text-right">
                        <span class="text-sm text-gray-400">{{ number_format($customer->transaction_count) }}</span>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const dailyVolumesData = @json($dailyVolumes);
    const providerData = @json($providerBreakdown);
    const statusData = @json($statusDistribution);

    // Dark theme defaults for Chart.js
    Chart.defaults.color = '#9ca3af';
    Chart.defaults.borderColor = 'rgba(255, 255, 255, 0.04)';

    // Daily Volume Line Chart
    const lineCtx = document.getElementById('dailyVolumeChart');
    if (lineCtx && dailyVolumesData.length > 0) {
        const ctx = lineCtx.getContext('2d');
        const gradient = ctx.createLinearGradient(0, 0, 0, 280);
        gradient.addColorStop(0, 'rgba(139, 92, 246, 0.3)');
        gradient.addColorStop(1, 'rgba(139, 92, 246, 0.0)');

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: dailyVolumesData.map(d => d.date),
                datasets: [{
                    label: 'Revenue (₦)',
                    data: dailyVolumesData.map(d => d.total),
                    borderColor: '#8b5cf6',
                    backgroundColor: gradient,
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4,
                    pointRadius: dailyVolumesData.length > 30 ? 0 : 3,
                    pointHoverRadius: 5,
                    pointBackgroundColor: '#8b5cf6',
                    pointBorderColor: '#1f2937',
                    pointBorderWidth: 2,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { intersect: false, mode: 'index' },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#1f1f3a',
                        titleColor: '#fff',
                        bodyColor: '#a5b4fc',
                        borderColor: 'rgba(139, 92, 246, 0.3)',
                        borderWidth: 1,
                        padding: 10,
                        callbacks: {
                            label: function(context) {
                                return '₦' + context.parsed.y.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: {
                            color: '#6b7280',
                            font: { size: 10 },
                            maxRotation: 45,
                            maxTicksLimit: 15
                        },
                        border: { display: false }
                    },
                    y: {
                        grid: { color: 'rgba(255,255,255,0.04)' },
                        ticks: {
                            color: '#6b7280',
                            font: { size: 10 },
                            callback: function(value) {
                                if (value >= 1000000) return '₦' + (value / 1000000).toFixed(1) + 'M';
                                if (value >= 1000) return '₦' + (value / 1000).toFixed(0) + 'K';
                                return '₦' + value;
                            }
                        },
                        border: { display: false }
                    }
                }
            }
        });
    }

    // Status Distribution Doughnut Chart
    const statusCtx = document.getElementById('statusChart');
    if (statusCtx) {
        new Chart(statusCtx.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: ['Successful', 'Pending', 'Failed'],
                datasets: [{
                    data: [statusData.successful, statusData.pending, statusData.failed],
                    backgroundColor: ['#10b981', '#f59e0b', '#ef4444'],
                    borderColor: ['#065f46', '#78350f', '#7f1d1d'],
                    borderWidth: 1,
                    hoverOffset: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#1f1f3a',
                        titleColor: '#fff',
                        bodyColor: '#d1d5db',
                        borderColor: 'rgba(255,255,255,0.1)',
                        borderWidth: 1,
                        callbacks: {
                            label: function(context) {
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const pct = total > 0 ? ((context.parsed / total) * 100).toFixed(1) : 0;
                                return context.label + ': ' + context.parsed.toLocaleString() + ' (' + pct + '%)';
                            }
                        }
                    }
                }
            }
        });
    }

    // Provider Breakdown Bar Chart
    const providerCtx = document.getElementById('providerChart');
    if (providerCtx && providerData.length > 0) {
        const ctx = providerCtx.getContext('2d');
        const barGradient = ctx.createLinearGradient(0, 0, 0, 250);
        barGradient.addColorStop(0, 'rgba(99, 102, 241, 0.8)');
        barGradient.addColorStop(1, 'rgba(59, 130, 246, 0.6)');

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: providerData.map(d => d.provider || 'Unknown'),
                datasets: [{
                    label: 'Revenue (₦)',
                    data: providerData.map(d => d.total_amount),
                    backgroundColor: barGradient,
                    borderColor: 'rgba(99, 102, 241, 1)',
                    borderWidth: 1,
                    borderRadius: 6,
                    borderSkipped: false,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#1f1f3a',
                        titleColor: '#fff',
                        bodyColor: '#a5b4fc',
                        borderColor: 'rgba(99, 102, 241, 0.3)',
                        borderWidth: 1,
                        callbacks: {
                            label: function(context) {
                                return '₦' + context.parsed.y.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#6b7280', font: { size: 11 } },
                        border: { display: false }
                    },
                    y: {
                        grid: { color: 'rgba(255,255,255,0.04)' },
                        ticks: {
                            color: '#6b7280',
                            font: { size: 10 },
                            callback: function(value) {
                                if (value >= 1000000) return '₦' + (value / 1000000).toFixed(1) + 'M';
                                if (value >= 1000) return '₦' + (value / 1000).toFixed(0) + 'K';
                                return '₦' + value;
                            }
                        },
                        border: { display: false }
                    }
                }
            }
        });
    }
});
</script>
@endpush
