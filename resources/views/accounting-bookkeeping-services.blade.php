<x-layouts.app
    :title="__('Accounting & Bookkeeping Services | US Tax Deals')"
    :description="__('Explore monthly bookkeeping, reconciliations, reporting, and close support for firms and businesses with US Tax Deals.')"
>
    @php
        $trust = app(\App\Support\PublicTrustContent::class);
        $bookkeepingTech = collect($trust->softwareCategories('bookkeeping'))->take(2);
        $bookkeepingSignals = collect($trust->trustSignals('bookkeeping'))->take(3);
        $deliverables = ['Transaction posting and cleanup', 'Bank and credit-card reconciliation', 'Monthly reporting and close support', 'AP / AR coordination', 'Bookkeeping request tracking by period', 'Operational close readiness visibility'];
    @endphp

    <div class="public-page">
        <section class="public-section">
            <div class="public-container">
                <x-public.page-hero
                    kicker="Accounting & bookkeeping"
                    title="Monthly bookkeeping support with clearer ownership, period control, and close discipline."
                    copy="We support recurring bookkeeping work with a process designed around monthly inputs, review loops, client requests, and conservative close readiness."
                    :primary-href="route('contact')"
                    primary-label="Book a bookkeeping consultation"
                    :secondary-href="route('pricing')"
                    secondary-label="See pricing guidance"
                >
                    <x-slot:footer>
                        <div class="public-hero-support-strip xl:grid-cols-3">
                            <div class="public-hero-support-card">
                                <p class="public-hero-support-mark">Monthly rhythm</p>
                                <p class="public-hero-support-title">Input control</p>
                                <p class="public-hero-support-copy">Recurring request loops, upload review, and period-aware follow-through before close.</p>
                            </div>
                            <div class="public-hero-support-card">
                                <p class="public-hero-support-mark">Ownership</p>
                                <p class="public-hero-support-title">Review-first staffing</p>
                                <p class="public-hero-support-copy">Cleaner handoff between bookkeeper, reviewer, and client-facing follow-up.</p>
                            </div>
                            <div class="public-hero-support-card">
                                <p class="public-hero-support-mark">Close discipline</p>
                                <p class="public-hero-support-title">Readiness visibility</p>
                                <p class="public-hero-support-copy">Month-end status stays clear before work is treated as final or client-ready.</p>
                            </div>
                        </div>
                    </x-slot:footer>

                    <div class="public-hero-stack">
                        <div class="public-panel-subtle">
                            <p class="public-section-kicker">Best fit</p>
                            <p class="mt-4 text-sm leading-7 text-slate-600">Businesses and firms that need a cleaner monthly operating rhythm, better document follow-up, and clearer close readiness before each month is finalized.</p>
                        </div>

                        <div class="grid gap-4 lg:grid-cols-2">
                            @foreach($bookkeepingTech as $category)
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
                            <p class="public-section-kicker">Monthly control highlights</p>
                            <div class="mt-4 flex flex-wrap gap-2">
                                @foreach($bookkeepingSignals as $signal)
                                    <span class="public-industry-pill">{{ $signal['title'] }}</span>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </x-public.page-hero>
            </div>
        </section>

        <section class="public-section-muted">
            <div class="public-container">
                <div class="public-grid-2 items-start">
                    <div class="public-panel">
                        <h2 class="public-card-title">What the engagement covers</h2>
                        <div class="public-check-list">
                            @foreach($deliverables as $deliverable)
                                <div class="public-check-item"><span class="public-check-icon">✓</span><span>{{ $deliverable }}</span></div>
                            @endforeach
                        </div>
                    </div>
                    <div class="public-proof-card">
                        <span class="public-badge-info">Review-first</span>
                        <h2 class="public-card-title mt-4">Built for recurring bookkeeping discipline.</h2>
                        <p class="public-card-copy">The same product family that supports tax cases and portal requests now supports monthly bookkeeping request loops, upload review, and period-aware close visibility.</p>
                    </div>
                </div>
            </div>
        </section>

        <x-public.service-confidence-stack
            service-line="bookkeeping"
            trust-title="Bookkeeping software coverage, monthly control, and close discipline"
            trust-copy="Restore the credibility buyers expect around software familiarity, recurring month-end control, and review-first close discipline without burying the page in clutter."
            :show-ai="true"
            process-title="How monthly bookkeeping stays under control"
            process-copy="The bookkeeping lane is structured around cleaner monthly inputs, request loops, upload review, and explicit close-readiness checkpoints."
            testimonial-title="Bookkeeping proof"
            testimonial-copy="Representative proof from recurring bookkeeping and back-office engagements."
        />
    </div>
</x-layouts.app>
