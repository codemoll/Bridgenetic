<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="shortcut icon" type="image/svg+xml" href="/favicon.svg">
    <title>{{ $title ?? 'Bridgenetic - Modern Payment Infrastructure' }}</title>
    <meta name="description" content="{{ $description ?? '' }}">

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

    <!-- Font Awesome 6.x via CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    @stack('styles')
</head>
<body class="bg-dark-950 text-white antialiased font-sans" x-data="{ mobileMenuOpen: false }">
    @include('partials.navbar')

    <main class="pt-[72px]">
        @yield('content')
    </main>

    @include('partials.footer')

    @stack('scripts')
</body>
</html>
