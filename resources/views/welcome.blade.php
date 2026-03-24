<x-layouts.app
    :title="__('IRS-Registered Tax, Accounting & Outsourcing Services for CPA Firms | US Tax Deals')"
    :description="__('US Tax Deals Inc. is an IRS-registered firm providing outsourced accounting, bookkeeping, tax filing, FBAR/FATCA, ITIN, and corporate tax services for CPA firms and businesses across the USA.')">

@push('head')
    <link rel="canonical" href="{{ url('/') }}" />
    <meta name="robots" content="index, follow" />
    <meta name="keywords" content="outsourced accounting services, bookkeeping for CPA firms, tax filing USA, FBAR FATCA compliance, IRS registered tax firm, corporate tax filing, ITIN processing, entity formation, CPA outsourcing, accounting bookkeeping outsourcing" />
@endpush

@php
    $trust = app(\App\Support\PublicTrustContent::class);
    $heroTechnology = collect($trust->softwareCategories())->take(4);
    $heroIndustryChips = collect($trust->industries())->take(8);
    $heroAi = $trust->aiPositioning();
    $serviceCards = [
        [
            'title' => 'Accounting & Bookkeeping',
            'copy' => 'Dedicated back-office accounting, reconciliations, reporting, and cleanup support for CPA firms and growth-stage businesses.',
            'href' => route('accounting-bookkeeping-services'),
            'icon' => asset('images/offer/accounting.svg'),
            'points' => ['Daily bookkeeping coverage', 'Month-end close support', 'Controller-level reporting'],
            'badge' => 'Most requested',
        ],
        [
            'title' => 'Federal & State Tax Filing',
            'copy' => 'Precision individual tax preparation, multi-state returns, amendments, and planning support with a compliance-first process.',
            'href' => route('federal-state-tax'),
            'icon' => asset('images/offer/fedral_state.svg'),
            'points' => ['1040 and state returns', 'Multi-state complexity', 'Planning and amendments'],
            'badge' => null,
        ],
        [
            'title' => 'Corporate Tax & Entity Work',
            'copy' => 'Business filings, entity setup, and ongoing tax compliance for LLCs, partnerships, S corps, and corporations.',
            'href' => route('corporate-tax'),
            'icon' => asset('images/offer/business.svg'),
            'points' => ['1120 / 1120-S / 1065', 'Entity formation support', 'Quarterly compliance'],
            'badge' => null,
        ],
        [
            'title' => 'Tax Representation',
            'copy' => 'Notice handling, audit support, amendments, and representation-related workflows with stronger documentation control.',
            'href' => route('tax-representation'),
            'icon' => asset('images/offer/represent.svg'),
            'points' => ['IRS and state notices', 'Amendments and corrections', 'Case communication'],
            'badge' => null,
        ],
        [
            'title' => 'FBAR / FATCA',
            'copy' => 'Foreign reporting support for U.S. persons and households that need clearer threshold and documentation guidance.',
            'href' => route('fbar-fatca-processing'),
            'icon' => asset('images/offer/fbar.svg'),
            'points' => ['Foreign account review', 'Threshold clarification', 'Cross-border coordination'],
            'badge' => null,
        ],
        [
            'title' => 'ITIN & Compliance Support',
            'copy' => 'ITIN application support, document coordination, and filing-readiness guidance for cross-border families and dependents.',
            'href' => route('itin-processing'),
            'icon' => asset('images/offer/itin.svg'),
            'points' => ['Application and renewal help', 'Documentation path', 'Filing coordination'],
            'badge' => null,
        ],
    ];

    $proofCards = [
        ['label' => 'CPA firms served', 'value' => '40+', 'detail' => 'Long-term outsourcing and filing relationships'],
        ['label' => 'Returns & projects', 'value' => '15K+', 'detail' => 'Tax filings, compliance work, and recurring accounting'],
        ['label' => 'Years in market', 'value' => '10+', 'detail' => 'Operational experience across tax and bookkeeping'],
        ['label' => 'Professionals', 'value' => '50+', 'detail' => 'Dedicated specialists supporting client delivery'],
    ];

@endphp

<div class="public-page">
    {{-- HERO --}}
    <section class="public-section pb-8">
        <div class="public-container">
            <div class="public-hero">
                <div class="public-hero-grid">
                    <div class="public-hero-copy-column">
                        <span class="public-kicker">IRS-registered tax, bookkeeping & compliance partner</span>
                        <h1 class="public-title">Premium tax and accounting operations for firms that need trust, speed, and zero confusion.</h1>
                        <p class="public-copy">
                            US Tax Deals helps CPA firms, businesses, and individual clients handle accounting, bookkeeping, tax filing, FBAR/FATCA, ITIN work, and entity support on a cleaner operational foundation.
                        </p>

                        <div class="public-hero-actions">
                            <a href="{{ route('get-started') }}" class="public-button public-button-primary">Start guided intake</a>
                            <a href="{{ route('refund-estimate') }}" class="public-button public-button-secondary">Get refund estimate</a>
                            <a href="{{ route('contact') }}" class="public-button public-button-ghost">Book consultation</a>
                        </div>

                        <div class="flex flex-wrap gap-3">
                            <x-public.badge tone="success">IRS-registered</x-public.badge>
                            <x-public.badge tone="info">Nationwide support</x-public.badge>
                            <x-public.badge tone="warning">Built for CPA firms</x-public.badge>
                        </div>
                    </div>

                    <div class="public-hero-visual">
                        <div class="public-hero-stack">
                            <div class="public-hero-board public-hero-spotlight">
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                    <div>
                                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-500">Operational depth</p>
                                        <p class="mt-3 text-2xl font-semibold tracking-tight text-slate-950">A premium stack for tax, bookkeeping, filings, document control, and client follow-through.</p>
                                    </div>
                                    <span class="public-mini-chip">{{ $heroAi['kicker'] }}</span>
                                </div>

                                <p class="mt-3 text-sm leading-7 text-slate-600">The site should feel like the business is strong because the business is strong. That means showing the software families, operating controls, industries, and AI-assisted workflow layers that sit behind the client experience.</p>

                                <div class="public-hero-board-grid mt-5">
                                    @foreach($heroTechnology as $category)
                                        <div class="public-hero-metric">
                                            <div class="public-hero-metric-value">{{ count($category['items']) }}</div>
                                            <div class="public-hero-metric-label">{{ $category['title'] }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="grid gap-4 lg:grid-cols-2">
                                <div class="public-panel-subtle">
                                    <p class="public-section-kicker">Software environments</p>
                                    <p class="mt-3 text-sm leading-7 text-slate-600">A fuller mix of accounting, tax-prep, portal, review, and compliance-delivery contexts.</p>
                                    <div class="mt-4 flex flex-wrap gap-2">
                                        @foreach($heroTechnology->flatMap(fn (array $category) => collect($category['items'])->take(2))->take(8) as $tool)
                                            <span class="public-mini-chip">{{ $tool['name'] }}</span>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="public-panel-subtle">
                                    <p class="public-section-kicker">Claude-powered workflow layer</p>
                                    <div class="mt-3 space-y-3">
                                        @foreach(collect($heroAi['stages'])->take(3) as $stage)
                                            <div class="rounded-[1rem] border border-slate-200/80 bg-white/85 px-3 py-3">
                                                <div class="text-xs font-semibold uppercase tracking-[0.16em] text-blue-700">{{ $stage['mark'] }}</div>
                                                <div class="mt-1 text-sm font-semibold text-slate-900">{{ $stage['title'] }}</div>
                                                <div class="mt-1 text-sm leading-6 text-slate-600">{{ $stage['copy'] }}</div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <div class="public-panel-subtle">
                                <p class="public-section-kicker">Industries that recognize themselves quickly</p>
                                <div class="mt-4 flex flex-wrap gap-2">
                                    @foreach($heroIndustryChips->take(6) as $industry)
                                        <span class="public-industry-pill">{{ $industry }}</span>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- PROOF BAR — dark visual statement --}}
    <section class="public-section-dark">
        <div class="public-container">
            <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                @foreach($proofCards as $card)
                    <div class="rounded-[1.35rem] border border-white/10 bg-white/6 p-5 text-center">
                        <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-white/50">{{ $card['label'] }}</p>
                        <p class="mt-2 text-4xl font-semibold tracking-tight text-white">{{ $card['value'] }}</p>
                        <p class="mt-2 text-sm leading-6 text-white/58">{{ $card['detail'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- SERVICES GRID --}}
    <section class="public-section">
        <div class="public-container">
            <div class="public-section-head-center">
                <p class="public-section-kicker">Service lines</p>
                <h2 class="public-title">Full-service coverage across tax, bookkeeping, and compliance.</h2>
                <p class="public-copy">Each service line is built around controlled intake, document discipline, and review-first delivery.</p>
            </div>

            <div class="mt-10 public-grid-3">
                @foreach($serviceCards as $service)
                    <div class="public-service-card">
                        @if($service['badge'])
                            <div class="mb-5">
                                <x-public.badge tone="warning">{{ $service['badge'] }}</x-public.badge>
                            </div>
                        @endif

                        <div class="public-service-icon">
                            <img src="{{ $service['icon'] }}" alt="" class="h-10 w-10 object-contain" loading="lazy" />
                        </div>

                        <h2 class="public-card-title">{{ $service['title'] }}</h2>
                        <p class="public-card-copy">{{ $service['copy'] }}</p>

                        <div class="public-check-list">
                            @foreach($service['points'] as $point)
                                <div class="public-check-item">
                                    <span class="public-check-icon">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </span>
                                    <span>{{ $point }}</span>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-6">
                            <a href="{{ $service['href'] }}" class="public-button public-button-ghost">Explore service</a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ENTRY POINTS — muted background, no panel wrapper --}}
    <section class="public-section-muted">
        <div class="public-container">
            <div class="public-section-head-center">
                <p class="public-section-kicker">Start here</p>
                <h2 class="public-title">Simple entry points into the right operational lane.</h2>
            </div>

            <div class="mt-10 grid gap-5 lg:grid-cols-3">
                <div class="rounded-[1.6rem] border border-slate-200/80 bg-white p-7 shadow-sm">
                    <p class="text-[1.15rem] font-semibold text-slate-900">Guided service intake</p>
                    <p class="mt-3 text-sm leading-7 text-slate-600">Best when you need the right service route first and want the team to direct the next step.</p>
                    <a href="{{ route('get-started') }}" class="public-button public-button-primary mt-5">Start intake</a>
                </div>

                <div class="rounded-[1.6rem] border border-slate-200/80 bg-white p-7 shadow-sm">
                    <p class="text-[1.15rem] font-semibold text-slate-900">Refund estimate request</p>
                    <p class="mt-3 text-sm leading-7 text-slate-600">Best when you already have a paystub or W-2 and want a quick estimate path.</p>
                    <a href="{{ route('refund-estimate') }}" class="public-button public-button-secondary mt-5">Open refund estimate</a>
                </div>

                <div class="rounded-[1.6rem] border border-slate-200/80 bg-white p-7 shadow-sm">
                    <p class="text-[1.15rem] font-semibold text-slate-900">Direct consultation</p>
                    <p class="mt-3 text-sm leading-7 text-slate-600">Best for CPA outsourcing, entity work, and higher-context questions.</p>
                    <a href="{{ route('contact') }}" class="public-button public-button-ghost mt-5">Contact the team</a>
                </div>
            </div>
        </div>
    </section>

    {{-- TRUST SHOWCASE (now multi-section with dark break built in) --}}
    <x-public.trust-showcase
        title="Software depth, industry coverage, compliance posture, and Claude-powered workflow intelligence"
        copy="The homepage now restores that depth in a more substantial, more memorable, more premium structure."
    />

    {{-- TESTIMONIALS --}}
    <x-public.testimonials-section
        title="What clients and firms say"
        copy="Featured proof from the kinds of engagements US Tax Deals supports."
        :featured-only="true"
        :limit="3"
    />

    {{-- PROCESS — dark variant for visual contrast --}}
    <x-public.process-section
        title="How work moves with less confusion"
        copy="The process is designed to feel straightforward for clients while keeping document clarity and review discipline in place behind the scenes."
        :dark="true"
    />

    {{-- FINAL CTA --}}
    <section class="public-section">
        <div class="public-container">
            <x-public.cta-band
                kicker="Ready to get started?"
                title="Choose the clearest next step and we will take it from there."
                copy="Whether you need a refund estimate, tax filing support, bookkeeping help, or a broader outsourcing conversation, the next action should feel obvious."
                :primary-href="route('get-started')"
                primary-label="Start intake"
                :secondary-href="route('contact')"
                secondary-label="Book consultation"
            />
        </div>
    </section>
</div>

</x-layouts.app>
