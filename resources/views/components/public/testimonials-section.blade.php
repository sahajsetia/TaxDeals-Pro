@props([
    'title' => 'What clients say',
    'copy' => 'Representative proof from the kinds of firms and clients we support.',
    'serviceLine' => null,
    'limit' => 3,
    'featuredOnly' => false,
])

@php
    $testimonials = collect();
    $trust = app(\App\Support\PublicTrustContent::class);
    $proofHighlights = collect($trust->proofHighlights());

    if (\Illuminate\Support\Facades\Schema::hasTable('testimonials')) {
        $baseQuery = \App\Models\Testimonial::query()
            ->published()
            ->when($featuredOnly, fn ($query) => $query->featured())
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderByDesc('published_at');

        if ($serviceLine) {
            $filtered = (clone $baseQuery)
                ->where(function ($query) use ($serviceLine) {
                    $query->where('service_line', $serviceLine)
                        ->orWhereNull('service_line')
                        ->orWhere('service_line', 'general');
                })
                ->take($limit)
                ->get();

            if ($filtered->isEmpty()) {
                $testimonials = $baseQuery->take($limit)->get();
            } else {
                $remaining = max(0, $limit - $filtered->count());

                if ($remaining > 0) {
                    $fallback = (clone $baseQuery)
                        ->whereNotIn('id', $filtered->pluck('id'))
                        ->take($remaining)
                        ->get();

                    $testimonials = $filtered->concat($fallback);
                } else {
                    $testimonials = $filtered;
                }
            }
        } else {
            $testimonials = $baseQuery->take($limit)->get();
        }
    }

    $panelTitle = $testimonials->isNotEmpty() ? $title : 'Operational proof and trust signals';
    $panelCopy = $testimonials->isNotEmpty()
        ? $copy
        : 'Published client stories can stay selective. The section below still surfaces the operating proof buyers need to evaluate the firm with confidence.';
@endphp

@if($testimonials->isNotEmpty() || $proofHighlights->isNotEmpty())
    <section class="public-section">
        <div class="public-container">
            <div class="public-section-head-center">
                <p class="public-section-kicker">{{ $testimonials->isNotEmpty() ? 'Client proof' : 'Operational proof' }}</p>
                <h2 class="public-title">{{ $panelTitle }}</h2>
                <p class="public-copy">{{ $panelCopy }}</p>
            </div>

            @if($testimonials->isNotEmpty())
                <div class="mt-10 public-proof-grid public-proof-grid-featured">
                    @foreach($testimonials as $testimonial)
                        <div @class([
                            'public-proof-card',
                            'xl:col-span-2' => $loop->first && $testimonials->count() > 2,
                        ])>
                            <div class="flex items-start justify-between gap-4">
                                <div class="flex items-center gap-3">
                                    @if($testimonial->photo_url)
                                        <img src="{{ $testimonial->photo_url }}" alt="{{ $testimonial->client_name }}" class="h-12 w-12 rounded-2xl object-cover" />
                                    @else
                                        <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-50 text-sm font-semibold text-blue-700">{{ $testimonial->initials }}</div>
                                    @endif

                                    <div class="min-w-0">
                                        <div class="text-sm font-semibold text-slate-900">{{ $testimonial->client_name }}</div>
                                        <div class="mt-1 text-xs uppercase tracking-[0.14em] text-slate-500">{{ $testimonial->client_title }}</div>
                                    </div>
                                </div>

                                <div class="flex items-center gap-1 text-amber-500">
                                    @for($i = 1; $i <= $testimonial->rating; $i++)
                                        <span>★</span>
                                    @endfor
                                    @for($i = $testimonial->rating + 1; $i <= 5; $i++)
                                        <span class="text-slate-300">★</span>
                                    @endfor
                                </div>
                            </div>

                            @if($testimonial->headline)
                                <p class="mt-4 text-[11px] font-semibold uppercase tracking-[0.16em] text-slate-500">{{ $testimonial->headline }}</p>
                            @endif

                            <p class="mt-3 text-sm leading-7 text-slate-700">"{{ $testimonial->quote }}"</p>

                            <div class="mt-5 flex flex-wrap gap-2">
                                @if($testimonial->service_line_label)
                                    <x-public.badge tone="info">{{ $testimonial->service_line_label }}</x-public.badge>
                                @endif
                                @if($testimonial->location_label)
                                    <x-public.badge tone="neutral">{{ $testimonial->location_label }}</x-public.badge>
                                @endif
                                @if($loop->first)
                                    <x-public.badge tone="success">Featured proof</x-public.badge>
                                @endif
                            </div>

                            @if($testimonial->video_embed_url)
                                <div class="mt-5 overflow-hidden rounded-[1.3rem] border border-slate-200">
                                    <iframe
                                        src="{{ $testimonial->video_embed_url }}"
                                        title="Customer story video"
                                        class="aspect-video w-full"
                                        loading="lazy"
                                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                        allowfullscreen
                                    ></iframe>
                                </div>
                            @elseif($testimonial->video_url)
                                <a href="{{ $testimonial->video_url }}" target="_blank" rel="noopener noreferrer" class="mt-5 inline-flex text-sm font-medium text-blue-700 hover:text-blue-900">
                                    Watch customer story
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif

            @if($proofHighlights->isNotEmpty())
                <div class="mt-10">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <p class="public-section-kicker">Operational proof, in plain language</p>
                            <h3 class="mt-3 text-2xl font-semibold tracking-tight text-slate-950">Trust depth that does not disappear when the testimonial inventory is intentionally selective.</h3>
                        </div>
                        <x-public.badge tone="neutral">Business substance, not filler</x-public.badge>
                    </div>

                    <div class="public-proof-fact-grid">
                        @foreach($proofHighlights as $highlight)
                            <div class="public-proof-fact">
                                <div @class([
                                    'public-signal-mark mb-4',
                                    'bg-blue-50 text-blue-700' => ($highlight['tone'] ?? 'info') === 'info',
                                    'bg-emerald-50 text-emerald-700' => ($highlight['tone'] ?? null) === 'success',
                                    'bg-amber-50 text-amber-700' => ($highlight['tone'] ?? null) === 'warning',
                                    'bg-slate-100 text-slate-700' => ($highlight['tone'] ?? null) === 'neutral',
                                ])>
                                    {{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}
                                </div>
                                <h4 class="text-lg font-semibold tracking-tight text-slate-950">{{ $highlight['title'] }}</h4>
                                <p class="mt-3 text-sm leading-7 text-slate-600">{{ $highlight['copy'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>
@endif
