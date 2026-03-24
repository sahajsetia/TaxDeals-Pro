<x-layouts.app :title="__('FAQ | US Tax Deals')" :description="__('Find answers to common questions about tax filing, bookkeeping, pricing, document handling, and portal access at US Tax Deals.')">
    @php
        $faqs = [
            ['q' => 'How do I know which service I need?', 'a' => 'Start with guided intake or contact us directly. We will route you into the right service lane based on your tax, bookkeeping, or compliance need.'],
            ['q' => 'Do you work with recurring bookkeeping clients?', 'a' => 'Yes. We support monthly bookkeeping workflows with period tracking, request loops, review queues, and close readiness discipline.'],
            ['q' => 'Can I upload documents through the portal?', 'a' => 'Yes. Once you are engaged, portal uploads are used to keep document exchange and request tracking more organized and auditable.'],
            ['q' => 'Do you help with IRS notices or amended returns?', 'a' => 'Yes. We handle representation-related support, amendments, and follow-up work where it fits the engagement scope.'],
            ['q' => 'How is pricing handled?', 'a' => 'Pricing is scope-based. We quote based on complexity, service type, timing, documentation quality, and whether the work is one-time or recurring.'],
            ['q' => 'Do you support cross-border or foreign reporting matters?', 'a' => 'Yes. We support ITIN, FBAR/FATCA, and other matters where U.S. filing obligations intersect with international facts.'],
        ];
    @endphp

    <div class="public-page">
        <section class="public-section">
            <div class="public-container">
                <div class="public-section-head">
                    <span class="public-kicker">FAQ</span>
                    <h1 class="public-title">Answers to the questions clients ask before getting started.</h1>
                    <p class="public-copy">This page covers the basics. If your situation is more specific, use contact or guided intake and we will route you correctly.</p>
                </div>
            </div>
        </section>

        <section class="public-section pt-0">
            <div class="public-container">
                <div class="space-y-4">
                    @foreach($faqs as $faq)
                        <div class="public-faq-item">
                            <h2 class="text-xl font-semibold tracking-tight text-slate-950">{{ $faq['q'] }}</h2>
                            <p class="mt-3 text-sm leading-7 text-slate-600">{{ $faq['a'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    </div>
</x-layouts.app>
