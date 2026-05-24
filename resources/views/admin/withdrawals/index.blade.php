@extends('layouts.admin')
@section('title', 'Withdrawals')

@section('content')
<div class="space-y-6" x-data="{ rejectModalOpen: false, rejectWithdrawalId: null, rejectAction: '' }">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Withdrawals</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Manage and process merchant withdrawal requests</p>
        </div>
        <div class="flex items-center gap-3">
            @if($summaryStats['pendingCount'] > 0)
                <span class="inline-flex items-center gap-1.5 text-sm font-medium text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-900/20 px-3 py-1.5 rounded-lg border border-amber-200 dark:border-amber-800">
                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                    {{ $summaryStats['pendingCount'] }} pending
                </span>
            @endif
            <span class="text-sm text-gray-500 dark:text-gray-400 bg-gray-100 dark:bg-gray-700 px-3 py-1.5 rounded-lg">
                <i class="fas fa-money-bill-wave mr-1"></i> {{ number_format($summaryStats['totalCount']) }} {{ Str::plural('withdrawal', $summaryStats['totalCount']) }}
            </span>
        </div>
    </div>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- Pending Amount --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 border-l-4 border-l-amber-500">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center">
                    <i class="fas fa-clock text-amber-600 dark:text-amber-400"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Pending Amount</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">₦{{ number_format($summaryStats['totalPendingAmount'], 2) }}</p>
                </div>
            </div>
        </div>
        {{-- Pending Count --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 border-l-4 border-l-orange-500">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-orange-100 dark:bg-orange-900/30 flex items-center justify-center">
                    <i class="fas fa-hourglass-half text-orange-600 dark:text-orange-400"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Pending Requests</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format($summaryStats['pendingCount']) }}</p>
                </div>
            </div>
        </div>
        {{-- Approved Today --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 border-l-4 border-l-green-500">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-green-100 dark:bg-green-900/30 flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-600 dark:text-green-400"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Approved Today</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">₦{{ number_format($summaryStats['approvedTodayAmount'], 2) }}</p>
                </div>
            </div>
        </div>
        {{-- Rejected Today --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 border-l-4 border-l-red-500">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center">
                    <i class="fas fa-times-circle text-red-600 dark:text-red-400"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Rejected Today</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">₦{{ number_format($summaryStats['rejectedTodayAmount'], 2) }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Search & Filters --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
        <form method="GET" action="{{ route('admin.withdrawals.index') }}" class="flex flex-col lg:flex-row gap-3">
            <div class="flex-1">
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3">
                        <i class="fas fa-search text-gray-400"></i>
                    </span>
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Search by reference, account number, or merchant..."
                           class="w-full pl-10 pr-4 py-2.5 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-200 placeholder-gray-400 dark:placeholder-gray-500 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                </div>
            </div>
            <select name="status" class="py-2.5 px-3 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-200 text-sm focus:ring-2 focus:ring-indigo-500 w-full lg:w-40">
                <option value="">All Status</option>
                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="processing" {{ request('status') === 'processing' ? 'selected' : '' }}>Processing</option>
                <option value="successful" {{ request('status') === 'successful' ? 'selected' : '' }}>Successful</option>
                <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Failed</option>
                <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
            </select>
            <input type="date" name="start_date" value="{{ request('start_date') }}" placeholder="From"
                   class="py-2.5 px-3 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-200 text-sm focus:ring-2 focus:ring-indigo-500 w-full lg:w-40">
            <input type="date" name="end_date" value="{{ request('end_date') }}" placeholder="To"
                   class="py-2.5 px-3 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-200 text-sm focus:ring-2 focus:ring-indigo-500 w-full lg:w-40">
            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2.5 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition-colors">
                    <i class="fas fa-search mr-1"></i> Search
                </button>
                @if(request('search') || request('status') || request('start_date') || request('end_date'))
                    <a href="{{ route('admin.withdrawals.index') }}" class="px-4 py-2.5 bg-gray-100 dark:bg-gray-600 text-gray-700 dark:text-gray-200 text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-gray-500 transition-colors">
                        <i class="fas fa-times mr-1"></i> Clear
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Withdrawals Table --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden border-t-2 border-t-amber-500">
        @if($withdrawals->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700/50 border-b border-gray-200 dark:border-gray-700">
                        <tr>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Merchant</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Reference</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Amount</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Bank Details</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Date</th>
                            <th class="px-5 py-3.5 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($withdrawals as $withdrawal)
                        @php
                            $merchantName = $withdrawal->merchant->business_name ?? 'Unknown';
                            $avatarColors = ['bg-indigo-500', 'bg-teal-500', 'bg-purple-500', 'bg-pink-500', 'bg-amber-500', 'bg-blue-500', 'bg-green-500', 'bg-red-500'];
                            $avatarColor = $avatarColors[($withdrawal->merchant->id ?? 0) % count($avatarColors)];
                        @endphp
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors">
                            {{-- Merchant --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full {{ $avatarColor }} flex items-center justify-center text-white text-xs font-semibold flex-shrink-0">
                                        {{ strtoupper(substr($merchantName, 0, 2)) }}
                                    </div>
                                    <div class="min-w-0">
                                        @if($withdrawal->merchant)
                                            <a href="{{ route('admin.merchants.show', $withdrawal->merchant) }}" class="text-sm font-semibold text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 truncate block">
                                                {{ $merchantName }}
                                            </a>
                                        @else
                                            <span class="text-sm font-semibold text-gray-900 dark:text-white truncate block">{{ $merchantName }}</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            {{-- Reference --}}
                            <td class="px-5 py-4">
                                <span class="text-sm font-mono text-gray-700 dark:text-gray-300">{{ $withdrawal->reference ?? 'N/A' }}</span>
                            </td>
                            {{-- Amount --}}
                            <td class="px-5 py-4">
                                <div>
                                    <span class="text-sm font-semibold text-gray-900 dark:text-white">₦{{ number_format($withdrawal->amount, 2) }}</span>
                                    @if($withdrawal->fee > 0)
                                        <p class="text-xs text-gray-400 dark:text-gray-500">Fee: ₦{{ number_format($withdrawal->fee, 2) }}</p>
                                    @endif
                                </div>
                            </td>
                            {{-- Bank Details --}}
                            <td class="px-5 py-4">
                                <div>
                                    <p class="text-sm text-gray-700 dark:text-gray-300">{{ $withdrawal->bank_name ?? '—' }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $withdrawal->account_number ?? '—' }} &bull; {{ $withdrawal->account_name ?? '—' }}</p>
                                </div>
                            </td>
                            {{-- Status --}}
                            <td class="px-5 py-4">
                                @include('admin.partials.status-badge', ['status' => $withdrawal->status])
                            </td>
                            {{-- Date --}}
                            <td class="px-5 py-4">
                                <div>
                                    <p class="text-sm text-gray-700 dark:text-gray-300">{{ $withdrawal->created_at->format('M d, Y') }}</p>
                                    <p class="text-xs text-gray-400 dark:text-gray-500">{{ $withdrawal->created_at->format('h:i A') }}</p>
                                </div>
                            </td>
                            {{-- Actions --}}
                            <td class="px-5 py-4 text-right">
                                @if($withdrawal->status === 'pending')
                                    <div class="flex items-center justify-end gap-1.5">
                                        {{-- Approve Button --}}
                                        <form method="POST" action="{{ route('admin.withdrawals.approve', $withdrawal) }}">
                                            @csrf
                                            <button type="submit"
                                                    class="inline-flex items-center px-3 py-1.5 bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-green-400 text-xs font-medium rounded-lg hover:bg-green-100 dark:hover:bg-green-900/40 border border-green-200 dark:border-green-800 transition-colors"
                                                    onclick="return confirm('Are you sure you want to approve this withdrawal?')">
                                                <i class="fas fa-check mr-1"></i> Approve
                                            </button>
                                        </form>
                                        {{-- Reject Button --}}
                                        <button type="button"
                                                @click="rejectModalOpen = true; rejectWithdrawalId = {{ $withdrawal->id }}; rejectAction = '{{ route('admin.withdrawals.reject', $withdrawal) }}'"
                                                class="inline-flex items-center px-3 py-1.5 bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-400 text-xs font-medium rounded-lg hover:bg-red-100 dark:hover:bg-red-900/40 border border-red-200 dark:border-red-800 transition-colors">
                                            <i class="fas fa-times mr-1"></i> Reject
                                        </button>
                                    </div>
                                @else
                                    <span class="text-xs text-gray-400 dark:text-gray-500 italic">No actions</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-700 flex items-center justify-between">
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Showing {{ $withdrawals->firstItem() }} to {{ $withdrawals->lastItem() }} of {{ $withdrawals->total() }} withdrawals
                </p>
                {{ $withdrawals->links() }}
            </div>
        @else
            {{-- Empty State --}}
            <div class="flex flex-col items-center justify-center py-16 px-6">
                <div class="w-16 h-16 bg-amber-50 dark:bg-amber-900/20 rounded-full flex items-center justify-center mb-4">
                    <i class="fas fa-money-bill-wave text-2xl text-amber-400"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-1">No withdrawals found</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 text-center max-w-sm">
                    @if(request('search') || request('status') || request('start_date') || request('end_date'))
                        No withdrawals match your filters. Try adjusting your search criteria.
                    @else
                        There are no withdrawal requests yet.
                    @endif
                </p>
                @if(request('search') || request('status') || request('start_date') || request('end_date'))
                    <a href="{{ route('admin.withdrawals.index') }}" class="mt-4 px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition-colors">
                        <i class="fas fa-times mr-1"></i> Clear Filters
                    </a>
                @endif
            </div>
        @endif
    </div>

    {{-- Reject Reason Modal --}}
    <div x-show="rejectModalOpen"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4"
         style="display: none;">

        {{-- Backdrop with blur --}}
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm" @click="rejectModalOpen = false"></div>

        {{-- Modal Content --}}
        <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-2xl w-full max-w-md p-6 z-10 border border-gray-200 dark:border-gray-700"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             @click.away="rejectModalOpen = false">

            <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center">
                    <i class="fas fa-exclamation-triangle text-red-600 dark:text-red-400"></i>
                </div>
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Reject Withdrawal</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">This action cannot be undone</p>
                </div>
                <button @click="rejectModalOpen = false" class="ml-auto text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>

            <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                Please provide a reason for rejecting this withdrawal request. The merchant will be notified.
            </p>

            <form :action="rejectAction" method="POST">
                @csrf
                <div class="mb-5">
                    <label for="reject_reason" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">
                        Rejection Reason <span class="text-red-500">*</span>
                    </label>
                    <textarea name="reason" id="reject_reason" rows="3" required
                              class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 text-sm focus:ring-2 focus:ring-red-500 focus:border-red-500"
                              placeholder="Enter the reason for rejection..."></textarea>
                    @error('reason')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end gap-3">
                    <button type="button" @click="rejectModalOpen = false"
                            class="px-4 py-2.5 text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-4 py-2.5 text-sm font-medium text-white bg-red-600 rounded-lg hover:bg-red-700 transition-colors shadow-sm">
                        <i class="fas fa-times mr-1"></i> Reject Withdrawal
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
