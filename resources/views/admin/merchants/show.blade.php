@extends('layouts.admin')

@section('title', $merchant->business_name . ' - Merchant Detail')

@section('content')
<div class="space-y-6" x-data="{ activeTab: 'overview', showStatusModal: false, newStatus: '{{ $merchant->status }}' }">

    {{-- Page Header --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="flex items-center gap-4">
            <a href="{{ route('admin.merchants.index') }}"
               class="w-10 h-10 flex items-center justify-center rounded-lg bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                <i class="fas fa-arrow-left text-sm"></i>
            </a>
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-xl flex items-center justify-center shadow-lg shadow-indigo-500/20">
                    <span class="text-xl font-bold text-white">
                        {{ strtoupper(substr($merchant->business_name, 0, 2)) }}
                    </span>
                </div>
                <div>
                    <div class="flex items-center gap-3">
                        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ $merchant->business_name }}</h1>
                        @include('admin.partials.status-badge', ['status' => $merchant->status])
                    </div>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                        {{ $merchant->business_email }} &middot; Joined {{ $merchant->created_at->format('M d, Y') }}
                    </p>
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <button @click="showStatusModal = true"
                    class="inline-flex items-center px-4 py-2.5 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 text-sm font-medium rounded-lg text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-900 transition-colors shadow-sm">
                <i class="fas fa-exchange-alt mr-2 text-xs"></i> Change Status
            </button>
            @if($merchant->status === 'active')
                <form method="POST" action="{{ route('admin.merchants.status', $merchant) }}" class="inline">
                    @csrf @method('PUT')
                    <input type="hidden" name="status" value="suspended">
                    <button type="submit"
                            onclick="return confirm('Are you sure you want to suspend this merchant?')"
                            class="inline-flex items-center px-4 py-2.5 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-sm font-medium rounded-lg text-red-700 dark:text-red-400 hover:bg-red-100 dark:hover:bg-red-900/30 transition-colors shadow-sm">
                        <i class="fas fa-ban mr-2 text-xs"></i> Suspend
                    </button>
                </form>
            @elseif($merchant->status === 'suspended' || $merchant->status === 'frozen')
                <form method="POST" action="{{ route('admin.merchants.status', $merchant) }}" class="inline">
                    @csrf @method('PUT')
                    <input type="hidden" name="status" value="active">
                    <button type="submit"
                            onclick="return confirm('Are you sure you want to activate this merchant?')"
                            class="inline-flex items-center px-4 py-2.5 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 text-sm font-medium rounded-lg text-green-700 dark:text-green-400 hover:bg-green-100 dark:hover:bg-green-900/30 transition-colors shadow-sm">
                        <i class="fas fa-check-circle mr-2 text-xs"></i> Activate
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Stats Row --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 hover:shadow-md transition-shadow">
            <div class="flex items-center gap-2 mb-2">
                <div class="w-8 h-8 bg-green-100 dark:bg-green-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-chart-line text-green-600 dark:text-green-400 text-xs"></i>
                </div>
            </div>
            <p class="text-lg font-bold text-gray-900 dark:text-white">₦{{ number_format($stats['total_volume'], 0) }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Total Volume</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 hover:shadow-md transition-shadow">
            <div class="flex items-center gap-2 mb-2">
                <div class="w-8 h-8 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-exchange-alt text-blue-600 dark:text-blue-400 text-xs"></i>
                </div>
            </div>
            <p class="text-lg font-bold text-gray-900 dark:text-white">{{ number_format($stats['transaction_count']) }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Transactions</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 hover:shadow-md transition-shadow">
            <div class="flex items-center gap-2 mb-2">
                <div class="w-8 h-8 bg-amber-100 dark:bg-amber-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-percentage text-amber-600 dark:text-amber-400 text-xs"></i>
                </div>
            </div>
            <p class="text-lg font-bold text-gray-900 dark:text-white">{{ $stats['success_rate'] }}%</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Success Rate</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 hover:shadow-md transition-shadow">
            <div class="flex items-center gap-2 mb-2">
                <div class="w-8 h-8 bg-purple-100 dark:bg-purple-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-calculator text-purple-600 dark:text-purple-400 text-xs"></i>
                </div>
            </div>
            <p class="text-lg font-bold text-gray-900 dark:text-white">₦{{ number_format($stats['avg_transaction'], 0) }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Avg Transaction</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 hover:shadow-md transition-shadow">
            <div class="flex items-center gap-2 mb-2">
                <div class="w-8 h-8 bg-cyan-100 dark:bg-cyan-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-users text-cyan-600 dark:text-cyan-400 text-xs"></i>
                </div>
            </div>
            <p class="text-lg font-bold text-gray-900 dark:text-white">{{ number_format($stats['total_customers']) }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Customers</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 hover:shadow-md transition-shadow">
            <div class="flex items-center gap-2 mb-2">
                <div class="w-8 h-8 bg-rose-100 dark:bg-rose-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-university text-rose-600 dark:text-rose-400 text-xs"></i>
                </div>
            </div>
            <p class="text-lg font-bold text-gray-900 dark:text-white">{{ number_format($stats['total_virtual_accounts']) }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Virtual Accounts</p>
        </div>
    </div>

    {{-- Tab Navigation --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
        <div class="border-b border-gray-200 dark:border-gray-700">
            <nav class="flex overflow-x-auto px-6 -mb-px" aria-label="Tabs">
                <button @click="activeTab = 'overview'"
                        :class="activeTab === 'overview' ? 'border-indigo-500 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:border-gray-300'"
                        class="whitespace-nowrap py-4 px-4 border-b-2 font-medium text-sm transition-colors">
                    <i class="fas fa-user mr-2"></i>Overview
                </button>
                <button @click="activeTab = 'transactions'"
                        :class="activeTab === 'transactions' ? 'border-indigo-500 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:border-gray-300'"
                        class="whitespace-nowrap py-4 px-4 border-b-2 font-medium text-sm transition-colors">
                    <i class="fas fa-exchange-alt mr-2"></i>Transactions
                    <span class="ml-1 px-2 py-0.5 rounded-full text-xs bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400">{{ $stats['transaction_count'] }}</span>
                </button>
                <button @click="activeTab = 'withdrawals'"
                        :class="activeTab === 'withdrawals' ? 'border-indigo-500 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:border-gray-300'"
                        class="whitespace-nowrap py-4 px-4 border-b-2 font-medium text-sm transition-colors">
                    <i class="fas fa-money-bill-wave mr-2"></i>Withdrawals
                    @if($stats['pending_withdrawals'] > 0)
                        <span class="ml-1 px-2 py-0.5 rounded-full text-xs bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400">{{ $stats['pending_withdrawals'] }} pending</span>
                    @endif
                </button>
                <button @click="activeTab = 'kyc'"
                        :class="activeTab === 'kyc' ? 'border-indigo-500 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:border-gray-300'"
                        class="whitespace-nowrap py-4 px-4 border-b-2 font-medium text-sm transition-colors">
                    <i class="fas fa-file-alt mr-2"></i>KYC Documents
                </button>
                <button @click="activeTab = 'apikeys'"
                        :class="activeTab === 'apikeys' ? 'border-indigo-500 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:border-gray-300'"
                        class="whitespace-nowrap py-4 px-4 border-b-2 font-medium text-sm transition-colors">
                    <i class="fas fa-key mr-2"></i>API Keys
                </button>
                <button @click="activeTab = 'settings'"
                        :class="activeTab === 'settings' ? 'border-indigo-500 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:border-gray-300'"
                        class="whitespace-nowrap py-4 px-4 border-b-2 font-medium text-sm transition-colors">
                    <i class="fas fa-cog mr-2"></i>Settings
                </button>
            </nav>
        </div>

        {{-- Tab Content --}}
        <div class="p-6">

            {{-- Overview Tab --}}
            <div x-show="activeTab === 'overview'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    {{-- Profile Information --}}
                    <div class="lg:col-span-2 space-y-6">
                        <div class="bg-gray-50 dark:bg-gray-700/30 rounded-xl p-6">
                            <h3 class="text-sm font-semibold text-gray-900 dark:text-white uppercase tracking-wider mb-4">Business Information</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                <div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Business Name</p>
                                    <p class="text-sm font-medium text-gray-900 dark:text-white mt-1">{{ $merchant->business_name }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Email Address</p>
                                    <p class="text-sm font-medium text-gray-900 dark:text-white mt-1">{{ $merchant->business_email }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Phone Number</p>
                                    <p class="text-sm font-medium text-gray-900 dark:text-white mt-1">{{ $merchant->phone ?? 'Not provided' }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Business Type</p>
                                    <p class="text-sm font-medium text-gray-900 dark:text-white mt-1">{{ ucfirst($merchant->business_type ?? 'Not specified') }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Business Category</p>
                                    <p class="text-sm font-medium text-gray-900 dark:text-white mt-1">{{ ucfirst($merchant->business_category ?? 'Not specified') }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">KYC Status</p>
                                    <div class="mt-1">
                                        @include('admin.partials.status-badge', ['status' => $merchant->kyc_status])
                                    </div>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Address</p>
                                    <p class="text-sm font-medium text-gray-900 dark:text-white mt-1">{{ $merchant->business_address ?? 'Not provided' }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Location</p>
                                    <p class="text-sm font-medium text-gray-900 dark:text-white mt-1">
                                        {{ collect([$merchant->city, $merchant->state, $merchant->country])->filter()->implode(', ') ?: 'Not provided' }}
                                    </p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Registered</p>
                                    <p class="text-sm font-medium text-gray-900 dark:text-white mt-1">{{ $merchant->created_at->format('F d, Y \a\t h:i A') }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Email Verified</p>
                                    <p class="text-sm font-medium text-gray-900 dark:text-white mt-1">
                                        {{ $merchant->email_verified_at ? $merchant->email_verified_at->format('M d, Y') : 'Not verified' }}
                                    </p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Full Name</p>
                                    <p class="text-sm font-medium text-gray-900 dark:text-white mt-1">
                                        {{ ($merchant->kyc->first_name ?? '') . ' ' . ($merchant->kyc->last_name ?? '') ?: '—' }}
                                    </p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Website</p>
                                    <p class="text-sm font-medium text-gray-900 dark:text-white mt-1">
                                        @if($merchant->kyc->website ?? $merchant->website ?? null)
                                            <a href="{{ $merchant->kyc->website ?? $merchant->website }}" target="_blank" class="text-indigo-600 dark:text-indigo-400 hover:underline">{{ $merchant->kyc->website ?? $merchant->website }}</a>
                                        @else
                                            —
                                        @endif
                                    </p>
                                </div>
                                <div class="sm:col-span-2">
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Business Description</p>
                                    <p class="text-sm font-medium text-gray-900 dark:text-white mt-1">{{ $merchant->kyc->business_description ?? $merchant->business_description ?? '—' }}</p>
                                </div>
                            </div>
                        </div>

                        {{-- Webhook Configuration --}}
                        <div class="bg-gray-50 dark:bg-gray-700/30 rounded-xl p-6">
                            <h3 class="text-sm font-semibold text-gray-900 dark:text-white uppercase tracking-wider mb-4">Webhook Configuration</h3>
                            <div class="flex items-center gap-3">
                                <div class="flex-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-lg px-4 py-3">
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Webhook URL</p>
                                    @if($merchant->webhook_url)
                                        <code class="text-sm text-gray-900 dark:text-gray-200 font-mono break-all">{{ $merchant->webhook_url }}</code>
                                    @else
                                        <p class="text-sm text-gray-400 dark:text-gray-500 italic">No webhook URL configured</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Sidebar: Balance & Quick Stats --}}
                    <div class="space-y-6">
                        {{-- Balance Card --}}
                        <div class="bg-gradient-to-br from-indigo-500 to-purple-600 rounded-xl p-6 text-white shadow-lg shadow-indigo-500/20">
                            <h3 class="text-sm font-medium text-indigo-100 uppercase tracking-wider mb-4">Balance Overview</h3>
                            <div class="space-y-4">
                                <div>
                                    <p class="text-indigo-200 text-xs">Available Balance</p>
                                    <p class="text-2xl font-bold">₦{{ number_format($merchant->available_balance, 2) }}</p>
                                </div>
                                <div class="border-t border-indigo-400/30 pt-3 grid grid-cols-2 gap-3">
                                    <div>
                                        <p class="text-indigo-200 text-xs">Pending</p>
                                        <p class="text-lg font-semibold">₦{{ number_format($merchant->pending_balance, 2) }}</p>
                                    </div>
                                    <div>
                                        <p class="text-indigo-200 text-xs">Withdrawn</p>
                                        <p class="text-lg font-semibold">₦{{ number_format($merchant->withdrawn_balance, 2) }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Quick Info --}}
                        <div class="bg-gray-50 dark:bg-gray-700/30 rounded-xl p-6">
                            <h3 class="text-sm font-semibold text-gray-900 dark:text-white uppercase tracking-wider mb-4">Quick Info</h3>
                            <div class="space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-sm text-gray-500 dark:text-gray-400">Merchant ID</span>
                                    <span class="text-sm font-mono font-medium text-gray-900 dark:text-white">#{{ $merchant->id }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-sm text-gray-500 dark:text-gray-400">Slug</span>
                                    <span class="text-sm font-mono font-medium text-gray-900 dark:text-white">{{ $merchant->slug }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-sm text-gray-500 dark:text-gray-400">API Keys</span>
                                    <span class="text-sm font-medium text-gray-900 dark:text-white">{{ $merchant->apiKeys->count() }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-sm text-gray-500 dark:text-gray-400">Pending Withdrawals</span>
                                    <span class="text-sm font-medium {{ $stats['pending_withdrawals'] > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-gray-900 dark:text-white' }}">{{ $stats['pending_withdrawals'] }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-sm text-gray-500 dark:text-gray-400">Total Withdrawn</span>
                                    <span class="text-sm font-medium text-gray-900 dark:text-white">₦{{ number_format($stats['total_withdrawn'], 0) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Transactions Tab --}}
            <div x-show="activeTab === 'transactions'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" style="display: none;">
                @if($merchant->transactions->count() > 0)
                    <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-50 dark:bg-gray-700/50 border-b border-gray-200 dark:border-gray-700">
                                <tr>
                                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Reference</th>
                                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Amount</th>
                                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Fee</th>
                                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Type</th>
                                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Date</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach($merchant->transactions as $transaction)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                                        <td class="px-5 py-3.5 whitespace-nowrap">
                                            <a href="{{ route('admin.transactions.show', $transaction) }}"
                                               class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 font-medium text-xs font-mono">
                                                {{ $transaction->transaction_reference }}
                                            </a>
                                        </td>
                                        <td class="px-5 py-3.5 whitespace-nowrap text-gray-900 dark:text-white font-medium">
                                            ₦{{ number_format($transaction->amount, 2) }}
                                        </td>
                                        <td class="px-5 py-3.5 whitespace-nowrap text-gray-500 dark:text-gray-400">
                                            ₦{{ number_format($transaction->fee, 2) }}
                                        </td>
                                        <td class="px-5 py-3.5 whitespace-nowrap">
                                            <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium {{ $transaction->type === 'deposit' ? 'bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400 ring-1 ring-blue-600/10' : 'bg-purple-50 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400 ring-1 ring-purple-600/10' }}">
                                                {{ ucfirst($transaction->type) }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-3.5 whitespace-nowrap">
                                            @include('admin.partials.status-badge', ['status' => $transaction->status])
                                        </td>
                                        <td class="px-5 py-3.5 whitespace-nowrap text-gray-500 dark:text-gray-400 text-xs">
                                            {{ $transaction->created_at->format('M d, Y H:i') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-4 text-xs text-gray-500 dark:text-gray-400">Showing latest 20 transactions. <a href="{{ route('admin.transactions.index', ['search' => $merchant->business_name]) }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">View all transactions →</a></p>
                @else
                    <div class="flex flex-col items-center justify-center py-16">
                        <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mb-4">
                            <i class="fas fa-exchange-alt text-gray-400 dark:text-gray-500 text-xl"></i>
                        </div>
                        <p class="text-sm font-medium text-gray-900 dark:text-white">No transactions yet</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Transactions will appear here once the merchant starts processing payments.</p>
                    </div>
                @endif
            </div>

            {{-- Withdrawals Tab --}}
            <div x-show="activeTab === 'withdrawals'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" style="display: none;">
                @if($merchant->withdrawals->count() > 0)
                    <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-50 dark:bg-gray-700/50 border-b border-gray-200 dark:border-gray-700">
                                <tr>
                                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Reference</th>
                                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Amount</th>
                                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Fee</th>
                                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Bank</th>
                                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Account</th>
                                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Date</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach($merchant->withdrawals as $withdrawal)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                                        <td class="px-5 py-3.5 whitespace-nowrap text-xs font-mono font-medium text-gray-900 dark:text-white">
                                            {{ $withdrawal->reference }}
                                        </td>
                                        <td class="px-5 py-3.5 whitespace-nowrap text-gray-900 dark:text-white font-medium">
                                            ₦{{ number_format($withdrawal->amount, 2) }}
                                        </td>
                                        <td class="px-5 py-3.5 whitespace-nowrap text-gray-500 dark:text-gray-400">
                                            ₦{{ number_format($withdrawal->fee, 2) }}
                                        </td>
                                        <td class="px-5 py-3.5 whitespace-nowrap text-gray-700 dark:text-gray-300">
                                            {{ $withdrawal->bank_name }}
                                        </td>
                                        <td class="px-5 py-3.5 whitespace-nowrap text-gray-700 dark:text-gray-300 font-mono text-xs">
                                            {{ $withdrawal->account_number }}
                                        </td>
                                        <td class="px-5 py-3.5 whitespace-nowrap">
                                            @include('admin.partials.status-badge', ['status' => $withdrawal->status])
                                        </td>
                                        <td class="px-5 py-3.5 whitespace-nowrap text-gray-500 dark:text-gray-400 text-xs">
                                            {{ $withdrawal->created_at->format('M d, Y H:i') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-4 text-xs text-gray-500 dark:text-gray-400">Showing latest 20 withdrawals.</p>
                @else
                    <div class="flex flex-col items-center justify-center py-16">
                        <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mb-4">
                            <i class="fas fa-money-bill-wave text-gray-400 dark:text-gray-500 text-xl"></i>
                        </div>
                        <p class="text-sm font-medium text-gray-900 dark:text-white">No withdrawals yet</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Withdrawal requests will appear here.</p>
                    </div>
                @endif
            </div>

            {{-- KYC Documents Tab --}}
            <div x-show="activeTab === 'kyc'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" style="display: none;">
                @if($merchant->kyc)
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
                        @php
                            $documents = [
                                ['label' => 'Government ID', 'path' => $merchant->kyc->government_id_path, 'icon' => 'fa-id-card'],
                                ['label' => 'Proof of Address', 'path' => $merchant->kyc->proof_of_address_path, 'icon' => 'fa-map-marker-alt'],
                                ['label' => 'Passport Photo', 'path' => $merchant->kyc->passport_photo_path, 'icon' => 'fa-portrait'],
                                ['label' => 'CAC Certificate', 'path' => $merchant->kyc->cac_certificate_path, 'icon' => 'fa-certificate'],
                                ['label' => 'Director ID', 'path' => $merchant->kyc->director_id_path, 'icon' => 'fa-user-tie'],
                                ['label' => 'Business Address Proof', 'path' => $merchant->kyc->business_address_proof_path, 'icon' => 'fa-building'],
                                ['label' => 'Utility Bill', 'path' => $merchant->kyc->utility_bill_path, 'icon' => 'fa-file-invoice'],
                            ];
                        @endphp

                        @foreach($documents as $doc)
                            <div class="bg-gray-50 dark:bg-gray-700/30 rounded-xl p-5 border border-gray-100 dark:border-gray-700 hover:border-indigo-200 dark:hover:border-indigo-800 transition-colors">
                                <div class="flex items-start justify-between mb-3">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-lg {{ $doc['path'] ? 'bg-green-100 dark:bg-green-900/30' : 'bg-gray-100 dark:bg-gray-700' }} flex items-center justify-center">
                                            <i class="fas {{ $doc['icon'] }} {{ $doc['path'] ? 'text-green-600 dark:text-green-400' : 'text-gray-400 dark:text-gray-500' }} text-sm"></i>
                                        </div>
                                        <span class="text-sm font-medium text-gray-900 dark:text-white">{{ $doc['label'] }}</span>
                                    </div>
                                    @if($doc['path'])
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400">
                                            <i class="fas fa-check text-[10px] mr-1"></i> Uploaded
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400">
                                            Missing
                                        </span>
                                    @endif
                                </div>
                                @if($doc['path'])
                                    <a href="{{ route('admin.kyc-document', [$merchant, Str::snake(str_replace(' ', '_', strtolower($doc['label'])))]) }}"
                                       target="_blank"
                                       class="inline-flex items-center text-xs text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 font-medium">
                                        <i class="fas fa-external-link-alt mr-1.5"></i> View Document
                                    </a>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    {{-- KYC Additional Info --}}
                    <div class="bg-gray-50 dark:bg-gray-700/30 rounded-xl p-6">
                        <h4 class="text-sm font-semibold text-gray-900 dark:text-white mb-4">Additional KYC Information</h4>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <p class="text-xs text-gray-500 dark:text-gray-400">CAC Registration No.</p>
                                <p class="text-sm font-medium text-gray-900 dark:text-white mt-1">{{ $merchant->kyc->cac_registration_number ?? 'Not provided' }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Submitted At</p>
                                <p class="text-sm font-medium text-gray-900 dark:text-white mt-1">{{ $merchant->kyc->submitted_at ? $merchant->kyc->submitted_at->format('M d, Y H:i') : 'Not submitted' }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Reviewed At</p>
                                <p class="text-sm font-medium text-gray-900 dark:text-white mt-1">{{ $merchant->kyc->reviewed_at ? $merchant->kyc->reviewed_at->format('M d, Y H:i') : 'Not reviewed' }}</p>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="flex flex-col items-center justify-center py-16">
                        <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mb-4">
                            <i class="fas fa-file-alt text-gray-400 dark:text-gray-500 text-xl"></i>
                        </div>
                        <p class="text-sm font-medium text-gray-900 dark:text-white">No KYC documents submitted</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">The merchant has not submitted any KYC documents yet.</p>
                    </div>
                @endif
            </div>

            {{-- API Keys Tab --}}
            <div x-show="activeTab === 'apikeys'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" style="display: none;">
                @if($merchant->apiKeys->count() > 0)
                    <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-50 dark:bg-gray-700/50 border-b border-gray-200 dark:border-gray-700">
                                <tr>
                                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">API Key</th>
                                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Last Used</th>
                                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Created</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach($merchant->apiKeys as $apiKey)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                                        <td class="px-5 py-3.5 whitespace-nowrap">
                                            <code class="text-xs bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-300 px-3 py-1.5 rounded-md font-mono border border-gray-200 dark:border-gray-600">
                                                {{ Str::mask($apiKey->key, '*', 8) }}
                                            </code>
                                        </td>
                                        <td class="px-5 py-3.5 whitespace-nowrap">
                                            @if($apiKey->is_active)
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-green-50 text-green-700 dark:bg-green-900/30 dark:text-green-400 ring-1 ring-green-600/10">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-green-500 mr-1.5"></span> Active
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-gray-50 text-gray-600 dark:bg-gray-700 dark:text-gray-400 ring-1 ring-gray-500/10">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-gray-400 mr-1.5"></span> Inactive
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3.5 whitespace-nowrap text-gray-500 dark:text-gray-400 text-xs">
                                            {{ $apiKey->last_used_at ? $apiKey->last_used_at->format('M d, Y H:i') : 'Never used' }}
                                        </td>
                                        <td class="px-5 py-3.5 whitespace-nowrap text-gray-500 dark:text-gray-400 text-xs">
                                            {{ $apiKey->created_at->format('M d, Y H:i') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="flex flex-col items-center justify-center py-16">
                        <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mb-4">
                            <i class="fas fa-key text-gray-400 dark:text-gray-500 text-xl"></i>
                        </div>
                        <p class="text-sm font-medium text-gray-900 dark:text-white">No API keys generated</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">The merchant has not generated any API keys yet.</p>
                    </div>
                @endif
            </div>

            {{-- Settings Tab --}}
            <div x-show="activeTab === 'settings'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" style="display: none;">
                <div class="space-y-6">
                    {{-- Status Management --}}
                    <div class="bg-gray-50 dark:bg-gray-700/30 rounded-xl p-6">
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-white uppercase tracking-wider mb-4">Status Management</h3>
                        <form method="POST" action="{{ route('admin.merchants.status', $merchant) }}" class="flex items-end gap-4">
                            @csrf
                            @method('PUT')
                            <div class="flex-1 max-w-xs">
                                <label for="settings_status" class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1.5">Current Status</label>
                                <select name="status" id="settings_status"
                                        class="w-full py-2.5 px-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-200 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-colors">
                                    <option value="active" {{ $merchant->status === 'active' ? 'selected' : '' }}>Active</option>
                                    <option value="inactive" {{ $merchant->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                    <option value="suspended" {{ $merchant->status === 'suspended' ? 'selected' : '' }}>Suspended</option>
                                    <option value="frozen" {{ $merchant->status === 'frozen' ? 'selected' : '' }}>Frozen</option>
                                </select>
                            </div>
                            <button type="submit"
                                    class="px-5 py-2.5 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition-colors shadow-sm">
                                Update Status
                            </button>
                        </form>
                    </div>

                    {{-- KYC Status Management --}}
                    <div class="bg-gray-50 dark:bg-gray-700/30 rounded-xl p-6">
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-white uppercase tracking-wider mb-4">KYC Status Management</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mb-4">Change the merchant's KYC verification status. Revoking approval will deactivate their account.</p>
                        <form method="POST" action="{{ route('admin.merchants.kyc-status', $merchant) }}" class="space-y-4"
                              x-data="{ kycStatus: '{{ $merchant->kyc_status }}', showReason: false }"
                              x-init="$watch('kycStatus', val => showReason = val === 'rejected')">
                            @csrf
                            @method('PUT')
                            <div class="flex items-end gap-4">
                                <div class="flex-1 max-w-xs">
                                    <label for="kyc_status_select" class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1.5">KYC Status</label>
                                    <select name="kyc_status" id="kyc_status_select" x-model="kycStatus"
                                            class="w-full py-2.5 px-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-200 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-colors">
                                        <option value="pending" {{ $merchant->kyc_status === 'pending' ? 'selected' : '' }}>Pending</option>
                                        <option value="submitted" {{ $merchant->kyc_status === 'submitted' ? 'selected' : '' }}>Submitted</option>
                                        <option value="approved" {{ $merchant->kyc_status === 'approved' ? 'selected' : '' }}>Approved</option>
                                        <option value="rejected" {{ $merchant->kyc_status === 'rejected' ? 'selected' : '' }}>Rejected</option>
                                    </select>
                                </div>
                                <button type="submit"
                                        onclick="return confirm('Are you sure you want to change the KYC status? This may affect the merchant\'s access.')"
                                        class="px-5 py-2.5 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition-colors shadow-sm">
                                    Update KYC Status
                                </button>
                            </div>
                            <div x-show="showReason" x-transition x-cloak>
                                <label for="kyc_reason" class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1.5">Rejection Reason</label>
                                <textarea name="reason" id="kyc_reason" rows="2"
                                          placeholder="Explain why the KYC is being rejected..."
                                          class="w-full py-2.5 px-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-200 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-colors resize-none"></textarea>
                            </div>
                        </form>
                    </div>

                    {{-- Danger Zone --}}
                    <div class="border border-red-200 dark:border-red-800/50 rounded-xl p-6 bg-red-50/50 dark:bg-red-900/10">
                        <h3 class="text-sm font-semibold text-red-800 dark:text-red-400 uppercase tracking-wider mb-2">Danger Zone</h3>
                        <p class="text-sm text-red-600 dark:text-red-400/80 mb-4">These actions are irreversible. Please proceed with caution.</p>
                        <div class="flex flex-wrap gap-3">
                            @if($merchant->status !== 'frozen')
                                <form method="POST" action="{{ route('admin.merchants.status', $merchant) }}" class="inline">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="status" value="frozen">
                                    <button type="submit"
                                            onclick="return confirm('Are you sure you want to FREEZE this merchant? This will block all transactions and withdrawals.')"
                                            class="inline-flex items-center px-4 py-2.5 bg-white dark:bg-gray-800 border border-red-300 dark:border-red-700 text-sm font-medium rounded-lg text-red-700 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                                        <i class="fas fa-snowflake mr-2"></i> Freeze Account
                                    </button>
                                </form>
                            @endif
                            @if($merchant->status !== 'suspended')
                                <form method="POST" action="{{ route('admin.merchants.status', $merchant) }}" class="inline">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="status" value="suspended">
                                    <button type="submit"
                                            onclick="return confirm('Are you sure you want to SUSPEND this merchant? They will lose access to their dashboard.')"
                                            class="inline-flex items-center px-4 py-2.5 bg-white dark:bg-gray-800 border border-red-300 dark:border-red-700 text-sm font-medium rounded-lg text-red-700 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                                        <i class="fas fa-ban mr-2"></i> Suspend Account
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    {{-- Status Change Modal --}}
    <div x-show="showStatusModal"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4"
         style="display: none;">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm" @click="showStatusModal = false"></div>

        <div x-show="showStatusModal"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 scale-95 translate-y-4"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-4"
             class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-700 w-full max-w-md p-6 z-10">

            <div class="flex items-center justify-between mb-5">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-indigo-100 dark:bg-indigo-900/30 rounded-lg flex items-center justify-center">
                        <i class="fas fa-exchange-alt text-indigo-600 dark:text-indigo-400"></i>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Change Status</h3>
                </div>
                <button @click="showStatusModal = false" class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <p class="text-sm text-gray-600 dark:text-gray-400 mb-5">
                Change the status of <strong class="text-gray-900 dark:text-white">{{ $merchant->business_name }}</strong>. This action will take effect immediately.
            </p>

            <form method="POST" action="{{ route('admin.merchants.status', $merchant) }}">
                @csrf
                @method('PUT')

                <div class="mb-5">
                    <label for="modal_status" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">New Status</label>
                    <select name="status"
                            id="modal_status"
                            x-model="newStatus"
                            class="w-full py-2.5 px-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-200 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-colors">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="suspended">Suspended</option>
                        <option value="frozen">Frozen</option>
                    </select>
                </div>

                <div class="flex items-center justify-end gap-3">
                    <button type="button"
                            @click="showStatusModal = false"
                            class="px-4 py-2.5 text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-5 py-2.5 text-sm font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition-colors shadow-sm">
                        <i class="fas fa-check mr-1.5"></i> Confirm Change
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
