@extends('layouts.auth')
@section('title', 'Login')

@section('left-panel-content')
<div class="w-full max-w-sm space-y-4">
    <div class="text-center mb-6">
        <h2 class="text-2xl font-bold text-white font-display">Payment Infrastructure</h2>
        <p class="text-white/50 text-sm mt-2">Powering businesses across Africa with seamless payment solutions</p>
    </div>
    <div class="flex items-center gap-4 p-4 bg-white/[0.05] backdrop-blur-sm rounded-xl border border-white/[0.08]">
        <div class="w-10 h-10 bg-indigo-500/20 rounded-lg flex items-center justify-center flex-shrink-0">
            <i class="fas fa-chart-line text-indigo-300"></i>
        </div>
        <div>
            <h4 class="text-sm font-semibold text-white">Real-Time Analytics</h4>
            <p class="text-xs text-white/50">Monitor transactions as they happen</p>
        </div>
    </div>
    <div class="flex items-center gap-4 p-4 bg-white/[0.05] backdrop-blur-sm rounded-xl border border-white/[0.08]">
        <div class="w-10 h-10 bg-green-500/20 rounded-lg flex items-center justify-center flex-shrink-0">
            <i class="fas fa-wallet text-green-300"></i>
        </div>
        <div>
            <h4 class="text-sm font-semibold text-white">Virtual Accounts</h4>
            <p class="text-xs text-white/50">Dedicated accounts for each customer</p>
        </div>
    </div>
    <div class="flex items-center gap-4 p-4 bg-white/[0.05] backdrop-blur-sm rounded-xl border border-white/[0.08]">
        <div class="w-10 h-10 bg-amber-500/20 rounded-lg flex items-center justify-center flex-shrink-0">
            <i class="fas fa-globe text-amber-300"></i>
        </div>
        <div>
            <h4 class="text-sm font-semibold text-white">Multi-Provider Support</h4>
            <p class="text-xs text-white/50">Automatic failover between providers</p>
        </div>
    </div>
</div>
@endsection

@section('content')
<div x-data="{ showPassword: false }">
    <div class="mb-8">
        <h2 class="text-2xl font-bold text-white font-display">Welcome back</h2>
        <p class="text-gray-400 text-sm mt-1">Sign in to your merchant dashboard</p>
    </div>

    @if(session('success'))
        <div class="mb-5 bg-green-500/10 border border-green-500/20 text-green-400 rounded-xl p-4 text-sm flex items-center gap-2">
            <i class="fas fa-check-circle"></i>
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mb-5 bg-red-500/10 border border-red-500/20 text-red-400 rounded-xl p-4 text-sm flex items-center gap-2">
            <i class="fas fa-exclamation-circle"></i>
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        {{-- Email --}}
        <div>
            <label for="business_email" class="block text-sm font-medium text-gray-300 mb-1.5">Business Email</label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                    <i class="fas fa-envelope text-gray-500 text-sm"></i>
                </div>
                <input type="email" name="business_email" id="business_email" value="{{ old('business_email') }}" required
                       placeholder="you@company.com"
                       class="w-full bg-dark-800/80 border border-white/10 text-white placeholder-gray-500 rounded-xl pl-11 pr-4 py-3.5 focus:ring-2 focus:ring-accent-purple/50 focus:border-accent-purple/50 outline-none transition hover:border-white/20">
            </div>
        </div>

        {{-- Password --}}
        <div>
            <label for="password" class="block text-sm font-medium text-gray-300 mb-1.5">Password</label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                    <i class="fas fa-lock text-gray-500 text-sm"></i>
                </div>
                <input :type="showPassword ? 'text' : 'password'" name="password" id="password" required
                       placeholder="••••••••"
                       class="w-full bg-dark-800/80 border border-white/10 text-white placeholder-gray-500 rounded-xl pl-11 pr-12 py-3.5 focus:ring-2 focus:ring-accent-purple/50 focus:border-accent-purple/50 outline-none transition hover:border-white/20">
                <button type="button" @click="showPassword = !showPassword"
                        class="absolute inset-y-0 right-0 pr-4 flex items-center text-gray-500 hover:text-gray-300 transition">
                    <i :class="showPassword ? 'fas fa-eye-slash' : 'fas fa-eye'" class="text-sm"></i>
                </button>
            </div>
        </div>

        {{-- Remember & Forgot --}}
        <div class="flex items-center justify-between">
            <label class="flex items-center cursor-pointer group">
                <input type="checkbox" name="remember"
                       class="w-4 h-4 rounded border-white/20 bg-dark-800 text-accent-purple focus:ring-accent-purple/50 focus:ring-offset-0">
                <span class="ml-2.5 text-sm text-gray-400 group-hover:text-gray-300 transition">Remember me</span>
            </label>
            <a href="{{ route('password.request') }}" class="text-sm text-accent-purple hover:text-indigo-400 font-medium transition">Forgot password?</a>
        </div>

        {{-- Submit --}}
        <button type="submit"
                class="w-full py-3.5 bg-gradient-to-r from-accent-purple to-indigo-500 text-white font-semibold rounded-xl hover:shadow-lg hover:shadow-accent-purple/25 hover:from-indigo-500 hover:to-accent-purple transition-all duration-300 flex items-center justify-center gap-2">
            <span>Sign In</span>
            <i class="fas fa-arrow-right text-sm"></i>
        </button>
    </form>

    {{-- Divider --}}
    <div class="relative my-7">
        <div class="absolute inset-0 flex items-center">
            <div class="w-full border-t border-white/[0.08]"></div>
        </div>
        <div class="relative flex justify-center text-xs">
            <span class="px-3 bg-dark-950 text-gray-500">New to {{ $siteName ?? 'Bridgenetic' }}?</span>
        </div>
    </div>

    {{-- Register link --}}
    <a href="{{ route('register') }}"
       class="w-full py-3.5 border border-white/10 text-white font-medium rounded-xl hover:bg-white/[0.03] hover:border-white/20 transition-all duration-300 flex items-center justify-center gap-2">
        <i class="fas fa-user-plus text-sm text-accent-purple"></i>
        <span>Create a merchant account</span>
    </a>

    {{-- Trust badges --}}
    <div class="mt-8 pt-6 border-t border-white/[0.05]">
        <div class="flex items-center justify-center gap-6 text-gray-500">
            <div class="flex items-center gap-1.5 text-xs">
                <i class="fas fa-shield-halved text-green-500/70"></i>
                <span>SSL Secured</span>
            </div>
            <div class="flex items-center gap-1.5 text-xs">
                <i class="fas fa-lock text-indigo-500/70"></i>
                <span>Encrypted</span>
            </div>
            <div class="flex items-center gap-1.5 text-xs">
                <i class="fas fa-certificate text-amber-500/70"></i>
                <span>PCI DSS</span>
            </div>
        </div>
    </div>
</div>
@endsection
