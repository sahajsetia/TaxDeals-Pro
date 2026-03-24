<div class="public-form-card">
    <h2 class="text-2xl font-semibold tracking-tight text-slate-950">Submit a referral</h2>
    <p class="mt-2 text-sm leading-7 text-slate-600">Share your details and the referral’s details. Our team will track the submission and follow up manually.</p>

    @if (session()->has('success'))
        <div class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    <form wire:submit.prevent="submit" class="mt-6 space-y-5 text-left">
        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.16em] text-slate-500">Your information</p>
        </div>
        <div>
            <input type="text" placeholder="Your name" wire:model.lazy="name" class="public-input">
            @error('name') <span class="mt-1 block text-sm text-red-500">{{ $message }}</span> @enderror
        </div>
        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <input type="email" placeholder="Your email" wire:model.lazy="email" class="public-input">
                @error('email') <span class="mt-1 block text-sm text-red-500">{{ $message }}</span> @enderror
            </div>
            <div>
                <input type="tel" placeholder="Your phone number" wire:model.lazy="phone" class="public-input">
                @error('phone') <span class="mt-1 block text-sm text-red-500">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="border-t border-slate-200 pt-5">
            <p class="text-sm font-semibold uppercase tracking-[0.16em] text-slate-500">Referral information</p>
        </div>
        <div>
            <input type="text" placeholder="Referral's name" wire:model.lazy="ref_name" class="public-input">
            @error('ref_name') <span class="mt-1 block text-sm text-red-500">{{ $message }}</span> @enderror
        </div>
        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <input type="email" placeholder="Referral's email" wire:model.lazy="ref_email" class="public-input">
                @error('ref_email') <span class="mt-1 block text-sm text-red-500">{{ $message }}</span> @enderror
            </div>
            <div>
                <input type="tel" placeholder="Referral's phone number" wire:model.lazy="ref_phone" class="public-input">
                @error('ref_phone') <span class="mt-1 block text-sm text-red-500">{{ $message }}</span> @enderror
            </div>
        </div>

        <div>
            <label class="public-form-label">Comments (optional)</label>
            <textarea wire:model.lazy="comments" rows="4" class="public-textarea"></textarea>
            @error('comments') <span class="mt-1 block text-sm text-red-500">{{ $message }}</span> @enderror
        </div>

        <button type="submit" class="public-button public-button-primary w-full">
            Submit referral
        </button>
    </form>
</div>
