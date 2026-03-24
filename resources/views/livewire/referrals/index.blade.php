<div class="legacy-admin-page">
    <x-admin.page-header
        title="{{ __('Referrals') }}"
        subtitle="{{ __('Legacy referral records and payout-related reference data.') }}"
        kicker="{{ __('Utility work') }}"
    />

    <div class="legacy-admin-toolbar">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search referrals..." class="legacy-admin-search" />

        <div class="legacy-admin-actions">
            @if($selected && count($selected) > 0)
                @can('delete referral')
                    <button wire:click="bulkDelete" wire:confirm="Are you sure you want to delete these referrals?" class="legacy-admin-button legacy-admin-button-danger">
                        {{ __('Delete') }} ({{ count($selected) }})
                    </button>
                @endcan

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
                        <input type="checkbox" wire:click="toggleSelectAll" @checked($isAllSelectedOnPage)>
                    </th>
                    <th>{{ __('Referrer') }}</th>
                    <th>{{ __('Referrer Email') }}</th>
                    <th>{{ __('Referral') }}</th>
                    <th>{{ __('Referral Email') }}</th>
                    <th>{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($referrals as $ref)
                    <tr wire:key="referral-row-{{ $ref->id }}">
                        <td><input type="checkbox" wire:model.live="selected" wire:loading.class="opacity-50" value="{{ $ref->id }}"></td>
                        <td class="font-medium text-slate-900">{{ $ref->name }}</td>
                        <td>{{ $ref->email }}</td>
                        <td>{{ $ref->ref_name }}</td>
                        <td>{{ $ref->ref_email }}</td>
                        <td>
                            <div class="flex flex-wrap gap-2">
                                @can('view referral')
                                    <a href="{{ route('referrals.show', $ref->id) }}" class="legacy-admin-button legacy-admin-button-ghost px-3 py-2">{{ __('Show') }}</a>
                                @endcan
                                @can('delete referral')
                                    <button wire:click="destroy({{ $ref->id }})" wire:confirm="Are you sure you want to delete this referral?" class="legacy-admin-button legacy-admin-button-danger px-3 py-2">{{ __('Delete') }}</button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <x-admin.empty-state title="{{ __('No referrals found') }}" copy="{{ __('Try a different search or come back later.') }}" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>
        {{ $referrals->links() }}
    </div>
</div>
