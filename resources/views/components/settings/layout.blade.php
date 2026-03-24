<div class="legacy-admin-page">
    <div class="legacy-admin-card">
        <div class="grid gap-6 lg:grid-cols-[220px_minmax(0,1fr)]">
            <div class="space-y-2">
                <div class="legacy-admin-kicker">Settings</div>
                <div class="space-y-1">
                    <a href="{{ route('settings.profile') }}" class="{{ request()->routeIs('settings.profile') ? 'legacy-admin-nav-link legacy-admin-nav-link-active' : 'legacy-admin-nav-link' }}" wire:navigate>
                        {{ __('Profile') }}
                    </a>
                    <a href="{{ route('settings.password') }}" class="{{ request()->routeIs('settings.password') ? 'legacy-admin-nav-link legacy-admin-nav-link-active' : 'legacy-admin-nav-link' }}" wire:navigate>
                        {{ __('Password') }}
                    </a>
                </div>
            </div>

            <div class="space-y-5 border-t border-slate-200 pt-6 lg:border-l lg:border-t-0 lg:pl-8 lg:pt-0">
                <div>
                    <h2 class="text-2xl font-semibold tracking-tight text-slate-950">{{ $heading ?? '' }}</h2>
                    <p class="mt-2 text-sm leading-7 text-slate-500">{{ $subheading ?? '' }}</p>
                </div>

                <div class="w-full max-w-2xl">
                    {{ $slot }}
                </div>
            </div>
        </div>
    </div>
</div>
