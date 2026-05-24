<!-- ============================================ -->
<!-- NAVBAR - Premium Glassmorphism Header        -->
<!-- ============================================ -->
<nav x-data="{ scrolled: false }" @scroll.window="scrolled = (window.pageYOffset > 20)"
     :class="scrolled ? 'bg-dark-900/70 backdrop-blur-xl border-b border-white/[0.06] shadow-lg shadow-black/10' : 'bg-transparent border-b border-transparent'"
     class="fixed top-0 w-full z-50 transition-all duration-500">
    <div class="w-full mx-auto px-6 sm:px-8 lg:px-12 xl:px-16">
        <div class="flex items-center justify-between h-[72px]">

            <!-- Logo / Brand -->
            <div class="flex-shrink-0">
                <a href="/" class="flex items-center gap-2.5 group">
                    @if($siteLogo && $siteLogo !== '/logowhite.png')
                        <img src="{{ $siteLogo }}" alt="{{ $siteName ?? 'Bridgenetic' }}" class="h-12 w-auto object-contain">
                    @elseif(file_exists(public_path('logowhite.png')))
                        <img src="/logowhite.png" alt="{{ $siteName ?? 'Bridgenetic' }}" class="h-12 w-auto object-contain">
                    @else
                        <span class="text-[1.25rem] font-bold text-white tracking-tight font-display">{{ $siteName ?? 'Bridgenetic' }}</span>
                    @endif
                </a>
            </div>

            <!-- Center Navigation -->
            <div class="hidden lg:flex items-center space-x-1">
                <a href="{{ route('pages.products') }}" class="relative px-4 py-2 text-[0.875rem] font-medium {{ request()->routeIs('pages.products') ? 'text-white' : 'text-gray-300 hover:text-white' }} transition-colors duration-200 nav-link-hover flex items-center gap-1">
                    Products
                    <svg class="w-3.5 h-3.5 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </a>
                <a href="{{ route('pages.developers') }}" class="relative px-4 py-2 text-[0.875rem] font-medium {{ request()->routeIs('pages.developers') ? 'text-white' : 'text-gray-300 hover:text-white' }} transition-colors duration-200 nav-link-hover flex items-center gap-1">
                    Developers
                    <svg class="w-3.5 h-3.5 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </a>
                <a href="{{ route('pages.pricing') }}" class="relative px-4 py-2 text-[0.875rem] font-medium {{ request()->routeIs('pages.pricing') ? 'text-white' : 'text-gray-300 hover:text-white' }} transition-colors duration-200 nav-link-hover">Pricing</a>
                <a href="{{ route('pages.documentation') }}" class="relative px-4 py-2 text-[0.875rem] font-medium {{ request()->routeIs('pages.documentation') ? 'text-white' : 'text-gray-300 hover:text-white' }} transition-colors duration-200 nav-link-hover">Documentation</a>
                <a href="{{ route('pages.company') }}" class="relative px-4 py-2 text-[0.875rem] font-medium {{ request()->routeIs('pages.company') ? 'text-white' : 'text-gray-300 hover:text-white' }} transition-colors duration-200 nav-link-hover flex items-center gap-1">
                    Company
                    <svg class="w-3.5 h-3.5 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </a>
            </div>

            <!-- Right Side Actions -->
            <div class="hidden lg:flex items-center space-x-3">
                <a href="{{ route('login') }}" class="px-4 py-2 text-[0.875rem] font-medium text-gray-300 hover:text-white transition-all duration-200">Log In</a>
                <a href="{{ route('register') }}" class="px-5 py-2.5 text-[0.875rem] font-semibold text-white bg-gradient-to-r from-accent-purple to-accent-blue rounded-xl hover:shadow-lg hover:shadow-accent-purple/30 transition-all duration-300 hover:scale-[1.02] active:scale-[0.98]">Create Account</a>
            </div>

            <!-- Mobile Menu Button -->
            <div class="lg:hidden">
                <button @click="mobileMenuOpen = !mobileMenuOpen" class="relative w-10 h-10 flex items-center justify-center rounded-lg text-gray-300 hover:text-white hover:bg-white/5 transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-accent-purple/50" aria-label="Toggle navigation menu">
                    <svg x-show="!mobileMenuOpen" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    <svg x-show="mobileMenuOpen" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile Menu Panel -->
    <div x-show="mobileMenuOpen" x-cloak
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 -translate-y-4"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-4"
         class="lg:hidden bg-dark-900/95 backdrop-blur-2xl border-b border-white/[0.06]">
        <div class="px-5 py-6 space-y-1">
            <a href="{{ route('pages.products') }}" class="block {{ request()->routeIs('pages.products') ? 'text-white bg-white/5' : 'text-gray-300 hover:text-white hover:bg-white/5' }} px-4 py-3 rounded-xl text-[0.9rem] font-medium transition-all duration-200">Products</a>
            <a href="{{ route('pages.developers') }}" class="block {{ request()->routeIs('pages.developers') ? 'text-white bg-white/5' : 'text-gray-300 hover:text-white hover:bg-white/5' }} px-4 py-3 rounded-xl text-[0.9rem] font-medium transition-all duration-200">Developers</a>
            <a href="{{ route('pages.pricing') }}" class="block {{ request()->routeIs('pages.pricing') ? 'text-white bg-white/5' : 'text-gray-300 hover:text-white hover:bg-white/5' }} px-4 py-3 rounded-xl text-[0.9rem] font-medium transition-all duration-200">Pricing</a>
            <a href="{{ route('pages.documentation') }}" class="block {{ request()->routeIs('pages.documentation') ? 'text-white bg-white/5' : 'text-gray-300 hover:text-white hover:bg-white/5' }} px-4 py-3 rounded-xl text-[0.9rem] font-medium transition-all duration-200">Documentation</a>
            <a href="{{ route('pages.company') }}" class="block {{ request()->routeIs('pages.company') ? 'text-white bg-white/5' : 'text-gray-300 hover:text-white hover:bg-white/5' }} px-4 py-3 rounded-xl text-[0.9rem] font-medium transition-all duration-200">Company</a>
            <div class="pt-4 mt-4 border-t border-white/[0.06] space-y-3">
                <a href="{{ route('login') }}" class="block text-center text-gray-300 hover:text-white px-4 py-3 rounded-xl text-[0.9rem] font-medium transition-all duration-200 border border-white/10 hover:border-white/20">Log In</a>
                <a href="{{ route('register') }}" class="block text-center text-white px-4 py-3 rounded-xl text-[0.9rem] font-semibold bg-gradient-to-r from-accent-purple to-accent-blue shadow-lg shadow-accent-purple/20">Create Account</a>
            </div>
        </div>
    </div>
</nav>
