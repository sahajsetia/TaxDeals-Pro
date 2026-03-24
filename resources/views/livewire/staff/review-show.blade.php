<div class="backend-page">
    <a href="{{ route('staff.reviews.index') }}" class="backend-button-ghost w-fit px-0 text-sm text-gray-400 hover:text-white" wire:navigate>
        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Back to Console
    </a>

    <div class="backend-page-header">
        <div>
            <p class="backend-page-kicker">Review Packet</p>
            <h1 class="backend-page-title">Review: {{ $packet->taxCase->case_number }}</h1>
            <p class="backend-page-subtitle">{{ $packet->taxCase->serviceType->name ?? 'Tax Case' }} · {{ $packet->taxCase->client->name ?? 'Unknown' }}</p>
        </div>
        <div class="backend-toolbar">
            <button wire:click="requestRevisions" class="backend-button-secondary border-amber-700/70 bg-amber-900/30 text-amber-200 hover:bg-amber-800/40">
                Request Revisions
            </button>
            <button wire:click="approve" class="backend-button-primary">
                Approve
            </button>
        </div>
    </div>

    @error('approval')
        <div class="backend-panel-subtle border-red-700/60 bg-red-900/20">
            <p class="text-sm text-red-300">{{ $message }}</p>
        </div>
    @enderror

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <x-backend.panel :title="'Review Flags (' . $packet->flags->count() . ')'" subtitle="Outstanding quality-control findings and reviewer actions.">
                @forelse($packet->flags as $flag)
                    @php
                        $flagTone = match($flag->severity) {
                            'critical' => 'danger',
                            'warning' => 'warning',
                            'info' => 'info',
                            default => 'neutral',
                        };
                    @endphp
                    <div class="py-3 border-b border-gray-700/50 last:border-0">
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-2">
                                <x-backend.badge :tone="$flagTone">{{ ucfirst($flag->severity) }}</x-backend.badge>
                                <span class="text-xs text-gray-500">{{ $flag->category }}</span>
                            </div>
                            @if($flag->resolved_at)
                                <x-backend.badge tone="success">Resolved</x-backend.badge>
                            @else
                                <button wire:click="resolveFlag({{ $flag->id }})" class="backend-button-ghost px-2 py-1 text-xs text-blue-300">Resolve</button>
                            @endif
                        </div>
                        <p class="text-sm text-white">{{ $flag->description }}</p>
                        @if($flag->suggestion)
                            <p class="text-xs text-gray-400 mt-1">Suggestion: {{ $flag->suggestion }}</p>
                        @endif
                    </div>
                @empty
                    <x-backend.empty-state title="No flags raised." copy="This packet currently has no reviewer flags." />
                @endforelse

                @if($packet->flags->where('resolved_at', null)->count() > 0)
                    <div class="pt-3">
                        <textarea wire:model="flagNotes" rows="2" placeholder="Resolution notes..." class="backend-textarea"></textarea>
                    </div>
                @endif
            </x-backend.panel>

            <x-backend.panel title="Case Documents" subtitle="Documents attached to the case under review.">
                @if($packet->taxCase->documents->count() > 0)
                    <div class="space-y-2">
                        @foreach($packet->taxCase->documents as $doc)
                            <x-backend.queue-row :interactive="false">
                                <x-slot:title>{{ $doc->original_filename }}</x-slot:title>
                                <x-slot:meta>{{ $doc->category->name ?? 'Uncategorized' }}</x-slot:meta>
                            </x-backend.queue-row>
                        @endforeach
                    </div>
                @else
                    <x-backend.empty-state title="No documents attached." copy="Case documents will appear here for reviewer context." />
                @endif
            </x-backend.panel>
        </div>

        <div class="space-y-6">
            <x-backend.panel title="Packet Info" subtitle="Current reviewer assignment and packet state.">
                @php
                    $packetTone = match($packet->status) {
                        'pending' => 'warning',
                        'in_review' => 'info',
                        'approved' => 'success',
                        'revisions_requested' => 'danger',
                        default => 'neutral',
                    };
                @endphp
                <div class="space-y-3 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-gray-500">Status</span>
                        <x-backend.badge :tone="$packetTone">{{ str_replace('_', ' ', ucfirst($packet->status)) }}</x-backend.badge>
                    </div>
                    <div class="flex justify-between"><dt class="text-gray-500">Preparer</dt><dd class="text-white">{{ $packet->taxCase->assignedPreparer->name ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Reviewer</dt><dd class="text-white">{{ $packet->reviewer->name ?? auth()->user()->name }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Created</dt><dd class="text-white">{{ $packet->created_at->format('M j, Y') }}</dd></div>
                </div>
            </x-backend.panel>

            @if($packet->approvals->count() > 0)
                <x-backend.panel title="Approvals" subtitle="Historical approval and revision decisions on this packet.">
                    <div class="backend-timeline-list">
                        @foreach($packet->approvals as $approval)
                            <div class="backend-timeline-item">
                                <div class="flex items-center justify-between gap-3">
                                    <div>
                                        <p class="text-sm font-medium {{ $approval->decision === 'approved' ? 'text-emerald-300' : 'text-amber-300' }}">{{ ucfirst($approval->decision) }}</p>
                                        <p class="text-xs text-gray-400">{{ $approval->approver->name ?? 'System' }}</p>
                                    </div>
                                    <span class="text-[11px] text-gray-500">{{ $approval->created_at->diffForHumans() }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-backend.panel>
            @endif
        </div>
    </div>
</div>
