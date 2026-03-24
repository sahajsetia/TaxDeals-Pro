<x-layouts.admin :title="__('Legacy Admin Utility Home')">
    <div class="legacy-admin-page">
        <x-admin.page-header
            title="{{ __('Legacy Admin Utility Home') }}"
            subtitle="{{ __('This area exists for maintenance, historical records, and content utilities. The staff command center remains the primary operational backend.') }}"
            kicker="{{ __('Secondary utility layer') }}"
        />

        <div class="grid gap-4 md:grid-cols-3">
            <div class="legacy-admin-stat" x-data="{ count: 0 }" x-init="let target = {{ $totalUsers }}; let step = target / 40;
                let interval = setInterval(() => {
                    if (count < target) { count += step; } else { count = target; clearInterval(interval); }
                }, 30);">
                <div class="legacy-admin-stat-label">{{ __('Total Users') }}</div>
                <div class="legacy-admin-stat-value" x-text="Math.round(count)"></div>
                <p class="mt-3 text-sm leading-6 text-slate-500">{{ __('Accounts managed from the legacy utility area.') }}</p>
            </div>

            <div class="legacy-admin-stat">
                <div class="legacy-admin-stat-label">{{ __('Legacy Requests') }}</div>
                <div class="legacy-admin-stat-value">{{ number_format($totalRequests) }}</div>
                <p class="mt-3 text-sm leading-6 text-slate-500">{{ __('Historical request records still maintained here.') }}</p>
            </div>

            <div class="legacy-admin-stat">
                <div class="legacy-admin-stat-label">{{ __('Archived Contacts') }}</div>
                <div class="legacy-admin-stat-value">{{ number_format($totalContacts) }}</div>
                <p class="mt-3 text-sm leading-6 text-slate-500">{{ __('Deprecated contact records retained only for historical reference.') }}</p>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1.2fr)_360px]">
            <div class="legacy-admin-card">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-semibold tracking-tight text-slate-950">{{ __('Historical Request Snapshot') }}</h2>
                        <p class="mt-2 text-sm leading-7 text-slate-500">{{ __('A light reference view into the older request system. This is not the active operations queue.') }}</p>
                    </div>
                    <a href="{{ route('requests.index') }}" class="legacy-admin-button legacy-admin-button-ghost px-4 py-2" wire:navigate>{{ __('Open request history') }}</a>
                </div>

                <div class="mt-6">
                    @if($pendingRequests->isEmpty())
                        <x-admin.empty-state title="{{ __('No pending legacy requests') }}" copy="{{ __('The legacy queue is clear right now.') }}" />
                    @else
                        <div class="legacy-admin-table-shell">
                            <table class="legacy-admin-table">
                                <thead>
                                    <tr>
                                        <th>{{ __('Name') }}</th>
                                        <th>{{ __('Email') }}</th>
                                        <th>{{ __('Status') }}</th>
                                        <th>{{ __('Created') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($pendingRequests as $request)
                                        <tr>
                                            <td>{{ $request->name }}</td>
                                            <td>{{ $request->email }}</td>
                                            <td><span class="legacy-admin-badge legacy-admin-badge-warning">{{ __('Pending') }}</span></td>
                                            <td>{{ optional($request->created_at)->format('M d, Y') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            <div class="space-y-6">
                <div class="legacy-admin-card">
                    <div class="legacy-admin-kicker">{{ __('Hierarchy') }}</div>
                    <h2 class="mt-3 text-xl font-semibold tracking-tight text-slate-950">{{ __('Use this area for maintenance, not daily execution.') }}</h2>
                    <p class="mt-3 text-sm leading-7 text-slate-500">{{ __('Legacy admin remains useful for access control, content administration, referrals, and historical reference. All live firm operations should stay in the staff command center.') }}</p>
                </div>

                <div class="legacy-admin-card">
                    <div class="legacy-admin-kicker">{{ __('Common utility lanes') }}</div>
                    <div class="mt-4 space-y-3 text-sm leading-7 text-slate-600">
                        <div class="legacy-admin-field">
                            <div class="legacy-admin-field-label">{{ __('Access control') }}</div>
                            <div class="legacy-admin-field-value">{{ __('Users, roles, and account-level settings.') }}</div>
                        </div>
                        <div class="legacy-admin-field">
                            <div class="legacy-admin-field-label">{{ __('Content maintenance') }}</div>
                            <div class="legacy-admin-field-value">{{ __('Blog creation, editing, and publishing.') }}</div>
                        </div>
                        <div class="legacy-admin-field">
                            <div class="legacy-admin-field-label">{{ __('Historical reference') }}</div>
                            <div class="legacy-admin-field-value">{{ __('Legacy requests and referrals retained for continuity.') }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.admin>
