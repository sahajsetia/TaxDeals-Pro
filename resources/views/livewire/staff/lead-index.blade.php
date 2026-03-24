<div class="backend-page">
    <div class="backend-page-header">
        <div>
            <p class="backend-page-kicker">Conversion Workbench</p>
            <h1 class="backend-page-title">Lead Pipeline</h1>
            <p class="backend-page-subtitle">Conversion command center, advisory triage, SLA cues, and ownership radar.</p>
        </div>

        <div class="backend-toolbar">
            <label class="inline-flex items-center gap-2 text-xs text-gray-300">
                <input type="checkbox" wire:model.live="mineOnly" class="backend-checkbox">
                <span>Only mine</span>
            </label>
            <label class="inline-flex items-center gap-2 text-xs text-gray-300">
                <input type="checkbox" wire:model.live="prioritizeActionable" class="backend-checkbox">
                <span>Prioritize actionable conversion work</span>
            </label>
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search leads..."
                class="backend-input w-72" />
        </div>
    </div>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
        <x-backend.panel title="24-Hour Conversion Command Center" subtitle="Read-only visibility for speed, first touch, and conversion-ready leads.">
            <x-slot:meta>
                <x-backend.badge tone="ai">Advisory</x-backend.badge>
            </x-slot:meta>

            <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <x-backend.stat label="Actionable" :value="$commandCenterSummary['actionable_total']" />
                <x-backend.stat label="24h Overdue" :value="$commandCenterSummary['overdue_24h']" tone="danger" />
                <x-backend.stat label="First Touch Overdue" :value="$commandCenterSummary['first_touch_overdue']" tone="warning" />
                <x-backend.stat label="Ready For Conversion" :value="$commandCenterSummary['ready_for_conversion']" tone="success" />
            </div>
        </x-backend.panel>

        <x-backend.panel title="Team Coordination Radar" subtitle="Ownership gaps, reply lag, and overloaded conversion buckets.">
            <x-slot:meta>
                <x-backend.badge>Visibility only</x-backend.badge>
            </x-slot:meta>

            <div class="mb-5 grid grid-cols-2 gap-4 lg:grid-cols-4">
                <x-backend.stat label="Unassigned Actionable" :value="$commandCenterSummary['unassigned_actionable']" />
                <x-backend.stat label="Awaiting Staff Reply" :value="$commandCenterSummary['awaiting_staff_response']" />
                <x-backend.stat label="Handoff Blocked" :value="$commandCenterSummary['handoff_blocked']" />
                <x-backend.stat label="Due Soon (12-24h)" :value="$commandCenterSummary['due_soon_24h']" />
            </div>

            <div>
                <p class="backend-stat-label mb-2">Owner Load Snapshot</p>
                <div class="space-y-3">
                    @forelse($commandCenterSummary['owner_buckets'] as $bucket)
                        <div class="backend-panel-subtle flex items-center justify-between gap-3 {{ $bucket['is_overloaded'] ? 'border-amber-800/60 bg-amber-950/20' : '' }}">
                            <div>
                                <p class="text-sm {{ $bucket['is_overloaded'] ? 'text-amber-200' : 'text-white' }}">{{ $bucket['owner'] }}</p>
                                <p class="text-[11px] text-gray-500">{{ $bucket['count'] }} actionable leads · {{ $bucket['overdue'] }} overdue</p>
                            </div>
                            @if($bucket['is_overloaded'])
                                <x-backend.badge tone="warning">Overloaded</x-backend.badge>
                            @endif
                        </div>
                    @empty
                        <x-backend.empty-state title="No active owner load signals yet." />
                    @endforelse
                </div>
            </div>
        </x-backend.panel>
    </div>

    <x-backend.panel title="Lead Coordination Inbox" subtitle="Read-only pending actions driven by logged execution state and trusted lead gaps.">
        <x-slot:meta>
            <x-backend.badge>Pending actions</x-backend.badge>
        </x-slot:meta>

        <div class="mb-5 grid grid-cols-2 gap-4 lg:grid-cols-5">
            <x-backend.stat label="Inbox Total" :value="$pendingInboxSummary['total'] ?? 0" />
            <x-backend.stat label="Unassigned Owner" :value="$pendingInboxSummary['unassigned_owner'] ?? 0" tone="warning" />
            <x-backend.stat label="First Touch Missing" :value="$pendingInboxSummary['first_touch_missing'] ?? 0" tone="ai" />
            <x-backend.stat label="Handoff Unacked" :value="$pendingInboxSummary['handoff_unacknowledged'] ?? 0" tone="info" />
            <x-backend.stat label="24h Overdue" :value="$pendingInboxSummary['conversion_overdue'] ?? 0" tone="danger" />
        </div>

        @php
            $pendingToneClasses = [
                'slate' => 'backend-badge backend-badge-neutral',
                'cyan' => 'backend-badge backend-badge-ai',
                'amber' => 'backend-badge backend-badge-warning',
                'emerald' => 'backend-badge backend-badge-success',
                'red' => 'backend-badge backend-badge-danger',
                'blue' => 'backend-badge backend-badge-info',
            ];
        @endphp

        <div class="space-y-3">
            @forelse($pendingInbox as $item)
                <a href="{{ route('staff.leads.show', $item['lead_id']) }}" wire:navigate class="backend-panel-subtle flex items-start justify-between gap-3 hover:bg-[rgba(17,24,39,0.72)]">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="{{ $pendingToneClasses[$item['action_tone']] ?? 'backend-badge backend-badge-neutral' }}">
                                {{ $item['action_label'] }}
                            </span>
                            <span class="text-[10px] text-gray-500">P{{ $item['priority'] }}</span>
                            <span class="text-[10px] text-gray-500">{{ ucfirst($item['status']) }}</span>
                        </div>
                        <p class="text-sm text-white mt-2">{{ $item['lead_name'] }}</p>
                        <p class="text-[11px] text-gray-500 mt-1">
                            {{ $item['owner_name'] ?? 'Unassigned' }} · {{ $item['lead_email'] }}
                        </p>
                        @if(!empty($item['action_detail']))
                            <p class="text-[11px] text-gray-400 mt-1">{{ $item['action_detail'] }}</p>
                        @endif
                    </div>
                    <span class="text-[11px] text-gray-500 whitespace-nowrap">{{ floor(($item['age_minutes'] ?? 0) / 60) }}h old</span>
                </a>
            @empty
                <x-backend.empty-state title="No pending coordination actions are currently surfaced." />
            @endforelse
        </div>
    </x-backend.panel>

    <div class="backend-tabs">
        @foreach(['new' => 'New', 'contacted' => 'Contacted', 'qualified' => 'Qualified', 'converted' => 'Converted', 'lost' => 'Lost', 'all' => 'All'] as $key => $label)
            <button wire:click="$set('filter', '{{ $key }}')"
                class="{{ $filter === $key ? 'backend-tab backend-tab-active' : 'backend-tab' }}">
                {{ $label }}
                @if(isset($counts[$key]))
                    <span class="ml-1 text-xs opacity-70">({{ $counts[$key] }})</span>
                @endif
            </button>
        @endforeach
    </div>

    @if(session()->has('lead_queue_message'))
        <div class="backend-panel-subtle border-emerald-700/50 bg-emerald-900/20 text-sm text-emerald-300">
            {{ session('lead_queue_message') }}
        </div>
    @endif

    <div class="backend-panel-subtle">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-sm text-white">Bulk queue triage</p>
                <p class="text-xs text-gray-500">{{ count($selectedLeadIds) }} lead(s) selected for assignment or follow-up triage.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button wire:click="selectVisibleLeads(@js($leads->pluck('id')->values()->all()))" class="backend-button-ghost px-3 py-2 text-xs">
                    Select Visible
                </button>
                <button wire:click="clearSelection" class="backend-button-ghost px-3 py-2 text-xs">
                    Clear
                </button>
                <select wire:model.live="bulkAssignToId" class="backend-select w-56 text-xs">
                    <option value="">Assign selected leads...</option>
                    @foreach($leadAssignableUsers as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                    @endforeach
                </select>
                <button wire:click="bulkAssignSelectedLeads" class="backend-button-secondary px-3 py-2 text-xs">
                    Bulk Assign
                </button>
                <button wire:click="bulkSetSelectedLeadFollowUpTomorrow" class="backend-button-ghost px-3 py-2 text-xs">
                    Follow Up Tomorrow
                </button>
            </div>
        </div>
    </div>

    <div wire:loading.class="opacity-50 pointer-events-none" class="backend-table-shell transition-opacity">
        <table class="backend-table">
            <thead>
                <tr>
                    <th class="w-10">
                        <span class="sr-only">Select</span>
                    </th>
                    <th class="cursor-pointer hover:text-white" wire:click="sort('created_at')">Date</th>
                    <th>Name</th>
                    <th>Service</th>
                    <th class="cursor-pointer hover:text-white" wire:click="sort('score')">Score</th>
                    <th>Urgency</th>
                    <th>Assigned</th>
                    <th>Source</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($leads as $lead)
                    @php
                        $advisory = $leadAdvisories[$lead->id] ?? null;
                        $bandClasses = [
                            'fresh' => 'backend-badge backend-badge-success',
                            'closing_window' => 'backend-badge backend-badge-warning',
                            'overdue' => 'backend-badge backend-badge-danger',
                            'closed' => 'backend-badge backend-badge-neutral',
                        ];
                        $firstTouchClasses = [
                            'met' => 'text-emerald-300',
                            'on_track' => 'text-blue-300',
                            'at_risk' => 'text-amber-300',
                            'overdue' => 'text-red-300',
                            'not_applicable' => 'text-gray-500',
                        ];
                        $responseClasses = [
                            'clear' => 'text-gray-400',
                            'waiting_on_staff' => 'text-blue-300',
                            'at_risk' => 'text-amber-300',
                            'overdue' => 'text-red-300',
                        ];
                        $priorityClasses = [
                            1 => 'bg-red-950/10',
                            2 => 'bg-amber-950/10',
                            3 => 'bg-blue-950/10',
                        ];
                        $readinessClasses = [
                            'ready_now' => 'backend-badge backend-badge-success',
                            'nearly_ready' => 'backend-badge backend-badge-warning',
                            'blocked' => 'backend-badge backend-badge-danger',
                            'already_converted' => 'backend-badge backend-badge-neutral',
                            'not_in_conversion_lane' => 'backend-badge backend-badge-neutral',
                        ];
                        $hasFirstTouch = !empty($advisory['execution']['first_touch']['logged_at'] ?? null);
                    @endphp
                    <tr class="backend-table-row-hover cursor-pointer {{ $priorityClasses[$advisory['priority'] ?? 0] ?? '' }}" wire:click="$dispatch('navigate', {url: '{{ route('staff.leads.show', $lead) }}'})">
                        <td x-on:click.stop>
                            <input type="checkbox" wire:model.live="selectedLeadIds" value="{{ $lead->id }}" class="backend-checkbox">
                        </td>
                        <td class="text-xs">
                            <p class="text-gray-300">{{ $lead->created_at->format('M j') }}</p>
                            <p class="text-gray-500 mt-1">{{ $advisory['age_label'] ?? '—' }}</p>
                            @if($advisory)
                                <span class="inline-flex mt-2 {{ $bandClasses[$advisory['band']['key']] ?? 'backend-badge backend-badge-neutral' }}">
                                    {{ $advisory['band']['label'] }}
                                </span>
                            @endif
                        </td>
                        <td>
                            <span class="text-white font-medium">{{ $lead->first_name }} {{ $lead->last_name }}</span>
                            <span class="text-gray-500 text-xs block">{{ $lead->email }}</span>
                            @if($advisory)
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    <x-backend.badge tone="ai">{{ $advisory['route']['label'] }}</x-backend.badge>
                                    <x-backend.badge>{{ $advisory['suggested_owner_role']['label'] }}</x-backend.badge>
                                </div>
                            @endif
                        </td>
                        <td class="text-gray-300">
                            <p>{{ $lead->serviceType->name ?? '—' }}</p>
                            @if($advisory)
                                <p class="text-[11px] text-gray-500 mt-1">{{ $advisory['next_action']['label'] }}</p>
                                @if(!empty($advisory['conversion_readiness']))
                                    <span class="inline-flex mt-2 {{ $readinessClasses[$advisory['conversion_readiness']['state']] ?? 'backend-badge backend-badge-neutral' }}">
                                        {{ $advisory['conversion_readiness']['label'] }}
                                    </span>
                                @endif
                                @if(!empty($advisory['last_activity']))
                                    <p class="text-[11px] text-gray-600 mt-1">Last: {{ $advisory['last_activity']['label'] }} · {{ $advisory['last_activity']['at_human'] }}</p>
                                @endif
                            @endif
                        </td>
                        <td>
                            @if($lead->score !== 50 || !empty($lead->ai_notes))
                                <span class="font-mono text-xs {{ $lead->score >= 70 ? 'text-green-400' : ($lead->score >= 40 ? 'text-amber-400' : 'text-red-400') }}">{{ $lead->score }}</span>
                                @if($advisory)
                                    <span class="block mt-1 text-[11px] text-gray-500">P{{ $advisory['priority'] }}</span>
                                @endif
                            @else
                                <span class="text-gray-600">—</span>
                            @endif
                        </td>
                        <td>
                            @php
                                $uc = ['low' => 'text-gray-400', 'medium' => 'text-blue-400', 'high' => 'text-amber-400', 'critical' => 'text-red-400'];
                            @endphp
                            <span class="text-xs font-medium {{ $uc[$lead->urgency] ?? 'text-gray-400' }}">{{ ucfirst($lead->urgency ?? 'normal') }}</span>
                            @if($advisory)
                                <span class="block mt-1 text-[11px] {{ $firstTouchClasses[$advisory['first_touch']['state']] ?? 'text-gray-500' }}">{{ $advisory['first_touch']['label'] }}</span>
                            @endif
                        </td>
                        <td class="text-xs">
                            <p class="{{ $lead->assignee ? 'text-gray-300' : 'text-amber-300' }}">{{ $lead->assignee->name ?? 'Unassigned' }}</p>
                            @if($advisory)
                                <p class="mt-1 text-[11px] {{ $responseClasses[$advisory['message_response']['state']] ?? 'text-gray-500' }}">{{ $advisory['message_response']['label'] }}</p>
                                <p class="mt-1 text-[11px] {{ ($advisory['follow_up']['state'] ?? null) === 'due_now' ? 'text-amber-300' : 'text-gray-500' }}">{{ $advisory['follow_up']['label'] }}</p>
                            @endif
                        </td>
                        <td class="text-xs">
                            <p class="text-gray-500">{{ $lead->leadSource->name ?? '—' }}</p>
                            @if($advisory)
                                <p class="mt-1 {{ ($advisory['handoff']['state'] ?? null) === 'ready_for_conversion_review' ? 'text-emerald-300' : 'text-gray-500' }}">{{ $advisory['handoff']['label'] }}</p>
                                @if(!empty($advisory['execution']['first_touch']['logged_at']))
                                    <p class="mt-1 text-[11px] text-cyan-300">First touch logged</p>
                                @endif
                            @endif
                        </td>
                        <td class="w-56" x-data="{ ownerId: @js($lead->assigned_to) }" x-on:click.stop>
                            <div class="space-y-2">
                                <select x-model="ownerId" class="backend-select text-xs">
                                    <option value="">Unassigned</option>
                                    @foreach($leadAssignableUsers as $user)
                                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                                    @endforeach
                                </select>
                                <div class="flex flex-wrap items-center gap-1">
                                    <button type="button" class="backend-button-secondary px-2.5 py-1.5 text-[11px]" x-on:click.stop.prevent="$wire.assignLeadOwner({{ $lead->id }}, ownerId || null)">
                                        Save
                                    </button>
                                    @if($canSelfAssignLeadOwner)
                                        <button type="button" class="backend-button-ghost px-2.5 py-1.5 text-[11px]" wire:click.stop="assignLeadToMe({{ $lead->id }})">
                                            Me
                                        </button>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center gap-1">
                                    @if(!$hasFirstTouch)
                                        <button type="button" class="backend-button-ghost px-2.5 py-1.5 text-[11px]" wire:click.stop="quickLogFirstTouch({{ $lead->id }})">
                                            First Touch
                                        </button>
                                    @else
                                        <x-backend.badge tone="success">Touched</x-backend.badge>
                                    @endif
                                    <button type="button" class="backend-button-ghost px-2.5 py-1.5 text-[11px]" wire:click.stop="quickSetLeadFollowUpTomorrow({{ $lead->id }})">
                                        +1d Follow-Up
                                    </button>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-4 py-6">
                            <x-backend.empty-state title="No leads found." copy="Try adjusting the search term or status filter." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $leads->links() }}</div>
</div>
