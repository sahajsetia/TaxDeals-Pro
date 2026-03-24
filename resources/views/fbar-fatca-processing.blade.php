<x-layouts.app :title="__('FBAR & FATCA Support | US Tax Deals')" :description="__('Support for FBAR and FATCA obligations with clearer documentation, filing thresholds, and reporting workflows.')">
    <div class="public-page">
        <section class="public-section">
            <div class="public-container">
                <x-public.page-hero kicker="Foreign reporting" title="FBAR and FATCA support for clients with foreign account reporting obligations." copy="We help clients determine whether reporting is required, organize the relevant records, and route the work into the right compliance workflow." :primary-href="route('contact')" primary-label="Discuss foreign reporting" :secondary-href="route('faq')" secondary-label="Read FAQ">
                    <div class="public-panel-subtle">
                        <p class="text-sm leading-7 text-slate-600">Useful for U.S. persons with foreign accounts, investments, or reporting questions that need careful documentation and threshold review.</p>
                    </div>
                </x-public.page-hero>
            </div>
        </section>

        <x-public.service-confidence-stack
            service-line="compliance"
            trust-title="Foreign-reporting trust signals and compliance posture"
            trust-copy="FBAR and FATCA support needs stronger credibility around documentation, thresholds, privacy controls, and review discipline than a minimal landing page."
            process-title="How FBAR and FATCA work is handled"
            process-copy="Foreign-reporting engagements start with the reporting facts, required records, and threshold questions before staff review and next-step guidance move forward."
            testimonial-title="Compliance proof"
            testimonial-copy="Representative confidence from compliance and foreign-reporting engagements where documentation clarity matters."
        />
    </div>
</x-layouts.app>
