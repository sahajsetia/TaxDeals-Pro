<div class="legacy-admin-page">
    <x-admin.page-header
        title="{{ __('Legacy Request History') }}"
        subtitle="{{ __('Historical request records retained in the older admin system. This page is for reference, not active workflow execution.') }}"
        kicker="{{ __('Utility work') }}"
    />

    @if (auth()->user()->hasRole('Editor') && !auth()->user()->hasRole('Admin'))
        <x-admin.alert tone="info">{{ __('You are viewing only requests assigned to you.') }}</x-admin.alert>
    @endif

    <x-admin.alert tone="warning">
        {{ __('Legacy requests are historical records only. Active work, communications, and document handling should happen in the staff command center or client portal.') }}
    </x-admin.alert>

    <div class="legacy-admin-toolbar">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search requests..." data-flux-control class="legacy-admin-search" />

        <div class="legacy-admin-actions">
            @if(count($selected) > 0)
                <button wire:click="exportSelected" class="legacy-admin-button legacy-admin-button-ghost">
                    {{ __('Export') }} ({{ count($selected) }})
                </button>
            @endif
        </div>
    </div>

    @if (session()->has('success'))
        <x-admin.alert tone="success">{{ session('success') }}</x-admin.alert>
    @endif

    @if (session()->has('error'))
        <x-admin.alert tone="danger">{{ session('error') }}</x-admin.alert>
    @endif

    <div class="legacy-admin-table-shell">
        <table class="legacy-admin-table">
            <thead>
                <tr>
                    <th class="w-12">
                        <input type="checkbox" wire:model.live="isAllSelectedOnPage" wire:click="toggleAllOnPage">
                    </th>
                    <th>{{ __('Name') }}</th>
                    <th>{{ __('Email') }}</th>
                    <th>{{ __('Phone') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('Comments') }}</th>
                    <th>{{ __('Files') }}</th>
                    <th>{{ __('Additional Files') }}</th>
                    <th>{{ __('Request Owner') }}</th>
                    @if (auth()->user()->hasRole('Admin'))
                        <th>{{ __('Assigned User') }}</th>
                    @endif
                    <th>{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($requests as $request)
                    <tr>
                        <td>
                            <input type="checkbox" wire:model.live="selected" value="{{ $request->id }}">
                        </td>
                        <td class="font-medium text-slate-900">{{ $request->name }}</td>
                        <td>{{ $request->email }}</td>
                        <td>{{ $request->phone }}</td>
                        <td>
                            <span @class([
                                'legacy-admin-badge',
                                'legacy-admin-badge-warning' => $request->status === 'pending',
                                'legacy-admin-badge-info' => $request->status === 'in_progress',
                                'legacy-admin-badge-neutral' => $request->status === 'on_hold',
                                'legacy-admin-badge-success' => $request->status === 'completed',
                                'legacy-admin-badge-danger' => $request->status === 'cancelled',
                            ])>
                                {{ collect($statusOptions)->firstWhere('value', $request->status)['label'] ?? $request->status }}
                            </span>
                        </td>
                        <td class="max-w-xs">{{ \Illuminate\Support\Str::limit($request->comments, 100) }}</td>
                        <td>
                            @if (is_array($request->files) && count($request->files))
                                <span class="legacy-admin-badge legacy-admin-badge-neutral">{{ count($request->files) }} {{ __('file(s)') }}</span>
                            @else
                                <span class="text-slate-400">{{ __('None') }}</span>
                            @endif
                        </td>
                        <td>
                            @if (is_array($request->additional_files) && count($request->additional_files))
                                <span class="legacy-admin-badge legacy-admin-badge-neutral">{{ count($request->additional_files) }} {{ __('file(s)') }}</span>
                            @else
                                <span class="text-slate-400">{{ __('None') }}</span>
                            @endif
                        </td>
                        <td>{{ optional($request->user)->name ?? '-' }}</td>
                        @if (auth()->user()->hasRole('Admin'))
                            <td>{{ optional($request->assignedUser)->name ?? __('Not assigned') }}</td>
                        @endif
                        <td>
                            <div class="flex flex-wrap gap-2">
                                @can('view request')
                                    @if (auth()->user()->hasRole('Admin') || (auth()->user()->hasRole('Editor') && $request->assigned_user == auth()->id()))
                                        <a href="{{ route('requests.show', $request->id) }}" class="legacy-admin-button legacy-admin-button-ghost px-3 py-2">{{ __('Show') }}</a>
                                    @endif
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ auth()->user()->hasRole('Admin') ? 11 : 10 }}">
                            <x-admin.empty-state title="{{ __('No legacy requests found') }}" copy="{{ __('Try a different search or use the staff workspace for current-case operations.') }}" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>
        {{ $requests->links() }}
    </div>
</div>
