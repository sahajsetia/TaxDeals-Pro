<div class="legacy-admin-page">
    <x-admin.page-header
        title="{{ __('Create User') }}"
        subtitle="{{ __('Add a new user account to the legacy admin utility area.') }}"
        kicker="{{ __('Access control') }}"
        :back-href="route('users.index')"
        back-label="{{ __('Back to Users') }}"
    />

    @if (session()->has('success'))
        <x-admin.alert tone="success">{{ session('success') }}</x-admin.alert>
    @endif

    <div class="legacy-admin-form-shell">
        <form wire:submit="store" class="space-y-6">
            <div class="legacy-admin-field-grid">
                <flux:input wire:model="name" :label="__('Name')" type="text" autofocus autocomplete="name" :placeholder="__('Full name')" class:input="!text-black" />
                <flux:input wire:model="email" :label="__('Email address')" type="email" autocomplete="email" placeholder="email@example.com" class:input="!text-black" />
            </div>

            <div class="legacy-admin-field-grid">
                <flux:input wire:model="password" :label="__('Password')" type="password" autocomplete="new-password" :placeholder="__('Password')" viewable class:input="!text-black" />
                <flux:input wire:model="password_confirmation" :label="__('Confirm password')" type="password" autocomplete="new-password" :placeholder="__('Confirm password')" viewable class:input="!text-black" />
            </div>

            <div class="legacy-admin-field">
                <div class="legacy-admin-field-label">{{ __('Roles') }}</div>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    @foreach($roles as $role)
                        <flux:checkbox wire:model="selectedRoles" value="{{ $role->name }}" :label="ucfirst($role->name)" />
                    @endforeach
                </div>
            </div>

            <div class="flex justify-end">
                <flux:button type="submit" variant="primary" class="!rounded-xl !bg-slate-950 px-6 py-3 !text-white hover:!bg-slate-800">
                    {{ __('Create user') }}
                </flux:button>
            </div>
        </form>
    </div>
</div>
