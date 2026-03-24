<div class="mx-auto max-w-4xl">
    {{-- Progress Bar --}}
    <div class="mb-8 public-panel-subtle">
        <div class="mb-2 flex items-center justify-between">
            @foreach(['Who are you?', 'Quick Questions', 'Your Match'] as $i => $label)
                <div class="flex items-center {{ $i > 0 ? 'flex-1' : '' }}">
                    @if($i > 0)
                        <div class="mx-2 h-1 flex-1 rounded-full {{ $step > $i ? 'bg-red-600' : 'bg-slate-200' }}"></div>
                    @endif
                    <div class="flex h-9 w-9 items-center justify-center rounded-full border text-sm font-semibold
                        {{ $step > $i + 1 ? 'bg-red-600 text-white' : ($step === $i + 1 ? 'bg-[#0c3160] text-white' : 'bg-slate-200 text-slate-500') }}">
                        @if($step > $i + 1)
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                        @else
                            {{ $i + 1 }}
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
        <div class="flex justify-between px-2 text-[11px] font-medium uppercase tracking-[0.14em] text-slate-500">
            <span>Who are you?</span>
            <span>Quick Questions</span>
            <span>Your Match</span>
        </div>
    </div>

    {{-- Step 1: User Type --}}
    @if($step === 1)
    <div class="mb-8 text-center" data-aos="fade-up">
        <h2 class="public-card-title text-3xl">How can we help you today?</h2>
        <p class="mx-auto mt-3 max-w-2xl text-base leading-7 text-slate-600">Select the option that best describes you so we can match you with the right service.</p>
    </div>

    <div class="grid md:grid-cols-3 gap-6">
        {{-- Individual --}}
        <button wire:click="selectUserType('individual')"
            class="group public-service-card cursor-pointer p-8 text-left transition hover:-translate-y-0.5 hover:border-red-300 hover:shadow-xl">
            <div class="mb-5 flex h-16 w-16 items-center justify-center rounded-2xl bg-blue-50 transition-colors group-hover:bg-red-50">
                <svg class="w-8 h-8 text-[#0c3160] group-hover:text-red-600 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
            </div>
            <h3 class="mb-2 text-xl font-semibold tracking-tight text-slate-950">I'm an Individual</h3>
            <p class="text-sm text-slate-500">Personal tax filing, W-2, 1099, investments, ITIN, FBAR, and more.</p>
        </button>

        {{-- Business --}}
        <button wire:click="selectUserType('business')"
            class="group public-service-card cursor-pointer p-8 text-left transition hover:-translate-y-0.5 hover:border-red-300 hover:shadow-xl">
            <div class="mb-5 flex h-16 w-16 items-center justify-center rounded-2xl bg-blue-50 transition-colors group-hover:bg-red-50">
                <svg class="w-8 h-8 text-[#0c3160] group-hover:text-red-600 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
            </div>
            <h3 class="mb-2 text-xl font-semibold tracking-tight text-slate-950">I'm a Business Owner</h3>
            <p class="text-sm text-slate-500">LLC, S-Corp, C-Corp, partnerships, payroll, bookkeeping, and entity formation.</p>
        </button>

        {{-- CPA Firm --}}
        <button wire:click="selectUserType('cpa_firm')"
            class="group public-service-card cursor-pointer p-8 text-left transition hover:-translate-y-0.5 hover:border-red-300 hover:shadow-xl">
            <div class="mb-5 flex h-16 w-16 items-center justify-center rounded-2xl bg-blue-50 transition-colors group-hover:bg-red-50">
                <svg class="w-8 h-8 text-[#0c3160] group-hover:text-red-600 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
            </div>
            <h3 class="mb-2 text-xl font-semibold tracking-tight text-slate-950">I'm a CPA Firm</h3>
            <p class="text-sm text-slate-500">Tax preparation outsourcing, review services, and seasonal capacity support.</p>
        </button>
    </div>
    @endif

    {{-- Step 2: Triage Questions --}}
    @if($step === 2)
    <div class="mb-8 text-center" data-aos="fade-up">
        <h2 class="public-card-title text-3xl">A few quick questions</h2>
        <p class="mx-auto mt-3 max-w-2xl text-base leading-7 text-slate-600">This helps us match you with the exact service you need.</p>
    </div>

    <div class="public-form-card mx-auto max-w-2xl" data-aos="fade-up">
        @if($userType === 'individual')
            <div class="space-y-6">
                <label class="flex cursor-pointer items-center justify-between rounded-xl border border-slate-200 p-4 transition-colors hover:border-blue-300 hover:bg-slate-50/70">
                    <span class="font-medium text-slate-700">Do you have W-2 income from an employer?</span>
                    <input type="checkbox" wire:model="hasW2" class="w-5 h-5 text-red-600 rounded focus:ring-red-500">
                </label>

                <label class="flex cursor-pointer items-center justify-between rounded-xl border border-slate-200 p-4 transition-colors hover:border-blue-300 hover:bg-slate-50/70">
                    <span class="font-medium text-slate-700">Do you have 1099/freelance income?</span>
                    <input type="checkbox" wire:model="has1099" class="w-5 h-5 text-red-600 rounded focus:ring-red-500">
                </label>

                <label class="flex cursor-pointer items-center justify-between rounded-xl border border-slate-200 p-4 transition-colors hover:border-blue-300 hover:bg-slate-50/70">
                    <span class="font-medium text-slate-700">Do you have foreign bank accounts (over $10,000)?</span>
                    <input type="checkbox" wire:model="hasForeignAccounts" class="w-5 h-5 text-red-600 rounded focus:ring-red-500">
                </label>

                <label class="flex cursor-pointer items-center justify-between rounded-xl border border-slate-200 p-4 transition-colors hover:border-blue-300 hover:bg-slate-50/70">
                    <span class="font-medium text-slate-700">Do you need an ITIN (no SSN)?</span>
                    <input type="checkbox" wire:model="needsITIN" class="w-5 h-5 text-red-600 rounded focus:ring-red-500">
                </label>

                <div class="rounded-xl border border-slate-200 p-4">
                    <span class="mb-2 block font-medium text-slate-700">How urgent is your need?</span>
                    <select wire:model="urgency" class="public-select">
                        <option value="low">Not urgent — just planning ahead</option>
                        <option value="normal">Normal — current tax season</option>
                        <option value="high">Urgent — deadline approaching</option>
                        <option value="critical">Critical — IRS notice or overdue filing</option>
                    </select>
                </div>
            </div>

        @elseif($userType === 'business')
            <div class="space-y-6">
                <div class="rounded-xl border border-slate-200 p-4">
                    <span class="mb-2 block font-medium text-slate-700">What type of business do you have?</span>
                    <select wire:model="businessType" class="public-select">
                        <option value="">Select one...</option>
                        <option value="sole_prop">Sole Proprietorship</option>
                        <option value="llc">LLC</option>
                        <option value="s_corp">S-Corporation</option>
                        <option value="c_corp">C-Corporation</option>
                        <option value="partnership">Partnership</option>
                        <option value="not_formed">Haven't formed one yet</option>
                    </select>
                </div>

                <label class="flex cursor-pointer items-center justify-between rounded-xl border border-slate-200 p-4 transition-colors hover:border-blue-300 hover:bg-slate-50/70">
                    <span class="font-medium text-slate-700">Do you need to form a new entity?</span>
                    <input type="checkbox" wire:model="needsEntityFormation" class="w-5 h-5 text-red-600 rounded focus:ring-red-500">
                </label>

                <label class="flex cursor-pointer items-center justify-between rounded-xl border border-slate-200 p-4 transition-colors hover:border-blue-300 hover:bg-slate-50/70">
                    <span class="font-medium text-slate-700">Do you need bookkeeping/accounting services?</span>
                    <input type="checkbox" wire:model="needsBookkeeping" class="w-5 h-5 text-red-600 rounded focus:ring-red-500">
                </label>

                <label class="flex cursor-pointer items-center justify-between rounded-xl border border-slate-200 p-4 transition-colors hover:border-blue-300 hover:bg-slate-50/70">
                    <span class="font-medium text-slate-700">Do you have foreign bank accounts (over $10,000)?</span>
                    <input type="checkbox" wire:model="hasForeignAccounts" class="w-5 h-5 text-red-600 rounded focus:ring-red-500">
                </label>

                <div class="rounded-xl border border-slate-200 p-4">
                    <span class="mb-2 block font-medium text-slate-700">How urgent is your need?</span>
                    <select wire:model="urgency" class="public-select">
                        <option value="low">Not urgent — just planning ahead</option>
                        <option value="normal">Normal — current tax season</option>
                        <option value="high">Urgent — deadline approaching</option>
                        <option value="critical">Critical — IRS notice or overdue filing</option>
                    </select>
                </div>
            </div>

        @elseif($userType === 'cpa_firm')
            <div class="space-y-6">
                <div class="rounded-xl border border-slate-200 p-4">
                    <span class="mb-2 block font-medium text-slate-700">What type of outsourcing support do you need?</span>
                    <select wire:model="cpaServiceType" class="public-select">
                        <option value="">Select one...</option>
                        <option value="tax_prep">Tax Preparation (full prep)</option>
                        <option value="review">Review Services Only</option>
                        <option value="both">Both Prep & Review</option>
                        <option value="seasonal">Seasonal Capacity Support</option>
                    </select>
                </div>

                <div class="rounded-xl border border-slate-200 p-4">
                    <span class="mb-2 block font-medium text-slate-700">How many returns do you need help with per season?</span>
                    <select wire:model="cpaVolume" class="public-select">
                        <option value="">Select one...</option>
                        <option value="1-25">1–25 returns</option>
                        <option value="26-100">26–100 returns</option>
                        <option value="101-500">101–500 returns</option>
                        <option value="500+">500+ returns</option>
                    </select>
                </div>

                <div class="rounded-xl border border-slate-200 p-4">
                    <span class="mb-2 block font-medium text-slate-700">How urgent is your need?</span>
                    <select wire:model="urgency" class="public-select">
                        <option value="low">Not urgent — exploring options</option>
                        <option value="normal">Normal — planning for next season</option>
                        <option value="high">Urgent — need capacity now</option>
                        <option value="critical">Critical — current season overflow</option>
                    </select>
                </div>
            </div>
        @endif

        <div class="mt-8 flex justify-between">
            <button wire:click="back" class="public-button public-button-ghost border-transparent px-5 py-3 text-slate-600 hover:border-slate-200 hover:text-slate-900">
                <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                Back
            </button>
            <button wire:click="analyzeAndRoute"
                class="public-button public-button-primary px-8 py-3">
                Find My Service
                <svg class="w-4 h-4 inline ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </button>
        </div>
    </div>
    @endif

    {{-- Step 3: Recommendation --}}
    @if($step === 3)
    <div class="mb-8 text-center" data-aos="fade-up">
        <div class="public-badge-success mb-4 px-4 py-2 text-[11px]">
            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            Match Found
        </div>
        <h2 class="public-card-title text-3xl">We recommend this for you</h2>
        <p class="mx-auto mt-3 max-w-2xl text-base leading-7 text-slate-600">Based on your answers, here's the service that fits your needs.</p>
    </div>

    @if($this->recommendedService)
    <div class="public-form-card mx-auto max-w-2xl border-2 border-[rgba(12,49,96,0.22)]" data-aos="fade-up">
        <div class="flex items-start gap-5">
            <div class="w-14 h-14 bg-[#0c3160] rounded-2xl flex items-center justify-center flex-shrink-0">
                <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
            </div>
            <div class="flex-1">
                <h3 class="mb-2 text-2xl font-semibold tracking-tight text-[#0c3160]">{{ $this->recommendedService->name }}</h3>
                <p class="mb-4 text-slate-600">{{ $this->recommendedService->description }}</p>

                @if($this->recommendedService->base_price)
                <div class="flex items-baseline gap-1 mb-5">
                    <span class="text-sm text-slate-500">Starting at</span>
                    <span class="text-3xl font-bold text-[#0c3160]">${{ number_format($this->recommendedService->base_price) }}</span>
                </div>
                @endif

                <div class="flex flex-col sm:flex-row gap-3">
                    <button wire:click="goToIntake"
                        class="public-button public-button-primary flex-1 px-6 py-3.5 text-center">
                        Start My Application
                        <svg class="w-4 h-4 inline ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </button>
                    <a href="{{ route('contact') }}"
                        class="public-button public-button-ghost flex-1 border-2 border-[#0c3160] px-6 py-3.5 text-center text-[#0c3160] hover:bg-blue-50">
                        Book a Free Consultation
                    </a>
                </div>
            </div>
        </div>
    </div>
    @else
    {{-- Fallback: service type not found in DB (seeder not run or slug mismatch) --}}
    <div class="public-form-card mx-auto max-w-2xl text-center" data-aos="fade-up">
        <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-yellow-50">
            <svg class="w-7 h-7 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
            </svg>
        </div>
        <h3 class="mb-2 text-lg font-semibold text-slate-900">We couldn't load a recommendation right now</h3>
        <p class="mb-6 text-sm text-slate-500">Please try going back and resubmitting, or contact us directly for help choosing the right service.</p>
        <div class="flex flex-col sm:flex-row gap-3 justify-center">
            <a href="{{ route('contact') }}"
                class="public-button public-button-primary px-6 py-3 text-center">
                Contact Us Directly
            </a>
        </div>
    </div>
    @endif

    <div class="mt-6 text-center">
        <button wire:click="back" class="text-sm font-medium text-slate-500 transition-colors hover:text-slate-700">
            <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Not quite right? Go back and adjust
        </button>
    </div>
    @endif
</div>
