<div class="legacy-admin-page">
    <x-admin.page-header
        title="{{ __('Role Detail') }}"
        subtitle="{{ __('Reference view for a role and its current permissions.') }}"
        kicker="{{ __('Access control') }}"
        :back-href="route('roles.index')"
        back-label="{{ __('Back to Roles') }}"
    />

    <div class="legacy-admin-form-shell space-y-6">
        <div class="legacy-admin-field">
            <div class="legacy-admin-field-label">{{ __('Title') }}</div>
            <div class="legacy-admin-field-value">{{ $role->name }}</div>
        </div>

        <div class="legacy-admin-field">
            <div class="legacy-admin-field-label">{{ __('Permissions') }}</div>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                @foreach($permissions->groupBy(function($perm) { return explode(' ', $perm->name)[1]; }) as $module => $perms)
                    <div class="rounded-2xl border border-slate-200 bg-white p-4">
                        <div class="text-xs font-semibold uppercase tracking-[0.14em] text-slate-500">{{ ucfirst($module) }}</div>
                        <div class="mt-3 space-y-2">
                            @foreach($perms as $perm)
                                <flux:checkbox :checked="in_array($perm->id, $selectedPermissions)" :label="ucfirst($perm->name)" disabled />
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
