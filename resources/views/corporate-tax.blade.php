<x-layouts.app :title="__('Corporate Tax Services | US Tax Deals')" :description="__('Corporate tax support for businesses that need cleaner coordination, filing support, and operational clarity.')">
    <div class="public-page">
        <section class="public-section">
            <div class="public-container">
                <x-public.page-hero kicker="Corporate tax" title="Corporate tax support with a stronger operational backbone." copy="We help businesses and teams coordinate tax preparation, required support documents, and ongoing communication around corporate filing work." :primary-href="route('contact')" primary-label="Discuss business tax needs" :secondary-href="route('pricing')" secondary-label="Pricing guidance">
                    <div class="public-panel">
                        <p class="public-card-copy">Useful when the business needs better coordination between bookkeeping inputs, tax preparation, and document readiness.</p>
                    </div>
                </x-public.page-hero>
            </div>
        </section>

        <x-public.service-confidence-stack
            service-line="tax_filing"
            trust-title="Corporate-tax coordination, software context, and filing controls"
            trust-copy="Business-return buyers expect more than a short promise. This section restores software familiarity, industry breadth, and review-first filing posture."
            process-title="How corporate-tax work stays controlled"
            process-copy="Corporate-tax engagements are routed around bookkeeping condition, required records, review checkpoints, and clear next steps before filing is completed."
            testimonial-title="Business-tax proof"
            testimonial-copy="Representative confidence from firms and businesses that needed stronger coordination around recurring or annual business tax work."
        />
    </div>
</x-layouts.app>
