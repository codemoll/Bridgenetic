@extends('layouts.auth')
@section('title', 'Register')

@section('left-panel-content')
<div class="w-full max-w-sm space-y-4">
    <div class="text-center mb-6">
        <h2 class="text-2xl font-bold text-white font-display">Start Accepting Payments</h2>
        <p class="text-white/50 text-sm mt-2">Join thousands of businesses using our platform</p>
    </div>
    <div class="flex items-center gap-4 p-4 bg-white/[0.05] backdrop-blur-sm rounded-xl border border-white/[0.08]">
        <div class="w-10 h-10 bg-green-500/20 rounded-lg flex items-center justify-center flex-shrink-0">
            <i class="fas fa-rocket text-green-300"></i>
        </div>
        <div>
            <h4 class="text-sm font-semibold text-white">Quick Setup</h4>
            <p class="text-xs text-white/50">Go live in under 10 minutes</p>
        </div>
    </div>
    <div class="flex items-center gap-4 p-4 bg-white/[0.05] backdrop-blur-sm rounded-xl border border-white/[0.08]">
        <div class="w-10 h-10 bg-blue-500/20 rounded-lg flex items-center justify-center flex-shrink-0">
            <i class="fas fa-percent text-blue-300"></i>
        </div>
        <div>
            <h4 class="text-sm font-semibold text-white">Competitive Rates</h4>
            <p class="text-xs text-white/50">Low transaction fees, no hidden charges</p>
        </div>
    </div>
    <div class="flex items-center gap-4 p-4 bg-white/[0.05] backdrop-blur-sm rounded-xl border border-white/[0.08]">
        <div class="w-10 h-10 bg-purple-500/20 rounded-lg flex items-center justify-center flex-shrink-0">
            <i class="fas fa-headset text-purple-300"></i>
        </div>
        <div>
            <h4 class="text-sm font-semibold text-white">24/7 Support</h4>
            <p class="text-xs text-white/50">Dedicated team ready to help</p>
        </div>
    </div>

    {{-- Testimonial --}}
    <div class="mt-6 p-5 bg-white/[0.03] backdrop-blur-sm rounded-xl border border-white/[0.06]">
        <div class="flex items-center gap-1 mb-2">
            <i class="fas fa-star text-amber-400 text-xs"></i>
            <i class="fas fa-star text-amber-400 text-xs"></i>
            <i class="fas fa-star text-amber-400 text-xs"></i>
            <i class="fas fa-star text-amber-400 text-xs"></i>
            <i class="fas fa-star text-amber-400 text-xs"></i>
        </div>
        <p class="text-sm text-white/70 italic">"Setup was incredibly fast. We were accepting payments within hours of signing up."</p>
        <div class="mt-3 flex items-center gap-2">
            <div class="w-7 h-7 bg-indigo-500/30 rounded-full flex items-center justify-center">
                <span class="text-[10px] font-bold text-indigo-300">AO</span>
            </div>
            <div>
                <p class="text-xs font-medium text-white/80">Adebayo O.</p>
                <p class="text-[10px] text-white/40">E-Commerce Merchant</p>
            </div>
        </div>
    </div>
</div>
@endsection

@section('content')
<div x-data="{ step: 1, businessType: '{{ old('business_type', '') }}', showPassword: false, showConfirmPassword: false, emailWarning: '', checkEmail(email) { const blocked = ['gmail.com','googlemail.com','outlook.com','hotmail.com','live.com','msn.com','yahoo.com','yahoo.co.uk','ymail.com','rocketmail.com','icloud.com','me.com','mac.com','aol.com','protonmail.com','proton.me','pm.me','zohomail.com','mail.com','yandex.com','gmx.com','gmx.net','tutanota.com','mail.ru','qq.com','163.com','tempmail.com','guerrillamail.com','mailinator.com','yopmail.com']; const parts = email.toLowerCase().split('@'); if (parts.length === 2 && blocked.includes(parts[1])) { this.emailWarning = 'Please use a professional business email (e.g., you@yourcompany.com). Public emails like Gmail, Yahoo, Outlook are not accepted.'; } else { this.emailWarning = ''; } } }">
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-white font-display">Create your account</h2>
        <p class="text-gray-400 text-sm mt-1">Start accepting payments in minutes</p>
    </div>

    {{-- Step indicator --}}
    <div class="flex items-center gap-2 mb-7">
        <div class="flex items-center gap-2 flex-1">
            <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold transition-all duration-300"
                 :class="step >= 1 ? 'bg-accent-purple text-white' : 'bg-dark-800 border border-white/10 text-gray-500'">1</div>
            <span class="text-xs font-medium" :class="step >= 1 ? 'text-white' : 'text-gray-500'">Account</span>
        </div>
        <div class="flex-1 h-px" :class="step >= 2 ? 'bg-accent-purple' : 'bg-white/10'"></div>
        <div class="flex items-center gap-2 flex-1">
            <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold transition-all duration-300"
                 :class="step >= 2 ? 'bg-accent-purple text-white' : 'bg-dark-800 border border-white/10 text-gray-500'">2</div>
            <span class="text-xs font-medium" :class="step >= 2 ? 'text-white' : 'text-gray-500'">Business</span>
        </div>
        <div class="flex-1 h-px" :class="step >= 3 ? 'bg-accent-purple' : 'bg-white/10'"></div>
        <div class="flex items-center gap-2 flex-1">
            <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold transition-all duration-300"
                 :class="step >= 3 ? 'bg-accent-purple text-white' : 'bg-dark-800 border border-white/10 text-gray-500'">3</div>
            <span class="text-xs font-medium" :class="step >= 3 ? 'text-white' : 'text-gray-500'">Address</span>
        </div>
    </div>

    @if($errors->any())
        <div class="mb-5 bg-red-500/10 border border-red-500/20 text-red-400 rounded-xl p-4 text-sm">
            <div class="flex items-center gap-2 mb-1">
                <i class="fas fa-exclamation-circle"></i>
                <span class="font-medium">Please fix the following errors:</span>
            </div>
            <ul class="list-disc list-inside text-xs space-y-0.5 ml-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf

        {{-- Step 1: Account Information --}}
        <div x-show="step === 1" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-x-4" x-transition:enter-end="opacity-100 translate-x-0">
            <div class="space-y-4">
                <div>
                    <label for="business_name" class="block text-sm font-medium text-gray-300 mb-1.5">Business Name</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fas fa-building text-gray-500 text-sm"></i>
                        </div>
                        <input type="text" name="business_name" id="business_name" value="{{ old('business_name') }}" required
                               placeholder="Your business name"
                               class="w-full bg-dark-800/80 border border-white/10 text-white placeholder-gray-500 rounded-xl pl-11 pr-4 py-3.5 focus:ring-2 focus:ring-accent-purple/50 focus:border-accent-purple/50 outline-none transition hover:border-white/20">
                    </div>
                </div>

                <div>
                    <label for="business_email" class="block text-sm font-medium text-gray-300 mb-1.5">Business Email</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fas fa-envelope text-gray-500 text-sm"></i>
                        </div>
                        <input type="email" name="business_email" id="business_email" value="{{ old('business_email') }}" required
                               placeholder="you@yourcompany.com"
                               @input="checkEmail($event.target.value)"
                               @blur="checkEmail($event.target.value)"
                               :class="emailWarning ? 'border-amber-500/50 focus:ring-amber-500/50 focus:border-amber-500/50' : 'border-white/10 focus:ring-accent-purple/50 focus:border-accent-purple/50'"
                               class="w-full bg-dark-800/80 text-white placeholder-gray-500 rounded-xl pl-11 pr-4 py-3.5 outline-none transition hover:border-white/20">
                    </div>
                    {{-- Real-time warning for public emails --}}
                    <div x-show="emailWarning" x-transition x-cloak class="mt-2 p-3 rounded-lg bg-amber-500/[0.08] border border-amber-500/20">
                        <p class="text-xs text-amber-300 flex items-start gap-2">
                            <i class="fas fa-exclamation-triangle mt-0.5 flex-shrink-0"></i>
                            <span x-text="emailWarning"></span>
                        </p>
                    </div>
                    <p class="mt-1.5 text-xs text-gray-500 flex items-center gap-1" x-show="!emailWarning">
                        <i class="fas fa-briefcase text-[10px]"></i>
                        Use your company domain email (e.g., you@yourcompany.com)
                    </p>
                </div>

                <div>
                    <label for="phone" class="block text-sm font-medium text-gray-300 mb-1.5">Phone Number</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fas fa-phone text-gray-500 text-sm"></i>
                        </div>
                        <input type="text" name="phone" id="phone" value="{{ old('phone') }}" required
                               placeholder="+234 800 000 0000"
                               class="w-full bg-dark-800/80 border border-white/10 text-white placeholder-gray-500 rounded-xl pl-11 pr-4 py-3.5 focus:ring-2 focus:ring-accent-purple/50 focus:border-accent-purple/50 outline-none transition hover:border-white/20">
                    </div>
                </div>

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
                    <p class="mt-1.5 text-xs text-gray-500 flex items-center gap-1">
                        <i class="fas fa-info-circle text-[10px]"></i>
                        Min 8 chars, uppercase, lowercase, and a number
                    </p>
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-gray-300 mb-1.5">Confirm Password</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fas fa-lock text-gray-500 text-sm"></i>
                        </div>
                        <input :type="showConfirmPassword ? 'text' : 'password'" name="password_confirmation" id="password_confirmation" required
                               placeholder="••••••••"
                               class="w-full bg-dark-800/80 border border-white/10 text-white placeholder-gray-500 rounded-xl pl-11 pr-12 py-3.5 focus:ring-2 focus:ring-accent-purple/50 focus:border-accent-purple/50 outline-none transition hover:border-white/20">
                        <button type="button" @click="showConfirmPassword = !showConfirmPassword"
                                class="absolute inset-y-0 right-0 pr-4 flex items-center text-gray-500 hover:text-gray-300 transition">
                            <i :class="showConfirmPassword ? 'fas fa-eye-slash' : 'fas fa-eye'" class="text-sm"></i>
                        </button>
                    </div>
                </div>
            </div>

            <button type="button" @click="step = 2"
                    class="w-full mt-6 py-3.5 bg-gradient-to-r from-accent-purple to-indigo-500 text-white font-semibold rounded-xl hover:shadow-lg hover:shadow-accent-purple/25 transition-all duration-300 flex items-center justify-center gap-2">
                <span>Continue</span>
                <i class="fas fa-arrow-right text-sm"></i>
            </button>
        </div>

        {{-- Step 2: Business Type & Category --}}
        <div x-show="step === 2" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-x-4" x-transition:enter-end="opacity-100 translate-x-0" x-cloak>
            <div class="space-y-4">
                {{-- Business Type Selection --}}
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-3">Business Type</label>
                    <div class="space-y-3">
                        <label class="flex items-center gap-4 p-4 rounded-xl border cursor-pointer transition-all duration-200"
                               :class="businessType === 'individual' ? 'border-accent-purple/60 bg-accent-purple/[0.08] shadow-lg shadow-accent-purple/10' : 'border-white/10 hover:border-white/20 hover:bg-white/[0.02]'">
                            <input type="radio" name="business_type" value="individual" x-model="businessType"
                                   {{ old('business_type') === 'individual' ? 'checked' : '' }}
                                   class="w-4 h-4 text-accent-purple bg-dark-800 border-white/20 focus:ring-accent-purple/50">
                            <div class="flex-1">
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-user text-indigo-400 text-sm"></i>
                                    <span class="text-sm font-semibold text-white">Individual / Sole Proprietor</span>
                                </div>
                                <p class="text-xs text-gray-500 mt-0.5 ml-6">Operating without formal business registration</p>
                            </div>
                        </label>

                        <label class="flex items-center gap-4 p-4 rounded-xl border cursor-pointer transition-all duration-200"
                               :class="businessType === 'registered_business' ? 'border-accent-purple/60 bg-accent-purple/[0.08] shadow-lg shadow-accent-purple/10' : 'border-white/10 hover:border-white/20 hover:bg-white/[0.02]'">
                            <input type="radio" name="business_type" value="registered_business" x-model="businessType"
                                   {{ old('business_type') === 'registered_business' ? 'checked' : '' }}
                                   class="w-4 h-4 text-accent-purple bg-dark-800 border-white/20 focus:ring-accent-purple/50">
                            <div class="flex-1">
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-building text-blue-400 text-sm"></i>
                                    <span class="text-sm font-semibold text-white">Registered Business</span>
                                </div>
                                <p class="text-xs text-gray-500 mt-0.5 ml-6">Formally registered company with CAC</p>
                            </div>
                        </label>
                    </div>
                </div>

                {{-- KYC hints --}}
                <div x-show="businessType === 'individual'" x-transition
                     class="p-3.5 rounded-xl bg-amber-500/[0.08] border border-amber-500/20 flex items-start gap-2.5">
                    <i class="fas fa-info-circle text-amber-400 text-sm mt-0.5"></i>
                    <p class="text-xs text-amber-300/90">You'll need BVN and NIN during KYC verification after registration.</p>
                </div>

                <div x-show="businessType === 'registered_business'" x-transition
                     class="p-3.5 rounded-xl bg-blue-500/[0.08] border border-blue-500/20 flex items-start gap-2.5">
                    <i class="fas fa-info-circle text-blue-400 text-sm mt-0.5"></i>
                    <p class="text-xs text-blue-300/90">You'll need CAC certificate and director ID during KYC verification.</p>
                </div>

                {{-- Business Category --}}
                <div>
                    <label for="business_category" class="block text-sm font-medium text-gray-300 mb-1.5">Business Category</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fas fa-tag text-gray-500 text-sm"></i>
                        </div>
                        <select name="business_category" id="business_category" required
                                class="w-full bg-dark-800/80 border border-white/10 text-white rounded-xl pl-11 pr-4 py-3.5 focus:ring-2 focus:ring-accent-purple/50 focus:border-accent-purple/50 outline-none transition hover:border-white/20 appearance-none">
                            <option value="" class="text-gray-500">Select a category</option>
                            <option value="fintech" {{ old('business_category') === 'fintech' ? 'selected' : '' }}>Fintech</option>
                            <option value="e-commerce" {{ old('business_category') === 'e-commerce' ? 'selected' : '' }}>E-Commerce</option>
                            <option value="logistics" {{ old('business_category') === 'logistics' ? 'selected' : '' }}>Logistics & Delivery</option>
                            <option value="education" {{ old('business_category') === 'education' ? 'selected' : '' }}>Education</option>
                            <option value="healthcare" {{ old('business_category') === 'healthcare' ? 'selected' : '' }}>Healthcare</option>
                            <option value="entertainment" {{ old('business_category') === 'entertainment' ? 'selected' : '' }}>Entertainment & Media</option>
                            <option value="food_beverage" {{ old('business_category') === 'food_beverage' ? 'selected' : '' }}>Food & Beverage</option>
                            <option value="real_estate" {{ old('business_category') === 'real_estate' ? 'selected' : '' }}>Real Estate</option>
                            <option value="travel" {{ old('business_category') === 'travel' ? 'selected' : '' }}>Travel & Hospitality</option>
                            <option value="saas" {{ old('business_category') === 'saas' ? 'selected' : '' }}>SaaS / Software</option>
                            <option value="other" {{ old('business_category') === 'other' ? 'selected' : '' }}>Other</option>
                        </select>
                        <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                            <i class="fas fa-chevron-down text-gray-500 text-xs"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex gap-3 mt-6">
                <button type="button" @click="step = 1"
                        class="flex-1 py-3.5 border border-white/10 text-white font-medium rounded-xl hover:bg-white/[0.03] hover:border-white/20 transition-all duration-300 flex items-center justify-center gap-2">
                    <i class="fas fa-arrow-left text-sm"></i>
                    <span>Back</span>
                </button>
                <button type="button" @click="step = 3"
                        class="flex-[2] py-3.5 bg-gradient-to-r from-accent-purple to-indigo-500 text-white font-semibold rounded-xl hover:shadow-lg hover:shadow-accent-purple/25 transition-all duration-300 flex items-center justify-center gap-2">
                    <span>Continue</span>
                    <i class="fas fa-arrow-right text-sm"></i>
                </button>
            </div>
        </div>

        {{-- Step 3: Business Address --}}
        <div x-show="step === 3" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-x-4" x-transition:enter-end="opacity-100 translate-x-0" x-cloak>
            <div class="space-y-4">
                <div>
                    <label for="business_address" class="block text-sm font-medium text-gray-300 mb-1.5">Business Address</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fas fa-map-marker-alt text-gray-500 text-sm"></i>
                        </div>
                        <input type="text" name="business_address" id="business_address" value="{{ old('business_address') }}" required
                               placeholder="123 Main Street, Victoria Island"
                               class="w-full bg-dark-800/80 border border-white/10 text-white placeholder-gray-500 rounded-xl pl-11 pr-4 py-3.5 focus:ring-2 focus:ring-accent-purple/50 focus:border-accent-purple/50 outline-none transition hover:border-white/20">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="city" class="block text-sm font-medium text-gray-300 mb-1.5">City</label>
                        <input type="text" name="city" id="city" value="{{ old('city') }}" required
                               placeholder="Lagos"
                               class="w-full bg-dark-800/80 border border-white/10 text-white placeholder-gray-500 rounded-xl px-4 py-3.5 focus:ring-2 focus:ring-accent-purple/50 focus:border-accent-purple/50 outline-none transition hover:border-white/20">
                    </div>
                    <div>
                        <label for="state" class="block text-sm font-medium text-gray-300 mb-1.5">State</label>
                        <input type="text" name="state" id="state" value="{{ old('state') }}" required
                               placeholder="Lagos"
                               class="w-full bg-dark-800/80 border border-white/10 text-white placeholder-gray-500 rounded-xl px-4 py-3.5 focus:ring-2 focus:ring-accent-purple/50 focus:border-accent-purple/50 outline-none transition hover:border-white/20">
                    </div>
                </div>

                <div>
                    <label for="country" class="block text-sm font-medium text-gray-300 mb-1.5">Country</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fas fa-globe text-gray-500 text-sm"></i>
                        </div>
                        <input type="text" name="country" id="country" value="{{ old('country', 'Nigeria') }}" required
                               placeholder="Nigeria"
                               class="w-full bg-dark-800/80 border border-white/10 text-white placeholder-gray-500 rounded-xl pl-11 pr-4 py-3.5 focus:ring-2 focus:ring-accent-purple/50 focus:border-accent-purple/50 outline-none transition hover:border-white/20">
                    </div>
                </div>

                {{-- Terms --}}
                <div class="p-4 rounded-xl bg-white/[0.02] border border-white/[0.06]">
                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="checkbox" required
                               class="w-4 h-4 mt-0.5 rounded border-white/20 bg-dark-800 text-accent-purple focus:ring-accent-purple/50 focus:ring-offset-0">
                        <span class="text-xs text-gray-400 leading-relaxed">
                            By creating an account, you agree to our
                            <a href="{{ route('pages.terms') }}" target="_blank" class="text-accent-purple hover:text-indigo-400 underline">Terms of Service</a> and
                            <a href="{{ route('pages.privacy') }}" target="_blank" class="text-accent-purple hover:text-indigo-400 underline">Privacy Policy</a>.
                            You also consent to receiving important account notifications via email.
                        </span>
                    </label>
                </div>
            </div>

            <div class="flex gap-3 mt-6">
                <button type="button" @click="step = 2"
                        class="flex-1 py-3.5 border border-white/10 text-white font-medium rounded-xl hover:bg-white/[0.03] hover:border-white/20 transition-all duration-300 flex items-center justify-center gap-2">
                    <i class="fas fa-arrow-left text-sm"></i>
                    <span>Back</span>
                </button>
                <button type="submit"
                        class="flex-[2] py-3.5 bg-gradient-to-r from-accent-purple to-indigo-500 text-white font-semibold rounded-xl hover:shadow-lg hover:shadow-accent-purple/25 transition-all duration-300 flex items-center justify-center gap-2">
                    <i class="fas fa-rocket text-sm"></i>
                    <span>Create Account</span>
                </button>
            </div>
        </div>
    </form>

    {{-- Login link --}}
    <div class="relative my-7">
        <div class="absolute inset-0 flex items-center">
            <div class="w-full border-t border-white/[0.08]"></div>
        </div>
        <div class="relative flex justify-center text-xs">
            <span class="px-3 bg-dark-950 text-gray-500">Already have an account?</span>
        </div>
    </div>

    <a href="{{ route('login') }}"
       class="w-full py-3.5 border border-white/10 text-white font-medium rounded-xl hover:bg-white/[0.03] hover:border-white/20 transition-all duration-300 flex items-center justify-center gap-2">
        <i class="fas fa-sign-in-alt text-sm text-accent-purple"></i>
        <span>Sign in to your account</span>
    </a>
</div>
@endsection
