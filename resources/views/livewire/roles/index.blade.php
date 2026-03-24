<div class="legacy-admin-page">
    <x-admin.page-header
        title="{{ __('Roles') }}"
        subtitle="{{ __('Manage permission groups used by the legacy admin area.') }}"
        kicker="{{ __('Access control') }}"
    >
        <a href="{{ route('roles.create') }}" class="legacy-admin-button legacy-admin-button-primary">{{ __('Create Role') }}</a>
    </x-admin.page-header>

    <div class="legacy-admin-toolbar">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search roles..." data-flux-control class="legacy-admin-search" />
    </div>

    @if (session()->has('success'))
        <x-admin.alert tone="success">{{ session('success') }}</x-admin.alert>
    @endif

    <div class="legacy-admin-table-shell">
        <table class="legacy-admin-table">
            <thead>
                <tr>
                    <th>{{ __('Title') }}</th>
                    <th>{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($roles as $role)
                    <tr>
                        <td class="font-medium text-slate-900">{{ $role->name }}</td>
                        <td>
                            <div class="flex flex-wrap gap-2">
                                <a href="{{ route('roles.edit', $role->id) }}" class="legacy-admin-button legacy-admin-button-secondary px-3 py-2">{{ __('Edit') }}</a>
                                <a href="{{ route('roles.show', $role->id) }}" class="legacy-admin-button legacy-admin-button-ghost px-3 py-2">{{ __('Show') }}</a>
                                <button wire:click="delete({{ $role->id }})" wire:confirm="Are you sure you want to delete this role?" class="legacy-admin-button legacy-admin-button-danger px-3 py-2">{{ __('Delete') }}</button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2">
                            <x-admin.empty-state title="{{ __('No roles found') }}" copy="{{ __('Try a different search or create a role.') }}" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>
        {{ $roles->links() }}
    </div>
</div>
