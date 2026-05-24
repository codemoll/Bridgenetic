@if(session('success') || session('error'))
<div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
     x-transition:enter="transition ease-out duration-300"
     x-transition:enter-start="opacity-0 translate-x-4"
     x-transition:enter-end="opacity-100 translate-x-0"
     x-transition:leave="transition ease-in duration-200"
     x-transition:leave-start="opacity-100 translate-x-0"
     x-transition:leave-end="opacity-0 translate-x-4"
     class="fixed top-4 right-4 z-50 min-w-[320px] max-w-md">

    @if(session('success'))
    <div class="bg-dark-800 bg-[#1a1f2e] border border-white/[0.08] border-l-4 border-l-green-500 rounded-xl shadow-2xl p-4 flex items-start space-x-3">
        <div class="flex-shrink-0">
            <i class="fas fa-check-circle text-green-500 text-lg mt-0.5"></i>
        </div>
        <div class="flex-1 min-w-0">
            <p class="text-sm font-medium text-green-400">Success</p>
            <p class="text-sm text-gray-300 mt-0.5">{{ session('success') }}</p>
        </div>
        <button @click="show = false" class="flex-shrink-0 text-gray-400 hover:text-gray-200 transition" aria-label="Dismiss notification">
            <i class="fas fa-times"></i>
        </button>
    </div>
    @endif

    @if(session('error'))
    <div class="bg-dark-800 bg-[#1a1f2e] border border-white/[0.08] border-l-4 border-l-red-500 rounded-xl shadow-2xl p-4 flex items-start space-x-3">
        <div class="flex-shrink-0">
            <i class="fas fa-exclamation-circle text-red-500 text-lg mt-0.5"></i>
        </div>
        <div class="flex-1 min-w-0">
            <p class="text-sm font-medium text-red-400">Error</p>
            <p class="text-sm text-gray-300 mt-0.5">{{ session('error') }}</p>
        </div>
        <button @click="show = false" class="flex-shrink-0 text-gray-400 hover:text-gray-200 transition" aria-label="Dismiss notification">
            <i class="fas fa-times"></i>
        </button>
    </div>
    @endif

</div>
@endif
