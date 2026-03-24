<x-layouts.app :title="__('Indian Tax Coordination | US Tax Deals')" :description="__('Cross-border tax coordination support for clients with U.S. and India tax considerations.')">
    <div class="public-page">
        <section class="public-section">
            <div class="public-container">
                <x-public.page-hero kicker="Cross-border support" title="Support for clients navigating U.S. and India tax complexity." copy="When your facts span more than one jurisdiction, we focus on document clarity, compliance obligations, and a more structured intake process before work begins." :primary-href="route('contact')" primary-label="Discuss cross-border support" :secondary-href="route('faq')" secondary-label="Read FAQ">
                    <div class="public-panel-subtle">
                        <p class="text-sm leading-7 text-slate-600">Best for clients who need coordinated handling of records, filing obligations, and questions that involve both U.S. and Indian tax facts.</p>
                    </div>
                </x-public.page-hero>
            </div>
        </section>

        <x-public.service-confidence-stack
            service-line="international"
            trust-title="Cross-border trust signals, records, and review controls"
            trust-copy="Cross-border work needs stronger credibility around documentation, compliance posture, and review discipline. This restores that depth without reverting to clutter."
            process-title="How cross-border matters are handled"
            process-copy="Cross-border engagements start with the jurisdictions involved, required records, compliance obligations, and review checkpoints before filings or follow-through are confirmed."
            testimonial-title="Cross-border proof"
            testimonial-copy="Representative confidence from households and founders with cross-border tax and reporting complexity."
        />
    </div>
</x-layouts.app>
