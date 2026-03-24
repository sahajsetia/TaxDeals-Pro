@php
    $businessPhone = config('app.business_phone');
    $businessPhoneHref = $businessPhone ? preg_replace('/[^0-9+]/', '', $businessPhone) : null;
    $businessEmail = config('app.business_email');

    $serviceLinks = [
        [
            'title' => 'Accounting & Bookkeeping',
            'copy' => 'Dedicated back-office support and reporting for CPA firms and growing businesses.',
            'href' => route('accounting-bookkeeping-services'),
        ],
        [
            'title' => 'Federal & State Tax',
            'copy' => 'Accurate filing, planning, and multi-state support for individual returns.',
            'href' => route('federal-state-tax'),
        ],
        [
            'title' => 'FBAR / FATCA',
            'copy' => 'Cross-border compliance and foreign account reporting handled by specialists.',
            'href' => route('fbar-fatca-processing'),
        ],
        [
            'title' => 'Corporate Tax',
            'copy' => 'Entity returns, partnership filings, and business compliance workflows.',
            'href' => route('corporate-tax'),
        ],
        [
            'title' => 'ITIN Services',
            'copy' => 'Certified support for new ITIN applications and renewals.',
            'href' => route('itin-processing'),
        ],
        [
            'title' => 'Entity Formation',
            'copy' => 'Start the right business structure with tax-aware setup guidance.',
            'href' => route('entity-formation'),
        ],
    ];

    $dashboardHref = null;
    $dashboardLabel = null;

    if (auth()->check()) {
        if (auth()->user()->hasAnyRole(['Admin', 'Staff', 'Preparer', 'Reviewer'])) {
            $dashboardHref = route('staff.dashboard');
            $dashboardLabel = 'Staff Panel';
        } elseif (auth()->user()->hasRole('Client')) {
            $dashboardHref = route('portal.dashboard');
            $dashboardLabel = 'Client Portal';
        } elseif (auth()->user()->hasRole('Editor')) {
            $dashboardHref = route('dashboard');
            $dashboardLabel = 'Legacy Admin';
        }
    }
@endphp

<div class="public-topbar">
    <div class="public-topbar-inner">
        <div class="flex flex-wrap items-center gap-4 text-xs text-white/75">
            @if($businessPhone && $businessPhoneHref)
                <a href="tel:{{ $businessPhoneHref }}" class="transition hover:text-white">{{ $businessPhone }}</a>
            @endif
            @if($businessEmail)
                <a href="mailto:{{ $businessEmail }}" class="transition hover:text-white">{{ $businessEmail }}</a>
            @endif
        </div>
        <div class="hidden items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.18em] text-white/70 sm:flex">
            <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
            IRS-registered professionals
        </div>
    </div>
</div>

<header class="public-header">
    <div class="public-header-inner">
        <a href="{{ route('home') }}" class="public-logo">
            <span class="public-logo-mark">
                <img src="{{ asset('images/logo.svg') }}" alt="US Tax Deals" class="h-7 w-auto">
            </span>
            <span class="public-logo-copy">
                <span class="public-logo-name">US Tax Deals</span>
                <span class="public-logo-subtitle">TaxDeas Pro</span>
            </span>
        </a>

        <nav class="public-nav" aria-label="Primary">
            <a href="{{ route('home') }}" class="public-nav-link" data-current="{{ request()->routeIs('home') ? 'true' : 'false' }}">Home</a>
            <a href="{{ route('about') }}" class="public-nav-link" data-current="{{ request()->routeIs('about') ? 'true' : 'false' }}">Company</a>

            <div class="relative" id="public-services">
                <button type="button" class="public-nav-button" id="public-services-toggle" aria-expanded="false" aria-controls="public-services-menu">
                    Services
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <div class="public-nav-dropdown" id="public-services-menu" data-open="false">
                    <div class="public-nav-grid">
                        @foreach($serviceLinks as $link)
                            <a href="{{ $link['href'] }}" class="public-nav-card">
                                <p class="public-nav-card-title">{{ $link['title'] }}</p>
                                <p class="public-nav-card-copy">{{ $link['copy'] }}</p>
                            </a>
                        @endforeach
                    </div>
                    <div class="mt-5 flex items-center justify-between gap-4 rounded-[1.4rem] border border-slate-200 bg-slate-50/90 px-5 py-4">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">Need help choosing the right service?</p>
                            <p class="mt-1 text-xs text-slate-500">Start with a guided intake and we will route you correctly.</p>
                        </div>
                        <a href="{{ route('get-started') }}" class="public-button public-button-primary shrink-0">Get started</a>
                    </div>
                </div>
            </div>

            <a href="{{ route('refund-estimate') }}" class="public-nav-link" data-current="{{ request()->routeIs('refund-estimate') ? 'true' : 'false' }}">Refund Estimate</a>
            <a href="{{ route('blog.index') }}" class="public-nav-link" data-current="{{ request()->routeIs('blog.*') ? 'true' : 'false' }}">Resources</a>
            <a href="{{ route('contact') }}" class="public-nav-link" data-current="{{ request()->routeIs('contact') ? 'true' : 'false' }}">Contact</a>
        </nav>

        <div class="public-nav-auth">
            @auth
                @if($dashboardHref)
                    <a href="{{ $dashboardHref }}" class="public-button public-button-ghost">{{ $dashboardLabel }}</a>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="public-button public-button-secondary">Logout</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="public-button public-button-ghost">Log in</a>
                <a href="{{ route('get-started') }}" class="public-button public-button-primary">Get started</a>
            @endauth
        </div>

        <button type="button" class="public-mobile-toggle" id="public-mobile-toggle" aria-expanded="false" aria-controls="public-mobile-menu">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>
    </div>

    <div class="public-mobile-menu" id="public-mobile-menu" data-open="false">
        <div class="public-container py-4">
            <div class="space-y-2">
                <a href="{{ route('home') }}" class="public-mobile-link">Home</a>
                <a href="{{ route('about') }}" class="public-mobile-link">Company</a>
                <a href="{{ route('refund-estimate') }}" class="public-mobile-link">Refund Estimate</a>
                <a href="{{ route('accounting-bookkeeping-services') }}" class="public-mobile-link">Accounting & Bookkeeping</a>
                <a href="{{ route('federal-state-tax') }}" class="public-mobile-link">Federal & State Tax</a>
                <a href="{{ route('fbar-fatca-processing') }}" class="public-mobile-link">FBAR / FATCA</a>
                <a href="{{ route('corporate-tax') }}" class="public-mobile-link">Corporate Tax</a>
                <a href="{{ route('entity-formation') }}" class="public-mobile-link">Entity Formation</a>
                <a href="{{ route('blog.index') }}" class="public-mobile-link">Resources</a>
                <a href="{{ route('contact') }}" class="public-mobile-link">Contact</a>
            </div>

            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                @auth
                    @if($dashboardHref)
                        <a href="{{ $dashboardHref }}" class="public-button public-button-ghost justify-center">{{ $dashboardLabel }}</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="public-button public-button-secondary w-full justify-center">Logout</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="public-button public-button-ghost justify-center">Log in</a>
                    <a href="{{ route('get-started') }}" class="public-button public-button-primary justify-center">Get started</a>
                @endauth
            </div>
        </div>
    </div>
</header>

<script>
(() => {
    const toggle = document.getElementById('public-mobile-toggle');
    const menu = document.getElementById('public-mobile-menu');
    const servicesWrap = document.getElementById('public-services');
    const servicesToggle = document.getElementById('public-services-toggle');
    const servicesMenu = document.getElementById('public-services-menu');

    if (toggle && menu) {
        toggle.addEventListener('click', () => {
            const open = menu.dataset.open === 'true';
            menu.dataset.open = open ? 'false' : 'true';
            toggle.setAttribute('aria-expanded', open ? 'false' : 'true');
        });
    }

    if (servicesToggle && servicesMenu && servicesWrap) {
        servicesToggle.addEventListener('click', (event) => {
            event.stopPropagation();
            const open = servicesMenu.dataset.open === 'true';
            servicesMenu.dataset.open = open ? 'false' : 'true';
            servicesToggle.setAttribute('aria-expanded', open ? 'false' : 'true');
        });

        document.addEventListener('click', (event) => {
            if (!servicesWrap.contains(event.target)) {
                servicesMenu.dataset.open = 'false';
                servicesToggle.setAttribute('aria-expanded', 'false');
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                servicesMenu.dataset.open = 'false';
                servicesToggle.setAttribute('aria-expanded', 'false');
            }
        });
    }
})();
</script>
