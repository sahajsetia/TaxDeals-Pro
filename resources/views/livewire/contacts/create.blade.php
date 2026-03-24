<div class="w-1/2 mt-10">
    <div class="mb-6 flex items-center justify-between">
        <a href="{{ route('contacts.index') }}"
            class="inline-flex items-center px-4 py-2 bg-gray-200 text-black text-sm font-medium rounded hover:bg-gray-300">
            &larr; {{ __('Back') }}
        </a>
        <flux:heading size="xl" level="1" class="text-black  flex items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7 text-green-500" fill="none" viewBox="0 0 24 24"
                stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            {{ __('Create Contact') }}
        </flux:heading>
    </div>
    <flux:subheading size="lg" class="mb-6 text-black ">{{ __('Add a new contact to your system') }}
    </flux:subheading>
    <flux:separator variant="subtle" />
    <!-- Success Message -->
    @if (session()->has('success'))
        <div class="mb-4 p-3 rounded bg-green-100 text-green-800  text-sm">
            {{ session('success') }}
        </div>
    @endif

    <form wire:submit="store" class="flex flex-col gap-6">
        <!-- Name -->
        <flux:input wire:model="name" :label="__('Name')" type="text" autofocus autocomplete="name"
            :placeholder="__('Full name')" class:input="!text-black" />

        <!-- Email Address -->
        <flux:input wire:model="email" :label="__('Email address')" type="email" autocomplete="email"
            placeholder="email@example.com" class:input="!text-black" />

        <!-- Phone -->
        <flux:input wire:model="phone" :label="__('Phone')" type="text" autocomplete="tel"
            :placeholder="__('Phone number')" class:input="!text-black" />

        <!-- Assigned User (Admin only) -->
        @if (auth()->user()->hasRole('Admin'))
            <div>
                <label for="assigned_user" class="text-sm font-medium text-black ">{{ __('Assign User') }}</label>
                <flux:select wire:model="assigned_user" placeholder="Select assigned user"
                    class="border rounded-lg !text-black">   
                    <flux:select.option value="">-- Select Assigned User --</flux:select.option>                 
                    @foreach ($assignedUserOptions as $option)
                        <flux:select.option value="{{ $option['value'] }}">{{ $option['label'] }}</flux:select.option>
                    @endforeach
                </flux:select>
                @error('assigned_user')
                    <span class="text-red-500 text-xs">{{ $message }}</span>
                @enderror
            </div>
        @endif

        <!-- Message -->
        <div class="flex flex-col gap-2">
            <label for="message" class="text-sm font-medium text-black ">{{ __('Message') }}</label>
            <textarea id="message" wire:model="message" rows="4" data-flux-control
                class="w-full rounded-md border border-gray-300  bg-white  text-black  shadow-sm transition focus:border-transparent focus:ring-2 focus:ring-accent"></textarea>
        </div>

        <div class="flex items-center justify-end">
            <flux:button type="submit" variant="primary" class="w-full bg-green-500 hover:bg-green-600 text-white">
                {{ __('Create contact') }}
            </flux:button>
        </div>
    </form>
</div>
