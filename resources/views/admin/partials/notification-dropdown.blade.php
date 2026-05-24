{{-- Notification Dropdown Content (rendered inside the topbar's dropdown container) --}}
<div x-data="notificationDropdown()" x-init="loadNotifications()">
    {{-- Header --}}
    <div class="flex items-center justify-between px-4 py-3 border-b border-gray-200 dark:border-gray-700">
        <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Notifications</h3>
        <button @click="markAllAsRead()" 
                :disabled="markingAll || unreadCount === 0"
                class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 disabled:opacity-50 disabled:cursor-not-allowed">
            Mark all read
        </button>
    </div>

    {{-- Loading state --}}
    <div x-show="loading" class="px-4 py-8 text-center">
        <svg class="animate-spin h-6 w-6 mx-auto text-indigo-500" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
    </div>

    {{-- Notification List --}}
    <div x-show="!loading" class="max-h-80 overflow-y-auto divide-y divide-gray-100 dark:divide-gray-700">
        <template x-if="notifications.length === 0">
            <div class="px-4 py-8 text-center">
                <svg class="w-10 h-10 mx-auto text-gray-300 dark:text-gray-600 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
                <p class="text-sm text-gray-500 dark:text-gray-400">No notifications yet</p>
                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">You're all caught up!</p>
            </div>
        </template>

        <template x-for="notification in notifications" :key="notification.id">
            <button @click="handleClick(notification)"
                    class="w-full flex items-start gap-3 px-4 py-3 text-left hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors"
                    :class="{ 'bg-indigo-50/50 dark:bg-indigo-900/10': !notification.is_read }">
                <div class="flex-shrink-0 w-8 h-8 rounded-full flex items-center justify-center"
                     :class="typeColor(notification.type)">
                    <i :class="typeIcon(notification.type)" class="text-sm"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-sm font-medium truncate"
                           :class="notification.is_read ? 'text-gray-600 dark:text-gray-400' : 'text-gray-900 dark:text-gray-100'"
                           x-text="notification.title"></p>
                        <span x-show="!notification.is_read" class="flex-shrink-0 w-2 h-2 bg-indigo-500 rounded-full"></span>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 truncate mt-0.5"
                       x-text="notification.message && notification.message.length > 55 ? notification.message.substring(0, 55) + '...' : notification.message"></p>
                    <p class="text-[10px] text-gray-400 dark:text-gray-500 mt-1" x-text="timeAgo(notification.created_at)"></p>
                </div>
            </button>
        </template>
    </div>

    {{-- Footer --}}
    <div class="border-t border-gray-200 dark:border-gray-700">
        <a href="{{ route('admin.notifications.index') }}"
           class="block px-4 py-3 text-center text-sm font-medium text-indigo-600 dark:text-indigo-400 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
            View all activity
        </a>
    </div>
</div>

<script>
function notificationDropdown() {
    return {
        notifications: [],
        unreadCount: 0,
        loading: true,
        markingAll: false,

        async loadNotifications() {
            try {
                const response = await fetch('{{ route("admin.notifications.recent") }}', {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await response.json();
                this.notifications = data.notifications;
                this.unreadCount = data.unread_count;
            } catch (e) {
                console.error('Failed to load notifications', e);
            } finally {
                this.loading = false;
            }
        },

        async handleClick(notification) {
            if (!notification.is_read) {
                await this.markAsRead(notification);
            }
            if (notification.link) {
                window.location.href = notification.link;
            }
        },

        async markAsRead(notification) {
            try {
                await fetch('{{ route("admin.notifications.read", ":id") }}'.replace(':id', notification.id), {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        'Accept': 'application/json',
                    }
                });
                notification.is_read = true;
                this.unreadCount = Math.max(0, this.unreadCount - 1);
            } catch (e) {
                console.error('Failed to mark as read', e);
            }
        },

        async markAllAsRead() {
            this.markingAll = true;
            try {
                await fetch('{{ route("admin.notifications.read-all") }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        'Accept': 'application/json',
                    }
                });
                this.notifications = this.notifications.map(n => ({ ...n, is_read: true }));
                this.unreadCount = 0;
            } catch (e) {
                console.error('Failed to mark all as read', e);
            } finally {
                this.markingAll = false;
            }
        },

        typeIcon(type) {
            return { 'info': 'fas fa-info-circle', 'warning': 'fas fa-exclamation-triangle', 'error': 'fas fa-times-circle', 'success': 'fas fa-check-circle' }[type] || 'fas fa-bell';
        },

        typeColor(type) {
            return {
                'info': 'text-blue-500 bg-blue-100 dark:bg-blue-900/30 dark:text-blue-400',
                'warning': 'text-amber-500 bg-amber-100 dark:bg-amber-900/30 dark:text-amber-400',
                'error': 'text-red-500 bg-red-100 dark:bg-red-900/30 dark:text-red-400',
                'success': 'text-green-500 bg-green-100 dark:bg-green-900/30 dark:text-green-400'
            }[type] || 'text-gray-500 bg-gray-100 dark:bg-gray-700 dark:text-gray-400';
        },

        timeAgo(dateString) {
            const seconds = Math.floor((new Date() - new Date(dateString)) / 1000);
            if (seconds < 60) return 'just now';
            const minutes = Math.floor(seconds / 60);
            if (minutes < 60) return minutes + 'm ago';
            const hours = Math.floor(minutes / 60);
            if (hours < 24) return hours + 'h ago';
            const days = Math.floor(hours / 24);
            if (days < 7) return days + 'd ago';
            return new Date(dateString).toLocaleDateString();
        }
    };
}
</script>
