<div class="w-1/2 mt-10 dark">
    <div class="mb-6 flex items-center justify-between">
        <a href="{{ route('staff.contacts.index') }}"
            class="inline-flex items-center px-4 py-2 bg-gray-800 text-white text-sm font-medium rounded hover:bg-gray-700">
            &larr; {{ __('Back') }}
        </a>
        <flux:heading size="xl" level="1" class="text-white flex items-center gap-2">
            {{ __('Contact Details') }}
        </flux:heading>
    </div>
    <flux:subheading size="lg" class="mb-6 text-gray-400 ">{{ __('View contact details in your system') }}
    </flux:subheading>
    <flux:separator variant="subtle" />
    <div class="flex flex-col gap-6">
        <!-- Name -->
        <div>
            <label class="block text-sm font-medium text-gray-300 mb-1">{{ __('Name') }}</label>
            <input type="text" value="{{ $contact->name }}" readonly disabled class="w-full rounded-md border border-gray-700 bg-gray-950 text-gray-500 px-3 py-2 outline-none cursor-not-allowed" />
        </div>
        <!-- Email Address -->
        <div>
            <label class="block text-sm font-medium text-gray-300 mb-1">{{ __('Email address') }}</label>
            <input type="email" value="{{ $contact->email }}" readonly disabled class="w-full rounded-md border border-gray-700 bg-gray-950 text-gray-500 px-3 py-2 outline-none cursor-not-allowed" />
        </div>
        <!-- Phone -->
        <div>
            <label class="block text-sm font-medium text-gray-300 mb-1">{{ __('Phone') }}</label>
            <input type="text" value="{{ $contact->phone }}" readonly disabled class="w-full rounded-md border border-gray-700 bg-gray-950 text-gray-500 px-3 py-2 outline-none cursor-not-allowed" />
        </div>
        <!-- Assigned User (Admin only) -->
        @if (auth()->user()->hasRole('Admin'))
            <div>
                <label class="text-sm font-medium text-white">{{ __('Assigned User') }}</label>
                @php
                    $matchedUser = collect($assignedUserOptions)->firstWhere('value', $assigned_user);
                    $assignedLabel = $matchedUser ? $matchedUser['label'] : 'Not assigned';
                @endphp
                <input type="text"
                    class="w-full rounded-md border border-gray-700 bg-gray-900 text-gray-400 px-3 py-2 outline-none"
                    value="{{ $assignedLabel }}"
                    readonly tabindex="0" />
            </div>
        @endif
        <!-- Message -->
        <div class="flex flex-col gap-2">
            <label class="text-sm font-medium text-white ">{{ __('Message') }}</label>
            <textarea rows="4" data-flux-control
                class="w-full rounded-md border border-gray-700 bg-gray-900 text-gray-400 shadow-sm transition p-1"
                readonly disabled>{{ $contact->message }}</textarea>
        </div>

    </div>
</div>
