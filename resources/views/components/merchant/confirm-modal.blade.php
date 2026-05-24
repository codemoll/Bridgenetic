@props([
    'name' => 'confirm',
    'title' => 'Confirm Action',
    'message' => 'Are you sure you want to proceed?',
    'confirmText' => 'Confirm',
    'cancelText' => 'Cancel',
    'confirmColor' => 'bg-red-600',
])

<div
    x-data="{ show: false }"
    x-on:open-modal-{{ $name }}.window="show = true"
    x-on:close-modal-{{ $name }}.window="show = false"
    x-on:keydown.escape.window="show = false"
    x-cloak
>
    <!-- Backdrop -->
    <div
        x-show="show"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm"
        @click="show = false"
    ></div>

    <!-- Modal Panel -->
    <div
        x-show="show"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 pointer-events-none"
    >
        <div class="w-full max-w-md bg-dark-900 border border-white/[0.08] rounded-2xl shadow-2xl pointer-events-auto" style="background-color: #0f1629;" @click.stop>
            <!-- Header -->
            <div class="flex items-center justify-between px-6 py-4 border-b border-white/[0.08]">
                <h3 class="text-lg font-semibold text-white">{{ $title }}</h3>
                <button
                    @click="show = false"
                    class="flex items-center justify-center w-8 h-8 rounded-lg text-gray-400 hover:text-white hover:bg-white/[0.08] transition-colors"
                    aria-label="Close modal"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Body -->
            <div class="px-6 py-5">
                <p class="text-sm text-gray-300 leading-relaxed">{{ $message }}</p>

                @if(isset($slot) && (string) $slot !== '')
                    <div class="mt-4">
                        {{ $slot }}
                    </div>
                @endif
            </div>

            <!-- Footer -->
            <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-white/[0.08]">
                <button
                    @click="show = false"
                    type="button"
                    class="px-4 py-2 text-sm font-medium text-gray-300 bg-white/[0.05] border border-white/[0.08] rounded-lg hover:bg-white/[0.1] hover:text-white transition-colors"
                >
                    {{ $cancelText }}
                </button>

                @if(isset($confirmAction))
                    {{ $confirmAction }}
                @else
                    <button
                        @click="$dispatch('confirmed-{{ $name }}'); show = false"
                        type="button"
                        class="px-4 py-2 text-sm font-medium text-white {{ $confirmColor }} hover:opacity-90 rounded-lg transition-colors"
                    >
                        {{ $confirmText }}
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>
