<div class="legacy-admin-page">
    <x-admin.page-header
        title="{{ __('Testimonials') }}"
        subtitle="{{ __('Manage public reviews, client proof, customer photos, and optional video links from the legacy content utility area.') }}"
        kicker="{{ __('Content') }}"
    >
        <a href="{{ route('testimonials.create') }}" class="legacy-admin-button legacy-admin-button-primary">{{ __('Create Testimonial') }}</a>
    </x-admin.page-header>

    <div class="legacy-admin-toolbar">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search testimonials..." data-flux-control class="legacy-admin-search" />

        <select wire:model.live="status" class="public-select max-w-[14rem]">
            <option value="all">All statuses</option>
            <option value="published">Published</option>
            <option value="draft">Draft</option>
        </select>
    </div>

    @if (session()->has('success'))
        <x-admin.alert tone="success">{{ session('success') }}</x-admin.alert>
    @endif

    <div class="legacy-admin-table-shell">
        <table class="legacy-admin-table">
            <thead>
                <tr>
                    <th>{{ __('Client') }}</th>
                    <th>{{ __('Service') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('Media') }}</th>
                    <th>{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($testimonials as $testimonial)
                    <tr wire:key="testimonial-row-{{ $testimonial->id }}">
                        <td>
                            <div class="font-medium text-slate-900">{{ $testimonial->client_name }}</div>
                            <div class="mt-1 text-sm text-slate-500">{{ $testimonial->client_title ?: 'No role supplied' }}</div>
                            @if($testimonial->headline)
                                <div class="mt-2 text-xs uppercase tracking-[0.14em] text-slate-500">{{ $testimonial->headline }}</div>
                            @endif
                        </td>
                        <td>
                            <div class="text-sm text-slate-700">{{ $testimonial->service_line_label ?: 'General proof' }}</div>
                            <div class="mt-1 text-xs text-slate-500">{{ $testimonial->location_label ?: 'Location not shown' }}</div>
                        </td>
                        <td>
                            <div class="flex flex-wrap gap-2">
                                <span class="inline-flex rounded-full border px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.14em] {{ $testimonial->published_at ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-slate-200 bg-slate-100 text-slate-600' }}">
                                    {{ $testimonial->published_at ? 'Published' : 'Draft' }}
                                </span>
                                @if($testimonial->is_featured)
                                    <span class="inline-flex rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-blue-700">Featured</span>
                                @endif
                            </div>
                            <div class="mt-2 text-xs text-slate-500">
                                {{ $testimonial->rating }}/5 stars · order {{ $testimonial->sort_order }}
                            </div>
                        </td>
                        <td class="text-sm text-slate-600">
                            <div>{{ $testimonial->photo_path ? 'Photo attached' : 'No photo' }}</div>
                            <div class="mt-1">{{ $testimonial->video_url ? 'Video link ready' : 'No video' }}</div>
                        </td>
                        <td>
                            <div class="flex flex-wrap gap-2">
                                <a href="{{ route('testimonials.show', $testimonial) }}" class="legacy-admin-button legacy-admin-button-ghost px-3 py-2">{{ __('Show') }}</a>
                                <a href="{{ route('testimonials.edit', $testimonial) }}" class="legacy-admin-button legacy-admin-button-secondary px-3 py-2">{{ __('Edit') }}</a>
                                <button wire:click="destroy({{ $testimonial->id }})" onclick="confirm('Are you sure you want to delete this testimonial?') || event.stopImmediatePropagation()" class="legacy-admin-button legacy-admin-button-danger px-3 py-2">{{ __('Delete') }}</button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <x-admin.empty-state title="{{ __('No testimonials found') }}" copy="{{ __('Create the first testimonial or adjust the filters.') }}" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>
        {{ $testimonials->links() }}
    </div>
</div>
