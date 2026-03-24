@props([
    'title' => null,
    'subtitle' => null,
])

<section {{ $attributes->class(['backend-panel']) }}>
    @if($title || $subtitle || isset($actions) || isset($meta))
        <div class="backend-panel-header">
            <div class="min-w-0">
                @if($title)
                    <h2 class="backend-panel-title">{{ $title }}</h2>
                @endif

                @if($subtitle)
                    <p class="backend-panel-subtitle">{{ $subtitle }}</p>
                @endif
            </div>

            @if(isset($actions) || isset($meta))
                <div class="backend-panel-actions">
                    {{ $meta ?? '' }}
                    {{ $actions ?? '' }}
                </div>
            @endif
        </div>
    @endif

    <div class="backend-panel-content">
        {{ $slot }}
    </div>
</section>
