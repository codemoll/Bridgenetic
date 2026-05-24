@extends('layouts.merchant')
@section('title', 'Settings')

@section('content')
<div x-data="{ activeTab: 'profile' }" class="space-y-6">

    {{-- Page Header --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-white font-display">Settings</h1>
        <p class="text-sm text-gray-400 mt-1">Manage your business profile, security, webhooks, and notification preferences</p>
    </div>

    {{-- Tab Navigation --}}
    <div class="flex space-x-1 bg-white/[0.03] border border-white/[0.06] rounded-xl p-1">
        <button @click="activeTab = 'profile'"
                :class="activeTab === 'profile' ? 'bg-accent-purple/20 text-white border-accent-purple/30' : 'text-gray-400 hover:text-white hover:bg-white/[0.05]'"
                class="flex items-center space-x-2 px-4 py-2.5 rounded-lg text-sm font-medium transition border border-transparent">
            <i class="fas fa-building text-xs"></i>
            <span>Profile</span>
        </button>
        <button @click="activeTab = 'security'"
                :class="activeTab === 'security' ? 'bg-red-500/20 text-white border-red-500/30' : 'text-gray-400 hover:text-white hover:bg-white/[0.05]'"
                class="flex items-center space-x-2 px-4 py-2.5 rounded-lg text-sm font-medium transition border border-transparent">
            <i class="fas fa-lock text-xs"></i>
            <span>Security</span>
        </button>
        <button @click="activeTab = 'webhooks'"
                :class="activeTab === 'webhooks' ? 'bg-accent-cyan/20 text-white border-accent-cyan/30' : 'text-gray-400 hover:text-white hover:bg-white/[0.05]'"
                class="flex items-center space-x-2 px-4 py-2.5 rounded-lg text-sm font-medium transition border border-transparent">
            <i class="fas fa-satellite-dish text-xs"></i>
            <span>Webhooks</span>
        </button>
        <button @click="activeTab = 'notifications'"
                :class="activeTab === 'notifications' ? 'bg-green-500/20 text-white border-green-500/30' : 'text-gray-400 hover:text-white hover:bg-white/[0.05]'"
                class="flex items-center space-x-2 px-4 py-2.5 rounded-lg text-sm font-medium transition border border-transparent">
            <i class="fas fa-bell text-xs"></i>
            <span>Notifications</span>
        </button>
    </div>

    {{-- Profile Tab --}}
    <div x-show="activeTab === 'profile'" x-cloak>
        <div class="glass-card rounded-2xl p-6">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-accent-purple/20 rounded-lg flex items-center justify-center">
                    <i class="fas fa-building text-accent-purple"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-white">Business Profile</h2>
                    <p class="text-xs text-gray-400">Your verified business information</p>
                </div>
            </div>

            @if(in_array($merchant->kyc_status, ['approved', 'submitted']))
            {{-- Read-only notice --}}
            <div class="mb-6 p-4 rounded-xl bg-blue-500/10 border border-blue-500/20">
                <div class="flex items-start gap-3">
                    <i class="fas fa-info-circle text-blue-400 mt-0.5"></i>
                    <div>
                        <p class="text-sm text-blue-300 font-medium">Profile is locked</p>
                        <p class="text-xs text-blue-400/80 mt-1">Your profile information cannot be modified after KYC verification. If you need to make changes, please contact our support team.</p>
                    </div>
                </div>
            </div>

            {{-- Read-only display --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1.5">Business Name</label>
                    <div class="px-4 py-2.5 bg-white/[0.02] border border-white/[0.04] rounded-lg text-white text-sm">{{ $merchant->business_name }}</div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1.5">Business Email</label>
                    <div class="px-4 py-2.5 bg-white/[0.02] border border-white/[0.04] rounded-lg text-gray-400 text-sm">{{ $merchant->business_email }}</div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1.5">Phone Number</label>
                    <div class="px-4 py-2.5 bg-white/[0.02] border border-white/[0.04] rounded-lg text-white text-sm">{{ $merchant->phone ?? '—' }}</div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1.5">Business Type</label>
                    <div class="px-4 py-2.5 bg-white/[0.02] border border-white/[0.04] rounded-lg text-white text-sm">{{ ucfirst(str_replace('_', ' ', $merchant->business_type ?? '—')) }}</div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1.5">Business Category</label>
                    <div class="px-4 py-2.5 bg-white/[0.02] border border-white/[0.04] rounded-lg text-white text-sm">{{ $merchant->business_category ?? '—' }}</div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1.5">Business Address</label>
                    <div class="px-4 py-2.5 bg-white/[0.02] border border-white/[0.04] rounded-lg text-white text-sm">{{ $merchant->business_address ?? '—' }}</div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1.5">City</label>
                    <div class="px-4 py-2.5 bg-white/[0.02] border border-white/[0.04] rounded-lg text-white text-sm">{{ $merchant->city ?? '—' }}</div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1.5">State</label>
                    <div class="px-4 py-2.5 bg-white/[0.02] border border-white/[0.04] rounded-lg text-white text-sm">{{ $merchant->state ?? '—' }}</div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1.5">Country</label>
                    <div class="px-4 py-2.5 bg-white/[0.02] border border-white/[0.04] rounded-lg text-white text-sm">{{ $merchant->country ?? '—' }}</div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1.5">Full Name</label>
                    <div class="px-4 py-2.5 bg-white/[0.02] border border-white/[0.04] rounded-lg text-white text-sm">{{ trim(($merchant->kyc?->first_name ?? '') . ' ' . ($merchant->kyc?->last_name ?? '')) ?: '—' }}</div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1.5">Website</label>
                    <div class="px-4 py-2.5 bg-white/[0.02] border border-white/[0.04] rounded-lg text-white text-sm">{{ $merchant->kyc?->website ?? $merchant->website ?? '—' }}</div>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-medium text-gray-500 mb-1.5">Business Description</label>
                    <div class="px-4 py-2.5 bg-white/[0.02] border border-white/[0.04] rounded-lg text-white text-sm">{{ $merchant->kyc?->business_description ?? $merchant->business_description ?? '—' }}</div>
                </div>
            </div>
            @else
            {{-- Editable form (only for pending/rejected KYC) --}}
            <form method="POST" action="{{ route('merchant.settings.profile') }}">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="business_name" class="block text-sm font-medium text-gray-300 mb-1.5">Business Name</label>
                        <input type="text" name="business_name" id="business_name"
                               value="{{ old('business_name', $merchant->business_name) }}"
                               class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.06] rounded-lg text-white text-sm placeholder-gray-500 focus:outline-none focus:border-accent-purple/50 focus:ring-1 focus:ring-accent-purple/50 transition">
                        @error('business_name') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1.5">Business Email</label>
                        <input type="email" value="{{ $merchant->business_email }}" disabled
                               class="w-full px-4 py-2.5 bg-white/[0.02] border border-white/[0.04] rounded-lg text-gray-500 text-sm cursor-not-allowed">
                        <p class="mt-1 text-xs text-gray-500">Email cannot be changed</p>
                    </div>
                    <div>
                        <label for="phone" class="block text-sm font-medium text-gray-300 mb-1.5">Phone Number</label>
                        <input type="text" name="phone" id="phone"
                               value="{{ old('phone', $merchant->phone) }}"
                               class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.06] rounded-lg text-white text-sm placeholder-gray-500 focus:outline-none focus:border-accent-purple/50 focus:ring-1 focus:ring-accent-purple/50 transition">
                        @error('phone') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="mt-6">
                    <button type="submit"
                            class="w-full sm:w-auto px-6 py-2.5 min-h-[44px] bg-gradient-to-r from-accent-purple to-accent-indigo hover:opacity-90 text-white text-sm font-medium rounded-lg transition">
                        Update Profile
                    </button>
                </div>
            </form>
            @endif

            {{-- Status Info --}}
            <div class="grid grid-cols-2 gap-4 mt-6 pt-4 border-t border-white/[0.06]">
                <div>
                    <span class="block text-xs font-medium text-gray-400 mb-1.5">Account Status</span>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium
                        {{ $merchant->status === 'active' ? 'bg-green-500/10 text-green-400 border border-green-500/20' : ($merchant->status === 'pending' ? 'bg-yellow-500/10 text-yellow-400 border border-yellow-500/20' : 'bg-red-500/10 text-red-400 border border-red-500/20') }}">
                        <span class="w-1.5 h-1.5 rounded-full mr-1.5
                            {{ $merchant->status === 'active' ? 'bg-green-400' : ($merchant->status === 'pending' ? 'bg-yellow-400' : 'bg-red-400') }}"></span>
                        {{ ucfirst($merchant->status) }}
                    </span>
                </div>
                <div>
                    <span class="block text-xs font-medium text-gray-400 mb-1.5">KYC Status</span>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium
                        {{ $merchant->kyc_status === 'approved' ? 'bg-green-500/10 text-green-400 border border-green-500/20' : ($merchant->kyc_status === 'pending' ? 'bg-yellow-500/10 text-yellow-400 border border-yellow-500/20' : 'bg-red-500/10 text-red-400 border border-red-500/20') }}">
                        <span class="w-1.5 h-1.5 rounded-full mr-1.5
                            {{ $merchant->kyc_status === 'approved' ? 'bg-green-400' : ($merchant->kyc_status === 'pending' ? 'bg-yellow-400' : 'bg-red-400') }}"></span>
                        {{ ucfirst($merchant->kyc_status) }}
                    </span>
                </div>
            </div>

            <div class="mt-3">
                <span class="text-xs text-gray-400">Member since {{ $merchant->created_at->format('M d, Y') }}</span>
            </div>
        </div>
    </div>

    {{-- Security Tab --}}
    <div x-show="activeTab === 'security'" x-cloak>
        <div class="glass-card rounded-2xl p-6 max-w-lg">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-red-500/20 rounded-lg flex items-center justify-center">
                    <i class="fas fa-lock text-red-400"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-white">Change Password</h2>
                    <p class="text-xs text-gray-400">Update your account password</p>
                </div>
            </div>

            <form method="POST" action="{{ route('merchant.settings.password') }}">
                @csrf
                @method('PUT')

                <div class="space-y-4">
                    {{-- Current Password --}}
                    <div>
                        <label for="current_password" class="block text-sm font-medium text-gray-300 mb-1.5">Current Password</label>
                        <input type="password" name="current_password" id="current_password"
                               placeholder="Enter current password"
                               class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.06] rounded-lg text-white text-sm placeholder-gray-500 focus:outline-none focus:border-accent-purple/50 focus:ring-1 focus:ring-accent-purple/50 transition">
                        @error('current_password')
                            <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- New Password --}}
                    <div>
                        <label for="new_password" class="block text-sm font-medium text-gray-300 mb-1.5">New Password</label>
                        <input type="password" name="new_password" id="new_password"
                               placeholder="Enter new password"
                               class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.06] rounded-lg text-white text-sm placeholder-gray-500 focus:outline-none focus:border-accent-purple/50 focus:ring-1 focus:ring-accent-purple/50 transition">
                        @error('new_password')
                            <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                        @enderror
                        <p class="mt-1 text-xs text-gray-500">Min 8 characters, mixed case, at least one number</p>
                    </div>

                    {{-- Confirm New Password --}}
                    <div>
                        <label for="new_password_confirmation" class="block text-sm font-medium text-gray-300 mb-1.5">Confirm New Password</label>
                        <input type="password" name="new_password_confirmation" id="new_password_confirmation"
                               placeholder="Confirm new password"
                               class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.06] rounded-lg text-white text-sm placeholder-gray-500 focus:outline-none focus:border-accent-purple/50 focus:ring-1 focus:ring-accent-purple/50 transition">
                        @error('new_password_confirmation')
                            <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Submit Button --}}
                    <div class="pt-2">
                        <button type="submit"
                                class="w-full sm:w-auto px-6 py-2.5 min-h-[44px] bg-gradient-to-r from-red-500 to-red-600 hover:opacity-90 text-white text-sm font-medium rounded-lg transition">
                            Change Password
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Webhooks Tab --}}
    <div x-show="activeTab === 'webhooks'" x-cloak>
        <div class="space-y-6">
            {{-- Webhook URL Configuration --}}
            <div class="glass-card rounded-2xl p-6">
                <div class="flex items-center space-x-3 mb-6">
                    <div class="w-10 h-10 bg-accent-cyan/20 rounded-lg flex items-center justify-center">
                        <i class="fas fa-satellite-dish text-accent-cyan"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-white">Webhook Configuration</h2>
                        <p class="text-xs text-gray-400">Configure your webhook endpoint URL</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('merchant.settings.webhook') }}">
                    @csrf
                    @method('PUT')

                    <div class="space-y-4">
                        <div>
                            <label for="webhook_url" class="block text-sm font-medium text-gray-300 mb-1.5">Webhook URL</label>
                            <input type="url" name="webhook_url" id="webhook_url"
                                   value="{{ old('webhook_url', $merchant->webhook_url) }}"
                                   placeholder="https://your-domain.com/webhook"
                                   class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.06] rounded-lg text-white text-sm placeholder-gray-500 focus:outline-none focus:border-accent-cyan/50 focus:ring-1 focus:ring-accent-cyan/50 transition font-mono">
                            @error('webhook_url')
                                <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex items-center space-x-3">
                            <button type="submit"
                                    class="px-6 py-2.5 min-h-[44px] bg-gradient-to-r from-accent-cyan to-accent-blue hover:opacity-90 text-white text-sm font-medium rounded-lg transition">
                                Save Webhook URL
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            {{-- Test Webhook --}}
            <div class="glass-card rounded-2xl p-6" x-data="{ testResult: null, testing: false }">
                <div class="flex items-center space-x-3 mb-4">
                    <div class="w-10 h-10 bg-accent-blue/20 rounded-lg flex items-center justify-center">
                        <i class="fas fa-paper-plane text-accent-blue"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-white">Test Webhook</h2>
                        <p class="text-xs text-gray-400">Send a test payload to your webhook endpoint</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('merchant.settings.test-webhook') }}">
                    @csrf
                    <button type="submit"
                            {{ empty($merchant->webhook_url) ? 'disabled' : '' }}
                            class="px-6 py-2.5 min-h-[44px] bg-gradient-to-r from-accent-blue to-accent-indigo hover:opacity-90 text-white text-sm font-medium rounded-lg transition disabled:opacity-50 disabled:cursor-not-allowed">
                        <i class="fas fa-paper-plane mr-2"></i> Send Test Webhook
                    </button>
                </form>

                @if(empty($merchant->webhook_url))
                    <p class="mt-3 text-xs text-yellow-400">
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        Set a webhook URL above to enable testing.
                    </p>
                @endif

                @if(session('success') && str_contains(session('success'), 'webhook'))
                    <div class="mt-4 p-3 rounded-lg bg-green-500/10 border border-green-500/20">
                        <p class="text-sm text-green-400"><i class="fas fa-check-circle mr-1"></i> {{ session('success') }}</p>
                    </div>
                @endif

                @if(session('error') && str_contains(session('error'), 'ebhook'))
                    <div class="mt-4 p-3 rounded-lg bg-red-500/10 border border-red-500/20">
                        <p class="text-sm text-red-400"><i class="fas fa-times-circle mr-1"></i> {{ session('error') }}</p>
                    </div>
                @endif
            </div>

            {{-- Recent Webhook Delivery Log --}}
            <div class="glass-card rounded-2xl p-6">
                <div class="flex items-center space-x-3 mb-4">
                    <div class="w-10 h-10 bg-accent-purple/20 rounded-lg flex items-center justify-center">
                        <i class="fas fa-history text-accent-purple"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-white">Recent Deliveries</h2>
                        <p class="text-xs text-gray-400">Last 5 webhook delivery attempts</p>
                    </div>
                </div>

                @if($webhookLogs->isEmpty())
                    <div class="text-center py-8">
                        <div class="w-12 h-12 bg-white/[0.03] rounded-full flex items-center justify-center mx-auto mb-3">
                            <i class="fas fa-inbox text-gray-500"></i>
                        </div>
                        <p class="text-sm text-gray-400">No webhook deliveries yet</p>
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach($webhookLogs as $log)
                            <div class="flex items-center justify-between p-3 rounded-lg bg-white/[0.02] border border-white/[0.04]">
                                <div class="flex items-center space-x-3">
                                    <span class="w-2 h-2 rounded-full {{ $log->status === 'delivered' ? 'bg-green-400' : ($log->status === 'failed' ? 'bg-red-400' : 'bg-yellow-400') }}"></span>
                                    <div>
                                        <p class="text-sm text-white font-medium">{{ $log->event }}</p>
                                        <p class="text-xs text-gray-400">{{ $log->created_at->diffForHumans() }}</p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium
                                        {{ $log->status === 'delivered' ? 'bg-green-500/10 text-green-400' : ($log->status === 'failed' ? 'bg-red-500/10 text-red-400' : 'bg-yellow-500/10 text-yellow-400') }}">
                                        {{ $log->response_code ? 'HTTP ' . $log->response_code : ucfirst($log->status) }}
                                    </span>
                                    <p class="text-xs text-gray-500 mt-0.5">{{ $log->attempts }} attempt(s)</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Notifications Tab --}}
    <div x-show="activeTab === 'notifications'" x-cloak>
        <div class="glass-card rounded-2xl p-6 max-w-lg">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-green-500/20 rounded-lg flex items-center justify-center">
                    <i class="fas fa-bell text-green-400"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-white">Notification Preferences</h2>
                    <p class="text-xs text-gray-400">Choose which email notifications you want to receive</p>
                </div>
            </div>

            <form method="POST" action="{{ route('merchant.settings.notifications') }}">
                @csrf
                @method('PUT')

                <div class="space-y-4">
                    {{-- Deposits Toggle --}}
                    <div class="flex items-center justify-between p-4 rounded-xl bg-white/[0.02] border border-white/[0.04]">
                        <div class="flex items-center space-x-3">
                            <div class="w-8 h-8 bg-green-500/20 rounded-lg flex items-center justify-center">
                                <i class="fas fa-arrow-down text-green-400 text-sm"></i>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-white">Deposit Notifications</p>
                                <p class="text-xs text-gray-400">Get notified when you receive a deposit</p>
                            </div>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="deposits" value="1"
                                   {{ ($notificationPreferences['deposits'] ?? true) ? 'checked' : '' }}
                                   class="sr-only peer">
                            <div class="w-11 h-6 bg-white/[0.1] peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-green-500"></div>
                        </label>
                    </div>

                    {{-- Withdrawals Toggle --}}
                    <div class="flex items-center justify-between p-4 rounded-xl bg-white/[0.02] border border-white/[0.04]">
                        <div class="flex items-center space-x-3">
                            <div class="w-8 h-8 bg-accent-purple/20 rounded-lg flex items-center justify-center">
                                <i class="fas fa-arrow-up text-accent-purple text-sm"></i>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-white">Withdrawal Notifications</p>
                                <p class="text-xs text-gray-400">Get notified about withdrawal status changes</p>
                            </div>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="withdrawals" value="1"
                                   {{ ($notificationPreferences['withdrawals'] ?? true) ? 'checked' : '' }}
                                   class="sr-only peer">
                            <div class="w-11 h-6 bg-white/[0.1] peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-green-500"></div>
                        </label>
                    </div>

                    {{-- Failed Webhooks Toggle --}}
                    <div class="flex items-center justify-between p-4 rounded-xl bg-white/[0.02] border border-white/[0.04]">
                        <div class="flex items-center space-x-3">
                            <div class="w-8 h-8 bg-red-500/20 rounded-lg flex items-center justify-center">
                                <i class="fas fa-exclamation-triangle text-red-400 text-sm"></i>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-white">Failed Webhook Notifications</p>
                                <p class="text-xs text-gray-400">Get notified when webhook deliveries fail</p>
                            </div>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="failed_webhooks" value="1"
                                   {{ ($notificationPreferences['failed_webhooks'] ?? true) ? 'checked' : '' }}
                                   class="sr-only peer">
                            <div class="w-11 h-6 bg-white/[0.1] peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-green-500"></div>
                        </label>
                    </div>

                    {{-- Submit Button --}}
                    <div class="pt-4">
                        <button type="submit"
                                class="w-full sm:w-auto px-6 py-2.5 min-h-[44px] bg-gradient-to-r from-green-500 to-green-600 hover:opacity-90 text-white text-sm font-medium rounded-lg transition">
                            Save Preferences
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
