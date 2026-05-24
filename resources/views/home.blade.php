<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Bridgenetic - Modern Payment Infrastructure for African Businesses</title>
    <meta name="description" content="Bridgenetic provides modern payment infrastructure for African businesses. Generate virtual accounts, automate collections, and scale with developer-first APIs.">

    <!-- Open Graph Meta Tags -->
    <meta property="og:title" content="Bridgenetic - Modern Payment Infrastructure for African Businesses">
    <meta property="og:description" content="Generate virtual accounts, automate collections, and scale your business with Bridgenetic's developer-first APIs.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url('/') }}">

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

    <!-- Alpine.js Intersect Plugin (must load before Alpine core) -->
    <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/intersect@3.x.x/dist/cdn.min.js"></script>

    <!-- Alpine.js 3.x via CDN -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Font Awesome 6.x via CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        /* Gradient shift animation for hero and CTA backgrounds */
        @keyframes gradient-shift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        /* Floating animation for decorative elements */
        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            33% { transform: translateY(-10px) rotate(1deg); }
            66% { transform: translateY(5px) rotate(-1deg); }
        }

        /* Fade in up animation for scroll-triggered sections */
        @keyframes fade-in-up {
            0% {
                opacity: 0;
                transform: translateY(20px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Pulse glow animation for accent elements */
        @keyframes pulse-glow {
            0%, 100% {
                box-shadow: 0 0 5px rgba(139, 92, 246, 0.3),
                            0 0 10px rgba(139, 92, 246, 0.1);
            }
            50% {
                box-shadow: 0 0 15px rgba(139, 92, 246, 0.5),
                            0 0 30px rgba(139, 92, 246, 0.2);
            }
        }

        .animate-gradient-shift {
            background-size: 200% 200%;
            animation: gradient-shift 8s ease infinite;
        }

        .animate-float {
            animation: float 6s ease-in-out infinite;
        }

        .animate-float-slow {
            animation: float 10s ease-in-out infinite;
        }

        .animate-float-slower {
            animation: float 12s ease-in-out infinite;
        }

        .animate-fade-in-up {
            animation: fade-in-up 400ms ease-out forwards;
        }

        .animate-pulse-glow {
            animation: pulse-glow 3s ease-in-out infinite;
        }

        /* Hero image floating animation */
        @keyframes hero-float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-15px); }
        }

        .animate-hero-float {
            animation: hero-float 5s ease-in-out infinite;
        }

        /* Glow pulse for buttons */
        @keyframes glow-pulse {
            0%, 100% {
                box-shadow: 0 0 20px rgba(91, 95, 245, 0.3),
                            0 0 40px rgba(91, 95, 245, 0.1),
                            0 4px 15px rgba(91, 95, 245, 0.2);
            }
            50% {
                box-shadow: 0 0 30px rgba(91, 95, 245, 0.5),
                            0 0 60px rgba(91, 95, 245, 0.2),
                            0 4px 20px rgba(91, 95, 245, 0.3);
            }
        }

        .animate-glow-pulse {
            animation: glow-pulse 3s ease-in-out infinite;
        }

        /* Subtle grid background */
        .bg-grid {
            background-image:
                linear-gradient(rgba(91, 95, 245, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(91, 95, 245, 0.03) 1px, transparent 1px);
            background-size: 60px 60px;
        }

        /* Text gradient */
        .text-gradient {
            background: linear-gradient(135deg, #5B5FF5, #3B82F6, #06b6d4);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Nav link hover underline */
        .nav-link-hover::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 50%;
            width: 0;
            height: 2px;
            background: linear-gradient(90deg, #5B5FF5, #3B82F6);
            transition: all 0.3s ease;
            transform: translateX(-50%);
            border-radius: 1px;
        }

        .nav-link-hover:hover::after {
            width: 100%;
        }

        /* Fade in animation for hero text */
        @keyframes fade-in-left {
            0% {
                opacity: 0;
                transform: translateX(-30px);
            }
            100% {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .animate-fade-in-left {
            animation: fade-in-left 0.8s ease-out forwards;
        }

        .animate-delay-100 { animation-delay: 100ms; }
        .animate-delay-200 { animation-delay: 200ms; }
        .animate-delay-300 { animation-delay: 300ms; }
        .animate-delay-400 { animation-delay: 400ms; }
        .animate-delay-500 { animation-delay: 500ms; }

        /* Respect user's motion preferences */
        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
                scroll-behavior: auto !important;
            }
        }
    </style>
</head>
<body x-data="{ mobileMenuOpen: false }" class="bg-dark-950 text-white antialiased font-sans">

    @include('partials.navbar')

    <!-- ============================================ -->
    <!-- HERO SECTION - Premium Fintech Landing       -->
    <!-- ============================================ -->
    <section class="relative min-h-screen flex items-center pt-[72px] overflow-hidden bg-dark-950">
        <!-- Background Effects -->
        <div class="absolute inset-0 bg-grid pointer-events-none"></div>
        <div class="absolute top-0 left-1/4 w-[800px] h-[800px] bg-accent-purple/[0.07] rounded-full blur-[120px] pointer-events-none"></div>
        <div class="absolute bottom-0 right-1/4 w-[600px] h-[600px] bg-accent-blue/[0.05] rounded-full blur-[100px] pointer-events-none"></div>
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[1000px] h-[1000px] bg-accent-indigo/[0.03] rounded-full blur-[150px] pointer-events-none"></div>

        <!-- Animated glow orbs -->
        <div class="absolute top-20 right-[15%] w-3 h-3 bg-accent-purple/60 rounded-full animate-pulse-glow pointer-events-none hidden lg:block"></div>
        <div class="absolute bottom-32 left-[10%] w-2 h-2 bg-accent-blue/50 rounded-full animate-float-slow pointer-events-none hidden lg:block"></div>
        <div class="absolute top-1/3 left-[5%] w-1.5 h-1.5 bg-accent-cyan/40 rounded-full animate-float pointer-events-none hidden lg:block"></div>

        <div class="relative w-full max-w-full mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-20 lg:py-0">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 lg:gap-16 items-center min-h-[calc(100vh-72px)]">

                <!-- Left Content -->
                <div class="text-center lg:text-left order-2 lg:order-1">

                    <!-- Headline -->
                    <h1 class="text-[2.5rem] sm:text-5xl md:text-6xl lg:text-[4.5rem] xl:text-[5.5rem] font-bold leading-[1.1] sm:leading-[1.05] tracking-tight mb-6 sm:mb-8 font-display opacity-0 animate-fade-in-left animate-delay-200">
                        Modern Payment<br class="hidden sm:block">
                        Infrastructure for<br class="hidden sm:block">
                        <span class="text-gradient">African Businesses</span>
                    </h1>

                    <!-- Subtext -->
                    <p class="text-base sm:text-lg lg:text-xl xl:text-2xl text-gray-400 leading-relaxed mb-8 sm:mb-10 max-w-xl mx-auto lg:mx-0 opacity-0 animate-fade-in-left animate-delay-300">
                        Generate virtual accounts, automate collections, and scale your business with developer-first APIs.
                    </p>

                    <!-- CTA Buttons -->
                    <div class="flex flex-col sm:flex-row gap-3 sm:gap-4 justify-center lg:justify-start opacity-0 animate-fade-in-left animate-delay-400">
                        <a href="{{ url('/merchant/register') }}" class="inline-flex items-center justify-center px-6 sm:px-8 py-3.5 sm:py-4 text-sm sm:text-base font-semibold text-white bg-gradient-to-r from-accent-purple to-accent-blue rounded-xl animate-glow-pulse hover:scale-[1.03] active:scale-[0.98] transition-transform duration-200">
                            Start Building
                            <svg class="w-5 h-5 ml-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                        </a>
                        <a href="{{ url('/documentation') }}" class="inline-flex items-center justify-center px-6 sm:px-8 py-3.5 sm:py-4 text-sm sm:text-base font-semibold text-gray-300 border border-white/10 rounded-xl hover:border-accent-purple/50 hover:text-white hover:bg-white/[0.02] transition-all duration-300">
                            View API Docs
                            <svg class="w-5 h-5 ml-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        </a>
                    </div>

                    <!-- Trust Indicators -->
                    <div class="flex flex-wrap gap-4 sm:gap-6 justify-center lg:justify-start mt-8 sm:mt-10 opacity-0 animate-fade-in-left animate-delay-500">
                        <span class="flex items-center gap-2 text-xs sm:text-sm text-gray-500">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-accent-purple/70" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                            No setup fees
                        </span>
                        <span class="flex items-center gap-2 text-xs sm:text-sm text-gray-500">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-accent-purple/70" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                            Instant onboarding
                        </span>
                        <span class="flex items-center gap-2 text-xs sm:text-sm text-gray-500">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-accent-purple/70" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                            99.9% uptime
                        </span>
                    </div>
                </div>

                <!-- Right Content - Hero Image -->
                <div class="relative order-1 lg:order-2 flex items-center justify-center">
                    <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                        <div class="w-[80%] h-[80%] bg-accent-purple/[0.08] rounded-full blur-[80px]"></div>
                    </div>
                    <div class="relative animate-hero-float">
                        <img src="{{ asset('hero.png') }}" alt="Bridgenetic payment infrastructure illustration showing API connections, virtual accounts, and developer tools" class="w-full max-w-[320px] sm:max-w-[450px] md:max-w-[580px] lg:max-w-[660px] xl:max-w-[740px] h-auto drop-shadow-2xl mx-auto" loading="eager">
                        <div class="absolute -bottom-8 left-1/2 -translate-x-1/2 w-[70%] h-8 bg-accent-purple/10 rounded-full blur-xl pointer-events-none"></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Trusted Metrics Section -->
    <section class="relative bg-dark-800 py-20 overflow-hidden"
             x-data="{ ...metricsCounter(), shown: false }"
             x-intersect:enter.threshold.25.once="startAnimation(); shown = true"
             :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-5'"
             class="transition-all duration-500 ease-out">
        <!-- Floating decorative elements -->
        <div class="absolute top-10 right-16 w-14 h-14 bg-accent-purple/5 rounded-lg backdrop-blur-sm border border-accent-purple/10 animate-float-slow pointer-events-none hidden lg:block"></div>
        <div class="absolute bottom-12 left-20 w-10 h-10 bg-accent-blue/5 rounded-md backdrop-blur-sm border border-accent-blue/10 animate-float-slower pointer-events-none hidden lg:block"></div>

        <div class="w-full max-w-full mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-6">
                <!-- Metric Card: Processed -->
                <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-4 sm:p-6 text-center">
                    <p class="text-3xl sm:text-4xl font-bold text-white mb-2">
                        <span>₦</span><span x-text="displayValues[0]"></span><span>B+</span>
                    </p>
                    <p class="text-gray-400 text-xs sm:text-sm">Processed</p>
                </div>

                <!-- Metric Card: Virtual Accounts -->
                <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-4 sm:p-6 text-center">
                    <p class="text-3xl sm:text-4xl font-bold text-white mb-2">
                        <span x-text="displayValues[1]"></span><span>K+</span>
                    </p>
                    <p class="text-gray-400 text-xs sm:text-sm">Virtual Accounts</p>
                </div>

                <!-- Metric Card: Businesses -->
                <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-4 sm:p-6 text-center">
                    <p class="text-3xl sm:text-4xl font-bold text-white mb-2">
                        <span x-text="displayValues[2]"></span><span>+</span>
                    </p>
                    <p class="text-gray-400 text-xs sm:text-sm">Businesses</p>
                </div>

                <!-- Metric Card: API Uptime -->
                <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-4 sm:p-6 text-center">
                    <p class="text-3xl sm:text-4xl font-bold text-white mb-2">
                        <span x-text="displayValues[3]"></span><span>%</span>
                    </p>
                    <p class="text-gray-400 text-xs sm:text-sm">API Uptime</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Grid Section -->
    <section class="bg-dark-900 py-20 relative overflow-hidden"
             x-data="{ shown: false }"
             x-intersect:enter.threshold.20="shown = true"
             :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-5'"
             class="transition-all duration-500 ease-out">
        <!-- Floating decorative elements -->
        <div class="absolute top-16 right-10 w-16 h-16 bg-accent-purple/5 rounded-xl backdrop-blur-sm border border-accent-purple/10 animate-float pointer-events-none hidden lg:block"></div>
        <div class="absolute bottom-20 left-16 w-12 h-12 bg-accent-blue/5 rounded-lg backdrop-blur-sm border border-accent-blue/10 animate-float-slow pointer-events-none hidden lg:block"></div>
        <div class="absolute top-1/2 right-1/4 w-10 h-10 bg-accent-cyan/5 rounded-md backdrop-blur-sm border border-accent-cyan/10 animate-float-slower pointer-events-none hidden lg:block"></div>

        <div class="w-full max-w-full mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Section Heading -->
            <div class="text-center mb-16">
                <h2 class="text-3xl sm:text-4xl font-bold text-white mb-4">Everything You Need to Accept Payments</h2>
                <p class="text-gray-400 max-w-2xl mx-auto">Powerful features built for modern African businesses. From virtual accounts to real-time notifications, we've got you covered.</p>
            </div>

            <!-- Features Grid: 4 cols desktop, 2 tablet, 2 mobile -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-6">
                <!-- Feature Card: Dedicated Virtual Accounts -->
                <div class="group bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-4 sm:p-6 transition-all duration-300 hover:scale-[1.03] hover:shadow-lg hover:shadow-accent-purple/10 hover:border-accent-purple/30 focus-within:scale-[1.03] focus-within:shadow-lg focus-within:shadow-accent-purple/10 focus-within:border-accent-purple/30" tabindex="0">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 bg-accent-purple/10 rounded-lg flex items-center justify-center mb-3 sm:mb-4">
                        <i class="fa-solid fa-building-columns text-accent-purple text-xl"></i>
                    </div>
                    <h3 class="text-white font-semibold text-sm sm:text-lg mb-1 sm:mb-2">Dedicated Virtual Accounts</h3>
                    <p class="text-gray-400 text-[11px] sm:text-sm leading-relaxed">Generate unique bank accounts for each customer to receive payments directly.</p>
                </div>

                <!-- Feature Card: Real-time Webhooks -->
                <div class="group bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-4 sm:p-6 transition-all duration-300 hover:scale-[1.03] hover:shadow-lg hover:shadow-accent-purple/10 hover:border-accent-purple/30 focus-within:scale-[1.03] focus-within:shadow-lg focus-within:shadow-accent-purple/10 focus-within:border-accent-purple/30" tabindex="0">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 bg-accent-blue/10 rounded-lg flex items-center justify-center mb-3 sm:mb-4">
                        <i class="fa-solid fa-bolt text-accent-blue text-xl"></i>
                    </div>
                    <h3 class="text-white font-semibold text-sm sm:text-lg mb-1 sm:mb-2">Real-time Webhooks</h3>
                    <p class="text-gray-400 text-[11px] sm:text-sm leading-relaxed">Get instant HTTP notifications when payments arrive or transactions update.</p>
                </div>

                <!-- Feature Card: Merchant Wallets -->
                <div class="group bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-4 sm:p-6 transition-all duration-300 hover:scale-[1.03] hover:shadow-lg hover:shadow-accent-purple/10 hover:border-accent-purple/30 focus-within:scale-[1.03] focus-within:shadow-lg focus-within:shadow-accent-purple/10 focus-within:border-accent-purple/30" tabindex="0">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 bg-accent-cyan/10 rounded-lg flex items-center justify-center mb-3 sm:mb-4">
                        <i class="fa-solid fa-wallet text-accent-cyan text-xl"></i>
                    </div>
                    <h3 class="text-white font-semibold text-sm sm:text-lg mb-1 sm:mb-2">Merchant Wallets</h3>
                    <p class="text-gray-400 text-[11px] sm:text-sm leading-relaxed">Manage funds with built-in wallet ledgers, balances, and settlement controls.</p>
                </div>

                <!-- Feature Card: Instant Payment Detection -->
                <div class="group bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-4 sm:p-6 transition-all duration-300 hover:scale-[1.03] hover:shadow-lg hover:shadow-accent-purple/10 hover:border-accent-purple/30 focus-within:scale-[1.03] focus-within:shadow-lg focus-within:shadow-accent-purple/10 focus-within:border-accent-purple/30" tabindex="0">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 bg-green-500/10 rounded-lg flex items-center justify-center mb-3 sm:mb-4">
                        <i class="fa-solid fa-clock text-green-400 text-xl"></i>
                    </div>
                    <h3 class="text-white font-semibold text-sm sm:text-lg mb-1 sm:mb-2">Instant Payment Detection</h3>
                    <p class="text-gray-400 text-[11px] sm:text-sm leading-relaxed">Detect incoming transfers within seconds and credit customer accounts fast.</p>
                </div>

                <!-- Feature Card: Automated Settlements -->
                <div class="group bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-4 sm:p-6 transition-all duration-300 hover:scale-[1.03] hover:shadow-lg hover:shadow-accent-purple/10 hover:border-accent-purple/30 focus-within:scale-[1.03] focus-within:shadow-lg focus-within:shadow-accent-purple/10 focus-within:border-accent-purple/30" tabindex="0">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 bg-accent-purple/10 rounded-lg flex items-center justify-center mb-3 sm:mb-4">
                        <i class="fa-solid fa-arrows-rotate text-accent-purple text-xl"></i>
                    </div>
                    <h3 class="text-white font-semibold text-sm sm:text-lg mb-1 sm:mb-2">Automated Settlements</h3>
                    <p class="text-gray-400 text-[11px] sm:text-sm leading-relaxed">Schedule automatic payouts to your bank account on your terms.</p>
                </div>

                <!-- Feature Card: REST APIs -->
                <div class="group bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-4 sm:p-6 transition-all duration-300 hover:scale-[1.03] hover:shadow-lg hover:shadow-accent-purple/10 hover:border-accent-purple/30 focus-within:scale-[1.03] focus-within:shadow-lg focus-within:shadow-accent-purple/10 focus-within:border-accent-purple/30" tabindex="0">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 bg-accent-blue/10 rounded-lg flex items-center justify-center mb-3 sm:mb-4">
                        <i class="fa-solid fa-code text-accent-blue text-xl"></i>
                    </div>
                    <h3 class="text-white font-semibold text-sm sm:text-lg mb-1 sm:mb-2">REST APIs</h3>
                    <p class="text-gray-400 text-[11px] sm:text-sm leading-relaxed">Clean, well-documented RESTful endpoints for every payment operation.</p>
                </div>

                <!-- Feature Card: Secure Infrastructure -->
                <div class="group bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-4 sm:p-6 transition-all duration-300 hover:scale-[1.03] hover:shadow-lg hover:shadow-accent-purple/10 hover:border-accent-purple/30 focus-within:scale-[1.03] focus-within:shadow-lg focus-within:shadow-accent-purple/10 focus-within:border-accent-purple/30" tabindex="0">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 bg-accent-cyan/10 rounded-lg flex items-center justify-center mb-3 sm:mb-4">
                        <i class="fa-solid fa-shield-halved text-accent-cyan text-xl"></i>
                    </div>
                    <h3 class="text-white font-semibold text-sm sm:text-lg mb-1 sm:mb-2">Secure Infrastructure</h3>
                    <p class="text-gray-400 text-[11px] sm:text-sm leading-relaxed">Enterprise-grade encryption and security protocols protect every transaction.</p>
                </div>

                <!-- Feature Card: Transaction Monitoring -->
                <div class="group bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-4 sm:p-6 transition-all duration-300 hover:scale-[1.03] hover:shadow-lg hover:shadow-accent-purple/10 hover:border-accent-purple/30 focus-within:scale-[1.03] focus-within:shadow-lg focus-within:shadow-accent-purple/10 focus-within:border-accent-purple/30" tabindex="0">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 bg-green-500/10 rounded-lg flex items-center justify-center mb-3 sm:mb-4">
                        <i class="fa-solid fa-chart-line text-green-400 text-xl"></i>
                    </div>
                    <h3 class="text-white font-semibold text-sm sm:text-lg mb-1 sm:mb-2">Transaction Monitoring</h3>
                    <p class="text-gray-400 text-[11px] sm:text-sm leading-relaxed">Track all payments in real-time with detailed logs and analytics dashboards.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- API Infrastructure Section -->
    <section class="bg-dark-800 py-20"
             x-data="{ shown: false }"
             x-intersect:enter.threshold.20="shown = true"
             :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-5'"
             class="transition-all duration-500 ease-out">
        <div class="w-full max-w-full mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                <!-- Text Content (Left) -->
                <div>
                    <h2 class="text-3xl sm:text-4xl font-bold text-white mb-6">Built for Developers</h2>
                    <p class="text-gray-400 mb-8">Integrate payment infrastructure into your application with clean, predictable APIs designed for developer productivity.</p>

                    <ul class="space-y-4">
                        <li class="flex items-start gap-3">
                            <div class="w-6 h-6 bg-accent-purple/20 rounded flex items-center justify-center flex-shrink-0 mt-0.5">
                                <i class="fas fa-plug text-accent-purple text-xs"></i>
                            </div>
                            <div>
                                <span class="text-white font-medium">RESTful API Endpoints</span>
                                <p class="text-gray-400 text-sm mt-1">Well-structured endpoints for payments, accounts, and transactions with consistent JSON responses.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3">
                            <div class="w-6 h-6 bg-accent-blue/20 rounded flex items-center justify-center flex-shrink-0 mt-0.5">
                                <i class="fas fa-bolt text-accent-blue text-xs"></i>
                            </div>
                            <div>
                                <span class="text-white font-medium">Webhook Notifications</span>
                                <p class="text-gray-400 text-sm mt-1">Real-time event delivery to your server with signed payloads and automatic retries.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3">
                            <div class="w-6 h-6 bg-accent-cyan/20 rounded flex items-center justify-center flex-shrink-0 mt-0.5">
                                <i class="fas fa-university text-accent-cyan text-xs"></i>
                            </div>
                            <div>
                                <span class="text-white font-medium">Virtual Account Management</span>
                                <p class="text-gray-400 text-sm mt-1">Create and manage dedicated bank accounts programmatically for each customer.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3">
                            <div class="w-6 h-6 bg-green-500/20 rounded flex items-center justify-center flex-shrink-0 mt-0.5">
                                <i class="fas fa-key text-green-400 text-xs"></i>
                            </div>
                            <div>
                                <span class="text-white font-medium">API Key Authentication</span>
                                <p class="text-gray-400 text-sm mt-1">Secure Bearer token auth with scoped permissions and easy key rotation.</p>
                            </div>
                        </li>
                    </ul>
                </div>

                <!-- Code Editor Mockup (Right) -->
                <div class="bg-dark-900 rounded-xl border border-gray-700/50 overflow-hidden shadow-2xl shadow-accent-purple/5">
                    <!-- Title Bar with Window Dots -->
                    <div class="flex items-center justify-between px-4 py-3 bg-dark-700 border-b border-gray-700/50">
                        <div class="flex items-center gap-2">
                            <div class="w-3 h-3 rounded-full bg-red-500"></div>
                            <div class="w-3 h-3 rounded-full bg-yellow-500"></div>
                            <div class="w-3 h-3 rounded-full bg-green-500"></div>
                        </div>
                        <span class="text-xs text-gray-500 font-mono">api-request.json</span>
                        <div class="w-16"></div>
                    </div>

                    <!-- Code Content -->
                    <div class="p-5 font-mono text-sm leading-relaxed overflow-x-auto">
                        <!-- HTTP Method and Endpoint -->
                        <div class="mb-4">
                            <span class="inline-block bg-green-500/20 text-green-400 text-xs font-bold px-2 py-1 rounded mr-2">POST</span>
                            <span class="text-gray-300 text-xs">/api/v1/virtual-accounts/create</span>
                        </div>

                        <!-- JSON Body -->
                        <div class="text-xs sm:text-sm">
                            <p class="text-gray-500">// Request Body</p>
                            <p><span class="text-gray-400">{</span></p>
                            <p class="pl-4"><span class="text-accent-purple">"customer_reference"</span><span class="text-gray-400">:</span> <span class="text-green-400">"CUS-2024-001"</span><span class="text-gray-400">,</span></p>
                            <p class="pl-4"><span class="text-accent-purple">"bank_code"</span><span class="text-gray-400">:</span> <span class="text-green-400">"035"</span><span class="text-gray-400">,</span></p>
                            <p class="pl-4"><span class="text-accent-purple">"account_name"</span><span class="text-gray-400">:</span> <span class="text-green-400">"John Doe"</span><span class="text-gray-400">,</span></p>
                            <p class="pl-4"><span class="text-accent-purple">"currency"</span><span class="text-gray-400">:</span> <span class="text-green-400">"NGN"</span><span class="text-gray-400">,</span></p>
                            <p class="pl-4"><span class="text-accent-purple">"webhook_url"</span><span class="text-gray-400">:</span> <span class="text-green-400">"https://yourapp.com/webhooks"</span></p>
                            <p><span class="text-gray-400">}</span></p>

                            <p class="mt-4 text-gray-500">// Response (201 Created)</p>
                            <p><span class="text-gray-400">{</span></p>
                            <p class="pl-4"><span class="text-accent-purple">"status"</span><span class="text-gray-400">:</span> <span class="text-green-400">"success"</span><span class="text-gray-400">,</span></p>
                            <p class="pl-4"><span class="text-accent-purple">"data"</span><span class="text-gray-400">:</span> <span class="text-gray-400">{</span></p>
                            <p class="pl-8"><span class="text-accent-purple">"account_number"</span><span class="text-gray-400">:</span> <span class="text-green-400">"0123456789"</span><span class="text-gray-400">,</span></p>
                            <p class="pl-8"><span class="text-accent-purple">"bank_name"</span><span class="text-gray-400">:</span> <span class="text-green-400">"Wema Bank"</span><span class="text-gray-400">,</span></p>
                            <p class="pl-8"><span class="text-accent-purple">"account_name"</span><span class="text-gray-400">:</span> <span class="text-green-400">"John Doe"</span><span class="text-gray-400">,</span></p>
                            <p class="pl-8"><span class="text-accent-purple">"is_active"</span><span class="text-gray-400">:</span> <span class="text-accent-cyan">true</span></p>
                            <p class="pl-4"><span class="text-gray-400">}</span></p>
                            <p><span class="text-gray-400">}</span></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section class="bg-dark-800 py-20"
             x-data="{ shown: false }"
             x-intersect:enter.threshold.20="shown = true"
             :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-5'"
             class="transition-all duration-500 ease-out">
        <div class="w-full max-w-full px-4 sm:px-6 lg:px-8">
            <!-- Section Heading -->
            <div class="text-center mb-16">
                <h2 class="text-3xl sm:text-4xl font-bold text-white mb-4">How It Works</h2>
                <p class="text-gray-400 max-w-xl mx-auto">Get started in minutes with a simple four-step integration process.</p>
            </div>

            <!-- 4-Step Vertical Timeline -->
            <div class="relative">
                <!-- Connector Line -->
                <div class="absolute left-6 top-0 bottom-0 w-0.5 bg-gradient-to-b from-accent-purple via-accent-blue to-accent-cyan"></div>

                <!-- Step 1: Integrate API -->
                <div class="relative pl-16 pb-12"
                     x-data="{ shown: false }"
                     x-intersect:enter.threshold.20="shown = true"
                     :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-5'"
                     class="transition-all duration-[400ms] ease-out">
                    <!-- Step Number Indicator -->
                    <div class="absolute left-0 w-12 h-12 bg-accent-purple/20 border-2 border-accent-purple rounded-full flex items-center justify-center">
                        <span class="text-accent-purple font-bold text-lg">1</span>
                    </div>
                    <h3 class="text-white font-semibold text-xl mb-2">Integrate API</h3>
                    <p class="text-gray-400 text-[11px] sm:text-sm leading-relaxed">Connect your application using our RESTful API with clear docs and SDKs in minutes.</p>
                </div>

                <!-- Step 2: Create Virtual Accounts -->
                <div class="relative pl-16 pb-12"
                     x-data="{ shown: false }"
                     x-intersect:enter.threshold.20="shown = true"
                     :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-5'"
                     class="transition-all duration-[400ms] ease-out">
                    <!-- Step Number Indicator -->
                    <div class="absolute left-0 w-12 h-12 bg-accent-blue/20 border-2 border-accent-blue rounded-full flex items-center justify-center">
                        <span class="text-accent-blue font-bold text-lg">2</span>
                    </div>
                    <h3 class="text-white font-semibold text-xl mb-2">Create Virtual Accounts</h3>
                    <p class="text-gray-400 text-[11px] sm:text-sm leading-relaxed">Generate dedicated bank accounts for each customer with a single API call.</p>
                </div>

                <!-- Step 3: Customers Transfer -->
                <div class="relative pl-16 pb-12"
                     x-data="{ shown: false }"
                     x-intersect:enter.threshold.20="shown = true"
                     :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-5'"
                     class="transition-all duration-[400ms] ease-out">
                    <!-- Step Number Indicator -->
                    <div class="absolute left-0 w-12 h-12 bg-accent-cyan/20 border-2 border-accent-cyan rounded-full flex items-center justify-center">
                        <span class="text-accent-cyan font-bold text-lg">3</span>
                    </div>
                    <h3 class="text-white font-semibold text-xl mb-2">Customers Transfer</h3>
                    <p class="text-gray-400 text-[11px] sm:text-sm leading-relaxed">Your customers send money to their assigned virtual accounts via bank transfer.</p>
                </div>

                <!-- Step 4: Instant Notifications -->
                <div class="relative pl-16"
                     x-data="{ shown: false }"
                     x-intersect:enter.threshold.20="shown = true"
                     :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-5'"
                     class="transition-all duration-[400ms] ease-out">
                    <!-- Step Number Indicator -->
                    <div class="absolute left-0 w-12 h-12 bg-green-500/20 border-2 border-green-400 rounded-full flex items-center justify-center">
                        <span class="text-green-400 font-bold text-lg">4</span>
                    </div>
                    <h3 class="text-white font-semibold text-xl mb-2">Instant Notifications</h3>
                    <p class="text-gray-400 text-[11px] sm:text-sm leading-relaxed">Receive real-time webhook alerts the moment a payment lands in any account.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Merchant Use Cases Section -->
    <section class="bg-dark-900 py-20 relative overflow-hidden"
             x-data="{ shown: false }"
             x-intersect:enter.threshold.20="shown = true"
             :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-5'"
             class="transition-all duration-500 ease-out">
        <!-- Floating decorative elements -->
        <div class="absolute top-14 right-20 w-12 h-12 bg-accent-purple/5 rounded-lg backdrop-blur-sm border border-accent-purple/10 animate-float pointer-events-none hidden lg:block"></div>
        <div class="absolute bottom-16 left-14 w-10 h-10 bg-accent-cyan/5 rounded-md backdrop-blur-sm border border-accent-cyan/10 animate-float-slower pointer-events-none hidden lg:block"></div>

        <div class="w-full max-w-full mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Section Heading -->
            <div class="text-center mb-16">
                <h2 class="text-3xl sm:text-4xl font-bold text-white mb-4">Built for Every Industry</h2>
                <p class="text-gray-400 max-w-2xl mx-auto">From betting platforms to digital services, Bridgenetic powers payments across Africa's fastest-growing sectors.</p>
            </div>

            <!-- Use Cases Grid: 3 cols desktop, 2 tablet, 2 mobile -->
            <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-6">
                <!-- Use Case Card: Betting -->
                <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-6 text-center transition-all duration-300 hover:scale-[1.03] hover:shadow-lg hover:shadow-accent-purple/10 hover:border-accent-purple/30">
                    <div class="w-14 h-14 bg-accent-purple/10 rounded-lg flex items-center justify-center mx-auto mb-4">
                        <i class="fa-solid fa-dice text-accent-purple text-2xl"></i>
                    </div>
                    <h3 class="text-white font-semibold text-lg">Betting</h3>
                </div>

                <!-- Use Case Card: VTU -->
                <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-6 text-center transition-all duration-300 hover:scale-[1.03] hover:shadow-lg hover:shadow-accent-purple/10 hover:border-accent-purple/30">
                    <div class="w-14 h-14 bg-accent-blue/10 rounded-lg flex items-center justify-center mx-auto mb-4">
                        <i class="fa-solid fa-mobile-screen text-accent-blue text-2xl"></i>
                    </div>
                    <h3 class="text-white font-semibold text-lg">VTU</h3>
                </div>

                <!-- Use Case Card: Wallet Apps -->
                <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-6 text-center transition-all duration-300 hover:scale-[1.03] hover:shadow-lg hover:shadow-accent-purple/10 hover:border-accent-purple/30">
                    <div class="w-14 h-14 bg-accent-cyan/10 rounded-lg flex items-center justify-center mx-auto mb-4">
                        <i class="fa-solid fa-wallet text-accent-cyan text-2xl"></i>
                    </div>
                    <h3 class="text-white font-semibold text-lg">Wallet Apps</h3>
                </div>

                <!-- Use Case Card: Ecommerce -->
                <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-6 text-center transition-all duration-300 hover:scale-[1.03] hover:shadow-lg hover:shadow-accent-purple/10 hover:border-accent-purple/30">
                    <div class="w-14 h-14 bg-green-500/10 rounded-lg flex items-center justify-center mx-auto mb-4">
                        <i class="fa-solid fa-cart-shopping text-green-400 text-2xl"></i>
                    </div>
                    <h3 class="text-white font-semibold text-lg">Ecommerce</h3>
                </div>

                <!-- Use Case Card: Gaming -->
                <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-6 text-center transition-all duration-300 hover:scale-[1.03] hover:shadow-lg hover:shadow-accent-purple/10 hover:border-accent-purple/30">
                    <div class="w-14 h-14 bg-accent-purple/10 rounded-lg flex items-center justify-center mx-auto mb-4">
                        <i class="fa-solid fa-gamepad text-accent-purple text-2xl"></i>
                    </div>
                    <h3 class="text-white font-semibold text-lg">Gaming</h3>
                </div>

                <!-- Use Case Card: Digital Services -->
                <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-6 text-center transition-all duration-300 hover:scale-[1.03] hover:shadow-lg hover:shadow-accent-purple/10 hover:border-accent-purple/30">
                    <div class="w-14 h-14 bg-accent-blue/10 rounded-lg flex items-center justify-center mx-auto mb-4">
                        <i class="fa-solid fa-globe text-accent-blue text-2xl"></i>
                    </div>
                    <h3 class="text-white font-semibold text-lg">Digital Services</h3>
                </div>
            </div>
        </div>
    </section>

    <!-- Developer Experience Section -->
    <section class="bg-dark-900 py-20"
             x-data="{ activeTab: 'php', shown: false }"
             x-intersect:enter.threshold.20="shown = true"
             :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-5'"
             class="transition-all duration-500 ease-out">
        <div class="w-full max-w-full mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Section Heading -->
            <div class="text-center mb-12">
                <h2 class="text-3xl sm:text-4xl font-bold text-white mb-4">Integrate in Minutes</h2>
                <p class="text-gray-400 max-w-2xl mx-auto">Choose your language and start accepting payments with just a few lines of code.</p>
            </div>

            <!-- Code Example Container -->
            <div class="w-full max-w-full">
                <!-- Language Tabs -->
                <div class="flex border-b border-gray-700/50 mb-0">
                    <button @click="activeTab = 'php'"
                            :class="activeTab === 'php' ? 'text-accent-purple border-accent-purple bg-dark-700/50' : 'text-gray-400 border-transparent hover:text-gray-200'"
                            class="px-6 py-3 text-sm font-medium border-b-2 transition-all duration-300 rounded-t-lg">
                        <i class="fab fa-php mr-2"></i>PHP
                    </button>
                    <button @click="activeTab = 'nodejs'"
                            :class="activeTab === 'nodejs' ? 'text-accent-purple border-accent-purple bg-dark-700/50' : 'text-gray-400 border-transparent hover:text-gray-200'"
                            class="px-6 py-3 text-sm font-medium border-b-2 transition-all duration-300 rounded-t-lg">
                        <i class="fab fa-node-js mr-2"></i>Node.js
                    </button>
                    <button @click="activeTab = 'python'"
                            :class="activeTab === 'python' ? 'text-accent-purple border-accent-purple bg-dark-700/50' : 'text-gray-400 border-transparent hover:text-gray-200'"
                            class="px-6 py-3 text-sm font-medium border-b-2 transition-all duration-300 rounded-t-lg">
                        <i class="fab fa-python mr-2"></i>Python
                    </button>
                </div>

                <!-- Code Panels -->
                <div class="bg-dark-700 rounded-b-xl border border-gray-700/50 border-t-0 overflow-hidden">
                    <!-- PHP Code Panel -->
                    <div x-show="activeTab === 'php'"
                         x-transition:enter="transition ease-out duration-300"
                         x-transition:enter-start="opacity-0 transform translate-y-2"
                         x-transition:enter-end="opacity-100 transform translate-y-0"
                         class="p-6 font-mono text-sm leading-relaxed overflow-x-auto">
                        <p><span class="text-accent-purple">$ch</span> <span class="text-gray-400">=</span> <span class="text-accent-cyan">curl_init</span><span class="text-gray-400">();</span></p>
                        <p class="mt-1"><span class="text-accent-cyan">curl_setopt_array</span><span class="text-gray-400">(</span><span class="text-accent-purple">$ch</span><span class="text-gray-400">, [</span></p>
                        <p class="pl-4"><span class="text-accent-cyan">CURLOPT_URL</span> <span class="text-gray-400">=></span> <span class="text-green-400">"https://bridgenetic.com/api/v1/virtual-accounts/create"</span><span class="text-gray-400">,</span></p>
                        <p class="pl-4"><span class="text-accent-cyan">CURLOPT_POST</span> <span class="text-gray-400">=></span> <span class="text-accent-cyan">true</span><span class="text-gray-400">,</span></p>
                        <p class="pl-4"><span class="text-accent-cyan">CURLOPT_RETURNTRANSFER</span> <span class="text-gray-400">=></span> <span class="text-accent-cyan">true</span><span class="text-gray-400">,</span></p>
                        <p class="pl-4"><span class="text-accent-cyan">CURLOPT_HTTPHEADER</span> <span class="text-gray-400">=></span> <span class="text-gray-400">[</span></p>
                        <p class="pl-8"><span class="text-green-400">"Authorization: Bearer sk_live_your_api_key"</span><span class="text-gray-400">,</span></p>
                        <p class="pl-8"><span class="text-green-400">"Content-Type: application/json"</span></p>
                        <p class="pl-4"><span class="text-gray-400">],</span></p>
                        <p class="pl-4"><span class="text-accent-cyan">CURLOPT_POSTFIELDS</span> <span class="text-gray-400">=></span> <span class="text-accent-cyan">json_encode</span><span class="text-gray-400">([</span></p>
                        <p class="pl-8"><span class="text-green-400">"customer_reference"</span> <span class="text-gray-400">=></span> <span class="text-green-400">"CUS-2024-001"</span><span class="text-gray-400">,</span></p>
                        <p class="pl-8"><span class="text-green-400">"bank_code"</span> <span class="text-gray-400">=></span> <span class="text-green-400">"035"</span><span class="text-gray-400">,</span></p>
                        <p class="pl-8"><span class="text-green-400">"account_name"</span> <span class="text-gray-400">=></span> <span class="text-green-400">"John Doe"</span></p>
                        <p class="pl-4"><span class="text-gray-400">])</span></p>
                        <p><span class="text-gray-400">]);</span></p>
                        <p class="mt-2"><span class="text-accent-purple">$response</span> <span class="text-gray-400">=</span> <span class="text-accent-cyan">curl_exec</span><span class="text-gray-400">(</span><span class="text-accent-purple">$ch</span><span class="text-gray-400">);</span></p>
                        <p><span class="text-accent-cyan">curl_close</span><span class="text-gray-400">(</span><span class="text-accent-purple">$ch</span><span class="text-gray-400">);</span></p>
                    </div>

                    <!-- Node.js Code Panel -->
                    <div x-show="activeTab === 'nodejs'"
                         x-transition:enter="transition ease-out duration-300"
                         x-transition:enter-start="opacity-0 transform translate-y-2"
                         x-transition:enter-end="opacity-100 transform translate-y-0"
                         class="p-6 font-mono text-sm leading-relaxed overflow-x-auto">
                        <p><span class="text-accent-purple">const</span> <span class="text-white">response</span> <span class="text-gray-400">=</span> <span class="text-accent-purple">await</span> <span class="text-accent-cyan">fetch</span><span class="text-gray-400">(</span></p>
                        <p class="pl-4"><span class="text-green-400">"https://bridgenetic.com/api/v1/virtual-accounts/create"</span><span class="text-gray-400">,</span></p>
                        <p class="pl-4"><span class="text-gray-400">{</span></p>
                        <p class="pl-8"><span class="text-accent-purple">method</span><span class="text-gray-400">:</span> <span class="text-green-400">"POST"</span><span class="text-gray-400">,</span></p>
                        <p class="pl-8"><span class="text-accent-purple">headers</span><span class="text-gray-400">:</span> <span class="text-gray-400">{</span></p>
                        <p class="pl-12"><span class="text-green-400">"Authorization"</span><span class="text-gray-400">:</span> <span class="text-green-400">"Bearer sk_live_your_api_key"</span><span class="text-gray-400">,</span></p>
                        <p class="pl-12"><span class="text-green-400">"Content-Type"</span><span class="text-gray-400">:</span> <span class="text-green-400">"application/json"</span></p>
                        <p class="pl-8"><span class="text-gray-400">},</span></p>
                        <p class="pl-8"><span class="text-accent-purple">body</span><span class="text-gray-400">:</span> <span class="text-accent-cyan">JSON</span><span class="text-gray-400">.</span><span class="text-accent-cyan">stringify</span><span class="text-gray-400">({</span></p>
                        <p class="pl-12"><span class="text-accent-purple">customer_reference</span><span class="text-gray-400">:</span> <span class="text-green-400">"CUS-2024-001"</span><span class="text-gray-400">,</span></p>
                        <p class="pl-12"><span class="text-accent-purple">bank_code</span><span class="text-gray-400">:</span> <span class="text-green-400">"035"</span><span class="text-gray-400">,</span></p>
                        <p class="pl-12"><span class="text-accent-purple">account_name</span><span class="text-gray-400">:</span> <span class="text-green-400">"John Doe"</span></p>
                        <p class="pl-8"><span class="text-gray-400">})</span></p>
                        <p class="pl-4"><span class="text-gray-400">}</span></p>
                        <p><span class="text-gray-400">);</span></p>
                        <p class="mt-2"><span class="text-accent-purple">const</span> <span class="text-white">data</span> <span class="text-gray-400">=</span> <span class="text-accent-purple">await</span> <span class="text-white">response</span><span class="text-gray-400">.</span><span class="text-accent-cyan">json</span><span class="text-gray-400">();</span></p>
                    </div>

                    <!-- Python Code Panel -->
                    <div x-show="activeTab === 'python'"
                         x-transition:enter="transition ease-out duration-300"
                         x-transition:enter-start="opacity-0 transform translate-y-2"
                         x-transition:enter-end="opacity-100 transform translate-y-0"
                         class="p-6 font-mono text-sm leading-relaxed overflow-x-auto">
                        <p><span class="text-accent-purple">import</span> <span class="text-white">requests</span></p>
                        <p class="mt-2"><span class="text-accent-purple">response</span> <span class="text-gray-400">=</span> <span class="text-white">requests</span><span class="text-gray-400">.</span><span class="text-accent-cyan">post</span><span class="text-gray-400">(</span></p>
                        <p class="pl-4"><span class="text-green-400">"https://bridgenetic.com/api/v1/virtual-accounts/create"</span><span class="text-gray-400">,</span></p>
                        <p class="pl-4"><span class="text-accent-purple">headers</span><span class="text-gray-400">={</span></p>
                        <p class="pl-8"><span class="text-green-400">"Authorization"</span><span class="text-gray-400">:</span> <span class="text-green-400">"Bearer sk_live_your_api_key"</span><span class="text-gray-400">,</span></p>
                        <p class="pl-8"><span class="text-green-400">"Content-Type"</span><span class="text-gray-400">:</span> <span class="text-green-400">"application/json"</span></p>
                        <p class="pl-4"><span class="text-gray-400">},</span></p>
                        <p class="pl-4"><span class="text-accent-purple">json</span><span class="text-gray-400">={</span></p>
                        <p class="pl-8"><span class="text-green-400">"customer_reference"</span><span class="text-gray-400">:</span> <span class="text-green-400">"CUS-2024-001"</span><span class="text-gray-400">,</span></p>
                        <p class="pl-8"><span class="text-green-400">"bank_code"</span><span class="text-gray-400">:</span> <span class="text-green-400">"035"</span><span class="text-gray-400">,</span></p>
                        <p class="pl-8"><span class="text-green-400">"account_name"</span><span class="text-gray-400">:</span> <span class="text-green-400">"John Doe"</span></p>
                        <p class="pl-4"><span class="text-gray-400">}</span></p>
                        <p><span class="text-gray-400">)</span></p>
                        <p class="mt-2"><span class="text-accent-purple">data</span> <span class="text-gray-400">=</span> <span class="text-white">response</span><span class="text-gray-400">.</span><span class="text-accent-cyan">json</span><span class="text-gray-400">()</span></p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- API Example Section -->
    <section class="bg-dark-800 py-20"
             x-data="{ ...clipboardHandler(), shown: false }"
             x-intersect:enter.threshold.20="shown = true"
             :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-5'"
             class="transition-all duration-500 ease-out">
        <div class="w-full max-w-full mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Section Heading -->
            <div class="text-center mb-12">
                <h2 class="text-3xl sm:text-4xl font-bold text-white mb-4">Complete API Example</h2>
                <p class="text-gray-400 max-w-2xl mx-auto">A full request and response example you can copy and run directly from your terminal.</p>
            </div>

            <!-- Terminal-Style UI -->
            <div class="w-full max-w-full">
                <div class="bg-dark-900 rounded-xl border border-gray-700/50 overflow-hidden shadow-2xl shadow-accent-purple/5">
                    <!-- Terminal Title Bar -->
                    <div class="flex items-center justify-between px-4 py-3 bg-dark-700 border-b border-gray-700/50">
                        <div class="flex items-center gap-2">
                            <div class="w-3 h-3 rounded-full bg-red-500"></div>
                            <div class="w-3 h-3 rounded-full bg-yellow-500"></div>
                            <div class="w-3 h-3 rounded-full bg-green-500"></div>
                        </div>
                        <span class="text-xs text-gray-500 font-mono">terminal</span>
                        <!-- Copy Button -->
                        <button @click="copyCommand()"
                                class="flex items-center gap-2 px-3 py-1 rounded-md text-xs font-medium transition-all duration-200"
                                :class="copyError ? 'bg-red-500/20 text-red-400' : copied ? 'bg-green-500/20 text-green-400' : 'bg-white/5 text-gray-400 hover:bg-white/10 hover:text-white'">
                            <template x-if="!copied && !copyError">
                                <span class="flex items-center gap-1">
                                    <i class="fas fa-copy"></i> Copy
                                </span>
                            </template>
                            <template x-if="copied">
                                <span class="flex items-center gap-1">
                                    <i class="fas fa-check"></i> Copied!
                                </span>
                            </template>
                            <template x-if="copyError">
                                <span class="flex items-center gap-1">
                                    <i class="fas fa-times"></i> Failed
                                </span>
                            </template>
                        </button>
                    </div>

                    <!-- Terminal Content -->
                    <div class="p-5 font-mono text-xs sm:text-sm leading-relaxed overflow-x-auto">
                        <!-- curl Command -->
                        <div class="mb-6">
                            <p class="text-gray-500 mb-2"># Create a virtual account</p>
                            <p><span class="text-accent-cyan">curl</span> <span class="text-gray-300">-X POST</span> <span class="text-green-400">https://bridgenetic.com/api/v1/virtual-accounts/create</span> <span class="text-gray-400">\</span></p>
                            <p class="pl-4"><span class="text-gray-300">-H</span> <span class="text-green-400">"Authorization: Bearer sk_live_your_api_key"</span> <span class="text-gray-400">\</span></p>
                            <p class="pl-4"><span class="text-gray-300">-H</span> <span class="text-green-400">"Content-Type: application/json"</span> <span class="text-gray-400">\</span></p>
                            <p class="pl-4"><span class="text-gray-300">-d</span> <span class="text-green-400">'{</span></p>
                            <p class="pl-8"><span class="text-accent-purple">"customer_reference"</span><span class="text-gray-400">:</span> <span class="text-green-400">"CUS-2024-001"</span><span class="text-gray-400">,</span></p>
                            <p class="pl-8"><span class="text-accent-purple">"bank_code"</span><span class="text-gray-400">:</span> <span class="text-green-400">"035"</span><span class="text-gray-400">,</span></p>
                            <p class="pl-8"><span class="text-accent-purple">"account_name"</span><span class="text-gray-400">:</span> <span class="text-green-400">"John Doe"</span><span class="text-gray-400">,</span></p>
                            <p class="pl-8"><span class="text-accent-purple">"currency"</span><span class="text-gray-400">:</span> <span class="text-green-400">"NGN"</span></p>
                            <p class="pl-4"><span class="text-green-400">}'</span></p>
                        </div>

                        <!-- Response -->
                        <div class="border-t border-gray-700/50 pt-4">
                            <p class="text-gray-500 mb-2"># Response (201 Created)</p>
                            <p><span class="text-gray-400">{</span></p>
                            <p class="pl-4"><span class="text-accent-purple">"status"</span><span class="text-gray-400">:</span> <span class="text-green-400">"success"</span><span class="text-gray-400">,</span></p>
                            <p class="pl-4"><span class="text-accent-purple">"message"</span><span class="text-gray-400">:</span> <span class="text-green-400">"Virtual account created successfully"</span><span class="text-gray-400">,</span></p>
                            <p class="pl-4"><span class="text-accent-purple">"data"</span><span class="text-gray-400">:</span> <span class="text-gray-400">{</span></p>
                            <p class="pl-8"><span class="text-accent-purple">"id"</span><span class="text-gray-400">:</span> <span class="text-green-400">"va_abc123def456"</span><span class="text-gray-400">,</span></p>
                            <p class="pl-8"><span class="text-accent-purple">"account_number"</span><span class="text-gray-400">:</span> <span class="text-green-400">"0123456789"</span><span class="text-gray-400">,</span></p>
                            <p class="pl-8"><span class="text-accent-purple">"bank_name"</span><span class="text-gray-400">:</span> <span class="text-green-400">"Wema Bank"</span><span class="text-gray-400">,</span></p>
                            <p class="pl-8"><span class="text-accent-purple">"account_name"</span><span class="text-gray-400">:</span> <span class="text-green-400">"John Doe"</span><span class="text-gray-400">,</span></p>
                            <p class="pl-8"><span class="text-accent-purple">"customer_reference"</span><span class="text-gray-400">:</span> <span class="text-green-400">"CUS-2024-001"</span><span class="text-gray-400">,</span></p>
                            <p class="pl-8"><span class="text-accent-purple">"currency"</span><span class="text-gray-400">:</span> <span class="text-green-400">"NGN"</span><span class="text-gray-400">,</span></p>
                            <p class="pl-8"><span class="text-accent-purple">"is_active"</span><span class="text-gray-400">:</span> <span class="text-accent-cyan">true</span><span class="text-gray-400">,</span></p>
                            <p class="pl-8"><span class="text-accent-purple">"created_at"</span><span class="text-gray-400">:</span> <span class="text-green-400">"2024-01-15T10:30:00Z"</span></p>
                            <p class="pl-4"><span class="text-gray-400">}</span></p>
                            <p><span class="text-gray-400">}</span></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Security Section -->
    <section class="bg-dark-900 py-20 relative overflow-hidden"
             x-data="{ shown: false }"
             x-intersect:enter.threshold.20="shown = true"
             :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-5'"
             class="transition-all duration-500 ease-out">
        <!-- Floating decorative elements -->
        <div class="absolute top-12 left-8 w-14 h-14 bg-accent-cyan/5 rounded-xl backdrop-blur-sm border border-accent-cyan/10 animate-float-slow pointer-events-none hidden lg:block"></div>
        <div class="absolute bottom-16 right-12 w-10 h-10 bg-accent-purple/5 rounded-lg backdrop-blur-sm border border-accent-purple/10 animate-float pointer-events-none hidden lg:block"></div>

        <div class="w-full max-w-full mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Section Heading -->
            <div class="text-center mb-16">
                <h2 class="text-3xl sm:text-4xl font-bold text-white mb-4">Enterprise-Grade Security</h2>
                <p class="text-gray-400 max-w-2xl mx-auto">Your transactions are protected by multiple layers of security infrastructure built for financial services.</p>
            </div>

            <!-- Security Cards Grid: 3 cols desktop, 2 tablet, 2 mobile -->
            <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-6">
                <!-- Security Card: Encrypted Transactions -->
                <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-6 transition-all duration-300 hover:scale-[1.03] hover:shadow-lg hover:shadow-accent-purple/10 hover:border-accent-purple/30">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 bg-accent-purple/10 rounded-lg flex items-center justify-center mb-3 sm:mb-4">
                        <i class="fa-solid fa-lock text-accent-purple text-xl"></i>
                    </div>
                    <h3 class="text-white font-semibold text-sm sm:text-lg mb-1 sm:mb-2">Encrypted Transactions</h3>
                    <p class="text-gray-400 text-[11px] sm:text-sm leading-relaxed">End-to-end AES-256 encryption on all payment data in transit and at rest.</p>
                </div>

                <!-- Security Card: Secure Webhooks -->
                <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-6 transition-all duration-300 hover:scale-[1.03] hover:shadow-lg hover:shadow-accent-purple/10 hover:border-accent-purple/30">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 bg-accent-blue/10 rounded-lg flex items-center justify-center mb-3 sm:mb-4">
                        <i class="fa-solid fa-shield-halved text-accent-blue text-xl"></i>
                    </div>
                    <h3 class="text-white font-semibold text-sm sm:text-lg mb-1 sm:mb-2">Secure Webhooks</h3>
                    <p class="text-gray-400 text-[11px] sm:text-sm leading-relaxed">HMAC-signed payloads with timestamp verification prevent tampering.</p>
                </div>

                <!-- Security Card: PCI-ready Infrastructure -->
                <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-6 transition-all duration-300 hover:scale-[1.03] hover:shadow-lg hover:shadow-accent-purple/10 hover:border-accent-purple/30">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 bg-accent-cyan/10 rounded-lg flex items-center justify-center mb-3 sm:mb-4">
                        <i class="fa-solid fa-certificate text-accent-cyan text-xl"></i>
                    </div>
                    <h3 class="text-white font-semibold text-sm sm:text-lg mb-1 sm:mb-2">PCI-ready Infrastructure</h3>
                    <p class="text-gray-400 text-[11px] sm:text-sm leading-relaxed">Infrastructure designed to meet PCI DSS compliance standards.</p>
                </div>

                <!-- Security Card: Fraud Monitoring -->
                <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-6 transition-all duration-300 hover:scale-[1.03] hover:shadow-lg hover:shadow-accent-purple/10 hover:border-accent-purple/30">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 bg-green-500/10 rounded-lg flex items-center justify-center mb-3 sm:mb-4">
                        <i class="fa-solid fa-eye text-green-400 text-xl"></i>
                    </div>
                    <h3 class="text-white font-semibold text-sm sm:text-lg mb-1 sm:mb-2">Fraud Monitoring</h3>
                    <p class="text-gray-400 text-[11px] sm:text-sm leading-relaxed">Real-time anomaly detection flags suspicious activity instantly.</p>
                </div>

                <!-- Security Card: Audit Logs -->
                <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-6 transition-all duration-300 hover:scale-[1.03] hover:shadow-lg hover:shadow-accent-purple/10 hover:border-accent-purple/30">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 bg-accent-purple/10 rounded-lg flex items-center justify-center mb-3 sm:mb-4">
                        <i class="fa-solid fa-clipboard-list text-accent-purple text-xl"></i>
                    </div>
                    <h3 class="text-white font-semibold text-sm sm:text-lg mb-1 sm:mb-2">Audit Logs</h3>
                    <p class="text-gray-400 text-[11px] sm:text-sm leading-relaxed">Complete audit trail for every API call, login, and transaction event.</p>
                </div>

                <!-- Security Card: 99.9% Uptime -->
                <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-6 transition-all duration-300 hover:scale-[1.03] hover:shadow-lg hover:shadow-accent-purple/10 hover:border-accent-purple/30">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 bg-accent-blue/10 rounded-lg flex items-center justify-center mb-3 sm:mb-4">
                        <i class="fa-solid fa-server text-accent-blue text-xl"></i>
                    </div>
                    <h3 class="text-white font-semibold text-sm sm:text-lg mb-1 sm:mb-2">99.9% Uptime</h3>
                    <p class="text-gray-400 text-[11px] sm:text-sm leading-relaxed">Redundant infrastructure with failover ensures high availability.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section class="bg-dark-800 py-20 relative overflow-hidden"
             x-data="{ ...testimonialSlider(), shown: false }"
             x-intersect:enter.threshold.20="shown = true"
             :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-5'"
             class="transition-all duration-500 ease-out">
        <!-- Floating decorative elements -->
        <div class="absolute top-16 left-12 w-14 h-14 bg-accent-blue/5 rounded-xl backdrop-blur-sm border border-accent-blue/10 animate-float-slow pointer-events-none hidden lg:block"></div>
        <div class="absolute bottom-20 right-16 w-10 h-10 bg-accent-purple/5 rounded-md backdrop-blur-sm border border-accent-purple/10 animate-float pointer-events-none hidden lg:block"></div>

        <div class="w-full max-w-full mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Section Heading -->
            <div class="text-center mb-16">
                <h2 class="text-3xl sm:text-4xl font-bold text-white mb-4">Trusted by Merchants Across Africa</h2>
                <p class="text-gray-400 max-w-2xl mx-auto">Hear from businesses that have transformed their payment operations with Bridgenetic.</p>
            </div>

            <!-- Testimonial Slider -->
            <div class="relative w-full max-w-full">
                <!-- Testimonial Cards -->
                <template x-for="(testimonial, index) in testimonials" :key="index">
                    <div x-show="current === index"
                         x-transition:enter="transition ease-out duration-300"
                         x-transition:enter-start="opacity-0 translate-x-4"
                         x-transition:enter-end="opacity-100 translate-x-0"
                         x-transition:leave="transition ease-in duration-200"
                         x-transition:leave-start="opacity-100 translate-x-0"
                         x-transition:leave-end="opacity-0 -translate-x-4"
                         class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-2xl p-8 sm:p-10 text-center">
                        <!-- Star Rating -->
                        <div class="flex justify-center gap-1 mb-6">
                            <template x-for="star in 5" :key="star">
                                <i class="fa-solid fa-star" :class="star <= testimonial.rating ? 'text-yellow-400' : 'text-gray-600'" class="text-lg"></i>
                            </template>
                        </div>

                        <!-- Quote -->
                        <blockquote class="text-gray-300 text-lg sm:text-xl leading-relaxed mb-8" x-text="testimonial.quote"></blockquote>

                        <!-- Avatar and Info -->
                        <div class="flex items-center justify-center gap-4">
                            <!-- Avatar Placeholder (Initials) -->
                            <div class="w-12 h-12 rounded-full flex items-center justify-center text-white font-bold text-sm" :style="'background-color: ' + testimonial.avatarColor">
                                <span x-text="testimonial.initials"></span>
                            </div>
                            <div class="text-left">
                                <p class="text-white font-semibold" x-text="testimonial.name"></p>
                                <p class="text-gray-400 text-sm" x-text="testimonial.company"></p>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Navigation Arrows -->
                <button @click="prev()" class="absolute left-0 top-1/2 -translate-y-1/2 -translate-x-4 sm:-translate-x-12 w-10 h-10 bg-white/5 backdrop-blur-sm border border-white/10 rounded-full flex items-center justify-center text-gray-300 hover:text-white hover:bg-white/10 hover:border-accent-purple/30 transition-all duration-200" aria-label="Previous testimonial">
                    <i class="fa-solid fa-chevron-left"></i>
                </button>
                <button @click="next()" class="absolute right-0 top-1/2 -translate-y-1/2 translate-x-4 sm:translate-x-12 w-10 h-10 bg-white/5 backdrop-blur-sm border border-white/10 rounded-full flex items-center justify-center text-gray-300 hover:text-white hover:bg-white/10 hover:border-accent-purple/30 transition-all duration-200" aria-label="Next testimonial">
                    <i class="fa-solid fa-chevron-right"></i>
                </button>

                <!-- Dot Indicators -->
                <div class="flex justify-center gap-2 mt-8">
                    <template x-for="(testimonial, index) in testimonials" :key="'dot-' + index">
                        <button @click="goTo(index)" class="w-2.5 h-2.5 rounded-full transition-all duration-200" :class="current === index ? 'bg-accent-purple w-6' : 'bg-white/20 hover:bg-white/40'" :aria-label="'Go to testimonial ' + (index + 1)"></button>
                    </template>
                </div>
            </div>
        </div>
    </section>



    <!-- FAQ Section -->
    <section class="bg-dark-900 py-20"
             x-data="{ openFaq: null, shown: false }"
             x-intersect:enter.threshold.20="shown = true"
             :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-5'"
             class="transition-all duration-500 ease-out">
        <div class="w-full max-w-full mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Section Heading -->
            <div class="text-center mb-16">
                <h2 class="text-3xl sm:text-4xl font-bold text-white mb-4">Frequently Asked Questions</h2>
                <p class="text-gray-400 max-w-2xl mx-auto">Find answers to common questions about Bridgenetic's payment infrastructure and how it works for your business.</p>
            </div>

            <!-- FAQ Accordion -->
            <div class="w-full max-w-full space-y-4">
                <!-- FAQ Item 1 -->
                <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl overflow-hidden">
                    <button
                        @click="openFaq = openFaq === 0 ? null : 0"
                        :aria-expanded="openFaq === 0"
                        aria-controls="faq-panel-0"
                        class="w-full flex items-center justify-between px-6 py-5 text-left focus:outline-none focus:ring-2 focus:ring-accent-purple/50 rounded-xl"
                    >
                        <span class="text-white font-medium text-lg">How do virtual accounts work?</span>
                        <i class="fas fa-chevron-down text-accent-purple transition-transform duration-300" :class="openFaq === 0 ? 'rotate-180' : ''"></i>
                    </button>
                    <div
                        id="faq-panel-0"
                        x-show="openFaq === 0"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 -translate-y-2"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-200"
                        x-transition:leave-start="opacity-100 translate-y-0"
                        x-transition:leave-end="opacity-0 -translate-y-2"
                        x-cloak
                        class="px-6 pb-5"
                    >
                        <p class="text-gray-400 leading-relaxed">Bridgenetic generates unique bank account numbers for each of your customers through our banking partners. When a customer transfers funds to their assigned virtual account, we detect the deposit in real-time and notify your application via webhooks. This eliminates manual reconciliation and enables instant payment confirmation.</p>
                    </div>
                </div>

                <!-- FAQ Item 2 -->
                <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl overflow-hidden">
                    <button
                        @click="openFaq = openFaq === 1 ? null : 1"
                        :aria-expanded="openFaq === 1"
                        aria-controls="faq-panel-1"
                        class="w-full flex items-center justify-between px-6 py-5 text-left focus:outline-none focus:ring-2 focus:ring-accent-purple/50 rounded-xl"
                    >
                        <span class="text-white font-medium text-lg">How fast are deposits detected?</span>
                        <i class="fas fa-chevron-down text-accent-purple transition-transform duration-300" :class="openFaq === 1 ? 'rotate-180' : ''"></i>
                    </button>
                    <div
                        id="faq-panel-1"
                        x-show="openFaq === 1"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 -translate-y-2"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-200"
                        x-transition:leave-start="opacity-100 translate-y-0"
                        x-transition:leave-end="opacity-0 -translate-y-2"
                        x-cloak
                        class="px-6 pb-5"
                    >
                        <p class="text-gray-400 leading-relaxed">Deposits are typically detected within seconds of the transfer being completed. Our infrastructure continuously monitors incoming transactions and triggers webhook notifications to your application as soon as a payment is confirmed. This near-instant detection enables real-time crediting of customer wallets and accounts.</p>
                    </div>
                </div>

                <!-- FAQ Item 3 -->
                <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl overflow-hidden">
                    <button
                        @click="openFaq = openFaq === 2 ? null : 2"
                        :aria-expanded="openFaq === 2"
                        aria-controls="faq-panel-2"
                        class="w-full flex items-center justify-between px-6 py-5 text-left focus:outline-none focus:ring-2 focus:ring-accent-purple/50 rounded-xl"
                    >
                        <span class="text-white font-medium text-lg">Do you provide APIs?</span>
                        <i class="fas fa-chevron-down text-accent-purple transition-transform duration-300" :class="openFaq === 2 ? 'rotate-180' : ''"></i>
                    </button>
                    <div
                        id="faq-panel-2"
                        x-show="openFaq === 2"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 -translate-y-2"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-200"
                        x-transition:leave-start="opacity-100 translate-y-0"
                        x-transition:leave-end="opacity-0 -translate-y-2"
                        x-cloak
                        class="px-6 pb-5"
                    >
                        <p class="text-gray-400 leading-relaxed">Yes, Bridgenetic provides a comprehensive RESTful API that covers virtual account creation, transaction monitoring, withdrawals, and webhook management. Our API supports PHP, Node.js, and Python with detailed documentation, sandbox environments, and code examples to help you integrate quickly.</p>
                    </div>
                </div>

                <!-- FAQ Item 4 -->
                <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl overflow-hidden">
                    <button
                        @click="openFaq = openFaq === 3 ? null : 3"
                        :aria-expanded="openFaq === 3"
                        aria-controls="faq-panel-3"
                        class="w-full flex items-center justify-between px-6 py-5 text-left focus:outline-none focus:ring-2 focus:ring-accent-purple/50 rounded-xl"
                    >
                        <span class="text-white font-medium text-lg">How are withdrawals processed?</span>
                        <i class="fas fa-chevron-down text-accent-purple transition-transform duration-300" :class="openFaq === 3 ? 'rotate-180' : ''"></i>
                    </button>
                    <div
                        id="faq-panel-3"
                        x-show="openFaq === 3"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 -translate-y-2"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-200"
                        x-transition:leave-start="opacity-100 translate-y-0"
                        x-transition:leave-end="opacity-0 -translate-y-2"
                        x-cloak
                        class="px-6 pb-5"
                    >
                        <p class="text-gray-400 leading-relaxed">Withdrawals are initiated through our API or merchant dashboard and processed to any Nigerian bank account. Funds are typically settled within minutes during banking hours. You can configure automatic settlement schedules or trigger manual payouts based on your business needs.</p>
                    </div>
                </div>

                <!-- FAQ Item 5 -->
                <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl overflow-hidden">
                    <button
                        @click="openFaq = openFaq === 4 ? null : 4"
                        :aria-expanded="openFaq === 4"
                        aria-controls="faq-panel-4"
                        class="w-full flex items-center justify-between px-6 py-5 text-left focus:outline-none focus:ring-2 focus:ring-accent-purple/50 rounded-xl"
                    >
                        <span class="text-white font-medium text-lg">Is there sandbox access?</span>
                        <i class="fas fa-chevron-down text-accent-purple transition-transform duration-300" :class="openFaq === 4 ? 'rotate-180' : ''"></i>
                    </button>
                    <div
                        id="faq-panel-4"
                        x-show="openFaq === 4"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 -translate-y-2"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-200"
                        x-transition:leave-start="opacity-100 translate-y-0"
                        x-transition:leave-end="opacity-0 -translate-y-2"
                        x-cloak
                        class="px-6 pb-5"
                    >
                        <p class="text-gray-400 leading-relaxed">Absolutely. Every merchant account includes sandbox access with test API keys. You can simulate deposits, test webhook deliveries, and validate your integration without processing real transactions. Switch to production when you're ready with a single API key change.</p>
                    </div>
                </div>

                <!-- FAQ Item 6 -->
                <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl overflow-hidden">
                    <button
                        @click="openFaq = openFaq === 5 ? null : 5"
                        :aria-expanded="openFaq === 5"
                        aria-controls="faq-panel-5"
                        class="w-full flex items-center justify-between px-6 py-5 text-left focus:outline-none focus:ring-2 focus:ring-accent-purple/50 rounded-xl"
                    >
                        <span class="text-white font-medium text-lg">How secure is the platform?</span>
                        <i class="fas fa-chevron-down text-accent-purple transition-transform duration-300" :class="openFaq === 5 ? 'rotate-180' : ''"></i>
                    </button>
                    <div
                        id="faq-panel-5"
                        x-show="openFaq === 5"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 -translate-y-2"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-200"
                        x-transition:leave-start="opacity-100 translate-y-0"
                        x-transition:leave-end="opacity-0 -translate-y-2"
                        x-cloak
                        class="px-6 pb-5"
                    >
                        <p class="text-gray-400 leading-relaxed">Bridgenetic employs enterprise-grade security including end-to-end encryption for all transactions, signed webhook payloads for verification, and PCI-ready infrastructure. All API communications are secured via TLS, and we maintain comprehensive audit logs for every operation on the platform.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="relative py-24 sm:py-32 overflow-hidden"
             x-data="{ shown: false }"
             x-intersect:enter.threshold.20="shown = true"
             :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-5'"
             class="transition-all duration-500 ease-out">
        <!-- Glowing gradient background with animation -->
        <div class="absolute inset-0 bg-gradient-to-br from-accent-purple/20 via-dark-900 to-accent-blue/20 animate-gradient-shift"></div>
        <div class="absolute inset-0 bg-gradient-to-t from-dark-900/50 via-transparent to-dark-900/50"></div>

        <!-- Glow effects -->
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[600px] bg-accent-purple/10 rounded-full blur-3xl"></div>
        <div class="absolute top-1/3 left-1/3 w-[400px] h-[400px] bg-accent-blue/10 rounded-full blur-3xl"></div>

        <div class="relative w-full max-w-full px-4 sm:px-6 lg:px-8 flex flex-col items-center justify-center text-center">
            <h2 class="text-3xl sm:text-4xl lg:text-5xl font-bold text-white mb-6">
                Start Building with Modern Payment Infrastructure
            </h2>
            <p class="text-gray-400 text-lg mb-10 max-w-2xl">
                Join hundreds of businesses using Bridgenetic to power their payment operations. Get started in minutes with our developer-friendly APIs.
            </p>

            <!-- CTA Buttons -->
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="{{ url('/merchant/register') }}" class="inline-flex items-center justify-center px-8 py-4 text-base font-semibold text-white bg-gradient-to-r from-accent-purple to-accent-blue rounded-lg hover:shadow-lg hover:shadow-accent-purple/30 transition-all duration-300 hover:scale-105">
                    Create Merchant Account
                    <i class="fas fa-arrow-right ml-2"></i>
                </a>
                <a href="{{ url('/documentation') }}" class="inline-flex items-center justify-center px-8 py-4 text-base font-semibold text-white border border-gray-600 rounded-lg hover:border-accent-purple hover:text-accent-purple transition-all duration-300 hover:scale-105">
                    View Documentation
                    <i class="fas fa-book ml-2"></i>
                </a>
            </div>
        </div>
    </section>

    @include('partials.footer')

    <!-- Metrics Counter Alpine Component -->
    <script>
        function metricsCounter() {
            return {
                targets: [5, 10, 500, 99.9],
                displayValues: ['0', '0', '0', '0'],
                animated: false,

                startAnimation() {
                    if (this.animated) return;
                    this.animated = true;

                    // Skip animation if user prefers reduced motion
                    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                        this.displayValues = ['5', '10', '500', '99.9'];
                        return;
                    }

                    const duration = 2000;
                    const startTime = performance.now();

                    const animate = (currentTime) => {
                        const elapsed = currentTime - startTime;
                        const progress = Math.min(elapsed / duration, 1);

                        // Ease-out cubic for smooth deceleration
                        const eased = 1 - Math.pow(1 - progress, 3);

                        this.displayValues = [
                            (this.targets[0] * eased).toFixed(eased < 1 ? 1 : 0).replace(/\.0$/, ''),
                            Math.round(this.targets[1] * eased).toString(),
                            Math.round(this.targets[2] * eased).toString(),
                            (this.targets[3] * eased).toFixed(1)
                        ];

                        // Ensure final values are exact
                        if (progress >= 1) {
                            this.displayValues = ['5', '10', '500', '99.9'];
                            return;
                        }

                        requestAnimationFrame(animate);
                    };

                    requestAnimationFrame(animate);
                }
            };
        }

        function testimonialSlider() {
            return {
                current: 0,
                autoplay: true,
                timer: null,
                testimonials: [
                    {
                        quote: 'Bridgenetic transformed how we handle deposits. Our customers now fund their betting wallets instantly via virtual accounts.',
                        name: 'Adebayo Ogunlesi',
                        company: 'BetNaija Pro',
                        rating: 5,
                        initials: 'AO',
                        avatarColor: '#8b5cf6'
                    },
                    {
                        quote: 'We integrated the API in under a day. The webhook notifications are reliable and our reconciliation is now fully automated.',
                        name: 'Chioma Nwosu',
                        company: 'PayStack Wallet',
                        rating: 5,
                        initials: 'CN',
                        avatarColor: '#3b82f6'
                    },
                    {
                        quote: 'The virtual account system handles thousands of daily transactions for our e-commerce platform without a single missed payment.',
                        name: 'Emeka Obi',
                        company: 'ShopAfrica',
                        rating: 4,
                        initials: 'EO',
                        avatarColor: '#06b6d4'
                    },
                    {
                        quote: 'Reliable infrastructure with excellent uptime. Bridgenetic is the backbone of our VTU platform serving over 50,000 users daily.',
                        name: 'Fatima Bello',
                        company: 'QuickTopUp',
                        rating: 5,
                        initials: 'FB',
                        avatarColor: '#10b981'
                    }
                ],

                init() {
                    this.startAutoplay();
                },

                startAutoplay() {
                    this.stopAutoplay();
                    this.timer = setInterval(() => {
                        if (this.autoplay) {
                            this.current = (this.current + 1) % this.testimonials.length;
                        }
                    }, 5000);
                },

                stopAutoplay() {
                    if (this.timer) {
                        clearInterval(this.timer);
                        this.timer = null;
                    }
                },

                pauseAutoplay() {
                    this.autoplay = false;
                    this.stopAutoplay();
                    setTimeout(() => {
                        this.autoplay = true;
                        this.startAutoplay();
                    }, 10000);
                },

                next() {
                    this.current = (this.current + 1) % this.testimonials.length;
                    this.pauseAutoplay();
                },

                prev() {
                    this.current = (this.current - 1 + this.testimonials.length) % this.testimonials.length;
                    this.pauseAutoplay();
                },

                goTo(index) {
                    this.current = index;
                    this.pauseAutoplay();
                }
            };
        }

        function clipboardHandler() {
            return {
                copied: false,
                copyError: false,

                async copyCommand() {
                    const command = `curl -X POST https://bridgenetic.com/api/v1/virtual-accounts/create \\
  -H "Authorization: Bearer sk_live_your_api_key" \\
  -H "Content-Type: application/json" \\
  -d '{
    "customer_reference": "CUS-2024-001",
    "bank_code": "035",
    "account_name": "John Doe",
    "currency": "NGN"
  }'`;

                    try {
                        await navigator.clipboard.writeText(command);
                        this.copied = true;
                        this.copyError = false;
                        setTimeout(() => { this.copied = false; }, 2500);
                    } catch (err) {
                        this.copyError = true;
                        this.copied = false;
                        setTimeout(() => { this.copyError = false; }, 2500);
                    }
                }
            };
        }
    </script>

</body>
</html>
