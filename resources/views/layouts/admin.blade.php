<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="shortcut icon" type="image/svg+xml" href="/favicon.svg">
    <title>@yield('title', 'Admin') - {{ $siteName ?? 'Admin' }} Panel</title>

    <!-- Tailwind CSS CDN with dark mode config -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        sidebar: {
                            DEFAULT: '#1a1f37',
                            hover: '#252b48',
                            active: '#4f46e5',
                        }
                    }
                }
            }
        }
    </script>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        [x-cloak] { display: none !important; }
        .scrollbar-thin::-webkit-scrollbar { width: 4px; }
        .scrollbar-thin::-webkit-scrollbar-track { background: transparent; }
        .scrollbar-thin::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 2px; }
    </style>

    @stack('styles')
</head>
<body class="h-full bg-gray-50 dark:bg-gray-900"
      x-data="{
          sidebarOpen: false,
          darkMode: localStorage.getItem('admin_theme') === 'dark',
          searchOpen: false,
          init() {
              this.darkMode = localStorage.getItem('admin_theme') === 'dark';
              this.$watch('darkMode', val => {
                  localStorage.setItem('admin_theme', val ? 'dark' : 'light');
                  document.documentElement.classList.toggle('dark', val);
              });
              if (this.darkMode) {
                  document.documentElement.classList.add('dark');
              }
          }
      }"
      @keydown.window.meta.k.prevent="searchOpen = true"
      @keydown.window.ctrl.k.prevent="searchOpen = true"
      @keydown.window.escape="searchOpen = false">

    <div class="flex h-full">

        {{-- Mobile sidebar backdrop --}}
        <div x-show="sidebarOpen"
             x-transition:enter="transition-opacity ease-linear duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-linear duration-300"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-40 bg-black/50 lg:hidden"
             @click="sidebarOpen = false">
        </div>

        {{-- Sidebar - Mobile drawer --}}
        <aside x-show="sidebarOpen"
               x-transition:enter="transition ease-in-out duration-300 transform"
               x-transition:enter-start="-translate-x-full"
               x-transition:enter-end="translate-x-0"
               x-transition:leave="transition ease-in-out duration-300 transform"
               x-transition:leave-start="translate-x-0"
               x-transition:leave-end="-translate-x-full"
               class="fixed inset-y-0 left-0 z-50 w-64 bg-[#1a1f37] overflow-y-auto lg:hidden scrollbar-thin">
            @include('admin.partials.sidebar')
        </aside>

        {{-- Sidebar - Desktop fixed --}}
        <aside class="hidden lg:flex lg:flex-col lg:w-64 lg:fixed lg:inset-y-0 bg-[#1a1f37] overflow-y-auto scrollbar-thin">
            @include('admin.partials.sidebar')
        </aside>

        {{-- Main content area --}}
        <div class="flex-1 flex flex-col min-h-screen lg:ml-64">

            {{-- Top bar --}}
            @include('admin.partials.topbar')

            {{-- Page content --}}
            <main class="flex-1 p-6 bg-slate-50 dark:bg-gray-900">
                {{-- Flash messages --}}
                @if(session('success'))
                    <div class="mb-4 p-4 bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-800 rounded-lg text-green-700 dark:text-green-300 text-sm">
                        {{ session('success') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="mb-4 p-4 bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 rounded-lg text-red-700 dark:text-red-300 text-sm">
                        {{ session('error') }}
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    {{-- Global Search Modal --}}
    <div x-show="searchOpen"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-[60] overflow-y-auto"
         @keydown.escape.window="searchOpen = false">

        {{-- Backdrop --}}
        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="searchOpen = false"></div>

        {{-- Modal --}}
        <div class="relative min-h-screen flex items-start justify-center pt-[10vh] px-4 pb-20">
            <div x-show="searchOpen"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 scale-95 translate-y-4"
                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                 x-transition:leave-end="opacity-0 scale-95 translate-y-4"
                 class="relative w-full max-w-2xl bg-white dark:bg-gray-800 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-700 overflow-hidden"
                 x-data="globalSearch()"
                 @click.away="$dispatch('close-search')">

                {{-- Search Input --}}
                <div class="flex items-center px-5 border-b border-gray-200 dark:border-gray-700">
                    <svg class="w-5 h-5 text-gray-400 dark:text-gray-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text"
                           x-ref="searchInput"
                           x-model="query"
                           @input.debounce.300ms="performSearch()"
                           x-init="$nextTick(() => $refs.searchInput.focus())"
                           class="flex-1 px-4 py-4 text-base bg-transparent border-none text-gray-900 dark:text-gray-100 placeholder-gray-400 dark:placeholder-gray-500 focus:outline-none focus:ring-0"
                           placeholder="Search merchants, transactions, customers, accounts...">
                    <div x-show="loading" class="flex-shrink-0">
                        <svg class="animate-spin h-5 w-5 text-indigo-500" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </div>
                    <kbd class="hidden sm:inline-flex items-center px-2 py-1 text-xs font-medium text-gray-400 dark:text-gray-500 bg-gray-100 dark:bg-gray-700 rounded border border-gray-200 dark:border-gray-600 ml-2">
                        ESC
                    </kbd>
                </div>

                {{-- Results --}}
                <div class="max-h-[60vh] overflow-y-auto">
                    {{-- Empty state --}}
                    <div x-show="query.length < 2 && !loading" class="px-5 py-12 text-center">
                        <svg class="w-12 h-12 mx-auto text-gray-300 dark:text-gray-600 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Type to search across merchants, transactions, customers, and more...</p>
                        <p class="text-xs text-gray-400 dark:text-gray-500 mt-2">Press <kbd class="px-1.5 py-0.5 bg-gray-100 dark:bg-gray-700 rounded text-[10px] font-mono">⌘K</kbd> anytime to open search</p>
                    </div>

                    {{-- No results --}}
                    <div x-show="query.length >= 2 && results.length === 0 && !loading" class="px-5 py-12 text-center">
                        <svg class="w-12 h-12 mx-auto text-gray-300 dark:text-gray-600 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <p class="text-sm text-gray-500 dark:text-gray-400">No results found for "<span class="font-medium text-gray-700 dark:text-gray-300" x-text="query"></span>"</p>
                        <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Try a different search term</p>
                    </div>

                    {{-- Results list --}}
                    <div x-show="results.length > 0" class="py-2">
                        <template x-for="(result, index) in results" :key="index">
                            <a :href="result.url"
                               class="flex items-center gap-3 px-5 py-3 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors cursor-pointer group">
                                {{-- Icon --}}
                                <div class="w-9 h-9 rounded-lg flex items-center justify-center flex-shrink-0"
                                     :class="{
                                         'bg-indigo-100 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400': result.color === 'indigo',
                                         'bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400': result.color === 'blue',
                                         'bg-amber-100 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400': result.color === 'amber',
                                         'bg-teal-100 dark:bg-teal-900/30 text-teal-600 dark:text-teal-400': result.color === 'teal',
                                         'bg-purple-100 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400': result.color === 'purple',
                                         'bg-cyan-100 dark:bg-cyan-900/30 text-cyan-600 dark:text-cyan-400': result.color === 'cyan',
                                         'bg-green-100 dark:bg-green-900/30 text-green-600 dark:text-green-400': result.color === 'green',
                                         'bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400': result.color === 'red',
                                     }">
                                    <i :class="result.icon" class="text-sm"></i>
                                </div>

                                {{-- Content --}}
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-medium text-gray-900 dark:text-gray-100 truncate" x-text="result.title"></span>
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400" x-text="result.type"></span>
                                    </div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 truncate mt-0.5" x-text="result.subtitle"></p>
                                </div>

                                {{-- Status badge --}}
                                <template x-if="result.status">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium flex-shrink-0"
                                          :class="{
                                              'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400': result.status === 'successful' || result.status === 'active' || result.status === 'operational' || result.status === 'approved',
                                              'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400': result.status === 'pending' || result.status === 'submitted' || result.status === 'processing',
                                              'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400': result.status === 'failed' || result.status === 'rejected' || result.status === 'down',
                                              'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300': result.status === 'inactive' || result.status === 'closed',
                                              'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400': result.status === 'degraded',
                                          }"
                                          x-text="result.status.charAt(0).toUpperCase() + result.status.slice(1)">
                                    </span>
                                </template>

                                {{-- Arrow --}}
                                <svg class="w-4 h-4 text-gray-300 dark:text-gray-600 group-hover:text-gray-500 dark:group-hover:text-gray-400 flex-shrink-0 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>
                        </template>
                    </div>
                </div>

                {{-- Footer --}}
                <div class="px-5 py-3 border-t border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50 flex items-center justify-between">
                    <div class="flex items-center gap-4 text-xs text-gray-400 dark:text-gray-500">
                        <span class="flex items-center gap-1"><kbd class="px-1 py-0.5 bg-gray-200 dark:bg-gray-700 rounded text-[10px]">↑↓</kbd> Navigate</span>
                        <span class="flex items-center gap-1"><kbd class="px-1 py-0.5 bg-gray-200 dark:bg-gray-700 rounded text-[10px]">↵</kbd> Open</span>
                        <span class="flex items-center gap-1"><kbd class="px-1 py-0.5 bg-gray-200 dark:bg-gray-700 rounded text-[10px]">Esc</kbd> Close</span>
                    </div>
                    <span x-show="results.length > 0" class="text-xs text-gray-400 dark:text-gray-500" x-text="results.length + ' results'"></span>
                </div>
            </div>
        </div>
    </div>

    <script>
    function globalSearch() {
        return {
            query: '',
            results: [],
            loading: false,
            async performSearch() {
                if (this.query.length < 2) {
                    this.results = [];
                    return;
                }
                this.loading = true;
                try {
                    const response = await fetch('{{ route("admin.search") }}?q=' + encodeURIComponent(this.query), {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        }
                    });
                    const data = await response.json();
                    this.results = data.results || [];
                } catch (error) {
                    console.error('Search failed:', error);
                    this.results = [];
                } finally {
                    this.loading = false;
                }
            }
        };
    }
    </script>

    @stack('scripts')
</body>
</html>
