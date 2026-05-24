{{-- Top bar: sticky header with hamburger, page title, search, dark mode toggle, notifications, date range picker --}}
<header class="sticky top-0 z-30 flex items-center justify-between h-16 px-4 sm:px-6 bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700">

    {{-- Left section: Hamburger menu (mobile) + Page title --}}
    <div class="flex items-center space-x-4">
        {{-- Hamburger button - visible only on mobile (below lg breakpoint) --}}
        <button @click="sidebarOpen = !sidebarOpen"
                class="p-2 text-gray-500 dark:text-gray-400 rounded-md hover:bg-gray-100 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 lg:hidden"
                aria-label="Toggle sidebar">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>

        {{-- Page title --}}
        <h1 class="text-xl font-bold text-gray-900 dark:text-gray-100 truncate">
            @yield('title', 'Dashboard')
        </h1>
    </div>

    {{-- Center section: Search input --}}
    <div class="hidden md:flex flex-1 max-w-lg mx-6">
        <div class="relative w-full" @click="searchOpen = true">
            <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                <svg class="w-4 h-4 text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>
            <input type="text"
                   readonly
                   @click="searchOpen = true"
                   class="w-full pl-10 pr-16 py-2 text-sm bg-gray-50 dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg text-gray-700 dark:text-gray-300 placeholder-gray-400 dark:placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent cursor-pointer"
                   placeholder="Search merchants, transactions, reference...">
            <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                <span class="inline-flex items-center px-1.5 py-0.5 text-xs font-medium text-gray-400 dark:text-gray-500 bg-gray-200 dark:bg-gray-600 rounded border border-gray-300 dark:border-gray-500">
                    ⌘K
                </span>
            </div>
        </div>
    </div>

    {{-- Right section: Theme toggle, Notifications, Date range picker --}}
    <div class="flex items-center space-x-2 sm:space-x-3">

        {{-- Mobile search button (visible below md) --}}
        <button @click="searchOpen = true"
                class="p-2 text-gray-500 dark:text-gray-400 rounded-md hover:bg-gray-100 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 md:hidden"
                aria-label="Open search">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
        </button>

        {{-- Dark/Light mode toggle --}}
        <button @click="darkMode = !darkMode"
                class="p-2 text-gray-500 dark:text-gray-400 rounded-md hover:bg-gray-100 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                aria-label="Toggle dark mode">
            {{-- Sun icon (shown in dark mode - click to go light) --}}
            <svg x-show="darkMode" x-cloak class="w-5 h-5 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
            </svg>
            {{-- Moon icon (shown in light mode - click to go dark) --}}
            <svg x-show="!darkMode" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
            </svg>
        </button>

        {{-- Notification bell with dropdown --}}
        <div class="relative" x-data="{ notificationOpen: false }">
            <button @click="notificationOpen = !notificationOpen"
                    class="relative p-2 text-gray-500 dark:text-gray-400 rounded-md hover:bg-gray-100 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    aria-label="Notifications">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
                {{-- Unread count badge --}}
                @php
                    $unreadCount = 0;
                    if (Auth::guard('admin')->check()) {
                        try {
                            $unreadCount = \App\Models\AdminNotification::where('admin_id', Auth::guard('admin')->id())
                                ->where('is_read', false)
                                ->count();
                        } catch (\Exception $e) {
                            $unreadCount = 0;
                        }
                    }
                @endphp
                @if($unreadCount > 0)
                    <span class="absolute top-0.5 right-0.5 inline-flex items-center justify-center min-w-[18px] h-[18px] px-1 text-[10px] font-bold text-white bg-red-500 rounded-full">
                        {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                    </span>
                @endif
            </button>

            {{-- Notification dropdown panel --}}
            <div x-show="notificationOpen"
                 x-cloak
                 @click.away="notificationOpen = false"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95"
                 class="absolute right-0 mt-2 w-80 bg-white dark:bg-gray-800 rounded-lg shadow-lg border border-gray-200 dark:border-gray-700 z-50">
                @includeIf('admin.partials.notification-dropdown')
            </div>
        </div>

        {{-- Date range picker --}}
        <div class="hidden lg:flex items-center">
            <form method="GET" action="{{ route('admin.dashboard') }}" class="flex items-center space-x-1 bg-gray-50 dark:bg-gray-700 rounded-lg px-3 py-1.5 border border-gray-200 dark:border-gray-600">
                <svg class="w-4 h-4 text-gray-400 dark:text-gray-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <input type="date"
                       name="start_date"
                       value="{{ request('start_date', now()->startOfWeek()->format('Y-m-d')) }}"
                       onchange="this.form.submit()"
                       class="text-xs bg-transparent border-none text-gray-600 dark:text-gray-300 focus:outline-none focus:ring-0 w-28 p-0"
                       aria-label="Start date">
                <span class="text-gray-400 dark:text-gray-500 text-xs">-</span>
                <input type="date"
                       name="end_date"
                       value="{{ request('end_date', now()->endOfWeek()->format('Y-m-d')) }}"
                       onchange="this.form.submit()"
                       class="text-xs bg-transparent border-none text-gray-600 dark:text-gray-300 focus:outline-none focus:ring-0 w-28 p-0"
                       aria-label="End date">
            </form>
        </div>
    </div>
</header>
