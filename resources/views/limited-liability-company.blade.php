<x-layouts.app :title="__('LLC Formation Guidance | US Tax Deals')" :description="__('Learn how LLC formation support fits into the broader US Tax Deals entity setup workflow.')">
    <div class="public-page">
        <section class="public-section">
            <div class="public-container">
                <x-public.page-hero kicker="LLC guidance" title="LLC support for owners who want structure without unnecessary complexity." copy="An LLC can offer operational flexibility and liability separation, but the right setup still depends on the business facts. We help clarify that early." :primary-href="route('entity-formation')" primary-label="Start entity formation" :secondary-href="route('contact')" secondary-label="Talk to our team">
                    <div class="public-panel-subtle">
                        <div class="public-check-list">
                            <div class="public-check-item"><span class="public-check-icon">✓</span><span>Entity setup guidance</span></div>
                            <div class="public-check-item"><span class="public-check-icon">✓</span><span>Tax and compliance context</span></div>
                            <div class="public-check-item"><span class="public-check-icon">✓</span><span>Next-step routing into bookkeeping or filing support</span></div>
                        </div>
                    </div>
                </x-public.page-hero>
            </div>
        </section>

        <x-public.service-confidence-stack
            service-line="entity_formation"
            trust-title="LLC setup trust signals and structure-first guidance"
            trust-copy="LLC buyers still expect substance around structure, compliance, follow-through, and ongoing tax or bookkeeping support. That depth is restored here cleanly."
            process-title="How LLC support is handled"
            process-copy="LLC engagements are routed around the ownership facts, structure goals, formation steps, and the follow-on compliance work that often comes next."
            testimonial-title="LLC and formation proof"
            testimonial-copy="Representative confidence from founders and firms that wanted a clearer structure-first setup path."
        />
    </div>
</x-layouts.app>
