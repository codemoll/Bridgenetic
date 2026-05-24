@props([
    'title' => 'Filters',
    'action' => null,
])

<div x-data="{ open: false }" {{ $attributes->merge(['class' => 'bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl mb-6']) }}>
    {{-- Toggle Button --}}
    <button
        @click="open = !open"
        type="button"
        class="flex items-center justify-between w-full px-5 py-4 text-left"
    >
        <div class="flex items-center gap-2">
            <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-purple-500/10">
                <i class="fa-solid fa-filter text-purple-400 text-sm"></i>
            </div>
            <span class="text-sm font-medium text-gray-300">{{ $title }}</span>
        </div>

        <i
            class="fa-solid fa-chevron-down text-gray-400 text-xs transition-transform duration-200"
            :class="{ 'rotate-180': open }"
        ></i>
    </button>

    {{-- Collapsible Filter Content --}}
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-2"
        x-cloak
        class="border-t border-white/[0.08]"
    >
        <div class="px-5 py-4">
            {{-- Filter Inputs Slot --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
                {{ $slot }}
            </div>

            {{-- Action Buttons --}}
            <div class="flex items-center justify-end gap-3 pt-3 border-t border-white/[0.06]">
                @if($action)
                    <a
                        href="{{ $action }}"
                        class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-400 hover:text-white transition-colors duration-150"
                    >
                        <i class="fa-solid fa-times text-xs mr-2"></i>
                        Clear Filters
                    </a>
                @else
                    <button
                        type="reset"
                        class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-400 hover:text-white transition-colors duration-150"
                    >
                        <i class="fa-solid fa-times text-xs mr-2"></i>
                        Clear Filters
                    </button>
                @endif

                <button
                    type="submit"
                    class="inline-flex items-center px-5 py-2 text-sm font-medium text-white bg-purple-600 hover:bg-purple-500 rounded-lg transition-colors duration-150"
                >
                    <i class="fa-solid fa-check text-xs mr-2"></i>
                    Apply
                </button>
            </div>
        </div>
    </div>
</div>
