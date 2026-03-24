<div class="legacy-admin-page">
    <x-admin.page-header
        title="{{ __('Edit Role') }}"
        subtitle="{{ __('Update permission groups used by the legacy admin utility area.') }}"
        kicker="{{ __('Access control') }}"
        :back-href="route('roles.index')"
        back-label="{{ __('Back to Roles') }}"
    />

    @if (session()->has('success'))
        <x-admin.alert tone="success">{{ session('success') }}</x-admin.alert>
    @endif

    <div class="legacy-admin-form-shell">
        <form wire:submit="update" class="space-y-6">
            <div>
                <label class="public-form-label">{{ __('Title') }}</label>
                <input type="text" wire:model="title" class="w-full" placeholder="Role title" />
                @error('title') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </div>

            <div class="legacy-admin-field">
                <div class="legacy-admin-field-label">{{ __('Permissions') }}</div>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    @foreach($permissions->groupBy(function($perm) { return explode(' ', $perm->name)[1]; }) as $module => $perms)
                        <div class="rounded-2xl border border-slate-200 bg-white p-4">
                            <div class="text-xs font-semibold uppercase tracking-[0.14em] text-slate-500">{{ ucfirst($module) }}</div>
                            <div class="mt-3 space-y-2">
                                @foreach($perms as $perm)
                                    <flux:checkbox wire:model="selectedPermissions" value="{{ (int) $perm->id }}" :label="ucfirst($perm->name)" />
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="flex justify-end">
                <flux:button type="submit" variant="primary" class="!rounded-xl !bg-slate-950 px-6 py-3 !text-white hover:!bg-slate-800">
                    {{ __('Update role') }}
                </flux:button>
            </div>
        </form>
    </div>
</div>
