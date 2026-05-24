@extends('layouts.merchant')
@section('title', 'Withdrawals')

@section('content')
<div x-data="{
    show_withdrawalForm: {{ $errors->any() ? 'true' : 'false' }},
    amount: '{{ old('amount', '') }}',
    availableBalance: {{ $stats['available_balance'] ?? 0 }},
    banks: [],
    bankSearch: '',
    selectedBank: '{{ old('bank_name', '') }}',
    selectedBankCode: '',
    showBankDropdown: false,
    loadingBanks: true,
    accountNumber: '{{ old('account_number', '') }}',
    accountName: '{{ old('account_name', '') }}',
    verifyingAccount: false,
    accountVerified: {{ old('account_name') ? 'true' : 'false' }},
    accountError: '',
    get amountExceedsBalance() {
        const val = parseFloat(this.amount);
        return val > 0 && val > this.availableBalance;
    },
    get filteredBanks() {
        if (!this.bankSearch) return this.banks;
        const search = this.bankSearch.toLowerCase();
        return this.banks.filter(b => b.name.toLowerCase().includes(search));
    },
    formatCurrency(amount) {
        if (amount === null || amount === undefined) return '₦0.00';
        return '₦' + parseFloat(amount).toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    },
    selectBank(bank) {
        this.selectedBank = bank.name;
        this.selectedBankCode = bank.code;
        this.bankSearch = bank.name;
        this.showBankDropdown = false;
        // Re-verify if account number already entered
        if (this.accountNumber.length === 10) {
            this.verifyAccount();
        }
    },
    onAccountNumberInput() {
        // Only allow digits
        this.accountNumber = this.accountNumber.replace(/\D/g, '').slice(0, 10);
        // Reset verification when number changes
        this.accountName = '';
        this.accountVerified = false;
        this.accountError = '';
        // Auto-verify when 10 digits entered and bank is selected
        if (this.accountNumber.length === 10 && this.selectedBankCode) {
            this.verifyAccount();
        }
    },
    async verifyAccount() {
        if (!this.selectedBankCode || this.accountNumber.length !== 10) {
            this.accountError = 'Please select a bank and enter a 10-digit account number.';
            return;
        }
        this.verifyingAccount = true;
        this.accountError = '';
        this.accountName = '';
        this.accountVerified = false;

        try {
            const response = await fetch('/merchant/verify-bank-account?account_number=' + this.accountNumber + '&bank_code=' + this.selectedBankCode, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                }
            });
            const data = await response.json();
            if (response.ok && data.success) {
                this.accountName = data.account_name;
                this.accountVerified = true;
            } else {
                this.accountError = data.message || 'Could not verify account. Please check the details.';
            }
        } catch (e) {
            this.accountError = 'Verification failed. Please try again.';
        } finally {
            this.verifyingAccount = false;
        }
    },
    async fetchBanks() {
        try {
            const response = await fetch('{{ route("merchant.banks") }}', {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                }
            });
            const data = await response.json();
            if (data.success && data.data) {
                this.banks = data.data.map(b => ({
                    name: b.bank_name,
                    code: b.bank_code
                })).sort((a, b) => a.name.localeCompare(b.name));
            }
        } catch (e) {
            console.error('Failed to load banks:', e);
            this.banks = [];
        } finally {
            this.loadingBanks = false;
            if (this.selectedBank) {
                this.bankSearch = this.selectedBank;
                const found = this.banks.find(b => b.name === this.selectedBank);
                if (found) this.selectedBankCode = found.code;
            }
        }
    },
    init() {
        this.fetchBanks();
    }
}">

    <!-- Inactive Account Warning Banner -->
    @if(!$merchantActive)
        <div class="mb-6 flex items-center gap-3 px-5 py-4 rounded-2xl bg-yellow-500/10 border border-yellow-500/20">
            <i class="fa-solid fa-triangle-exclamation text-yellow-400 text-lg"></i>
            <p class="text-sm text-yellow-300 font-medium">Your account must be active to request withdrawals</p>
        </div>
    @endif

    <!-- Page Header with Breadcrumbs and Export Button -->
    <x-merchant.page-header title="Withdrawals" :breadcrumbs="[
        ['label' => 'Dashboard', 'url' => route('merchant.dashboard')],
        ['label' => 'Withdrawals'],
    ]">
        <x-slot:actions>
            <x-merchant.export-button :csvUrl="route('merchant.withdrawals.export', request()->query())" />
            <button
                @click="show_withdrawalForm = !show_withdrawalForm"
                @if(!$merchantActive) disabled @endif
                class="min-h-[44px] inline-flex items-center px-5 py-2.5 rounded-lg text-sm font-medium text-white transition
                    {{ $merchantActive
                        ? 'bg-gradient-to-r from-purple-600 to-indigo-600 hover:opacity-90 cursor-pointer'
                        : 'bg-gray-700 cursor-not-allowed opacity-50' }}"
            >
                <i class="fa-solid fa-paper-plane mr-2"></i>
                Request Withdrawal
            </button>
        </x-slot:actions>
    </x-merchant.page-header>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-merchant.stat-card
            title="Available Balance"
            :value="'₦' . number_format($stats['available_balance'], 2)"
            icon="fa-solid fa-wallet"
            color="green"
        />
        <x-merchant.stat-card
            title="Total Withdrawn"
            :value="'₦' . number_format($stats['total_withdrawn'], 2)"
            icon="fa-solid fa-money-bill-transfer"
            color="blue"
        />
        <x-merchant.stat-card
            title="Pending"
            :value="'₦' . number_format($stats['pending'], 2)"
            icon="fa-solid fa-clock"
            color="cyan"
        />
        <x-merchant.stat-card
            title="Total Withdrawals"
            :value="number_format($stats['count'])"
            icon="fa-solid fa-receipt"
            color="purple"
        />
    </div>

    <!-- Withdrawal Request Form (Collapsible) -->
    <div
        x-show="show_withdrawalForm"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-2"
        x-cloak
        class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl p-6 mb-6"
    >
        <div class="flex items-center justify-between mb-5">
            <h3 class="text-lg font-semibold text-white">
                <i class="fa-solid fa-paper-plane text-purple-400 mr-2"></i>
                New Withdrawal Request
            </h3>
            <button @click="show_withdrawalForm = false" class="text-gray-400 hover:text-white transition-colors">
                <i class="fa-solid fa-times"></i>
            </button>
        </div>

        <!-- Available Balance Display -->
        <div class="mb-5 p-4 rounded-xl bg-white/[0.02] border border-white/[0.06]">
            <p class="text-xs text-gray-400 mb-1">Available Balance</p>
            <p class="text-xl font-bold text-green-400">₦{{ number_format($stats['available_balance'], 2) }}</p>
        </div>

        <!-- Validation Errors -->
        @if($errors->any())
            <div class="mb-5 p-4 rounded-xl bg-red-500/10 border border-red-500/20">
                <div class="flex items-center gap-2 mb-2">
                    <i class="fa-solid fa-circle-exclamation text-red-400 text-sm"></i>
                    <p class="text-sm font-medium text-red-400">Please fix the following errors:</p>
                </div>
                <ul class="list-disc list-inside text-sm text-red-300 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('merchant.withdrawals.store') }}">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                <!-- Amount -->
                <div>
                    <label for="amount" class="block text-xs font-medium text-gray-400 mb-1.5">Amount (₦)</label>
                    <input
                        type="number"
                        id="amount"
                        name="amount"
                        x-model="amount"
                        value="{{ old('amount') }}"
                        min="{{ $minWithdrawal ?? 1000 }}"
                        max="{{ $maxWithdrawal ?? 10000000 }}"
                        step="1"
                        required
                        placeholder="Min: {{ number_format($minWithdrawal ?? 1000) }}"
                        class="w-full bg-white/[0.03] border border-white/[0.08] rounded-lg px-4 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-purple-500/50 transition"
                        :class="{ 'border-red-500/50': amountExceedsBalance }"
                    >
                    <p class="mt-1.5 text-xs text-gray-500">
                        <i class="fas fa-info-circle mr-1"></i>
                        Fee: ₦{{ number_format($withdrawalFee ?? 50) }} | Min: ₦{{ number_format($minWithdrawal ?? 1000) }} | Max: ₦{{ number_format($maxWithdrawal ?? 10000000) }}
                    </p>
                    <!-- Real-time balance validation -->
                    <p x-show="amountExceedsBalance" x-cloak class="mt-1.5 text-xs text-red-400">
                        <i class="fa-solid fa-exclamation-triangle mr-1"></i>
                        Amount exceeds available balance (max: <span x-text="formatCurrency(availableBalance)"></span>)
                    </p>
                    @error('amount')
                        <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Bank Name -->
                <div class="relative" @click.outside="showBankDropdown = false">
                    <label for="bank_search" class="block text-xs font-medium text-gray-400 mb-1.5">Bank Name</label>
                    <input type="hidden" name="bank_name" :value="selectedBank">
                    <input type="hidden" name="bank_code" :value="selectedBankCode">
                    <div class="relative">
                        <input
                            type="text"
                            id="bank_search"
                            x-model="bankSearch"
                            @focus="showBankDropdown = true"
                            @input="showBankDropdown = true; selectedBank = ''"
                            autocomplete="off"
                            required
                            :placeholder="loadingBanks ? 'Loading banks...' : 'Search for a bank...'"
                            class="w-full bg-white/[0.03] border border-white/[0.08] rounded-lg px-4 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-purple-500/50 transition @error('bank_name') border-red-500/50 @enderror"
                        >
                        <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                            <i class="fas fa-chevron-down text-gray-500 text-xs" :class="{ 'rotate-180': showBankDropdown }"></i>
                        </div>
                    </div>

                    <!-- Bank Dropdown -->
                    <div x-show="showBankDropdown && !loadingBanks" x-transition x-cloak
                         class="absolute z-50 mt-1 w-full max-h-48 overflow-y-auto bg-[#0f1629] border border-white/[0.08] rounded-xl shadow-2xl scrollbar-thin">
                        <template x-if="filteredBanks.length === 0">
                            <div class="px-4 py-3 text-sm text-gray-500 text-center">No banks found</div>
                        </template>
                        <template x-for="bank in filteredBanks" :key="bank.name">
                            <button type="button"
                                    @click="selectBank(bank)"
                                    class="w-full text-left px-4 py-2.5 text-sm text-gray-300 hover:bg-white/[0.05] hover:text-white transition flex items-center gap-2">
                                <i class="fas fa-university text-gray-600 text-xs"></i>
                                <span x-text="bank.name"></span>
                            </button>
                        </template>
                    </div>

                    @error('bank_name')
                        <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Account Number -->
                <div>
                    <label for="account_number" class="block text-xs font-medium text-gray-400 mb-1.5">Account Number</label>
                    <div class="relative">
                        <input
                            type="text"
                            id="account_number"
                            name="account_number"
                            x-model="accountNumber"
                            @input="onAccountNumberInput()"
                            maxlength="10"
                            inputmode="numeric"
                            required
                            placeholder="10-digit account number"
                            class="w-full bg-white/[0.03] border border-white/[0.08] rounded-lg px-4 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-purple-500/50 transition @error('account_number') border-red-500/50 @enderror"
                            :class="{ 'border-green-500/50': accountVerified, 'border-red-500/50': accountError }"
                        >
                        <!-- Verification status indicator -->
                        <div class="absolute inset-y-0 right-0 flex items-center pr-3">
                            <template x-if="verifyingAccount">
                                <div class="animate-spin w-4 h-4 border-2 border-purple-500 border-t-transparent rounded-full"></div>
                            </template>
                            <template x-if="accountVerified && !verifyingAccount">
                                <i class="fas fa-check-circle text-green-400"></i>
                            </template>
                            <template x-if="accountError && !verifyingAccount">
                                <i class="fas fa-times-circle text-red-400"></i>
                            </template>
                        </div>
                    </div>
                    @error('account_number')
                        <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Account Name (Read-only, auto-verified) -->
                <div>
                    <label for="account_name" class="block text-xs font-medium text-gray-400 mb-1.5">Account Name</label>
                    <input type="hidden" name="account_name" :value="accountName">
                    <div class="relative">
                        <input
                            type="text"
                            id="account_name"
                            :value="accountName"
                            readonly
                            :placeholder="verifyingAccount ? 'Verifying...' : (accountError ? 'Verification failed' : 'Auto-filled after verification')"
                            class="w-full bg-white/[0.02] border border-white/[0.06] rounded-lg px-4 py-2.5 text-sm placeholder-gray-600 focus:outline-none cursor-not-allowed transition"
                            :class="accountVerified ? 'text-green-400 border-green-500/30 bg-green-500/[0.03]' : 'text-gray-500'"
                        >
                        <div x-show="accountVerified" class="absolute inset-y-0 right-0 flex items-center pr-3">
                            <span class="text-[10px] font-medium text-green-400 bg-green-500/10 px-2 py-0.5 rounded-full">Verified</span>
                        </div>
                    </div>
                    <p x-show="accountError" x-cloak class="mt-1 text-xs text-red-400" x-text="accountError"></p>
                    <p x-show="!accountError && !accountVerified && !verifyingAccount" x-cloak class="mt-1 text-xs text-gray-500">
                        <i class="fas fa-info-circle mr-1"></i> Select a bank and enter account number to auto-verify
                    </p>
                    @error('account_name')
                        <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Submit Button -->
            <div class="flex items-center justify-end gap-3 pt-3 border-t border-white/[0.06]">
                <button
                    type="button"
                    @click="show_withdrawalForm = false"
                    class="inline-flex items-center px-4 py-2.5 text-sm font-medium text-gray-400 hover:text-white transition-colors duration-150"
                >
                    Cancel
                </button>
                <button
                    type="submit"
                    :disabled="amountExceedsBalance"
                    class="inline-flex items-center px-5 py-2.5 text-sm font-medium text-white bg-purple-600 hover:bg-purple-500 rounded-lg transition-colors duration-150 disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    <i class="fa-solid fa-paper-plane text-xs mr-2"></i>
                    Submit Request
                </button>
            </div>
        </form>
    </div>

    <!-- Filter Panel -->
    <form method="GET" action="{{ route('merchant.withdrawals') }}">
        <x-merchant.filter-panel title="Filter Withdrawals" :action="route('merchant.withdrawals')">
            <!-- Status Filter -->
            <div>
                <label class="block text-xs font-medium text-gray-400 mb-1.5">Status</label>
                <select name="status" class="w-full bg-white/[0.03] border border-white/[0.08] rounded-lg px-3 py-2.5 text-sm text-white focus:outline-none focus:border-purple-500/50 transition">
                    <option value="all" {{ request('status', 'all') === 'all' ? 'selected' : '' }}>All Statuses</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                    <option value="processed" {{ request('status') === 'processed' ? 'selected' : '' }}>Processed</option>
                    <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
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

    <!-- Withdrawals Table -->
    @if($withdrawals->count() > 0)
        <div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-white/[0.06]">
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Reference</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Amount</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Bank Name</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Account Details</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Status</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/[0.04]">
                        @foreach($withdrawals as $withdrawal)
                        <tr class="hover:bg-white/[0.02] transition-colors">
                            <td class="px-5 py-4 text-sm font-mono text-gray-300">{{ Str::limit($withdrawal->reference, 18) }}</td>
                            <td class="px-5 py-4 text-sm font-semibold text-white">₦{{ number_format($withdrawal->amount, 2) }}</td>
                            <td class="px-5 py-4 text-sm text-gray-300">{{ $withdrawal->bank_name }}</td>
                            <td class="px-5 py-4">
                                <div class="text-sm text-gray-300">{{ $withdrawal->account_name }}</div>
                                <div class="text-xs font-mono text-gray-500">{{ $withdrawal->account_number }}</div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-full
                                    @if(in_array($withdrawal->status, ['approved', 'processed', 'completed'])) bg-green-500/10 text-green-400
                                    @elseif($withdrawal->status === 'pending') bg-yellow-500/10 text-yellow-400
                                    @elseif(in_array($withdrawal->status, ['rejected', 'failed'])) bg-red-500/10 text-red-400
                                    @else bg-gray-500/10 text-gray-400 @endif">
                                    <span class="w-1.5 h-1.5 rounded-full mr-1.5
                                        @if(in_array($withdrawal->status, ['approved', 'processed', 'completed'])) bg-green-400
                                        @elseif($withdrawal->status === 'pending') bg-yellow-400
                                        @elseif(in_array($withdrawal->status, ['rejected', 'failed'])) bg-red-400
                                        @else bg-gray-400 @endif"></span>
                                    {{ ucfirst($withdrawal->status) }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-sm text-gray-400">{{ $withdrawal->created_at->format('M d, Y H:i') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="px-5 py-4 border-t border-white/[0.06]">
                {{ $withdrawals->withQueryString()->links() }}
            </div>
        </div>
    @else
        <!-- Empty State -->
        <x-merchant.empty-state
            icon="fa-solid fa-money-bill-transfer"
            title="No withdrawals found"
            message="No withdrawals match your current filters. Try adjusting your filter criteria or submit a new withdrawal request."
        />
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
    /* Number input spinner removal */
    input[type="number"]::-webkit-inner-spin-button,
    input[type="number"]::-webkit-outer-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    input[type="number"] {
        -moz-appearance: textfield;
    }
</style>
@endpush
