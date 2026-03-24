@php
    $currentCase = request()->route('case');

    $pageContext = match (true) {
        request()->routeIs('portal.cases.show') => [
            'title' => 'Case Detail',
            'subtitle' => 'Progress, documents, messages, and next steps for your engagement.',
            'breadcrumbs' => [
                ['label' => 'Portal Home', 'href' => route('portal.dashboard')],
                ['label' => 'My Cases', 'href' => route('portal.cases.index')],
                ['label' => $currentCase?->case_number ?? 'Case Detail'],
            ],
        ],
        request()->routeIs('portal.cases.*') => [
            'title' => 'My Cases',
            'subtitle' => 'Current engagements and where each case stands.',
            'breadcrumbs' => [
                ['label' => 'Portal Home', 'href' => route('portal.dashboard')],
                ['label' => 'My Cases'],
            ],
        ],
        request()->routeIs('portal.checklist.*') => [
            'title' => 'Checklist',
            'subtitle' => 'See what is still needed and what is already under review.',
            'breadcrumbs' => [
                ['label' => 'Portal Home', 'href' => route('portal.dashboard')],
                ['label' => 'Checklist'],
            ],
        ],
        request()->routeIs('portal.uploads.*') => [
            'title' => 'Uploads',
            'subtitle' => 'Securely send documents to your tax team.',
            'breadcrumbs' => [
                ['label' => 'Portal Home', 'href' => route('portal.dashboard')],
                ['label' => 'Uploads'],
            ],
        ],
        request()->routeIs('portal.messages.*') => [
            'title' => 'Messages',
            'subtitle' => 'Read updates from your team and stay aligned on your case.',
            'breadcrumbs' => [
                ['label' => 'Portal Home', 'href' => route('portal.dashboard')],
                ['label' => 'Messages'],
            ],
        ],
        request()->routeIs('portal.questions.*') => [
            'title' => 'Questions',
            'subtitle' => 'Answer outstanding requests for information from your team.',
            'breadcrumbs' => [
                ['label' => 'Portal Home', 'href' => route('portal.dashboard')],
                ['label' => 'Questions'],
            ],
        ],
        request()->routeIs('portal.bookings.*') => [
            'title' => 'Appointments',
            'subtitle' => 'Upcoming calls and booking details.',
            'breadcrumbs' => [
                ['label' => 'Portal Home', 'href' => route('portal.dashboard')],
                ['label' => 'Appointments'],
            ],
        ],
        default => [
            'title' => 'Client Portal',
            'subtitle' => 'Your secure hub for uploads, checklists, messages, and case progress.',
            'breadcrumbs' => [
                ['label' => 'Portal Home'],
            ],
        ],
    };

    $navigation = [
        [
            'label' => 'Overview',
            'items' => [
                ['label' => 'Portal Home', 'route' => 'portal.dashboard', 'match' => 'portal.dashboard'],
                ['label' => 'My Cases', 'route' => 'portal.cases.index', 'match' => 'portal.cases.*'],
            ],
        ],
        [
            'label' => 'Documents',
            'items' => [
                ['label' => 'Checklist', 'route' => 'portal.checklist.index', 'match' => 'portal.checklist.*'],
                ['label' => 'Uploads', 'route' => 'portal.uploads.index', 'match' => 'portal.uploads.*'],
            ],
        ],
        [
            'label' => 'Communication',
            'items' => [
                ['label' => 'Messages', 'route' => 'portal.messages.index', 'match' => 'portal.messages.*'],
                ['label' => 'Questions', 'route' => 'portal.questions.index', 'match' => 'portal.questions.*'],
                ['label' => 'Appointments', 'route' => 'portal.bookings.index', 'match' => 'portal.bookings.*'],
            ],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
</head>

<body class="portal-ui portal-shell min-h-screen text-slate-900 antialiased">
    <div class="flex min-h-screen" x-data="{ sidebarOpen: false }" @toggle-portal-sidebar.window="sidebarOpen = !sidebarOpen" @keydown.escape.window="sidebarOpen = false">
        <aside class="portal-sidebar lg:flex lg:w-72 lg:flex-col lg:fixed lg:inset-y-0 border-r z-50"
            :class="sidebarOpen ? 'fixed inset-y-0 left-0 w-72 flex flex-col' : 'hidden lg:flex'">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-5">
                <a href="{{ route('portal.dashboard') }}" class="flex items-center gap-3" wire:navigate>
                    <div class="flex h-11 w-11 items-center justify-center rounded-2xl border border-blue-200/70 bg-blue-50">
                        <x-app-logo class="h-7" />
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-slate-900">TaxDeas Pro</p>
                        <p class="text-[11px] uppercase tracking-[0.18em] text-slate-500">Client Portal</p>
                    </div>
                </a>

                <button type="button" class="portal-button-ghost lg:hidden" @click="sidebarOpen = false" aria-label="Close sidebar">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="px-4 py-4">
                <div class="portal-panel-subtle">
                    <p class="text-sm font-medium text-slate-900">Need help?</p>
                    <p class="mt-1 text-xs text-slate-500">Use messages for case-specific questions or call your team for urgent support.</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <a href="{{ route('portal.messages.index') }}" class="portal-button-secondary text-xs" wire:navigate>Messages</a>
                        @if(config('app.business_phone'))
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', config('app.business_phone')) }}" class="portal-button-ghost text-xs">Call Support</a>
                        @endif
                    </div>
                </div>
            </div>

            <nav class="flex-1 space-y-6 overflow-y-auto px-4 pb-6">
                @foreach($navigation as $group)
                    <div class="space-y-2">
                        <p class="portal-sidebar-group-label">{{ $group['label'] }}</p>
                        <div class="space-y-1">
                            @foreach($group['items'] as $item)
                                <a href="{{ route($item['route']) }}"
                                    class="portal-sidebar-link"
                                    data-current="{{ request()->routeIs($item['match']) ? 'true' : 'false' }}"
                                    wire:navigate>
                                    <span class="portal-sidebar-link-icon">
                                        @switch($item['label'])
                                            @case('Portal Home')
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" /></svg>
                                                @break
                                            @case('My Cases')
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                                @break
                                            @case('Checklist')
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2m-6 9l2 2 4-4" /></svg>
                                                @break
                                            @case('Uploads')
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" /></svg>
                                                @break
                                            @case('Messages')
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                                                @break
                                            @case('Questions')
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" /></svg>
                                                @break
                                            @default
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                        @endswitch
                                    </span>
                                    <span>{{ $item['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>

            <div class="border-t border-slate-200 px-4 py-4">
                <div class="portal-panel-subtle">
                    <div class="flex items-start gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-2xl bg-blue-600 text-sm font-semibold text-white">
                            {{ auth()->user()->initials() }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-slate-900">{{ auth()->user()->name }}</p>
                            <p class="truncate text-[11px] text-slate-500">{{ auth()->user()->email }}</p>
                        </div>
                    </div>
                    <div class="mt-3 flex items-center gap-2">
                        <a href="{{ route('portal.profile') }}" class="portal-button-secondary flex-1 text-xs" wire:navigate>Profile</a>
                        <form method="POST" action="{{ route('logout') }}" class="flex-1">
                            @csrf
                            <button type="submit" class="portal-button-ghost w-full justify-center text-xs">Logout</button>
                        </form>
                    </div>
                </div>
            </div>
        </aside>

        <div class="lg:hidden fixed inset-x-0 top-0 z-40 border-b border-slate-200 bg-[rgba(248,250,252,0.96)] backdrop-blur-xl">
            <div class="flex items-center justify-between px-4 py-3">
                <button type="button" x-data @click="$dispatch('toggle-portal-sidebar')" class="portal-button-ghost p-2" aria-label="Open sidebar">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
                <a href="{{ route('portal.dashboard') }}" class="flex items-center gap-3" wire:navigate>
                    <div class="flex h-9 w-9 items-center justify-center rounded-2xl border border-blue-200/70 bg-blue-50">
                        <x-app-logo class="h-6" />
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-slate-900">TaxDeas Pro</p>
                        <p class="text-[10px] uppercase tracking-[0.2em] text-slate-500">Portal</p>
                    </div>
                </a>
                <span class="text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-500">Secure</span>
            </div>
        </div>

        <div class="lg:hidden fixed inset-0 bg-black/40 z-40"
            x-show="sidebarOpen"
            x-transition:enter="transition-opacity ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="sidebarOpen = false"></div>

        <main class="portal-main">
            <div class="pt-[4.5rem] lg:pt-0">
                <div class="portal-topbar">
                    <div class="portal-topbar-inner">
                        <div class="min-w-0">
                            <nav class="portal-breadcrumbs" aria-label="Breadcrumb">
                                @foreach($pageContext['breadcrumbs'] as $crumb)
                                    @if(!$loop->first)
                                        <span class="text-slate-300">/</span>
                                    @endif
                                    @if(!empty($crumb['href']))
                                        <a href="{{ $crumb['href'] }}" class="portal-breadcrumb-link" wire:navigate>{{ $crumb['label'] }}</a>
                                    @else
                                        <span class="{{ $loop->last ? 'text-slate-900' : '' }}">{{ $crumb['label'] }}</span>
                                    @endif
                                @endforeach
                            </nav>
                            <div class="mt-2">
                                <p class="text-sm font-semibold text-slate-900">{{ $pageContext['title'] }}</p>
                                <p class="text-xs text-slate-500">{{ $pageContext['subtitle'] }}</p>
                            </div>
                        </div>

                        <div class="portal-command-row">
                            <a href="{{ route('portal.checklist.index') }}" class="portal-button-secondary text-xs" wire:navigate>Checklist</a>
                            <a href="{{ route('portal.uploads.index') }}" class="portal-button-primary text-xs" wire:navigate>Upload Documents</a>
                            @if(config('app.business_phone'))
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', config('app.business_phone')) }}" class="portal-button-ghost text-xs">Support</a>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="portal-content-shell">
                    <div class="mx-auto max-w-[96rem]">
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </main>
    </div>

    @livewireScripts
</body>
</html>
