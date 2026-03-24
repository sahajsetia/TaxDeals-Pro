<x-layouts.app :title="__('ITIN Processing | US Tax Deals')" :description="__('ITIN application and renewal support with documentation guidance and compliance review.')">
    <div class="public-page">
        <section class="public-section">
            <div class="public-container">
                <x-public.page-hero kicker="ITIN processing" title="ITIN application and renewal help with a clearer documentation path." copy="We help clients understand whether an ITIN is needed, what documents are required, and how the application process fits into the wider filing workflow." :primary-href="route('contact')" primary-label="Get ITIN help" :secondary-href="route('services')" secondary-label="View services">
                    <div class="public-panel">
                        <div class="public-check-list">
                            <div class="public-check-item"><span class="public-check-icon">✓</span><span>Application and renewal guidance</span></div>
                            <div class="public-check-item"><span class="public-check-icon">✓</span><span>Document preparation support</span></div>
                            <div class="public-check-item"><span class="public-check-icon">✓</span><span>Review-first submission discipline</span></div>
                        </div>
                    </div>
                </x-public.page-hero>
            </div>
        </section>

        <x-public.service-confidence-stack
            service-line="compliance"
            trust-title="ITIN support with stronger documentation and compliance context"
            trust-copy="ITIN work depends on document discipline, filing coordination, and privacy controls. This restores the trust layer without turning the page back into clutter."
            process-title="How ITIN engagements move"
            process-copy="The ITIN lane is structured around eligibility clarity, document preparation, review checkpoints, and coordination with the wider filing workflow."
            testimonial-title="ITIN and compliance proof"
            testimonial-copy="Representative confidence from compliance-driven engagements where documentation and filing coordination matter."
        />
    </div>
</x-layouts.app>
