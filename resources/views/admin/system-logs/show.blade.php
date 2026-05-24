@extends('layouts.admin')
@section('title', 'System Log Details')

@section('content')
{{-- Header --}}
<div class="flex items-center justify-between mb-6">
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.system-logs.index') }}" class="text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
            <i class="fas fa-arrow-left"></i>
        </a>
        <h2 class="text-xl font-semibold text-gray-900 dark:text-white">System Log #{{ $systemLog->id }}</h2>
    </div>
</div>

{{-- Log Details --}}
<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6 mb-6">
    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Log Details</h3>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <div>
            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase mb-1">Level</p>
            @php
                $levelColors = [
                    'error' => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400',
                    'warning' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-400',
                    'info' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400',
                    'debug' => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
                ];
            @endphp
            <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium {{ $levelColors[$systemLog->level] ?? 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300' }}">
                {{ ucfirst($systemLog->level) }}
            </span>
        </div>
        <div>
            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase mb-1">Source</p>
            <p class="text-sm font-mono text-gray-900 dark:text-gray-200">{{ $systemLog->source ?? 'N/A' }}</p>
        </div>
        <div>
            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase mb-1">Timestamp</p>
            <p class="text-sm text-gray-900 dark:text-gray-200">{{ $systemLog->created_at->format('M d, Y H:i:s') }}</p>
        </div>
    </div>
</div>

{{-- Full Message --}}
<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6 mb-6">
    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Message</h3>
    <div class="bg-gray-50 dark:bg-gray-900 rounded-lg p-4">
        <p class="text-sm text-gray-900 dark:text-gray-200 whitespace-pre-wrap">{{ $systemLog->message }}</p>
    </div>
</div>

{{-- Context Data --}}
<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6 mb-6">
    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Context Data</h3>
    @if($systemLog->context && count($systemLog->context) > 0)
        <pre class="bg-gray-50 dark:bg-gray-900 rounded-lg p-4 text-sm text-gray-800 dark:text-gray-200 overflow-x-auto font-mono">{{ json_encode($systemLog->context, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
    @else
        <p class="text-sm text-gray-500 dark:text-gray-400 italic">No context data available.</p>
    @endif
</div>

{{-- Stack Trace --}}
<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Stack Trace</h3>
    @if($systemLog->stack_trace)
        <pre class="bg-gray-50 dark:bg-gray-900 rounded-lg p-4 text-xs text-gray-800 dark:text-gray-200 overflow-x-auto font-mono whitespace-pre leading-relaxed">{{ $systemLog->stack_trace }}</pre>
    @else
        <p class="text-sm text-gray-500 dark:text-gray-400 italic">No stack trace available.</p>
    @endif
</div>
@endsection
