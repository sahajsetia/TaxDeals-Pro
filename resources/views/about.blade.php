<x-layouts.app
    :title="__('About US Tax Deals | Premium Tax, Bookkeeping & Compliance Support')"
    :description="__('Learn how US Tax Deals combines IRS-registered expertise, disciplined operations, and premium client support across tax, bookkeeping, and compliance services.')"
>
    @php
        $trust = app(\App\Support\PublicTrustContent::class);
        $aboutTechnology = collect($trust->softwareCategories())->take(3);
        $aboutIndustries = collect($trust->industries())->take(10);
        $aboutAi = $trust->aiPositioning();
        $values = [
            ['mark' => '01', 'title' => 'Accuracy-first delivery', 'copy' => 'Reviewed outputs, documented workflows, and consistent execution across recurring client work.'],
            ['mark' => '02', 'title' => 'Cross-functional support', 'copy' => 'Tax, bookkeeping, compliance, and client coordination under one operational roof.'],
            ['mark' => '03', 'title' => 'Secure client operations', 'copy' => 'Portal-driven intake, staff review loops, and auditable handoffs across the firm.'],
        ];
        $capabilities = [
            'Individual and business tax preparation',
            'Monthly bookkeeping and close discipline',
            'IRS notices, amendments, and representation support',
            'Entity formation and ongoing compliance guidance',
            'Cross-border and foreign asset reporting help',
            'CPA-firm back-office and coordination support',
            'ITIN and dependent-documentation support',
            'Multi-state filing and follow-through',
            'Portal-backed client communication after engagement',
        ];
    @endphp

    <div class="public-page">
        <section class="public-section">
            <div class="public-container">
                <x-public.page-hero
                    kicker="About the firm"
                    title="A modern tax and bookkeeping team built for clarity, control, and trust."
                    copy="US Tax Deals combines professional tax expertise with disciplined operations, secure document handling, and clear client coordination. The result is a firm experience that feels calm for clients and controlled for staff."
                    :primary-href="route('contact')"
                    primary-label="Book a consultation"
                    :secondary-href="route('services')"
                    secondary-label="Explore services"
                >
                    <x-slot:footer>
                        <div class="public-hero-support-strip xl:grid-cols-3">
                            @foreach($values as $value)
                                <div class="public-hero-support-card">
                                    <p class="public-hero-support-mark">{{ $value['mark'] }}</p>
                                    <p class="public-hero-support-title">{{ $value['title'] }}</p>
                                    <p class="public-hero-support-copy">{{ $value['copy'] }}</p>
                                </div>
                            @endforeach
                        </div>
                    </x-slot:footer>

                    <div class="public-hero-stack">
                        <div class="public-hero-board">
                            <div class="grid gap-3 sm:grid-cols-2">
                                <x-public.stat label="States served" value="50" />
                                <x-public.stat label="Primary lanes" value="Tax + books" />
                                <x-public.stat label="Delivery model" value="Review-first" />
                                <x-public.stat label="AI posture" value="Human-controlled" />
                            </div>
                        </div>

                        <div class="public-panel">
                            <p class="public-section-kicker">Why clients stay</p>
                            <h2 class="public-card-title mt-3">Professional depth without operational confusion.</h2>
                            <p class="public-card-copy">Clients get expert guidance, faster document handling, clear next steps, and a portal-backed workflow that removes guesswork from the process.</p>
                            <div class="mt-5 flex flex-wrap gap-2">
                                <span class="public-mini-chip">Software-familiar teams</span>
                                <span class="public-mini-chip">Human-reviewed delivery</span>
                                <span class="public-mini-chip">Claude-powered internal workflows</span>
                            </div>
                        </div>

                        <div class="grid gap-4 lg:grid-cols-2">
                            <div class="public-panel-subtle">
                                <p class="public-section-kicker">Platform families</p>
                                <div class="mt-4 space-y-3">
                                    @foreach($aboutTechnology as $category)
                                        <div class="rounded-[1rem] border border-slate-200/80 bg-white/85 px-4 py-3">
                                            <div class="text-xs font-semibold uppercase tracking-[0.16em] text-blue-700">{{ $category['mark'] }}</div>
                                            <div class="mt-1 text-sm font-semibold text-slate-900">{{ $category['title'] }}</div>
                                            <div class="mt-1 text-sm leading-6 text-slate-600">{{ $category['copy'] }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="public-panel-subtle">
                                <p class="public-section-kicker">{{ $aboutAi['kicker'] }}</p>
                                <p class="mt-3 text-sm leading-7 text-slate-600">The AI layer is strongest when it looks like disciplined operations, not hype. That means clear assistive use, visible guardrails, and human review still owning the outcome.</p>
                                <div class="mt-4 flex flex-wrap gap-2">
                                    @foreach(collect($aboutAi['guardrails']) as $guardrail)
                                        <span class="public-mini-chip">{{ $guardrail }}</span>
                                    @endforeach
                                </div>
                                <div class="mt-4 flex flex-wrap gap-2">
                                    @foreach($aboutIndustries as $industry)
                                        <span class="public-industry-pill">{{ $industry }}</span>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </x-public.page-hero>
            </div>
        </section>

        {{-- VALUES — dark section for visual break --}}
        <section class="public-section-dark">
            <div class="public-container">
                <div class="public-section-head-center">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-white/55">Our principles</p>
                    <h2 class="public-title-light">What drives execution across every engagement.</h2>
                </div>
                <div class="mt-10 grid gap-5 md:grid-cols-3">
                    @foreach($values as $value)
                        <div class="rounded-[1.5rem] border border-white/10 bg-white/6 p-6">
                            <div class="inline-flex rounded-full border border-white/14 bg-white/10 px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.18em] text-white/72">{{ $value['mark'] }}</div>
                            <h2 class="mt-4 text-[1.35rem] font-semibold tracking-tight text-white">{{ $value['title'] }}</h2>
                            <p class="mt-3 text-sm leading-7 text-white/68">{{ $value['copy'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- CAPABILITIES --}}
        <section class="public-section">
            <div class="public-container">
                <div class="public-grid-2 items-start">
                    <div class="public-section-head">
                        <p class="public-section-kicker">What we handle</p>
                        <h2 class="public-title">One product family across tax, bookkeeping, and compliance work.</h2>
                        <p class="public-copy">We support both one-time and recurring engagements, with a workflow designed to reduce delays, surface missing items quickly, and keep every case moving in a review-first way.</p>
                    </div>
                    <div class="public-panel">
                        <div class="public-check-list">
                            @foreach($capabilities as $capability)
                                <div class="public-check-item">
                                    <span class="public-check-icon">✓</span>
                                    <span>{{ $capability }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <x-public.trust-showcase
            title="Firm credibility, software familiarity, industry breadth, and compliance posture"
            copy="The about page now restores the deeper business substance buyers expect: the accounting and tax environments we work in, the industries we commonly support, the controls behind delivery, and the AI-supported operating model behind the scenes."
        />

        <x-public.testimonials-section
            title="Client proof"
            copy="Representative examples of the kind of confidence we aim to build across tax, bookkeeping, and compliance work."
            :limit="3"
            :featured-only="true"
        />

        <x-public.process-section
            title="How engagements stay controlled"
            copy="Clarity up front, disciplined document handling, review before delivery, and visible next steps after each milestone."
        />

        <section class="public-section">
            <div class="public-container">
                <x-public.cta-band
                    kicker="Work with a team that keeps things clear"
                    title="Need help with taxes, bookkeeping, or compliance?"
                    copy="Start with the right entry point and we will route your matter into the correct workflow without adding extra friction."
                    :primary-href="route('get-started')"
                    primary-label="Start guided intake"
                    :secondary-href="route('refund-estimate')"
                    secondary-label="Request refund estimate"
                />
            </div>
        </section>
    </div>
</x-layouts.app>
