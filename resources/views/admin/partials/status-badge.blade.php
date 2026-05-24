@php
    $statusColors = match(strtolower($status ?? '')) {
        'successful', 'active', 'operational', 'approved' => 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
        'pending', 'submitted' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-400',
        'failed', 'rejected', 'down' => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400',
        'processing', 'under_review', 'degraded' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400',
        'inactive', 'closed', 'frozen', 'suspended' => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
        default => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
    };
@endphp

<span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium capitalize {{ $statusColors }}">
    {{ str_replace('_', ' ', $status ?? 'unknown') }}
</span>
