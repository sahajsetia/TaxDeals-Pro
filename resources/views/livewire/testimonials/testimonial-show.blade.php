<div class="legacy-admin-page">
    <x-admin.page-header
        title="{{ $testimonial->client_name }}"
        subtitle="{{ $testimonial->headline ?: ($testimonial->client_title ?: 'Public testimonial preview') }}"
        kicker="{{ __('Content') }}"
        :back-href="route('testimonials.index')"
        back-label="{{ __('Back to Testimonials') }}"
    >
        <a href="{{ route('testimonials.edit', $testimonial) }}" class="legacy-admin-button legacy-admin-button-secondary">{{ __('Edit') }}</a>
        <button type="button" wire:click="destroy" wire:confirm="Are you sure you want to delete this testimonial?" class="legacy-admin-button legacy-admin-button-danger">{{ __('Delete') }}</button>
    </x-admin.page-header>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)]">
        <div class="legacy-admin-card">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex rounded-full border px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.14em] {{ $testimonial->published_at ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-slate-200 bg-slate-100 text-slate-600' }}">
                    {{ $testimonial->published_at ? 'Published' : 'Draft' }}
                </span>
                @if($testimonial->is_featured)
                    <span class="inline-flex rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-blue-700">Featured</span>
                @endif
                @if($testimonial->service_line_label)
                    <span class="inline-flex rounded-full border border-slate-200 bg-white px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-slate-600">{{ $testimonial->service_line_label }}</span>
                @endif
            </div>

            <div class="mt-6 rounded-[1.8rem] border border-slate-200 bg-white p-6 shadow-[0_20px_60px_rgba(15,23,42,0.08)]">
                <div class="flex items-center gap-4">
                    @if($testimonial->photo_url)
                        <img src="{{ $testimonial->photo_url }}" alt="{{ $testimonial->client_name }}" class="h-16 w-16 rounded-2xl object-cover" />
                    @else
                        <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-blue-50 text-lg font-semibold text-blue-700">{{ $testimonial->initials }}</div>
                    @endif
                    <div>
                        <div class="text-sm font-semibold text-slate-900">{{ $testimonial->client_name }}</div>
                        <div class="mt-1 text-sm text-slate-500">{{ $testimonial->client_title ?: 'Client role not shown' }}</div>
                        @if($testimonial->location_label)
                            <div class="mt-1 text-xs uppercase tracking-[0.16em] text-slate-400">{{ $testimonial->location_label }}</div>
                        @endif
                    </div>
                </div>

                @if($testimonial->headline)
                    <div class="mt-6 text-xs font-semibold uppercase tracking-[0.16em] text-slate-500">{{ $testimonial->headline }}</div>
                @endif

                <p class="mt-4 text-base leading-8 text-slate-700">“{{ $testimonial->quote }}”</p>

                <div class="mt-6 flex items-center gap-1 text-amber-500">
                    @for($i = 1; $i <= $testimonial->rating; $i++)
                        <span>★</span>
                    @endfor
                    @for($i = $testimonial->rating + 1; $i <= 5; $i++)
                        <span class="text-slate-300">★</span>
                    @endfor
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="legacy-admin-card">
                <h2 class="text-lg font-semibold text-slate-900">{{ __('Publishing Summary') }}</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                        <div class="text-xs uppercase tracking-[0.16em] text-slate-500">{{ __('Published at') }}</div>
                        <div class="mt-2 text-sm font-medium text-slate-900">{{ $testimonial->published_at?->format('M d, Y g:i A') ?: 'Draft only' }}</div>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                        <div class="text-xs uppercase tracking-[0.16em] text-slate-500">{{ __('Display order') }}</div>
                        <div class="mt-2 text-sm font-medium text-slate-900">{{ $testimonial->sort_order }}</div>
                    </div>
                </div>
            </div>

            @if($testimonial->video_embed_url)
                <div class="legacy-admin-card">
                    <h2 class="text-lg font-semibold text-slate-900">{{ __('Video Preview') }}</h2>
                    <div class="mt-4 overflow-hidden rounded-[1.6rem] border border-slate-200">
                        <iframe
                            src="{{ $testimonial->video_embed_url }}"
                            title="Customer video testimonial"
                            class="aspect-video w-full"
                            loading="lazy"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                            allowfullscreen
                        ></iframe>
                    </div>
                </div>
            @elseif($testimonial->video_url)
                <div class="legacy-admin-card">
                    <h2 class="text-lg font-semibold text-slate-900">{{ __('Video Link') }}</h2>
                    <a href="{{ $testimonial->video_url }}" target="_blank" rel="noopener noreferrer" class="mt-4 inline-flex text-sm font-medium text-blue-700 hover:text-blue-900">
                        {{ __('Open customer video') }}
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>
