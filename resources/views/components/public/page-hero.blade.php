@props([
    'kicker' => null,
    'title',
    'copy' => null,
    'primaryHref' => null,
    'primaryLabel' => null,
    'secondaryHref' => null,
    'secondaryLabel' => null,
    'tone' => 'default',
])

@php
    $heroClass = $tone === 'accent'
        ? 'public-hero bg-[linear-gradient(135deg,rgba(12,49,96,0.98),rgba(214,40,40,0.92))] text-white border-0'
        : 'public-hero';
    $titleClass = $tone === 'accent' ? 'mt-6 text-4xl font-semibold tracking-tight text-white md:text-5xl' : 'public-title';
    $copyClass = $tone === 'accent' ? 'mt-5 max-w-2xl text-[1.02rem] leading-8 text-white/82' : 'public-copy';
    $kickerClass = $tone === 'accent'
        ? 'inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-4 py-2 text-[11px] font-semibold uppercase tracking-[0.2em] text-white/80'
        : 'public-kicker';
@endphp

<section {{ $attributes->class([$heroClass]) }}>
    <div class="public-hero-grid">
        <div class="public-hero-copy-column">
            @if($kicker)
                <div class="{{ $kickerClass }}">{{ $kicker }}</div>
            @endif
            <h1 class="{{ $titleClass }}">{{ $title }}</h1>
            @if($copy)
                <p class="{{ $copyClass }}">{{ $copy }}</p>
            @endif
            @if(($primaryHref && $primaryLabel) || ($secondaryHref && $secondaryLabel))
                <div class="public-hero-actions">
                    @if($primaryHref && $primaryLabel)
                        <a href="{{ $primaryHref }}" class="{{ $tone === 'accent' ? 'public-button public-button-ghost border-white/20 bg-white text-red-700 hover:bg-red-50' : 'public-button public-button-primary' }}">{{ $primaryLabel }}</a>
                    @endif
                    @if($secondaryHref && $secondaryLabel)
                        <a href="{{ $secondaryHref }}" class="{{ $tone === 'accent' ? 'public-button public-button-secondary border-white/20 bg-white/12 text-white hover:bg-white/18' : 'public-button public-button-ghost' }}">{{ $secondaryLabel }}</a>
                    @endif
                </div>
            @endif

            @isset($footer)
                <div>
                    {{ $footer }}
                </div>
            @endisset
        </div>

        <div class="public-hero-side-column">
            {{ $slot }}
        </div>
    </div>
</section>
