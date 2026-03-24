<x-layouts.app
    :title="__('Tax Refund Estimate | Calculate Your US Tax Refund | US Tax Deals')"
    :description="__('Estimate your potential tax refund quickly and accurately. Upload basic documents and our team will review your request.')">

<div class="public-page">
    <section class="public-section pb-10">
        <div class="public-container">
            <div class="public-hero">
                <div class="public-hero-grid">
                    <div>
                        <span class="public-kicker">Fast intake entry</span>
                        <h1 class="public-title">Get a refund estimate with a cleaner intake experience.</h1>
                        <p class="public-copy">
                            Submit your name, contact details, and a recent paystub or W-2. Our team reviews the information and follows up with a practical refund estimate path.
                        </p>

                        <div class="mt-8 grid gap-3 sm:grid-cols-3">
                            <x-public.badge tone="info">Secure upload</x-public.badge>
                            <x-public.badge tone="success">Human review</x-public.badge>
                            <x-public.badge tone="warning">24-hour target</x-public.badge>
                        </div>
                    </div>

                    <div class="public-hero-visual">
                        <div class="space-y-4">
                            <div class="public-panel-subtle">
                                <p class="text-sm font-semibold text-slate-900">What to upload</p>
                                <p class="mt-2 text-sm leading-7 text-slate-600">A recent paystub or W-2 is the fastest way for us to review your refund estimate request accurately.</p>
                            </div>
                            <div class="public-panel-subtle">
                                <p class="text-sm font-semibold text-slate-900">What happens next</p>
                                <p class="mt-2 text-sm leading-7 text-slate-600">Your request becomes an operational lead in the internal system so staff can review, score, and follow up cleanly.</p>
                            </div>
                            <div class="public-panel-subtle">
                                <p class="text-sm font-semibold text-slate-900">Need a broader service instead?</p>
                                <div class="mt-4 flex flex-wrap gap-3">
                                    <a href="{{ route('get-started') }}" class="public-button public-button-ghost">Start guided intake</a>
                                    <a href="{{ route('contact') }}" class="public-button public-button-secondary">Contact the team</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="public-section pt-0">
        <div class="public-container">
            <div class="grid gap-6 lg:grid-cols-[minmax(0,1.35fr)_minmax(280px,0.65fr)]">
                <div>
                    <livewire:refund-estimate-form />
                </div>

                <div class="space-y-6">
                    <x-public.panel title="Support numbers" copy="If you need immediate help before submitting, you can call the team directly.">
                        <div class="space-y-3">
                            <a href="tel:+15706048877" class="block rounded-2xl border border-slate-200 bg-slate-50/80 px-4 py-4 text-sm font-medium text-slate-800 transition hover:bg-white">+1 (570) 604-8877</a>
                            <a href="tel:+15708150480" class="block rounded-2xl border border-slate-200 bg-slate-50/80 px-4 py-4 text-sm font-medium text-slate-800 transition hover:bg-white">+1 (570) 815-0480</a>
                        </div>
                    </x-public.panel>

                    <x-public.panel title="Before you submit" copy="A few practical rules that make estimate review smoother.">
                        <div class="public-check-list">
                            <div class="public-check-item">
                                <span class="public-check-icon">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                </span>
                                <span>Use a recent paystub or W-2 whenever possible.</span>
                            </div>
                            <div class="public-check-item">
                                <span class="public-check-icon">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                </span>
                                <span>Add comments only if they help clarify unusual income, withholding, or filing context.</span>
                            </div>
                            <div class="public-check-item">
                                <span class="public-check-icon">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                </span>
                                <span>If your needs go beyond a refund estimate, use the guided intake instead.</span>
                            </div>
                        </div>
                    </x-public.panel>
                </div>
            </div>
        </div>
    </section>
</div>

</x-layouts.app>
