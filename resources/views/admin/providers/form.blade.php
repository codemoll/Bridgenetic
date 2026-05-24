@extends('layouts.admin')
@section('title', isset($provider) ? 'Edit Provider' : 'Add Provider')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.providers.index') }}" class="text-sm text-gray-500 dark:text-gray-400 hover:text-indigo-600 dark:hover:text-indigo-400">
        <i class="fas fa-arrow-left mr-1"></i> Back to Providers
    </a>
    <h1 class="text-2xl font-bold text-gray-900 dark:text-white mt-2">
        {{ isset($provider) ? 'Edit Provider: ' . $provider->name : 'Add Flutterwave Provider' }}
    </h1>
    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
        {{ isset($provider) ? 'Update the Flutterwave API credentials and configuration.' : 'Configure Flutterwave as your payment provider.' }}
    </p>
</div>

@if(isset($provider) && $provider->status)
<div class="mb-6 p-4 rounded-xl border
    {{ $provider->status === 'operational' ? 'bg-green-50 dark:bg-green-900/20 border-green-200 dark:border-green-800' : '' }}
    {{ $provider->status === 'degraded' ? 'bg-amber-50 dark:bg-amber-900/20 border-amber-200 dark:border-amber-800' : '' }}
    {{ $provider->status === 'down' ? 'bg-red-50 dark:bg-red-900/20 border-red-200 dark:border-red-800' : '' }}">
    <div class="flex items-center gap-3">
        <div class="w-8 h-8 rounded-lg flex items-center justify-center
            {{ $provider->status === 'operational' ? 'bg-green-100 dark:bg-green-900/40' : '' }}
            {{ $provider->status === 'degraded' ? 'bg-amber-100 dark:bg-amber-900/40' : '' }}
            {{ $provider->status === 'down' ? 'bg-red-100 dark:bg-red-900/40' : '' }}">
            <i class="fas {{ $provider->status === 'operational' ? 'fa-check-circle text-green-600 dark:text-green-400' : '' }}{{ $provider->status === 'degraded' ? 'fa-exclamation-triangle text-amber-600 dark:text-amber-400' : '' }}{{ $provider->status === 'down' ? 'fa-times-circle text-red-600 dark:text-red-400' : '' }} text-sm"></i>
        </div>
        <div>
            <p class="text-sm font-medium
                {{ $provider->status === 'operational' ? 'text-green-700 dark:text-green-300' : '' }}
                {{ $provider->status === 'degraded' ? 'text-amber-700 dark:text-amber-300' : '' }}
                {{ $provider->status === 'down' ? 'text-red-700 dark:text-red-300' : '' }}">
                Health Status: {{ ucfirst($provider->status) }}
            </p>
            <p class="text-xs text-gray-500 dark:text-gray-400">
                Last checked: {{ $provider->last_health_check ? $provider->last_health_check->diffForHumans() : 'Never' }}
            </p>
        </div>
    </div>
</div>
@endif

<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
    <form action="{{ isset($provider) ? route('admin.providers.update', $provider) : route('admin.providers.store') }}"
          method="POST">
        @csrf
        @if(isset($provider))
            @method('PUT')
        @endif

        <div class="space-y-8">
            {{-- Provider Identity --}}
            <div>
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                    <span class="w-1.5 h-1.5 bg-indigo-500 rounded-full"></span> Provider Identity
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    {{-- Name --}}
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Provider Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="name" id="name"
                               value="{{ old('name', $provider->name ?? 'Flutterwave') }}"
                               class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-200 px-4 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                               placeholder="Flutterwave" required>
                        @error('name')
                            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Code --}}
                    <div>
                        <label for="code" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Provider Code <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="code" id="code"
                               value="{{ old('code', $provider->code ?? 'flutterwave') }}"
                               class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-200 px-4 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                               placeholder="flutterwave" required>
                        @error('code')
                            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- API Configuration --}}
            <div>
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                    <span class="w-1.5 h-1.5 bg-green-500 rounded-full"></span> Flutterwave API Credentials
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mb-4">
                    Enter your Flutterwave API credentials from your <a href="https://dashboard.flutterwave.com/settings/apis" target="_blank" class="text-indigo-600 dark:text-indigo-400 hover:underline">Flutterwave Dashboard</a>.
                    @if(isset($provider))
                        Leave fields blank to keep current values.
                    @endif
                </p>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    {{-- Secret Key (FLUTTERWAVE_SECRET_KEY) → stored in api_key column --}}
                    <div>
                        <label for="api_key" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Secret Key <span class="text-red-500">{{ isset($provider) ? '' : '*' }}</span>
                        </label>
                        <p class="text-xs text-gray-400 dark:text-gray-500 mb-1.5">FLUTTERWAVE_SECRET_KEY</p>
                        <input type="password" name="api_key" id="api_key"
                               value="{{ old('api_key') }}"
                               class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-200 px-4 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                               placeholder="{{ isset($provider) ? '••••••••  (leave blank to keep current)' : 'FLWSECK-...' }}"
                               {{ isset($provider) ? '' : 'required' }}>
                        @error('api_key')
                            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Public Key (FLUTTERWAVE_PUBLIC_KEY) → stored in secret_key column --}}
                    <div>
                        <label for="secret_key" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Public Key <span class="text-red-500">{{ isset($provider) ? '' : '*' }}</span>
                        </label>
                        <p class="text-xs text-gray-400 dark:text-gray-500 mb-1.5">FLUTTERWAVE_PUBLIC_KEY</p>
                        <input type="password" name="secret_key" id="secret_key"
                               value="{{ old('secret_key') }}"
                               class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-200 px-4 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                               placeholder="{{ isset($provider) ? '••••••••  (leave blank to keep current)' : 'FLWPUBK-...' }}"
                               {{ isset($provider) ? '' : 'required' }}>
                        @error('secret_key')
                            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Webhook Secret Hash (FLUTTERWAVE_WEBHOOK_SECRET_HASH) → stored in webhook_secret column --}}
                    <div>
                        <label for="webhook_secret" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Webhook Secret Hash
                        </label>
                        <p class="text-xs text-gray-400 dark:text-gray-500 mb-1.5">FLUTTERWAVE_WEBHOOK_SECRET_HASH</p>
                        <input type="password" name="webhook_secret" id="webhook_secret"
                               value="{{ old('webhook_secret') }}"
                               class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-200 px-4 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                               placeholder="{{ isset($provider) ? '••••••••  (leave blank to keep current)' : 'Enter webhook secret hash' }}">
                        @error('webhook_secret')
                            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Encryption Key (FLUTTERWAVE_ENCRYPTION_KEY) → stored in encryption_key column --}}
                    <div>
                        <label for="encryption_key" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Encryption Key
                        </label>
                        <p class="text-xs text-gray-400 dark:text-gray-500 mb-1.5">FLUTTERWAVE_ENCRYPTION_KEY</p>
                        <input type="password" name="encryption_key" id="encryption_key"
                               value="{{ old('encryption_key') }}"
                               class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-200 px-4 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                               placeholder="{{ isset($provider) ? '••••••••  (leave blank to keep current)' : 'Enter encryption key' }}">
                        @error('encryption_key')
                            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- Base URL --}}
            <div>
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                    <span class="w-1.5 h-1.5 bg-blue-500 rounded-full"></span> API Endpoint
                </h3>
                <div>
                    <label for="base_url" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Base URL <span class="text-red-500">*</span>
                    </label>
                    <p class="text-xs text-gray-400 dark:text-gray-500 mb-1.5">FLUTTERWAVE_BASE_URL — The Flutterwave API base endpoint</p>
                    <input type="url" name="base_url" id="base_url"
                           value="{{ old('base_url', $provider->base_url ?? 'https://api.flutterwave.com') }}"
                           class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-200 px-4 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                           placeholder="https://api.flutterwave.com" required>
                    @error('base_url')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Is Active Toggle --}}
            <div x-data="{ active: {{ old('is_active', isset($provider) ? ($provider->is_active ? 'true' : 'false') : 'true') }} }">
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                    <span class="w-1.5 h-1.5 bg-amber-500 rounded-full"></span> Provider Status
                </h3>
                <div class="flex items-center gap-3">
                    <button type="button"
                            @click="active = !active"
                            :class="active ? 'bg-indigo-600' : 'bg-gray-300 dark:bg-gray-600'"
                            class="relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer rounded-full transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                        <span :class="active ? 'translate-x-5' : 'translate-x-0'"
                              class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out mt-0.5 ml-0.5"></span>
                    </button>
                    <span class="text-sm text-gray-700 dark:text-gray-300" x-text="active ? 'Active — Provider is enabled for transactions' : 'Inactive — Provider is disabled'"></span>
                    <input type="hidden" name="is_active" :value="active ? 1 : 0">
                </div>
            </div>
        </div>

        {{-- Form Actions --}}
        <div class="flex items-center justify-end gap-3 mt-8 pt-6 border-t border-gray-200 dark:border-gray-700">
            <a href="{{ route('admin.providers.index') }}"
               class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-600 transition-colors">
                Cancel
            </a>
            <button type="submit"
                    class="px-4 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg transition-colors">
                <i class="fas fa-save mr-1"></i> {{ isset($provider) ? 'Update Provider' : 'Save Provider' }}
            </button>
        </div>
    </form>
</div>
@endsection
