@props([
    'title' => '',
    'breadcrumbs' => [],
])

<div {{ $attributes->merge(['class' => 'bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl p-5 mb-6']) }}>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        {{-- Left: Title & Breadcrumbs --}}
        <div>
            @if(count($breadcrumbs) > 0)
                <nav class="flex items-center text-sm text-gray-400 mb-2" aria-label="Breadcrumb">
                    <ol class="flex items-center space-x-1">
                        @foreach($breadcrumbs as $index => $crumb)
                            <li class="flex items-center">
                                @if($index > 0)
                                    <i class="fa-solid fa-chevron-right text-[10px] text-gray-600 mx-2"></i>
                                @endif

                                @if(!empty($crumb['url']) && !$loop->last)
                                    <a href="{{ $crumb['url'] }}" class="text-gray-400 hover:text-white transition-colors duration-150">
                                        {{ $crumb['label'] }}
                                    </a>
                                @else
                                    <span class="text-gray-300">{{ $crumb['label'] }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </nav>
            @endif

            <h1 class="text-2xl font-bold text-white font-display">{{ $title }}</h1>
        </div>

        {{-- Right: Action Buttons --}}
        @if(isset($actions))
            <div class="flex items-center gap-3">
                {{ $actions }}
            </div>
        @endif
    </div>
</div>
