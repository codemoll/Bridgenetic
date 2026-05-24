@props([
    'csvUrl' => null,
    'pdfUrl' => null,
])

@if($csvUrl || $pdfUrl)
<div x-data="{ open: false }" @click.outside="open = false" class="relative inline-block">
    {{-- Export Button --}}
    <button
        @click="open = !open"
        type="button"
        class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-300 bg-white/[0.05] border border-white/[0.08] rounded-lg hover:bg-white/[0.08] hover:text-white transition-colors duration-150"
    >
        <i class="fa-solid fa-download text-xs mr-2"></i>
        Export
        <i
            class="fa-solid fa-chevron-down text-[10px] ml-2 transition-transform duration-200"
            :class="{ 'rotate-180': open }"
        ></i>
    </button>

    {{-- Dropdown Menu --}}
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
        x-cloak
        class="absolute right-0 z-50 mt-2 w-44 origin-top-right bg-gray-900/95 backdrop-blur-xl border border-white/[0.08] rounded-xl shadow-xl overflow-hidden"
    >
        <div class="py-1">
            @if($csvUrl)
                <a
                    href="{{ $csvUrl }}"
                    @click="open = false"
                    class="flex items-center px-4 py-2.5 text-sm text-gray-300 hover:bg-white/[0.05] hover:text-white transition-colors duration-150"
                >
                    <i class="fa-solid fa-file-csv text-green-400 text-sm w-5"></i>
                    <span class="ml-2">Export as CSV</span>
                </a>
            @endif

            @if($pdfUrl)
                <a
                    href="{{ $pdfUrl }}"
                    @click="open = false"
                    class="flex items-center px-4 py-2.5 text-sm text-gray-300 hover:bg-white/[0.05] hover:text-white transition-colors duration-150"
                >
                    <i class="fa-solid fa-file-pdf text-red-400 text-sm w-5"></i>
                    <span class="ml-2">Export as PDF</span>
                </a>
            @endif
        </div>
    </div>
</div>
@endif
