<section class="legacy-admin-page">
    @include('partials.settings-heading')

    <x-settings.layout :heading="__('Profile')" :subheading="__('Update your name and email address')">
        <form wire:submit="updateProfileInformation" class="space-y-6">
            <flux:input wire:model="name" :label="__('Name')" type="text" required autofocus autocomplete="name" class:input="!text-black" />

            <div>
                <flux:input wire:model="email" :label="__('Email')" type="email" required autocomplete="email" class:input="!text-black" />

                @if (auth()->user() instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && !auth()->user()->hasVerifiedEmail())
                    <div class="mt-4 space-y-2 text-sm text-slate-600">
                        <p>{{ __('Your email address is unverified.') }}</p>

                        <flux:link class="cursor-pointer text-sm text-blue-700" wire:click.prevent="resendVerificationNotification">
                            {{ __('Click here to re-send the verification email.') }}
                        </flux:link>

                        @if (session('status') === 'verification-link-sent')
                            <div class="text-sm font-medium text-emerald-600">
                                {{ __('A new verification link has been sent to your email address.') }}
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <div class="flex items-center gap-4">
                <flux:button variant="primary" type="submit" class="!rounded-xl !bg-slate-950 px-6 py-3 !text-white hover:!bg-slate-800">{{ __('Save') }}</flux:button>
                <x-action-message class="text-sm text-emerald-600" on="profile-updated">{{ __('Saved.') }}</x-action-message>
            </div>
        </form>

        <livewire:settings.delete-user-form />
    </x-settings.layout>
</section>
