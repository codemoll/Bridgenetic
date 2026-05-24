@extends('layouts.merchant')
@section('title', $customer->customer_name)

@section('content')
<div x-data="{
    show_editCustomer: false,
    show_createAccount: false,
}">

    <!-- Page Header with Breadcrumbs -->
    <x-merchant.page-header :title="$customer->customer_name" :breadcrumbs="[
        ['label' => 'Dashboard', 'url' => route('merchant.dashboard')],
        ['label' => 'Customers', 'url' => route('merchant.customers')],
        ['label' => $customer->customer_name],
    ]">
        <x-slot:actions>
            <button @click="show_editCustomer = true"
                    class="inline-flex items-center px-4 py-2.5 border border-white/[0.08] text-gray-300 text-sm font-medium rounded-lg hover:bg-white/[0.05] hover:text-white transition min-h-[44px]">
                <i class="fas fa-edit mr-2"></i> Edit Customer
            </button>
            <button @click="show_createAccount = true"
                    class="inline-flex items-center px-5 py-2.5 bg-gradient-to-r from-purple-600 to-blue-600 hover:opacity-90 text-white text-sm font-medium rounded-lg transition min-h-[44px]">
                <i class="fas fa-plus mr-2"></i> Create Virtual Account
            </button>
        </x-slot:actions>
    </x-merchant.page-header>

    <!-- Customer Profile Card -->
    <div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl p-6 mb-6">
        <div class="flex items-center mb-6">
            <div class="w-14 h-14 bg-gradient-to-br from-purple-500/20 to-blue-500/20 rounded-full flex items-center justify-center border border-white/[0.08] mr-4">
                <span class="text-lg font-bold text-purple-400">{{ strtoupper(substr($customer->customer_name, 0, 2)) }}</span>
            </div>
            <div>
                <h2 class="text-xl font-semibold text-white">{{ $customer->customer_name }}</h2>
                <p class="text-sm text-gray-400">Customer since {{ $customer->created_at->format('M d, Y') }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            <!-- Email -->
            <div class="bg-white/[0.02] rounded-lg p-3 border border-white/[0.04]">
                <p class="text-xs text-gray-500 uppercase tracking-wider mb-1">Email</p>
                <p class="text-sm text-gray-200">{{ $customer->customer_email ?? 'N/A' }}</p>
            </div>
            <!-- Phone -->
            <div class="bg-white/[0.02] rounded-lg p-3 border border-white/[0.04]">
                <p class="text-xs text-gray-500 uppercase tracking-wider mb-1">Phone</p>
                <p class="text-sm text-gray-200">{{ $customer->customer_phone ?? 'N/A' }}</p>
            </div>
            <!-- Date of Birth -->
            <div class="bg-white/[0.02] rounded-lg p-3 border border-white/[0.04]">
                <p class="text-xs text-gray-500 uppercase tracking-wider mb-1">Date of Birth</p>
                <p class="text-sm text-gray-200">{{ $customer->date_of_birth ? \Carbon\Carbon::parse($customer->date_of_birth)->format('M d, Y') : 'N/A' }}</p>
            </div>
            <!-- Address -->
            <div class="bg-white/[0.02] rounded-lg p-3 border border-white/[0.04]">
                <p class="text-xs text-gray-500 uppercase tracking-wider mb-1">Address</p>
                <p class="text-sm text-gray-200">{{ $customer->address ?? 'N/A' }}</p>
            </div>
            <!-- City -->
            <div class="bg-white/[0.02] rounded-lg p-3 border border-white/[0.04]">
                <p class="text-xs text-gray-500 uppercase tracking-wider mb-1">City</p>
                <p class="text-sm text-gray-200">{{ $customer->city ?? 'N/A' }}</p>
            </div>
            <!-- Country -->
            <div class="bg-white/[0.02] rounded-lg p-3 border border-white/[0.04]">
                <p class="text-xs text-gray-500 uppercase tracking-wider mb-1">Country</p>
                <p class="text-sm text-gray-200">{{ $customer->country ?? 'N/A' }}</p>
            </div>
            <!-- Slug -->
            <div class="bg-white/[0.02] rounded-lg p-3 border border-white/[0.04]">
                <p class="text-xs text-gray-500 uppercase tracking-wider mb-1">Slug</p>
                <p class="text-sm text-gray-200 font-mono">{{ $customer->slug ?? 'N/A' }}</p>
            </div>
            <!-- Created Date -->
            <div class="bg-white/[0.02] rounded-lg p-3 border border-white/[0.04]">
                <p class="text-xs text-gray-500 uppercase tracking-wider mb-1">Created</p>
                <p class="text-sm text-gray-200">{{ $customer->created_at->format('M d, Y \a\t h:i A') }}</p>
            </div>
        </div>
    </div>

    <!-- Virtual Accounts Section -->
    <div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl overflow-hidden mb-6">
        <div class="flex items-center justify-between px-6 py-4 border-b border-white/[0.06]">
            <h3 class="text-lg font-semibold text-white flex items-center">
                <i class="fas fa-university mr-2 text-purple-400"></i> Virtual Accounts
                @if($customer->virtualAccounts->count() > 0)
                    <span class="ml-2 inline-flex items-center px-2 py-0.5 text-xs font-medium rounded-full bg-purple-500/10 text-purple-400 border border-purple-500/20">
                        {{ $customer->virtualAccounts->count() }}
                    </span>
                @endif
            </h3>
            <button @click="show_createAccount = true"
                    class="inline-flex items-center px-4 py-2 bg-gradient-to-r from-purple-600 to-blue-600 hover:opacity-90 text-white text-xs font-medium rounded-lg transition min-h-[36px]">
                <i class="fas fa-plus mr-1.5"></i> Create Account
            </button>
        </div>

        @if($customer->virtualAccounts->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-white/[0.06]">
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Account Number</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Account Name</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Bank</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/[0.04]">
                        @foreach($customer->virtualAccounts as $account)
                        <tr class="hover:bg-white/[0.02] transition-colors">
                            <td class="px-5 py-4 text-sm text-gray-200 font-mono">{{ $account->account_number }}</td>
                            <td class="px-5 py-4 text-sm text-gray-200">{{ $account->account_name }}</td>
                            <td class="px-5 py-4 text-sm text-gray-300">{{ $account->bank_name }}</td>
                            <td class="px-5 py-4">
                                @if($account->status === 'active')
                                    <span class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-full bg-green-500/10 text-green-400 border border-green-500/20">
                                        <i class="fas fa-check-circle mr-1 text-[10px]"></i> Active
                                    </span>
                                @elseif($account->status === 'pending')
                                    <span class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-full bg-yellow-500/10 text-yellow-400 border border-yellow-500/20">
                                        <i class="fas fa-clock mr-1 text-[10px]"></i> Pending
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-full bg-gray-500/10 text-gray-400 border border-gray-500/20">
                                        <i class="fas fa-times-circle mr-1 text-[10px]"></i> Inactive
                                    </span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="flex flex-col items-center justify-center text-center py-12">
                <div class="w-14 h-14 bg-white/[0.03] rounded-full flex items-center justify-center mb-4 border border-white/[0.06]">
                    <i class="fas fa-university text-gray-500 text-xl"></i>
                </div>
                <p class="text-gray-300 font-medium mb-1">No Virtual Accounts</p>
                <p class="text-sm text-gray-500">This customer doesn't have any virtual accounts yet.</p>
            </div>
        @endif
    </div>

    <!-- Transaction History Section -->
    <div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl overflow-hidden">
        <div class="flex items-center justify-between px-6 py-4 border-b border-white/[0.06]">
            <h3 class="text-lg font-semibold text-white flex items-center">
                <i class="fas fa-exchange-alt mr-2 text-blue-400"></i> Transaction History
                @if($recentTransactions->count() > 0)
                    <span class="ml-2 inline-flex items-center px-2 py-0.5 text-xs font-medium rounded-full bg-blue-500/10 text-blue-400 border border-blue-500/20">
                        {{ $recentTransactions->count() }}
                    </span>
                @endif
            </h3>
        </div>

        @if($recentTransactions->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-white/[0.06]">
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Reference</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Amount</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Status</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/[0.04]">
                        @foreach($recentTransactions as $transaction)
                        <tr class="hover:bg-white/[0.02] transition-colors">
                            <td class="px-5 py-4 text-sm text-gray-200 font-mono">{{ $transaction->transaction_reference }}</td>
                            <td class="px-5 py-4 text-sm text-white font-medium">₦{{ number_format($transaction->amount, 2) }}</td>
                            <td class="px-5 py-4">
                                @if($transaction->status === 'successful')
                                    <span class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-full bg-green-500/10 text-green-400 border border-green-500/20">
                                        Successful
                                    </span>
                                @elseif($transaction->status === 'pending')
                                    <span class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-full bg-yellow-500/10 text-yellow-400 border border-yellow-500/20">
                                        Pending
                                    </span>
                                @elseif($transaction->status === 'failed')
                                    <span class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-full bg-red-500/10 text-red-400 border border-red-500/20">
                                        Failed
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-full bg-gray-500/10 text-gray-400 border border-gray-500/20">
                                        {{ ucfirst($transaction->status) }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-sm text-gray-400">{{ $transaction->created_at->format('M d, Y h:i A') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="flex flex-col items-center justify-center text-center py-12">
                <div class="w-14 h-14 bg-white/[0.03] rounded-full flex items-center justify-center mb-4 border border-white/[0.06]">
                    <i class="fas fa-exchange-alt text-gray-500 text-xl"></i>
                </div>
                <p class="text-gray-300 font-medium mb-1">No Transactions Yet</p>
                <p class="text-sm text-gray-500">This customer hasn't made any transactions.</p>
            </div>
        @endif
    </div>

    <!-- Edit Customer Modal -->
    <x-merchant.modal name="editCustomer" title="Edit Customer" maxWidth="xl">
        <form method="POST" action="{{ route('merchant.customers.update', $customer) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <!-- Customer Name -->
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Full Name <span class="text-red-400">*</span></label>
                <input type="text" name="customer_name" value="{{ old('customer_name', $customer->customer_name) }}" required
                       class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.08] rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-purple-500/50 focus:ring-1 focus:ring-purple-500/50 transition">
                @error('customer_name')
                    <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <!-- Email & Phone -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Email <span class="text-red-400">*</span></label>
                    <input type="email" name="customer_email" value="{{ old('customer_email', $customer->customer_email) }}" required
                           class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.08] rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-purple-500/50 focus:ring-1 focus:ring-purple-500/50 transition">
                    @error('customer_email')
                        <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Phone <span class="text-red-400">*</span></label>
                    <input type="text" name="customer_phone" value="{{ old('customer_phone', $customer->customer_phone) }}" required
                           class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.08] rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-purple-500/50 focus:ring-1 focus:ring-purple-500/50 transition">
                    @error('customer_phone')
                        <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Date of Birth & City -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Date of Birth</label>
                    <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $customer->date_of_birth ? \Carbon\Carbon::parse($customer->date_of_birth)->format('Y-m-d') : '') }}"
                           class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.08] rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-purple-500/50 focus:ring-1 focus:ring-purple-500/50 transition">
                    @error('date_of_birth')
                        <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">City</label>
                    <input type="text" name="city" value="{{ old('city', $customer->city) }}"
                           placeholder="Lagos"
                           class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.08] rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-purple-500/50 focus:ring-1 focus:ring-purple-500/50 transition">
                    @error('city')
                        <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Address -->
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Address</label>
                <input type="text" name="address" value="{{ old('address', $customer->address) }}"
                       placeholder="123 Main Street, Ikeja"
                       class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.08] rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-purple-500/50 focus:ring-1 focus:ring-purple-500/50 transition">
                @error('address')
                    <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <!-- Country -->
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Country</label>
                <input type="text" name="country" value="{{ old('country', $customer->country) }}"
                       placeholder="Nigeria"
                       class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.08] rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-purple-500/50 focus:ring-1 focus:ring-purple-500/50 transition">
                @error('country')
                    <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <!-- Actions -->
            <div class="flex space-x-3 pt-3">
                <button type="button" @click="show_editCustomer = false"
                        class="flex-1 px-4 py-2.5 border border-white/[0.08] text-gray-300 text-sm font-medium rounded-lg hover:bg-white/[0.03] transition min-h-[44px]">
                    Cancel
                </button>
                <button type="submit"
                        class="flex-1 px-4 py-2.5 bg-gradient-to-r from-purple-600 to-blue-600 text-white text-sm font-medium rounded-lg hover:opacity-90 transition min-h-[44px]">
                    Update Customer
                </button>
            </div>
        </form>
    </x-merchant.modal>

    <!-- Create Virtual Account Modal -->
    <x-merchant.modal name="createAccount" title="Create Virtual Account" maxWidth="md">
        <div class="mb-4 p-3 rounded-lg bg-purple-500/10 border border-purple-500/20">
            <p class="text-sm text-gray-300"><i class="fas fa-info-circle mr-1.5 text-purple-400"></i> A dedicated bank account will be generated for <strong class="text-white">{{ $customer->customer_name }}</strong>. Any transfer to this account will be credited to your wallet.</p>
        </div>
        <form method="POST" action="{{ route('merchant.customers.create-account', $customer) }}" class="space-y-4">
            @csrf
            <!-- Provider (hidden, auto-selected) -->
            <input type="hidden" name="provider" value="flutterwave">
            <div class="flex space-x-3 pt-2">
                <button type="button" @click="show_createAccount = false"
                        class="flex-1 px-4 py-2.5 border border-white/[0.08] text-gray-300 text-sm font-medium rounded-lg hover:bg-white/[0.03] transition min-h-[44px]">
                    Cancel
                </button>
                <button type="submit"
                        class="flex-1 px-4 py-2.5 bg-gradient-to-r from-purple-600 to-blue-600 text-white text-sm font-medium rounded-lg hover:opacity-90 transition min-h-[44px]">
                    <i class="fas fa-university mr-1.5"></i> Generate Account
                </button>
            </div>
        </form>
    </x-merchant.modal>

</div>
@endsection

@push('styles')
<style>
    /* Dark theme date input styling */
    input[type="date"]::-webkit-calendar-picker-indicator {
        filter: invert(0.7);
    }
</style>
@endpush
