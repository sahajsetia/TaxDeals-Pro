@props([
    'pageTitle',
    'pageDescription',
    'kicker',
    'title',
    'copy',
    'serviceSlug',
    'highlights' => [],
    'secondaryHref' => null,
    'secondaryLabel' => 'Talk to our team',
])

<x-layouts.app :title="$pageTitle" :description="$pageDescription">
    <div class="public-page">
        <section class="public-section">
            <div class="public-container space-y-10">
                <x-public.page-hero
                    :kicker="$kicker"
                    :title="$title"
                    :copy="$copy"
                    :primary-href="route('contact')"
                    primary-label="Book a consultation"
                    :secondary-href="$secondaryHref ?? route('services')"
                    :secondary-label="$secondaryLabel"
                >
                    <div class="space-y-4">
                        <div class="public-panel-subtle">
                            <p class="text-sm leading-7 text-slate-600">Use this intake when you already know the service lane. We keep the first pass short so the team can review the facts and respond with the right next step.</p>
                        </div>

                        @if(! empty($highlights))
                            <div class="public-highlight-list">
                                @foreach($highlights as $highlight)
                                    <div class="public-highlight-item">
                                        <span class="public-check-icon mt-0.5">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                            </svg>
                                        </span>
                                        <span>{{ $highlight }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </x-public.page-hero>

                <div>
                    <livewire:intake.intake-form service-slug="{{ $serviceSlug }}" />
                </div>
            </div>
        </section>
    </div>
</x-layouts.app>
