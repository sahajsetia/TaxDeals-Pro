<x-layouts.app title="Submission Received — US Tax Deals" description="Your information has been received. Our team will be in touch shortly.">
    <div class="public-page">
        <section class="public-section">
            <div class="public-container">
                <div class="mx-auto max-w-3xl space-y-8">
                    <div class="public-form-card text-center">
                        <div class="mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-full bg-emerald-100">
                            <svg class="h-10 w-10 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>

                        <div class="public-badge-success mb-4 px-4 py-2 text-[11px]">Submission received</div>
                        <h1 class="public-card-title text-3xl">We’ve got your information.</h1>
                        <p class="mx-auto mt-3 max-w-2xl text-base leading-7 text-slate-600">Thanks, {{ $lead->first_name }}. Your submission has been received and our team is reviewing it now.</p>

                        <div class="mt-8 grid gap-6 lg:grid-cols-[minmax(0,0.95fr)_minmax(0,1.05fr)]">
                            <div class="public-panel-subtle text-left">
                                <h3 class="text-sm font-semibold uppercase tracking-[0.16em] text-slate-500">Your submission details</h3>
                                <div class="mt-4 space-y-3 text-sm text-slate-600">
                                    <div class="flex items-center justify-between gap-4 border-b border-slate-200 pb-3">
                                        <span>Reference ID</span>
                                        <span class="font-mono text-xs font-semibold text-slate-900">{{ strtoupper(substr($lead->uuid, 0, 8)) }}</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-4 border-b border-slate-200 pb-3">
                                        <span>Name</span>
                                        <span class="font-semibold text-slate-900">{{ $lead->first_name }} {{ $lead->last_name }}</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-4 border-b border-slate-200 pb-3">
                                        <span>Email</span>
                                        <span class="font-semibold text-slate-900">{{ $lead->email }}</span>
                                    </div>
                                    @if($lead->serviceType)
                                        <div class="flex items-center justify-between gap-4">
                                            <span>Service</span>
                                            <span class="font-semibold text-slate-900">{{ $lead->serviceType->name }}</span>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <div class="public-panel text-left">
                                <h3 class="text-lg font-semibold tracking-tight text-slate-950">What happens next</h3>
                                <div class="mt-5 space-y-4 text-sm leading-7 text-slate-600">
                                    <div class="flex items-start gap-3">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-blue-100 text-xs font-semibold text-[#0c3160]">1</span>
                                        <div>
                                            <p class="font-semibold text-slate-900">Review and match</p>
                                            <p>Our intake system and team review the submission and route it to the right specialist.</p>
                                        </div>
                                    </div>
                                    <div class="flex items-start gap-3">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-blue-100 text-xs font-semibold text-[#0c3160]">2</span>
                                        <div>
                                            <p class="font-semibold text-slate-900">We’ll reach out</p>
                                            <p>Expect a call or email within one business day to discuss needs and next steps.</p>
                                        </div>
                                    </div>
                                    <div class="flex items-start gap-3">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-blue-100 text-xs font-semibold text-[#0c3160]">3</span>
                                        <div>
                                            <p class="font-semibold text-slate-900">Secure portal access</p>
                                            <p>If applicable, you’ll receive portal access to upload documents and track progress.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                            <a href="{{ route('home') }}" class="public-button public-button-primary px-6 py-3">Back to home</a>
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', config('app.business_phone')) }}" class="public-button public-button-ghost px-6 py-3">Call {{ config('app.business_phone') }}</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</x-layouts.app>
