@props([
    'title' => null,
    'copy' => null,
])

<section {{ $attributes->class(['public-panel']) }}>
    @if($title || $copy || isset($actions) || isset($meta))
        <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                @if($title)
                    <h2 class="public-card-title">{{ $title }}</h2>
                @endif

                @if($copy)
                    <p class="public-card-copy">{{ $copy }}</p>
                @endif
            </div>

            @if(isset($actions) || isset($meta))
                <div class="flex flex-wrap items-center gap-2">
                    {{ $meta ?? '' }}
                    {{ $actions ?? '' }}
                </div>
            @endif
        </div>
    @endif

    {{ $slot }}
</section>
