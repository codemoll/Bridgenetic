@extends('layouts.merchant')
@section('title', 'Wallet Ledger')

@section('content')
<div>
    <!-- Page Header with Breadcrumbs and Export Button -->
    <x-merchant.page-header title="Wallet Ledger" :breadcrumbs="[
        ['label' => 'Dashboard', 'url' => route('merchant.dashboard')],
        ['label' => 'Wallet Ledger'],
    ]">
        <x-slot:actions>
            <x-merchant.export-button :csvUrl="route('merchant.wallet-ledger.export', request()->query())" />
        </x-slot:actions>
    </x-merchant.page-header>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-merchant.stat-card
            title="Current Balance"
            :value="'₦' . number_format($stats['current_balance'], 2)"
            icon="fa-solid fa-wallet"
            color="purple"
        />
        <x-merchant.stat-card
            title="Total Credits"
            :value="'₦' . number_format($stats['total_credits'], 2)"
            icon="fa-solid fa-arrow-down"
            color="green"
        />
        <x-merchant.stat-card
            title="Total Debits"
            :value="'₦' . number_format($stats['total_debits'], 2)"
            icon="fa-solid fa-arrow-up"
            color="red"
        />
        <x-merchant.stat-card
            title="Entry Count"
            :value="number_format($stats['entry_count'])"
            icon="fa-solid fa-list-ol"
            color="cyan"
        />
    </div>

    <!-- Filter Panel -->
    <div class="glass-card rounded-2xl p-4 mb-6">
        <form method="GET" action="{{ route('merchant.wallet-ledger') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            <!-- Type Filter -->
            <div>
                <label class="block text-xs font-medium text-gray-400 mb-1.5">Type</label>
                <select name="type" class="w-full bg-white/[0.03] border border-white/[0.08] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-accent-purple/50 transition">
                    <option value="all" {{ request('type', 'all') === 'all' ? 'selected' : '' }}>All Types</option>
                    <option value="credit" {{ request('type') === 'credit' ? 'selected' : '' }}>Credit</option>
                    <option value="debit" {{ request('type') === 'debit' ? 'selected' : '' }}>Debit</option>
                </select>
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

            <!-- Min Amount -->
            <div>
                <label class="block text-xs font-medium text-gray-400 mb-1.5">Min Amount</label>
                <input type="number" name="min_amount" value="{{ request('min_amount') }}" placeholder="0.00" step="0.01" min="0"
                       class="w-full bg-white/[0.03] border border-white/[0.08] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-accent-purple/50 transition placeholder-gray-500">
            </div>

            <!-- Search -->
            <div>
                <label class="block text-xs font-medium text-gray-400 mb-1.5">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Reference or description..."
                       class="w-full bg-white/[0.03] border border-white/[0.08] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-accent-purple/50 transition placeholder-gray-500">
            </div>

            <!-- Actions -->
            <div class="flex items-end space-x-2">
                <button type="submit" class="flex-1 min-h-[44px] flex items-center justify-center bg-gradient-to-r from-accent-purple to-accent-indigo hover:opacity-90 text-white text-sm font-medium rounded-lg transition">
                    <i class="fas fa-search mr-2"></i> Filter
                </button>
                @if(request()->hasAny(['type', 'date_from', 'date_to', 'min_amount', 'search']))
                    <a href="{{ route('merchant.wallet-ledger') }}" class="min-h-[44px] min-w-[44px] flex items-center justify-center bg-white/[0.03] border border-white/[0.08] text-gray-400 hover:text-white rounded-lg transition" title="Clear filters">
                        <i class="fas fa-times"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Ledger Table -->
    @if($ledgerEntries->count() > 0)
        <div class="glass-card rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-white/[0.06]">
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Type</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Amount</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Balance Before</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Balance After</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Balance Change</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Reference</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Description</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/[0.04]">
                        @foreach($ledgerEntries as $entry)
                        <tr class="hover:bg-white/[0.02] transition-colors">
                            <!-- Type Badge -->
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-full {{ $entry->type === 'credit' ? 'bg-green-500/10 text-green-400' : 'bg-red-500/10 text-red-400' }}">
                                    <i class="fas {{ $entry->type === 'credit' ? 'fa-arrow-down' : 'fa-arrow-up' }} mr-1.5 text-[10px]"></i>
                                    {{ ucfirst($entry->type) }}
                                </span>
                            </td>

                            <!-- Amount -->
                            <td class="px-5 py-4 text-sm font-semibold {{ $entry->type === 'credit' ? 'text-green-400' : 'text-red-400' }}">
                                {{ $entry->type === 'credit' ? '+' : '-' }}₦{{ number_format($entry->amount, 2) }}
                            </td>

                            <!-- Balance Before -->
                            <td class="px-5 py-4 text-sm text-gray-300">₦{{ number_format($entry->balance_before, 2) }}</td>

                            <!-- Balance After -->
                            <td class="px-5 py-4 text-sm text-gray-300">₦{{ number_format($entry->balance_after, 2) }}</td>

                            <!-- Running Balance Indicator -->
                            <td class="px-5 py-4">
                                @php
                                    $balanceChange = $entry->balance_after - $entry->balance_before;
                                    $isPositive = $balanceChange >= 0;
                                @endphp
                                <div class="flex items-center space-x-2">
                                    <div class="flex-1 h-1.5 bg-white/[0.06] rounded-full overflow-hidden max-w-[60px]">
                                        <div class="h-full rounded-full {{ $isPositive ? 'bg-green-400' : 'bg-red-400' }}"
                                             style="width: {{ min(100, abs($balanceChange) > 0 ? max(20, min(100, (abs($balanceChange) / max($entry->balance_before, 1)) * 100)) : 0) }}%"></div>
                                    </div>
                                    <span class="text-xs font-medium {{ $isPositive ? 'text-green-400' : 'text-red-400' }}">
                                        <i class="fas {{ $isPositive ? 'fa-arrow-up' : 'fa-arrow-down' }} text-[9px]"></i>
                                    </span>
                                </div>
                            </td>

                            <!-- Reference -->
                            <td class="px-5 py-4 text-sm font-mono text-gray-300" title="{{ $entry->reference }}">{{ Str::limit($entry->reference, 18) }}</td>

                            <!-- Description -->
                            <td class="px-5 py-4 text-sm text-gray-400" title="{{ $entry->description }}">{{ Str::limit($entry->description, 30) }}</td>

                            <!-- Date -->
                            <td class="px-5 py-4 text-sm text-gray-400">{{ $entry->created_at->format('M d, H:i') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="px-5 py-4 border-t border-white/[0.06]">
                {{ $ledgerEntries->links() }}
            </div>
        </div>
    @else
        <!-- Empty State -->
        <div class="glass-card rounded-2xl">
            <x-merchant.empty-state
                icon="fa-solid fa-wallet"
                title="No ledger entries found"
                message="No wallet ledger entries match your current filters. Try adjusting your filter criteria or check back later."
            />
        </div>
    @endif
</div>
@endsection

@push('styles')
<style>
    /* Dark theme select styling */
    select option {
        background-color: #0B1020;
        color: #fff;
    }
    /* Date input color scheme */
    input[type="date"]::-webkit-calendar-picker-indicator {
        filter: invert(0.7);
    }
</style>
@endpush
