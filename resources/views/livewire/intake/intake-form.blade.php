<div class="mx-auto max-w-3xl">
    @if($submitted)
        <div class="public-form-card text-center" data-aos="fade-up">
            <div class="mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-full bg-emerald-100">
                <svg class="h-10 w-10 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
            </div>

            <div class="public-badge-success mb-4 px-4 py-2 text-[11px]">Inquiry received</div>
            <h2 class="public-card-title text-3xl">You're all set.</h2>
            <p class="mx-auto mt-3 max-w-xl text-base leading-7 text-slate-600">Thank you, {{ $firstName }}. We've received your information and our team will review it shortly.</p>

            <div class="mx-auto mt-8 max-w-xl space-y-4">
                <div class="public-panel-subtle text-left">
                    <h4 class="text-sm font-semibold uppercase tracking-[0.16em] text-slate-500">What happens next</h4>
                    <div class="mt-4 space-y-4 text-sm leading-7 text-slate-600">
                        <div class="flex items-start gap-3">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-blue-100 text-xs font-semibold text-[#0c3160]">1</span>
                            <span>Our team reviews your submission, usually within one business day.</span>
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-blue-100 text-xs font-semibold text-[#0c3160]">2</span>
                            <span>We’ll reach out via {{ $preferredContact }} to discuss the right next step.</span>
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-blue-100 text-xs font-semibold text-[#0c3160]">3</span>
                            <span>If applicable, you’ll receive secure portal access for documents and status tracking.</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                <a href="{{ route('contact') }}" class="public-button public-button-primary px-6 py-3">Book a free consultation</a>
                <a href="{{ route('home') }}" class="public-button public-button-ghost px-6 py-3">Back to home</a>
            </div>
        </div>
    @else
        <div class="mb-8 text-center">
            <div class="public-badge-info mb-4 px-4 py-2 text-[11px]">{{ $serviceType->name }}</div>
            <h2 class="public-card-title text-3xl">Let's get started.</h2>
            <p class="mx-auto mt-3 max-w-2xl text-base leading-7 text-slate-600">Fill out this short form and we'll take it from here. It takes about two minutes.</p>
        </div>

        <div class="public-panel-subtle mb-8">
            <div class="mb-2 flex items-center justify-between text-sm text-slate-500">
                <span>Step {{ $currentStep }} of {{ $totalSteps }}</span>
                <span>{{ round(($currentStep / $totalSteps) * 100) }}% complete</span>
            </div>
            <div class="h-2 w-full rounded-full bg-slate-200">
                <div
                    class="h-2 rounded-full bg-red-600 transition-all duration-500"
                    style="width: {{ ($currentStep / $totalSteps) * 100 }}%"
                ></div>
            </div>
        </div>

        <div class="public-form-card">
            @if($currentStep === 1)
                <div>
                    <h3 class="public-card-title text-2xl">Contact information</h3>
                    <p class="mt-2 text-sm leading-7 text-slate-500">We’ll use this to reach out and set up your case.</p>

                    <div class="mt-6 grid gap-5 sm:grid-cols-2">
                        <div>
                            <label class="public-form-label">First Name *</label>
                            <input type="text" wire:model="firstName" class="public-input" placeholder="John">
                            @error('firstName') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="public-form-label">Last Name *</label>
                            <input type="text" wire:model="lastName" class="public-input" placeholder="Doe">
                            @error('lastName') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="mt-5">
                        <label class="public-form-label">Email Address *</label>
                        <input type="email" wire:model="email" class="public-input" placeholder="john@example.com">
                        @error('email') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div class="mt-5">
                        <label class="public-form-label">Phone Number</label>
                        <input type="tel" wire:model="phone" class="public-input" placeholder="(555) 123-4567">
                        @error('phone') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>
                </div>
            @endif

            @if($currentStep === 2)
                <div>
                    <h3 class="public-card-title text-2xl">About your situation</h3>
                    <p class="mt-2 text-sm leading-7 text-slate-500">Help us understand your needs so we can route you cleanly.</p>

                    <div class="mt-6 space-y-5">
                        @forelse($serviceType->intake_questions ?? [] as $index => $question)
                            <div class="rounded-2xl border border-slate-200 p-5">
                                <label class="mb-3 block text-sm font-medium text-slate-700">
                                    {{ $question['q'] }}
                                </label>

                                @if($question['type'] === 'boolean')
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-4 py-3 hover:bg-slate-50">
                                            <input type="radio" wire:model="answers.{{ $index }}" value="1" class="text-red-600 focus:ring-red-500">
                                            <span class="text-sm text-slate-700">Yes</span>
                                        </label>
                                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-4 py-3 hover:bg-slate-50">
                                            <input type="radio" wire:model="answers.{{ $index }}" value="0" class="text-red-600 focus:ring-red-500">
                                            <span class="text-sm text-slate-700">No</span>
                                        </label>
                                    </div>
                                @elseif($question['type'] === 'select')
                                    <select wire:model="answers.{{ $index }}" class="public-select">
                                        <option value="">Select one...</option>
                                        @foreach($question['options'] ?? [] as $option)
                                            <option value="{{ $option }}">{{ $option }}</option>
                                        @endforeach
                                    </select>
                                @elseif($question['type'] === 'multiselect')
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        @foreach($question['options'] ?? [] as $option)
                                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-4 py-3 hover:bg-slate-50">
                                                <input type="checkbox" wire:model="answers.{{ $index }}" value="{{ $option }}" class="rounded text-red-600 focus:ring-red-500">
                                                <span class="text-sm text-slate-700">{{ $option }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                @elseif($question['type'] === 'number')
                                    <input type="number" wire:model="answers.{{ $index }}" class="public-input" min="0" placeholder="0">
                                @else
                                    <input type="text" wire:model="answers.{{ $index }}" class="public-input" placeholder="Your answer...">
                                @endif
                            </div>
                        @empty
                            <div class="public-empty">No extra questions are required for this intake path right now.</div>
                        @endforelse
                    </div>
                </div>
            @endif

            @if($currentStep === 3)
                <div>
                    <h3 class="public-card-title text-2xl">Almost done</h3>
                    <p class="mt-2 text-sm leading-7 text-slate-500">Just a couple more details and you're all set.</p>

                    <div class="mt-6 space-y-5">
                        <div class="rounded-2xl border border-slate-200 p-5">
                            <label class="public-form-label">How urgent is this?</label>
                            <select wire:model="urgency" class="public-select">
                                <option value="low">Not urgent — just planning ahead</option>
                                <option value="medium">Normal — current tax season</option>
                                <option value="high">Urgent — deadline approaching</option>
                                <option value="critical">Critical — IRS notice or past-due filing</option>
                            </select>
                        </div>

                        <div class="rounded-2xl border border-slate-200 p-5">
                            <label class="public-form-label">Preferred way to reach you?</label>
                            <div class="grid gap-3 sm:grid-cols-3">
                                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-4 py-3 hover:bg-slate-50">
                                    <input type="radio" wire:model="preferredContact" value="email" class="text-red-600 focus:ring-red-500">
                                    <span class="text-sm text-slate-700">Email</span>
                                </label>
                                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-4 py-3 hover:bg-slate-50">
                                    <input type="radio" wire:model="preferredContact" value="phone" class="text-red-600 focus:ring-red-500">
                                    <span class="text-sm text-slate-700">Phone</span>
                                </label>
                                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-4 py-3 hover:bg-slate-50">
                                    <input type="radio" wire:model="preferredContact" value="either" class="text-red-600 focus:ring-red-500">
                                    <span class="text-sm text-slate-700">Either</span>
                                </label>
                            </div>
                        </div>

                        <div>
                            <label class="public-form-label">Anything else we should know?</label>
                            <textarea wire:model="additionalNotes" rows="3" class="public-textarea" placeholder="Optional — any additional context about your situation..."></textarea>
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-slate-50/80 p-5">
                            <label class="flex cursor-pointer items-start gap-3">
                                <input type="checkbox" wire:model="consentGiven" class="mt-1 rounded text-red-600 focus:ring-red-500">
                                <span class="text-sm leading-7 text-slate-600">
                                    I agree to be contacted by US Tax Deals regarding my inquiry. I understand that this is not a formal engagement and no tax advice will be provided until a signed engagement letter is in place.
                                </span>
                            </label>
                            @error('consentGiven') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>
            @endif

            <div class="mt-8 flex justify-between border-t border-slate-100 pt-6">
                @if($currentStep > 1)
                    <button wire:click="previousStep" class="public-button public-button-ghost px-5 py-3 text-slate-600">
                        <svg class="mr-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                        Back
                    </button>
                @else
                    <div></div>
                @endif

                @if($currentStep < $totalSteps)
                    <button wire:click="nextStep" class="public-button public-button-primary px-8 py-3">
                        Continue
                        <svg class="ml-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>
                @else
                    <button
                        wire:click="submit"
                        class="public-button public-button-secondary px-8 py-3"
                        wire:loading.attr="disabled"
                        wire:loading.class="opacity-50 cursor-wait"
                    >
                        <span wire:loading.remove>Submit application</span>
                        <span wire:loading class="inline-flex items-center gap-2">
                            <svg class="h-5 w-5 animate-spin" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none" />
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                            </svg>
                            Submitting...
                        </span>
                    </button>
                @endif
            </div>
        </div>

        <div class="mt-8 flex flex-wrap justify-center gap-3 text-xs font-medium tracking-[0.14em] text-slate-500 uppercase">
            <span class="public-badge-neutral px-4 py-2">256-bit SSL encrypted</span>
            <span class="public-badge-neutral px-4 py-2">IRS registered</span>
            <span class="public-badge-neutral px-4 py-2">Response within 1 business day</span>
        </div>
    @endif
</div>
