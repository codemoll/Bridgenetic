@props([
    'name' => 'default',
    'title' => '',
    'maxWidth' => 'lg',
])

@php
    $maxWidthClasses = [
        'sm' => 'max-w-sm',
        'md' => 'max-w-md',
        'lg' => 'max-w-lg',
        'xl' => 'max-w-xl',
        '2xl' => 'max-w-2xl',
    ];

    $maxWidthClass = $maxWidthClasses[$maxWidth] ?? $maxWidthClasses['lg'];
@endphp

<!-- Backdrop -->
<div
    x-show="show_{{ $name }}"
    x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="fixed inset-0 z-50 bg-black/50"
    @click="show_{{ $name }} = false"
></div>

<!-- Modal Panel -->
<div
    x-show="show_{{ $name }}"
    x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="opacity-0 scale-95"
    x-transition:enter-end="opacity-100 scale-100"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100 scale-100"
    x-transition:leave-end="opacity-0 scale-95"
    class="fixed inset-0 z-50 flex items-center justify-center p-4 pointer-events-none"
>
    <div class="w-full {{ $maxWidthClass }} bg-dark-900 border border-white/[0.08] rounded-2xl shadow-2xl pointer-events-auto" style="background-color: #0f1629;" @click.stop>
        <!-- Header -->
        <div class="flex items-center justify-between px-6 py-4 border-b border-white/[0.08]">
            <h3 class="text-lg font-semibold text-white">{{ $title }}</h3>
            <button
                @click="show_{{ $name }} = false"
                class="flex items-center justify-center w-8 h-8 rounded-lg text-gray-400 hover:text-white hover:bg-white/[0.08] transition-colors"
                aria-label="Close modal"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Body -->
        <div class="px-6 py-4 max-h-[80vh] overflow-y-auto">
            {{ $slot }}
        </div>
    </div>
</div>
