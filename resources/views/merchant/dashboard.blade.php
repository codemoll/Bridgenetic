@extends('layouts.merchant')
@section('title', 'Dashboard')

@section('content')
<!-- KYC Status Banner -->
<x-kyc-banner :kycStatus="$merchant->kyc_status" :rejectionReason="$merchant->kyc?->rejection_reason" />

<!-- Greeting & Date -->
<div class="flex items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white font-display">Welcome back, {{ explode(' ', $merchant->business_name)[0] }} 👋</h1>
        <p class="text-sm text-gray-400 mt-1">Here's what's happening with your business today.</p>
    </div>
    <div class="hidden md:flex items-center px-4 py-2 bg-white/[0.03] border border-white/[0.08] backdrop-blur-xl rounded-lg text-sm text-gray-400">
        <i class="fas fa-calendar mr-2 text-gray-500"></i>
        {{ now()->format('M d, Y') }}
    </div>
</div>

@if($isEmpty)
    <!-- Empty State -->
    <x-merchant.empty-state
        icon="fa-solid fa-rocket"
        title="Welcome to Bridgenetic!"
        message="Get started by creating your first virtual account or exploring the API documentation to integrate payments into your application."
        :actionUrl="route('merchant.virtual-accounts')"
        actionLabel="Create Virtual Account"
    />
@else

<!-- Stat Cards Grid -->
<div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4 mb-6">
    <x-merchant.stat-card
        title="Total Balance"
        value="₦{{ number_format($stats['total_balance'], 2) }}"
        icon="fa-solid fa-wallet"
        color="purple"
    />
    <x-merchant.stat-card
        title="Total Deposits"
        value="₦{{ number_format($stats['total_deposits'], 2) }}"
        icon="fa-solid fa-arrow-down"
        color="green"
    />
    <x-merchant.stat-card
        title="Total Withdrawn"
        value="₦{{ number_format($stats['total_withdrawn'], 2) }}"
        icon="fa-solid fa-arrow-up"
        color="blue"
    />
    <x-merchant.stat-card
        title="Pending Withdrawals"
        value="₦{{ number_format($stats['pending_withdrawals'], 2) }}"
        icon="fa-solid fa-clock"
        color="cyan"
    />
    <x-merchant.stat-card
        title="Virtual Accounts"
        value="{{ $stats['virtual_accounts_count'] }}"
        icon="fa-solid fa-university"
        color="purple"
    />
    <x-merchant.stat-card
        title="Customers"
        value="{{ $stats['customers_count'] }}"
        icon="fa-solid fa-users"
        color="blue"
    />
</div>

<!-- Charts Row: Deposits Bar Chart + VA Donut -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    <!-- Deposits Overview Bar Chart -->
    <div class="lg:col-span-2 bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl p-6" x-data="depositsChart()">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-sm font-semibold text-white">Deposits Overview</h3>
            <select x-model="period" @change="updateChart()"
                    class="text-xs border border-white/[0.1] rounded-lg px-3 py-1.5 text-gray-300 bg-white/[0.05] focus:outline-none focus:border-purple-500">
                <option value="week">This Week</option>
                <option value="month">This Month</option>
                <option value="30days">Last 30 Days</option>
            </select>
        </div>
        <div class="relative h-[240px]">
            <canvas id="depositsBarChart"></canvas>
        </div>
    </div>

    <!-- Virtual Accounts Donut Chart -->
    <div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-semibold text-white">Virtual Accounts</h3>
            <a href="{{ route('merchant.virtual-accounts') }}" class="text-xs text-purple-400 hover:text-purple-300 font-medium">View all →</a>
        </div>
        <div class="flex flex-col items-center">
            <div class="relative w-40 h-40 mb-4">
                <canvas id="vaDonutChart"></canvas>
                <div class="absolute inset-0 flex flex-col items-center justify-center">
                    <span class="text-2xl font-bold text-white">{{ $vaStatusCounts['active'] + $vaStatusCounts['pending'] + $vaStatusCounts['inactive'] }}</span>
                    <span class="text-xs text-gray-400">Total</span>
                </div>
            </div>
            <div class="w-full space-y-2">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <div class="w-2.5 h-2.5 rounded-full bg-purple-500"></div>
                        <span class="text-xs text-gray-400">Active</span>
                    </div>
                    <span class="text-xs font-semibold text-white">{{ $vaStatusCounts['active'] }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <div class="w-2.5 h-2.5 rounded-full bg-yellow-500"></div>
                        <span class="text-xs text-gray-400">Pending</span>
                    </div>
                    <span class="text-xs font-semibold text-white">{{ $vaStatusCounts['pending'] }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <div class="w-2.5 h-2.5 rounded-full bg-gray-500"></div>
                        <span class="text-xs text-gray-400">Inactive</span>
                    </div>
                    <span class="text-xs font-semibold text-white">{{ $vaStatusCounts['inactive'] }}</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activity Row: Deposits + Withdrawals -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- Recent Deposits -->
    <div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-semibold text-white">Recent Deposits</h3>
            <a href="{{ route('merchant.transactions') }}" class="text-xs text-purple-400 hover:text-purple-300 font-medium">View all →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-white/[0.06]">
                        <th class="text-left text-xs font-medium text-gray-500 pb-3">Payer</th>
                        <th class="text-left text-xs font-medium text-gray-500 pb-3">VA Number</th>
                        <th class="text-right text-xs font-medium text-gray-500 pb-3">Amount</th>
                        <th class="text-right text-xs font-medium text-gray-500 pb-3">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentDeposits as $deposit)
                    <tr class="border-b border-white/[0.04] last:border-0">
                        <td class="py-3">
                            <span class="text-sm text-white">{{ $deposit->payer_name ?? 'Unknown' }}</span>
                        </td>
                        <td class="py-3">
                            <span class="text-sm text-gray-400">{{ $deposit->virtualAccount->account_number ?? 'N/A' }}</span>
                        </td>
                        <td class="py-3 text-right">
                            <span class="text-sm font-medium text-white">₦{{ number_format($deposit->amount, 2) }}</span>
                        </td>
                        <td class="py-3 text-right">
                            @if($deposit->status === 'successful')
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-green-500/10 text-green-400">Successful</span>
                            @elseif($deposit->status === 'pending')
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-yellow-500/10 text-yellow-400">Pending</span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-red-500/10 text-red-400">Failed</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="py-6 text-center text-sm text-gray-500">No deposits yet</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Recent Withdrawals -->
    <div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-semibold text-white">Recent Withdrawals</h3>
            <a href="{{ route('merchant.withdrawals') }}" class="text-xs text-purple-400 hover:text-purple-300 font-medium">View all →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-white/[0.06]">
                        <th class="text-left text-xs font-medium text-gray-500 pb-3">Bank</th>
                        <th class="text-left text-xs font-medium text-gray-500 pb-3">Account No.</th>
                        <th class="text-right text-xs font-medium text-gray-500 pb-3">Amount</th>
                        <th class="text-right text-xs font-medium text-gray-500 pb-3">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentWithdrawals as $withdrawal)
                    <tr class="border-b border-white/[0.04] last:border-0">
                        <td class="py-3">
                            <span class="text-sm text-white">{{ $withdrawal->bank_name }}</span>
                        </td>
                        <td class="py-3">
                            <span class="text-sm text-gray-400">{{ $withdrawal->account_number }}</span>
                        </td>
                        <td class="py-3 text-right">
                            <span class="text-sm font-medium text-white">₦{{ number_format($withdrawal->amount, 2) }}</span>
                        </td>
                        <td class="py-3 text-right">
                            @if(in_array($withdrawal->status, ['successful', 'completed', 'approved']))
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-green-500/10 text-green-400">{{ ucfirst($withdrawal->status) }}</span>
                            @elseif($withdrawal->status === 'pending')
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-yellow-500/10 text-yellow-400">Pending</span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-red-500/10 text-red-400">{{ ucfirst($withdrawal->status) }}</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="py-6 text-center text-sm text-gray-500">No withdrawals yet</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- System Status -->
<div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl p-6 mb-6">
    <h3 class="text-sm font-semibold text-white mb-4">System Status</h3>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        @php
            $statusItems = [
                ['name' => 'Collections', 'key' => 'collections', 'icon' => 'fa-solid fa-check-circle'],
                ['name' => 'Webhooks', 'key' => 'webhooks', 'icon' => 'fa-solid fa-satellite-dish'],
                ['name' => 'API', 'key' => 'api', 'icon' => 'fa-solid fa-code'],
                ['name' => 'Withdrawals', 'key' => 'withdrawals', 'icon' => 'fa-solid fa-building-columns'],
            ];
        @endphp
        @foreach($statusItems as $item)
        <div class="flex items-center space-x-3 p-3 rounded-xl bg-white/[0.02] border border-white/[0.05]">
            <div class="w-2.5 h-2.5 rounded-full {{ $systemStatus[$item['key']] === 'Operational' ? 'bg-green-400' : 'bg-yellow-400' }}"></div>
            <div>
                <p class="text-sm font-medium text-white">{{ $item['name'] }}</p>
                <p class="text-xs text-gray-500">{{ $systemStatus[$item['key']] }}</p>
            </div>
        </div>
        @endforeach
    </div>
</div>

<!-- Quick Actions -->
<div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl p-6">
    <h3 class="text-sm font-semibold text-white mb-4">Quick Actions</h3>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('merchant.virtual-accounts') }}" class="flex items-center p-4 rounded-xl bg-white/[0.03] border border-white/[0.06] hover:border-purple-500/30 hover:bg-white/[0.05] transition group">
            <div class="w-10 h-10 bg-blue-500/10 rounded-lg flex items-center justify-center mr-3">
                <i class="fa-solid fa-plus text-blue-400 text-sm"></i>
            </div>
            <div>
                <p class="text-sm font-medium text-white group-hover:text-purple-300 transition">Create VA</p>
                <p class="text-xs text-gray-500">Generate new account</p>
            </div>
        </a>
        <a href="{{ route('merchant.withdrawals') }}" class="flex items-center p-4 rounded-xl bg-white/[0.03] border border-white/[0.06] hover:border-purple-500/30 hover:bg-white/[0.05] transition group">
            <div class="w-10 h-10 bg-green-500/10 rounded-lg flex items-center justify-center mr-3">
                <i class="fa-solid fa-money-bill-transfer text-green-400 text-sm"></i>
            </div>
            <div>
                <p class="text-sm font-medium text-white group-hover:text-purple-300 transition">Request Withdrawal</p>
                <p class="text-xs text-gray-500">Withdraw funds</p>
            </div>
        </a>
        <a href="{{ route('merchant.api-keys') }}" class="flex items-center p-4 rounded-xl bg-white/[0.03] border border-white/[0.06] hover:border-purple-500/30 hover:bg-white/[0.05] transition group">
            <div class="w-10 h-10 bg-purple-500/10 rounded-lg flex items-center justify-center mr-3">
                <i class="fa-solid fa-key text-purple-400 text-sm"></i>
            </div>
            <div>
                <p class="text-sm font-medium text-white group-hover:text-purple-300 transition">Generate API Key</p>
                <p class="text-xs text-gray-500">Create new API key</p>
            </div>
        </a>
        <a href="{{ route('merchant.api-docs') }}" class="flex items-center p-4 rounded-xl bg-white/[0.03] border border-white/[0.06] hover:border-purple-500/30 hover:bg-white/[0.05] transition group">
            <div class="w-10 h-10 bg-cyan-500/10 rounded-lg flex items-center justify-center mr-3">
                <i class="fa-solid fa-book text-cyan-400 text-sm"></i>
            </div>
            <div>
                <p class="text-sm font-medium text-white group-hover:text-purple-300 transition">View API Docs</p>
                <p class="text-xs text-gray-500">Integration guide</p>
            </div>
        </a>
    </div>
</div>

@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // --- Deposits Bar Chart ---
    const dailyDepositsData = @json($dailyDeposits);

    const depositsCtx = document.getElementById('depositsBarChart');
    if (depositsCtx) {
        const depositsChart = new Chart(depositsCtx.getContext('2d'), {
            type: 'bar',
            data: {
                labels: dailyDepositsData.map(d => d.label),
                datasets: [{
                    label: 'Deposits (₦)',
                    data: dailyDepositsData.map(d => d.total),
                    backgroundColor: 'rgba(91, 95, 245, 0.6)',
                    borderColor: 'rgba(91, 95, 245, 1)',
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
                        backgroundColor: '#1a1a3e',
                        titleColor: '#fff',
                        bodyColor: '#a5b4fc',
                        borderColor: 'rgba(255,255,255,0.1)',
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
                            font: { size: 11 },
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

        // Alpine.js period selector integration
        window.depositsChart = depositsChart;
    }

    // --- VA Donut Chart ---
    const vaCtx = document.getElementById('vaDonutChart');
    if (vaCtx) {
        const vaStatusCounts = @json($vaStatusCounts);
        new Chart(vaCtx.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: ['Active', 'Pending', 'Inactive'],
                datasets: [{
                    data: [vaStatusCounts.active, vaStatusCounts.pending, vaStatusCounts.inactive],
                    backgroundColor: [
                        'rgba(139, 92, 246, 0.8)',
                        'rgba(234, 179, 8, 0.8)',
                        'rgba(107, 114, 128, 0.6)'
                    ],
                    borderColor: [
                        'rgba(139, 92, 246, 1)',
                        'rgba(234, 179, 8, 1)',
                        'rgba(107, 114, 128, 1)'
                    ],
                    borderWidth: 1,
                    cutout: '70%',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#1a1a3e',
                        titleColor: '#fff',
                        bodyColor: '#a5b4fc',
                        borderColor: 'rgba(255,255,255,0.1)',
                        borderWidth: 1,
                    }
                }
            }
        });
    }
});

// Alpine.js component for deposits chart period selector
function depositsChart() {
    return {
        period: 'week',
        updateChart() {
            // In a full implementation, this would fetch new data via AJAX
            // For now, the chart uses the server-rendered data for the default period
            console.log('Period changed to:', this.period);
        }
    }
}
</script>
@endpush
