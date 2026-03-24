<section class="space-y-4 border-t border-slate-200 pt-6">
    <div>
        <h3 class="text-lg font-semibold tracking-tight text-slate-950">{{ __('Delete account') }}</h3>
        <p class="mt-2 text-sm leading-7 text-slate-500">{{ __('Delete your account and all of its resources.') }}</p>
    </div>

    <flux:modal.trigger name="confirm-user-deletion">
        <flux:button variant="danger" x-data="" x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')" class="!rounded-xl px-5 py-3">
            {{ __('Delete account') }}
        </flux:button>
    </flux:modal.trigger>

    <flux:modal name="confirm-user-deletion" :show="$errors->isNotEmpty()" focusable class="max-w-lg">
        <form wire:submit="deleteUser" class="space-y-6">
            <div>
                <flux:heading class="text-xl text-slate-950" size="lg">{{ __('Are you sure you want to delete your account?') }}</flux:heading>
                <flux:subheading class="mt-2 text-sm leading-7 text-slate-500">
                    {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm.') }}
                </flux:subheading>
            </div>

            <flux:input wire:model="password" :label="__('Password')" type="password" />

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled" class="!rounded-xl px-5 py-3">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>

                <flux:button variant="danger" type="submit" class="!rounded-xl px-5 py-3">{{ __('Delete account') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
