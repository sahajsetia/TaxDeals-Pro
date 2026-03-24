<div class="w-1/2 mt-10">
    <div class="mb-6 flex items-center justify-between">
        <a href="{{ route('contacts.index') }}"
            class="inline-flex items-center px-4 py-2 bg-gray-200 text-black text-sm font-medium rounded hover:bg-gray-300">
            &larr; {{ __('Back') }}
        </a>
        <flux:heading size="xl" level="1" class="text-black  flex items-center gap-2">
            {{ __('Edit Contact') }}
        </flux:heading>
    </div>
    <flux:subheading size="lg" class="mb-6 text-black ">{{ __('Update contact details in your system') }}
    </flux:subheading>
    <flux:separator variant="subtle" />
    <!-- Success Message -->
    @if (session()->has('success'))
        <div class="mb-4 p-3 rounded bg-green-100 text-green-800  text-sm">
            {{ session('success') }}
        </div>
    @endif

    <form wire:submit="update" class="flex flex-col gap-6">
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
                class="w-full rounded-md border border-gray-300  bg-white  text-black  shadow-sm transition focus:border-transparent focus:ring-2 focus:ring-accent p-1"></textarea>
        </div>

        <!-- Availability Section -->
        <div class="border border-gray-300 rounded-lg p-4 bg-gray-50">
            <h3 class="font-semibold text-gray-800 mb-4">Availability (EST)</h3>

            <!-- Date Picker -->
            <div class="mb-4">
                <label class="block mb-2 text-sm font-medium text-black">Date</label>
                <input type="date" wire:model.live="availabilityDate"
                    class="w-full border text-sm border-gray-300 rounded-lg px-3 py-2 text-black focus:outline-none focus:ring-1 focus:ring-primary" />
            </div>

            <!-- Time Slot Selection -->
            <div class="mb-4">
                <button type="button" wire:click="toggleTimePanel"
                    @disabled(!$availabilityDate)
                    class="w-full {{ $availabilityDate ? 'bg-gray-200 hover:bg-gray-300 cursor-pointer' : 'bg-gray-100 cursor-not-allowed opacity-50' }} text-gray-800 font-medium py-2 px-4 rounded-lg flex items-center justify-between transition">
                    <span>{{ $selectedTimeSlot ? $selectedTimeSlot : 'Select Time Slot' }} 🕐</span>
                    <span class="text-lg">{{ $showTimePanel ? '▲' : '▼' }}</span>
                </button>
                @if(!$availabilityDate)
                    <span class="text-yellow-600 text-xs mt-2 block">⚠️ Please select a date first</span>
                @endif
            </div>

            <!-- Time Slot Panel -->
            @if($showTimePanel)
            <div class="bg-white border border-gray-300 rounded-lg p-3 mb-4">
                <div class="grid grid-cols-3 gap-2 max-h-64 overflow-y-auto">
                    @foreach($timeSlots as $slot)
                        @php
                            $slotInfo = $slotCounts[$slot] ?? null;
                            $isAvailable = $slotInfo && $slotInfo['available'];
                            $isSelected = $selectedTimeSlot === $slot;
                            $isSelectable = $this->isSlotSelectable($slot);
                        @endphp
                        <button type="button"
                            wire:click="selectTimeSlot('{{ $slot }}')"
                            @disabled(!$isSelectable)
                            class="p-2 rounded-lg border-2 transition text-xs font-medium cursor-pointer
                                {{ $isSelected ? 'border-primary bg-primary text-white' : '' }}
                                {{ !$isSelected && (!$isAvailable || !$isSelectable) ? 'border-gray-300 bg-gray-100 text-gray-400 cursor-not-allowed opacity-50' : '' }}
                                {{ !$isSelected && $isAvailable && $isSelectable ? 'border-gray-300 bg-white text-gray-800 hover:border-primary hover:bg-blue-50' : '' }}">
                            <div class="font-semibold">{{ $slot }}</div>
                            <div class="text-xs mt-1">
                                @if(!$isSelectable)
                                    Past time
                                @elseif($slotInfo)
                                    {{ $slotInfo['remaining'] }}/5
                                @else
                                    5/5
                                @endif
                            </div>
                        </button>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- Selected Slot Display -->
            @if($selectedTimeSlot && $availabilityDate)
            <div class="bg-green-50 border-l-4 border-green-500 p-3 rounded text-green-800 text-sm font-medium">
                ✓ Selected: <strong>{{ $selectedTimeSlot }}</strong> on <strong>{{ \Carbon\Carbon::parse($availabilityDate)->format('M d, Y') }}</strong>
            </div>
            @endif
        </div>

        <div class="flex items-center justify-end">
            <flux:button type="submit" variant="primary" class="w-full bg-green-500 hover:bg-green-600 text-white">
                {{ __('Update contact') }}
            </flux:button>
        </div>
    </form>
</div>
