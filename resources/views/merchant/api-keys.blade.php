@extends('layouts.merchant')
@section('title', 'API Keys')

@section('content')
<div x-data="{
    showGenerateForm: false,
    activeTab: 'curl',
    copied: false,
    copyCode(text) {
        navigator.clipboard.writeText(text);
        this.copied = true;
        setTimeout(() => this.copied = false, 2000);
    },
    copyPre(event) {
        const pre = event.target.closest('.relative').querySelector('pre');
        if (pre) {
            navigator.clipboard.writeText(pre.textContent.trim());
            this.copied = true;
            setTimeout(() => this.copied = false, 2000);
        }
    }
}">

    <!-- Page Header with Breadcrumbs -->
    <x-merchant.page-header title="API Keys" :breadcrumbs="[
        ['label' => 'Dashboard', 'url' => route('merchant.dashboard')],
        ['label' => 'API Keys'],
    ]">
        <x-slot:actions>
            @if($isActive)
                <button @click="showGenerateForm = !showGenerateForm"
                        class="inline-flex items-center px-5 py-3 text-sm font-medium text-white bg-purple-600 hover:bg-purple-500 rounded-xl transition-colors duration-150">
                    <i class="fa-solid fa-plus text-xs mr-2"></i>
                    Generate Key
                </button>
            @endif
        </x-slot:actions>
    </x-merchant.page-header>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-merchant.stat-card
            title="Total Keys"
            :value="number_format($stats['total'])"
            icon="fa-solid fa-key"
            color="purple"
        />
        <x-merchant.stat-card
            title="Active Keys"
            :value="number_format($stats['active'])"
            icon="fa-solid fa-check-circle"
            color="green"
        />
        <x-merchant.stat-card
            title="Revoked Keys"
            :value="number_format($stats['revoked'])"
            icon="fa-solid fa-ban"
            color="red"
        />
        <x-merchant.stat-card
            title="Last API Call"
            :value="$stats['last_api_call'] ? $stats['last_api_call']->diffForHumans() : 'Never'"
            icon="fa-solid fa-clock"
            color="cyan"
        />
    </div>


    <!-- Flash Messages -->
    @if(session('success'))
        <div class="flex items-start gap-3 p-4 rounded-xl border border-green-500/20 bg-green-500/10 mb-6">
            <i class="fas fa-check-circle text-green-400 mt-0.5"></i>
            <p class="text-sm text-green-300">{{ session('success') }}</p>
        </div>
    @endif

    @if(session('error'))
        <div class="flex items-start gap-3 p-4 rounded-xl border border-red-500/20 bg-red-500/10 mb-6">
            <i class="fas fa-exclamation-circle text-red-400 mt-0.5"></i>
            <p class="text-sm text-red-300">{{ session('error') }}</p>
        </div>
    @endif

    <!-- Newly Generated Keys Panel (shown after generation) -->
    @if(session('new_api_key') || session('plain_secret'))
    <div x-data="{ showKeys: true, apiKeyCopied: false, secretCopied: false }" x-show="showKeys" x-transition class="p-5 rounded-2xl border border-green-500/20 bg-green-500/5 backdrop-blur-xl mb-6">
        <div class="flex items-start justify-between gap-4">
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2 mb-3">
                    <div class="flex items-center justify-center w-8 h-8 rounded-full bg-green-500/10">
                        <i class="fas fa-shield-alt text-green-400 text-sm"></i>
                    </div>
                    <span class="text-sm font-semibold text-green-300">Your New API Credentials</span>
                </div>
                <p class="text-xs text-green-400/80 mb-4">Copy both keys now and store them securely. The Secret Key will not be shown again.</p>

                {{-- API Key --}}
                @if(session('new_api_key'))
                <div class="mb-3">
                    <label class="text-xs font-medium text-green-300/70 mb-1 block">API Key (use in X-Api-Key header)</label>
                    <div class="flex items-center gap-2">
                        <code class="flex-1 min-w-0 px-4 py-3 rounded-xl bg-black/40 border border-green-500/20 text-green-300 text-sm font-mono truncate select-all">{{ session('new_api_key') }}</code>
                        <button @click="navigator.clipboard.writeText('{{ session('new_api_key') }}'); apiKeyCopied = true; setTimeout(() => apiKeyCopied = false, 2000)"
                                class="flex-shrink-0 min-w-[44px] min-h-[44px] flex items-center justify-center rounded-xl border border-green-500/20 bg-green-500/10 text-green-400 hover:bg-green-500/20 transition"
                                :title="apiKeyCopied ? 'Copied!' : 'Copy API Key'">
                            <i :class="apiKeyCopied ? 'fas fa-check' : 'fas fa-copy'" class="text-base"></i>
                        </button>
                    </div>
                    <p x-show="apiKeyCopied" x-transition class="text-xs text-green-400 mt-1"><i class="fas fa-check mr-1"></i> API Key copied</p>
                </div>
                @endif

                {{-- Secret Key --}}
                @if(session('plain_secret'))
                <div>
                    <label class="text-xs font-medium text-green-300/70 mb-1 block">Secret Key (use to compute HMAC signature & verify webhooks)</label>
                    <div class="flex items-center gap-2">
                        <code class="flex-1 min-w-0 px-4 py-3 rounded-xl bg-black/40 border border-red-500/20 text-yellow-300 text-sm font-mono truncate select-all">{{ session('plain_secret') }}</code>
                        <button @click="navigator.clipboard.writeText('{{ session('plain_secret') }}'); secretCopied = true; setTimeout(() => secretCopied = false, 2000)"
                                class="flex-shrink-0 min-w-[44px] min-h-[44px] flex items-center justify-center rounded-xl border border-yellow-500/20 bg-yellow-500/10 text-yellow-400 hover:bg-yellow-500/20 transition"
                                :title="secretCopied ? 'Copied!' : 'Copy Secret Key'">
                            <i :class="secretCopied ? 'fas fa-check' : 'fas fa-copy'" class="text-base"></i>
                        </button>
                    </div>
                    <p x-show="secretCopied" x-transition class="text-xs text-yellow-400 mt-1"><i class="fas fa-check mr-1"></i> Secret Key copied</p>
                </div>
                @endif

                <div class="mt-4 p-3 rounded-lg bg-red-500/5 border border-red-500/15">
                    <p class="text-xs text-red-300/80"><i class="fas fa-exclamation-triangle mr-1.5"></i> <strong>Important:</strong> The Secret Key is shown only once. Store it securely — you'll need it to sign API requests and verify webhooks.</p>
                </div>
            </div>
            <button @click="showKeys = false" class="flex-shrink-0 min-w-[36px] min-h-[36px] flex items-center justify-center rounded-lg text-green-400/60 hover:text-green-300 transition">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>
    @endif

    <!-- Warning Banner -->
    <div class="flex items-start gap-3 p-4 rounded-xl border border-yellow-500/20 bg-yellow-500/5 mb-6">
        <i class="fas fa-exclamation-triangle text-yellow-400 mt-0.5"></i>
        <p class="text-sm text-yellow-300/90">
            Secret keys are shown only once upon generation. Store them securely — they cannot be retrieved later.
        </p>
    </div>

    <!-- Inactive Account Warning -->
    @if(!$isActive)
    <div class="flex items-start gap-3 p-4 rounded-xl border border-red-500/20 bg-red-500/5 mb-6">
        <i class="fas fa-ban text-red-400 mt-0.5"></i>
        <div>
            <p class="text-sm font-medium text-red-300">Account Inactive</p>
            <p class="text-xs text-red-400/80 mt-1">API key generation requires an active account. Please complete KYC verification to activate your account.</p>
        </div>
    </div>
    @endif


    <!-- Generate Key Form -->
    <div x-show="showGenerateForm" x-transition x-cloak class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl p-6 mb-6">
        <h3 class="text-lg font-semibold text-white mb-1">Generate New API Key</h3>
        <p class="text-sm text-gray-400 mb-4">Select the environment type for your new key.</p>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <!-- Test Key -->
            <form method="POST" action="{{ route('merchant.api-keys.generate') }}">
                @csrf
                <input type="hidden" name="type" value="test">
                <button type="submit"
                        @if(!$isActive) disabled @endif
                        class="w-full p-5 rounded-xl border border-blue-500/20 bg-blue-500/5 hover:bg-blue-500/10 transition group text-left {{ !$isActive ? 'opacity-50 cursor-not-allowed' : '' }}">
                    <div class="flex items-center gap-3 mb-2">
                        <div class="flex items-center justify-center w-10 h-10 rounded-full bg-blue-500/10">
                            <i class="fas fa-flask text-blue-400"></i>
                        </div>
                        <span class="text-sm font-semibold text-blue-300 group-hover:text-blue-200 transition">Test Key</span>
                    </div>
                    <p class="text-xs text-gray-400">For development and testing. No real transactions are processed.</p>
                </button>
            </form>

            <!-- Live Key -->
            <form method="POST" action="{{ route('merchant.api-keys.generate') }}">
                @csrf
                <input type="hidden" name="type" value="live">
                <button type="submit"
                        @if(!$isActive) disabled @endif
                        class="w-full p-5 rounded-xl border border-green-500/20 bg-green-500/5 hover:bg-green-500/10 transition group text-left {{ !$isActive ? 'opacity-50 cursor-not-allowed' : '' }}">
                    <div class="flex items-center gap-3 mb-2">
                        <div class="flex items-center justify-center w-10 h-10 rounded-full bg-green-500/10">
                            <i class="fas fa-rocket text-green-400"></i>
                        </div>
                        <span class="text-sm font-semibold text-green-300 group-hover:text-green-200 transition">Live Key</span>
                    </div>
                    <p class="text-xs text-gray-400">For production use. Processes real transactions and charges.</p>
                </button>
            </form>
        </div>
    </div>

    <!-- API Keys List -->
    @if($apiKeys->count() > 0)
    <div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl overflow-hidden mb-6">
        <div class="px-6 py-4 border-b border-white/[0.06]">
            <h3 class="text-sm font-semibold text-white">Your API Keys</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-white/[0.06]">
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">API Key</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Type</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Created</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Last Used</th>
                        <th class="px-6 py-3.5 text-right text-xs font-semibold text-gray-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/[0.04]">
                    @foreach($apiKeys as $key)
                    <tr class="hover:bg-white/[0.02] transition-colors">
                        <!-- Full API Key (copyable) -->
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2" x-data="{ keyCopied: false }">
                                <div class="flex items-center justify-center w-8 h-8 rounded-lg {{ str_starts_with($key->key, 'gw_live_') ? 'bg-green-500/10' : 'bg-blue-500/10' }}">
                                    <i class="fas fa-key text-xs {{ str_starts_with($key->key, 'gw_live_') ? 'text-green-400' : 'text-blue-400' }}"></i>
                                </div>
                                <code class="text-sm font-mono text-gray-300 select-all">{{ $key->key }}</code>
                                <button @click="navigator.clipboard.writeText('{{ $key->key }}'); keyCopied = true; setTimeout(() => keyCopied = false, 2000)"
                                        class="flex-shrink-0 w-7 h-7 flex items-center justify-center rounded-md text-gray-500 hover:text-white hover:bg-white/[0.05] transition"
                                        :title="keyCopied ? 'Copied!' : 'Copy API Key'">
                                    <i :class="keyCopied ? 'fas fa-check text-green-400 text-xs' : 'fas fa-copy text-xs'"></i>
                                </button>
                            </div>
                        </td>

                        <!-- Type Badge -->
                        <td class="px-6 py-4">
                            @if(str_starts_with($key->key, 'gw_test_'))
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-blue-500/10 text-blue-400 border border-blue-500/20">
                                    <i class="fas fa-flask mr-1.5 text-[10px]"></i> Test
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-green-500/10 text-green-400 border border-green-500/20">
                                    <i class="fas fa-rocket mr-1.5 text-[10px]"></i> Live
                                </span>
                            @endif
                        </td>

                        <!-- Status Badge -->
                        <td class="px-6 py-4">
                            @if($key->is_active)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-green-500/10 text-green-400 border border-green-500/20">
                                    <span class="w-1.5 h-1.5 rounded-full bg-green-400 mr-1.5 animate-pulse"></span>
                                    Active
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-gray-500/10 text-gray-400 border border-gray-500/20">
                                    <span class="w-1.5 h-1.5 rounded-full bg-gray-500 mr-1.5"></span>
                                    Revoked
                                </span>
                            @endif
                        </td>

                        <!-- Created Date -->
                        <td class="px-6 py-4 text-sm text-gray-400">
                            {{ $key->created_at->format('M d, Y') }}
                        </td>

                        <!-- Last Used -->
                        <td class="px-6 py-4 text-sm text-gray-400">
                            {{ $key->last_used_at ? $key->last_used_at->diffForHumans() : 'Never' }}
                        </td>

                        <!-- Actions -->
                        <td class="px-6 py-4 text-right">
                            @if($key->is_active)
                            <div class="flex items-center justify-end gap-2" x-data="{ confirmRevoke: false, confirmRegen: false }">
                                <!-- Revoke Button -->
                                <button @click="confirmRevoke = true"
                                        class="inline-flex items-center min-h-[36px] px-3 py-1.5 rounded-lg text-xs font-medium bg-red-500/10 border border-red-500/20 text-red-400 hover:bg-red-500/20 transition">
                                    <i class="fas fa-ban mr-1.5"></i> Revoke
                                </button>

                                <!-- Regenerate Button -->
                                <button @click="confirmRegen = true"
                                        class="inline-flex items-center min-h-[36px] px-3 py-1.5 rounded-lg text-xs font-medium bg-purple-500/10 border border-purple-500/20 text-purple-400 hover:bg-purple-500/20 transition">
                                    <i class="fas fa-sync-alt mr-1.5"></i> Regenerate
                                </button>

                                <!-- Revoke Confirmation Modal -->
                                <div x-show="confirmRevoke" x-transition x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
                                    <div class="fixed inset-0 bg-black/60 backdrop-blur-sm" @click="confirmRevoke = false"></div>
                                    <div class="relative w-full max-w-sm bg-[#0f1629] border border-white/[0.08] rounded-2xl p-6 shadow-2xl">
                                        <div class="flex items-center gap-3 mb-4">
                                            <div class="flex items-center justify-center w-10 h-10 rounded-full bg-red-500/10">
                                                <i class="fas fa-ban text-red-400"></i>
                                            </div>
                                            <h3 class="text-lg font-semibold text-white">Revoke API Key?</h3>
                                        </div>
                                        <p class="text-sm text-gray-400 mb-6">This action cannot be undone. Any integrations using this key will immediately stop working.</p>
                                        <div class="flex items-center justify-end gap-3">
                                            <button @click="confirmRevoke = false"
                                                    class="min-h-[44px] px-4 py-2.5 rounded-xl text-sm font-medium text-gray-400 hover:text-white hover:bg-white/[0.05] transition">
                                                Cancel
                                            </button>
                                            <form method="POST" action="{{ route('merchant.api-keys.revoke', $key) }}">
                                                @csrf
                                                <button type="submit"
                                                        class="min-h-[44px] px-5 py-2.5 rounded-xl text-sm font-medium bg-red-500/20 border border-red-500/30 text-red-400 hover:bg-red-500/30 transition">
                                                    Yes, Revoke Key
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- Regenerate Confirmation Modal -->
                                <div x-show="confirmRegen" x-transition x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
                                    <div class="fixed inset-0 bg-black/60 backdrop-blur-sm" @click="confirmRegen = false"></div>
                                    <div class="relative w-full max-w-sm bg-[#0f1629] border border-white/[0.08] rounded-2xl p-6 shadow-2xl">
                                        <div class="flex items-center gap-3 mb-4">
                                            <div class="flex items-center justify-center w-10 h-10 rounded-full bg-purple-500/10">
                                                <i class="fas fa-sync-alt text-purple-400"></i>
                                            </div>
                                            <h3 class="text-lg font-semibold text-white">Regenerate API Key?</h3>
                                        </div>
                                        <p class="text-sm text-gray-400 mb-6">This will invalidate the current key and generate a new one. The old key will stop working immediately.</p>
                                        <div class="flex items-center justify-end gap-3">
                                            <button @click="confirmRegen = false"
                                                    class="min-h-[44px] px-4 py-2.5 rounded-xl text-sm font-medium text-gray-400 hover:text-white hover:bg-white/[0.05] transition">
                                                Cancel
                                            </button>
                                            <form method="POST" action="{{ route('merchant.api-keys.regenerate', $key) }}">
                                                @csrf
                                                <button type="submit"
                                                        class="min-h-[44px] px-5 py-2.5 rounded-xl text-sm font-medium bg-purple-500/20 border border-purple-500/30 text-purple-400 hover:bg-purple-500/30 transition">
                                                    Yes, Regenerate
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @else
                                <span class="text-xs text-gray-500 italic">No actions available</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @else
    <!-- Empty State -->
    <div class="mb-6">
        <x-merchant.empty-state
            icon="fa-solid fa-key"
            title="No API keys yet"
            message="Generate your first API key to start integrating with the Bridgenetic payment gateway."
        />
    </div>
    @endif


    <!-- Integration Guide Section -->
    <div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl overflow-hidden">
        <div class="px-6 py-5 border-b border-white/[0.06]">
            <div class="flex items-center gap-3">
                <div class="flex items-center justify-center w-10 h-10 rounded-full bg-purple-500/10">
                    <i class="fas fa-book text-purple-400"></i>
                </div>
                <div>
                    <h3 class="text-lg font-semibold text-white">Integration Guide</h3>
                    <p class="text-sm text-gray-400">Learn how to authenticate your API requests</p>
                </div>
            </div>
        </div>

        <div class="p-6">
            <!-- Authentication Info -->
            <div class="mb-6 p-4 rounded-xl bg-white/[0.02] border border-white/[0.06]">
                <h4 class="text-sm font-semibold text-white mb-2">
                    <i class="fas fa-info-circle text-purple-400 mr-2"></i>Authentication
                </h4>
                <p class="text-sm text-gray-400">
                    Include your API key in the <code class="px-1.5 py-0.5 rounded bg-white/[0.05] text-purple-300 text-xs font-mono">Authorization</code> header as a Bearer token with every request.
                </p>
            </div>

            <!-- Code Tabs -->
            <div class="mb-4">
                <div class="flex items-center gap-1 p-1 bg-white/[0.03] rounded-xl border border-white/[0.06] w-fit">
                    <button @click="activeTab = 'curl'"
                            :class="activeTab === 'curl' ? 'bg-purple-500/20 text-purple-300 border-purple-500/30' : 'text-gray-400 hover:text-white border-transparent'"
                            class="px-4 py-2 rounded-lg text-xs font-medium border transition">
                        <i class="fas fa-terminal mr-1.5"></i> cURL
                    </button>
                    <button @click="activeTab = 'php'"
                            :class="activeTab === 'php' ? 'bg-purple-500/20 text-purple-300 border-purple-500/30' : 'text-gray-400 hover:text-white border-transparent'"
                            class="px-4 py-2 rounded-lg text-xs font-medium border transition">
                        <i class="fab fa-php mr-1.5"></i> PHP
                    </button>
                    <button @click="activeTab = 'javascript'"
                            :class="activeTab === 'javascript' ? 'bg-purple-500/20 text-purple-300 border-purple-500/30' : 'text-gray-400 hover:text-white border-transparent'"
                            class="px-4 py-2 rounded-lg text-xs font-medium border transition">
                        <i class="fab fa-js mr-1.5"></i> JavaScript
                    </button>
                </div>
            </div>

            <!-- cURL Example -->
            <div x-show="activeTab === 'curl'" x-transition>
                <div class="relative">
                    <button @click="copyPre($event)"
                            class="absolute top-3 right-3 flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium bg-white/[0.05] border border-white/[0.08] text-gray-400 hover:text-white hover:bg-white/[0.08] transition">
                        <i :class="copied ? 'fas fa-check text-green-400' : 'fas fa-copy'"></i>
                        <span x-text="copied ? 'Copied' : 'Copy'"></span>
                    </button>
                    <pre class="p-5 rounded-xl bg-black/40 border border-white/[0.06] text-sm font-mono text-gray-300 overflow-x-auto"><code><span class="text-cyan-400">curl</span> -X POST {{ config('app.url') }}/api/v1/transactions \
  -H <span class="text-green-400">'Authorization: Bearer YOUR_API_KEY'</span> \
  -H <span class="text-green-400">'Content-Type: application/json'</span> \
  -d <span class="text-yellow-400">'{"amount": 5000, "currency": "NGN", "customer_email": "customer@example.com"}'</span></code></pre>
                </div>
            </div>

            <!-- PHP (Guzzle) Example -->
            <div x-show="activeTab === 'php'" x-transition x-cloak>
                <div class="relative">
                    <button @click="copyPre($event)"
                            class="absolute top-3 right-3 flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium bg-white/[0.05] border border-white/[0.08] text-gray-400 hover:text-white hover:bg-white/[0.08] transition">
                        <i :class="copied ? 'fas fa-check text-green-400' : 'fas fa-copy'"></i>
                        <span x-text="copied ? 'Copied' : 'Copy'"></span>
                    </button>
                    <pre class="p-5 rounded-xl bg-black/40 border border-white/[0.06] text-sm font-mono text-gray-300 overflow-x-auto"><code><span class="text-gray-500">&lt;?php</span>

<span class="text-purple-400">use</span> GuzzleHttp\Client;

<span class="text-cyan-400">$client</span> = <span class="text-purple-400">new</span> <span class="text-yellow-400">Client</span>([
    <span class="text-green-400">'base_uri'</span> => <span class="text-green-400">'{{ config('app.url') }}/api/v1/'</span>,
    <span class="text-green-400">'headers'</span> => [
        <span class="text-green-400">'Authorization'</span> => <span class="text-green-400">'Bearer YOUR_API_KEY'</span>,
        <span class="text-green-400">'Content-Type'</span>  => <span class="text-green-400">'application/json'</span>,
        <span class="text-green-400">'Accept'</span>        => <span class="text-green-400">'application/json'</span>,
    ],
]);

<span class="text-cyan-400">$response</span> = <span class="text-cyan-400">$client</span>-><span class="text-yellow-400">post</span>(<span class="text-green-400">'transactions'</span>, [
    <span class="text-green-400">'json'</span> => [
        <span class="text-green-400">'amount'</span>         => <span class="text-orange-400">5000</span>,
        <span class="text-green-400">'currency'</span>       => <span class="text-green-400">'NGN'</span>,
        <span class="text-green-400">'customer_email'</span> => <span class="text-green-400">'customer@example.com'</span>,
    ],
]);

<span class="text-cyan-400">$data</span> = <span class="text-yellow-400">json_decode</span>(<span class="text-cyan-400">$response</span>-><span class="text-yellow-400">getBody</span>(), <span class="text-purple-400">true</span>);</code></pre>
                </div>
            </div>

            <!-- JavaScript (Fetch) Example -->
            <div x-show="activeTab === 'javascript'" x-transition x-cloak>
                <div class="relative">
                    <button @click="copyPre($event)"
                            class="absolute top-3 right-3 flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium bg-white/[0.05] border border-white/[0.08] text-gray-400 hover:text-white hover:bg-white/[0.08] transition">
                        <i :class="copied ? 'fas fa-check text-green-400' : 'fas fa-copy'"></i>
                        <span x-text="copied ? 'Copied' : 'Copy'"></span>
                    </button>
                    <pre class="p-5 rounded-xl bg-black/40 border border-white/[0.06] text-sm font-mono text-gray-300 overflow-x-auto"><code><span class="text-purple-400">const</span> <span class="text-cyan-400">response</span> = <span class="text-purple-400">await</span> <span class="text-yellow-400">fetch</span>(<span class="text-green-400">'{{ config('app.url') }}/api/v1/transactions'</span>, {
  <span class="text-cyan-400">method</span>: <span class="text-green-400">'POST'</span>,
  <span class="text-cyan-400">headers</span>: {
    <span class="text-green-400">'Authorization'</span>: <span class="text-green-400">'Bearer YOUR_API_KEY'</span>,
    <span class="text-green-400">'Content-Type'</span>: <span class="text-green-400">'application/json'</span>,
    <span class="text-green-400">'Accept'</span>: <span class="text-green-400">'application/json'</span>,
  },
  <span class="text-cyan-400">body</span>: <span class="text-yellow-400">JSON.stringify</span>({
    <span class="text-cyan-400">amount</span>: <span class="text-orange-400">5000</span>,
    <span class="text-cyan-400">currency</span>: <span class="text-green-400">'NGN'</span>,
    <span class="text-cyan-400">customer_email</span>: <span class="text-green-400">'customer@example.com'</span>,
  }),
});

<span class="text-purple-400">const</span> <span class="text-cyan-400">data</span> = <span class="text-purple-400">await</span> <span class="text-cyan-400">response</span>.<span class="text-yellow-400">json</span>();
<span class="text-cyan-400">console</span>.<span class="text-yellow-400">log</span>(<span class="text-cyan-400">data</span>);</code></pre>
                </div>
            </div>

            <!-- API Endpoints Reference -->
            <div class="mt-6 p-4 rounded-xl bg-white/[0.02] border border-white/[0.06]">
                <h4 class="text-sm font-semibold text-white mb-3">
                    <i class="fas fa-link text-purple-400 mr-2"></i>Common Endpoints
                </h4>
                <div class="space-y-2">
                    <div class="flex items-center gap-3 text-sm">
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-green-500/10 text-green-400 border border-green-500/20 min-w-[50px] justify-center">POST</span>
                        <code class="text-gray-300 font-mono text-xs">/api/v1/transactions</code>
                        <span class="text-gray-500 text-xs">— Create a transaction</span>
                    </div>
                    <div class="flex items-center gap-3 text-sm">
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-blue-500/10 text-blue-400 border border-blue-500/20 min-w-[50px] justify-center">GET</span>
                        <code class="text-gray-300 font-mono text-xs">/api/v1/transactions/{id}</code>
                        <span class="text-gray-500 text-xs">— Get transaction status</span>
                    </div>
                    <div class="flex items-center gap-3 text-sm">
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-green-500/10 text-green-400 border border-green-500/20 min-w-[50px] justify-center">POST</span>
                        <code class="text-gray-300 font-mono text-xs">/api/v1/virtual-accounts</code>
                        <span class="text-gray-500 text-xs">— Create a virtual account</span>
                    </div>
                    <div class="flex items-center gap-3 text-sm">
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-green-500/10 text-green-400 border border-green-500/20 min-w-[50px] justify-center">POST</span>
                        <code class="text-gray-300 font-mono text-xs">/api/v1/withdrawals</code>
                        <span class="text-gray-500 text-xs">— Initiate a withdrawal</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@push('styles')
<style>
    [x-cloak] { display: none !important; }
</style>
@endpush
