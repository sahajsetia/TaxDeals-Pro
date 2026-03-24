<x-layouts.app :title="__('Refund Status Resources | US Tax Deals')" :description="__('Find federal and state refund status resources in a cleaner, easier-to-navigate public page.')">
    <div class="public-page">
        <section class="public-section">
            <div class="public-container">
                <x-public.page-hero kicker="Refund tools" title="Find the right refund-status resource without digging through a cluttered page." copy="Use the federal and state refund status pages below to check the latest public status resources. These tools are informational and do not replace direct filing advice." :primary-href="route('refund-status-detail')" primary-label="Open refund links" :secondary-href="route('refund-estimate')" secondary-label="Need a refund estimate?">
                    <div class="public-panel">
                        <div class="public-check-list">
                            <div class="public-check-item"><span class="public-check-icon">✓</span><span>Federal refund lookup link</span></div>
                            <div class="public-check-item"><span class="public-check-icon">✓</span><span>State-by-state public refund resources</span></div>
                            <div class="public-check-item"><span class="public-check-icon">✓</span><span>Easy handoff to intake if you need help instead of status lookup</span></div>
                        </div>
                    </div>
                </x-public.page-hero>
            </div>
        </section>
    </div>
</x-layouts.app>
