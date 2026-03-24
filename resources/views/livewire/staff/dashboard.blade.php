<div class="backend-page">
    <div class="backend-page-header">
        <div>
            <p class="backend-page-kicker">Firm Command Center</p>
            <h1 class="backend-page-title">Staff Command Center</h1>
            <p class="backend-page-subtitle">High-level operational visibility across intake, casework, reviews, bookings, and AI activity.</p>
        </div>
        <div class="backend-toolbar">
            <x-backend.badge>Read-only overview</x-backend.badge>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
        <x-backend.stat label="New Leads" :value="$newLeadsCount" />
        <x-backend.stat label="Qualified" :value="$qualifiedLeadsCount" tone="success" />
        <x-backend.stat label="Active Cases" :value="$activeCasesCount" tone="info" />
        <x-backend.stat label="Pending Review" :value="$reviewPendingCount" tone="review" />
        <x-backend.stat label="Today's Bookings" :value="$todayBookingsCount" tone="warning" />
        <x-backend.stat label="AI Runs Today" :value="$aiRunsToday" tone="ai" />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <x-backend.panel title="Recent Leads" subtitle="Newest intake records entering the conversion pipeline.">
            <x-slot:actions>
                <a href="{{ route('staff.leads.index') }}" class="backend-button-ghost text-sm" wire:navigate>View all</a>
            </x-slot:actions>

            <div class="space-y-2">
                @forelse($recentLeads as $lead)
                    <x-backend.queue-row :href="route('staff.leads.show', $lead)" wire:navigate>
                        <x-slot:eyebrow>
                            <span class="text-[11px] text-gray-500">{{ $lead->serviceType->name ?? 'General intake' }}</span>
                        </x-slot:eyebrow>
                        <x-slot:title>
                            {{ $lead->first_name }} {{ $lead->last_name }}
                        </x-slot:title>
                        <x-slot:meta>
                            {{ $lead->email }}
                        </x-slot:meta>
                        <x-slot:trailing>
                            @if($lead->score)
                                <p class="text-xs font-mono {{ $lead->score >= 70 ? 'text-green-400' : ($lead->score >= 40 ? 'text-amber-400' : 'text-gray-400') }}">{{ $lead->score }}%</p>
                            @endif
                            <p class="mt-1 text-[11px] text-gray-500">{{ $lead->created_at->diffForHumans() }}</p>
                        </x-slot:trailing>
                    </x-backend.queue-row>
                @empty
                    <x-backend.empty-state title="No recent leads." copy="New submissions will appear here as they enter the pipeline." />
                @endforelse
            </div>
        </x-backend.panel>

        <x-backend.panel title="Cases Needing Attention" subtitle="Active casework requiring assignment or immediate workflow attention.">
            <x-slot:actions>
                <a href="{{ route('staff.cases.index') }}" class="backend-button-ghost text-sm" wire:navigate>View all</a>
            </x-slot:actions>

            <div class="space-y-2">
                @forelse($casesNeedingAttention as $case)
                    @php
                        $statusTone = match($case->status) {
                            'documents_pending' => 'warning',
                            'organizing', 'client_review' => 'ai',
                            'in_preparation', 'in_review' => 'review',
                            default => 'neutral',
                        };
                    @endphp
                    <x-backend.queue-row :href="route('staff.cases.show', $case)" wire:navigate>
                        <x-slot:eyebrow>
                            <span class="font-mono text-[11px] text-gray-500">{{ $case->case_number }}</span>
                        </x-slot:eyebrow>
                        <x-slot:badges>
                            @if(is_null($case->assigned_preparer_id))
                                <x-backend.badge tone="danger">Unassigned</x-backend.badge>
                            @endif
                            <x-backend.badge :tone="$statusTone">{{ str_replace('_', ' ', ucfirst($case->status)) }}</x-backend.badge>
                        </x-slot:badges>
                        <x-slot:title>
                            {{ $case->client->name ?? 'Unassigned Client' }}
                        </x-slot:title>
                        <x-slot:meta>
                            {{ $case->serviceType->name ?? 'Tax case' }}
                        </x-slot:meta>
                        <x-slot:detail>
                            Preparer: {{ $case->assignedPreparer->name ?? '—' }}
                        </x-slot:detail>
                    </x-backend.queue-row>
                @empty
                    <x-backend.empty-state title="All caught up." copy="No cases currently stand out as needing attention." />
                @endforelse
            </div>
        </x-backend.panel>
    </div>
</div>
