@props([
    'title' => null,
    'subtitle' => null,
])

<section {{ $attributes->class(['portal-panel']) }}>
    @if($title || $subtitle || isset($actions) || isset($meta))
        <div class="portal-panel-header">
            <div class="min-w-0">
                @if($title)
                    <h2 class="portal-panel-title">{{ $title }}</h2>
                @endif

                @if($subtitle)
                    <p class="portal-panel-subtitle">{{ $subtitle }}</p>
                @endif
            </div>

            @if(isset($actions) || isset($meta))
                <div class="portal-panel-actions">
                    {{ $meta ?? '' }}
                    {{ $actions ?? '' }}
                </div>
            @endif
        </div>
    @endif

    <div class="portal-panel-content">
        {{ $slot }}
    </div>
</section>
