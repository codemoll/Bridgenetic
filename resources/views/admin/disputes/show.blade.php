@extends('layouts.admin')
@section('title', 'Dispute #' . $dispute->id)

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.disputes.index') }}" class="text-sm text-gray-500 dark:text-gray-400 hover:text-indigo-600 dark:hover:text-indigo-400">
        <i class="fas fa-arrow-left mr-1"></i> Back to Disputes
    </a>
    <div class="flex items-center justify-between mt-2">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Dispute #{{ $dispute->id }}</h1>
        @include('admin.partials.status-badge', ['status' => $dispute->status])
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Main Content --}}
    <div class="lg:col-span-2 space-y-6">
        {{-- Dispute Details Card --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Dispute Details</h3>
            <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Type</dt>
                    <dd class="mt-1">
                        @include('admin.partials.status-badge', ['status' => $dispute->type])
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Amount</dt>
                    <dd class="mt-1 text-sm font-semibold text-gray-900 dark:text-white">₦{{ number_format($dispute->amount, 2) }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Reason</dt>
                    <dd class="mt-1 text-sm text-gray-900 dark:text-gray-200">{{ $dispute->reason }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Filed Date</dt>
                    <dd class="mt-1 text-sm text-gray-900 dark:text-gray-200">{{ $dispute->created_at->format('M d, Y H:i') }}</dd>
                </div>
                @if($dispute->description)
                <div class="md:col-span-2">
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Description</dt>
                    <dd class="mt-1 text-sm text-gray-900 dark:text-gray-200">{{ $dispute->description }}</dd>
                </div>
                @endif
                @if($dispute->resolution)
                <div class="md:col-span-2">
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Resolution</dt>
                    <dd class="mt-1 text-sm text-gray-900 dark:text-gray-200">{{ $dispute->resolution }}</dd>
                </div>
                @endif
                @if($dispute->resolved_at)
                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Resolved At</dt>
                    <dd class="mt-1 text-sm text-gray-900 dark:text-gray-200">{{ $dispute->resolved_at->format('M d, Y H:i') }}</dd>
                </div>
                @endif
            </dl>
        </div>

        {{-- Original Transaction Info --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Original Transaction</h3>
            @if($dispute->transaction)
            <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Reference</dt>
                    <dd class="mt-1 text-sm font-mono text-gray-900 dark:text-gray-200">{{ $dispute->transaction->transaction_reference }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Amount</dt>
                    <dd class="mt-1 text-sm text-gray-900 dark:text-gray-200">₦{{ number_format($dispute->transaction->amount, 2) }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Status</dt>
                    <dd class="mt-1">
                        @include('admin.partials.status-badge', ['status' => $dispute->transaction->status])
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Date</dt>
                    <dd class="mt-1 text-sm text-gray-900 dark:text-gray-200">{{ $dispute->transaction->created_at->format('M d, Y H:i') }}</dd>
                </div>
            </dl>
            @else
            <p class="text-sm text-gray-500 dark:text-gray-400">Transaction information not available.</p>
            @endif
        </div>

        {{-- Evidence --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Evidence</h3>
            @if($dispute->evidence_path)
                @php
                    $extension = pathinfo($dispute->evidence_path, PATHINFO_EXTENSION);
                    $isImage = in_array(strtolower($extension), ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                @endphp
                @if($isImage)
                    <div class="rounded-lg overflow-hidden border border-gray-200 dark:border-gray-700">
                        <img src="{{ asset('storage/' . $dispute->evidence_path) }}" alt="Evidence" class="max-w-full h-auto">
                    </div>
                @else
                    <a href="{{ asset('storage/' . $dispute->evidence_path) }}" target="_blank"
                       class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 dark:bg-gray-700 rounded-lg text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                        <i class="fas fa-file-download"></i>
                        <span>Download Evidence ({{ strtoupper($extension) }})</span>
                    </a>
                @endif
            @else
                <p class="text-sm text-gray-500 dark:text-gray-400">No evidence uploaded.</p>
            @endif
        </div>
    </div>

    {{-- Sidebar --}}
    <div class="space-y-6">
        {{-- Merchant Info --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Merchant</h3>
            @if($dispute->merchant)
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 rounded-full bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center text-indigo-600 dark:text-indigo-400 font-semibold text-sm">
                    {{ strtoupper(substr($dispute->merchant->business_name ?? 'M', 0, 2)) }}
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-900 dark:text-white">{{ $dispute->merchant->business_name }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $dispute->merchant->email ?? '' }}</p>
                </div>
            </div>
            @else
            <p class="text-sm text-gray-500 dark:text-gray-400">Merchant information not available.</p>
            @endif
        </div>

        {{-- Status Update Form --}}
        @if(!in_array($dispute->status, ['closed']))
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Update Status</h3>
            <form action="{{ route('admin.disputes.update', $dispute) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="space-y-4">
                    <div>
                        <label for="status" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Status</label>
                        <select name="status" id="status"
                                class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-200 text-sm px-3 py-2">
                            <option value="open" {{ $dispute->status == 'open' ? 'selected' : '' }}>Open</option>
                            <option value="under_review" {{ $dispute->status == 'under_review' ? 'selected' : '' }}>Under Review</option>
                            <option value="resolved" {{ $dispute->status == 'resolved' ? 'selected' : '' }}>Resolved</option>
                            <option value="closed" {{ $dispute->status == 'closed' ? 'selected' : '' }}>Closed</option>
                        </select>
                    </div>
                    <div>
                        <label for="resolution" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Resolution Notes</label>
                        <textarea name="resolution" id="resolution" rows="3"
                                  class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-200 text-sm px-3 py-2"
                                  placeholder="Enter resolution details...">{{ old('resolution', $dispute->resolution) }}</textarea>
                        @error('resolution')
                            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit"
                            class="w-full px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg transition-colors">
                        <i class="fas fa-save mr-1"></i> Update Dispute
                    </button>
                </div>
            </form>
        </div>
        @endif
    </div>
</div>
@endsection
