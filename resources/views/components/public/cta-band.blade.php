@props([
    'kicker' => 'Ready to get started?',
    'title',
    'copy',
    'primaryHref',
    'primaryLabel',
    'secondaryHref' => null,
    'secondaryLabel' => null,
])

<section {{ $attributes->class(['public-cta-band']) }}>
    <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.22em] text-white/60">{{ $kicker }}</p>
            <h2 class="mt-4 text-3xl font-semibold tracking-tight md:text-4xl lg:text-[2.65rem]" style="line-height: 1.08">{{ $title }}</h2>
            <p class="mt-5 max-w-2xl text-[0.96rem] leading-7 text-white/78">{{ $copy }}</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ $primaryHref }}" class="public-button public-button-ghost border-white/30 bg-white text-red-700 hover:bg-red-50">{{ $primaryLabel }}</a>
            @if($secondaryHref && $secondaryLabel)
                <a href="{{ $secondaryHref }}" class="public-button public-button-secondary border-white/30 bg-white/12 text-white hover:bg-white/18">{{ $secondaryLabel }}</a>
            @endif
        </div>
    </div>
</section>
