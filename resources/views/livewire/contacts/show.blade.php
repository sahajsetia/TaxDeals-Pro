<div class="w-1/2 mt-10">
    <div class="mb-6 flex items-center justify-between">
        <a href="{{ route('contacts.index') }}"
            class="inline-flex items-center px-4 py-2 bg-gray-200 text-black text-sm font-medium rounded hover:bg-gray-300">
            &larr; {{ __('Back') }}
        </a>
        <flux:heading size="xl" level="1" class="text-black  flex items-center gap-2">
            {{ __('Contact Details') }}
        </flux:heading>
    </div>
    <flux:subheading size="lg" class="mb-6 text-black ">{{ __('View contact details in your system') }}
    </flux:subheading>
    <flux:separator variant="subtle" />
    <div class="flex flex-col gap-6">
        <!-- Name -->
        <flux:input :label="__('Name')" type="text" :value="$contact->name" readonly disabled
            class:input="!text-black" />
        <!-- Email Address -->
        <flux:input :label="__('Email address')" type="email" :value="$contact->email" readonly disabled
            class:input="!text-black" />
        <!-- Phone -->
        <flux:input :label="__('Phone')" type="text" :value="$contact->phone" readonly disabled
            class:input="!text-black" />
        <!-- Assigned User (Admin only) -->
        @if (auth()->user()->hasRole('Admin'))
            <div>
                <label class="text-sm font-medium text-black">{{ __('Assigned User') }}</label>
                <input type="text"
                    class="w-full rounded-md border border-gray-300  bg-gray-100  text-black  px-3 py-2 focus:outline-none focus:ring-2 focus:ring-accent"
                    value="{{ collect($assignedUserOptions)->firstWhere('value', $assigned_user)['label'] ?? 'Not assigned' }}"
                    readonly tabindex="0" />
            </div>
        @endif
        <!-- Message -->
        <div class="flex flex-col gap-2">
            <label class="text-sm font-medium text-black ">{{ __('Message') }}</label>
            <textarea rows="4" data-flux-control
                class="w-full rounded-md border border-gray-300  bg-white  text-black  shadow-sm transition focus:border-transparent focus:ring-2 focus:ring-accent p-1"
                readonly disabled>{{ $contact->message }}</textarea>
        </div>

    </div>
</div>
