<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="shortcut icon" type="image/svg+xml" href="/favicon.svg">
    <title>@yield('title', 'Dashboard') - {{ $siteName ?? 'Bridgenetic' }}</title>

    <!-- Google Fonts: Inter + Space Grotesk -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                        display: ['Space Grotesk', 'Inter', 'sans-serif'],
                    },
                    colors: {
                        dark: {
                            950: '#050816',
                            900: '#0B1020',
                            800: '#0d1225',
                            700: '#111827',
                            600: '#1a1a3e',
                        },
                        accent: {
                            purple: '#5B5FF5',
                            blue: '#3B82F6',
                            cyan: '#06b6d4',
                            indigo: '#6366f1',
                        },
                    },
                },
            },
        }
    </script>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Theme persistence (load before page renders to prevent flash) -->
    <script>
        if (localStorage.getItem('merchant_theme') === 'light') {
            document.documentElement.classList.add('light-mode-html');
        }
    </script>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <!-- Font Awesome 6.x via CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        /* Glassmorphism utilities */
        .glass-card {
            background: rgba(255, 255, 255, 0.02);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.03);
        }
        .glass-sidebar {
            background: #0B1020;
            border-right: 1px solid rgba(255, 255, 255, 0.03);
        }
        .glass-topnav {
            background: #0B1020;
            border-bottom: 1px solid rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
        }

        /* ===== LIGHT MODE OVERRIDES ===== */
        /* Only the MAIN CONTENT area changes — sidebar and header stay dark */
        body.light-mode {
            background: #f1f5f9 !important;
        }
        /* Target only the main content area (not sidebar, not header) */
        body.light-mode main {
            background: #f1f5f9 !important;
        }
        body.light-mode main .glass-card {
            background: #ffffff !important;
            border: 1px solid #e2e8f0 !important;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        body.light-mode main .text-white { color: #1e293b !important; }
        body.light-mode main .text-gray-300 { color: #475569 !important; }
        body.light-mode main .text-gray-400 { color: #64748b !important; }
        body.light-mode main .text-gray-500 { color: #94a3af !important; }
        body.light-mode main [class*="bg-white/[0.0"] { background: #ffffff !important; }
        body.light-mode main [class*="bg-white/[0.02]"],
        body.light-mode main [class*="bg-white/[0.03]"],
        body.light-mode main [class*="bg-white/[0.05]"] { background: #f8fafc !important; }
        body.light-mode main [class*="border-white/[0.0"] { border-color: #e2e8f0 !important; }
        body.light-mode main [class*="border-white/[0.06]"],
        body.light-mode main [class*="border-white/[0.08]"],
        body.light-mode main [class*="border-white/[0.1"] { border-color: #e2e8f0 !important; }
        body.light-mode main input,
        body.light-mode main select,
        body.light-mode main textarea {
            background: #f8fafc !important;
            border-color: #cbd5e1 !important;
            color: #1e293b !important;
        }
        body.light-mode main input::placeholder,
        body.light-mode main textarea::placeholder {
            color: #94a3af !important;
        }
        body.light-mode main table th { color: #64748b !important; }
        body.light-mode main table td { color: #334155 !important; }
        body.light-mode main tr:hover { background: #f1f5f9 !important; }
        body.light-mode main pre,
        body.light-mode main code {
            background: #f1f5f9 !important;
            color: #334155 !important;
        }
        /* ===== END LIGHT MODE ===== */
        /* Active nav item */
        .nav-active {
            border-left: 3px solid #7c3aed;
            background: rgba(124, 58, 237, 0.1);
            color: #a78bfa;
        }
        /* Scrollbar styling */
        .sidebar-scroll::-webkit-scrollbar {
            width: 4px;
        }
        .sidebar-scroll::-webkit-scrollbar-track {
            background: transparent;
        }
        .sidebar-scroll::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 2px;
        }
    </style>

    @stack('styles')
</head>
<body class="h-full bg-dark-950 text-white antialiased font-sans" x-data="{ sidebarOpen: false, balanceVisible: true }" x-init="if(localStorage.getItem('merchant_theme') === 'light') $el.classList.add('light-mode')">

<div class="flex h-full">
    <!-- Desktop Sidebar -->
    <aside class="hidden lg:flex lg:flex-col lg:w-[260px] lg:fixed lg:inset-y-0 glass-sidebar z-30">
        <!-- Logo -->
        <div class="flex items-center h-16 px-6 border-b border-white/[0.03]">
            <a href="{{ route('merchant.dashboard') }}" class="flex items-center space-x-2.5">
                @if($siteLogo && $siteLogo !== '/logowhite.png')
                    <img src="{{ $siteLogo }}" alt="{{ $siteName ?? 'Bridgenetic' }}" class="h-10 w-auto object-contain">
                @elseif(file_exists(public_path('logowhite.png')))
                    <img src="/logowhite.png" alt="{{ $siteName ?? 'Bridgenetic' }}" class="h-10 w-auto object-contain">
                @else
                    <span class="text-lg font-bold font-display text-white">{{ $siteName ?? 'Bridgenetic' }}</span>
                @endif
            </a>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 px-3 py-4 space-y-0.5 overflow-y-auto sidebar-scroll">
            <a href="{{ route('merchant.dashboard') }}"
               class="flex items-center min-h-[44px] px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-150 {{ request()->routeIs('merchant.dashboard') ? 'nav-active' : 'text-gray-400 hover:text-white hover:bg-white/[0.03]' }}">
                <i class="fas fa-th-large w-5 mr-3 text-center"></i> Dashboard
            </a>
            <a href="{{ route('merchant.transactions') }}"
               class="flex items-center min-h-[44px] px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-150 {{ request()->routeIs('merchant.transactions*') ? 'nav-active' : 'text-gray-400 hover:text-white hover:bg-white/[0.03]' }}">
                <i class="fas fa-exchange-alt w-5 mr-3 text-center"></i> Transactions
            </a>
            <a href="{{ route('merchant.virtual-accounts') }}"
               class="flex items-center min-h-[44px] px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-150 {{ request()->routeIs('merchant.virtual-accounts*') ? 'nav-active' : 'text-gray-400 hover:text-white hover:bg-white/[0.03]' }}">
                <i class="fas fa-university w-5 mr-3 text-center"></i> Virtual Accounts
            </a>
            <a href="{{ route('merchant.customers') }}"
               class="flex items-center min-h-[44px] px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-150 {{ request()->routeIs('merchant.customers*') ? 'nav-active' : 'text-gray-400 hover:text-white hover:bg-white/[0.03]' }}">
                <i class="fas fa-users w-5 mr-3 text-center"></i> Customers
            </a>
            <a href="{{ route('merchant.withdrawals') }}"
               class="flex items-center min-h-[44px] px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-150 {{ request()->routeIs('merchant.withdrawals*') ? 'nav-active' : 'text-gray-400 hover:text-white hover:bg-white/[0.03]' }}">
                <i class="fas fa-money-bill-wave w-5 mr-3 text-center"></i> Withdrawals
            </a>
            <a href="{{ route('merchant.api-keys') }}"
               class="flex items-center min-h-[44px] px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-150 {{ request()->routeIs('merchant.api-keys*') ? 'nav-active' : 'text-gray-400 hover:text-white hover:bg-white/[0.03]' }}">
                <i class="fas fa-key w-5 mr-3 text-center"></i> API Keys
            </a>
            <a href="{{ route('merchant.webhook-logs') }}"
               class="flex items-center min-h-[44px] px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-150 {{ request()->routeIs('merchant.webhook-logs*') ? 'nav-active' : 'text-gray-400 hover:text-white hover:bg-white/[0.03]' }}">
                <i class="fas fa-satellite-dish w-5 mr-3 text-center"></i> Webhooks
            </a>
            <a href="{{ route('merchant.api-logs') }}"
               class="flex items-center min-h-[44px] px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-150 {{ request()->routeIs('merchant.api-logs*') ? 'nav-active' : 'text-gray-400 hover:text-white hover:bg-white/[0.03]' }}">
                <i class="fas fa-terminal w-5 mr-3 text-center"></i> API Logs
            </a>
            <a href="{{ route('merchant.reports') }}"
               class="flex items-center min-h-[44px] px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-150 {{ request()->routeIs('merchant.reports*') ? 'nav-active' : 'text-gray-400 hover:text-white hover:bg-white/[0.03]' }}">
                <i class="fas fa-chart-line w-5 mr-3 text-center"></i> Reports
            </a>
            <a href="{{ route('merchant.wallet-ledger') }}"
               class="flex items-center min-h-[44px] px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-150 {{ request()->routeIs('merchant.wallet-ledger*') ? 'nav-active' : 'text-gray-400 hover:text-white hover:bg-white/[0.03]' }}">
                <i class="fas fa-wallet w-5 mr-3 text-center"></i> Wallet Ledger
            </a>
            <a href="{{ route('merchant.settings') }}"
               class="flex items-center min-h-[44px] px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-150 {{ request()->routeIs('merchant.settings*') ? 'nav-active' : 'text-gray-400 hover:text-white hover:bg-white/[0.03]' }}">
                <i class="fas fa-cog w-5 mr-3 text-center"></i> Settings
            </a>
            <a href="{{ route('merchant.api-docs') }}"
               class="flex items-center min-h-[44px] px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-150 {{ request()->routeIs('merchant.api-docs*') ? 'nav-active' : 'text-gray-400 hover:text-white hover:bg-white/[0.03]' }}">
                <i class="fas fa-book w-5 mr-3 text-center"></i> API Documentation
            </a>
        </nav>

        <!-- Balance Widget -->
        <div class="p-4 border-t border-white/[0.03]">
            <div class="glass-card rounded-xl p-4">
                <div class="flex items-center justify-between mb-1">
                    <span class="text-xs text-gray-400 font-medium">Available Balance</span>
                    <button @click="balanceVisible = !balanceVisible" class="min-w-[44px] min-h-[44px] flex items-center justify-center text-gray-400 hover:text-white transition">
                        <i :class="balanceVisible ? 'fas fa-eye' : 'fas fa-eye-slash'" class="text-xs"></i>
                    </button>
                </div>
                <p class="text-lg font-bold text-white" x-show="balanceVisible">₦{{ number_format(Auth::guard('merchant')->user()->available_balance ?? 0, 2) }}</p>
                <p class="text-lg font-bold text-white" x-show="!balanceVisible">₦••••••••</p>
                <a href="{{ route('merchant.withdrawals') }}"
                   class="mt-3 block w-full text-center py-2.5 min-h-[44px] flex items-center justify-center bg-gradient-to-r from-accent-purple to-accent-indigo hover:opacity-90 text-white text-sm font-medium rounded-lg transition">
                    Request Withdrawal
                </a>
            </div>
        </div>

        <!-- Logout -->
        <div class="p-4 border-t border-white/[0.03]">
            <form method="POST" action="{{ route('merchant.logout') }}">
                @csrf
                <button type="submit" class="flex items-center w-full min-h-[44px] px-3 py-2.5 text-sm font-medium text-red-400 rounded-lg hover:bg-red-500/10 transition">
                    <i class="fas fa-sign-out-alt w-5 mr-3 text-center"></i> Logout
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="flex-1 lg:pl-[260px] flex flex-col min-h-screen">
        <!-- Top Navigation Bar -->
        <header class="sticky top-0 z-20 flex items-center justify-between h-16 px-4 sm:px-6 glass-topnav">
            <!-- Left: Hamburger (mobile) -->
            <button @click="sidebarOpen = true" class="lg:hidden min-w-[44px] min-h-[44px] flex items-center justify-center text-gray-400 hover:text-white transition">
                <i class="fas fa-bars text-xl"></i>
            </button>

            <!-- Left: Page context (desktop) -->
            <div class="hidden lg:flex items-center">
                <span class="text-sm text-gray-400">Welcome back,</span>
                <span class="ml-1.5 text-sm font-medium text-white">{{ Auth::guard('merchant')->user()->business_name ?? 'Merchant' }}</span>
            </div>

            <!-- Right: Actions -->
            <div class="flex items-center space-x-2 sm:space-x-3">
                <a href="{{ route('merchant.api-docs') }}"
                   class="hidden md:flex items-center min-h-[44px] px-4 py-2 text-sm font-medium text-gray-300 glass-card rounded-lg hover:text-white hover:border-white/[0.06] transition">
                    <i class="fas fa-book mr-2 text-accent-purple"></i> API Docs
                </a>

                <!-- Dark/Light Mode Toggle -->
                <button @click="document.body.classList.toggle('light-mode'); localStorage.setItem('merchant_theme', document.body.classList.contains('light-mode') ? 'light' : 'dark')"
                        class="min-w-[44px] min-h-[44px] flex items-center justify-center text-gray-400 hover:text-white transition rounded-lg"
                        title="Toggle light/dark mode">
                    <i class="fas fa-sun text-lg" x-show="!document.body.classList.contains('light-mode')"></i>
                    <i class="fas fa-moon text-lg" x-show="document.body.classList.contains('light-mode')" x-cloak></i>
                </button>

                <!-- Notification Bell with Dropdown -->
                <div x-data="notificationBell()" x-init="fetchNotifications()" @click.outside="open = false" class="relative">
                    <button @click="toggle()" class="relative min-w-[44px] min-h-[44px] flex items-center justify-center text-gray-400 hover:text-white transition">
                        <i class="fas fa-bell text-lg"></i>
                        <span x-show="unreadCount > 0" x-cloak
                              class="absolute top-1.5 right-1.5 min-w-[18px] h-[18px] flex items-center justify-center px-1 text-[10px] font-bold text-white bg-red-500 rounded-full">
                            <span x-text="unreadCount > 9 ? '9+' : unreadCount"></span>
                        </span>
                    </button>

                    <!-- Notification Dropdown -->
                    <div x-show="open" x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 scale-100"
                         x-transition:leave-end="opacity-0 scale-95"
                         x-cloak
                         class="absolute right-0 top-full mt-2 w-80 sm:w-96 bg-[#0f1629] border border-white/[0.08] rounded-2xl shadow-2xl overflow-hidden z-50">
                        <!-- Header -->
                        <div class="flex items-center justify-between px-5 py-3.5 border-b border-white/[0.06]">
                            <h3 class="text-sm font-semibold text-white">Notifications</h3>
                            <button x-show="unreadCount > 0" @click="markAllRead()" class="text-xs text-accent-purple hover:text-white transition">
                                Mark all read
                            </button>
                        </div>

                        <!-- Notification List -->
                        <div class="max-h-[360px] overflow-y-auto scrollbar-thin">
                            <template x-if="notifications.length === 0">
                                <div class="flex flex-col items-center justify-center py-10 px-4">
                                    <div class="w-12 h-12 bg-white/[0.03] rounded-full flex items-center justify-center mb-3">
                                        <i class="fas fa-bell-slash text-gray-600 text-lg"></i>
                                    </div>
                                    <p class="text-sm text-gray-500">No notifications yet</p>
                                </div>
                            </template>

                            <template x-for="notification in notifications" :key="notification.id">
                                <div @click="handleClick(notification)"
                                     :class="notification.is_read ? 'opacity-60' : ''"
                                     class="flex items-start gap-3 px-5 py-3.5 hover:bg-white/[0.02] cursor-pointer transition border-b border-white/[0.04] last:border-0">
                                    <div class="flex-shrink-0 w-8 h-8 rounded-lg flex items-center justify-center mt-0.5"
                                         :class="{
                                             'bg-green-500/10': notification.type === 'success',
                                             'bg-red-500/10': notification.type === 'error',
                                             'bg-amber-500/10': notification.type === 'warning',
                                             'bg-blue-500/10': notification.type === 'info'
                                         }">
                                        <i :class="[notification.icon, {
                                            'text-green-400': notification.type === 'success',
                                            'text-red-400': notification.type === 'error',
                                            'text-amber-400': notification.type === 'warning',
                                            'text-blue-400': notification.type === 'info'
                                        }]" class="text-xs"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-medium text-white truncate" x-text="notification.title"></p>
                                        <p class="text-xs text-gray-400 mt-0.5 line-clamp-2" x-text="notification.message"></p>
                                        <p class="text-[11px] text-gray-600 mt-1" x-text="notification.time_ago"></p>
                                    </div>
                                    <div x-show="!notification.is_read" class="flex-shrink-0 w-2 h-2 bg-accent-purple rounded-full mt-2"></div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <div class="flex items-center space-x-2 pl-3 border-l border-white/[0.06]">
                    <div class="w-8 h-8 bg-gradient-to-br from-accent-purple to-accent-blue rounded-full flex items-center justify-center">
                        <span class="text-xs font-bold text-white">{{ strtoupper(substr(Auth::guard('merchant')->user()->business_name ?? 'M', 0, 2)) }}</span>
                    </div>
                    <span class="hidden sm:block text-sm font-medium text-gray-300">{{ Auth::guard('merchant')->user()->business_name ?? '' }}</span>
                </div>
            </div>
        </header>

        <!-- Page Content -->
        <main class="flex-1 p-4 sm:p-6">
            {{-- KYC Pending Banner (for merchants with submitted but not yet approved KYC) --}}
            @if(auth()->guard('merchant')->check() && auth()->guard('merchant')->user()->kyc_status === 'submitted')
                <div class="mb-6 flex items-center gap-3 px-5 py-4 rounded-2xl bg-blue-500/10 border border-blue-500/20">
                    <i class="fa-solid fa-clock text-blue-400 text-lg"></i>
                    <div class="flex-1">
                        <p class="text-sm font-medium text-blue-300">KYC verification in progress</p>
                        <p class="text-xs text-blue-400/70 mt-0.5">Your documents are being reviewed. This typically takes 24-48 hours.</p>
                    </div>
                </div>
            @elseif(auth()->guard('merchant')->check() && in_array(auth()->guard('merchant')->user()->kyc_status, ['pending', 'rejected']))
                <div class="mb-6 flex items-center gap-3 px-5 py-4 rounded-2xl bg-amber-500/10 border border-amber-500/20">
                    <i class="fa-solid fa-shield-halved text-amber-400 text-lg"></i>
                    <div class="flex-1">
                        <p class="text-sm font-medium text-amber-300">Complete your KYC verification</p>
                        <p class="text-xs text-amber-400/70 mt-0.5">Submit your business documents to unlock all platform features.</p>
                    </div>
                    <a href="{{ route('merchant.kyc.create') }}" class="flex-shrink-0 inline-flex items-center px-4 py-2 text-xs font-medium text-amber-300 bg-amber-500/10 border border-amber-500/30 rounded-lg hover:bg-amber-500/20 transition">
                        <i class="fas fa-arrow-right mr-1.5"></i> Complete KYC
                    </a>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<!-- Mobile Sidebar Overlay -->
<div x-show="sidebarOpen"
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="fixed inset-0 z-50 lg:hidden"
     @click="sidebarOpen = false"
     x-cloak>
    <!-- Backdrop -->
    <div class="fixed inset-0 bg-black/60 backdrop-blur-sm"></div>

    <!-- Mobile Sidebar Panel -->
    <aside x-show="sidebarOpen"
           x-transition:enter="transition ease-out duration-200"
           x-transition:enter-start="-translate-x-full"
           x-transition:enter-end="translate-x-0"
           x-transition:leave="transition ease-in duration-150"
           x-transition:leave-start="translate-x-0"
           x-transition:leave-end="-translate-x-full"
           class="fixed inset-y-0 left-0 w-[280px] glass-sidebar overflow-y-auto sidebar-scroll"
           @click.stop>
        <!-- Logo + Close -->
        <div class="flex items-center justify-between h-16 px-6 border-b border-white/[0.03]">
            <a href="{{ route('merchant.dashboard') }}" class="flex items-center space-x-2.5">
                @if($siteLogo && $siteLogo !== '/logowhite.png')
                    <img src="{{ $siteLogo }}" alt="{{ $siteName ?? 'Bridgenetic' }}" class="h-10 w-auto object-contain">
                @elseif(file_exists(public_path('logowhite.png')))
                    <img src="/logowhite.png" alt="{{ $siteName ?? 'Bridgenetic' }}" class="h-10 w-auto object-contain">
                @else
                    <span class="text-lg font-bold font-display text-white">{{ $siteName ?? 'Bridgenetic' }}</span>
                @endif
            </a>
            <button @click="sidebarOpen = false" class="min-w-[44px] min-h-[44px] flex items-center justify-center text-gray-400 hover:text-white transition">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>

        <!-- Mobile Navigation -->
        <nav class="px-3 py-4 space-y-0.5">
            <a href="{{ route('merchant.dashboard') }}"
               class="flex items-center min-h-[44px] px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-150 {{ request()->routeIs('merchant.dashboard') ? 'nav-active' : 'text-gray-400 hover:text-white hover:bg-white/[0.03]' }}">
                <i class="fas fa-th-large w-5 mr-3 text-center"></i> Dashboard
            </a>
            <a href="{{ route('merchant.transactions') }}"
               class="flex items-center min-h-[44px] px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-150 {{ request()->routeIs('merchant.transactions*') ? 'nav-active' : 'text-gray-400 hover:text-white hover:bg-white/[0.03]' }}">
                <i class="fas fa-exchange-alt w-5 mr-3 text-center"></i> Transactions
            </a>
            <a href="{{ route('merchant.virtual-accounts') }}"
               class="flex items-center min-h-[44px] px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-150 {{ request()->routeIs('merchant.virtual-accounts*') ? 'nav-active' : 'text-gray-400 hover:text-white hover:bg-white/[0.03]' }}">
                <i class="fas fa-university w-5 mr-3 text-center"></i> Virtual Accounts
            </a>
            <a href="{{ route('merchant.customers') }}"
               class="flex items-center min-h-[44px] px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-150 {{ request()->routeIs('merchant.customers*') ? 'nav-active' : 'text-gray-400 hover:text-white hover:bg-white/[0.03]' }}">
                <i class="fas fa-users w-5 mr-3 text-center"></i> Customers
            </a>
            <a href="{{ route('merchant.withdrawals') }}"
               class="flex items-center min-h-[44px] px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-150 {{ request()->routeIs('merchant.withdrawals*') ? 'nav-active' : 'text-gray-400 hover:text-white hover:bg-white/[0.03]' }}">
                <i class="fas fa-money-bill-wave w-5 mr-3 text-center"></i> Withdrawals
            </a>
            <a href="{{ route('merchant.api-keys') }}"
               class="flex items-center min-h-[44px] px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-150 {{ request()->routeIs('merchant.api-keys*') ? 'nav-active' : 'text-gray-400 hover:text-white hover:bg-white/[0.03]' }}">
                <i class="fas fa-key w-5 mr-3 text-center"></i> API Keys
            </a>
            <a href="{{ route('merchant.webhook-logs') }}"
               class="flex items-center min-h-[44px] px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-150 {{ request()->routeIs('merchant.webhook-logs*') ? 'nav-active' : 'text-gray-400 hover:text-white hover:bg-white/[0.03]' }}">
                <i class="fas fa-satellite-dish w-5 mr-3 text-center"></i> Webhooks
            </a>
            <a href="{{ route('merchant.api-logs') }}"
               class="flex items-center min-h-[44px] px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-150 {{ request()->routeIs('merchant.api-logs*') ? 'nav-active' : 'text-gray-400 hover:text-white hover:bg-white/[0.03]' }}">
                <i class="fas fa-terminal w-5 mr-3 text-center"></i> API Logs
            </a>
            <a href="{{ route('merchant.reports') }}"
               class="flex items-center min-h-[44px] px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-150 {{ request()->routeIs('merchant.reports*') ? 'nav-active' : 'text-gray-400 hover:text-white hover:bg-white/[0.03]' }}">
                <i class="fas fa-chart-line w-5 mr-3 text-center"></i> Reports
            </a>
            <a href="{{ route('merchant.wallet-ledger') }}"
               class="flex items-center min-h-[44px] px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-150 {{ request()->routeIs('merchant.wallet-ledger*') ? 'nav-active' : 'text-gray-400 hover:text-white hover:bg-white/[0.03]' }}">
                <i class="fas fa-wallet w-5 mr-3 text-center"></i> Wallet Ledger
            </a>
            <a href="{{ route('merchant.settings') }}"
               class="flex items-center min-h-[44px] px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-150 {{ request()->routeIs('merchant.settings*') ? 'nav-active' : 'text-gray-400 hover:text-white hover:bg-white/[0.03]' }}">
                <i class="fas fa-cog w-5 mr-3 text-center"></i> Settings
            </a>
            <a href="{{ route('merchant.api-docs') }}"
               class="flex items-center min-h-[44px] px-3 py-2.5 text-sm font-medium rounded-lg transition-all duration-150 {{ request()->routeIs('merchant.api-docs*') ? 'nav-active' : 'text-gray-400 hover:text-white hover:bg-white/[0.03]' }}">
                <i class="fas fa-book w-5 mr-3 text-center"></i> API Documentation
            </a>
        </nav>

        <!-- Mobile Balance Widget -->
        <div class="p-4 border-t border-white/[0.03]">
            <div class="glass-card rounded-xl p-4">
                <div class="flex items-center justify-between mb-1">
                    <span class="text-xs text-gray-400 font-medium">Available Balance</span>
                    <button @click="balanceVisible = !balanceVisible" class="min-w-[44px] min-h-[44px] flex items-center justify-center text-gray-400 hover:text-white transition">
                        <i :class="balanceVisible ? 'fas fa-eye' : 'fas fa-eye-slash'" class="text-xs"></i>
                    </button>
                </div>
                <p class="text-lg font-bold text-white" x-show="balanceVisible">₦{{ number_format(Auth::guard('merchant')->user()->available_balance ?? 0, 2) }}</p>
                <p class="text-lg font-bold text-white" x-show="!balanceVisible">₦••••••••</p>
                <a href="{{ route('merchant.withdrawals') }}"
                   class="mt-3 block w-full text-center py-2.5 min-h-[44px] flex items-center justify-center bg-gradient-to-r from-accent-purple to-accent-indigo hover:opacity-90 text-white text-sm font-medium rounded-lg transition">
                    Request Withdrawal
                </a>
            </div>
        </div>

        <!-- Mobile Logout -->
        <div class="p-4 border-t border-white/[0.03]">
            <form method="POST" action="{{ route('merchant.logout') }}">
                @csrf
                <button type="submit" class="flex items-center w-full min-h-[44px] px-3 py-2.5 text-sm font-medium text-red-400 rounded-lg hover:bg-red-500/10 transition">
                    <i class="fas fa-sign-out-alt w-5 mr-3 text-center"></i> Logout
                </button>
            </form>
        </div>
    </aside>
</div>

<!-- Toast Notifications -->
<div x-data="{
        showSuccess: {{ session('success') ? 'true' : 'false' }},
        showError: {{ session('error') ? 'true' : 'false' }},
        successMessage: '{{ addslashes(session('success', '')) }}',
        errorMessage: '{{ addslashes(session('error', '')) }}'
     }"
     x-init="
        if (showSuccess) { setTimeout(() => showSuccess = false, 5000) }
        if (showError) { setTimeout(() => showError = false, 5000) }
     "
     class="fixed top-4 right-4 z-[100] space-y-3 max-w-sm w-full pointer-events-none">

    <!-- Success Toast -->
    <div x-show="showSuccess"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-x-4"
         x-transition:enter-end="opacity-100 translate-x-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 translate-x-0"
         x-transition:leave-end="opacity-0 translate-x-4"
         class="pointer-events-auto flex items-start p-4 rounded-lg border border-green-500/20 bg-green-500/10 backdrop-blur-sm shadow-lg"
         x-cloak>
        <div class="flex-shrink-0">
            <i class="fas fa-check-circle text-green-400 text-lg"></i>
        </div>
        <div class="ml-3 flex-1">
            <p class="text-sm font-medium text-green-300" x-text="successMessage"></p>
        </div>
        <button @click="showSuccess = false" class="ml-3 flex-shrink-0 min-w-[44px] min-h-[44px] flex items-center justify-center text-green-400 hover:text-green-300 transition">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <!-- Error Toast -->
    <div x-show="showError"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-x-4"
         x-transition:enter-end="opacity-100 translate-x-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 translate-x-0"
         x-transition:leave-end="opacity-0 translate-x-4"
         class="pointer-events-auto flex items-start p-4 rounded-lg border border-red-500/20 bg-red-500/10 backdrop-blur-sm shadow-lg"
         x-cloak>
        <div class="flex-shrink-0">
            <i class="fas fa-exclamation-circle text-red-400 text-lg"></i>
        </div>
        <div class="ml-3 flex-1">
            <p class="text-sm font-medium text-red-300" x-text="errorMessage"></p>
        </div>
        <button @click="showError = false" class="ml-3 flex-shrink-0 min-w-[44px] min-h-[44px] flex items-center justify-center text-red-400 hover:text-red-300 transition">
            <i class="fas fa-times"></i>
        </button>
    </div>
</div>

@stack('scripts')

<script>
function notificationBell() {
    return {
        open: false,
        notifications: [],
        unreadCount: 0,

        toggle() {
            this.open = !this.open;
            if (this.open) this.fetchNotifications();
        },

        async fetchNotifications() {
            try {
                const response = await fetch('{{ route("merchant.notifications.recent") }}', {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });
                if (response.ok) {
                    const data = await response.json();
                    this.notifications = data.notifications;
                    this.unreadCount = data.unread_count;
                }
            } catch (e) {
                console.error('Failed to fetch notifications:', e);
            }
        },

        async markAllRead() {
            try {
                const response = await fetch('{{ route("merchant.notifications.read-all") }}', {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    }
                });
                if (response.ok) {
                    this.notifications = this.notifications.map(n => ({ ...n, is_read: true }));
                    this.unreadCount = 0;
                }
            } catch (e) {
                console.error('Failed to mark all as read:', e);
            }
        },

        async handleClick(notification) {
            if (!notification.is_read) {
                try {
                    await fetch('/merchant/notifications/' + notification.id + '/read', {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json'
                        }
                    });
                    notification.is_read = true;
                    this.unreadCount = Math.max(0, this.unreadCount - 1);
                } catch (e) {}
            }
            if (notification.link) {
                window.location.href = notification.link;
            }
            this.open = false;
        }
    };
}
</script>
</body>
</html>
