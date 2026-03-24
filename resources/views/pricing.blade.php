<x-layouts.app :title="__('Pricing Guidance | US Tax Deals')" :description="__('Understand how US Tax Deals structures pricing for tax filing, bookkeeping, and ongoing business support.')">
    @php
        $lanes = [
            ['title' => 'Individual filings', 'copy' => 'Pricing depends on filing complexity, states involved, missing documents, and whether amendments or notices are included.', 'tag' => 'Scope-based'],
            ['title' => 'Business & entity work', 'copy' => 'Business returns, elections, and entity support are quoted around entity type, bookkeeping condition, and compliance scope.', 'tag' => 'Quoted engagement'],
            ['title' => 'Monthly bookkeeping', 'copy' => 'Recurring pricing is based on entity size, account volume, reporting cadence, payroll, and input discipline each month.', 'tag' => 'Monthly retainer'],
        ];
    @endphp

    <div class="public-page">
        <section class="public-section">
            <div class="public-container">
                <x-public.page-hero
                    kicker="Pricing guidance"
                    title="Transparent scope, clear next steps, and pricing that matches the real work."
                    copy="We do not force one flat price across very different tax and bookkeeping situations. Instead, we quote around complexity, timing, documentation quality, and service depth so the engagement is clear from the start."
                    :primary-href="route('contact')"
                    primary-label="Request a quote"
                    :secondary-href="route('get-started')"
                    secondary-label="Start intake"
                >
                    <div class="public-panel">
                        <p class="public-section-kicker">What affects pricing</p>
                        <div class="public-check-list">
                            <div class="public-check-item"><span class="public-check-icon">✓</span><span>Service type and complexity</span></div>
                            <div class="public-check-item"><span class="public-check-icon">✓</span><span>Document completeness and cleanup needs</span></div>
                            <div class="public-check-item"><span class="public-check-icon">✓</span><span>Turnaround timing and review depth</span></div>
                        </div>
                    </div>
                </x-public.page-hero>
            </div>
        </section>

        <section class="public-section pt-0">
            <div class="public-container">
                <div class="public-grid-3">
                    @foreach($lanes as $lane)
                        <div class="public-proof-card">
                            <span class="public-badge-info">{{ $lane['tag'] }}</span>
                            <h2 class="public-card-title mt-4">{{ $lane['title'] }}</h2>
                            <p class="public-card-copy">{{ $lane['copy'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="public-section pt-0">
            <div class="public-container">
                <x-public.cta-band
                    kicker="Need exact pricing?"
                    title="Send your situation and we will quote the right scope."
                    copy="Use guided intake if you want routing help, or contact us directly if you already know the engagement you need."
                    :primary-href="route('contact')"
                    primary-label="Get a quote"
                    :secondary-href="route('get-started')"
                    secondary-label="Use guided intake"
                />
            </div>
        </section>
    </div>
</x-layouts.app>
