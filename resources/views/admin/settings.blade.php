@extends('layouts.admin')
@section('title', 'System Settings')

@section('content')
<div x-data="{ activeTab: '{{ request('tab', 'general') }}' }">
    {{-- Page Header --}}
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">System Settings</h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Manage your platform configuration and preferences</p>
            </div>
            <div class="hidden sm:flex items-center gap-2 text-xs text-gray-400 dark:text-gray-500">
                <i class="fas fa-clock"></i>
                <span>Last saved: {{ now()->format('M d, Y') }}</span>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-6 flex items-center gap-3 p-4 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-xl">
            <div class="w-8 h-8 bg-green-100 dark:bg-green-900/40 rounded-lg flex items-center justify-center flex-shrink-0">
                <i class="fas fa-check text-green-600 dark:text-green-400 text-sm"></i>
            </div>
            <p class="text-sm text-green-700 dark:text-green-300 font-medium">{{ session('success') }}</p>
        </div>
    @endif

    @if(session('error'))
        <div class="mb-6 flex items-center gap-3 p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-xl">
            <div class="w-8 h-8 bg-red-100 dark:bg-red-900/40 rounded-lg flex items-center justify-center flex-shrink-0">
                <i class="fas fa-times text-red-600 dark:text-red-400 text-sm"></i>
            </div>
            <p class="text-sm text-red-700 dark:text-red-300 font-medium">{{ session('error') }}</p>
        </div>
    @endif

    {{-- Sidebar + Content Layout --}}
    <div class="flex flex-col lg:flex-row gap-6">
        {{-- Sidebar Navigation --}}
        <div class="lg:w-56 flex-shrink-0">
            <nav class="flex lg:flex-col gap-1 overflow-x-auto lg:overflow-visible pb-2 lg:pb-0">
                @php
                    $tabs = [
                        'general' => ['icon' => 'fas fa-sliders-h', 'label' => 'General'],
                        'platform' => ['icon' => 'fas fa-coins', 'label' => 'Platform & Fees'],
                        'email' => ['icon' => 'fas fa-paper-plane', 'label' => 'Email / SMTP'],
                        'notifications' => ['icon' => 'fas fa-bell', 'label' => 'Notifications'],
                        'security' => ['icon' => 'fas fa-shield-alt', 'label' => 'Security'],
                        'access_security' => ['icon' => 'fas fa-lock', 'label' => 'Access Security'],
                        'api' => ['icon' => 'fas fa-plug', 'label' => 'API & Webhooks'],
                        'maintenance' => ['icon' => 'fas fa-wrench', 'label' => 'Maintenance'],
                    ];
                @endphp
                @foreach($tabs as $key => $tab)
                    <button @click="activeTab = '{{ $key }}'"
                            :class="activeTab === '{{ $key }}'
                                ? 'bg-indigo-50 dark:bg-indigo-900/20 text-indigo-700 dark:text-indigo-300 border-indigo-200 dark:border-indigo-800'
                                : 'text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-800 border-transparent'"
                            class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-medium border transition-all whitespace-nowrap">
                        <i class="{{ $tab['icon'] }} w-4 text-center"></i>
                        <span>{{ $tab['label'] }}</span>
                    </button>
                @endforeach
            </nav>
        </div>

        {{-- Content Area --}}
        <div class="flex-1 min-w-0">

            {{-- ==================== GENERAL TAB ==================== --}}
            <div x-show="activeTab === 'general'" x-cloak>
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700">
                    <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-indigo-50 dark:bg-indigo-900/30 rounded-xl flex items-center justify-center">
                                <i class="fas fa-sliders-h text-indigo-600 dark:text-indigo-400"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">General Settings</h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Platform identity and contact information</p>
                            </div>
                        </div>
                    </div>
                    <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="tab" value="general">
                        <div class="p-6 space-y-6">
                            {{-- Site Name --}}
                            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-start">
                                <div class="lg:col-span-1">
                                    <label for="site_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Site Name</label>
                                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">Displayed in header, emails, and browser tab</p>
                                </div>
                                <div class="lg:col-span-2">
                                    <input type="text" name="site_name" id="site_name" value="{{ old('site_name', $settings['general']['site_name'] ?? '') }}"
                                           class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:bg-white dark:focus:bg-gray-700 transition"
                                           placeholder="Your Platform Name">
                                    @error('site_name') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            {{-- Logo Upload --}}
                            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-start" x-data="{ preview: '{{ $settings['general']['site_logo'] ?? '' }}' }">
                                <div class="lg:col-span-1">
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Site Logo</label>
                                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">PNG, JPG, SVG. Max 2MB</p>
                                </div>
                                <div class="lg:col-span-2">
                                    <div class="flex items-center gap-4">
                                        <template x-if="preview">
                                            <div class="w-16 h-16 rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-900 flex items-center justify-center overflow-hidden p-2">
                                                <img :src="preview" class="max-h-full max-w-full object-contain">
                                            </div>
                                        </template>
                                        <div class="flex-1">
                                            <input type="file" name="logo" accept="image/*"
                                                   @change="preview = URL.createObjectURL($event.target.files[0])"
                                                   class="text-sm text-gray-500 dark:text-gray-400 file:mr-3 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-medium file:bg-indigo-50 dark:file:bg-indigo-900/30 file:text-indigo-700 dark:file:text-indigo-400 hover:file:bg-indigo-100 cursor-pointer">
                                        </div>
                                    </div>
                                    @error('logo') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            {{-- Contact Email --}}
                            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-start">
                                <div class="lg:col-span-1">
                                    <label for="contact_email" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Contact Email</label>
                                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">Used as Reply-To in emails</p>
                                </div>
                                <div class="lg:col-span-2">
                                    <input type="email" name="contact_email" id="contact_email" value="{{ old('contact_email', $settings['general']['contact_email'] ?? '') }}"
                                           class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:bg-white dark:focus:bg-gray-700 transition"
                                           placeholder="support@yourcompany.com">
                                    @error('contact_email') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            {{-- Support Phone --}}
                            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-start">
                                <div class="lg:col-span-1">
                                    <label for="support_phone" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Support Phone</label>
                                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">Customer support number</p>
                                </div>
                                <div class="lg:col-span-2">
                                    <input type="tel" name="support_phone" id="support_phone" value="{{ old('support_phone', $settings['general']['support_phone'] ?? '') }}"
                                           class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:bg-white dark:focus:bg-gray-700 transition"
                                           placeholder="+234 800 000 0000">
                                    @error('support_phone') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>
                        <div class="px-6 py-4 bg-gray-50 dark:bg-gray-800/50 border-t border-gray-100 dark:border-gray-700 rounded-b-2xl flex justify-end">
                            <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-xl transition-colors shadow-sm">
                                <i class="fas fa-save mr-2"></i>Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- ==================== PLATFORM / FEES TAB ==================== --}}
            <div x-show="activeTab === 'platform'" x-cloak>
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700">
                    <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-amber-50 dark:bg-amber-900/30 rounded-xl flex items-center justify-center">
                                <i class="fas fa-coins text-amber-600 dark:text-amber-400"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Platform & Fees</h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Provider routing, transaction fees, and withdrawal limits</p>
                            </div>
                        </div>
                    </div>
                    <form action="{{ route('admin.settings.update') }}" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="tab" value="platform">
                        <div class="p-6 space-y-8">
                            {{-- Provider Routing --}}
                            <div>
                                <h4 class="text-sm font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                                    <span class="w-1.5 h-1.5 bg-indigo-500 rounded-full"></span> Provider Routing
                                </h4>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label for="default_provider" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Default Provider</label>
                                        <select name="default_provider" id="default_provider" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                            <option value="flutterwave" {{ ($settings['platform']['default_provider'] ?? '') == 'flutterwave' ? 'selected' : '' }}>Flutterwave</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label for="fallback_provider" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Fallback Provider</label>
                                        <select name="fallback_provider" id="fallback_provider" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                            <option value="">None</option>
                                            <option value="flutterwave" {{ ($settings['platform']['fallback_provider'] ?? '') == 'flutterwave' ? 'selected' : '' }}>Flutterwave</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            {{-- Transaction Fees --}}
                            <div>
                                <h4 class="text-sm font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                                    <span class="w-1.5 h-1.5 bg-green-500 rounded-full"></span> Transaction Fees
                                </h4>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label for="platform_fee_percentage" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Platform Fee Percentage (%)</label>
                                        <input type="number" name="platform_fee_percentage" id="platform_fee_percentage" step="0.01" min="0" max="100"
                                               value="{{ old('platform_fee_percentage', $settings['platform']['platform_fee_percentage'] ?? '1.5') }}"
                                               class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                        <p class="mt-1 text-xs text-gray-400 dark:text-gray-500">Percentage of deposit amount charged as platform fee</p>
                                    </div>
                                    <div>
                                        <label for="platform_fee_flat" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Platform Flat Fee (NGN)</label>
                                        <input type="number" name="platform_fee_flat" id="platform_fee_flat" step="0.01" min="0"
                                               value="{{ old('platform_fee_flat', $settings['platform']['platform_fee_flat'] ?? '10') }}"
                                               class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                        <p class="mt-1 text-xs text-gray-400 dark:text-gray-500">Fixed amount added to each deposit fee</p>
                                    </div>
                                    <div>
                                        <label for="platform_fee_cap" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Fee Cap (NGN)</label>
                                        <input type="number" name="platform_fee_cap" id="platform_fee_cap" step="0.01" min="0"
                                               value="{{ old('platform_fee_cap', $settings['platform']['platform_fee_cap'] ?? '0') }}"
                                               class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                        <p class="mt-1 text-xs text-gray-400 dark:text-gray-500">Maximum total fee per transaction. Set to 0 for no cap.</p>
                                    </div>
                                    <div>
                                        <label for="withdrawal_fee" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Withdrawal Fee (NGN)</label>
                                        <input type="number" name="withdrawal_fee" id="withdrawal_fee" step="0.01" min="0"
                                               value="{{ old('withdrawal_fee', $settings['platform']['withdrawal_fee'] ?? '50') }}"
                                               class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                        <p class="mt-1 text-xs text-gray-400 dark:text-gray-500">Fixed fee charged per withdrawal</p>
                                    </div>
                                </div>
                            </div>

                            {{-- Provider Fees --}}
                            <div>
                                <h4 class="text-sm font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                                    <span class="w-1.5 h-1.5 bg-purple-500 rounded-full"></span> Provider Fees
                                </h4>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mb-4">Fees charged by the payment provider (Flutterwave). These are deducted from the merchant alongside platform fees.</p>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label for="provider_fee_percentage" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Provider Fee Percentage (%)</label>
                                        <input type="number" name="provider_fee_percentage" id="provider_fee_percentage" step="0.01" min="0" max="100"
                                               value="{{ old('provider_fee_percentage', $settings['platform']['provider_fee_percentage'] ?? '0') }}"
                                               class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                    </div>
                                    <div>
                                        <label for="provider_fee_fixed" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Provider Fixed Fee (NGN)</label>
                                        <input type="number" name="provider_fee_fixed" id="provider_fee_fixed" step="0.01" min="0"
                                               value="{{ old('provider_fee_fixed', $settings['platform']['provider_fee_fixed'] ?? '0') }}"
                                               class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                    </div>
                                </div>
                            </div>

                            {{-- Withdrawal Limits --}}
                            <div>
                                <h4 class="text-sm font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                                    <span class="w-1.5 h-1.5 bg-amber-500 rounded-full"></span> Withdrawal Limits
                                </h4>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div>
                                        <label for="min_withdrawal" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Minimum (NGN)</label>
                                        <input type="number" name="min_withdrawal" id="min_withdrawal" step="1" min="0"
                                               value="{{ old('min_withdrawal', $settings['platform']['min_withdrawal'] ?? '1000') }}"
                                               class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                    </div>
                                    <div>
                                        <label for="max_withdrawal" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Maximum (NGN)</label>
                                        <input type="number" name="max_withdrawal" id="max_withdrawal" step="1" min="0"
                                               value="{{ old('max_withdrawal', $settings['platform']['max_withdrawal'] ?? '10000000') }}"
                                               class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                    </div>
                                    <div>
                                        <label for="currency" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Currency</label>
                                        <select name="currency" id="currency" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                            <option value="NGN" {{ ($settings['platform']['currency'] ?? '') == 'NGN' ? 'selected' : '' }}>NGN - Nigerian Naira</option>
                                            <option value="USD" {{ ($settings['platform']['currency'] ?? '') == 'USD' ? 'selected' : '' }}>USD - US Dollar</option>
                                            <option value="GBP" {{ ($settings['platform']['currency'] ?? '') == 'GBP' ? 'selected' : '' }}>GBP - British Pound</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="px-6 py-4 bg-gray-50 dark:bg-gray-800/50 border-t border-gray-100 dark:border-gray-700 rounded-b-2xl flex justify-end">
                            <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-xl transition-colors shadow-sm">
                                <i class="fas fa-save mr-2"></i>Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- ==================== EMAIL / SMTP TAB ==================== --}}
            <div x-show="activeTab === 'email'" x-cloak>
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700">
                    <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-blue-50 dark:bg-blue-900/30 rounded-xl flex items-center justify-center">
                                <i class="fas fa-paper-plane text-blue-600 dark:text-blue-400"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Email Configuration</h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400">SMTP settings and CyberPanel API configuration</p>
                            </div>
                        </div>
                    </div>
                    <form action="{{ route('admin.settings.update') }}" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="tab" value="email">
                        <div class="p-6 space-y-8">
                            {{-- Provider Selection --}}
                            <div>
                                <h4 class="text-sm font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                                    <span class="w-1.5 h-1.5 bg-blue-500 rounded-full"></span> Email Provider Routing
                                </h4>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label for="email_provider" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Primary Provider</label>
                                        <select name="email_provider" id="email_provider" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                            <option value="smtp" {{ ($settings['email']['email_provider'] ?? 'smtp') == 'smtp' ? 'selected' : '' }}>SMTP</option>
                                            <option value="cyberpanel" {{ ($settings['email']['email_provider'] ?? '') == 'cyberpanel' ? 'selected' : '' }}>CyberPanel API</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label for="email_fallback" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Fallback Provider</label>
                                        <select name="email_fallback" id="email_fallback" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                            <option value="" {{ ($settings['email']['email_fallback'] ?? '') == '' ? 'selected' : '' }}>None</option>
                                            <option value="smtp" {{ ($settings['email']['email_fallback'] ?? '') == 'smtp' ? 'selected' : '' }}>SMTP</option>
                                            <option value="cyberpanel" {{ ($settings['email']['email_fallback'] ?? '') == 'cyberpanel' ? 'selected' : '' }}>CyberPanel API</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            {{-- SMTP Settings --}}
                            <div>
                                <h4 class="text-sm font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                                    <span class="w-1.5 h-1.5 bg-green-500 rounded-full"></span> SMTP Configuration
                                </h4>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Mailer</label>
                                        <select name="mail_mailer" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                            <option value="smtp" {{ ($settings['email']['mail_mailer'] ?? 'smtp') == 'smtp' ? 'selected' : '' }}>SMTP</option>
                                            <option value="sendmail" {{ ($settings['email']['mail_mailer'] ?? '') == 'sendmail' ? 'selected' : '' }}>Sendmail</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Encryption</label>
                                        <select name="mail_encryption" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                            <option value="tls" {{ ($settings['email']['mail_encryption'] ?? 'tls') == 'tls' ? 'selected' : '' }}>TLS</option>
                                            <option value="ssl" {{ ($settings['email']['mail_encryption'] ?? '') == 'ssl' ? 'selected' : '' }}>SSL</option>
                                            <option value="null" {{ ($settings['email']['mail_encryption'] ?? '') == 'null' ? 'selected' : '' }}>None</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">SMTP Host</label>
                                        <input type="text" name="mail_host" value="{{ old('mail_host', $settings['email']['mail_host'] ?? '') }}" placeholder="smtp.example.com"
                                               class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">SMTP Port</label>
                                        <input type="number" name="mail_port" value="{{ old('mail_port', $settings['email']['mail_port'] ?? '587') }}" placeholder="587"
                                               class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Username</label>
                                        <input type="text" name="mail_username" value="{{ old('mail_username', $settings['email']['mail_username'] ?? '') }}" placeholder="your@email.com"
                                               class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Password</label>
                                        <input type="password" name="mail_password" value="{{ old('mail_password', $settings['email']['mail_password'] ?? '') }}" placeholder="••••••••"
                                               class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">From Address</label>
                                        <input type="email" name="mail_from_address" value="{{ old('mail_from_address', $settings['email']['mail_from_address'] ?? '') }}" placeholder="noreply@yourcompany.com"
                                               class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">From Name</label>
                                        <input type="text" name="mail_from_name" value="{{ old('mail_from_name', $settings['email']['mail_from_name'] ?? '') }}" placeholder="Your Platform"
                                               class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                    </div>
                                </div>
                            </div>

                            {{-- CyberPanel API --}}
                            <div>
                                <h4 class="text-sm font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                                    <span class="w-1.5 h-1.5 bg-purple-500 rounded-full"></span> CyberPanel Email API
                                </h4>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div class="md:col-span-2">
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">API Key</label>
                                        <input type="password" name="cyberpanel_api_key" value="{{ old('cyberpanel_api_key', $settings['email']['cyberpanel_api_key'] ?? '') }}" placeholder="sk_live_..."
                                               class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm font-mono focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">From Address</label>
                                        <input type="email" name="cyberpanel_from_address" value="{{ old('cyberpanel_from_address', $settings['email']['cyberpanel_from_address'] ?? '') }}" placeholder="hello@yourdomain.com"
                                               class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">From Name</label>
                                        <input type="text" name="cyberpanel_from_name" value="{{ old('cyberpanel_from_name', $settings['email']['cyberpanel_from_name'] ?? '') }}" placeholder="Your Platform"
                                               class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                    </div>
                                </div>
                                <div class="mt-3 p-3 rounded-xl bg-amber-50 dark:bg-amber-900/10 border border-amber-100 dark:border-amber-900/30">
                                    <p class="text-xs text-amber-700 dark:text-amber-400 flex items-start gap-2">
                                        <i class="fas fa-info-circle mt-0.5"></i>
                                        <span>Ensure your sending domain is verified in the CyberPanel platform before using this provider.</span>
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="px-6 py-4 bg-gray-50 dark:bg-gray-800/50 border-t border-gray-100 dark:border-gray-700 rounded-b-2xl flex items-center justify-between">
                            <div></div>
                            <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-xl transition-colors shadow-sm">
                                <i class="fas fa-save mr-2"></i>Save Changes
                            </button>
                        </div>
                    </form>

                    {{-- Test Email --}}
                    <div class="p-6 border-t border-gray-100 dark:border-gray-700">
                        <h4 class="text-sm font-semibold text-gray-900 dark:text-white mb-3 flex items-center gap-2">
                            <i class="fas fa-paper-plane text-green-500"></i> Send Test Email
                        </h4>
                        <form action="{{ route('admin.settings.test-email') }}" method="POST" class="flex items-end gap-3">
                            @csrf
                            <div class="flex-1">
                                <input type="email" name="test_email" required placeholder="test@example.com"
                                       class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-green-500 focus:border-green-500 transition">
                            </div>
                            <button type="submit" class="px-5 py-3 bg-green-600 hover:bg-green-700 text-white text-sm font-medium rounded-xl transition-colors whitespace-nowrap">
                                <i class="fas fa-paper-plane mr-1.5"></i>Send Test
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            {{-- ==================== NOTIFICATIONS TAB ==================== --}}
            <div x-show="activeTab === 'notifications'" x-cloak>
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700">
                    <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-yellow-50 dark:bg-yellow-900/30 rounded-xl flex items-center justify-center">
                                <i class="fas fa-bell text-yellow-600 dark:text-yellow-400"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Notification Preferences</h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Control which events trigger notifications</p>
                            </div>
                        </div>
                    </div>
                    <form action="{{ route('admin.settings.update') }}" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="tab" value="notifications">
                        <div class="p-6 space-y-1">
                            @php
                                $notifToggles = [
                                    ['key' => 'email_notifications', 'label' => 'Email Notifications', 'desc' => 'Send email notifications for platform events'],
                                    ['key' => 'sms_notifications', 'label' => 'SMS Notifications', 'desc' => 'Send SMS alerts for critical events'],
                                    ['key' => 'email_on_new_merchant', 'label' => 'New Merchant Registration', 'desc' => 'Notify when a new merchant registers'],
                                    ['key' => 'email_on_kyc_submission', 'label' => 'KYC Submission', 'desc' => 'Notify when merchant submits KYC documents'],
                                    ['key' => 'email_on_withdrawal_request', 'label' => 'Withdrawal Request', 'desc' => 'Notify when a withdrawal is requested'],
                                    ['key' => 'email_on_failed_transaction', 'label' => 'Failed Transactions', 'desc' => 'Alert when failed transactions exceed threshold'],
                                    ['key' => 'email_on_dispute', 'label' => 'New Dispute', 'desc' => 'Notify when a dispute is filed'],
                                    ['key' => 'sms_on_critical_alert', 'label' => 'Critical SMS Alert', 'desc' => 'SMS for provider downtime or security events'],
                                ];
                            @endphp
                            @foreach($notifToggles as $toggle)
                                <div class="flex items-center justify-between py-4 {{ !$loop->last ? 'border-b border-gray-100 dark:border-gray-700' : '' }}">
                                    <div>
                                        <p class="text-sm font-medium text-gray-900 dark:text-white">{{ $toggle['label'] }}</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $toggle['desc'] }}</p>
                                    </div>
                                    <label class="relative inline-flex items-center cursor-pointer">
                                        <input type="hidden" name="{{ $toggle['key'] }}" value="0">
                                        <input type="checkbox" name="{{ $toggle['key'] }}" value="1" class="sr-only peer"
                                               {{ ($settings['notifications'][$toggle['key']] ?? '1') == '1' ? 'checked' : '' }}>
                                        <div class="w-11 h-6 bg-gray-200 dark:bg-gray-600 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-100 dark:peer-focus:ring-indigo-900/30 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        <div class="px-6 py-4 bg-gray-50 dark:bg-gray-800/50 border-t border-gray-100 dark:border-gray-700 rounded-b-2xl flex justify-end">
                            <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-xl transition-colors shadow-sm">
                                <i class="fas fa-save mr-2"></i>Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- ==================== SECURITY TAB ==================== --}}
            <div x-show="activeTab === 'security'" x-cloak>
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700">
                    <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-red-50 dark:bg-red-900/30 rounded-xl flex items-center justify-center">
                                <i class="fas fa-shield-alt text-red-600 dark:text-red-400"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Security Settings</h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Session management, login protection, and access control</p>
                            </div>
                        </div>
                    </div>
                    <form action="{{ route('admin.settings.update') }}" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="tab" value="security">
                        <div class="p-6 space-y-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label for="session_timeout" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Session Timeout (minutes)</label>
                                    <input type="number" name="session_timeout" id="session_timeout" min="5" max="1440"
                                           value="{{ old('session_timeout', $settings['security']['session_timeout'] ?? '30') }}"
                                           class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                    <p class="mt-1 text-xs text-gray-400">Auto-logout after inactivity (5-1440 min)</p>
                                </div>
                                <div>
                                    <label for="max_login_attempts" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Max Login Attempts</label>
                                    <input type="number" name="max_login_attempts" id="max_login_attempts" min="1" max="20"
                                           value="{{ old('max_login_attempts', $settings['security']['max_login_attempts'] ?? '5') }}"
                                           class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                    <p class="mt-1 text-xs text-gray-400">Lock account after failed attempts</p>
                                </div>
                            </div>
                            <div>
                                <label for="ip_whitelist" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">IP Whitelist</label>
                                <textarea name="ip_whitelist" id="ip_whitelist" rows="4" placeholder="One IP per line (leave empty to allow all)"
                                          class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm font-mono focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">{{ old('ip_whitelist', $settings['security']['ip_whitelist'] ?? '') }}</textarea>
                                <p class="mt-1 text-xs text-gray-400">Restrict admin access to specific IPs. Leave empty to allow all.</p>
                            </div>
                        </div>
                        <div class="px-6 py-4 bg-gray-50 dark:bg-gray-800/50 border-t border-gray-100 dark:border-gray-700 rounded-b-2xl flex justify-end">
                            <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-xl transition-colors shadow-sm">
                                <i class="fas fa-save mr-2"></i>Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- ==================== API TAB ==================== --}}
            <div x-show="activeTab === 'api'" x-cloak>
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700">
                    <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-purple-50 dark:bg-purple-900/30 rounded-xl flex items-center justify-center">
                                <i class="fas fa-plug text-purple-600 dark:text-purple-400"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">API & Webhooks</h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Rate limiting, webhook retries, and API versioning</p>
                            </div>
                        </div>
                    </div>
                    <form action="{{ route('admin.settings.update') }}" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="tab" value="api">
                        <div class="p-6 space-y-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label for="api_rate_limit" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Rate Limit (requests/min)</label>
                                    <input type="number" name="api_rate_limit" id="api_rate_limit" min="10" max="1000"
                                           value="{{ old('api_rate_limit', $settings['api']['api_rate_limit'] ?? '60') }}"
                                           class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                </div>
                                <div>
                                    <label for="api_version" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">API Version</label>
                                    <input type="text" name="api_version" id="api_version"
                                           value="{{ old('api_version', $settings['api']['api_version'] ?? 'v1') }}"
                                           class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                </div>
                                <div>
                                    <label for="webhook_max_retries" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Webhook Max Retries</label>
                                    <input type="number" name="webhook_max_retries" id="webhook_max_retries" min="1" max="10"
                                           value="{{ old('webhook_max_retries', $settings['api']['webhook_max_retries'] ?? '4') }}"
                                           class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                </div>
                                <div>
                                    <label for="webhook_retry_delays" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Retry Delays (minutes)</label>
                                    <input type="text" name="webhook_retry_delays" id="webhook_retry_delays"
                                           value="{{ old('webhook_retry_delays', $settings['api']['webhook_retry_delays'] ?? '1,5,15,30') }}"
                                           class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm font-mono focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition"
                                           placeholder="1,5,15,30">
                                    <p class="mt-1 text-xs text-gray-400">Comma-separated delay in minutes between retries</p>
                                </div>
                            </div>
                        </div>
                        <div class="px-6 py-4 bg-gray-50 dark:bg-gray-800/50 border-t border-gray-100 dark:border-gray-700 rounded-b-2xl flex justify-end">
                            <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-xl transition-colors shadow-sm">
                                <i class="fas fa-save mr-2"></i>Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- ==================== MAINTENANCE TAB ==================== --}}
            <div x-show="activeTab === 'maintenance'" x-cloak>
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700">
                    <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-orange-50 dark:bg-orange-900/30 rounded-xl flex items-center justify-center">
                                <i class="fas fa-wrench text-orange-600 dark:text-orange-400"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Maintenance Mode</h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Take the platform offline for maintenance</p>
                            </div>
                        </div>
                    </div>
                    <form action="{{ route('admin.settings.update') }}" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="tab" value="maintenance">
                        <div class="p-6 space-y-6">
                            <div class="flex items-center justify-between p-4 rounded-xl border border-gray-200 dark:border-gray-600 {{ ($settings['maintenance']['maintenance_mode'] ?? '0') == '1' ? 'bg-red-50 dark:bg-red-900/10 border-red-200 dark:border-red-800' : 'bg-gray-50 dark:bg-gray-700/30' }}">
                                <div>
                                    <p class="text-sm font-medium text-gray-900 dark:text-white">Maintenance Mode</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">When enabled, merchants will see a maintenance page</p>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="hidden" name="maintenance_mode" value="0">
                                    <input type="checkbox" name="maintenance_mode" value="1" class="sr-only peer"
                                           {{ ($settings['maintenance']['maintenance_mode'] ?? '0') == '1' ? 'checked' : '' }}>
                                    <div class="w-11 h-6 bg-gray-200 dark:bg-gray-600 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-red-100 dark:peer-focus:ring-red-900/30 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-red-600"></div>
                                </label>
                            </div>
                            <div>
                                <label for="maintenance_message" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Maintenance Message</label>
                                <textarea name="maintenance_message" id="maintenance_message" rows="4"
                                          class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition"
                                          placeholder="We are currently performing scheduled maintenance...">{{ old('maintenance_message', $settings['maintenance']['maintenance_message'] ?? '') }}</textarea>
                                <p class="mt-1 text-xs text-gray-400">Message displayed to users during maintenance</p>
                            </div>
                        </div>
                        <div class="px-6 py-4 bg-gray-50 dark:bg-gray-800/50 border-t border-gray-100 dark:border-gray-700 rounded-b-2xl flex justify-end">
                            <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-xl transition-colors shadow-sm">
                                <i class="fas fa-save mr-2"></i>Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- ==================== ACCESS SECURITY TAB ==================== --}}
            <div x-show="activeTab === 'access_security'" x-cloak>
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700">
                    <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-emerald-50 dark:bg-emerald-900/30 rounded-xl flex items-center justify-center">
                                <i class="fas fa-lock text-emerald-600 dark:text-emerald-400"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Access Security</h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Manage the admin access PIN and lockout settings</p>
                            </div>
                        </div>
                    </div>
                    <form action="{{ route('admin.settings.update') }}" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="tab" value="access_security">
                        <div class="p-6 space-y-8">
                            {{-- Change Access PIN --}}
                            <div>
                                <h4 class="text-sm font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                                    <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full"></span> Change Access PIN
                                </h4>
                                <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-900/10 border border-amber-100 dark:border-amber-900/30 mb-4">
                                    <p class="text-xs text-amber-700 dark:text-amber-400 flex items-start gap-2">
                                        <i class="fas fa-info-circle mt-0.5"></i>
                                        <span>This PIN is required to access the admin login page. Must be exactly 6 digits. Leave blank to keep the current PIN.</span>
                                    </p>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label for="new_pin" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">New 6-Digit PIN</label>
                                        <input type="password" name="new_pin" id="new_pin" pattern="[0-9]{6}" maxlength="6" inputmode="numeric"
                                               class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm font-mono tracking-widest focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition"
                                               placeholder="••••••" autocomplete="off">
                                        @error('new_pin') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label for="new_pin_confirmation" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Confirm New PIN</label>
                                        <input type="password" name="new_pin_confirmation" id="new_pin_confirmation" pattern="[0-9]{6}" maxlength="6" inputmode="numeric"
                                               class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm font-mono tracking-widest focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition"
                                               placeholder="••••••" autocomplete="off">
                                        @error('new_pin_confirmation') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                            </div>

                            {{-- Lockout Settings --}}
                            <div>
                                <h4 class="text-sm font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                                    <span class="w-1.5 h-1.5 bg-red-500 rounded-full"></span> Lockout Settings
                                </h4>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label for="admin_pin_max_attempts" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Max Failed Attempts Before Lockout</label>
                                        <input type="number" name="admin_pin_max_attempts" id="admin_pin_max_attempts" min="1" max="20"
                                               value="{{ old('admin_pin_max_attempts', $settings['access_security']['admin_pin_max_attempts'] ?? '5') }}"
                                               class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                        <p class="mt-1 text-xs text-gray-400">Number of incorrect PIN attempts before IP is locked out (1-20)</p>
                                        @error('admin_pin_max_attempts') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label for="admin_pin_lockout_minutes" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Lockout Duration (minutes)</label>
                                        <input type="number" name="admin_pin_lockout_minutes" id="admin_pin_lockout_minutes" min="1" max="60"
                                               value="{{ old('admin_pin_lockout_minutes', $settings['access_security']['admin_pin_lockout_minutes'] ?? '5') }}"
                                               class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                                        <p class="mt-1 text-xs text-gray-400">How long the IP is locked out after exceeding max attempts (1-60 min)</p>
                                        @error('admin_pin_lockout_minutes') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                            </div>

                            {{-- Admin Password Verification --}}
                            <div>
                                <h4 class="text-sm font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                                    <span class="w-1.5 h-1.5 bg-indigo-500 rounded-full"></span> Verify Your Identity
                                </h4>
                                <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-start">
                                    <div class="lg:col-span-1">
                                        <label for="current_password" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Admin Password</label>
                                        <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">Required to save security changes</p>
                                    </div>
                                    <div class="lg:col-span-2">
                                        <input type="password" name="current_password" id="current_password" required
                                               class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition"
                                               placeholder="Enter your admin password" autocomplete="current-password">
                                        @error('current_password') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="px-6 py-4 bg-gray-50 dark:bg-gray-800/50 border-t border-gray-100 dark:border-gray-700 rounded-b-2xl flex justify-end">
                            <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-xl transition-colors shadow-sm">
                                <i class="fas fa-save mr-2"></i>Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>{{-- End Content Area --}}
    </div>{{-- End Sidebar + Content --}}
</div>{{-- End x-data --}}
@endsection
