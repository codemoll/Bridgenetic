@extends('layouts.auth')
@section('title', 'Forgot Password')

@section('left-panel-content')
<div class="w-full max-w-sm space-y-4">
    <div class="text-center mb-6">
        <h2 class="text-2xl font-bold text-white font-display">Account Recovery</h2>
        <p class="text-white/50 text-sm mt-2">We'll help you get back into your account securely</p>
    </div>
    <div class="flex items-center gap-4 p-4 bg-white/[0.05] backdrop-blur-sm rounded-xl border border-white/[0.08]">
        <div class="w-10 h-10 bg-indigo-500/20 rounded-lg flex items-center justify-center flex-shrink-0">
            <i class="fas fa-envelope text-indigo-300"></i>
        </div>
        <div>
            <h4 class="text-sm font-semibold text-white">Step 1: Enter Email</h4>
            <p class="text-xs text-white/50">Provide your registered business email</p>
        </div>
    </div>
    <div class="flex items-center gap-4 p-4 bg-white/[0.05] backdrop-blur-sm rounded-xl border border-white/[0.08]">
        <div class="w-10 h-10 bg-green-500/20 rounded-lg flex items-center justify-center flex-shrink-0">
            <i class="fas fa-paper-plane text-green-300"></i>
        </div>
        <div>
            <h4 class="text-sm font-semibold text-white">Step 2: Check Inbox</h4>
            <p class="text-xs text-white/50">Click the secure reset link we send you</p>
        </div>
    </div>
    <div class="flex items-center gap-4 p-4 bg-white/[0.05] backdrop-blur-sm rounded-xl border border-white/[0.08]">
        <div class="w-10 h-10 bg-amber-500/20 rounded-lg flex items-center justify-center flex-shrink-0">
            <i class="fas fa-key text-amber-300"></i>
        </div>
        <div>
            <h4 class="text-sm font-semibold text-white">Step 3: New Password</h4>
            <p class="text-xs text-white/50">Create a strong new password</p>
        </div>
    </div>
</div>
@endsection

@section('content')
<div>
    {{-- Success state: email sent --}}
    @if(session('success') === 'sent')
        <div class="text-center">
            <div class="w-20 h-20 mx-auto mb-6 bg-green-500/10 rounded-full flex items-center justify-center">
                <i class="fas fa-envelope-circle-check text-3xl text-green-400"></i>
            </div>
            <h2 class="text-2xl font-bold text-white font-display mb-2">Check your email</h2>
            <p class="text-gray-400 text-sm mb-6 leading-relaxed">
                If an account exists with that email address, we've sent a password reset link. Please check your inbox and spam folder.
            </p>

            <div class="p-4 rounded-xl bg-indigo-500/[0.08] border border-indigo-500/20 mb-6">
                <div class="flex items-start gap-3">
                    <i class="fas fa-info-circle text-indigo-400 mt-0.5"></i>
                    <div class="text-left">
                        <p class="text-xs text-indigo-300 font-medium mb-1">Didn't receive the email?</p>
                        <ul class="text-xs text-indigo-300/70 space-y-1">
                            <li>• Check your spam/junk folder</li>
                            <li>• Make sure you entered the correct email</li>
                            <li>• The link expires in 60 minutes</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="space-y-3">
                <a href="{{ route('password.request') }}"
                   class="w-full py-3.5 border border-white/10 text-white font-medium rounded-xl hover:bg-white/[0.03] hover:border-white/20 transition-all duration-300 flex items-center justify-center gap-2">
                    <i class="fas fa-redo text-sm text-accent-purple"></i>
                    <span>Try a different email</span>
                </a>
                <a href="{{ route('login') }}"
                   class="w-full py-3.5 bg-gradient-to-r from-accent-purple to-indigo-500 text-white font-semibold rounded-xl hover:shadow-lg hover:shadow-accent-purple/25 transition-all duration-300 flex items-center justify-center gap-2">
                    <i class="fas fa-arrow-left text-sm"></i>
                    <span>Back to Sign In</span>
                </a>
            </div>
        </div>
    @else
        {{-- Request form --}}
        <div class="mb-8">
            <div class="w-16 h-16 mb-5 bg-accent-purple/10 rounded-2xl flex items-center justify-center">
                <i class="fas fa-lock-open text-2xl text-accent-purple"></i>
            </div>
            <h2 class="text-2xl font-bold text-white font-display">Forgot your password?</h2>
            <p class="text-gray-400 text-sm mt-2 leading-relaxed">No worries. Enter the email address associated with your merchant account and we'll send you a secure link to reset your password.</p>
        </div>

        @if($errors->any())
            <div class="mb-5 bg-red-500/10 border border-red-500/20 text-red-400 rounded-xl p-4 text-sm flex items-center gap-2">
                <i class="fas fa-exclamation-circle"></i>
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
            @csrf

            <div>
                <label for="business_email" class="block text-sm font-medium text-gray-300 mb-1.5">Business Email</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <i class="fas fa-envelope text-gray-500 text-sm"></i>
                    </div>
                    <input type="email" name="business_email" id="business_email" value="{{ old('business_email') }}" required autofocus
                           placeholder="you@yourcompany.com"
                           class="w-full bg-dark-800/80 border border-white/10 text-white placeholder-gray-500 rounded-xl pl-11 pr-4 py-3.5 focus:ring-2 focus:ring-accent-purple/50 focus:border-accent-purple/50 outline-none transition hover:border-white/20">
                </div>
            </div>

            <button type="submit"
                    class="w-full py-3.5 bg-gradient-to-r from-accent-purple to-indigo-500 text-white font-semibold rounded-xl hover:shadow-lg hover:shadow-accent-purple/25 hover:from-indigo-500 hover:to-accent-purple transition-all duration-300 flex items-center justify-center gap-2">
                <i class="fas fa-paper-plane text-sm"></i>
                <span>Send Reset Link</span>
            </button>
        </form>

        {{-- Back to login --}}
        <div class="relative my-7">
            <div class="absolute inset-0 flex items-center">
                <div class="w-full border-t border-white/[0.08]"></div>
            </div>
            <div class="relative flex justify-center text-xs">
                <span class="px-3 bg-dark-950 text-gray-500">Remember your password?</span>
            </div>
        </div>

        <a href="{{ route('login') }}"
           class="w-full py-3.5 border border-white/10 text-white font-medium rounded-xl hover:bg-white/[0.03] hover:border-white/20 transition-all duration-300 flex items-center justify-center gap-2">
            <i class="fas fa-arrow-left text-sm text-accent-purple"></i>
            <span>Back to Sign In</span>
        </a>
    @endif

    {{-- Security note --}}
    <div class="mt-8 pt-6 border-t border-white/[0.05]">
        <div class="flex items-center justify-center gap-2 text-gray-500 text-xs">
            <i class="fas fa-shield-halved text-green-500/70"></i>
            <span>Reset links are encrypted and expire after 60 minutes</span>
        </div>
    </div>
</div>
@endsection
