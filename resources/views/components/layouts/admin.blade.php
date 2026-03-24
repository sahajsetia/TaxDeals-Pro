@php
    $user = auth()->user();
    $routeName = request()->route()?->getName() ?? '';
    $defaultTitles = [
        'dashboard' => 'Legacy Admin Utility Home',
        'requests.index' => 'Legacy Request History',
        'requests.show' => 'Legacy Request Record',
        'referrals.index' => 'Referrals',
        'referrals.show' => 'Referral Detail',
        'users.index' => 'User Administration',
        'users.create' => 'Create User',
        'users.edit' => 'Edit User',
        'users.show' => 'User Detail',
        'roles.index' => 'Role Administration',
        'roles.create' => 'Create Role',
        'roles.edit' => 'Edit Role',
        'roles.show' => 'Role Detail',
        'blogs.index' => 'Blog Administration',
        'blogs.create' => 'Create Blog',
        'blogs.edit' => 'Edit Blog',
        'blogs.show' => 'Blog Detail',
        'testimonials.index' => 'Testimonial Management',
        'testimonials.create' => 'Create Testimonial',
        'testimonials.edit' => 'Edit Testimonial',
        'testimonials.show' => 'Testimonial Detail',
        'settings.profile' => 'Account Settings',
        'settings.password' => 'Password Settings',
        'settings.user-requests' => 'My Legacy Request History',
    ];
    $pageTitle = $title ?? ($defaultTitles[$routeName] ?? 'Legacy Admin');
    $pageDescription = $description ?? 'Utility administration and legacy content tools. Primary day-to-day operations live in the Staff Command Center.';
    $breadcrumbs = collect(explode('.', $routeName))
        ->filter()
        ->map(fn ($part) => str($part)->replace('-', ' ')->headline())
        ->values()
        ->all();

    $navGroups = [
        [
            'heading' => 'Utility Work',
            'items' => [
                ['label' => 'Legacy Requests History', 'route' => 'requests.index', 'active' => ['requests.*'], 'roles' => ['Admin', 'Editor']],
                ['label' => 'Referrals', 'route' => 'referrals.index', 'active' => ['referrals.*'], 'permission' => 'view referral'],
            ],
        ],
        [
            'heading' => 'Access & Content',
            'items' => [
                ['label' => 'Users', 'route' => 'users.index', 'active' => ['users.*'], 'roles' => ['Admin']],
                ['label' => 'Roles', 'route' => 'roles.index', 'active' => ['roles.*'], 'roles' => ['Admin']],
                ['label' => 'Blogs', 'route' => 'blogs.index', 'active' => ['blogs.*'], 'roles' => ['Admin', 'Editor']],
                ['label' => 'Testimonials', 'route' => 'testimonials.index', 'active' => ['testimonials.*'], 'roles' => ['Admin', 'Editor']],
            ],
        ],
        [
            'heading' => 'Account',
            'items' => [
                ['label' => 'Settings', 'route' => 'settings.profile', 'active' => ['settings.*']],
            ],
        ],
        [
            'heading' => 'Overview',
            'items' => [
                ['label' => 'Utility Home', 'route' => 'dashboard', 'active' => ['dashboard'], 'roles' => ['Admin', 'Editor']],
            ],
        ],
    ];

    $staffHref = $user && $user->hasAnyRole(['Admin', 'Staff', 'Preparer', 'Reviewer']) ? route('staff.dashboard') : null;
    $portalHref = $user && $user->hasRole('Client') ? route('portal.dashboard') : null;
    $brandHref = $user && $user->hasAnyRole(['Admin', 'Editor']) ? route('dashboard') : route('settings.profile');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
    <style>[x-cloak]{display:none!important;}</style>
</head>
<body class="legacy-admin-body">
    <div x-data="{ navOpen: false }" class="legacy-admin-shell">
        <div x-show="navOpen" x-cloak class="legacy-admin-sidebar-overlay" x-on:click="navOpen = false"></div>

        <aside class="legacy-admin-sidebar" :class="{ 'legacy-admin-sidebar-open': navOpen }">
            <div class="flex items-start justify-between gap-3">
                <a href="{{ $brandHref }}" class="legacy-admin-brand">
                    <div class="legacy-admin-brand-mark">LA</div>
                    <div>
                        <div class="legacy-admin-brand-title">Legacy Admin</div>
                        <div class="legacy-admin-brand-copy">Secondary utility tools in the same product family.</div>
                    </div>
                </a>

                <button type="button" class="legacy-admin-button legacy-admin-button-ghost px-3 py-2 lg:hidden" x-on:click="navOpen = false" aria-label="Close legacy admin navigation">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            @foreach($navGroups as $group)
                @php
                    $visibleItems = collect($group['items'])->filter(function ($item) use ($user) {
                        if (isset($item['roles']) && ! $user?->hasAnyRole($item['roles'])) {
                            return false;
                        }
                        if (isset($item['permission']) && ! $user?->can($item['permission'])) {
                            return false;
                        }

                        return true;
                    });
                @endphp

                @if($visibleItems->isNotEmpty())
                    <div class="legacy-admin-nav-group">
                        <div class="legacy-admin-nav-heading">{{ $group['heading'] }}</div>
                        <div class="space-y-1">
                            @foreach($visibleItems as $item)
                                @php
                                    $active = collect($item['active'] ?? [$item['route']])->contains(fn ($pattern) => request()->routeIs($pattern));
                                @endphp
                                <a href="{{ route($item['route']) }}" class="{{ $active ? 'legacy-admin-nav-link legacy-admin-nav-link-active' : 'legacy-admin-nav-link' }}" wire:navigate>
                                    <span>{{ $item['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach

            <div class="legacy-admin-utility-note">
                <div class="text-xs font-semibold uppercase tracking-[0.16em] text-blue-700">Hierarchy</div>
                <p class="mt-2">Use this area for utility administration, legacy records, and content maintenance. Core operational work belongs in the Staff Command Center.</p>
                <div class="mt-4 flex flex-wrap gap-2">
                    @if($staffHref)
                        <a href="{{ $staffHref }}" class="legacy-admin-button legacy-admin-button-primary px-4 py-2" wire:navigate>Open staff command center</a>
                    @endif
                    @if($portalHref)
                        <a href="{{ $portalHref }}" class="legacy-admin-button legacy-admin-button-ghost px-4 py-2" wire:navigate>Open client portal</a>
                    @endif
                    <a href="{{ route('home') }}" class="legacy-admin-button legacy-admin-button-ghost px-4 py-2" target="_blank">Public site</a>
                </div>
            </div>

            <div class="mt-auto border-t border-slate-200 pt-5">
                <div class="text-sm font-semibold text-slate-900">{{ $user?->name }}</div>
                <div class="mt-1 text-sm text-slate-500">{{ $user?->email }}</div>
                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ route('settings.profile') }}" class="legacy-admin-button legacy-admin-button-ghost px-4 py-2" wire:navigate>Settings</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="legacy-admin-button legacy-admin-button-danger px-4 py-2">Log out</button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="legacy-admin-main">
            <header class="legacy-admin-topbar">
                <div class="legacy-admin-topbar-inner">
                    <div class="min-w-0">
                        <div class="legacy-admin-crumbs">
                            {{ 'Legacy Admin' . (!empty($breadcrumbs) ? ' / ' . implode(' / ', $breadcrumbs) : '') }}
                        </div>
                        <div class="legacy-admin-top-title">{{ $pageTitle }}</div>
                        <p class="legacy-admin-top-copy">{{ $pageDescription }}</p>
                    </div>

                    <div class="flex items-center gap-3">
                        <button type="button" class="legacy-admin-button legacy-admin-button-ghost px-4 py-2 lg:hidden" x-on:click="navOpen = true" aria-label="Open legacy admin navigation">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                            Menu
                        </button>

                        @if($staffHref)
                            <a href="{{ $staffHref }}" class="legacy-admin-button legacy-admin-button-secondary px-4 py-2" wire:navigate>Staff panel</a>
                        @endif
                    </div>
                </div>
            </header>

            <main class="legacy-admin-content">
                {{ $slot }}
            </main>
        </div>
    </div>

    @fluxScripts
</body>
</html>
