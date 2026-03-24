<x-layouts.app :title="__('Federal & State Tax Filing | US Tax Deals')" :description="__('Federal and state tax filing support with clearer document handling and client guidance.')">
    @php
        $trust = app(\App\Support\PublicTrustContent::class);
        $filingTech = collect($trust->softwareCategories('tax_filing'))->take(2);
        $filingSignals = collect($trust->trustSignals('tax_filing'))->take(4);
        $coverage = [
            'Federal and state filing support for individuals and businesses',
            'Document request, missing-item follow-up, and review coordination',
            'Multi-state filing complexity and amendment support when applicable',
            'Portal-backed communication once the engagement is active',
            'Refund-estimate routing when a quick intake path is more appropriate',
            'Cross-border and ITIN-related coordination when filing facts require it',
        ];
    @endphp

    <div class="public-page">
        <section class="public-section">
            <div class="public-container">
                <x-public.page-hero kicker="Federal & state filing" title="Tax filing support designed to reduce missing-document friction." copy="We help clients move through federal and state filing work with better intake clarity, clearer document requests, and a cleaner review path before filing is completed." :primary-href="route('get-started')" primary-label="Start tax intake" :secondary-href="route('refund-estimate')" secondary-label="Refund estimate">
                    <x-slot:footer>
                        <div class="public-hero-support-strip xl:grid-cols-3">
                            <div class="public-hero-support-card">
                                <p class="public-hero-support-mark">Intake clarity</p>
                                <p class="public-hero-support-title">Missing-item visibility</p>
                                <p class="public-hero-support-copy">Clients get a cleaner request path when records are incomplete, late, or spread across channels.</p>
                            </div>
                            <div class="public-hero-support-card">
                                <p class="public-hero-support-mark">Filing control</p>
                                <p class="public-hero-support-title">Review before delivery</p>
                                <p class="public-hero-support-copy">Preparation and filing sit inside a process with documented checkpoints and stronger follow-through.</p>
                            </div>
                            <div class="public-hero-support-card">
                                <p class="public-hero-support-mark">Client support</p>
                                <p class="public-hero-support-title">Portal-backed communication</p>
                                <p class="public-hero-support-copy">The filing lane stays calmer when document requests, replies, and next steps live in one system.</p>
                            </div>
                        </div>
                    </x-slot:footer>

                    <div class="public-hero-stack">
                        <div class="public-panel">
                            <div class="public-check-list">
                                <div class="public-check-item"><span class="public-check-icon">✓</span><span>Federal and state filing support</span></div>
                                <div class="public-check-item"><span class="public-check-icon">✓</span><span>Document request and review workflow</span></div>
                                <div class="public-check-item"><span class="public-check-icon">✓</span><span>Portal-backed client communication once engaged</span></div>
                            </div>
                        </div>

                        <div class="grid gap-4 lg:grid-cols-2">
                            @foreach($filingTech as $category)
                                <div class="public-panel-subtle">
                                    <p class="public-section-kicker">{{ $category['title'] }}</p>
                                    <p class="mt-3 text-sm leading-7 text-slate-600">{{ $category['copy'] }}</p>
                                    <div class="mt-4 flex flex-wrap gap-2">
                                        @foreach(array_slice($category['items'], 0, 4) as $item)
                                            <span class="public-mini-chip">{{ $item['name'] }}</span>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="public-panel-subtle">
                            <p class="public-section-kicker">Filing control signals</p>
                            <div class="mt-4 flex flex-wrap gap-2">
                                @foreach($filingSignals as $signal)
                                    <span class="public-industry-pill">{{ $signal['title'] }}</span>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </x-public.page-hero>
            </div>
        </section>

        <section class="public-section pt-0">
            <div class="public-container">
                <div class="public-grid-2 items-start">
                    <div class="public-panel">
                        <h2 class="public-card-title">What the filing engagement usually covers</h2>
                        <div class="public-check-list">
                            @foreach($coverage as $item)
                                <div class="public-check-item">
                                    <span class="public-check-icon">✓</span>
                                    <span>{{ $item }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="public-proof-card">
                        <span class="public-badge-info">Best fit</span>
                        <h2 class="public-card-title mt-4">Useful when filing work needs stronger coordination, not just form preparation.</h2>
                        <p class="public-card-copy">This lane works best for clients dealing with multiple documents, missing records, multi-state facts, amended returns, or a filing process that needs clearer follow-through from start to finish.</p>
                    </div>
                </div>
            </div>
        </section>

        <x-public.service-confidence-stack
            service-line="tax_filing"
            trust-title="Filing trust, software familiarity, and e-file readiness"
            trust-copy="Restore the deeper credibility layer around filing discipline, e-file readiness, document control, and review posture in a cleaner format."
            :show-ai="true"
            process-title="How tax filing work stays organized"
            process-copy="The filing lane is built around intake clarity, document collection, preparation, review, and visible follow-through before delivery or filing."
            testimonial-title="Filing support proof"
            testimonial-copy="Representative proof from clients who needed clearer tax-filing workflows."
        />
    </div>
</x-layouts.app>
