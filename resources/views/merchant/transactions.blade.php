@extends('layouts.merchant')
@section('title', 'Transactions')

@section('content')
<div x-data="{
    show_transactionDetail: false,
    loading: false,
    transaction: null,
    async fetchTransaction(id) {
        this.loading = true;
        this.show_transactionDetail = true;
        try {
            const url = '{{ route('merchant.transactions.show', ':id') }}'.replace(':id', id);
            const response = await fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });
            if (response.ok) {
                this.transaction = await response.json();
            }
        } catch (e) {
            console.error('Failed to fetch transaction:', e);
        } finally {
            this.loading = false;
        }
    },
    formatCurrency(amount) {
        if (amount === null || amount === undefined) return '₦0.00';
        return '₦' + parseFloat(amount).toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    },
    formatDate(dateStr) {
        if (!dateStr) return 'N/A';
        const d = new Date(dateStr);
        return d.toLocaleDateString('en-NG', { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
    }
}">

    <!-- Page Header with Breadcrumbs and Export Button -->
    <x-merchant.page-header title="Transactions" :breadcrumbs="[
        ['label' => 'Dashboard', 'url' => route('merchant.dashboard')],
        ['label' => 'Transactions'],
    ]">
        <x-slot:actions>
            <x-merchant.export-button :csvUrl="route('merchant.transactions.export', request()->query())" />
        </x-slot:actions>
    </x-merchant.page-header>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-merchant.stat-card
            title="Total Transactions"
            :value="number_format($stats['total_count'])"
            icon="fa-solid fa-receipt"
            color="purple"
        />
        <x-merchant.stat-card
            title="Successful Amount"
            :value="'₦' . number_format($stats['successful_amount'], 2)"
            icon="fa-solid fa-check-circle"
            color="green"
        />
        <x-merchant.stat-card
            title="Failed"
            :value="number_format($stats['failed_count'])"
            icon="fa-solid fa-times-circle"
            color="red"
        />
        <x-merchant.stat-card
            title="Total Fees"
            :value="'₦' . number_format($stats['fees_sum'], 2)"
            icon="fa-solid fa-coins"
            color="cyan"
        />
    </div>

    <!-- Filter Panel -->
    <form method="GET" action="{{ route('merchant.transactions') }}">
        <x-merchant.filter-panel title="Filter Transactions" :action="route('merchant.transactions')">
            <!-- Status Filter -->
            <div>
                <label class="block text-xs font-medium text-gray-400 mb-1.5">Status</label>
                <select name="status" class="w-full bg-white/[0.03] border border-white/[0.08] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-purple-500/50 transition">
                    <option value="all" {{ request('status', 'all') === 'all' ? 'selected' : '' }}>All Statuses</option>
                    <option value="successful" {{ request('status') === 'successful' ? 'selected' : '' }}>Successful</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Failed</option>
                </select>
            </div>

            <!-- Type Filter -->
            <div>
                <label class="block text-xs font-medium text-gray-400 mb-1.5">Type</label>
                <select name="type" class="w-full bg-white/[0.03] border border-white/[0.08] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-purple-500/50 transition">
                    <option value="all" {{ request('type', 'all') === 'all' ? 'selected' : '' }}>All Types</option>
                    <option value="deposit" {{ request('type') === 'deposit' ? 'selected' : '' }}>Deposit</option>
                    <option value="withdrawal" {{ request('type') === 'withdrawal' ? 'selected' : '' }}>Withdrawal</option>
                </select>
            </div>



            <!-- Date From -->
            <div>
                <label class="block text-xs font-medium text-gray-400 mb-1.5">Date From</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}"
                       class="w-full bg-white/[0.03] border border-white/[0.08] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-purple-500/50 transition">
            </div>

            <!-- Date To -->
            <div>
                <label class="block text-xs font-medium text-gray-400 mb-1.5">Date To</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}"
                       class="w-full bg-white/[0.03] border border-white/[0.08] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-purple-500/50 transition">
            </div>
        </x-merchant.filter-panel>
    </form>

    <!-- Search Bar -->
    <div class="mb-6">
        <form method="GET" action="{{ route('merchant.transactions') }}" class="flex items-center gap-3">
            {{-- Preserve existing filter params --}}
            @if(request('status') && request('status') !== 'all')
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            @if(request('type') && request('type') !== 'all')
                <input type="hidden" name="type" value="{{ request('type') }}">
            @endif

            @if(request('date_from'))
                <input type="hidden" name="date_from" value="{{ request('date_from') }}">
            @endif
            @if(request('date_to'))
                <input type="hidden" name="date_to" value="{{ request('date_to') }}">
            @endif

            <div class="relative flex-1">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                    <i class="fa-solid fa-search text-gray-500 text-sm"></i>
                </div>
                <input
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Search by reference, payer name, or amount..."
                    class="w-full bg-white/[0.03] border border-white/[0.08] rounded-xl pl-11 pr-4 py-3 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-purple-500/50 transition"
                >
            </div>
            <button type="submit" class="inline-flex items-center px-5 py-3 text-sm font-medium text-white bg-purple-600 hover:bg-purple-500 rounded-xl transition-colors duration-150">
                <i class="fa-solid fa-search text-xs mr-2"></i>
                Search
            </button>
        </form>
    </div>

    <!-- Transactions Table -->
    @if($transactions->count() > 0)
        <div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-white/[0.06]">
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Reference</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Type</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Amount</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Status</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Payer</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/[0.04]">
                        @foreach($transactions as $txn)
                        <tr class="hover:bg-white/[0.02] cursor-pointer transition-colors" @click="fetchTransaction({{ $txn->id }})">
                            <td class="px-5 py-4 text-sm font-mono text-gray-300">{{ Str::limit($txn->transaction_reference, 18) }}</td>
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-full {{ $txn->type === 'deposit' ? 'bg-blue-500/10 text-blue-400' : 'bg-orange-500/10 text-orange-400' }}">
                                    <i class="fas {{ $txn->type === 'deposit' ? 'fa-arrow-down' : 'fa-arrow-up' }} mr-1.5 text-[10px]"></i>
                                    {{ ucfirst($txn->type) }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-sm font-semibold text-white">₦{{ number_format($txn->amount, 2) }}</td>
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-full
                                    @if($txn->status === 'successful') bg-green-500/10 text-green-400
                                    @elseif($txn->status === 'pending') bg-yellow-500/10 text-yellow-400
                                    @else bg-red-500/10 text-red-400 @endif">
                                    <span class="w-1.5 h-1.5 rounded-full mr-1.5
                                        @if($txn->status === 'successful') bg-green-400
                                        @elseif($txn->status === 'pending') bg-yellow-400
                                        @else bg-red-400 @endif"></span>
                                    {{ ucfirst($txn->status) }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-sm text-gray-300">{{ $txn->payer_name ?? 'N/A' }}</td>
                            <td class="px-5 py-4 text-sm text-gray-400">{{ $txn->created_at->format('M d, H:i') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="px-5 py-4 border-t border-white/[0.06]">
                {{ $transactions->withQueryString()->links() }}
            </div>
        </div>
    @else
        <!-- Empty State -->
        <x-merchant.empty-state
            icon="fa-solid fa-exchange-alt"
            title="No transactions found"
            message="No transactions match your current filters. Try adjusting your search criteria or check back later."
        />
    @endif

    <!-- Transaction Detail Modal -->
    <x-merchant.modal name="transactionDetail" title="Transaction Details" maxWidth="2xl">
        <template x-if="loading">
            <div class="flex items-center justify-center py-12">
                <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-purple-500"></div>
            </div>
        </template>

        <template x-if="!loading && transaction">
            <div class="space-y-6">
                <!-- Reference & Status Header -->
                <div class="flex items-center justify-between pb-4 border-b border-white/[0.06]">
                    <div>
                        <p class="text-xs text-gray-400 mb-1">Transaction Reference</p>
                        <p class="text-sm font-mono text-white" x-text="transaction.transaction_reference"></p>
                    </div>
                    <span class="inline-flex items-center px-3 py-1.5 text-xs font-medium rounded-full"
                          :class="{
                              'bg-green-500/10 text-green-400': transaction.status === 'successful',
                              'bg-yellow-500/10 text-yellow-400': transaction.status === 'pending',
                              'bg-red-500/10 text-red-400': transaction.status === 'failed'
                          }">
                        <span class="w-1.5 h-1.5 rounded-full mr-1.5"
                              :class="{
                                  'bg-green-400': transaction.status === 'successful',
                                  'bg-yellow-400': transaction.status === 'pending',
                                  'bg-red-400': transaction.status === 'failed'
                              }"></span>
                        <span x-text="transaction.status ? transaction.status.charAt(0).toUpperCase() + transaction.status.slice(1) : ''"></span>
                    </span>
                </div>

                <!-- Amount Details -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="bg-white/[0.02] rounded-xl p-4">
                        <p class="text-xs text-gray-400 mb-1">Amount</p>
                        <p class="text-lg font-bold text-white" x-text="formatCurrency(transaction.amount)"></p>
                    </div>
                    <div class="bg-white/[0.02] rounded-xl p-4">
                        <p class="text-xs text-gray-400 mb-1">Fee</p>
                        <p class="text-lg font-bold text-red-400" x-text="formatCurrency(transaction.fee)"></p>
                    </div>
                    <div class="bg-white/[0.02] rounded-xl p-4">
                        <p class="text-xs text-gray-400 mb-1">Net Amount</p>
                        <p class="text-lg font-bold text-green-400" x-text="formatCurrency(transaction.net_amount)"></p>
                    </div>
                </div>

                <!-- Transaction Info Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <p class="text-xs text-gray-400 mb-1">Type</p>
                        <p class="text-sm text-white capitalize" x-text="transaction.type || 'N/A'"></p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-400 mb-1">Currency</p>
                        <p class="text-sm text-white" x-text="transaction.currency || 'NGN'"></p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-400 mb-1">Payer Name</p>
                        <p class="text-sm text-white" x-text="transaction.payer_name || 'N/A'"></p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-400 mb-1">Payer Bank</p>
                        <p class="text-sm text-white" x-text="transaction.payer_bank || 'N/A'"></p>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="text-xs text-gray-400 mb-1">Narration</p>
                        <p class="text-sm text-white" x-text="transaction.narration || 'N/A'"></p>
                    </div>
                </div>



                <!-- Virtual Account Info -->
                <template x-if="transaction.virtual_account">
                    <div class="border-t border-white/[0.06] pt-4">
                        <h4 class="text-sm font-semibold text-gray-300 mb-3">
                            <i class="fas fa-university mr-2 text-purple-400"></i> Virtual Account
                        </h4>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <p class="text-xs text-gray-400 mb-1">Account Number</p>
                                <p class="text-sm text-white font-mono" x-text="transaction.virtual_account.account_number"></p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-400 mb-1">Account Name</p>
                                <p class="text-sm text-white" x-text="transaction.virtual_account.account_name"></p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-400 mb-1">Bank Name</p>
                                <p class="text-sm text-white" x-text="transaction.virtual_account.bank_name"></p>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Customer Info -->
                <template x-if="transaction.customer">
                    <div class="border-t border-white/[0.06] pt-4">
                        <h4 class="text-sm font-semibold text-gray-300 mb-3">
                            <i class="fas fa-user mr-2 text-purple-400"></i> Customer
                        </h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <p class="text-xs text-gray-400 mb-1">Name</p>
                                <p class="text-sm text-white" x-text="transaction.customer.name"></p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-400 mb-1">Email</p>
                                <p class="text-sm text-white" x-text="transaction.customer.email"></p>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Dates -->
                <div class="border-t border-white/[0.06] pt-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <p class="text-xs text-gray-400 mb-1">Created At</p>
                            <p class="text-sm text-white" x-text="formatDate(transaction.created_at)"></p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400 mb-1">Processed At</p>
                            <p class="text-sm text-white" x-text="formatDate(transaction.processed_at)"></p>
                        </div>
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
    /* Date input color scheme */
    input[type="date"]::-webkit-calendar-picker-indicator {
        filter: invert(0.7);
    }
</style>
@endpush
