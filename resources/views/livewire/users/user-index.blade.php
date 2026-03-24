<div class="legacy-admin-page">
    <x-admin.page-header
        title="{{ __('Users') }}"
        subtitle="{{ __('Manage user accounts and access from the legacy admin utility layer.') }}"
        kicker="{{ __('Access control') }}"
    >
        <a href="{{ route('users.create') }}" class="legacy-admin-button legacy-admin-button-primary">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
            </svg>
            {{ __('Create User') }}
        </a>
    </x-admin.page-header>

    <div class="legacy-admin-toolbar">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search users..." data-flux-control class="legacy-admin-search" />

        <div class="legacy-admin-actions">
            @if(count($selected) > 0)
                <button wire:click="bulkDelete" wire:confirm="Are you sure you want to delete these users?" class="legacy-admin-button legacy-admin-button-danger">
                    {{ __('Delete') }} ({{ count($selected) }})
                </button>

                <button wire:click="exportSelected" class="legacy-admin-button legacy-admin-button-ghost">
                    {{ __('Export') }} ({{ count($selected) }})
                </button>
            @endif
        </div>
    </div>

    @if (session()->has('success'))
        <x-admin.alert tone="success">{{ session('success') }}</x-admin.alert>
    @endif

    <div class="legacy-admin-table-shell">
        <table class="legacy-admin-table">
            <thead>
                <tr>
                    <th class="w-12">
                        <input type="checkbox" wire:click="toggleSelectAll" @checked($isAllSelectedOnPage)>
                    </th>
                    <th>
                        <button wire:click="sortBy('name')" class="flex items-center gap-2">
                            <span>{{ __('Name') }}</span>
                            @if($sortColumn === 'name')
                                <span class="text-xs">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                            @endif
                        </button>
                    </th>
                    <th>
                        <button wire:click="sortBy('email')" class="flex items-center gap-2">
                            <span>{{ __('Email') }}</span>
                            @if($sortColumn === 'email')
                                <span class="text-xs">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                            @endif
                        </button>
                    </th>
                    <th>{{ __('Roles') }}</th>
                    <th>{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                    <tr wire:key="user-row-{{ $user->id }}">
                        <td>
                            <input
                                type="checkbox"
                                id="user-{{ $user->id }}"
                                wire:model.live="selected"
                                wire:loading.class="opacity-50"
                                value="{{ $user->id }}"
                            >
                        </td>
                        <td class="font-medium text-slate-900">{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->roles->pluck('name')->join(', ') }}</td>
                        <td>
                            <div class="flex flex-wrap gap-2">
                                <a href="{{ route('users.edit', $user->id) }}" class="legacy-admin-button legacy-admin-button-secondary px-3 py-2">{{ __('Edit') }}</a>
                                <a href="{{ route('users.show', $user->id) }}" class="legacy-admin-button legacy-admin-button-ghost px-3 py-2">{{ __('Show') }}</a>
                                <button wire:click="destroy({{ $user->id }})" wire:confirm="Are you sure you want to delete this user?" class="legacy-admin-button legacy-admin-button-danger px-3 py-2">{{ __('Delete') }}</button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <x-admin.empty-state title="{{ __('No users found') }}" copy="{{ __('Try a different search or create a new user.') }}" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>
        {{ $users->links() }}
    </div>
</div>
