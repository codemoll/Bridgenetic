@extends('layouts.auth')
@section('title', 'Verify Your Email')

@section('left-panel-content')
<div class="space-y-8">
    <div>
        <h2 class="text-3xl font-bold text-white font-display mb-3">Almost There!</h2>
        <p class="text-gray-400 text-lg leading-relaxed">Verify your email to unlock full access to your merchant dashboard and start accepting payments.</p>
    </div>

    <div class="space-y-4">
        <div class="flex items-start gap-4">
            <div class="w-10 h-10 bg-green-500/20 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                <i class="fas fa-check text-green-400"></i>
            </div>
            <div>
                <p class="text-white font-medium">Account Created</p>
                <p class="text-gray-400 text-sm mt-0.5">Your merchant account has been set up successfully.</p>
            </div>
        </div>
        <div class="flex items-start gap-4">
            <div class="w-10 h-10 bg-accent-purple/20 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5 animate-pulse">
                <i class="fas fa-envelope text-accent-purple"></i>
            </div>
            <div>
                <p class="text-white font-medium">Email Verification</p>
                <p class="text-gray-400 text-sm mt-0.5">Confirm your email address to proceed.</p>
            </div>
        </div>
        <div class="flex items-start gap-4 opacity-40">
            <div class="w-10 h-10 bg-white/5 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                <i class="fas fa-id-card text-gray-500"></i>
            </div>
            <div>
                <p class="text-gray-400 font-medium">KYC Verification</p>
                <p class="text-gray-500 text-sm mt-0.5">Submit your business documents for review.</p>
            </div>
        </div>
        <div class="flex items-start gap-4 opacity-40">
            <div class="w-10 h-10 bg-white/5 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                <i class="fas fa-rocket text-gray-500"></i>
            </div>
            <div>
                <p class="text-gray-400 font-medium">Start Accepting Payments</p>
                <p class="text-gray-500 text-sm mt-0.5">Go live with virtual accounts and APIs.</p>
            </div>
        </div>
    </div>
</div>
@endsection

@section('content')
<div class="w-full max-w-md">
    <!-- Card -->
    <div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl p-8">
        <!-- Icon -->
        <div class="flex items-center justify-center w-16 h-16 mx-auto mb-6 rounded-2xl bg-gradient-to-br from-accent-purple/20 to-accent-blue/20 border border-accent-purple/20">
            <i class="fas fa-envelope-open-text text-accent-purple text-2xl"></i>
        </div>

        <!-- Title -->
        <h1 class="text-2xl font-bold text-white font-display text-center mb-2">Check Your Inbox</h1>
        <p class="text-gray-400 text-sm text-center mb-6">We've sent a verification link to</p>

        <!-- Email Display -->
        <div class="bg-white/[0.02] border border-white/[0.06] rounded-xl px-4 py-3 mb-6 text-center">
            <p class="text-white font-medium text-sm font-mono">{{ $merchant->business_email }}</p>
        </div>

        <!-- Instructions -->
        <div class="space-y-3 mb-6">
            <div class="flex items-start gap-3">
                <div class="w-6 h-6 bg-accent-purple/10 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                    <span class="text-accent-purple text-xs font-bold">1</span>
                </div>
                <p class="text-gray-400 text-sm">Open the email from Bridgenetic in your inbox</p>
            </div>
            <div class="flex items-start gap-3">
                <div class="w-6 h-6 bg-accent-purple/10 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                    <span class="text-accent-purple text-xs font-bold">2</span>
                </div>
                <p class="text-gray-400 text-sm">Click the "Verify Email Address" button</p>
            </div>
            <div class="flex items-start gap-3">
                <div class="w-6 h-6 bg-accent-purple/10 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                    <span class="text-accent-purple text-xs font-bold">3</span>
                </div>
                <p class="text-gray-400 text-sm">You'll be redirected to complete your setup</p>
            </div>
        </div>

        <!-- Success Message -->
        @if(session('success'))
            <div class="flex items-center gap-2 p-3 rounded-xl bg-green-500/10 border border-green-500/20 mb-5">
                <i class="fas fa-check-circle text-green-400 text-sm"></i>
                <p class="text-sm text-green-400">{{ session('success') }}</p>
            </div>
        @endif

        <!-- Error Message -->
        @if(session('error'))
            <div class="flex items-center gap-2 p-3 rounded-xl bg-red-500/10 border border-red-500/20 mb-5">
                <i class="fas fa-exclamation-circle text-red-400 text-sm"></i>
                <p class="text-sm text-red-400">{{ session('error') }}</p>
            </div>
        @endif

        <!-- Resend Button -->
        <form method="POST" action="{{ route('merchant.email.verify.resend') }}" class="mb-4">
            @csrf
            <button type="submit" class="w-full inline-flex items-center justify-center px-6 py-3.5 text-sm font-semibold text-white bg-gradient-to-r from-accent-purple to-accent-blue rounded-xl hover:opacity-90 transition min-h-[48px] shadow-lg shadow-accent-purple/20">
                <i class="fas fa-paper-plane mr-2"></i>
                Resend Verification Email
            </button>
        </form>

        <!-- Help Text -->
        <div class="bg-white/[0.02] border border-white/[0.04] rounded-xl p-4">
            <p class="text-xs text-gray-500 leading-relaxed">
                <i class="fas fa-info-circle text-gray-600 mr-1"></i>
                Can't find the email? Check your spam or junk folder. The email is sent from <span class="text-gray-400">noreply@bridgenetic.com</span>
            </p>
        </div>
    </div>

    <!-- Bottom Actions -->
    <div class="flex items-center justify-between mt-6 px-2">
        <a href="mailto:support@bridgenetic.com" class="text-sm text-gray-500 hover:text-gray-300 transition">
            <i class="fas fa-headset mr-1"></i> Need help?
        </a>
        <form method="POST" action="{{ route('merchant.logout') }}">
            @csrf
            <button type="submit" class="text-sm text-gray-500 hover:text-gray-300 transition">
                Sign out <i class="fas fa-sign-out-alt ml-1"></i>
            </button>
        </form>
    </div>
</div>
@endsection
