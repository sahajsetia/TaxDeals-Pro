<x-layouts.app :title="__('Tax Representation | US Tax Deals')" :description="__('Get support for IRS notices, audit follow-up, and representation matters with US Tax Deals.')">
    @php
        $trust = app(\App\Support\PublicTrustContent::class);
        $representationTech = collect($trust->softwareCategories('representation'))->take(2);
        $representationSignals = collect($trust->trustSignals('representation'))->take(4);
        $items = ['IRS and state notice review', 'Audit response preparation', 'Documentation support and organization', 'Penalty and issue resolution guidance', 'Professional case communication'];
        $situations = [
            'IRS or state notices that need a documented response path',
            'Amendments or prior-period corrections tied to agency questions',
            'Penalty letters, issue-resolution follow-through, or missing-document cleanup',
            'Cases where communication, records, and deadlines need to stay organized',
        ];
    @endphp
    <div class="public-page">
        <section class="public-section">
            <div class="public-container">
                <x-public.page-hero kicker="Representation" title="Professional support when a filing issue turns into an agency problem." copy="We help clients respond to notices, organize documentation, and move through representation-related work with less confusion and more structure." :primary-href="route('contact')" primary-label="Talk to our team" :secondary-href="route('faq')" secondary-label="Read FAQ">
                    <x-slot:footer>
                        <div class="public-hero-support-strip xl:grid-cols-3">
                            <div class="public-hero-support-card">
                                <p class="public-hero-support-mark">Issue control</p>
                                <p class="public-hero-support-title">Notice-first triage</p>
                                <p class="public-hero-support-copy">Agency work starts by clarifying the problem, timeline, and records before the next response moves forward.</p>
                            </div>
                            <div class="public-hero-support-card">
                                <p class="public-hero-support-mark">Documentation</p>
                                <p class="public-hero-support-title">Record discipline</p>
                                <p class="public-hero-support-copy">Supporting files, deadlines, and corrections stay organized instead of living across scattered threads.</p>
                            </div>
                            <div class="public-hero-support-card">
                                <p class="public-hero-support-mark">Communication</p>
                                <p class="public-hero-support-title">Calmer follow-through</p>
                                <p class="public-hero-support-copy">Representation matters are strongest when every handoff, update, and requested file is clearly tracked.</p>
                            </div>
                        </div>
                    </x-slot:footer>

                    <div class="public-hero-stack">
                        <div class="public-panel">
                            <h2 class="public-card-title">Typical support</h2>
                            <div class="public-check-list">
                                @foreach($items as $item)
                                    <div class="public-check-item"><span class="public-check-icon">✓</span><span>{{ $item }}</span></div>
                                @endforeach
                            </div>
                        </div>

                        <div class="grid gap-4 lg:grid-cols-2">
                            @foreach($representationTech as $category)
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
                            <p class="public-section-kicker">Representation guardrails</p>
                            <div class="mt-4 flex flex-wrap gap-2">
                                @foreach($representationSignals as $signal)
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
                        <h2 class="public-card-title">When this support is the right fit</h2>
                        <div class="public-check-list">
                            @foreach($situations as $situation)
                                <div class="public-check-item">
                                    <span class="public-check-icon">✓</span>
                                    <span>{{ $situation }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="public-proof-card">
                        <span class="public-badge-warning">Higher stakes</span>
                        <h2 class="public-card-title mt-4">Representation work needs calmer communication and stronger record discipline.</h2>
                        <p class="public-card-copy">Notice and agency matters tend to deteriorate when deadlines, supporting records, and follow-up sit across too many channels. This lane is designed to reduce that confusion.</p>
                    </div>
                </div>
            </div>
        </section>

        <x-public.service-confidence-stack
            service-line="representation"
            trust-title="Representation trust signals and documentation discipline"
            trust-copy="Higher-stakes matters need professional credibility, compliance discipline, and clearer documentation handling than a thin generic landing page."
            :show-ai="true"
            process-title="How notice and representation work is handled"
            process-copy="The representation lane emphasizes record collection, issue clarification, staff review, and visible next steps before responses or corrections move forward."
            testimonial-title="Representation proof"
            testimonial-copy="A representative sample of client confidence in higher-stakes support work."
        />
    </div>
</x-layouts.app>
