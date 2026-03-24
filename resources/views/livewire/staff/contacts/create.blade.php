<div class="w-1/2 mt-10 dark">
    <div class="mb-6 flex items-center justify-between">
        <a href="{{ route('staff.contacts.index') }}"
            class="inline-flex items-center px-4 py-2 bg-gray-800 text-white text-sm font-medium rounded hover:bg-gray-700">
            &larr; {{ __('Back') }}
        </a>
        <flux:heading size="xl" level="1" class="text-white flex items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7 text-green-500" fill="none" viewBox="0 0 24 24"
                stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            {{ __('Create Contact') }}
        </flux:heading>
    </div>
    <flux:subheading size="lg" class="mb-6 text-gray-400 ">{{ __('Add a new contact to your system') }}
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
        <div>
            <label class="block text-sm font-medium text-gray-300 mb-1">{{ __('Name') }}</label>
            <input wire:model="name" type="text" autofocus autocomplete="name" placeholder="{{ __('Full name') }}"
                class="w-full rounded-md border border-gray-700 bg-gray-900 text-white px-3 py-2 outline-none focus:ring-1 focus:ring-blue-500" />
            @error('name')<span class="text-red-500 text-xs">{{ $message }}</span>@enderror
        </div>

        <!-- Email Address -->
        <div>
            <label class="block text-sm font-medium text-gray-300 mb-1">{{ __('Email address') }}</label>
            <input wire:model="email" type="email" autocomplete="email" placeholder="email@example.com"
                class="w-full rounded-md border border-gray-700 bg-gray-900 text-white px-3 py-2 outline-none focus:ring-1 focus:ring-blue-500" />
            @error('email')<span class="text-red-500 text-xs">{{ $message }}</span>@enderror
        </div>

        <!-- Phone -->
        <div>
            <label class="block text-sm font-medium text-gray-300 mb-1">{{ __('Phone') }}</label>
            <input wire:model="phone" type="text" autocomplete="tel" placeholder="{{ __('Phone number') }}"
                class="w-full rounded-md border border-gray-700 bg-gray-900 text-white px-3 py-2 outline-none focus:ring-1 focus:ring-blue-500" />
            @error('phone')<span class="text-red-500 text-xs">{{ $message }}</span>@enderror
        </div>

        <!-- Assigned User (Admin only) -->
        @if (auth()->user()->hasRole('Admin'))
            <div>
                <label for="assigned_user" class="block text-sm font-medium text-gray-300 mb-1">{{ __('Assign User') }}</label>
                <select wire:model="assigned_user" class="w-full rounded-md border border-gray-700 bg-gray-900 text-white px-3 py-2 outline-none focus:ring-1 focus:ring-blue-500">
                    <option value="">-- Select Assigned User --</option>
                    @foreach ($assignedUserOptions as $option)
                        <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                    @endforeach
                </select>
                @error('assigned_user')
                    <span class="text-red-500 text-xs">{{ $message }}</span>
                @enderror
            </div>
        @endif

        <!-- Message -->
        <div class="flex flex-col gap-2">
            <label for="message" class="text-sm font-medium text-white ">{{ __('Message') }}</label>
            <textarea id="message" wire:model="message" rows="4" data-flux-control
                class="w-full rounded-md border border-gray-700 bg-gray-900 text-white shadow-sm transition focus:border-transparent focus:ring-2 focus:ring-accent"></textarea>
        </div>

        <div class="flex items-center justify-end">
            <flux:button type="submit" variant="primary" class="w-full bg-green-500 hover:bg-green-600 text-white">
                {{ __('Create contact') }}
            </flux:button>
        </div>
    </form>
</div>
