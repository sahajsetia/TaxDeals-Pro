<div class="legacy-admin-page">
    <x-admin.page-header
        title="{{ __('User Details') }}"
        subtitle="{{ __('Reference view for user profile and role assignment.') }}"
        kicker="{{ __('Access control') }}"
        :back-href="route('users.index')"
        back-label="{{ __('Back to Users') }}"
    />

    <div class="legacy-admin-form-shell space-y-6">
        <div class="legacy-admin-detail-grid">
            <div class="legacy-admin-field">
                <div class="legacy-admin-field-label">{{ __('Name') }}</div>
                <div class="legacy-admin-field-value">{{ $user->name }}</div>
            </div>
            <div class="legacy-admin-field">
                <div class="legacy-admin-field-label">{{ __('Email address') }}</div>
                <div class="legacy-admin-field-value">{{ $user->email }}</div>
            </div>
        </div>

        <div class="legacy-admin-field">
            <div class="legacy-admin-field-label">{{ __('Roles') }}</div>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                @foreach($roles as $role)
                    <flux:checkbox :checked="in_array($role->name, $selectedRoles)" :label="ucfirst($role->name)" disabled />
                @endforeach
            </div>
        </div>

        <div class="legacy-admin-detail-grid">
            <div class="legacy-admin-field">
                <div class="legacy-admin-field-label">{{ __('Password') }}</div>
                <div class="legacy-admin-field-value">********</div>
            </div>
            <div class="legacy-admin-field">
                <div class="legacy-admin-field-label">{{ __('Confirm password') }}</div>
                <div class="legacy-admin-field-value">********</div>
            </div>
        </div>
    </div>
</div>
