@extends('layouts.merchant')
@section('title', 'Virtual Accounts')

@section('content')
<div x-data="{
    show_accountDetail: false,
    show_createAccount: false,
    loading: false,
    account: null,
    async fetchAccount(id) {
        this.loading = true;
        this.show_accountDetail = true;
        try {
            const url = '{{ route('merchant.virtual-accounts.show', ':id') }}'.replace(':id', id);
            const response = await fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });
            if (response.ok) {
                this.account = await response.json();
            }
        } catch (e) {
            console.error('Failed to fetch account details:', e);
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

    <!-- Page Header with Breadcrumbs -->
    <x-merchant.page-header title="Virtual Accounts" :breadcrumbs="[
        ['label' => 'Dashboard', 'url' => route('merchant.dashboard')],
        ['label' => 'Virtual Accounts'],
    ]">
        <x-slot:actions>
            <button @click="show_createAccount = true"
                    class="inline-flex items-center px-5 py-2.5 rounded-lg text-sm font-medium text-white bg-purple-600 hover:bg-purple-500 transition-colors duration-150">
                <i class="fa-solid fa-plus text-xs mr-2"></i>
                Create Virtual Account
            </button>
        </x-slot:actions>
    </x-merchant.page-header>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-merchant.stat-card
            title="Total Accounts"
            :value="number_format($stats['total'])"
            icon="fa-solid fa-university"
            color="purple"
        />
        <x-merchant.stat-card
            title="Active Accounts"
            :value="number_format($stats['active'])"
            icon="fa-solid fa-check-circle"
            color="green"
        />
        <x-merchant.stat-card
            title="Inactive Accounts"
            :value="number_format($stats['inactive'])"
            icon="fa-solid fa-times-circle"
            color="red"
        />
        <x-merchant.stat-card
            title="Total Deposits"
            :value="'₦' . number_format($stats['total_deposits'], 2)"
            icon="fa-solid fa-money-bill-wave"
            color="cyan"
        />
    </div>

    <!-- Filter Panel -->
    <form method="GET" action="{{ route('merchant.virtual-accounts') }}">
        <x-merchant.filter-panel title="Filter Accounts" :action="route('merchant.virtual-accounts')">
            <!-- Status Filter -->
            <div>
                <label class="block text-xs font-medium text-gray-400 mb-1.5">Status</label>
                <select name="status" class="w-full bg-white/[0.03] border border-white/[0.08] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-purple-500/50 transition">
                    <option value="all" {{ request('status', 'all') === 'all' ? 'selected' : '' }}>All Statuses</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>

            <!-- Bank Filter -->
            <div>
                <label class="block text-xs font-medium text-gray-400 mb-1.5">Bank</label>
                <select name="bank" class="w-full bg-white/[0.03] border border-white/[0.08] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-purple-500/50 transition">
                    <option value="all" {{ request('bank', 'all') === 'all' ? 'selected' : '' }}>All Banks</option>
                    @if(isset($banks))
                        @foreach($banks as $bank)
                            <option value="{{ $bank }}" {{ request('bank') === $bank ? 'selected' : '' }}>{{ $bank }}</option>
                        @endforeach
                    @endif
                </select>
            </div>

            <!-- Customer Filter -->
            <div>
                <label class="block text-xs font-medium text-gray-400 mb-1.5">Customer</label>
                <select name="customer" class="w-full bg-white/[0.03] border border-white/[0.08] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-purple-500/50 transition">
                    <option value="all" {{ request('customer', 'all') === 'all' ? 'selected' : '' }}>All Customers</option>
                    @if(isset($customers))
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" {{ request('customer') == $customer->id ? 'selected' : '' }}>{{ $customer->customer_name }}</option>
                        @endforeach
                    @endif
                </select>
            </div>
        </x-merchant.filter-panel>
    </form>

    <!-- Search Bar -->
    <div class="mb-6">
        <form method="GET" action="{{ route('merchant.virtual-accounts') }}" class="flex items-center gap-3">
            {{-- Preserve existing filter params --}}
            @if(request('status') && request('status') !== 'all')
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            @if(request('bank') && request('bank') !== 'all')
                <input type="hidden" name="bank" value="{{ request('bank') }}">
            @endif
            @if(request('customer') && request('customer') !== 'all')
                <input type="hidden" name="customer" value="{{ request('customer') }}">
            @endif

            <div class="relative flex-1">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                    <i class="fa-solid fa-search text-gray-500 text-sm"></i>
                </div>
                <input
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Search by account number, account name, or customer name..."
                    class="w-full bg-white/[0.03] border border-white/[0.08] rounded-xl pl-11 pr-4 py-3 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-purple-500/50 transition"
                >
            </div>
            <button type="submit" class="inline-flex items-center px-5 py-3 text-sm font-medium text-white bg-purple-600 hover:bg-purple-500 rounded-xl transition-colors duration-150">
                <i class="fa-solid fa-search text-xs mr-2"></i>
                Search
            </button>
        </form>
    </div>

    <!-- Virtual Accounts Table -->
    @if($accounts->count() > 0)
        <div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-white/[0.06]">
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Account Number</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Account Name</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Bank</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Customer</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Status</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Created Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/[0.04]">
                        @foreach($accounts as $account)
                        <tr class="hover:bg-white/[0.02] cursor-pointer transition-colors" @click="fetchAccount({{ $account->id }})">
                            <td class="px-5 py-4 text-sm font-mono text-gray-300">{{ $account->account_number }}</td>
                            <td class="px-5 py-4 text-sm text-white">{{ $account->account_name }}</td>
                            <td class="px-5 py-4 text-sm text-gray-300">{{ $account->bank_name }}</td>
                            <td class="px-5 py-4 text-sm text-gray-300">{{ $account->customer->customer_name ?? 'N/A' }}</td>
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-full
                                    @if($account->status === 'active') bg-green-500/10 text-green-400
                                    @else bg-gray-500/10 text-gray-400 @endif">
                                    <span class="w-1.5 h-1.5 rounded-full mr-1.5
                                        @if($account->status === 'active') bg-green-400
                                        @else bg-gray-400 @endif"></span>
                                    {{ ucfirst($account->status) }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-sm text-gray-400">{{ $account->created_at->format('M d, Y') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="px-5 py-4 border-t border-white/[0.06]">
                {{ $accounts->withQueryString()->links() }}
            </div>
        </div>
    @else
        <!-- Empty State -->
        <x-merchant.empty-state
            icon="fa-solid fa-university"
            title="No virtual accounts found"
            message="No accounts match your current filters. Try adjusting your search criteria or create a new virtual account."
        />
    @endif

    <!-- Account Detail Modal -->
    <x-merchant.modal name="accountDetail" title="Virtual Account Details" maxWidth="2xl">
        <template x-if="loading">
            <div class="flex items-center justify-center py-12">
                <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-purple-500"></div>
            </div>
        </template>

        <template x-if="!loading && account">
            <div class="space-y-6">
                <!-- Account Info -->
                <div>
                    <h4 class="text-sm font-semibold text-gray-300 mb-3">
                        <i class="fas fa-university mr-2 text-purple-400"></i> Account Information
                    </h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="bg-white/[0.02] rounded-xl p-4">
                            <p class="text-xs text-gray-400 mb-1">Account Number</p>
                            <p class="text-sm font-mono text-white" x-text="account.account_number"></p>
                        </div>
                        <div class="bg-white/[0.02] rounded-xl p-4">
                            <p class="text-xs text-gray-400 mb-1">Account Name</p>
                            <p class="text-sm text-white" x-text="account.account_name"></p>
                        </div>
                        <div class="bg-white/[0.02] rounded-xl p-4">
                            <p class="text-xs text-gray-400 mb-1">Bank Name</p>
                            <p class="text-sm text-white" x-text="account.bank_name"></p>
                        </div>
                        <div class="bg-white/[0.02] rounded-xl p-4">
                            <p class="text-xs text-gray-400 mb-1">Provider</p>
                            <p class="text-sm text-white">Bridgenetic</p>
                        </div>
                        <div class="bg-white/[0.02] rounded-xl p-4">
                            <p class="text-xs text-gray-400 mb-1">Status</p>
                            <span class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-full"
                                  :class="{
                                      'bg-green-500/10 text-green-400': account.status === 'active',
                                      'bg-gray-500/10 text-gray-400': account.status !== 'active'
                                  }">
                                <span class="w-1.5 h-1.5 rounded-full mr-1.5"
                                      :class="{
                                          'bg-green-400': account.status === 'active',
                                          'bg-gray-400': account.status !== 'active'
                                      }"></span>
                                <span x-text="account.status ? account.status.charAt(0).toUpperCase() + account.status.slice(1) : ''"></span>
                            </span>
                        </div>
                        <div class="bg-white/[0.02] rounded-xl p-4">
                            <p class="text-xs text-gray-400 mb-1">Created</p>
                            <p class="text-sm text-white" x-text="formatDate(account.created_at)"></p>
                        </div>
                    </div>
                </div>

                <!-- Customer Info -->
                <template x-if="account.customer">
                    <div class="border-t border-white/[0.06] pt-4">
                        <h4 class="text-sm font-semibold text-gray-300 mb-3">
                            <i class="fas fa-user mr-2 text-purple-400"></i> Customer Information
                        </h4>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div class="bg-white/[0.02] rounded-xl p-4">
                                <p class="text-xs text-gray-400 mb-1">Name</p>
                                <p class="text-sm text-white" x-text="account.customer.name"></p>
                            </div>
                            <div class="bg-white/[0.02] rounded-xl p-4">
                                <p class="text-xs text-gray-400 mb-1">Email</p>
                                <p class="text-sm text-white" x-text="account.customer.email"></p>
                            </div>
                            <div class="bg-white/[0.02] rounded-xl p-4">
                                <p class="text-xs text-gray-400 mb-1">Phone</p>
                                <p class="text-sm text-white" x-text="account.customer.phone"></p>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Recent Transactions -->
                <div class="border-t border-white/[0.06] pt-4">
                    <h4 class="text-sm font-semibold text-gray-300 mb-3">
                        <i class="fas fa-exchange-alt mr-2 text-purple-400"></i> Recent Transactions
                    </h4>
                    <template x-if="account.recent_transactions && account.recent_transactions.length > 0">
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead>
                                    <tr class="border-b border-white/[0.06]">
                                        <th class="px-3 py-2 text-left text-xs font-semibold text-gray-400 uppercase">Reference</th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold text-gray-400 uppercase">Payer</th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold text-gray-400 uppercase">Amount</th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold text-gray-400 uppercase">Status</th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold text-gray-400 uppercase">Date</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-white/[0.04]">
                                    <template x-for="txn in account.recent_transactions" :key="txn.id">
                                        <tr class="hover:bg-white/[0.02]">
                                            <td class="px-3 py-2.5 text-xs font-mono text-gray-300" x-text="txn.reference ? txn.reference.substring(0, 16) + '...' : 'N/A'"></td>
                                            <td class="px-3 py-2.5 text-xs text-gray-300" x-text="txn.payer_name || 'N/A'"></td>
                                            <td class="px-3 py-2.5 text-xs font-semibold text-white" x-text="formatCurrency(txn.amount)"></td>
                                            <td class="px-3 py-2.5">
                                                <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-medium rounded-full"
                                                      :class="{
                                                          'bg-green-500/10 text-green-400': txn.status === 'successful',
                                                          'bg-yellow-500/10 text-yellow-400': txn.status === 'pending',
                                                          'bg-red-500/10 text-red-400': txn.status === 'failed'
                                                      }">
                                                    <span class="w-1 h-1 rounded-full mr-1"
                                                          :class="{
                                                              'bg-green-400': txn.status === 'successful',
                                                              'bg-yellow-400': txn.status === 'pending',
                                                              'bg-red-400': txn.status === 'failed'
                                                          }"></span>
                                                    <span x-text="txn.status ? txn.status.charAt(0).toUpperCase() + txn.status.slice(1) : ''"></span>
                                                </span>
                                            </td>
                                            <td class="px-3 py-2.5 text-xs text-gray-400" x-text="formatDate(txn.created_at)"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </template>
                    <template x-if="!account.recent_transactions || account.recent_transactions.length === 0">
                        <p class="text-sm text-gray-500 text-center py-6">No transactions received on this account yet.</p>
                    </template>
                </div>
            </div>
        </template>
    </x-merchant.modal>

    <!-- Create Virtual Account Modal -->
    <x-merchant.modal name="createAccount" title="Create Virtual Account" maxWidth="md">
        <form method="POST" action="{{ route('merchant.virtual-accounts.store') }}" class="space-y-5">
            @csrf

            <!-- Customer Selection -->
            <div>
                <label for="customer_id" class="block text-sm font-medium text-gray-300 mb-1.5">Select Customer</label>
                <select name="customer_id" id="customer_id" required
                        class="w-full bg-white/[0.03] border border-white/[0.08] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-purple-500/50 transition">
                    <option value="" disabled selected>Choose a customer...</option>
                    @if(isset($customers))
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}">{{ $customer->customer_name }}</option>
                        @endforeach
                    @endif
                </select>
                @error('customer_id')
                    <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <!-- Provider (hidden, auto-selected) -->
            <input type="hidden" name="provider" value="flutterwave">

            <!-- Submit -->
            <div class="flex items-center justify-end space-x-3 pt-2">
                <button type="button" @click="show_createAccount = false"
                        class="px-5 py-2.5 text-sm font-medium text-gray-400 hover:text-white bg-white/[0.03] border border-white/[0.08] rounded-lg transition">
                    Cancel
                </button>
                <button type="submit"
                        class="px-5 py-2.5 text-sm font-medium text-white bg-purple-600 hover:bg-purple-500 rounded-lg transition-colors duration-150">
                    <i class="fas fa-plus mr-2"></i> Create Account
                </button>
            </div>
        </form>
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
