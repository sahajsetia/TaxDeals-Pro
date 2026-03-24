<section class="legacy-admin-page">
    @include('partials.settings-heading')

    <x-settings.layout :heading="__('Update password')" :subheading="__('Ensure your account is using a long, random password to stay secure')">
        <form wire:submit="updatePassword" class="space-y-6">
            <flux:input wire:model="current_password" :label="__('Current password')" type="password" required autocomplete="current-password" class:input="!text-black" viewable />
            <flux:input wire:model="password" :label="__('New password')" type="password" required autocomplete="new-password" class:input="!text-black" viewable />
            <flux:input wire:model="password_confirmation" :label="__('Confirm Password')" type="password" required autocomplete="new-password" class:input="!text-black" viewable />

            <div class="flex items-center gap-4">
                <flux:button variant="primary" type="submit" class="!rounded-xl !bg-slate-950 px-6 py-3 !text-white hover:!bg-slate-800">{{ __('Save') }}</flux:button>
                <x-action-message class="text-sm text-emerald-600" on="password-updated">{{ __('Saved.') }}</x-action-message>
            </div>
        </form>
    </x-settings.layout>
</section>
