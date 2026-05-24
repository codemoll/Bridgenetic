@extends('layouts.admin')
@section('title', 'Create Dispute')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.disputes.index') }}" class="text-sm text-gray-500 dark:text-gray-400 hover:text-indigo-600 dark:hover:text-indigo-400">
        <i class="fas fa-arrow-left mr-1"></i> Back to Disputes
    </a>
    <h1 class="text-2xl font-bold text-gray-900 dark:text-white mt-2">Create Dispute</h1>
</div>

<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
    <form action="{{ route('admin.disputes.store') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            {{-- Transaction ID / Reference --}}
            <div class="md:col-span-2">
                <label for="transaction_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Transaction ID or Reference <span class="text-red-500">*</span>
                </label>
                <input type="text" name="transaction_id" id="transaction_id"
                       value="{{ old('transaction_id') }}"
                       class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-200 px-4 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                       placeholder="Enter transaction ID or reference" required>
                @error('transaction_id')
                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            {{-- Type --}}
            <div>
                <label for="type" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Type <span class="text-red-500">*</span>
                </label>
                <select name="type" id="type"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-200 px-4 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500" required>
                    <option value="">Select type</option>
                    <option value="dispute" {{ old('type') == 'dispute' ? 'selected' : '' }}>Dispute</option>
                    <option value="chargeback" {{ old('type') == 'chargeback' ? 'selected' : '' }}>Chargeback</option>
                </select>
                @error('type')
                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            {{-- Amount --}}
            <div>
                <label for="amount" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Amount (₦) <span class="text-red-500">*</span>
                </label>
                <input type="number" name="amount" id="amount"
                       value="{{ old('amount') }}"
                       step="0.01" min="0"
                       class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-200 px-4 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                       placeholder="0.00" required>
                @error('amount')
                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            {{-- Reason --}}
            <div class="md:col-span-2">
                <label for="reason" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Reason <span class="text-red-500">*</span>
                </label>
                <input type="text" name="reason" id="reason"
                       value="{{ old('reason') }}"
                       class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-200 px-4 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                       placeholder="e.g. Unauthorized transaction, Product not received" required>
                @error('reason')
                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            {{-- Description --}}
            <div class="md:col-span-2">
                <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Description
                </label>
                <textarea name="description" id="description" rows="4"
                          class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-200 px-4 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                          placeholder="Provide additional details about the dispute...">{{ old('description') }}</textarea>
                @error('description')
                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            {{-- Evidence File Upload --}}
            <div class="md:col-span-2">
                <label for="evidence" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Evidence <span class="text-gray-400 text-xs">(optional)</span>
                </label>
                <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 dark:border-gray-600 border-dashed rounded-lg hover:border-indigo-400 dark:hover:border-indigo-500 transition-colors">
                    <div class="space-y-1 text-center">
                        <i class="fas fa-cloud-upload-alt text-gray-400 dark:text-gray-500 text-3xl mb-2"></i>
                        <div class="flex text-sm text-gray-600 dark:text-gray-400">
                            <label for="evidence" class="relative cursor-pointer rounded-md font-medium text-indigo-600 dark:text-indigo-400 hover:text-indigo-500 focus-within:outline-none">
                                <span>Upload a file</span>
                                <input id="evidence" name="evidence" type="file" class="sr-only"
                                       accept=".jpg,.jpeg,.png,.gif,.pdf,.doc,.docx">
                            </label>
                            <p class="pl-1">or drag and drop</p>
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">PNG, JPG, PDF up to 10MB</p>
                    </div>
                </div>
                @error('evidence')
                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Form Actions --}}
        <div class="flex items-center justify-end gap-3 mt-8 pt-6 border-t border-gray-200 dark:border-gray-700">
            <a href="{{ route('admin.disputes.index') }}"
               class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-600 transition-colors">
                Cancel
            </a>
            <button type="submit"
                    class="px-4 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg transition-colors">
                <i class="fas fa-plus mr-1"></i> Submit Dispute
            </button>
        </div>
    </form>
</div>
@endsection
