<x-layouts.app 
    :title="__('Referral Program | US Tax Deals')" 
    :description="__('Refer friends, family, or clients to US Tax Deals and track referral rewards through a simple, human-reviewed process.')"
>
    <div class="public-page">
        <section class="public-section">
            <div class="public-container">
                <x-public.page-hero
                    kicker="Referral program"
                    title="Refer people you trust to a firm that can actually support them well."
                    copy="If a friend, family member, or client needs tax or bookkeeping help, send them our way. We keep the process simple and human-reviewed."
                    :primary-href="route('contact')"
                    primary-label="Talk to our team"
                    :secondary-href="route('services')"
                    secondary-label="Review services"
                >
                    <div class="public-panel">
                        <p class="public-section-kicker">How it works</p>
                        <div class="public-check-list">
                            <div class="public-check-item"><span class="public-check-icon">1</span><span>Submit the referral details.</span></div>
                            <div class="public-check-item"><span class="public-check-icon">2</span><span>We connect with the referral and qualify the need.</span></div>
                            <div class="public-check-item"><span class="public-check-icon">3</span><span>You receive the applicable referral reward after a successful filing engagement.</span></div>
                        </div>
                    </div>
                </x-public.page-hero>
            </div>
        </section>

        <section class="public-section pt-0">
            <div class="public-container max-w-4xl">
                <livewire:referral-form />
            </div>
        </section>
    </div>
</x-layouts.app>
