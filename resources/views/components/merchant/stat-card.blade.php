@props([
    'title' => '',
    'value' => '',
    'icon' => 'fa-solid fa-chart-line',
    'trend' => null,
    'color' => 'purple',
])

@php
    $colorClasses = [
        'purple' => ['bg' => 'bg-purple-500/10', 'text' => 'text-purple-400'],
        'blue'   => ['bg' => 'bg-blue-500/10', 'text' => 'text-blue-400'],
        'green'  => ['bg' => 'bg-green-500/10', 'text' => 'text-green-400'],
        'cyan'   => ['bg' => 'bg-cyan-500/10', 'text' => 'text-cyan-400'],
        'red'    => ['bg' => 'bg-red-500/10', 'text' => 'text-red-400'],
    ];

    $bgClass = $colorClasses[$color]['bg'] ?? $colorClasses['purple']['bg'];
    $textClass = $colorClasses[$color]['text'] ?? $colorClasses['purple']['text'];

    $isPositiveTrend = $trend && str_starts_with($trend, '+');
    $isNegativeTrend = $trend && str_starts_with($trend, '-');
@endphp

<div {{ $attributes->merge(['class' => 'bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl p-6']) }}>
    <div class="flex items-center justify-between mb-4">
        <div class="flex items-center justify-center w-10 h-10 rounded-full {{ $bgClass }}">
            <i class="{{ $icon }} {{ $textClass }}"></i>
        </div>

        @if($trend)
            <span class="text-sm font-medium {{ $isPositiveTrend ? 'text-green-400' : ($isNegativeTrend ? 'text-red-400' : 'text-gray-400') }}">
                {{ $trend }}
            </span>
        @endif
    </div>

    <p class="text-sm text-gray-400 mb-1">{{ $title }}</p>
    <p class="text-2xl font-bold text-white">{{ $value }}</p>
</div>
