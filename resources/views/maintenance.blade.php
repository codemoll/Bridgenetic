<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maintenance - {{ $siteName }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] },
                    colors: { dark: { 950: '#050816', 900: '#0B1020', 800: '#0f172a' } },
                },
            },
        }
    </script>
    <style>
        .pulse-slow { animation: pulse-slow 3s ease-in-out infinite; }
        @keyframes pulse-slow { 0%, 100% { opacity: 1; } 50% { opacity: 0.7; } }
        .float { animation: float 4s ease-in-out infinite; }
        @keyframes float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-10px); } }
    </style>
</head>
<body class="h-full bg-dark-950 font-sans antialiased flex items-center justify-center">
    {{-- Background effects --}}
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
        <div class="absolute top-1/4 left-1/4 w-[500px] h-[500px] bg-indigo-600/[0.05] rounded-full blur-[120px]"></div>
        <div class="absolute bottom-1/4 right-1/4 w-[400px] h-[400px] bg-purple-600/[0.04] rounded-full blur-[100px]"></div>
    </div>

    <div class="relative text-center px-6 max-w-lg mx-auto">
        {{-- Icon --}}
        <div class="float mb-8">
            <div class="w-24 h-24 mx-auto bg-indigo-500/10 rounded-3xl flex items-center justify-center border border-indigo-500/20">
                <svg class="w-12 h-12 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </div>
        </div>

        {{-- Brand --}}
        @if(isset($siteLogo) && $siteLogo)
            <img src="{{ $siteLogo }}" alt="{{ $siteName }}" class="h-10 max-w-[180px] mx-auto mb-6 object-contain">
        @else
            <h1 class="text-2xl font-bold text-white mb-3">{{ $siteName }}</h1>
        @endif

        {{-- Status --}}
        <div class="inline-flex items-center gap-2 px-4 py-2 bg-amber-500/10 border border-amber-500/20 rounded-full mb-6">
            <span class="w-2 h-2 bg-amber-400 rounded-full pulse-slow"></span>
            <span class="text-sm font-medium text-amber-300">Scheduled Maintenance</span>
        </div>

        {{-- Message --}}
        <h2 class="text-xl font-semibold text-gray-200 mb-4">We'll be back shortly</h2>
        <p class="text-gray-400 text-sm leading-relaxed mb-8">{{ $message }}</p>

        {{-- Info card --}}
        <div class="bg-white/[0.03] backdrop-blur-sm border border-white/[0.08] rounded-2xl p-6 text-left mb-8">
            <div class="space-y-4">
                <div class="flex items-start gap-3">
                    <div class="w-8 h-8 bg-blue-500/10 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                        <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-200">Expected Duration</p>
                        <p class="text-xs text-gray-500 mt-0.5">We aim to complete maintenance as quickly as possible</p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <div class="w-8 h-8 bg-green-500/10 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                        <svg class="w-4 h-4 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-200">Your Data is Safe</p>
                        <p class="text-xs text-gray-500 mt-0.5">All transactions and data are secure during maintenance</p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <div class="w-8 h-8 bg-purple-500/10 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                        <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-200">API Status</p>
                        <p class="text-xs text-gray-500 mt-0.5">API endpoints may be temporarily unavailable</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Footer --}}
        <p class="text-xs text-gray-600">
            &copy; {{ date('Y') }} {{ $siteName }}. All rights reserved.
        </p>
    </div>
</body>
</html>
