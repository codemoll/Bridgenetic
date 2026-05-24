<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="shortcut icon" type="image/svg+xml" href="/favicon.svg">
    <title>@yield('title') - {{ $siteName ?? 'Bridgenetic' }}</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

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
                        dark: { 950: '#050816', 900: '#0B1020', 800: '#0d1225', 700: '#111827' },
                        accent: { purple: '#6366f1', blue: '#3B82F6', indigo: '#4f46e5' },
                    },
                },
            },
        }
    </script>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        .auth-gradient { background: linear-gradient(135deg, #1e1b4b 0%, #312e81 30%, #4338ca 60%, #6366f1 100%); }
        .float-animation { animation: float 6s ease-in-out infinite; }
        .float-animation-delay { animation: float 6s ease-in-out infinite; animation-delay: -3s; }
        @keyframes float { 0%, 100% { transform: translateY(0px); } 50% { transform: translateY(-20px); } }
        .pulse-glow { animation: pulseGlow 3s ease-in-out infinite; }
        @keyframes pulseGlow { 0%, 100% { box-shadow: 0 0 20px rgba(99, 102, 241, 0.3); } 50% { box-shadow: 0 0 40px rgba(99, 102, 241, 0.6); } }
    </style>
</head>
<body class="h-full bg-dark-950 font-sans antialiased">
    <div class="flex min-h-full">
        {{-- Left Panel - Branding & Illustration (hidden on mobile) --}}
        <div class="hidden lg:flex lg:w-1/2 xl:w-[55%] auth-gradient relative overflow-hidden">
            {{-- Background decorative elements --}}
            <div class="absolute inset-0">
                <div class="absolute top-20 left-10 w-72 h-72 bg-white/[0.03] rounded-full blur-3xl"></div>
                <div class="absolute bottom-20 right-10 w-96 h-96 bg-indigo-400/[0.05] rounded-full blur-3xl"></div>
                <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[500px] h-[500px] bg-purple-500/[0.04] rounded-full blur-3xl"></div>
            </div>

            {{-- Grid pattern overlay --}}
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: url('data:image/svg+xml,%3Csvg width=&quot;60&quot; height=&quot;60&quot; viewBox=&quot;0 0 60 60&quot; xmlns=&quot;http://www.w3.org/2000/svg&quot;%3E%3Cg fill=&quot;none&quot; fill-rule=&quot;evenodd&quot;%3E%3Cg fill=&quot;%23ffffff&quot; fill-opacity=&quot;1&quot;%3E%3Cpath d=&quot;M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z&quot;/%3E%3C/g%3E%3C/g%3E%3C/svg%3E');"></div>

            <div class="relative flex flex-col justify-between w-full p-12 xl:p-16">
                {{-- Logo --}}
                <div>
                    <a href="/" class="inline-flex items-center gap-3">
                        @if(isset($siteLogo) && $siteLogo && $siteLogo !== '/logowhite.png')
                            {{-- Custom logo uploaded from admin settings - hide site name as logo carries it --}}
                            <img src="{{ $siteLogo }}" alt="{{ $siteName ?? 'Bridgenetic' }}" class="h-12 max-w-[200px] object-contain">
                        @elseif(file_exists(public_path('logowhite.png')))
                            {{-- Default logo file exists - show it --}}
                            <img src="/logowhite.png" alt="{{ $siteName ?? 'Bridgenetic' }}" class="h-12 max-w-[200px] object-contain">
                        @else
                            {{-- No logo available - show icon + site name --}}
                            <div class="w-11 h-11 bg-white/10 backdrop-blur-sm rounded-xl flex items-center justify-center border border-white/20 pulse-glow">
                                <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                    <path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </div>
                            <span class="text-2xl font-bold text-white font-display">{{ $siteName ?? 'Bridgenetic' }}</span>
                        @endif
                    </a>
                </div>

                {{-- Center content - Illustration & Features --}}
                <div class="flex-1 flex flex-col items-center justify-center py-12">
                    {{-- Floating illustration --}}
                    <div class="relative mb-12">
                        <div class="float-animation">
                            <div class="w-64 h-64 xl:w-80 xl:h-80 relative">
                                {{-- Abstract payment illustration --}}
                                <div class="absolute inset-0 bg-gradient-to-br from-white/10 to-white/5 rounded-3xl backdrop-blur-sm border border-white/10 flex items-center justify-center">
                                    <div class="text-center">
                                        <div class="w-20 h-20 mx-auto mb-4 bg-gradient-to-br from-indigo-400 to-purple-500 rounded-2xl flex items-center justify-center shadow-2xl shadow-indigo-500/30">
                                            <i class="fas fa-bolt text-3xl text-white"></i>
                                        </div>
                                        <div class="space-y-2">
                                            <div class="h-2 w-32 mx-auto bg-white/20 rounded-full"></div>
                                            <div class="h-2 w-24 mx-auto bg-white/15 rounded-full"></div>
                                            <div class="h-2 w-28 mx-auto bg-white/10 rounded-full"></div>
                                        </div>
                                    </div>
                                </div>
                                {{-- Floating cards --}}
                                <div class="absolute -top-4 -right-4 float-animation-delay bg-white/10 backdrop-blur-sm border border-white/20 rounded-xl p-3 shadow-xl">
                                    <div class="flex items-center gap-2">
                                        <div class="w-8 h-8 bg-green-500/20 rounded-lg flex items-center justify-center">
                                            <i class="fas fa-check text-green-400 text-xs"></i>
                                        </div>
                                        <div>
                                            <p class="text-[10px] text-white/60">Payment</p>
                                            <p class="text-xs font-semibold text-white">₦250,000</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="absolute -bottom-4 -left-4 float-animation bg-white/10 backdrop-blur-sm border border-white/20 rounded-xl p-3 shadow-xl">
                                    <div class="flex items-center gap-2">
                                        <div class="w-8 h-8 bg-blue-500/20 rounded-lg flex items-center justify-center">
                                            <i class="fas fa-university text-blue-400 text-xs"></i>
                                        </div>
                                        <div>
                                            <p class="text-[10px] text-white/60">Account</p>
                                            <p class="text-xs font-semibold text-white">Created</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Feature highlights --}}
                    @yield('left-panel-content')

                    @hasSection('left-panel-content')
                    @else
                    <div class="w-full max-w-sm space-y-4">
                        <div class="flex items-center gap-4 p-4 bg-white/[0.05] backdrop-blur-sm rounded-xl border border-white/[0.08]">
                            <div class="w-10 h-10 bg-indigo-500/20 rounded-lg flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-shield-halved text-indigo-300"></i>
                            </div>
                            <div>
                                <h4 class="text-sm font-semibold text-white">Bank-Grade Security</h4>
                                <p class="text-xs text-white/50">256-bit encryption on all transactions</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-4 p-4 bg-white/[0.05] backdrop-blur-sm rounded-xl border border-white/[0.08]">
                            <div class="w-10 h-10 bg-green-500/20 rounded-lg flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-bolt text-green-300"></i>
                            </div>
                            <div>
                                <h4 class="text-sm font-semibold text-white">Instant Settlements</h4>
                                <p class="text-xs text-white/50">Receive payments in real-time</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-4 p-4 bg-white/[0.05] backdrop-blur-sm rounded-xl border border-white/[0.08]">
                            <div class="w-10 h-10 bg-amber-500/20 rounded-lg flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-code text-amber-300"></i>
                            </div>
                            <div>
                                <h4 class="text-sm font-semibold text-white">Developer-First API</h4>
                                <p class="text-xs text-white/50">Integrate in minutes with our REST API</p>
                            </div>
                        </div>
                    </div>
                    @endif
                </div>

                {{-- Bottom stats --}}
                <div class="flex items-center justify-between text-white/40 text-xs">
                    <span>&copy; {{ date('Y') }} {{ $siteName ?? 'Bridgenetic' }}</span>
                    <div class="flex items-center gap-4">
                        <span class="flex items-center gap-1"><i class="fas fa-circle text-green-400 text-[6px]"></i> All systems operational</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Panel - Form --}}
        <div class="w-full lg:w-1/2 xl:w-[45%] flex items-center justify-center relative">
            {{-- Background effects for mobile --}}
            <div class="absolute inset-0 lg:hidden overflow-hidden pointer-events-none">
                <div class="absolute top-0 left-1/4 w-[400px] h-[400px] bg-accent-purple/[0.07] rounded-full blur-[100px]"></div>
                <div class="absolute bottom-0 right-1/4 w-[300px] h-[300px] bg-accent-blue/[0.05] rounded-full blur-[80px]"></div>
            </div>

            <div class="relative w-full max-w-md mx-auto px-6 py-12 lg:px-12">
                {{-- Mobile logo --}}
                <div class="lg:hidden text-center mb-8">
                    <a href="/" class="inline-flex items-center justify-center gap-2.5">
                        @if(isset($siteLogo) && $siteLogo && $siteLogo !== '/logowhite.png')
                            {{-- Custom logo uploaded - hide site name --}}
                            <img src="{{ $siteLogo }}" alt="{{ $siteName ?? 'Bridgenetic' }}" class="h-10 max-w-[180px] object-contain">
                        @elseif(file_exists(public_path('logowhite.png')))
                            {{-- Default logo file exists --}}
                            <img src="/logowhite.png" alt="{{ $siteName ?? 'Bridgenetic' }}" class="h-10 max-w-[180px] object-contain">
                        @else
                            {{-- No logo - show icon + site name --}}
                            <div class="w-9 h-9 bg-gradient-to-br from-accent-purple to-accent-blue rounded-lg flex items-center justify-center shadow-lg shadow-accent-purple/20">
                                <svg class="w-4 h-4 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                    <path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </div>
                            <span class="text-xl font-bold text-white font-display">{{ $siteName ?? 'Bridgenetic' }}</span>
                        @endif
                    </a>
                </div>

                @yield('content')
            </div>
        </div>
    </div>
</body>
</html>
