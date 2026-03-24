<x-layouts.app :title="__('Amendment Filing | US Tax Deals')" :description="__('Amended return support for clients who need to correct prior filings with clearer review and documentation discipline.')">
    <div class="public-page">
        <section class="public-section">
            <div class="public-container">
                <x-public.page-hero kicker="Amended returns" title="Correct prior filings with a more controlled review process." copy="When a return needs to be fixed, we start with the prior filing, identify the correction path, and define the supporting documentation before any amendment work is finalized." :primary-href="route('contact')" primary-label="Discuss an amendment" :secondary-href="route('services')" secondary-label="Explore services">
                    <div class="public-panel-subtle">
                        <p class="text-sm leading-7 text-slate-600">Best when the original filing contains missing information, incorrect reporting, or a later change that requires amendment support.</p>
                    </div>
                </x-public.page-hero>
            </div>
        </section>

        <x-public.service-confidence-stack
            service-line="tax_filing"
            trust-title="Amendment support with stronger filing discipline"
            trust-copy="Amendments need clear prior-return review, record collection, and filing controls. This trust layer restores that substance in a cleaner format."
            process-title="How amendment work is handled"
            process-copy="We start with the prior filing, define the correction path, collect supporting records, and move through review before the amendment is finalized."
            testimonial-title="Amendment and correction proof"
            testimonial-copy="Representative trust from clients who needed corrections, follow-through, or a cleaner path after the original filing."
        />
    </div>
</x-layouts.app>
