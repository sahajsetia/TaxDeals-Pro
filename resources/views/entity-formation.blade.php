<x-layouts.app :title="__('Entity Formation | US Tax Deals')" :description="__('Entity formation support for founders who need a cleaner start on structure, compliance, and operational setup.')">
    <div class="public-page">
        <section class="public-section">
            <div class="public-container">
                <x-public.page-hero kicker="Entity formation" title="Launch the business with a cleaner structure and better next-step guidance." copy="We help founders move through formation-related support with more clarity around setup, compliance considerations, and what documents come next." :primary-href="route('get-started')" primary-label="Start formation intake" :secondary-href="route('limited-liability-company')" secondary-label="LLC guidance">
                    <div class="public-panel">
                        <p class="public-card-copy">Useful for founders who want help aligning structure, filings, and follow-on tax or bookkeeping support from the beginning.</p>
                    </div>
                </x-public.page-hero>
            </div>
        </section>

        <x-public.service-confidence-stack
            service-line="entity_formation"
            trust-title="Formation support with stronger compliance and follow-through context"
            trust-copy="Formation pages should restore the credibility buyers expect around structure, registrations, tax follow-through, and ongoing operating support."
            process-title="How entity-formation engagements move"
            process-copy="The formation lane is structured around initial facts, structure guidance, required registrations, document collection, and clearer follow-on tax or bookkeeping next steps."
            testimonial-title="Formation and setup proof"
            testimonial-copy="Representative client confidence in structure-first setup work and the follow-through that comes after formation."
        />
    </div>
</x-layouts.app>
