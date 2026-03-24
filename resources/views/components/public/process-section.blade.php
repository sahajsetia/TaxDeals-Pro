@props([
    'title' => 'How it works',
    'copy' => 'A clearer client path from intake through delivery.',
    'compact' => false,
    'dark' => false,
])

@php
    $steps = collect(app(\App\Support\PublicTrustContent::class)->processSteps());

    if ($compact) {
        $steps = $steps->take(4);
    }
@endphp

<section class="{{ $dark ? 'public-section-navy' : 'public-section-muted' }}">
    <div class="public-container">
        <div class="{{ $dark ? 'public-section-head-center' : 'public-section-head-center' }}">
            <div class="flex justify-center">
                <div class="mb-4 flex flex-wrap justify-center gap-2">
                    @if($dark)
                        <span class="inline-flex items-center gap-1 rounded-full border border-white/14 bg-white/10 px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.18em] text-white/72">Scope clarity</span>
                        <span class="inline-flex items-center gap-1 rounded-full border border-blue-400/30 bg-blue-500/14 px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.18em] text-blue-300">Document control</span>
                        <span class="inline-flex items-center gap-1 rounded-full border border-emerald-400/30 bg-emerald-500/14 px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.18em] text-emerald-300">Review checkpoints</span>
                        <span class="inline-flex items-center gap-1 rounded-full border border-amber-400/30 bg-amber-500/14 px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.18em] text-amber-300">Visible next steps</span>
                    @else
                        <x-public.badge tone="neutral">Scope clarity</x-public.badge>
                        <x-public.badge tone="info">Document control</x-public.badge>
                        <x-public.badge tone="success">Review checkpoints</x-public.badge>
                        <x-public.badge tone="warning">Visible next steps</x-public.badge>
                    @endif
                </div>
            </div>
            <h2 class="{{ $dark ? 'public-title-light' : 'public-title' }}">{{ $title }}</h2>
            <p class="{{ $dark ? 'public-copy-light' : 'public-copy' }}">{{ $copy }}</p>
        </div>

        <div class="mt-10 {{ $compact ? 'grid gap-4 md:grid-cols-2 xl:grid-cols-4' : 'grid gap-4 md:grid-cols-2 xl:grid-cols-3' }}">
            @foreach($steps as $step)
                <div class="{{ $dark ? 'public-process-step-dark' : 'public-process-step' }}">
                    <div class="inline-flex rounded-full border {{ $dark ? 'border-blue-400/30 bg-blue-500/14 text-blue-300' : 'border-blue-200 bg-blue-50 text-blue-700' }} px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.18em]">{{ $step['step'] }}</div>
                    <h3 class="mt-4 text-lg font-semibold tracking-tight {{ $dark ? 'text-white' : 'text-slate-950' }}">{{ $step['title'] }}</h3>
                    <p class="mt-3 text-sm leading-7 {{ $dark ? 'text-white/68' : 'text-slate-600' }}">{{ $step['copy'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>
