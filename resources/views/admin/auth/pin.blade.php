<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <title>Access Verification</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                    },
                },
            },
        }
    </script>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        body {
            background: linear-gradient(135deg, #0f0c29 0%, #1a1145 30%, #302b63 60%, #24243e 100%);
        }
        .pin-dot {
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .pin-dot.filled {
            background: #818cf8;
            box-shadow: 0 0 12px rgba(129, 140, 248, 0.5);
            transform: scale(1.1);
        }
        .key-btn {
            transition: all 0.15s ease;
        }
        .key-btn:active {
            transform: scale(0.92);
            background: rgba(99, 102, 241, 0.3);
        }
        .shake {
            animation: shake 0.5s cubic-bezier(0.36, 0.07, 0.19, 0.97) both;
        }
        @keyframes shake {
            10%, 90% { transform: translateX(-2px); }
            20%, 80% { transform: translateX(4px); }
            30%, 50%, 70% { transform: translateX(-6px); }
            40%, 60% { transform: translateX(6px); }
        }
        .fade-in {
            animation: fadeIn 0.3s ease-in;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body class="h-full font-sans antialiased flex items-center justify-center p-4">
    <div x-data="pinPad()" class="w-full max-w-sm fade-in">
        <!-- Card -->
        <div class="bg-white/[0.05] backdrop-blur-xl border border-white/[0.1] rounded-3xl p-8 shadow-2xl">
            <!-- Lock Icon -->
            <div class="flex justify-center mb-6">
                <div class="w-16 h-16 bg-gradient-to-br from-indigo-500/20 to-purple-500/20 rounded-2xl flex items-center justify-center border border-indigo-400/20">
                    <svg class="w-8 h-8 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                    </svg>
                </div>
            </div>

            <!-- Title -->
            <h1 class="text-center text-white/90 text-lg font-semibold mb-2">Enter Access Code</h1>
            <p class="text-center text-white/40 text-sm mb-8">Please enter your 6-digit security code</p>

            <!-- Error Message -->
            <div x-show="errorMessage" x-transition class="mb-4 text-center">
                <p class="text-red-400 text-sm font-medium" x-text="errorMessage"></p>
            </div>

            <!-- Lockout Message -->
            <div x-show="isLocked" x-transition class="mb-4 text-center">
                <div class="bg-red-500/10 border border-red-500/20 rounded-xl p-4">
                    <p class="text-red-400 text-sm font-medium" x-text="lockMessage"></p>
                    <p class="text-red-400/60 text-xs mt-1" x-show="lockCountdown > 0">
                        Try again in <span x-text="formatCountdown()"></span>
                    </p>
                </div>
            </div>

            <!-- PIN Dots -->
            <div class="flex justify-center gap-3 mb-8" :class="{ 'shake': shaking }">
                <template x-for="i in 6" :key="i">
                    <div class="w-4 h-4 rounded-full border-2 pin-dot"
                         :class="pin.length >= i ? 'filled border-indigo-400' : 'border-white/20 bg-transparent'">
                    </div>
                </template>
            </div>

            <!-- Numeric Keyboard -->
            <div class="grid grid-cols-3 gap-3" :class="{ 'pointer-events-none opacity-40': isLocked || isSubmitting }">
                <!-- Row 1: 1, 2, 3 -->
                <template x-for="num in ['1','2','3','4','5','6','7','8','9']" :key="num">
                    <button @click="addDigit(num)" type="button"
                            class="key-btn h-16 rounded-2xl bg-white/[0.06] hover:bg-white/[0.12] border border-white/[0.08] text-white text-xl font-medium flex items-center justify-center cursor-pointer select-none">
                        <span x-text="num"></span>
                    </button>
                </template>

                <!-- Row 4: Clear, 0, Backspace -->
                <button @click="clearPin()" type="button"
                        class="key-btn h-16 rounded-2xl bg-white/[0.03] hover:bg-white/[0.08] border border-white/[0.06] text-white/60 text-sm font-medium flex items-center justify-center cursor-pointer select-none">
                    Clear
                </button>
                <button @click="addDigit('0')" type="button"
                        class="key-btn h-16 rounded-2xl bg-white/[0.06] hover:bg-white/[0.12] border border-white/[0.08] text-white text-xl font-medium flex items-center justify-center cursor-pointer select-none">
                    0
                </button>
                <button @click="removeDigit()" type="button"
                        class="key-btn h-16 rounded-2xl bg-white/[0.03] hover:bg-white/[0.08] border border-white/[0.06] text-white/60 text-lg flex items-center justify-center cursor-pointer select-none">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9.75L14.25 12m0 0l2.25 2.25M14.25 12l2.25-2.25M14.25 12L12 14.25m-2.58 4.92l-6.375-6.375a1.125 1.125 0 010-1.59L9.42 4.83c.211-.211.498-.33.796-.33H19.5a2.25 2.25 0 012.25 2.25v10.5a2.25 2.25 0 01-2.25 2.25h-9.284c-.298 0-.585-.119-.796-.33z" />
                    </svg>
                </button>
            </div>

            <!-- Loading indicator -->
            <div x-show="isSubmitting" x-transition class="mt-6 flex justify-center">
                <div class="flex items-center gap-2 text-indigo-400 text-sm">
                    <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span>Verifying...</span>
                </div>
            </div>
        </div>

        <!-- Subtle footer -->
        <p class="text-center text-white/20 text-xs mt-6">Secure access verification</p>
    </div>

    <script>
        function pinPad() {
            return {
                pin: '',
                errorMessage: '',
                isLocked: false,
                lockMessage: '',
                lockCountdown: 0,
                shaking: false,
                isSubmitting: false,
                lockInterval: null,

                addDigit(digit) {
                    if (this.pin.length >= 6 || this.isLocked || this.isSubmitting) return;
                    this.errorMessage = '';
                    this.pin += digit;

                    // Auto-submit when 6 digits entered
                    if (this.pin.length === 6) {
                        this.submitPin();
                    }
                },

                removeDigit() {
                    if (this.isSubmitting) return;
                    this.pin = this.pin.slice(0, -1);
                    this.errorMessage = '';
                },

                clearPin() {
                    if (this.isSubmitting) return;
                    this.pin = '';
                    this.errorMessage = '';
                },

                async submitPin() {
                    this.isSubmitting = true;
                    this.errorMessage = '';

                    try {
                        const response = await fetch('{{ route("admin.verify-pin") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({ pin: this.pin }),
                        });

                        const data = await response.json();

                        if (data.success) {
                            // Redirect to login form
                            window.location.href = data.redirect;
                        } else if (data.locked) {
                            this.isLocked = true;
                            this.lockMessage = data.message;
                            this.lockCountdown = data.seconds || 300;
                            this.startCountdown();
                            this.triggerShake();
                            this.pin = '';
                        } else {
                            this.errorMessage = data.message;
                            this.triggerShake();
                            this.pin = '';
                        }
                    } catch (error) {
                        this.errorMessage = 'An error occurred. Please try again.';
                        this.pin = '';
                    }

                    this.isSubmitting = false;
                },

                triggerShake() {
                    this.shaking = true;
                    setTimeout(() => { this.shaking = false; }, 500);
                },

                startCountdown() {
                    if (this.lockInterval) clearInterval(this.lockInterval);
                    this.lockInterval = setInterval(() => {
                        this.lockCountdown--;
                        if (this.lockCountdown <= 0) {
                            clearInterval(this.lockInterval);
                            this.isLocked = false;
                            this.lockMessage = '';
                        }
                    }, 1000);
                },

                formatCountdown() {
                    const minutes = Math.floor(this.lockCountdown / 60);
                    const seconds = this.lockCountdown % 60;
                    return `${minutes}:${seconds.toString().padStart(2, '0')}`;
                },
            }
        }
    </script>
</body>
</html>
