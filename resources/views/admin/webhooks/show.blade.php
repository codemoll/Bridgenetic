@extends('layouts.admin')
@section('title', 'Webhook Details')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.webhooks.index') }}" class="text-sm text-gray-500 dark:text-gray-400 hover:text-indigo-600 dark:hover:text-indigo-400">
        <i class="fas fa-arrow-left mr-1"></i> Back to Webhook Logs
    </a>
    <h1 class="text-2xl font-bold text-gray-900 dark:text-white mt-2">Webhook Details</h1>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Webhook Info --}}
    <div class="lg:col-span-2 space-y-6">
        {{-- Details Card --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Delivery Information</h3>
            <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Event</dt>
                    <dd class="mt-1 text-sm text-gray-900 dark:text-gray-200">{{ $webhookLog->event }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Status</dt>
                    <dd class="mt-1">
                        @include('admin.partials.status-badge', ['status' => $webhookLog->status])
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Merchant</dt>
                    <dd class="mt-1 text-sm text-gray-900 dark:text-gray-200">{{ $webhookLog->merchant->business_name ?? 'N/A' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">URL</dt>
                    <dd class="mt-1 text-sm text-gray-900 dark:text-gray-200 font-mono break-all">{{ $webhookLog->url }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Response Code</dt>
                    <dd class="mt-1 text-sm {{ ($webhookLog->response_code ?? 0) >= 200 && ($webhookLog->response_code ?? 0) < 300 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                        {{ $webhookLog->response_code ?? '—' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Attempts</dt>
                    <dd class="mt-1 text-sm text-gray-900 dark:text-gray-200">{{ $webhookLog->attempts ?? 0 }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Created</dt>
                    <dd class="mt-1 text-sm text-gray-900 dark:text-gray-200">{{ $webhookLog->created_at->format('M d, Y H:i:s') }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Last Attempted</dt>
                    <dd class="mt-1 text-sm text-gray-900 dark:text-gray-200">{{ $webhookLog->updated_at->format('M d, Y H:i:s') }}</dd>
                </div>
            </dl>
        </div>

        {{-- Payload --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Request Payload</h3>
            <div class="bg-gray-50 dark:bg-gray-900 rounded-lg p-4 overflow-x-auto">
                <pre class="text-sm text-gray-800 dark:text-gray-200"><code>{{ json_encode(json_decode($webhookLog->payload ?? '{}'), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</code></pre>
            </div>
        </div>

        {{-- Response --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Response</h3>
            @if($webhookLog->response_body)
            <div class="bg-gray-50 dark:bg-gray-900 rounded-lg p-4 overflow-x-auto">
                <pre class="text-sm text-gray-800 dark:text-gray-200"><code>{{ $webhookLog->response_body }}</code></pre>
            </div>
            @else
            <p class="text-sm text-gray-500 dark:text-gray-400">No response body recorded.</p>
            @endif
        </div>
    </div>

    {{-- Sidebar: Delivery Attempts Timeline + Retry --}}
    <div class="space-y-6">
        {{-- Retry Button --}}
        @if(in_array($webhookLog->status, ['failed']))
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-3">Actions</h3>
            <form action="{{ route('admin.webhooks.retry', $webhookLog) }}" method="POST">
                @csrf
                <button type="submit"
                        class="w-full inline-flex items-center justify-center px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-sm font-medium rounded-lg transition-colors">
                    <i class="fas fa-redo mr-2"></i> Retry Delivery
                </button>
            </form>
        </div>
        @endif

        {{-- Delivery Attempts Timeline --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Delivery Attempts</h3>
            <div class="relative">
                <div class="absolute left-4 top-0 bottom-0 w-0.5 bg-gray-200 dark:bg-gray-700"></div>
                <div class="space-y-4">
                    @forelse($webhookLog->deliveryAttempts ?? [] as $attempt)
                    <div class="relative flex items-start gap-3 pl-10">
                        <div class="absolute left-2.5 top-1.5 w-3 h-3 rounded-full {{ $attempt->success ? 'bg-green-500' : 'bg-red-500' }} border-2 border-white dark:border-gray-800"></div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-medium text-gray-900 dark:text-gray-200">
                                    Attempt #{{ $attempt->attempt_number ?? $loop->iteration }}
                                </span>
                                <span class="text-xs {{ $attempt->success ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                                    {{ $attempt->success ? 'Success' : 'Failed' }}
                                </span>
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                HTTP {{ $attempt->response_code ?? '—' }} &middot; {{ $attempt->response_time ?? '—' }}ms
                            </p>
                            <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">
                                {{ $attempt->created_at ? $attempt->created_at->format('M d, H:i:s') : '' }}
                            </p>
                        </div>
                    </div>
                    @empty
                    <div class="pl-10">
                        <p class="text-sm text-gray-500 dark:text-gray-400">No delivery attempts recorded.</p>
                    </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
