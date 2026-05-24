@extends('layouts.admin')
@section('title', 'Fee Configuration')

@section('content')
<div class="space-y-6">
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Fee Configuration</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Manage transaction fees and charges</p>
        </div>
        <button @click="$dispatch('open-fee-modal', { fee: null })"
                class="inline-flex items-center px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg transition-colors shadow-sm">
            <i class="fas fa-plus mr-2"></i> Add Fee
        </button>
    </div>

    {{-- Stats Cards --}}
    @php
        $feeStats = [
            'total' => $fees->count(),
            'active' => $fees->where('is_active', true)->count(),
            'flat' => $fees->where('type', 'flat')->count(),
            'percentage' => $fees->where('type', 'percentage')->count(),
        ];
    @endphp
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 border-l-4 border-l-indigo-500">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center">
                    <i class="fas fa-coins text-indigo-600 dark:text-indigo-400"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Total Fees</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ $feeStats['total'] }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 border-l-4 border-l-green-500">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-green-100 dark:bg-green-900/30 flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-600 dark:text-green-400"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Active</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ $feeStats['active'] }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 border-l-4 border-l-blue-500">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center">
                    <i class="fas fa-hashtag text-blue-600 dark:text-blue-400"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Flat Fees</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ $feeStats['flat'] }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 border-l-4 border-l-purple-500">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-purple-100 dark:bg-purple-900/30 flex items-center justify-center">
                    <i class="fas fa-percentage text-purple-600 dark:text-purple-400"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Percentage Fees</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ $feeStats['percentage'] }}</p>
                </div>
            </div>
        </div>
    </div>

{{-- Fees Table --}}
<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden border-t-2 border-t-indigo-500">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50 dark:bg-gray-700/50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Name</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Type</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Value</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Min Amount</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Max Amount</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Status</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @forelse($fees as $fee)
                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                    <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-white">{{ $fee->name }}</td>
                    <td class="px-4 py-3">
                        @include('admin.partials.status-badge', ['status' => $fee->type])
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-900 dark:text-gray-200">
                        @if($fee->type === 'percentage')
                            {{ $fee->value }}%
                        @else
                            ₦{{ number_format($fee->value, 2) }}
                        @endif
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-900 dark:text-gray-200">
                        {{ $fee->min_amount ? '₦' . number_format($fee->min_amount, 2) : '—' }}
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-900 dark:text-gray-200">
                        {{ $fee->max_amount ? '₦' . number_format($fee->max_amount, 2) : '—' }}
                    </td>
                    <td class="px-4 py-3">
                        @include('admin.partials.status-badge', ['status' => $fee->is_active ? 'active' : 'inactive'])
                    </td>
                    <td class="px-4 py-3 text-right">
                        <div class="flex items-center justify-end gap-2">
                            {{-- Toggle Active --}}
                            <form action="{{ route('admin.fees.update', $fee) }}" method="POST" class="inline">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="toggle_active" value="1">
                                <button type="submit" title="{{ $fee->is_active ? 'Deactivate' : 'Activate' }}"
                                        class="inline-flex items-center px-2.5 py-1.5 text-xs font-medium {{ $fee->is_active ? 'text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-900/20 hover:bg-amber-100 dark:hover:bg-amber-900/40' : 'text-green-600 dark:text-green-400 bg-green-50 dark:bg-green-900/20 hover:bg-green-100 dark:hover:bg-green-900/40' }} rounded-md transition-colors">
                                    <i class="fas {{ $fee->is_active ? 'fa-toggle-off' : 'fa-toggle-on' }} mr-1"></i>
                                    {{ $fee->is_active ? 'Disable' : 'Enable' }}
                                </button>
                            </form>
                            {{-- Edit --}}
                            <button @click="$dispatch('open-fee-modal', { fee: {{ $fee->toJson() }} })"
                                    class="inline-flex items-center px-2.5 py-1.5 text-xs font-medium text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 rounded-md hover:bg-indigo-100 dark:hover:bg-indigo-900/40 transition-colors">
                                <i class="fas fa-edit mr-1"></i> Edit
                            </button>
                            {{-- Delete --}}
                            <button @click="$dispatch('open-delete-modal', { feeId: {{ $fee->id }}, feeName: '{{ $fee->name }}' })"
                                    class="inline-flex items-center px-2.5 py-1.5 text-xs font-medium text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/20 rounded-md hover:bg-red-100 dark:hover:bg-red-900/40 transition-colors">
                                <i class="fas fa-trash mr-1"></i> Delete
                            </button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-4 py-8 text-center">
                        <div class="flex flex-col items-center">
                            <i class="fas fa-coins text-gray-300 dark:text-gray-600 text-4xl mb-3"></i>
                            <p class="text-sm text-gray-500 dark:text-gray-400">No fees configured yet.</p>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Create/Edit Fee Modal --}}
<div x-data="{
        open: false,
        fee: null,
        form: { name: '', type: 'flat', value: '', min_amount: '', max_amount: '', is_active: true },
        init() {
            this.$el.addEventListener('open-fee-modal', (e) => {
                this.fee = e.detail.fee;
                if (this.fee) {
                    this.form = {
                        name: this.fee.name,
                        type: this.fee.type,
                        value: this.fee.value,
                        min_amount: this.fee.min_amount || '',
                        max_amount: this.fee.max_amount || '',
                        is_active: this.fee.is_active
                    };
                } else {
                    this.form = { name: '', type: 'flat', value: '', min_amount: '', max_amount: '', is_active: true };
                }
                this.open = true;
            });
        },
        get action() {
            return this.fee ? '{{ url('admin/fees') }}/' + this.fee.id : '{{ route('admin.fees.store') }}';
        },
        get method() {
            return this.fee ? 'PUT' : 'POST';
        }
     }"
     x-show="open"
     x-cloak
     class="fixed inset-0 z-50 overflow-y-auto"
     @keydown.escape.window="open = false">
    <div class="flex items-center justify-center min-h-screen px-4">
        <div x-show="open" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
             class="fixed inset-0 bg-black bg-opacity-50" @click="open = false"></div>

        <div x-show="open" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
             class="relative bg-white dark:bg-gray-800 rounded-xl shadow-xl max-w-lg w-full p-6 z-10">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4" x-text="fee ? 'Edit Fee' : 'Add Fee'"></h3>

            <form :action="action" method="POST">
                @csrf
                <template x-if="fee">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Name</label>
                        <input type="text" name="name" x-model="form.name" required
                               class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-200 px-4 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                               placeholder="e.g. Transaction Fee">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Type</label>
                        <select name="type" x-model="form.type" required
                                class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-200 px-4 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="flat">Flat</option>
                            <option value="percentage">Percentage</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Value</label>
                        <input type="number" name="value" x-model="form.value" step="0.01" min="0" required
                               class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-200 px-4 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                               placeholder="0.00">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Min Amount</label>
                            <input type="number" name="min_amount" x-model="form.min_amount" step="0.01" min="0"
                                   class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-200 px-4 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                                   placeholder="0.00">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Max Amount</label>
                            <input type="number" name="max_amount" x-model="form.max_amount" step="0.01" min="0"
                                   class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-200 px-4 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                                   placeholder="0.00">
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 mt-6 pt-4 border-t border-gray-200 dark:border-gray-700">
                    <button type="button" @click="open = false"
                            class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-600 transition-colors">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-4 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg transition-colors">
                        <i class="fas fa-save mr-1"></i> <span x-text="fee ? 'Update Fee' : 'Save Fee'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Delete Confirmation Modal --}}
<div x-data="{ open: false, feeId: null, feeName: '' }"
     x-show="open"
     x-cloak
     class="fixed inset-0 z-50 overflow-y-auto"
     @open-delete-modal.window="feeId = $event.detail.feeId; feeName = $event.detail.feeName; open = true"
     @keydown.escape.window="open = false">
    <div class="flex items-center justify-center min-h-screen px-4">
        <div x-show="open" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
             class="fixed inset-0 bg-black bg-opacity-50" @click="open = false"></div>

        <div x-show="open" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
             class="relative bg-white dark:bg-gray-800 rounded-xl shadow-xl max-w-md w-full p-6 z-10">
            <div class="text-center">
                <div class="w-12 h-12 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-exclamation-triangle text-red-600 dark:text-red-400 text-xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">Delete Fee</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-6">
                    Are you sure you want to delete <span class="font-medium text-gray-900 dark:text-white" x-text="feeName"></span>? This action cannot be undone.
                </p>
            </div>

            <div class="flex items-center justify-center gap-3">
                <button type="button" @click="open = false"
                        class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-600 transition-colors">
                    Cancel
                </button>
                <form :action="'{{ url('admin/fees') }}/' + feeId" method="POST" class="inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="px-4 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg transition-colors">
                        <i class="fas fa-trash mr-1"></i> Delete
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
</div>
@endsection
