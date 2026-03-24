@props([
    'href' => null,
    'interactive' => true,
])

@php
    $tag = $href ? 'a' : 'div';
    $baseClasses = 'backend-panel-subtle flex items-start justify-between gap-3';
    $interactiveClasses = $interactive && $href ? 'hover:bg-[rgba(17,24,39,0.72)] transition-colors' : '';
@endphp

<{{ $tag }}
    @if($href) href="{{ $href }}" @endif
    {{ $attributes->class([$baseClasses, $interactiveClasses]) }}
>
    <div class="min-w-0 flex-1">
        @if(isset($eyebrow) || isset($badges))
            <div class="flex items-center gap-2 flex-wrap">
                {{ $eyebrow ?? '' }}
                {{ $badges ?? '' }}
            </div>
        @endif

        @if(isset($title))
            <div class="mt-2 text-sm font-medium text-white">
                {{ $title }}
            </div>
        @endif

        @if(isset($meta))
            <div class="mt-1 text-[11px] text-gray-500">
                {{ $meta }}
            </div>
        @endif

        @if(isset($detail))
            <div class="mt-1 text-[11px] text-gray-400">
                {{ $detail }}
            </div>
        @endif
    </div>

    @if(isset($trailing))
        <div class="shrink-0 text-right">
            {{ $trailing }}
        </div>
    @endif
</{{ $tag }}>
