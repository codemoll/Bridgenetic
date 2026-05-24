@props([
    'icon' => 'fa-solid fa-inbox',
    'title' => 'No data found',
    'message' => 'There are no records to display.',
    'actionUrl' => null,
    'actionLabel' => null,
])

<div {{ $attributes->merge(['class' => 'bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl py-16 px-6']) }}>
    <div class="flex flex-col items-center justify-center text-center max-w-sm mx-auto">
        {{-- Large Icon --}}
        <div class="flex items-center justify-center w-16 h-16 rounded-2xl bg-purple-500/10 mb-5">
            <i class="{{ $icon }} text-purple-400 text-2xl"></i>
        </div>

        {{-- Title --}}
        <h3 class="text-white text-lg font-semibold mb-2">{{ $title }}</h3>

        {{-- Descriptive Message --}}
        <p class="text-gray-400 text-sm leading-relaxed mb-6">{{ $message }}</p>

        {{-- Optional Action Button --}}
        @if($actionUrl && $actionLabel)
            <a href="{{ $actionUrl }}"
               class="inline-flex items-center px-5 py-2.5 rounded-lg text-sm font-medium text-white bg-gradient-to-r from-purple-600 to-blue-500 hover:opacity-90 transition-opacity">
                {{ $actionLabel }}
            </a>
        @endif
    </div>
</div>
