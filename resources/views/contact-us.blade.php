<x-layouts.app 
    :title="__('Contact US Tax Deals | Speak With a Tax or Bookkeeping Specialist')"
    :description="__('Contact US Tax Deals for tax, bookkeeping, entity formation, and compliance support. Share your situation and our team will route you to the right next step.')"
>
    @php
        $offices = [
            ['name' => 'Delaware', 'address' => '254 Chapman Rd, Ste 208 #23201, Newark, Delaware 19702', 'href' => 'https://www.google.com/maps?q=254+Chapman+Rd,+Ste+208+%2323201,+Newark,+Delaware+19702+US'],
            ['name' => 'New Jersey (postal address)', 'address' => '20 Foxwood Dr, Morris Plains, New Jersey 07950', 'href' => 'https://www.google.com/maps?q=20+Foxwood+Dr,+Morris+Plains,+NJ+07950'],
        ];
    @endphp

    <div class="public-page">
        <section class="public-section">
            <div class="public-container">
                <x-public.page-hero
                    kicker="Contact"
                    title="Talk to a team that can route your tax or bookkeeping issue clearly."
                    copy="Use the form to explain what you need, share availability, and let our team place you into the right service path without unnecessary back-and-forth."
                    :primary-href="route('get-started')"
                    primary-label="Prefer guided intake?"
                    :secondary-href="route('services')"
                    secondary-label="View services"
                >
                    <div class="public-panel-subtle">
                        <p class="public-section-kicker">Response approach</p>
                        <div class="mt-4 space-y-3 text-sm leading-7 text-slate-600">
                            <p>Human-reviewed intake and consultation follow-up.</p>
                            <p>Clear routing across tax filing, bookkeeping, entity formation, and compliance work.</p>
                            <p>Portal-backed communication for ongoing cases after engagement.</p>
                        </div>
                    </div>
                </x-public.page-hero>
            </div>
        </section>

        <section class="public-section pt-0">
            <div class="public-container">
                <div class="public-grid-2 items-start">
                    <div class="public-form-card">
                        <h2 class="public-card-title">Send us your request</h2>
                        <p class="public-card-copy">Share your details, explain the situation, and include a consultation window if you want a callback.</p>
                        <div class="mt-6">
                            <livewire:contact-form />
                        </div>
                    </div>

                    <div class="space-y-5">
                        <div class="public-panel">
                            <h2 class="public-card-title">Office and support details</h2>
                            <div class="mt-5 space-y-5 text-sm leading-7 text-slate-600">
                                @foreach($offices as $office)
                                    <div>
                                        <p class="font-semibold text-slate-900">{{ $office['name'] }}</p>
                                        <a href="{{ $office['href'] }}" target="_blank" class="public-inline-link">{{ $office['address'] }}</a>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="public-panel-subtle">
                            <p class="public-section-kicker">Best ways to start</p>
                            <div class="mt-4 flex flex-wrap gap-3">
                                <a href="{{ route('refund-estimate') }}" class="public-pill-link">Refund estimate</a>
                                <a href="{{ route('pricing') }}" class="public-pill-link">Pricing guidance</a>
                                <a href="{{ route('faq') }}" class="public-pill-link">FAQ</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</x-layouts.app>
