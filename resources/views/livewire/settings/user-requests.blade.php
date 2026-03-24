<div class="legacy-admin-page">
    <x-admin.page-header
        title="{{ __('My Legacy Request History') }}"
        subtitle="{{ __('Historical requests created from the older intake system.') }}"
        kicker="{{ __('Account') }}"
        :back-href="route('settings.profile')"
        back-label="{{ __('Back to Settings') }}"
    />

    <x-admin.alert tone="info">
        {{ __('This grid displays historical requests only. For active work, messaging, or uploads, use the Client Portal.') }}
        <a href="{{ route('portal.dashboard') }}" class="font-semibold underline">{{ __('Open Client Portal') }}</a>
    </x-admin.alert>

    <div class="legacy-admin-toolbar">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search your requests..." class="legacy-admin-search" />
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
                    <th>{{ __('Name') }}</th>
                    <th>{{ __('Email') }}</th>
                    <th>{{ __('Phone') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('Comments') }}</th>
                    <th>{{ __('Files') }}</th>
                    <th>{{ __('Created') }}</th>
                    <th>{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($requests as $request)
                    <tr>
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
                                'legacy-admin-badge-danger' => ! in_array($request->status, ['pending', 'in_progress', 'on_hold', 'completed']),
                            ])>
                                {{ collect($statusOptions)->firstWhere('value', $request->status)['label'] ?? $request->status }}
                            </span>
                        </td>
                        <td class="max-w-xs">{{ \Illuminate\Support\Str::limit($request->comments, 90) }}</td>
                        <td>
                            @if(is_array($request->files) && count($request->files))
                                <span class="legacy-admin-badge legacy-admin-badge-neutral">{{ count($request->files) }} {{ __('file(s)') }}</span>
                            @else
                                <span class="text-sm text-slate-400">{{ __('No files') }}</span>
                            @endif
                        </td>
                        <td>{{ $request->created_at->format('M d, Y') }}</td>
                        <td>
                            <div class="flex flex-wrap gap-2">
                                <a href="{{ route('requests.show', $request->id) }}" class="legacy-admin-button legacy-admin-button-ghost px-3 py-2">{{ __('View') }}</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <x-admin.empty-state title="{{ __('No legacy requests found') }}" copy="{{ __('Start a new service if you need a new intake record.') }}">
                                <div class="mt-4">
                                    <a href="{{ route('portal.dashboard') }}" class="legacy-admin-button legacy-admin-button-primary">{{ __('Open Client Portal') }}</a>
                                </div>
                            </x-admin.empty-state>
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
