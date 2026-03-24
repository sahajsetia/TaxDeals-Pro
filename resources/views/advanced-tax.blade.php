<x-layouts.app :title="__('Advanced Tax Support | US Tax Deals')" :description="__('Explore advanced tax planning and higher-complexity compliance support from US Tax Deals.')">
    <div class="public-page">
        <section class="public-section">
            <div class="public-container">
                <x-public.page-hero kicker="Advanced tax" title="For clients who need more than a standard filing workflow." copy="When the tax situation is more layered, we scope the work carefully, clarify documentation needs early, and route the engagement into the right review path." :primary-href="route('contact')" primary-label="Discuss your situation" :secondary-href="route('services')" secondary-label="Back to services">
                    <div class="public-panel-subtle">
                        <p class="text-sm leading-7 text-slate-600">Best for more complex planning, multi-layer compliance issues, or situations that need careful professional review before filing decisions are made.</p>
                    </div>
                </x-public.page-hero>
            </div>
        </section>

        <x-public.service-confidence-stack
            service-line="tax_filing"
            trust-title="Advanced tax trust, documentation, and review posture"
            trust-copy="Higher-complexity tax work needs more than a short hero block. This section restores the software context, compliance posture, and review discipline buyers expect."
            process-title="How advanced tax matters are handled"
            process-copy="Layered tax work benefits from careful scoping, record collection, review checkpoints, and visible next steps before any filing decision is finalized."
            testimonial-title="Complex-tax proof"
            testimonial-copy="Representative confidence from clients and firms that needed more than a standard filing workflow."
        />
    </div>
</x-layouts.app>
