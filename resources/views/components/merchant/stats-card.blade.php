@props([
    'icon' => 'fa-solid fa-chart-line',
    'label' => '',
    'value' => '',
    'change' => null,
])

@php
    $isPositiveChange = $change && str_starts_with($change, '+');
    $isNegativeChange = $change && str_starts_with($change, '-');
@endphp

<div {{ $attributes->merge(['class' => 'bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl p-5']) }}>
    <div class="flex items-center justify-between mb-3">
        <div class="flex items-center justify-center w-10 h-10 rounded-lg bg-purple-500/10">
            <i class="{{ $icon }} text-purple-400 text-sm"></i>
        </div>

        @if($change)
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $isPositiveChange ? 'bg-green-500/10 text-green-400' : ($isNegativeChange ? 'bg-red-500/10 text-red-400' : 'bg-gray-500/10 text-gray-400') }}">
                @if($isPositiveChange)
                    <i class="fa-solid fa-arrow-up text-[10px] mr-1"></i>
                @elseif($isNegativeChange)
                    <i class="fa-solid fa-arrow-down text-[10px] mr-1"></i>
                @endif
                {{ $change }}
            </span>
        @endif
    </div>

    <p class="text-sm text-gray-400 mb-1">{{ $label }}</p>
    <p class="text-xl font-bold text-white">{{ $value }}</p>
</div>
