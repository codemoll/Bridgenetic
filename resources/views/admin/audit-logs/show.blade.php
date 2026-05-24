@extends('layouts.admin')
@section('title', 'Audit Log Details')

@section('content')
{{-- Header --}}
<div class="flex items-center justify-between mb-6">
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.audit-logs.index') }}" class="text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
            <i class="fas fa-arrow-left"></i>
        </a>
        <h2 class="text-xl font-semibold text-gray-900 dark:text-white">Audit Log #{{ $auditLog->id }}</h2>
    </div>
</div>

{{-- Audit Details --}}
<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6 mb-6">
    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Audit Details</h3>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <div>
            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase mb-1">Action</p>
            @include('admin.partials.status-badge', ['status' => $auditLog->action])
        </div>
        <div>
            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase mb-1">Entity</p>
            <p class="text-sm text-gray-900 dark:text-gray-200">{{ class_basename($auditLog->auditable_type ?? '') }} #{{ $auditLog->auditable_id ?? 'N/A' }}</p>
        </div>
        <div>
            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase mb-1">User</p>
            <p class="text-sm text-gray-900 dark:text-gray-200">{{ class_basename($auditLog->user_type ?? '') }} #{{ $auditLog->user_id ?? 'N/A' }}</p>
        </div>
        <div>
            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase mb-1">IP Address</p>
            <p class="text-sm font-mono text-gray-900 dark:text-gray-200">{{ $auditLog->ip_address ?? 'N/A' }}</p>
        </div>
        <div>
            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase mb-1">Timestamp</p>
            <p class="text-sm text-gray-900 dark:text-gray-200">{{ $auditLog->created_at->format('M d, Y H:i:s') }}</p>
        </div>
    </div>
</div>

{{-- Old Values --}}
<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6 mb-6">
    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Old Values</h3>
    @if($auditLog->old_values && count($auditLog->old_values) > 0)
        <pre class="bg-gray-50 dark:bg-gray-900 rounded-lg p-4 text-sm text-gray-800 dark:text-gray-200 overflow-x-auto font-mono">{{ json_encode($auditLog->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
    @else
        <p class="text-sm text-gray-500 dark:text-gray-400 italic">No old values recorded.</p>
    @endif
</div>

{{-- New Values --}}
<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6 mb-6">
    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">New Values</h3>
    @if($auditLog->new_values && count($auditLog->new_values) > 0)
        <pre class="bg-gray-50 dark:bg-gray-900 rounded-lg p-4 text-sm text-gray-800 dark:text-gray-200 overflow-x-auto font-mono">{{ json_encode($auditLog->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
    @else
        <p class="text-sm text-gray-500 dark:text-gray-400 italic">No new values recorded.</p>
    @endif
</div>

{{-- Diff View --}}
@if($auditLog->old_values && $auditLog->new_values)
<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Changes Diff</h3>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50 dark:bg-gray-700/50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Field</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Old Value</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">New Value</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @php
                    $allKeys = array_unique(array_merge(
                        array_keys($auditLog->old_values ?? []),
                        array_keys($auditLog->new_values ?? [])
                    ));
                @endphp
                @foreach($allKeys as $key)
                    @php
                        $oldVal = $auditLog->old_values[$key] ?? null;
                        $newVal = $auditLog->new_values[$key] ?? null;
                        $changed = $oldVal !== $newVal;
                    @endphp
                    <tr class="{{ $changed ? 'bg-amber-50 dark:bg-amber-900/10' : '' }}">
                        <td class="px-4 py-2 text-sm font-medium text-gray-900 dark:text-gray-200">{{ $key }}</td>
                        <td class="px-4 py-2 text-sm font-mono {{ $changed ? 'text-red-600 dark:text-red-400 line-through' : 'text-gray-700 dark:text-gray-300' }}">
                            {{ is_array($oldVal) ? json_encode($oldVal) : ($oldVal ?? '—') }}
                        </td>
                        <td class="px-4 py-2 text-sm font-mono {{ $changed ? 'text-green-600 dark:text-green-400 font-semibold' : 'text-gray-700 dark:text-gray-300' }}">
                            {{ is_array($newVal) ? json_encode($newVal) : ($newVal ?? '—') }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
