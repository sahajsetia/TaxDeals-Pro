<div class="backend-page">
    <div class="backend-page-header">
        <div>
            <p class="backend-page-kicker">Quality Control</p>
            <h1 class="backend-page-title">Reviewer Console</h1>
            <p class="backend-page-subtitle">Review packets, unresolved flags, and approval state across active casework.</p>
        </div>
        <div class="backend-toolbar">
            <label class="inline-flex items-center gap-2 text-xs text-gray-300">
                <input type="checkbox" wire:model.live="mineOnly" class="backend-checkbox">
                <span>Only mine</span>
            </label>
            <x-backend.badge tone="review">Review queue</x-backend.badge>
        </div>
    </div>

    <div class="backend-tabs">
        @foreach(['pending' => 'Pending', 'in_review' => 'In Review', 'approved' => 'Approved', 'revisions_requested' => 'Revisions', 'all' => 'All'] as $key => $label)
            <button wire:click="$set('filter', '{{ $key }}')"
                class="{{ $filter === $key ? 'backend-tab backend-tab-active' : 'backend-tab' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    @if(session()->has('review_message'))
        <div class="backend-panel-subtle border-emerald-700/50 bg-emerald-900/20 text-sm text-emerald-300">
            {{ session('review_message') }}
        </div>
    @endif

    @php
        $visiblePacketIds = $packets->pluck('id')->values()->all();
    @endphp

    <div class="backend-panel-subtle">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-sm text-white">Bulk queue triage</p>
                <p class="text-xs text-gray-500">{{ count($selectedPacketIds) }} review packet(s) selected for reassignment.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button wire:click="selectVisiblePackets(@js($visiblePacketIds))" class="backend-button-ghost px-3 py-2 text-xs">
                    Select Visible
                </button>
                <button wire:click="clearPacketSelection" class="backend-button-ghost px-3 py-2 text-xs">
                    Clear
                </button>
                <select wire:model.live="bulkReviewerId" class="backend-select w-56 text-xs">
                    <option value="">Bulk reviewer...</option>
                    @foreach($reviewers as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                    @endforeach
                </select>
                <button wire:click="bulkAssignReviewer" class="backend-button-secondary px-3 py-2 text-xs">
                    Assign Reviewer
                </button>
            </div>
        </div>
    </div>

    <x-backend.panel title="Review Packets" subtitle="Current reviewer workload and unresolved QA signals.">
        <div class="space-y-3">
            @forelse($packets as $packet)
                @php
                    $packetTone = match($packet->status) {
                        'pending' => 'warning',
                        'in_review' => 'info',
                        'approved' => 'success',
                        'revisions_requested' => 'danger',
                        default => 'neutral',
                    };
                    $flagTone = $packet->criticalFlags->count() > 0 ? 'danger' : 'warning';
                @endphp
                <x-backend.queue-row :interactive="false">
                    <x-slot:eyebrow>
                        <span class="font-mono text-[11px] text-gray-500">{{ $packet->taxCase->case_number ?? '—' }}</span>
                    </x-slot:eyebrow>
                    <x-slot:badges>
                        @if($packet->flags->count() > 0)
                            <x-backend.badge :tone="$flagTone">{{ $packet->flags->count() }} flag(s)</x-backend.badge>
                        @endif
                        <x-backend.badge :tone="$packetTone">{{ str_replace('_', ' ', ucfirst($packet->status)) }}</x-backend.badge>
                    </x-slot:badges>
                    <x-slot:title>
                        {{ $packet->taxCase->client->name ?? 'Unknown client' }}
                    </x-slot:title>
                    <x-slot:meta>
                        {{ $packet->taxCase->serviceType->name ?? 'Tax case' }}
                    </x-slot:meta>
                    <x-slot:detail>
                        Preparer: {{ $packet->taxCase->assignedPreparer->name ?? '—' }} · Reviewer: {{ $packet->reviewer->name ?? 'Unassigned' }}
                    </x-slot:detail>
                    <x-slot:trailing>
                        <div class="flex w-56 flex-col items-end gap-2" x-data="{ reviewerId: @js($packet->assigned_reviewer) }" x-on:click.stop>
                            <p class="text-[11px] text-gray-500">{{ $packet->created_at->diffForHumans() }}</p>
                            <label class="inline-flex items-center gap-2 text-[11px] text-gray-400">
                                <input type="checkbox" wire:model.live="selectedPacketIds" value="{{ $packet->id }}" class="backend-checkbox">
                                <span>Select</span>
                            </label>
                            <select x-model="reviewerId" class="backend-select w-56 text-xs">
                                <option value="">Reviewer...</option>
                                @foreach($reviewers as $user)
                                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                                @endforeach
                            </select>
                            <div class="flex flex-wrap justify-end gap-1">
                                <button type="button" class="backend-button-secondary px-2.5 py-1.5 text-[11px]" x-on:click.stop.prevent="$wire.assignReviewer({{ $packet->id }}, reviewerId || null)">
                                    Save
                                </button>
                                @if($canSelfAssignReviewer)
                                    <button type="button" class="backend-button-ghost px-2.5 py-1.5 text-[11px]" wire:click.stop="assignReviewerToMe({{ $packet->id }})">
                                        Me
                                    </button>
                                @endif
                                <a href="{{ route('staff.reviews.show', $packet) }}" class="backend-button-ghost px-2.5 py-1.5 text-[11px]" wire:navigate>
                                    Open
                                </a>
                            </div>
                        </div>
                    </x-slot:trailing>
                </x-backend.queue-row>
            @empty
                <x-backend.empty-state title="No review packets found." copy="Packets that need reviewer attention will appear here." />
            @endforelse
        </div>
    </x-backend.panel>

    <div class="mt-4">{{ $packets->links() }}</div>
</div>
