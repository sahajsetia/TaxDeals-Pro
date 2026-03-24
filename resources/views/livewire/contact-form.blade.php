<div>
    @if(session()->has('success'))
        <div class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    <form wire:submit.prevent="submit" class="space-y-5 text-slate-800">
        <div>
            <label class="public-form-label">Full Name</label>
            <input type="text" wire:model="name" class="public-input" />
            @error('name') <span class="mt-1 block text-sm text-red-500">{{ $message }}</span> @enderror
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label class="public-form-label">Email</label>
                <input type="email" wire:model="email" class="public-input" />
                @error('email') <span class="mt-1 block text-sm text-red-500">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="public-form-label">Mobile</label>
                <input type="tel" wire:model="phone" class="public-input" />
                @error('phone') <span class="mt-1 block text-sm text-red-500">{{ $message }}</span> @enderror
            </div>
        </div>

        <div>
            <label class="public-form-label">Message</label>
            <textarea wire:model="message" rows="4" class="public-textarea"></textarea>
            @error('message') <span class="mt-1 block text-sm text-red-500">{{ $message }}</span> @enderror
        </div>

        <div class="public-panel-subtle">
            <h3 class="text-base font-semibold tracking-tight text-slate-900">Select Your Availability (EST)</h3>

            <div class="mt-4">
                <label class="public-form-label">Date</label>
                <input type="date" wire:model.live="availabilityDate" class="public-input" />
                @error('availabilityDate') <span class="mt-1 block text-sm text-red-500">{{ $message }}</span> @enderror
            </div>

            <div class="mt-4">
                <button
                    type="button"
                    wire:click="toggleTimePanel"
                    @disabled(!$availabilityDate)
                    class="flex w-full items-center justify-between rounded-2xl border px-4 py-3 text-left text-sm font-medium transition {{ $availabilityDate ? 'border-slate-200 bg-white text-slate-800 hover:border-blue-200 hover:bg-slate-50' : 'cursor-not-allowed border-slate-200 bg-slate-100 text-slate-400 opacity-70' }}"
                >
                    <span>{{ $selectedTimeSlot ? $selectedTimeSlot : 'Select time slot' }}</span>
                    <span>{{ $showTimePanel ? '▲' : '▼' }}</span>
                </button>
                @if(!$availabilityDate)
                    <span class="mt-2 block text-xs text-amber-700">Please select a date first.</span>
                @endif
            </div>

            @if($showTimePanel)
                <div class="mt-4 grid gap-3 md:grid-cols-3">
                    @foreach($timeSlots as $slot)
                        @php
                            $slotInfo = $slotCounts[$slot] ?? null;
                            $isAvailable = $slotInfo && $slotInfo['available'];
                            $isSelected = $selectedTimeSlot === $slot;
                            $isSelectable = $this->isSlotSelectable($slot);
                        @endphp
                        <button
                            type="button"
                            wire:click="selectTimeSlot('{{ $slot }}')"
                            @disabled(!$isSelectable)
                            class="rounded-2xl border px-4 py-3 text-left text-sm transition
                                {{ $isSelected ? 'border-blue-800 bg-blue-800 text-white' : '' }}
                                {{ !$isSelected && (!$isAvailable || !$isSelectable) ? 'cursor-not-allowed border-slate-200 bg-slate-100 text-slate-400 opacity-60' : '' }}
                                {{ !$isSelected && $isAvailable && $isSelectable ? 'border-slate-200 bg-white text-slate-800 hover:border-blue-200 hover:bg-slate-50' : '' }}"
                        >
                            <div class="font-semibold">{{ $slot }}</div>
                            <div class="mt-1 text-xs">
                                @if(!$isSelectable)
                                    Past time
                                @elseif($slotInfo)
                                    {{ $slotInfo['remaining'] }}/5 slots
                                @else
                                    5/5 slots
                                @endif
                            </div>
                        </button>
                    @endforeach
                </div>
            @endif

            @if($selectedTimeSlot)
                <div class="mt-4 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                    Selected: <strong>{{ $selectedTimeSlot }}</strong> on
                    <strong>{{ \Carbon\Carbon::parse($availabilityDate)->format('M d, Y') }}</strong>
                </div>
            @endif

            @error('selectedTimeSlot') <span class="mt-2 block text-sm text-red-500">{{ $message }}</span> @enderror
        </div>

        <button type="submit" class="public-button public-button-primary w-full">
            Submit
        </button>
    </form>
</div>
