@props([
    'title' => 'Trust, tooling context, and operating discipline',
    'copy' => 'Restore the trust signals clients expect, but in a cleaner structure than the older site.',
    'compact' => false,
    'showAi' => true,
    'serviceLine' => null,
    'softwareLimit' => null,
    'industryLimit' => null,
    'signalLimit' => null,
])

@php
    $trust = app(\App\Support\PublicTrustContent::class);
    $softwareCategories = collect($trust->softwareCategories($serviceLine));
    $industryGroups = collect($trust->industryGroups($serviceLine));
    $signals = collect($trust->trustSignals($serviceLine));
    $allSoftwareCategories = collect($trust->softwareCategories());
    $allIndustryGroups = collect($trust->industryGroups());
    $allSignals = collect($trust->trustSignals());

    if ($compact) {
        if ($serviceLine) {
            if ($softwareCategories->count() < 4) {
                $softwareCategories = $softwareCategories->concat(
                    $allSoftwareCategories
                        ->reject(fn (array $category) => $softwareCategories->contains('title', $category['title']))
                        ->take(4 - $softwareCategories->count())
                );
            }

            if ($industryGroups->count() < 3) {
                $industryGroups = $industryGroups->concat(
                    $allIndustryGroups
                        ->reject(fn (array $group) => $industryGroups->contains('title', $group['title']))
                        ->take(3 - $industryGroups->count())
                );
            }

            if ($signals->count() < 5) {
                $signals = $signals->concat(
                    $allSignals
                        ->reject(fn (array $signal) => $signals->contains('title', $signal['title']))
                        ->take(5 - $signals->count())
                );
            }
        }

        $softwareCategories = $softwareCategories
            ->take($softwareLimit ?? 4)
            ->map(function (array $category): array {
                $category['items'] = array_slice($category['items'], 0, 4);

                return $category;
            });

        $industryGroups = $industryGroups->take($industryLimit ?? 3)->map(function (array $group): array {
            $group['items'] = array_slice($group['items'], 0, 4);

            return $group;
        });

        $signals = $signals->take($signalLimit ?? 5);
    } else {
        if ($softwareLimit) {
            $softwareCategories = $softwareCategories
                ->take($softwareLimit)
                ->map(function (array $category): array {
                    $category['items'] = array_slice($category['items'], 0, 5);

                    return $category;
                });
        }

        if ($industryLimit) {
            $industryGroups = $industryGroups->take($industryLimit);
        }

        if ($signalLimit) {
            $signals = $signals->take($signalLimit);
        }
    }

    $softwareFamilies = $softwareCategories->count();
    $softwareItemCount = $softwareCategories->sum(fn (array $category) => count($category['items']));
    $industryProfileCount = $industryGroups->sum(fn (array $group) => count($group['items']));
    $ai = $trust->aiPositioning();
@endphp

{{-- Summary stats band — dark visual break --}}
<section class="public-section-dark">
    <div class="public-container">
        <div class="public-section-head-center">
            <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-white/55">Platform depth</p>
            <h2 class="public-title-light">{{ $title }}</h2>
            <p class="public-copy-light">{{ $copy }}</p>
        </div>

        <div class="mt-10 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-[1.35rem] border border-white/10 bg-white/6 p-5">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-white/55">Platform families</p>
                <div class="mt-3 text-3xl font-semibold tracking-tight text-white">{{ $softwareFamilies }}</div>
                <p class="mt-2 text-sm leading-6 text-white/62">Grouped around accounting, tax, document delivery, operational control, and assistive intelligence.</p>
            </div>
            <div class="rounded-[1.35rem] border border-white/10 bg-white/6 p-5">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-white/55">Named tools and layers</p>
                <div class="mt-3 text-3xl font-semibold tracking-tight text-white">{{ $softwareItemCount }}</div>
                <p class="mt-2 text-sm leading-6 text-white/62">A materially fuller operating stack than a token logo strip or a vague "software we use" claim.</p>
            </div>
            <div class="rounded-[1.35rem] border border-white/10 bg-white/6 p-5">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-white/55">Industry profiles</p>
                <div class="mt-3 text-3xl font-semibold tracking-tight text-white">{{ $industryProfileCount }}</div>
                <p class="mt-2 text-sm leading-6 text-white/62">Coverage broad enough for buyers to quickly recognize the kinds of firms and cases already supported.</p>
            </div>
            <div class="rounded-[1.35rem] border border-white/10 bg-white/6 p-5">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-white/55">Control layers</p>
                <div class="mt-3 text-3xl font-semibold tracking-tight text-white">{{ $signals->count() + count($ai['stages']) }}</div>
                <p class="mt-2 text-sm leading-6 text-white/62">Professional safeguards, review checkpoints, and AI-assisted workflow layers presented in plain English.</p>
            </div>
        </div>
    </div>
</section>

{{-- AI band — kept as a visual statement moment --}}
@if($showAi)
    <section class="public-section-tight">
        <div class="public-container">
            <div class="public-ai-band">
                <div class="public-ai-grid">
                    <div>
                        <p class="public-ai-kicker">{{ $ai['kicker'] }}</p>
                        <h3 class="public-ai-title">{{ $ai['title'] }}</h3>
                        <p class="public-ai-copy">{{ $ai['copy'] }}</p>

                        <div class="mt-6 grid gap-3 md:grid-cols-3">
                            @foreach($ai['highlights'] as $highlight)
                                <div class="public-ai-chip">{{ $highlight }}</div>
                            @endforeach
                        </div>

                        <div class="mt-5 flex flex-wrap gap-2">
                            @foreach($ai['guardrails'] as $guardrail)
                                <span class="public-ai-guardrail">{{ $guardrail }}</span>
                            @endforeach
                        </div>
                    </div>

                    <div class="public-ai-console">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-white/68">How the AI layer helps</p>
                                <h4 class="mt-2 text-xl font-semibold tracking-tight text-white">Built into the workflow, not bolted on as marketing copy.</h4>
                            </div>
                            <x-public.badge tone="neutral">Assistive only</x-public.badge>
                        </div>

                        <div class="mt-5 space-y-3">
                            @foreach($ai['stages'] as $stage)
                                <div class="public-ai-stage">
                                    <div class="public-ai-stage-mark">{{ $stage['mark'] }}</div>
                                    <div>
                                        <div class="text-sm font-semibold text-white">{{ $stage['title'] }}</div>
                                        <p class="mt-1 text-sm leading-6 text-white/74">{{ $stage['copy'] }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <p class="mt-5 text-xs leading-6 text-white/68">{{ $ai['note'] }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endif

{{-- Software + Industries — muted background section --}}
<section class="public-section-muted">
    <div class="public-container">
        <div class="grid gap-8 xl:grid-cols-[minmax(0,1.08fr)_minmax(0,0.92fr)]">
            <div class="space-y-6">
                <div>
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                        <div class="min-w-0">
                            <p class="public-section-kicker">Software, platforms, and workflow layers</p>
                            <h3 class="mt-3 text-2xl font-semibold tracking-tight text-slate-950">A deeper technology wall that shows how the work actually gets done.</h3>
                        </div>
                        <x-public.badge tone="neutral">Used within client and firm environments</x-public.badge>
                    </div>

                    <div class="public-tech-category-grid">
                        @foreach($softwareCategories as $category)
                            <div class="public-tech-category">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="text-[11px] font-semibold uppercase tracking-[0.18em] text-blue-700">{{ $category['mark'] }} · {{ $category['title'] }}</div>
                                        <h4 class="mt-2 text-lg font-semibold tracking-tight text-slate-950">{{ $category['title'] }}</h4>
                                    </div>
                                    <x-public.badge tone="neutral">{{ count($category['items']) }} layers</x-public.badge>
                                </div>

                                <p class="mt-3 text-sm leading-6 text-slate-600">{{ $category['copy'] }}</p>

                                <div class="public-tech-pill-grid">
                                    @foreach($category['items'] as $item)
                                        <div class="public-tech-pill">
                                            <div class="public-tech-pill-mark">{{ $item['short'] }}</div>
                                            <div class="min-w-0">
                                                <div class="truncate text-sm font-semibold text-slate-900">{{ $item['name'] }}</div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <p class="mt-4 text-xs leading-5 text-slate-500">{{ $trust->softwareDisclaimer() }}</p>
                </div>
            </div>

            <div class="space-y-6">
                <div>
                    <p class="public-section-kicker">Industries and client profiles</p>
                    <h3 class="mt-3 text-2xl font-semibold tracking-tight text-slate-950">Grouped more like a premium capability map than a thin audience list.</h3>

                    <div class="public-industry-grid">
                        @foreach($industryGroups as $group)
                            <div class="public-industry-card">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="text-[11px] font-semibold uppercase tracking-[0.18em] text-red-600">{{ $group['mark'] }}</div>
                                        <h4 class="mt-2 text-lg font-semibold tracking-tight text-slate-950">{{ $group['title'] }}</h4>
                                    </div>
                                    <x-public.badge tone="neutral">{{ count($group['items']) }} profiles</x-public.badge>
                                </div>
                                <p class="mt-3 text-sm leading-6 text-slate-600">{{ $group['copy'] }}</p>
                                <div class="mt-4 flex flex-wrap gap-2">
                                    @foreach($group['items'] as $item)
                                        <span class="public-industry-pill">{{ $item }}</span>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Trust signals --}}
<section class="public-section">
    <div class="public-container">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <p class="public-section-kicker">Trust, compliance, and control</p>
                <h3 class="mt-3 text-2xl font-semibold tracking-tight text-slate-950">The safeguards behind delivery, filing, and ongoing client work.</h3>
            </div>
            <x-public.badge tone="info">Audit-first language, not empty claims</x-public.badge>
        </div>

        <div class="public-trust-signal-grid">
            @foreach($signals as $signal)
                <div class="public-signal-card">
                    <div class="flex items-start gap-4">
                        <div @class([
                            'public-signal-mark',
                            'bg-blue-50 text-blue-700' => ($signal['tone'] ?? 'info') === 'info',
                            'bg-emerald-50 text-emerald-700' => ($signal['tone'] ?? null) === 'success',
                            'bg-amber-50 text-amber-700' => ($signal['tone'] ?? null) === 'warning',
                            'bg-slate-100 text-slate-700' => ($signal['tone'] ?? null) === 'neutral',
                        ])>
                            {{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold tracking-tight text-slate-950">{{ $signal['title'] }}</h3>
                            <p class="mt-2 text-sm leading-7 text-slate-600">{{ $signal['copy'] }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
