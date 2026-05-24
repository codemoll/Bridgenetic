<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $page->title }} - Bridgenetic</title>
    <meta name="description" content="{{ $page->meta_description }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">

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

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        .prose-dark h1, .prose-dark h2, .prose-dark h3, .prose-dark h4, .prose-dark h5, .prose-dark h6 {
            color: #f9fafb;
            font-family: 'Space Grotesk', 'Inter', sans-serif;
            font-weight: 700;
        }
        .prose-dark h2 {
            font-size: 1.5rem;
            margin-top: 2.5rem;
            margin-bottom: 1rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }
        .prose-dark h3 {
            font-size: 1.2rem;
            margin-top: 2rem;
            margin-bottom: 0.75rem;
            color: #e5e7eb;
        }
        .prose-dark p {
            color: #9ca3af;
            line-height: 1.8;
            margin-bottom: 1.25rem;
        }
        .prose-dark ul, .prose-dark ol {
            color: #9ca3af;
            padding-left: 1.5rem;
            margin-bottom: 1.25rem;
        }
        .prose-dark li {
            margin-bottom: 0.5rem;
            line-height: 1.7;
        }
        .prose-dark strong {
            color: #e5e7eb;
            font-weight: 600;
        }
        .prose-dark a {
            color: #818cf8;
            text-decoration: underline;
            text-underline-offset: 2px;
        }
        .prose-dark a:hover {
            color: #a5b4fc;
        }
        .prose-dark em {
            color: #6b7280;
        }
        .prose-dark code {
            background: rgba(255, 255, 255, 0.05);
            padding: 0.2em 0.4em;
            border-radius: 0.25rem;
            font-size: 0.875em;
            color: #c4b5fd;
        }
    </style>
</head>
<body x-data="{ mobileMenuOpen: false }" class="bg-dark-950 text-white antialiased font-sans">

    @include('partials.navbar')

    <!-- Page Header -->
    <section class="relative pt-32 pb-16 overflow-hidden">
        <div class="absolute inset-0 bg-gradient-to-b from-accent-purple/[0.03] to-transparent pointer-events-none"></div>
        <div class="absolute top-20 left-1/4 w-[600px] h-[600px] bg-accent-purple/[0.04] rounded-full blur-[120px] pointer-events-none"></div>

        <div class="relative max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full border border-accent-purple/20 bg-accent-purple/[0.05] mb-6">
                <i class="fas fa-shield-halved text-accent-purple text-xs"></i>
                <span class="text-xs font-semibold tracking-wider uppercase text-accent-purple">Legal</span>
            </div>
            <h1 class="text-4xl sm:text-5xl font-bold text-white font-display mb-4">{{ $page->title }}</h1>
            <p class="text-gray-400 text-lg">Last updated: {{ $page->updated_at->format('F Y') }}</p>
        </div>
    </section>

    <!-- Page Content -->
    <section class="relative pb-24">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white/[0.02] backdrop-blur-sm border border-white/[0.06] rounded-2xl p-8 sm:p-12">
                <div class="prose-dark max-w-none">
                    {!! $page->content !!}
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark-900 border-t border-white/[0.06] py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row items-center justify-between gap-6">
                <div class="flex items-center space-x-3">
                    <img src="{{ asset($siteLogo ?? '/logowhite.png') }}" alt="Bridgenetic" class="h-8">
                </div>
                <div class="flex items-center space-x-6 text-sm text-gray-400">
                    <a href="{{ url('/terms-of-service') }}" class="hover:text-white transition">Terms of Service</a>
                    <a href="{{ url('/privacy-policy') }}" class="hover:text-white transition">Privacy Policy</a>
                    <a href="{{ url('/') }}" class="hover:text-white transition">Home</a>
                </div>
                <p class="text-sm text-gray-500">&copy; {{ date('Y') }} Bridgenetic. All rights reserved.</p>
            </div>
        </div>
    </footer>

</body>
</html>
