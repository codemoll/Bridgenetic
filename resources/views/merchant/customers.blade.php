@extends('layouts.merchant')
@section('title', 'Customers')

@section('content')
<div x-data="{
    show_addCustomer: false,
}">

    <!-- Page Header with Breadcrumbs and Action Buttons -->
    <x-merchant.page-header title="Customers" :breadcrumbs="[
        ['label' => 'Dashboard', 'url' => route('merchant.dashboard')],
        ['label' => 'Customers'],
    ]">
        <x-slot:actions>
            <x-merchant.export-button :csvUrl="route('merchant.customers.export', request()->query())" />
            <button @click="show_addCustomer = true"
                    class="inline-flex items-center px-5 py-2.5 bg-gradient-to-r from-purple-600 to-blue-600 hover:opacity-90 text-white text-sm font-medium rounded-lg transition min-h-[44px]">
                <i class="fas fa-plus mr-2"></i> Add Customer
            </button>
        </x-slot:actions>
    </x-merchant.page-header>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-merchant.stat-card
            title="Total Customers"
            :value="number_format($stats['total'])"
            icon="fa-solid fa-users"
            color="purple"
        />
        <x-merchant.stat-card
            title="This Month"
            :value="number_format($stats['this_month'])"
            icon="fa-solid fa-calendar"
            color="blue"
        />
        <x-merchant.stat-card
            title="With Accounts"
            :value="number_format($stats['with_accounts'])"
            icon="fa-solid fa-university"
            color="green"
        />
        <x-merchant.stat-card
            title="With Transactions"
            :value="number_format($stats['with_transactions'])"
            icon="fa-solid fa-exchange-alt"
            color="cyan"
        />
    </div>

    <!-- Filter Panel -->
    <form method="GET" action="{{ route('merchant.customers') }}">
        <x-merchant.filter-panel title="Filter Customers" :action="route('merchant.customers')">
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

            <!-- Has Virtual Accounts -->
            <div class="flex items-center pt-6">
                <label class="inline-flex items-center cursor-pointer">
                    <input type="checkbox" name="has_accounts" value="1" {{ request('has_accounts') ? 'checked' : '' }}
                           class="w-4 h-4 rounded border-white/[0.2] bg-white/[0.03] text-purple-600 focus:ring-purple-500/50 focus:ring-offset-0">
                    <span class="ml-2 text-sm text-gray-300">Has Virtual Accounts</span>
                </label>
            </div>

            <!-- Has Transactions -->
            <div class="flex items-center pt-6">
                <label class="inline-flex items-center cursor-pointer">
                    <input type="checkbox" name="has_transactions" value="1" {{ request('has_transactions') ? 'checked' : '' }}
                           class="w-4 h-4 rounded border-white/[0.2] bg-white/[0.03] text-purple-600 focus:ring-purple-500/50 focus:ring-offset-0">
                    <span class="ml-2 text-sm text-gray-300">Has Transactions</span>
                </label>
            </div>
        </x-merchant.filter-panel>
    </form>

    <!-- Search Bar -->
    <div class="mb-6">
        <form method="GET" action="{{ route('merchant.customers') }}" class="flex items-center gap-3">
            {{-- Preserve existing filter params --}}
            @if(request('date_from'))
                <input type="hidden" name="date_from" value="{{ request('date_from') }}">
            @endif
            @if(request('date_to'))
                <input type="hidden" name="date_to" value="{{ request('date_to') }}">
            @endif
            @if(request('has_accounts'))
                <input type="hidden" name="has_accounts" value="{{ request('has_accounts') }}">
            @endif
            @if(request('has_transactions'))
                <input type="hidden" name="has_transactions" value="{{ request('has_transactions') }}">
            @endif

            <div class="relative flex-1">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                    <i class="fa-solid fa-search text-gray-500 text-sm"></i>
                </div>
                <input
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Search by name, email, or phone..."
                    class="w-full bg-white/[0.03] border border-white/[0.08] rounded-xl pl-11 pr-4 py-3 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-purple-500/50 transition"
                >
            </div>
            <button type="submit" class="inline-flex items-center px-5 py-3 text-sm font-medium text-white bg-purple-600 hover:bg-purple-500 rounded-xl transition-colors duration-150">
                <i class="fa-solid fa-search text-xs mr-2"></i>
                Search
            </button>
        </form>
    </div>

    <!-- Customers Table -->
    @if($customers->count() > 0)
        <div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-white/[0.06]">
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Name</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Email</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Phone</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Virtual Accounts</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Created Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/[0.04]">
                        @foreach($customers as $customer)
                        <tr class="hover:bg-white/[0.02] cursor-pointer transition-colors"
                            onclick="window.location='{{ route('merchant.customers.show', $customer) }}'">
                            <td class="px-5 py-4">
                                <div class="flex items-center space-x-3">
                                    <div class="w-9 h-9 bg-gradient-to-br from-purple-500/20 to-blue-500/20 rounded-full flex items-center justify-center border border-white/[0.08]">
                                        <span class="text-xs font-bold text-purple-400">{{ strtoupper(substr($customer->customer_name, 0, 2)) }}</span>
                                    </div>
                                    <span class="text-sm font-medium text-white">{{ $customer->customer_name }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-sm text-gray-300">{{ $customer->customer_email ?? 'N/A' }}</td>
                            <td class="px-5 py-4 text-sm text-gray-300">{{ $customer->customer_phone ?? 'N/A' }}</td>
                            <td class="px-5 py-4">
                                @if($customer->virtual_accounts_count > 0)
                                    <span class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-full bg-green-500/10 text-green-400 border border-green-500/20">
                                        {{ $customer->virtual_accounts_count }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-full bg-gray-500/10 text-gray-500 border border-gray-500/20">
                                        0
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-sm text-gray-400">{{ $customer->created_at->format('M d, Y') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="px-5 py-4 border-t border-white/[0.06]">
                {{ $customers->withQueryString()->links() }}
            </div>
        </div>
    @else
        <!-- Empty State -->
        <x-merchant.empty-state
            icon="fa-solid fa-users"
            title="No customers found"
            message="No customers match your current filters. Try adjusting your search criteria or add a new customer."
        />
    @endif

    <!-- Add Customer Modal -->
    <x-merchant.modal name="addCustomer" title="Add New Customer" maxWidth="xl">
        <form method="POST" action="{{ route('merchant.customers.store') }}" class="space-y-4">
            @csrf

            <!-- Customer Name -->
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Full Name <span class="text-red-400">*</span></label>
                <input type="text" name="customer_name" value="{{ old('customer_name') }}" required
                       placeholder="e.g. Olamilekan Ademola"
                       class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.08] rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-purple-500/50 focus:ring-1 focus:ring-purple-500/50 transition">
                @error('customer_name')
                    <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <!-- Email & Phone -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Email <span class="text-red-400">*</span></label>
                    <input type="email" name="customer_email" value="{{ old('customer_email') }}" required
                           placeholder="email@example.com"
                           class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.08] rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-purple-500/50 focus:ring-1 focus:ring-purple-500/50 transition">
                    @error('customer_email')
                        <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Phone <span class="text-red-400">*</span></label>
                    <input type="text" name="customer_phone" value="{{ old('customer_phone') }}" required
                           placeholder="08012345678"
                           class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.08] rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-purple-500/50 focus:ring-1 focus:ring-purple-500/50 transition">
                    @error('customer_phone')
                        <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Date of Birth & City -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Date of Birth <span class="text-red-400">*</span></label>
                    <input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" required
                           class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.08] rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-purple-500/50 focus:ring-1 focus:ring-purple-500/50 transition">
                    @error('date_of_birth')
                        <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">City <span class="text-red-400">*</span></label>
                    <input type="text" name="city" value="{{ old('city') }}" required
                           placeholder="Lagos"
                           class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.08] rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-purple-500/50 focus:ring-1 focus:ring-purple-500/50 transition">
                    @error('city')
                        <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Address -->
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Address <span class="text-red-400">*</span></label>
                <input type="text" name="address" value="{{ old('address') }}" required
                       placeholder="123 Main Street, Ikeja"
                       class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.08] rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-purple-500/50 focus:ring-1 focus:ring-purple-500/50 transition">
                @error('address')
                    <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <!-- Country -->
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Country</label>
                <input type="text" name="country" value="{{ old('country', 'Nigeria') }}"
                       placeholder="Nigeria"
                       class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.08] rounded-lg text-sm text-white placeholder-gray-500 focus:outline-none focus:border-purple-500/50 focus:ring-1 focus:ring-purple-500/50 transition">
                @error('country')
                    <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <!-- Actions -->
            <div class="flex space-x-3 pt-3">
                <button type="button" @click="show_addCustomer = false"
                        class="flex-1 px-4 py-2.5 border border-white/[0.08] text-gray-300 text-sm font-medium rounded-lg hover:bg-white/[0.03] transition min-h-[44px]">
                    Cancel
                </button>
                <button type="submit"
                        class="flex-1 px-4 py-2.5 bg-gradient-to-r from-purple-600 to-blue-600 text-white text-sm font-medium rounded-lg hover:opacity-90 transition min-h-[44px]">
                    Create Customer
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
