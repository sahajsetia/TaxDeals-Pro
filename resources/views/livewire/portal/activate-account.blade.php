<div class="flex flex-col gap-6">
    <x-auth-header :title="__('Set up your Portal')" :description="__('Welcome! Please create a secure password to activate your client portal account.')" />

    <!-- Session Status -->
    <x-auth-session-status class="text-center" :status="session('status')" />

    <form wire:submit="activateAccount" class="flex flex-col gap-6">
        <!-- Email Address -->
        <flux:input
            wire:model="email"
            :label="__('Email')"
            type="email"
            required
            readonly
            class="bg-gray-50 text-gray-500 cursor-not-allowed"
        />

        <!-- Password -->
        <flux:input
            wire:model="password"
            :label="__('New Password')"
            type="password"
            required
            autocomplete="new-password"
            :placeholder="__('Create a secure password')"
            viewable
        />

        <!-- Confirm Password -->
        <flux:input
            wire:model="password_confirmation"
            :label="__('Confirm Password')"
            type="password"
            required
            autocomplete="new-password"
            :placeholder="__('Type it again')"
            viewable
        />

        <div class="flex items-center justify-end">
            <flux:button type="submit" variant="primary" class="w-full">
                {{ __('Activate Account') }}
            </flux:button>
        </div>
    </form>
</div>
