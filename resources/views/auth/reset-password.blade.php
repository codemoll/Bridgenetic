@extends('layouts.auth')
@section('title', 'Reset Password')

@section('left-panel-content')
<div class="w-full max-w-sm space-y-4">
    <div class="text-center mb-6">
        <h2 class="text-2xl font-bold text-white font-display">Almost There!</h2>
        <p class="text-white/50 text-sm mt-2">Create a strong new password for your account</p>
    </div>

    {{-- Password tips --}}
    <div class="p-5 bg-white/[0.05] backdrop-blur-sm rounded-xl border border-white/[0.08]">
        <h4 class="text-sm font-semibold text-white mb-3 flex items-center gap-2">
            <i class="fas fa-lightbulb text-amber-400"></i>
            Password Tips
        </h4>
        <ul class="space-y-2.5">
            <li class="flex items-start gap-2.5 text-xs text-white/60">
                <i class="fas fa-check-circle text-green-400 mt-0.5 flex-shrink-0"></i>
                <span>Use at least 8 characters</span>
            </li>
            <li class="flex items-start gap-2.5 text-xs text-white/60">
                <i class="fas fa-check-circle text-green-400 mt-0.5 flex-shrink-0"></i>
                <span>Mix uppercase and lowercase letters</span>
            </li>
            <li class="flex items-start gap-2.5 text-xs text-white/60">
                <i class="fas fa-check-circle text-green-400 mt-0.5 flex-shrink-0"></i>
                <span>Include at least one number</span>
            </li>
            <li class="flex items-start gap-2.5 text-xs text-white/60">
                <i class="fas fa-check-circle text-green-400 mt-0.5 flex-shrink-0"></i>
                <span>Avoid using personal information</span>
            </li>
            <li class="flex items-start gap-2.5 text-xs text-white/60">
                <i class="fas fa-check-circle text-green-400 mt-0.5 flex-shrink-0"></i>
                <span>Don't reuse passwords from other sites</span>
            </li>
        </ul>
    </div>

    <div class="flex items-center gap-4 p-4 bg-white/[0.05] backdrop-blur-sm rounded-xl border border-white/[0.08]">
        <div class="w-10 h-10 bg-green-500/20 rounded-lg flex items-center justify-center flex-shrink-0">
            <i class="fas fa-shield-halved text-green-300"></i>
        </div>
        <div>
            <h4 class="text-sm font-semibold text-white">Secure Reset</h4>
            <p class="text-xs text-white/50">Your new password is encrypted end-to-end</p>
        </div>
    </div>
</div>
@endsection

@section('content')
<div x-data="{ showPassword: false, showConfirmPassword: false, password: '', strength: 0, checkStrength() { let s = 0; if (this.password.length >= 8) s++; if (/[A-Z]/.test(this.password)) s++; if (/[a-z]/.test(this.password)) s++; if (/[0-9]/.test(this.password)) s++; if (/[^A-Za-z0-9]/.test(this.password)) s++; this.strength = s; } }">
    <div class="mb-8">
        <div class="w-16 h-16 mb-5 bg-green-500/10 rounded-2xl flex items-center justify-center">
            <i class="fas fa-key text-2xl text-green-400"></i>
        </div>
        <h2 class="text-2xl font-bold text-white font-display">Set new password</h2>
        <p class="text-gray-400 text-sm mt-2">Choose a strong password that you haven't used before.</p>
    </div>

    @if($errors->any())
        <div class="mb-5 bg-red-500/10 border border-red-500/20 text-red-400 rounded-xl p-4 text-sm">
            <div class="flex items-center gap-2 mb-1">
                <i class="fas fa-exclamation-circle"></i>
                <span class="font-medium">Unable to reset password</span>
            </div>
            <ul class="list-disc list-inside text-xs space-y-0.5 ml-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        {{-- Email (pre-filled, read-only) --}}
        <div>
            <label for="business_email" class="block text-sm font-medium text-gray-300 mb-1.5">Business Email</label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                    <i class="fas fa-envelope text-gray-500 text-sm"></i>
                </div>
                <input type="email" name="business_email" id="business_email" value="{{ old('business_email', $email) }}" required readonly
                       class="w-full bg-dark-800/50 border border-white/[0.06] text-gray-400 rounded-xl pl-11 pr-4 py-3.5 outline-none cursor-not-allowed">
                <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                    <i class="fas fa-lock text-gray-600 text-xs"></i>
                </div>
            </div>
        </div>

        {{-- New Password --}}
        <div>
            <label for="password" class="block text-sm font-medium text-gray-300 mb-1.5">New Password</label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                    <i class="fas fa-lock text-gray-500 text-sm"></i>
                </div>
                <input :type="showPassword ? 'text' : 'password'" name="password" id="password" required autofocus
                       x-model="password" @input="checkStrength()"
                       placeholder="Enter new password"
                       class="w-full bg-dark-800/80 border border-white/10 text-white placeholder-gray-500 rounded-xl pl-11 pr-12 py-3.5 focus:ring-2 focus:ring-accent-purple/50 focus:border-accent-purple/50 outline-none transition hover:border-white/20">
                <button type="button" @click="showPassword = !showPassword"
                        class="absolute inset-y-0 right-0 pr-4 flex items-center text-gray-500 hover:text-gray-300 transition">
                    <i :class="showPassword ? 'fas fa-eye-slash' : 'fas fa-eye'" class="text-sm"></i>
                </button>
            </div>

            {{-- Password strength meter --}}
            <div class="mt-2.5" x-show="password.length > 0" x-transition>
                <div class="flex gap-1 mb-1.5">
                    <div class="h-1.5 flex-1 rounded-full transition-all duration-300"
                         :class="strength >= 1 ? (strength <= 2 ? 'bg-red-500' : strength <= 3 ? 'bg-amber-500' : 'bg-green-500') : 'bg-white/10'"></div>
                    <div class="h-1.5 flex-1 rounded-full transition-all duration-300"
                         :class="strength >= 2 ? (strength <= 2 ? 'bg-red-500' : strength <= 3 ? 'bg-amber-500' : 'bg-green-500') : 'bg-white/10'"></div>
                    <div class="h-1.5 flex-1 rounded-full transition-all duration-300"
                         :class="strength >= 3 ? (strength <= 3 ? 'bg-amber-500' : 'bg-green-500') : 'bg-white/10'"></div>
                    <div class="h-1.5 flex-1 rounded-full transition-all duration-300"
                         :class="strength >= 4 ? 'bg-green-500' : 'bg-white/10'"></div>
                    <div class="h-1.5 flex-1 rounded-full transition-all duration-300"
                         :class="strength >= 5 ? 'bg-green-500' : 'bg-white/10'"></div>
                </div>
                <p class="text-xs transition-colors"
                   :class="strength <= 2 ? 'text-red-400' : strength <= 3 ? 'text-amber-400' : 'text-green-400'"
                   x-text="strength <= 1 ? 'Very weak' : strength <= 2 ? 'Weak' : strength <= 3 ? 'Fair' : strength <= 4 ? 'Strong' : 'Very strong'"></p>
            </div>
        </div>

        {{-- Confirm Password --}}
        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-gray-300 mb-1.5">Confirm New Password</label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                    <i class="fas fa-lock text-gray-500 text-sm"></i>
                </div>
                <input :type="showConfirmPassword ? 'text' : 'password'" name="password_confirmation" id="password_confirmation" required
                       placeholder="Confirm new password"
                       class="w-full bg-dark-800/80 border border-white/10 text-white placeholder-gray-500 rounded-xl pl-11 pr-12 py-3.5 focus:ring-2 focus:ring-accent-purple/50 focus:border-accent-purple/50 outline-none transition hover:border-white/20">
                <button type="button" @click="showConfirmPassword = !showConfirmPassword"
                        class="absolute inset-y-0 right-0 pr-4 flex items-center text-gray-500 hover:text-gray-300 transition">
                    <i :class="showConfirmPassword ? 'fas fa-eye-slash' : 'fas fa-eye'" class="text-sm"></i>
                </button>
            </div>
        </div>

        {{-- Submit --}}
        <button type="submit"
                class="w-full py-3.5 bg-gradient-to-r from-accent-purple to-indigo-500 text-white font-semibold rounded-xl hover:shadow-lg hover:shadow-accent-purple/25 hover:from-indigo-500 hover:to-accent-purple transition-all duration-300 flex items-center justify-center gap-2">
            <i class="fas fa-check-circle text-sm"></i>
            <span>Reset Password</span>
        </button>
    </form>

    {{-- Back to login --}}
    <div class="mt-6 text-center">
        <a href="{{ route('login') }}" class="text-sm text-gray-400 hover:text-accent-purple transition flex items-center justify-center gap-2">
            <i class="fas fa-arrow-left text-xs"></i>
            <span>Back to Sign In</span>
        </a>
    </div>

    {{-- Security note --}}
    <div class="mt-8 pt-6 border-t border-white/[0.05]">
        <div class="flex items-center justify-center gap-2 text-gray-500 text-xs">
            <i class="fas fa-clock text-amber-500/70"></i>
            <span>This reset link expires in 60 minutes</span>
        </div>
    </div>
</div>
@endsection
