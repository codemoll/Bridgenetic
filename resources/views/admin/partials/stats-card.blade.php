{{--
    Stats Card Component - PayBridge Design
    Usage: @include('admin.partials.stats-card', [
        'title' => 'Total Volume (This Week)',
        'value' => '₦245,670,250.00',
        'icon'  => 'fas fa-chart-line',
        'color' => 'blue',
        'trend' => 12.4,
        'trendLabel' => 'from last week',
        'subtitle' => null,
    ])
--}}

@php
    $colorClasses = [
        'blue'   => ['bg' => 'bg-blue-100 dark:bg-blue-900/30', 'text' => 'text-blue-600 dark:text-blue-400'],
        'green'  => ['bg' => 'bg-green-100 dark:bg-green-900/30', 'text' => 'text-green-600 dark:text-green-400'],
        'purple' => ['bg' => 'bg-purple-100 dark:bg-purple-900/30', 'text' => 'text-purple-600 dark:text-purple-400'],
        'yellow' => ['bg' => 'bg-amber-100 dark:bg-amber-900/30', 'text' => 'text-amber-600 dark:text-amber-400'],
        'amber'  => ['bg' => 'bg-amber-100 dark:bg-amber-900/30', 'text' => 'text-amber-600 dark:text-amber-400'],
        'red'    => ['bg' => 'bg-red-100 dark:bg-red-900/30', 'text' => 'text-red-600 dark:text-red-400'],
        'indigo' => ['bg' => 'bg-indigo-100 dark:bg-indigo-900/30', 'text' => 'text-indigo-600 dark:text-indigo-400'],
        'teal'   => ['bg' => 'bg-teal-100 dark:bg-teal-900/30', 'text' => 'text-teal-600 dark:text-teal-400'],
        'orange' => ['bg' => 'bg-orange-100 dark:bg-orange-900/30', 'text' => 'text-orange-600 dark:text-orange-400'],
        'cyan'   => ['bg' => 'bg-cyan-100 dark:bg-cyan-900/30', 'text' => 'text-cyan-600 dark:text-cyan-400'],
    ];

    $borderColors = [
        'blue'   => 'border-l-blue-500',
        'green'  => 'border-l-green-500',
        'purple' => 'border-l-purple-500',
        'yellow' => 'border-l-amber-500',
        'amber'  => 'border-l-amber-500',
        'red'    => 'border-l-red-500',
        'indigo' => 'border-l-indigo-500',
        'teal'   => 'border-l-teal-500',
        'orange' => 'border-l-orange-500',
        'cyan'   => 'border-l-cyan-500',
    ];

    $iconBg = $colorClasses[$color]['bg'] ?? $colorClasses['blue']['bg'];
    $iconText = $colorClasses[$color]['text'] ?? $colorClasses['blue']['text'];
    $borderColor = $borderColors[$color] ?? 'border-l-blue-500';
@endphp

<div class="bg-white dark:bg-gray-800 rounded-xl p-5 shadow-sm border border-gray-100 dark:border-gray-700 border-l-4 {{ $borderColor }}">
    <div class="flex items-start gap-3">
        {{-- Colored circle icon --}}
        <div class="w-12 h-12 rounded-full flex items-center justify-center flex-shrink-0 {{ $iconBg }}">
            <i class="{{ $icon }} text-lg {{ $iconText }}"></i>
        </div>
        <div class="flex-1 min-w-0">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400 truncate">{{ $title }}</p>
            <p class="text-lg font-bold text-gray-900 dark:text-white mt-0.5 truncate">{{ $value }}</p>
        </div>
    </div>

    {{-- Trend or subtitle --}}
    <div class="mt-3 pt-3 border-t border-gray-100 dark:border-gray-700">
        @if(isset($trend) && $trend !== null)
            @if($trend >= 0)
                <span class="inline-flex items-center text-xs font-medium text-green-600 dark:text-green-400">
                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"/>
                    </svg>
                    {{ number_format(abs($trend), 1) }}% {{ $trendLabel ?? 'from last week' }}
                </span>
            @else
                <span class="inline-flex items-center text-xs font-medium text-red-600 dark:text-red-400">
                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"/>
                    </svg>
                    {{ number_format(abs($trend), 1) }}% {{ $trendLabel ?? 'from last week' }}
                </span>
            @endif
        @elseif(isset($subtitle) && $subtitle)
            <span class="text-xs text-gray-500 dark:text-gray-400">{{ $subtitle }}</span>
        @endif
    </div>
</div>
