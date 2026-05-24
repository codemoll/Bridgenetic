@extends('layouts.admin')
@section('title', 'Notifications')

@section('content')
<div class="flex items-center justify-between mb-6">
    <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Notifications</h2>
    <button onclick="markAllAsRead()" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition-colors text-sm">
        <i class="fas fa-check-double mr-1"></i> Mark All as Read
    </button>
</div>

<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-hidden">
    <div class="divide-y divide-gray-200 dark:divide-gray-700">
        @forelse($notifications as $notification)
        <div id="notification-{{ $notification->id }}" class="p-4 hover:bg-gray-50 dark:hover:bg-gray-700/30 {{ !$notification->is_read ? 'bg-indigo-50 dark:bg-indigo-900/10' : '' }}">
            <div class="flex items-start gap-3">
                <div class="flex-shrink-0 mt-1">
                    @switch($notification->type)
                        @case('info')
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-blue-100 dark:bg-blue-900/30">
                                <i class="fas fa-info-circle text-blue-600 dark:text-blue-400"></i>
                            </span>
                            @break
                        @case('warning')
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-amber-100 dark:bg-amber-900/30">
                                <i class="fas fa-exclamation-triangle text-amber-600 dark:text-amber-400"></i>
                            </span>
                            @break
                        @case('error')
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-red-100 dark:bg-red-900/30">
                                <i class="fas fa-times-circle text-red-600 dark:text-red-400"></i>
                            </span>
                            @break
                        @case('success')
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-green-100 dark:bg-green-900/30">
                                <i class="fas fa-check-circle text-green-600 dark:text-green-400"></i>
                            </span>
                            @break
                    @endswitch
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $notification->title }}</p>
                        <span class="text-xs text-gray-500 dark:text-gray-400">{{ $notification->created_at->diffForHumans() }}</span>
                    </div>
                    <p class="text-sm text-gray-600 dark:text-gray-300 mt-1">{{ $notification->message }}</p>
                    <div class="flex items-center gap-3 mt-2">
                        @if($notification->link)
                            <a href="{{ $notification->link }}" class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline">View Details</a>
                        @endif
                        @if(!$notification->is_read)
                            <button onclick="markAsRead({{ $notification->id }})" class="text-xs text-gray-500 dark:text-gray-400 hover:text-indigo-600 dark:hover:text-indigo-400">
                                Mark as read
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="p-8 text-center">
            <i class="fas fa-bell-slash text-3xl text-gray-300 dark:text-gray-600 mb-2"></i>
            <p class="text-sm text-gray-500 dark:text-gray-400">No notifications yet.</p>
        </div>
        @endforelse
    </div>
</div>

@if($notifications->hasPages())
<div class="mt-4">
    {{ $notifications->links() }}
</div>
@endif

@push('scripts')
<script>
function markAsRead(id) {
    fetch(`/brid/notifications/${id}/read`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json',
        }
    }).then(response => response.json())
      .then(data => {
          if (data.success) {
              const el = document.getElementById(`notification-${id}`);
              el.classList.remove('bg-indigo-50', 'dark:bg-indigo-900/10');
              el.querySelector('button[onclick]')?.remove();
          }
      });
}

function markAllAsRead() {
    fetch('/brid/notifications/read-all', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json',
        }
    }).then(response => response.json())
      .then(data => {
          if (data.success) {
              location.reload();
          }
      });
}
</script>
@endpush
@endsection
