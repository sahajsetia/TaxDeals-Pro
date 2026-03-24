<div class="legacy-admin-page">
    <x-admin.page-header
        title="{{ __('Create Testimonial') }}"
        subtitle="{{ __('Add review proof, optional media, and publishing state in one place.') }}"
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
                    <input wire:model="headline" class="public-input" placeholder="Optional short trust headline" />
                    @error('headline')<div class="mt-1 text-sm text-red-600">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="public-form-label">{{ __('Location label') }}</label>
                    <input wire:model="location_label" class="public-input" placeholder="City, State or Country" />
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
                <textarea wire:model="quote" rows="6" class="public-textarea" placeholder="Paste the approved testimonial text."></textarea>
                @error('quote')<div class="mt-1 text-sm text-red-600">{{ $message }}</div>@enderror
            </div>

            <div class="grid gap-5 md:grid-cols-2">
                <div>
                    <label class="public-form-label">{{ __('Customer photo') }}</label>
                    <input type="file" wire:model="photo" class="public-input p-2" />
                    <p class="mt-2 text-xs leading-5 text-slate-500">Optional. Use a client-approved image only.</p>
                    @error('photo')<div class="mt-1 text-sm text-red-600">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="public-form-label">{{ __('Customer video URL') }}</label>
                    <input wire:model="video_url" class="public-input" placeholder="YouTube or Vimeo link" />
                    <p class="mt-2 text-xs leading-5 text-slate-500">V1 uses video URLs and safe embeds instead of raw video uploads.</p>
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
                <button type="submit" class="legacy-admin-button legacy-admin-button-primary">{{ __('Save Testimonial') }}</button>
            </div>
        </form>
    </div>
</div>
