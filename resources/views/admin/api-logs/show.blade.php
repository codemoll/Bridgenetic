@extends('layouts.admin')
@section('title', 'API Log Details')

@section('content')
{{-- Header --}}
<div class="flex items-center justify-between mb-6">
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.api-logs.index') }}" class="text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
            <i class="fas fa-arrow-left"></i>
        </a>
        <h2 class="text-xl font-semibold text-gray-900 dark:text-white">API Log #{{ $apiLog->id }}</h2>
    </div>
</div>

{{-- Request Details --}}
<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6 mb-6">
    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Request Details</h3>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <div>
            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase mb-1">Method</p>
            @php
                $methodColors = [
                    'GET' => 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
                    'POST' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400',
                    'PUT' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-400',
                    'PATCH' => 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-400',
                    'DELETE' => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400',
                ];
            @endphp
            <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium {{ $methodColors[$apiLog->method] ?? 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300' }}">
                {{ $apiLog->method }}
            </span>
        </div>
        <div>
            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase mb-1">Endpoint</p>
            <p class="text-sm font-mono text-gray-900 dark:text-gray-200">{{ $apiLog->endpoint }}</p>
        </div>
        <div>
            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase mb-1">IP Address</p>
            <p class="text-sm font-mono text-gray-900 dark:text-gray-200">{{ $apiLog->ip_address }}</p>
        </div>
        <div>
            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase mb-1">Timestamp</p>
            <p class="text-sm text-gray-900 dark:text-gray-200">{{ $apiLog->created_at->format('M d, Y H:i:s') }}</p>
        </div>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mt-4">
        <div>
            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase mb-1">Response Code</p>
            @php
                $codeStatus = match(true) {
                    $apiLog->response_code >= 500 => 'failed',
                    $apiLog->response_code >= 400 => 'pending',
                    $apiLog->response_code >= 200 && $apiLog->response_code < 300 => 'successful',
                    default => 'processing',
                };
            @endphp
            @include('admin.partials.status-badge', ['status' => $codeStatus])
            <span class="ml-1 text-sm text-gray-700 dark:text-gray-300">{{ $apiLog->response_code }}</span>
        </div>
        <div>
            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase mb-1">Response Time</p>
            <p class="text-sm font-semibold text-gray-900 dark:text-gray-200">{{ $apiLog->response_time_ms }}ms</p>
        </div>
        <div>
            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase mb-1">Merchant</p>
            <p class="text-sm text-gray-900 dark:text-gray-200">{{ $apiLog->merchant->business_name ?? 'N/A' }}</p>
        </div>
    </div>
</div>

{{-- Request Headers --}}
<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6 mb-6">
    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Request Headers</h3>
    <pre class="bg-gray-50 dark:bg-gray-900 rounded-lg p-4 text-sm text-gray-800 dark:text-gray-200 overflow-x-auto font-mono">{{ json_encode($apiLog->request_headers, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
</div>

{{-- Request Body --}}
<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6 mb-6">
    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Request Body</h3>
    @if($apiLog->request_body)
        <pre class="bg-gray-50 dark:bg-gray-900 rounded-lg p-4 text-sm text-gray-800 dark:text-gray-200 overflow-x-auto font-mono">{{ json_encode($apiLog->request_body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
    @else
        <p class="text-sm text-gray-500 dark:text-gray-400 italic">No request body.</p>
    @endif
</div>

{{-- Response Body --}}
<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6 mb-6">
    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Response Body</h3>
    @if($apiLog->response_body)
        <pre class="bg-gray-50 dark:bg-gray-900 rounded-lg p-4 text-sm text-gray-800 dark:text-gray-200 overflow-x-auto font-mono">{{ json_encode($apiLog->response_body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
    @else
        <p class="text-sm text-gray-500 dark:text-gray-400 italic">No response body.</p>
    @endif
</div>

{{-- Response Timing --}}
<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Response Timing</h3>
    <div class="flex items-center gap-4">
        <div class="flex-1">
            <div class="h-3 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden">
                @php
                    $timePercent = min(100, ($apiLog->response_time_ms / 2000) * 100);
                    $timeColor = $apiLog->response_time_ms < 500 ? 'bg-green-500' : ($apiLog->response_time_ms < 1000 ? 'bg-amber-500' : 'bg-red-500');
                @endphp
                <div class="h-full {{ $timeColor }} rounded-full" style="width: {{ $timePercent }}%"></div>
            </div>
        </div>
        <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ $apiLog->response_time_ms }}ms</span>
    </div>
    <div class="flex justify-between mt-2 text-xs text-gray-500 dark:text-gray-400">
        <span>0ms</span>
        <span>500ms</span>
        <span>1000ms</span>
        <span>2000ms+</span>
    </div>
</div>
@endsection
