<div class="public-form-card">
    <div class="mb-6">
        <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-slate-500">Refund estimate request</p>
        <h2 class="mt-3 text-3xl font-semibold tracking-tight text-slate-950">Submit your information</h2>
        <p class="mt-3 text-sm leading-7 text-slate-600">
            Send your core contact details and supporting files. Staff will review the request and follow up on the estimate path.
        </p>
    </div>

    @if (session()->has('success'))
        <div class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-4 text-sm font-medium text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    <form wire:submit.prevent="submit" class="space-y-5" enctype="multipart/form-data">
        <div>
            <label class="public-form-label" for="refund-name">Your name</label>
            <input id="refund-name" type="text" placeholder="John Doe" wire:model.lazy="name" class="public-input">
            @error('name') <span class="mt-2 block text-sm text-red-600">{{ $message }}</span> @enderror
        </div>

        <div class="grid gap-5 md:grid-cols-2">
            <div>
                <label class="public-form-label" for="refund-email">Email address</label>
                <input id="refund-email" type="email" placeholder="john@example.com" wire:model.lazy="email" class="public-input">
                @error('email') <span class="mt-2 block text-sm text-red-600">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="public-form-label" for="refund-phone">Phone number</label>
                <input id="refund-phone" type="tel" placeholder="+1 (570) 604-8877" wire:model.lazy="phone" class="public-input">
                @error('phone') <span class="mt-2 block text-sm text-red-600">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="rounded-[1.4rem] border border-slate-200 bg-slate-50/80 p-5">
            <label class="public-form-label" for="refund-primary-document">Latest paystub or W-2</label>
            <input id="refund-primary-document" type="file" wire:model="primaryDocument" class="public-file-input">
            @error('primaryDocument') <span class="mt-2 block text-sm text-red-600">{{ $message }}</span> @enderror
        </div>

        <div class="rounded-[1.4rem] border border-slate-200 bg-slate-50/80 p-5">
            <label class="public-form-label" for="refund-additional-documents">Additional documents (optional)</label>
            <input id="refund-additional-documents" type="file" wire:model="additionalDocuments" multiple class="public-file-input">
            @error('additionalDocuments.*') <span class="mt-2 block text-sm text-red-600">{{ $message }}</span> @enderror
        </div>

        <div>
            <label class="public-form-label" for="refund-comments">Comments (optional)</label>
            <textarea id="refund-comments" wire:model.lazy="comments" rows="4" class="public-textarea" placeholder="Anything we should know about your filing situation?"></textarea>
            @error('comments') <span class="mt-2 block text-sm text-red-600">{{ $message }}</span> @enderror
        </div>

        <button type="submit" class="public-button public-button-primary w-full justify-center cursor-pointer">
            Submit request
        </button>
    </form>
</div>
