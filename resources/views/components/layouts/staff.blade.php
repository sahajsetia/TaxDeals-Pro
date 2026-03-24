@php
    $authUser = auth()->user();
    $routeName = request()->route()?->getName() ?? 'staff.dashboard';
    $currentLead = request()->route('lead');
    $currentCase = request()->route('case');
    $workspaceContext = $authUser
        ? app(\App\Services\Staff\StaffWorkspacePersonalizationService::class)->shellContext($authUser, request())
        : [
            'my_work' => [],
            'saved_views' => [],
            'favorites' => [],
            'recent_items' => [],
            'current_view' => ['supported' => false, 'label' => null, 'suggested_name' => null],
            'current_favorite' => ['supported' => false, 'is_favorite' => false, 'label' => null],
        ];

    $pageContext = match (true) {
        request()->routeIs('staff.leads.show') => [
            'title' => 'Lead Detail',
            'subtitle' => 'Conversion activity, ownership, AI scoring, and execution controls.',
            'breadcrumbs' => [
                ['label' => 'Command Center', 'href' => route('staff.dashboard')],
                ['label' => 'Leads', 'href' => route('staff.leads.index')],
                ['label' => $currentLead?->full_name ?? $currentLead?->first_name ?? 'Lead Detail'],
            ],
        ],
        request()->routeIs('staff.leads.*') => [
            'title' => 'Lead Pipeline',
            'subtitle' => 'Conversion workbench, ownership radar, and pending-action visibility.',
            'breadcrumbs' => [
                ['label' => 'Command Center', 'href' => route('staff.dashboard')],
                ['label' => 'Leads'],
            ],
        ],
        request()->routeIs('staff.cases.show') => [
            'title' => 'Case Detail',
            'subtitle' => 'Document intelligence, readiness, communication, and execution context.',
            'breadcrumbs' => [
                ['label' => 'Command Center', 'href' => route('staff.dashboard')],
                ['label' => 'Cases', 'href' => route('staff.cases.index')],
                ['label' => $currentCase?->case_number ?? 'Case Detail'],
            ],
        ],
        request()->routeIs('staff.cases.*') => [
            'title' => 'Case Workbench',
            'subtitle' => 'Readiness queues, document review, and operational visibility.',
            'breadcrumbs' => [
                ['label' => 'Command Center', 'href' => route('staff.dashboard')],
                ['label' => 'Cases'],
            ],
        ],
        request()->routeIs('staff.clients.show') => [
            'title' => 'Client Control Center',
            'subtitle' => 'Profile controls, services, archive history, and account visibility.',
            'breadcrumbs' => [
                ['label' => 'Command Center', 'href' => route('staff.dashboard')],
                ['label' => 'Clients', 'href' => route('staff.clients.index')],
                ['label' => request()->route('client')?->name ?? 'Client'],
            ],
        ],
        request()->routeIs('staff.clients.*') => [
            'title' => 'Client Control',
            'subtitle' => 'Account profiles, portal visibility, service relationships, and archive access.',
            'breadcrumbs' => [
                ['label' => 'Command Center', 'href' => route('staff.dashboard')],
                ['label' => 'Clients'],
            ],
        ],
        request()->routeIs('staff.files.*') => [
            'title' => 'Client File Hub',
            'subtitle' => 'Manual intake, document archive, duplicate awareness, and service-level routing.',
            'breadcrumbs' => [
                ['label' => 'Command Center', 'href' => route('staff.dashboard')],
                ['label' => 'File Hub'],
            ],
        ],
        request()->routeIs('staff.bookkeeping.*') => [
            'title' => 'Bookkeeping Command Center',
            'subtitle' => 'Monthly bookkeeping visibility across owners, work stage, due dates, and blockers.',
            'breadcrumbs' => [
                ['label' => 'Command Center', 'href' => route('staff.dashboard')],
                ['label' => 'Bookkeeping'],
            ],
        ],
        request()->routeIs('staff.dashboard') => [
            'title' => 'Staff Command Center',
            'subtitle' => 'Operational visibility across leads, cases, reviews, and AI activity.',
            'breadcrumbs' => [
                ['label' => 'Command Center'],
            ],
        ],
        request()->routeIs('staff.contacts.*') => [
            'title' => 'Contacts',
            'subtitle' => 'Core contact records and relationship context.',
            'breadcrumbs' => [
                ['label' => 'Command Center', 'href' => route('staff.dashboard')],
                ['label' => 'Contacts'],
            ],
        ],
        request()->routeIs('staff.reviews.*') => [
            'title' => 'Review Console',
            'subtitle' => 'Reviewer queues, quality control, and auditability.',
            'breadcrumbs' => [
                ['label' => 'Command Center', 'href' => route('staff.dashboard')],
                ['label' => 'Reviews'],
            ],
        ],
        request()->routeIs('staff.communications.*') => [
            'title' => 'Communications',
            'subtitle' => 'Client conversations and response management.',
            'breadcrumbs' => [
                ['label' => 'Command Center', 'href' => route('staff.dashboard')],
                ['label' => 'Communications'],
            ],
        ],
        request()->routeIs('staff.ai-runs.*') => [
            'title' => 'AI Operations',
            'subtitle' => 'Run history, provenance, and model activity.',
            'breadcrumbs' => [
                ['label' => 'Command Center', 'href' => route('staff.dashboard')],
                ['label' => 'AI Operations'],
            ],
        ],
        request()->routeIs('staff.reports.*') => [
            'title' => 'Reports',
            'subtitle' => 'Firm-level metrics, audit views, and reporting.',
            'breadcrumbs' => [
                ['label' => 'Command Center', 'href' => route('staff.dashboard')],
                ['label' => 'Reports'],
            ],
        ],
        default => [
            'title' => 'Staff Workspace',
            'subtitle' => 'Operational tools and work queues.',
            'breadcrumbs' => [
                ['label' => 'Command Center', 'href' => route('staff.dashboard')],
            ],
        ],
    };

    $navigation = [
        [
            'label' => 'Operations',
            'items' => [
                ['label' => 'Command Center', 'route' => 'staff.dashboard', 'match' => 'staff.dashboard'],
                ['label' => 'Leads', 'route' => 'staff.leads.index', 'match' => 'staff.leads.*'],
                ['label' => 'Cases', 'route' => 'staff.cases.index', 'match' => 'staff.cases.*'],
                ['label' => 'Clients', 'route' => 'staff.clients.index', 'match' => 'staff.clients.*'],
                ['label' => 'Bookkeeping', 'route' => 'staff.bookkeeping.index', 'match' => 'staff.bookkeeping.*'],
                ['label' => 'Bookings', 'route' => 'staff.bookings.index', 'match' => 'staff.bookings.*'],
                ['label' => 'Contacts', 'route' => 'staff.contacts.index', 'match' => 'staff.contacts.*'],
            ],
        ],
        [
            'label' => 'Execution',
            'items' => [
                ['label' => 'File Hub', 'route' => 'staff.files.index', 'match' => 'staff.files.*'],
                ['label' => 'Reviews', 'route' => 'staff.reviews.index', 'match' => 'staff.reviews.*', 'can' => $authUser?->hasAnyRole(['Admin', 'Reviewer']) ?? false],
                ['label' => 'Communications', 'route' => 'staff.communications.index', 'match' => 'staff.communications.*'],
            ],
        ],
        [
            'label' => 'Intelligence',
            'items' => [
                ['label' => 'AI Operations', 'route' => 'staff.ai-runs.index', 'match' => 'staff.ai-runs.*', 'can' => $authUser?->hasAnyRole(['Admin', 'Staff']) ?? false],
                ['label' => 'Reports', 'route' => 'staff.reports.index', 'match' => 'staff.reports.*', 'can' => $authUser?->hasAnyRole(['Admin', 'Staff']) ?? false],
                ['label' => 'Audit Logs', 'route' => 'staff.audit-logs.index', 'match' => 'staff.audit-logs.*', 'can' => $authUser?->hasRole('Admin') ?? false],
            ],
        ],
        [
            'label' => 'Admin',
            'items' => [
                ['label' => 'Legacy Admin', 'route' => 'dashboard', 'match' => 'dashboard', 'can' => $authUser?->hasRole('Admin') ?? false],
            ],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>
</head>

<body class="staff-ui backend-shell min-h-screen antialiased">
    <div
        class="relative isolate flex min-h-screen"
        x-data="staffWorkspaceSurface({
            searchEndpoint: @js(route('staff.workspace.search')),
            activityEndpoint: @js(route('staff.workspace.activity')),
        })"
        x-init="init()"
        @toggle-staff-sidebar.window="sidebarOpen = !sidebarOpen"
        @keydown.window="handleGlobalKeydown($event)"
        @keydown.escape.window="handleEscape()">
        <aside class="backend-sidebar lg:left-0 lg:flex lg:w-80 lg:flex-col lg:fixed lg:inset-y-0 overflow-hidden border-r text-white z-50"
            :class="sidebarOpen ? 'fixed inset-y-0 left-0 w-80 flex flex-col' : 'hidden lg:flex'">
            <div class="shrink-0 flex items-start justify-between border-b border-[rgba(41,53,72,0.88)] px-6 py-6">
                <a href="{{ route('staff.dashboard') }}" class="flex items-start gap-4" wire:navigate>
                    <div class="flex h-14 w-14 items-center justify-center rounded-[1.35rem] border border-blue-500/30 bg-blue-500/10 shadow-[0_16px_34px_rgba(37,99,235,0.12)]">
                        <x-app-logo class="h-8 invert" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-[15px] font-semibold tracking-tight text-white">TaxDeas Pro</p>
                        <p class="mt-1 text-[11px] uppercase tracking-[0.18em] text-blue-300">Staff Operating System</p>
                        <p class="mt-2 max-w-[13rem] text-xs leading-5 text-gray-400">Leads, cases, files, reviews, and reporting in one controlled workspace.</p>
                    </div>
                </a>

                <button type="button" class="backend-button-ghost lg:hidden" @click="sidebarOpen = false" aria-label="Close sidebar">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="shrink-0 px-5 py-5">
                <button type="button" class="backend-command-trigger w-full justify-between" @click="openCommandBar()">
                    <span class="flex items-center gap-2">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15z" />
                        </svg>
                        Search or jump
                    </span>
                    <span class="rounded-lg border border-white/10 px-2 py-1 text-[10px] uppercase tracking-[0.16em] text-gray-400">Cmd/Ctrl K</span>
                </button>
            </div>

            <div class="min-h-0 flex-1 overflow-y-auto px-5 pb-5 pt-1 space-y-5">
                @if(!empty($workspaceContext['my_work']))
                    <div class="backend-panel-subtle space-y-3">
                        <div class="flex items-center justify-between">
                            <p class="backend-sidebar-group-label !mb-0">My Work</p>
                            <span class="text-[10px] uppercase tracking-[0.16em] text-gray-500">Personal</span>
                        </div>
                        <div class="space-y-2">
                            @foreach(array_slice($workspaceContext['my_work'], 0, 5) as $item)
                                <a href="{{ $item['href'] }}" class="flex items-center justify-between gap-3 rounded-2xl border border-[rgba(41,53,72,0.88)] bg-[rgba(8,17,31,0.56)] px-3 py-2.5 text-sm text-gray-200 transition hover:border-blue-500/30 hover:bg-[rgba(17,24,39,0.9)]" wire:navigate>
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-white">{{ $item['label'] }}</p>
                                        <p class="truncate text-[11px] text-gray-500">{{ $item['detail'] }}</p>
                                    </div>
                                    <span class="{{ match($item['tone']) {
                                        'warning' => 'backend-badge backend-badge-warning',
                                        'danger' => 'backend-badge backend-badge-danger',
                                        'success' => 'backend-badge backend-badge-success',
                                        'review' => 'backend-badge backend-badge-review',
                                        'info' => 'backend-badge backend-badge-info',
                                        default => 'backend-badge backend-badge-neutral',
                                    } }}">{{ $item['count'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                <nav class="space-y-6">
                    @foreach($navigation as $group)
                        @php
                            $visibleItems = collect($group['items'])->filter(fn ($item) => $item['can'] ?? true)->values();
                        @endphp
                        @if($visibleItems->isNotEmpty())
                            <div class="space-y-2">
                                <p class="backend-sidebar-group-label">{{ $group['label'] }}</p>
                                <div class="space-y-1">
                                    @foreach($visibleItems as $item)
                                        <a href="{{ route($item['route']) }}"
                                            class="backend-sidebar-link"
                                            data-current="{{ request()->routeIs($item['match']) ? 'true' : 'false' }}"
                                            wire:navigate>
                                            <span class="backend-sidebar-link-icon">
                                                @switch($item['label'])
                                                    @case('Command Center')
                                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2.5a2 2 0 012 2v2.5a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm9.5 0a2 2 0 012-2H18a2 2 0 012 2v2.5a2 2 0 01-2 2h-2.5a2 2 0 01-2-2V6zM4 15.5a2 2 0 012-2h2.5a2 2 0 012 2V18a2 2 0 01-2 2H6a2 2 0 01-2-2v-2.5zm9.5 0a2 2 0 012-2H18a2 2 0 012 2V18a2 2 0 01-2 2h-2.5a2 2 0 01-2-2v-2.5z" /></svg>
                                                        @break
                                                    @case('Leads')
                                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                                        @break
                                                    @case('Cases')
                                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h10M7 11h10M7 15h6M5 21h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                                                        @break
                                                    @case('Bookkeeping')
                                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m-7 4h8m-9 4h10M6 21h12a2 2 0 002-2V5a2 2 0 00-2-2h-3.5a1.5 1.5 0 01-3 0H6a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                                                        @break
                                                    @case('Clients')
                                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 14a4 4 0 10-8 0m8 0a4 4 0 014 4v1H4v-1a4 4 0 014-4m8 0a6 6 0 00-8 0" /></svg>
                                                        @break
                                                    @case('Bookings')
                                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                                        @break
                                                    @case('File Hub')
                                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z" /></svg>
                                                        @break
                                                    @case('Contacts')
                                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4a4 4 0 110 8 4 4 0 010-8zm-7 14a7 7 0 1114 0H5z" /></svg>
                                                        @break
                                                    @case('Reviews')
                                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6M9 8h6m-9 12h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                                        @break
                                                    @case('Communications')
                                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7.5A2.5 2.5 0 015.5 5h13A2.5 2.5 0 0121 7.5v9a2.5 2.5 0 01-2.5 2.5h-13A2.5 2.5 0 013 16.5v-9zm1.8.2l6.6 4.8a1 1 0 001.2 0l6.6-4.8" /></svg>
                                                        @break
                                                    @case('AI Operations')
                                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M4 13h16M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                                                        @break
                                                    @case('Reports')
                                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 17v-5m4 5V7m4 10v-8m4 12H4" /></svg>
                                                        @break
                                                    @case('Audit Logs')
                                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 2l7 4v6c0 5-3.5 9-7 10-3.5-1-7-5-7-10V6l7-4z" /></svg>
                                                        @break
                                                    @default
                                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v12m6-6H6" /></svg>
                                                @endswitch
                                            </span>
                                            <span>{{ $item['label'] }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endforeach
                </nav>

                @if(!empty($workspaceContext['favorites']) || !empty($workspaceContext['saved_views']) || !empty($workspaceContext['recent_items']))
                    <div class="backend-panel-subtle space-y-3">
                        <div class="flex items-center justify-between">
                            <p class="backend-sidebar-group-label !mb-0">Quick Access</p>
                            <span class="text-[10px] uppercase tracking-[0.16em] text-gray-500">Pinned + Recent</span>
                        </div>

                        @if(!empty($workspaceContext['favorites']))
                            <div class="space-y-2">
                                <p class="text-[11px] uppercase tracking-[0.16em] text-gray-500">Pinned</p>
                                @foreach(array_slice($workspaceContext['favorites'], 0, 3) as $item)
                                    <a href="{{ $item['href'] }}" class="block rounded-2xl border border-[rgba(41,53,72,0.88)] bg-[rgba(8,17,31,0.56)] px-3 py-2.5 transition hover:border-blue-500/30 hover:bg-[rgba(17,24,39,0.9)]" wire:navigate>
                                        <p class="truncate text-sm font-medium text-white">{{ $item['title'] }}</p>
                                        @if(!empty($item['subtitle']))
                                            <p class="truncate text-[11px] text-gray-500 mt-1">{{ $item['subtitle'] }}</p>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        @endif

                        @if(!empty($workspaceContext['saved_views']))
                            <div class="space-y-2">
                                <p class="text-[11px] uppercase tracking-[0.16em] text-gray-500">Saved Views</p>
                                @foreach(array_slice($workspaceContext['saved_views'], 0, 3) as $view)
                                    <div class="flex items-start gap-2 rounded-2xl border border-[rgba(41,53,72,0.88)] bg-[rgba(8,17,31,0.56)] px-3 py-2.5">
                                        <a href="{{ $view['href'] }}" class="min-w-0 flex-1" wire:navigate>
                                            <p class="truncate text-sm font-medium text-white">{{ $view['name'] }}</p>
                                            <p class="truncate text-[11px] text-gray-500 mt-1">{{ $view['subtitle'] }}</p>
                                        </a>
                                        <form method="POST" action="{{ route('staff.workspace.saved-views.destroy', $view['id']) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="backend-button-ghost px-2 py-1 text-[10px] uppercase tracking-[0.14em] text-gray-500">Remove</button>
                                        </form>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if(!empty($workspaceContext['recent_items']))
                            <div class="space-y-2">
                                <p class="text-[11px] uppercase tracking-[0.16em] text-gray-500">Recent</p>
                                @foreach(array_slice($workspaceContext['recent_items'], 0, 3) as $item)
                                    <a href="{{ $item['href'] }}" class="block rounded-2xl border border-[rgba(41,53,72,0.88)] bg-[rgba(8,17,31,0.56)] px-3 py-2.5 transition hover:border-blue-500/30 hover:bg-[rgba(17,24,39,0.9)]" wire:navigate>
                                        <p class="truncate text-sm font-medium text-white">{{ $item['title'] }}</p>
                                        <p class="truncate text-[11px] text-gray-500 mt-1">
                                            {{ $item['subtitle'] ?: 'Recently opened' }}
                                            @if(!empty($item['last_accessed_human']))
                                                · {{ $item['last_accessed_human'] }}
                                            @endif
                                        </p>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <div class="shrink-0 border-t border-[rgba(41,53,72,0.88)] px-5 py-5">
                <div class="backend-panel-subtle">
                    <div class="flex items-start gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-2xl border border-blue-500/30 bg-blue-500/10 text-sm font-semibold text-white">
                            {{ $authUser?->initials() ?? 'U' }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-white">{{ $authUser?->name ?? 'Staff User' }}</p>
                            <p class="truncate text-[11px] text-gray-400">{{ $authUser?->roles?->pluck('name')->join(', ') ?? 'Authenticated workspace' }}</p>
                        </div>
                    </div>
                    <div class="mt-3 flex items-center gap-2">
                        <a href="{{ route('settings.profile') }}" class="backend-button-secondary flex-1 text-xs" wire:navigate>Settings</a>
                        <form method="POST" action="{{ route('logout') }}" class="flex-1">
                            @csrf
                            <button type="submit" class="backend-button-ghost w-full justify-center text-xs">Logout</button>
                        </form>
                    </div>
                </div>
            </div>
        </aside>

        <div class="lg:hidden fixed inset-x-0 top-0 z-40 border-b border-[rgba(41,53,72,0.88)] bg-[rgba(8,17,31,0.94)] backdrop-blur-xl">
            <div class="flex items-center justify-between px-4 py-3">
                <button type="button" x-data @click="$dispatch('toggle-staff-sidebar')" class="backend-button-ghost p-2" aria-label="Open sidebar">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
                <a href="{{ route('staff.dashboard') }}" class="flex items-center gap-3" wire:navigate>
                    <div class="flex h-9 w-9 items-center justify-center rounded-2xl border border-blue-500/30 bg-blue-500/10">
                        <x-app-logo class="h-6 invert" />
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-white">TaxDeas Pro</p>
                        <p class="text-[10px] uppercase tracking-[0.2em] text-blue-300">Staff</p>
                    </div>
                </a>
                <div class="flex items-center gap-1">
                    <button type="button" class="backend-button-ghost p-2" @click="openCommandBar()" aria-label="Open command bar">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15z" />
                        </svg>
                    </button>
                    <button type="button" class="backend-button-ghost relative p-2" @click="toggleActivityCenter()" aria-label="Open activity center">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        <span
                            x-cloak
                            x-show="activityLoaded && activityCount() > 0"
                            x-text="activityCount()"
                            class="absolute -right-1 -top-1 min-w-[1.25rem] rounded-full border border-blue-400/30 bg-blue-500/20 px-1.5 py-0.5 text-[10px] font-semibold text-blue-100"></span>
                    </button>
                </div>
            </div>
        </div>

        <div class="lg:hidden fixed inset-0 z-40 bg-black/55"
            x-cloak
            x-show="sidebarOpen"
            x-transition:enter="transition-opacity ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="sidebarOpen = false"></div>

        <main class="backend-main relative z-0 min-w-0">
            <div class="pt-[4.5rem] lg:pt-0">
                <div class="backend-topbar">
                    <div class="backend-topbar-inner">
                        <div class="min-w-0">
                            <nav class="backend-breadcrumbs" aria-label="Breadcrumb">
                                @foreach($pageContext['breadcrumbs'] as $crumb)
                                    @if(!$loop->first)
                                        <span class="text-gray-600">/</span>
                                    @endif
                                    @if(!empty($crumb['href']))
                                        <a href="{{ $crumb['href'] }}" class="backend-breadcrumb-link" wire:navigate>{{ $crumb['label'] }}</a>
                                    @else
                                        <span class="{{ $loop->last ? 'text-white' : '' }}">{{ $crumb['label'] }}</span>
                                    @endif
                                @endforeach
                            </nav>
                            <div class="mt-2">
                                <p class="text-sm font-semibold text-white">{{ $pageContext['title'] }}</p>
                                <p class="text-xs text-gray-400">{{ $pageContext['subtitle'] }}</p>
                            </div>
                        </div>

                        <div class="backend-command-row">
                            @if($workspaceContext['current_view']['supported'])
                                <button type="button" class="backend-button-ghost" @click="saveViewOpen = true">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 5a2 2 0 012-2h8l4 4v12a2 2 0 01-2 2H7a2 2 0 01-2-2V5zm4 0v4h6" />
                                    </svg>
                                    Save View
                                </button>
                            @endif
                            @if($workspaceContext['current_favorite']['supported'])
                                <form method="POST" action="{{ route('staff.workspace.favorites.toggle') }}">
                                    @csrf
                                    <input type="hidden" name="current_url" :value="currentUrl()">
                                    <button type="submit" class="{{ $workspaceContext['current_favorite']['is_favorite'] ? 'backend-button-secondary' : 'backend-button-ghost' }}">
                                        <svg class="h-4 w-4" fill="{{ $workspaceContext['current_favorite']['is_favorite'] ? 'currentColor' : 'none' }}" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.154 3.553a1 1 0 00.95.69h3.736c.969 0 1.371 1.24.588 1.81l-3.023 2.197a1 1 0 00-.364 1.118l1.154 3.553c.3.921-.755 1.688-1.539 1.118l-3.023-2.197a1 1 0 00-1.176 0l-3.023 2.197c-.783.57-1.838-.197-1.539-1.118l1.154-3.553a1 1 0 00-.364-1.118L2.67 8.98c-.783-.57-.38-1.81.588-1.81h3.736a1 1 0 00.95-.69l1.154-3.553z" />
                                        </svg>
                                        {{ $workspaceContext['current_favorite']['is_favorite'] ? 'Pinned' : 'Pin' }}
                                    </button>
                                </form>
                            @endif
                            <button type="button" class="backend-command-trigger justify-between" @click="openCommandBar()">
                                <span class="flex items-center gap-2">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15z" />
                                    </svg>
                                    Jump to leads, cases, clients
                                </span>
                                <span class="rounded-lg border border-white/10 px-2 py-1 text-[10px] uppercase tracking-[0.16em] text-gray-400">Cmd/Ctrl K</span>
                            </button>
                            <button type="button" class="backend-button-secondary relative" @click="toggleActivityCenter()">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                </svg>
                                Activity
                                <span
                                    x-cloak
                                    x-show="activityLoaded && activityCount() > 0"
                                    x-text="activityCount()"
                                    class="rounded-full border border-blue-400/30 bg-blue-500/20 px-2 py-0.5 text-[10px] font-semibold text-blue-100"></span>
                            </button>
                            <a href="{{ route('staff.leads.index') }}" class="backend-button-ghost" wire:navigate>Leads</a>
                            <a href="{{ route('staff.cases.index') }}" class="backend-button-ghost" wire:navigate>Cases</a>
                        </div>
                    </div>
                </div>

                <div class="backend-content-shell">
                    <div class="mx-auto max-w-[100rem]">
                        @if(session()->has('workspace_success'))
                            <div class="mb-4 rounded-2xl border border-emerald-500/20 bg-emerald-950/20 px-4 py-3 text-sm text-emerald-100">
                                {{ session('workspace_success') }}
                            </div>
                        @endif
                        @if(session()->has('workspace_error'))
                            <div class="mb-4 rounded-2xl border border-red-500/20 bg-red-950/20 px-4 py-3 text-sm text-red-100">
                                {{ session('workspace_error') }}
                            </div>
                        @endif
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </main>

        <div
            x-cloak
            x-show="commandOpen"
            class="fixed inset-y-0 left-0 right-0 z-[80] flex items-start justify-center bg-[rgba(2,6,23,0.72)] px-4 py-6 backdrop-blur-sm sm:px-6 lg:left-80 lg:px-10"
            @click="closeCommandBar()"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0">
            <div class="w-full max-w-5xl" @click.stop>
                <div class="backend-panel overflow-hidden p-0 shadow-2xl">
                    <div class="border-b border-[rgba(41,53,72,0.88)] px-5 py-5">
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                            <div class="min-w-0 flex-1">
                                <label for="staff-command-bar-search" class="sr-only">Search leads, cases, documents, contacts, and communications</label>
                                <div class="flex items-center gap-3 rounded-2xl border border-[rgba(54,70,93,0.92)] bg-[rgba(8,17,31,0.72)] px-4 py-3">
                                    <svg class="h-5 w-5 shrink-0 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15z" />
                                    </svg>
                                    <input
                                        id="staff-command-bar-search"
                                        x-ref="commandSearchInput"
                                        :value="searchQuery"
                                        @input="setSearchQuery($event.target.value)"
                                        @keydown.arrow-down.prevent="moveSelection(1)"
                                        @keydown.arrow-up.prevent="moveSelection(-1)"
                                        @keydown.enter.prevent="openSelectedResult()"
                                        type="text"
                                        class="w-full border-0 bg-transparent p-0 text-base text-white outline-hidden placeholder:text-gray-500"
                                        placeholder="Jump to leads, cases, documents, contacts, and communications" />
                                </div>
                            </div>
                            <div class="flex items-center justify-between gap-3 text-xs text-gray-400 lg:justify-end">
                                <span>Route jumps, entity lookup, and keyboard-first navigation.</span>
                                <button type="button" class="backend-button-ghost px-0 py-0 text-xs text-gray-400" @click="closeCommandBar()">Esc</button>
                            </div>
                        </div>
                    </div>

                    <div class="grid gap-0 xl:grid-cols-[minmax(0,1fr)_18rem]">
                        <div class="min-h-[24rem] border-b border-[rgba(41,53,72,0.88)] xl:border-b-0 xl:border-r">
                            <div class="flex items-center justify-between border-b border-[rgba(41,53,72,0.88)] px-5 py-3 text-xs text-gray-400">
                                <span x-text="searchResults.note || 'Use arrow keys to move through results and press Enter to open the selected item.'"></span>
                                <span x-text="searchResults.total_items ? `${searchResults.total_items} results` : 'Quick navigation only'"></span>
                            </div>

                            <div x-ref="commandResults" class="max-h-[60vh] space-y-4 overflow-y-auto px-4 py-4">
                                <div x-show="searchLoading" class="backend-panel-subtle text-sm text-gray-300">
                                    Searching the staff workspace…
                                </div>

                                <div x-show="!searchLoading && searchError" class="backend-panel-subtle border-red-500/30 text-sm text-red-100" x-text="searchError"></div>

                                <template x-if="!searchLoading && !searchError && (searchResults.sections || []).length === 0">
                                    <div class="backend-panel-subtle text-sm text-gray-300">
                                        No matching routes or entities were found. Try a broader name, email, case number, or document filename.
                                    </div>
                                </template>

                                <template x-for="section in searchResults.sections" :key="section.key">
                                    <section class="space-y-2">
                                        <div class="px-2 text-[11px] font-semibold uppercase tracking-[0.18em] text-gray-500" x-text="section.label"></div>
                                        <div class="space-y-2">
                                            <template x-for="item in section.items" :key="item.key">
                                                <button
                                                    type="button"
                                                    class="w-full rounded-2xl border p-3 text-left transition"
                                                    :class="itemClasses(item.tone, isSelected(item.key))"
                                                    :data-command-item-current="isSelected(item.key) ? 'true' : 'false'"
                                                    @mouseenter="selectResultByKey(item.key)"
                                                    @focus="selectResultByKey(item.key)"
                                                    @click="navigateTo(item.href)">
                                                    <div class="flex items-start justify-between gap-3">
                                                        <div class="min-w-0 flex-1">
                                                            <div class="flex flex-wrap items-center gap-2">
                                                                <span class="truncate text-sm font-semibold" x-text="item.title"></span>
                                                                <span :class="badgeClasses(item.tone)" x-text="item.type_label"></span>
                                                            </div>
                                                            <p class="mt-1 text-sm text-gray-300" x-show="item.subtitle" x-text="item.subtitle"></p>
                                                            <p class="mt-1 text-xs text-gray-500" x-show="item.meta" x-text="item.meta"></p>
                                                        </div>
                                                        <svg class="mt-1 h-4 w-4 shrink-0 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                                        </svg>
                                                    </div>
                                                </button>
                                            </template>
                                        </div>
                                    </section>
                                </template>
                            </div>
                        </div>

                        <aside class="space-y-4 px-5 py-5">
                            <div class="backend-panel-subtle">
                                <p class="backend-panel-title text-base">Command Bar</p>
                                <p class="backend-panel-subtitle">Built for fast route jumps, entity lookup, and operational context without leaving the staff shell.</p>
                            </div>

                            <div class="backend-panel-subtle">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-gray-500">Selected Result</p>
                                <template x-if="selectedResult()">
                                    <div class="mt-3 space-y-2">
                                        <div class="flex items-center gap-2">
                                            <span :class="badgeClasses(selectedResult().tone)" x-text="selectedResult().type_label"></span>
                                            <span class="text-xs text-gray-500" x-text="selectedResult().section_label"></span>
                                        </div>
                                        <p class="text-sm font-semibold text-white" x-text="selectedResult().title"></p>
                                        <p class="text-sm text-gray-300" x-show="selectedResult() && selectedResult().subtitle" x-text="selectedResult() && selectedResult().subtitle"></p>
                                        <p class="text-xs text-gray-500" x-show="selectedResult() && selectedResult().meta" x-text="selectedResult() && selectedResult().meta"></p>
                                    </div>
                                </template>
                                <template x-if="!selectedResult()">
                                    <p class="mt-3 text-sm text-gray-400">Open the palette and start typing to jump across the staff workspace.</p>
                                </template>
                            </div>

                            <div class="backend-panel-subtle space-y-3">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-gray-500">Keyboard Flow</p>
                                <div class="flex items-center justify-between text-sm text-gray-300">
                                    <span>Open command bar</span>
                                    <span class="rounded-lg border border-white/10 px-2 py-1 text-[10px] uppercase tracking-[0.14em] text-gray-400">Cmd/Ctrl K</span>
                                </div>
                                <div class="flex items-center justify-between text-sm text-gray-300">
                                    <span>Move through results</span>
                                    <span class="rounded-lg border border-white/10 px-2 py-1 text-[10px] uppercase tracking-[0.14em] text-gray-400">↑ ↓</span>
                                </div>
                                <div class="flex items-center justify-between text-sm text-gray-300">
                                    <span>Open selected result</span>
                                    <span class="rounded-lg border border-white/10 px-2 py-1 text-[10px] uppercase tracking-[0.14em] text-gray-400">Enter</span>
                                </div>
                            </div>
                        </aside>
                    </div>
                </div>
            </div>
        </div>

        <div
            x-cloak
            x-show="saveViewOpen"
            class="fixed inset-y-0 left-0 right-0 z-[75] flex items-center justify-center bg-[rgba(2,6,23,0.72)] px-4 py-6 backdrop-blur-sm lg:left-80"
            @click="saveViewOpen = false"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0">
            <div class="w-full max-w-xl" @click.stop>
                <form method="POST" action="{{ route('staff.workspace.saved-views.store') }}" class="backend-panel space-y-5">
                    @csrf
                    <input type="hidden" name="current_url" :value="currentUrl()">

                    <div class="backend-panel-header mb-0">
                        <div>
                            <p class="backend-page-kicker">Saved Views</p>
                            <h2 class="backend-panel-title mt-1">Save Current Queue View</h2>
                            <p class="backend-panel-subtitle">
                                {{ $workspaceContext['current_view']['label'] ?? 'Supported staff surface' }}
                                @if(!empty($workspaceContext['current_view']['suggested_name']))
                                    · Suggested name: {{ $workspaceContext['current_view']['suggested_name'] }}
                                @endif
                            </p>
                        </div>
                        <button type="button" class="backend-button-ghost p-2" @click="saveViewOpen = false" aria-label="Close save view dialog">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label for="saved-view-name" class="backend-stat-label">View name</label>
                            <input
                                id="saved-view-name"
                                name="name"
                                type="text"
                                required
                                maxlength="160"
                                value="{{ $workspaceContext['current_view']['suggested_name'] ?? '' }}"
                                class="backend-input mt-2"
                                placeholder="e.g. My Assigned Cases" />
                        </div>

                        <label class="inline-flex items-center gap-2 text-sm text-gray-300">
                            <input type="checkbox" name="pinned" value="1" class="backend-checkbox">
                            Pin this saved view in quick access
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-2">
                        <button type="button" class="backend-button-ghost" @click="saveViewOpen = false">Cancel</button>
                        <button type="submit" class="backend-button-primary">Save View</button>
                    </div>
                </form>
            </div>
        </div>

        <div
            x-cloak
            x-show="activityOpen"
            class="fixed inset-y-0 left-0 right-0 z-[70] bg-[rgba(2,6,23,0.6)] backdrop-blur-sm lg:left-80"
            @click="closeActivityCenter()"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0">
            <div class="absolute inset-y-0 right-0 w-full max-w-2xl p-3 sm:p-4" @click.stop>
                <aside class="backend-panel flex h-full flex-col overflow-hidden p-0 shadow-2xl">
                    <div class="border-b border-[rgba(41,53,72,0.88)] px-5 py-5">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="backend-page-kicker">Notification Center</p>
                                <h2 class="backend-panel-title mt-1">Needs Attention + Activity Feed</h2>
                                <p class="backend-panel-subtitle">
                                    <span x-text="activity.focus_label || 'High-signal operational attention mix'"></span>
                                    <span class="mx-1 text-gray-600">•</span>
                                    <span x-text="formatGeneratedAt()"></span>
                                </p>
                            </div>
                            <button type="button" class="backend-button-ghost p-2" @click="closeActivityCenter()" aria-label="Close activity center">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="flex-1 overflow-y-auto px-5 py-5">
                        <div x-show="activityLoading" class="backend-panel-subtle text-sm text-gray-300">
                            Loading activity and attention queues…
                        </div>

                        <div x-show="!activityLoading && activityError" class="backend-panel-subtle border-red-500/30 text-sm text-red-100" x-text="activityError"></div>

                        <div x-show="!activityLoading && !activityError" class="space-y-6">
                            <section class="backend-stat-grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3">
                                <template x-for="item in activity.summary" :key="item.key">
                                    <button type="button" class="backend-stat text-left transition hover:border-blue-500/30" @click="navigateTo(item.href)">
                                        <div class="flex items-start justify-between gap-3">
                                            <div>
                                                <p class="backend-stat-label" x-text="item.label"></p>
                                                <p class="backend-stat-value" x-text="item.count"></p>
                                            </div>
                                            <span :class="badgeClasses(item.tone)" x-text="item.count > 0 ? 'Needs attention' : 'Clear'"></span>
                                        </div>
                                    </button>
                                </template>
                            </section>

                            <section class="space-y-4">
                                <div class="flex items-center justify-between">
                                    <h3 class="backend-panel-title">Operational Queues</h3>
                                    <span class="text-xs text-gray-500">Role-aware ordering</span>
                                </div>

                                <div class="space-y-4">
                                    <template x-for="section in activity.sections" :key="section.key">
                                        <div class="backend-panel-subtle">
                                            <div class="flex items-start justify-between gap-4">
                                                <div>
                                                    <div class="flex items-center gap-2">
                                                        <p class="text-sm font-semibold text-white" x-text="section.label"></p>
                                                        <span :class="badgeClasses(section.tone)" x-text="section.count"></span>
                                                    </div>
                                                    <p class="mt-1 text-xs text-gray-500">High-signal items surfaced from current operational events and queue state.</p>
                                                </div>
                                                <button type="button" class="backend-button-ghost px-0 py-0 text-xs" @click="navigateTo(section.action_href)" x-text="section.action_label"></button>
                                            </div>

                                            <div class="mt-4 space-y-2" x-show="(section.rows || []).length > 0">
                                                <template x-for="row in section.rows" :key="row.key">
                                                    <button type="button" class="w-full rounded-2xl border border-[rgba(41,53,72,0.88)] bg-[rgba(8,17,31,0.54)] p-3 text-left transition hover:border-blue-500/30 hover:bg-[rgba(17,24,39,0.9)]" @click="navigateTo(row.href)">
                                                        <div class="flex items-start justify-between gap-3">
                                                            <div class="min-w-0 flex-1">
                                                                <p class="truncate text-sm font-semibold text-white" x-text="row.title"></p>
                                                                <p class="mt-1 text-sm text-gray-300" x-show="row.detail" x-text="row.detail"></p>
                                                            </div>
                                                            <span :class="badgeClasses(row.tone)" x-text="row.age_label"></span>
                                                        </div>
                                                    </button>
                                                </template>
                                            </div>

                                            <div x-show="(section.rows || []).length === 0" class="mt-4 rounded-2xl border border-dashed border-[rgba(41,53,72,0.88)] px-4 py-3 text-sm text-gray-400">
                                                No current items in this queue.
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </section>

                            <section class="space-y-4">
                                <div class="flex items-center justify-between">
                                    <h3 class="backend-panel-title">Recent Activity</h3>
                                    <span class="text-xs text-gray-500">Latest high-signal workflow events</span>
                                </div>

                                <div class="space-y-3">
                                    <template x-for="item in activity.feed" :key="`${item.label}-${item.at}-${item.href}`">
                                        <button type="button" class="w-full rounded-2xl border border-[rgba(41,53,72,0.88)] bg-[rgba(8,17,31,0.54)] p-4 text-left transition hover:border-blue-500/30 hover:bg-[rgba(17,24,39,0.9)]" @click="navigateTo(item.href)">
                                            <div class="flex items-start justify-between gap-3">
                                                <div class="min-w-0 flex-1">
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        <span :class="badgeClasses(item.tone)" x-text="item.label"></span>
                                                        <span class="text-xs text-gray-500" x-text="item.at_human"></span>
                                                    </div>
                                                    <p class="mt-2 truncate text-sm font-semibold text-white" x-text="item.title"></p>
                                                    <p class="mt-1 text-sm text-gray-300" x-show="item.detail" x-text="item.detail"></p>
                                                </div>
                                                <svg class="mt-1 h-4 w-4 shrink-0 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                                </svg>
                                            </div>
                                        </button>
                                    </template>
                                </div>

                                <div x-show="(activity.feed || []).length === 0" class="backend-panel-subtle text-sm text-gray-400">
                                    No recent workflow activity has been captured yet.
                                </div>
                            </section>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </div>

    @livewireScripts
</body>
</html>
