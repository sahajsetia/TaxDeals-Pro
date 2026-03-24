<div class="legacy-admin-page">
    <x-admin.page-header
        title="{{ __('Edit Testimonial') }}"
        subtitle="{{ __('Update quote text, media, and publishing controls without leaving the content utility layer.') }}"
        kicker="{{ __('Content') }}"
        :back-href="route('testimonials.index')"
        back-label="{{ __('Back to Testimonials') }}"
    />

    <div class="legacy-admin-form-shell">
        <form wire:submit.prevent="submit" class="space-y-6">
            <div class="grid gap-5 md:grid-cols-2">
                <div>
                    <label class="public-form-label">{{ __('Client name') }}</label>
                    <input wire:model="client_name" class="public-input" />
                    @error('client_name')<div class="mt-1 text-sm text-red-600">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="public-form-label">{{ __('Role or company') }}</label>
                    <input wire:model="client_title" class="public-input" />
                    @error('client_title')<div class="mt-1 text-sm text-red-600">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="public-form-label">{{ __('Headline') }}</label>
                    <input wire:model="headline" class="public-input" />
                    @error('headline')<div class="mt-1 text-sm text-red-600">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="public-form-label">{{ __('Location label') }}</label>
                    <input wire:model="location_label" class="public-input" />
                    @error('location_label')<div class="mt-1 text-sm text-red-600">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="public-form-label">{{ __('Service line') }}</label>
                    <select wire:model="service_line" class="public-select">
                        @foreach($serviceLines as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('service_line')<div class="mt-1 text-sm text-red-600">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="public-form-label">{{ __('Rating') }}</label>
                    <select wire:model="rating" class="public-select">
                        @for($stars = 5; $stars >= 1; $stars--)
                            <option value="{{ $stars }}">{{ $stars }} / 5</option>
                        @endfor
                    </select>
                    @error('rating')<div class="mt-1 text-sm text-red-600">{{ $message }}</div>@enderror
                </div>
            </div>

            <div>
                <label class="public-form-label">{{ __('Review text') }}</label>
                <textarea wire:model="quote" rows="6" class="public-textarea"></textarea>
                @error('quote')<div class="mt-1 text-sm text-red-600">{{ $message }}</div>@enderror
            </div>

            <div class="grid gap-5 md:grid-cols-2">
                <div>
                    <label class="public-form-label">{{ __('Customer photo') }}</label>
                    <input type="file" wire:model="photo" class="public-input p-2" />
                    @if($testimonial->photo_url)
                        <div class="mt-3">
                            <img src="{{ $testimonial->photo_url }}" alt="{{ $testimonial->client_name }}" class="h-24 w-24 rounded-2xl object-cover" />
                        </div>
                    @endif
                    @error('photo')<div class="mt-1 text-sm text-red-600">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="public-form-label">{{ __('Customer video URL') }}</label>
                    <input wire:model="video_url" class="public-input" />
                    @if($testimonial->video_url)
                        <a href="{{ $testimonial->video_url }}" target="_blank" rel="noopener noreferrer" class="mt-3 inline-flex text-sm font-medium text-blue-700 hover:text-blue-900">Open current video link</a>
                    @endif
                    @error('video_url')<div class="mt-1 text-sm text-red-600">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="grid gap-5 md:grid-cols-3">
                <div>
                    <label class="public-form-label">{{ __('Display priority') }}</label>
                    <input wire:model="sort_order" type="number" min="0" class="public-input" />
                    @error('sort_order')<div class="mt-1 text-sm text-red-600">{{ $message }}</div>@enderror
                </div>
                <label class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                    <input type="checkbox" wire:model="is_featured" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500" />
                    <span>Feature this testimonial</span>
                </label>
                <label class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                    <input type="checkbox" wire:model="is_published" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500" />
                    <span>Publish to public pages</span>
                </label>
            </div>

            <div class="flex justify-end gap-3">
                <a href="{{ route('testimonials.index') }}" class="legacy-admin-button legacy-admin-button-ghost">{{ __('Cancel') }}</a>
                <button type="submit" class="legacy-admin-button legacy-admin-button-primary">{{ __('Save Changes') }}</button>
            </div>
        </form>
    </div>
</div>
