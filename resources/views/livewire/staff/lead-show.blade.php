<div class="backend-page">
    <a href="{{ route('staff.leads.index') }}" class="backend-button-ghost w-fit px-0 text-sm text-gray-400 hover:text-white" wire:navigate>
        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Back to Pipeline
    </a>

    <div class="backend-page-header">
        <div>
            <p class="backend-page-kicker">Lead Record</p>
            <div class="flex items-center gap-3">
                <h1 class="backend-page-title">{{ $lead->first_name }} {{ $lead->last_name }}</h1>
                @if($lead->metadata['is_returning_client'] ?? false)
                    <x-backend.badge tone="review">Returning Client</x-backend.badge>
                @endif
            </div>
            <p class="backend-page-subtitle">{{ $lead->email }} @if($lead->phone) · {{ $lead->phone }} @endif</p>
        </div>
        <div class="backend-toolbar">
            @if($lead->score !== 50 || !empty($lead->ai_notes))
            <div class="text-center">
                <p class="text-2xl font-bold {{ $lead->score >= 70 ? 'text-green-400' : ($lead->score >= 40 ? 'text-amber-400' : 'text-red-400') }}">{{ $lead->score }}</p>
                <p class="text-xs text-gray-500">
                    {{ $isManualOverride ? 'Manual Score' : 'AI Score' }}
                </p>
                @if(isset($lead->metadata['ai_analysis']['confidence']))
                    <p class="text-[10px] text-gray-400 mt-1">{{ $lead->metadata['ai_analysis']['confidence'] }}% Confident</p>
                @endif
                @if($isManualOverride)
                    <p class="text-[10px] text-amber-400 mt-1 font-medium">Overridden</p>
                @endif
            </div>
            @else
            <div class="text-center">
                <p class="text-2xl font-bold text-gray-600">—</p>
                <p class="text-xs text-gray-500 font-medium">Pending Score</p>
            </div>
            @endif
            <button wire:click="convertToCase" class="backend-button-primary"
                {{ $lead->status === 'converted' ? 'disabled' : '' }}>
                Convert to Case
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Lead Details --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- Info Card --}}
            <div class="backend-panel">
                <h2 class="font-semibold text-white mb-4">Lead Details</h2>
                <dl class="grid grid-cols-2 gap-4">
                    <div>
                        <dt class="text-xs text-gray-500 uppercase">Service</dt>
                        <dd class="text-sm text-white mt-0.5">{{ $lead->serviceType->name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500 uppercase">Source</dt>
                        <dd class="text-sm text-white mt-0.5">{{ $lead->leadSource->name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500 uppercase">Urgency</dt>
                        <dd class="text-sm text-white mt-0.5">{{ ucfirst($lead->urgency ?? 'normal') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500 uppercase">Submitted</dt>
                        <dd class="text-sm text-white mt-0.5">{{ $lead->created_at->format('M j, Y g:i A') }}</dd>
                    </div>
                </dl>
            </div>

            {{-- Intake Answers --}}
            @if($lead->intake_answers && count($lead->intake_answers) > 0)
            <div class="backend-panel">
                <h2 class="font-semibold text-white mb-4">Intake Answers</h2>
                <div class="space-y-3">
                    @foreach($lead->intake_answers as $answer)
                    <div class="border-b border-gray-700/50 pb-3 last:border-0">
                        <p class="text-xs text-gray-400">{{ $answer['question'] ?? '' }}</p>
                        <p class="text-sm text-white mt-0.5">
                            @if(is_array($answer['answer'] ?? null))
                                {{ implode(', ', $answer['answer']) }}
                            @elseif(is_bool($answer['answer'] ?? null))
                                {{ $answer['answer'] ? 'Yes' : 'No' }}
                            @else
                                {{ $answer['answer'] ?? '—' }}
                            @endif
                        </p>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- AI Notes --}}
            @if($lead->ai_notes)
            <div class="backend-panel relative overflow-hidden border-cyan-800/50">
                <div class="absolute top-0 right-0 px-3 py-1 bg-cyan-900/40 text-[10px] font-mono text-cyan-300 uppercase tracking-wider rounded-bl-lg border-b border-l border-cyan-800/50">
                    AI Generated
                </div>
                <h2 class="font-semibold text-cyan-400 mb-3 flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/></svg>
                    AI Analysis
                </h2>
                <p class="text-sm text-gray-300 leading-relaxed">{{ $lead->ai_notes }}</p>
                @if($lead->recommended_action)
                <div class="mt-3 px-3 py-2 bg-cyan-900/30 rounded-lg border border-cyan-800/50">
                    <p class="text-xs text-cyan-400 font-medium">Recommended Action</p>
                    <p class="text-sm text-white mt-0.5">{{ $lead->recommended_action }}</p>
                </div>
                @endif
            </div>
            @endif

            <div class="backend-panel">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-semibold text-white">Conversion Timeline</h2>
                    <x-backend.badge>Audit-first</x-backend.badge>
                </div>
                @php
                    $timelineToneClasses = [
                        'slate' => 'border-gray-700 bg-gray-900/30 text-gray-300',
                        'cyan' => 'border-cyan-800/60 bg-cyan-900/20 text-cyan-300',
                        'amber' => 'border-amber-800/60 bg-amber-900/20 text-amber-300',
                        'emerald' => 'border-emerald-800/60 bg-emerald-900/20 text-emerald-300',
                        'red' => 'border-red-800/60 bg-red-900/20 text-red-300',
                        'blue' => 'border-blue-800/60 bg-blue-900/20 text-blue-300',
                    ];
                @endphp
                <div class="backend-timeline-list">
                    @forelse($operationsAdvisory['timeline'] as $event)
                    <div class="backend-timeline-item">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] border {{ $timelineToneClasses[$event['tone']] ?? 'border-gray-700 bg-gray-900/30 text-gray-300' }}">
                                        {{ $event['label'] }}
                                    </span>
                                    <span class="text-[11px] text-gray-500">{{ $event['at_human'] }}</span>
                                </div>
                                @if(!empty($event['detail']))
                                <p class="text-sm text-gray-300 mt-2">{{ $event['detail'] }}</p>
                                @endif
                                <div class="flex items-center gap-3 mt-2 text-[11px] text-gray-500">
                                    <span>{{ $event['at_label'] }}</span>
                                    @if(!empty($event['actor']))
                                    <span>by {{ $event['actor'] }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                    @empty
                    <p class="text-sm text-gray-500">No conversion activity has been logged yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Sidebar: Actions --}}
        <div class="space-y-6">
            {{-- Status --}}
            <div class="backend-panel">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-semibold text-white">Conversion Ops</h3>
                    <x-backend.badge>Advisory</x-backend.badge>
                </div>
                @php
                    $opsBandClasses = [
                        'fresh' => 'text-emerald-300 border-emerald-800/60 bg-emerald-900/20',
                        'closing_window' => 'text-amber-300 border-amber-800/60 bg-amber-900/20',
                        'overdue' => 'text-red-300 border-red-800/60 bg-red-900/20',
                        'closed' => 'text-gray-400 border-gray-700 bg-gray-900/30',
                    ];
                    $opsSignalClasses = [
                        'met' => 'text-emerald-300',
                        'on_track' => 'text-blue-300',
                        'at_risk' => 'text-amber-300',
                        'overdue' => 'text-red-300',
                        'due_now' => 'text-amber-300',
                        'scheduled' => 'text-blue-300',
                        'cleared' => 'text-emerald-300',
                        'acknowledged' => 'text-blue-300',
                        'waiting_on_staff' => 'text-blue-300',
                        'clear' => 'text-gray-400',
                        'waiting_on_client' => 'text-amber-300',
                        'received' => 'text-emerald-300',
                        'not_requested' => 'text-gray-500',
                        'not_set' => 'text-gray-500',
                    ];
                @endphp
                <div class="space-y-3 text-xs">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 uppercase">24h Band</p>
                            <p class="mt-1">
                                <span class="inline-flex px-2 py-1 rounded-full border text-[10px] {{ $opsBandClasses[$operationsAdvisory['band']['key']] ?? 'text-gray-400 border-gray-700 bg-gray-900/30' }}">
                                    {{ $operationsAdvisory['band']['label'] }}
                                </span>
                            </p>
                        </div>
                        <div class="text-right">
                            <p class="text-gray-500 uppercase">Lead Age</p>
                            <p class="text-gray-200 mt-1">{{ $operationsAdvisory['age_label'] }}</p>
                        </div>
                    </div>
                    <div>
                        <p class="text-gray-500 uppercase">Likely Route</p>
                        <p class="text-gray-200 mt-0.5">{{ $operationsAdvisory['route']['label'] }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500 uppercase">Suggested Owner Role</p>
                        <p class="text-gray-200 mt-0.5">{{ $operationsAdvisory['suggested_owner_role']['label'] }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500 uppercase">Suggested Next Action</p>
                        <p class="text-white mt-0.5">{{ $operationsAdvisory['next_action']['label'] }}</p>
                        <p class="text-gray-500 mt-1">{{ $operationsAdvisory['next_action']['detail'] }}</p>
                    </div>
                    <div class="pt-3 border-t border-gray-700 space-y-3">
                        <div>
                            <p class="text-gray-500 uppercase">First Touch SLA</p>
                            <p class="mt-0.5 {{ $opsSignalClasses[$operationsAdvisory['first_touch']['state']] ?? 'text-gray-400' }}">{{ $operationsAdvisory['first_touch']['label'] }}</p>
                            <p class="text-gray-500 mt-1">{{ $operationsAdvisory['first_touch']['detail'] }}</p>
                        </div>
                        <div>
                            <p class="text-gray-500 uppercase">Message Response</p>
                            <p class="mt-0.5 {{ $opsSignalClasses[$operationsAdvisory['message_response']['state']] ?? 'text-gray-400' }}">{{ $operationsAdvisory['message_response']['label'] }}</p>
                            <p class="text-gray-500 mt-1">{{ $operationsAdvisory['message_response']['detail'] }}</p>
                        </div>
                        <div>
                            <p class="text-gray-500 uppercase">Document Response</p>
                            <p class="mt-0.5 {{ $opsSignalClasses[$operationsAdvisory['document_response']['state']] ?? 'text-gray-400' }}">{{ $operationsAdvisory['document_response']['label'] }}</p>
                            <p class="text-gray-500 mt-1">{{ $operationsAdvisory['document_response']['detail'] }}</p>
                        </div>
                        <div>
                            <p class="text-gray-500 uppercase">Handoff Signal</p>
                            <p class="text-gray-200 mt-0.5">{{ $operationsAdvisory['handoff']['label'] }}</p>
                            <p class="text-gray-500 mt-1">{{ $operationsAdvisory['handoff']['detail'] }}</p>
                        </div>
                        <div>
                            <p class="text-gray-500 uppercase">Follow-up</p>
                            <p class="mt-0.5 {{ $opsSignalClasses[$operationsAdvisory['follow_up']['state']] ?? 'text-gray-400' }}">{{ $operationsAdvisory['follow_up']['label'] }}</p>
                            <p class="text-gray-500 mt-1">{{ $operationsAdvisory['follow_up']['detail'] }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="backend-panel">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-semibold text-white">Conversion Readiness</h3>
                    <x-backend.badge>Read-only gate</x-backend.badge>
                </div>
                @php
                    $readiness = $operationsAdvisory['conversion_readiness'] ?? null;
                    $readinessToneClasses = [
                        'ready_now' => 'text-emerald-300 border-emerald-800/60 bg-emerald-900/20',
                        'nearly_ready' => 'text-amber-300 border-amber-800/60 bg-amber-900/20',
                        'blocked' => 'text-red-300 border-red-800/60 bg-red-900/20',
                        'already_converted' => 'text-gray-400 border-gray-700 bg-gray-900/30',
                        'not_in_conversion_lane' => 'text-gray-400 border-gray-700 bg-gray-900/30',
                    ];
                    $readinessChecklistLabels = [
                        'owner_assigned' => 'Owner assigned',
                        'first_touch_logged' => 'First touch logged',
                        'follow_up_clear' => 'No due follow-up blocking',
                        'handoff_ready' => 'Handoff clear or acknowledged',
                        'documents_present' => 'Documents present',
                    ];
                @endphp
                @if($readiness)
                <div class="space-y-4">
                    <div>
                        <span class="inline-flex px-2.5 py-1 rounded-full border text-[10px] {{ $readinessToneClasses[$readiness['state']] ?? 'text-gray-400 border-gray-700 bg-gray-900/30' }}">
                            {{ $readiness['label'] }}
                        </span>
                        <p class="text-sm text-gray-300 mt-3">{{ $readiness['summary'] }}</p>
                    </div>
                    @if(!empty($readiness['reasons']))
                    <div>
                        <p class="text-[11px] uppercase tracking-wide text-gray-500 mb-2">Blocking Reasons</p>
                        <div class="space-y-2">
                            @foreach($readiness['reasons'] as $reason)
                            <div class="backend-panel-subtle text-sm text-gray-300">{{ $reason }}</div>
                            @endforeach
                        </div>
                    </div>
                    @endif
                    <div>
                        <p class="text-[11px] uppercase tracking-wide text-gray-500 mb-2">Gate Checklist</p>
                        <div class="space-y-2">
                            @foreach(($readiness['checklist'] ?? []) as $key => $passed)
                            <div class="backend-panel-subtle flex items-center justify-between">
                                <span class="text-sm text-gray-300">{{ $readinessChecklistLabels[$key] ?? \Illuminate\Support\Str::headline($key) }}</span>
                                <span class="text-[10px] px-2 py-1 rounded-full border {{ $passed ? 'text-emerald-300 border-emerald-800/60 bg-emerald-900/20' : 'text-red-300 border-red-800/60 bg-red-900/20' }}">
                                    {{ $passed ? 'Pass' : 'Block' }}
                                </span>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                @endif
            </div>

            <div class="backend-panel">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-semibold text-white">Execution Controls</h3>
                    <x-backend.badge tone="ai">Human-triggered</x-backend.badge>
                </div>
                <div class="space-y-4">
                    <div class="backend-panel-subtle">
                        <div class="flex items-start justify-between gap-3 mb-3">
                            <div>
                                <p class="text-sm text-white">First touch made</p>
                                <p class="text-[11px] text-gray-500 mt-1">
                                    @if(!empty($operationsAdvisory['execution']['first_touch']['logged_at']))
                                        Logged {{ \Illuminate\Support\Carbon::parse($operationsAdvisory['execution']['first_touch']['logged_at'])->format('M j, g:i A') }}
                                        @if(!empty($operationsAdvisory['execution']['first_touch']['by_name']))
                                            by {{ $operationsAdvisory['execution']['first_touch']['by_name'] }}
                                        @endif
                                    @else
                                        Not logged yet.
                                    @endif
                                </p>
                            </div>
                            @if(!empty($operationsAdvisory['execution']['first_touch']['channel']))
                            <span class="text-[10px] px-2 py-1 rounded-full border border-gray-700 bg-gray-900/40 text-gray-300">{{ strtoupper($operationsAdvisory['execution']['first_touch']['channel']) }}</span>
                            @endif
                        </div>
                        <div class="grid grid-cols-1 gap-2">
                            <select wire:model="firstTouchChannel" class="backend-select">
                                @foreach(['phone', 'email', 'sms', 'portal', 'meeting', 'other'] as $channel)
                                <option value="{{ $channel }}">{{ ucfirst($channel) }}</option>
                                @endforeach
                            </select>
                            <input type="text" wire:model.defer="firstTouchNote" placeholder="Optional first-touch note"
                                class="backend-input">
                            <button wire:click="logFirstTouchMade" class="backend-button-ai">Log First Touch</button>
                        </div>
                    </div>

                    <div class="backend-panel-subtle">
                        <div class="flex items-start justify-between gap-3 mb-3">
                            <div>
                                <p class="text-sm text-white">Follow-up due</p>
                                <p class="text-[11px] text-gray-500 mt-1">
                                    @if(!empty($operationsAdvisory['execution']['follow_up']['due_at']))
                                        Due {{ \Illuminate\Support\Carbon::parse($operationsAdvisory['execution']['follow_up']['due_at'])->format('M j, g:i A') }}
                                        @if(($operationsAdvisory['execution']['follow_up']['state'] ?? null) === 'cleared')
                                            · cleared
                                        @endif
                                    @else
                                        No explicit follow-up deadline logged.
                                    @endif
                                </p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-2">
                            <input type="datetime-local" wire:model="followUpDueAt" class="backend-input">
                            <input type="text" wire:model.defer="followUpNote" placeholder="Optional follow-up note"
                                class="backend-input">
                            <div class="flex items-center gap-2">
                                <button wire:click="setFollowUpDue" class="backend-button-secondary flex-1 border-amber-700/70 bg-amber-800/60 text-white hover:bg-amber-700/70">Set Follow-up Due</button>
                                <button wire:click="clearFollowUp" class="backend-button-secondary">Clear</button>
                            </div>
                        </div>
                    </div>

                    <div class="backend-panel-subtle">
                        <div class="flex items-start justify-between gap-3 mb-3">
                            <div>
                                <p class="text-sm text-white">Handoff sent</p>
                                <p class="text-[11px] text-gray-500 mt-1">
                                    @if(!empty($operationsAdvisory['execution']['handoff']['sent_at']))
                                        Sent {{ \Illuminate\Support\Carbon::parse($operationsAdvisory['execution']['handoff']['sent_at'])->format('M j, g:i A') }}
                                        @if(!empty($operationsAdvisory['execution']['handoff']['sent_by_name']))
                                            by {{ $operationsAdvisory['execution']['handoff']['sent_by_name'] }}
                                        @endif
                                    @else
                                        No handoff logged yet.
                                    @endif
                                </p>
                                @if(!empty($operationsAdvisory['execution']['handoff']['acknowledged_at']))
                                <p class="text-[11px] text-blue-300 mt-1">
                                    Acknowledged {{ \Illuminate\Support\Carbon::parse($operationsAdvisory['execution']['handoff']['acknowledged_at'])->format('M j, g:i A') }}
                                    @if(!empty($operationsAdvisory['execution']['handoff']['acknowledged_by_name']))
                                        by {{ $operationsAdvisory['execution']['handoff']['acknowledged_by_name'] }}
                                    @endif
                                </p>
                                @endif
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-2">
                            <input type="text" wire:model.defer="handoffTargetRole" placeholder="Target role"
                                class="backend-input">
                            <input type="text" wire:model.defer="handoffNote" placeholder="Optional handoff note"
                                class="backend-input">
                            <button wire:click="logHandoffSent" class="backend-button-secondary border-emerald-700/60 bg-emerald-900/30 text-emerald-200 hover:bg-emerald-800/40">Log Handoff Sent</button>
                            <input type="text" wire:model.defer="handoffAckNote" placeholder="Optional acknowledgment note"
                                class="backend-input">
                            <button wire:click="acknowledgeHandoff" class="backend-button-primary">Acknowledge Handoff</button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Status --}}
            <div class="backend-panel">
                <h3 class="font-semibold text-white mb-3">Status</h3>
                <select wire:model="newStatus" wire:change="updateStatus"
                    class="backend-select">
                    @foreach(['new', 'contacted', 'qualified', 'unqualified', 'converted', 'lost'] as $s)
                    <option value="{{ $s }}">{{ ucfirst(str_replace('_', ' ', $s)) }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Assign --}}
            <div class="backend-panel">
                <h3 class="font-semibold text-white mb-3">Assign To</h3>
                <div class="space-y-3">
                    <div class="text-[11px] text-gray-500">
                        Current owner:
                        <span class="{{ $lead->assignee ? 'text-gray-300' : 'text-amber-300' }}">{{ $lead->assignee->name ?? 'Unassigned' }}</span>
                    </div>
                    @php
                        $assignmentHistory = collect($lead->metadata['assignment_history'] ?? [])->filter(fn ($entry) => is_array($entry))->values();
                        $lastAssignment = $assignmentHistory->last();
                    @endphp
                    @if($lastAssignment)
                    <div class="text-[11px] text-gray-500">
                        Last change:
                        <span class="text-gray-300">{{ $lastAssignment['from_name'] ?? 'Unassigned' }} -> {{ $lastAssignment['to_name'] ?? 'Unassigned' }}</span>
                        <span class="text-gray-600">· {{ \Illuminate\Support\Carbon::parse($lastAssignment['at'])->diffForHumans() }}</span>
                    </div>
                    @endif
                    <select wire:model="assignToId"
                        class="backend-select">
                        <option value="">Unassigned</option>
                        @foreach($staffUsers as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endforeach
                    </select>
                    <input type="text" wire:model.defer="assignmentNote" placeholder="Optional assignment note"
                        class="backend-input">
                    <button wire:click="assignLead" class="backend-button-primary w-full">Update Owner</button>
                </div>
            </div>

            {{-- Scoring Provenance --}}
            <div class="backend-panel">
                <h3 class="font-semibold text-white mb-3">Scoring Provenance</h3>
                <div class="space-y-3 text-xs">
                    <div>
                        <p class="text-gray-500 uppercase">Canonical Engine</p>
                        <p class="text-gray-200 mt-0.5">{{ $canonicalModel ? 'OpenAI · ' . $canonicalModel : 'OpenAI · gpt-4o-mini' }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500 uppercase">Scored At</p>
                        <p class="text-gray-200 mt-0.5">
                            @if($canonicalScoredAt)
                                {{ \Illuminate\Support\Carbon::parse($canonicalScoredAt)->format('M j, Y g:i A') }}
                            @else
                                —
                            @endif
                        </p>
                    </div>
                    <div>
                        <p class="text-gray-500 uppercase">AI Job Status</p>
                        @php
                            $jobStatus = $canonicalRun->status ?? 'pending';
                            $jobClass = [
                                'completed' => 'text-green-400',
                                'running' => 'text-blue-400',
                                'failed' => 'text-red-400',
                                'pending' => 'text-amber-400',
                            ];
                        @endphp
                        <p class="mt-0.5 {{ $jobClass[$jobStatus] ?? 'text-gray-400' }}">{{ ucfirst($jobStatus) }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500 uppercase">Displayed Output</p>
                        <p class="mt-0.5 {{ $isManualOverride ? 'text-amber-400' : 'text-cyan-400' }}">
                            {{ $isManualOverride ? 'Manual Override' : 'AI Generated' }}
                        </p>
                    </div>
                    @if($isManualOverride)
                    <div class="pt-2 border-t border-gray-700">
                        <p class="text-gray-500 uppercase">Override By</p>
                        <p class="text-gray-200 mt-0.5">{{ $manualOverride['by_name'] ?? 'Unknown' }}</p>
                        <p class="text-gray-500 mt-1">
                            @if(!empty($manualOverride['at']))
                                {{ \Illuminate\Support\Carbon::parse($manualOverride['at'])->format('M j, Y g:i A') }}
                            @endif
                        </p>
                        @if(!empty($manualOverride['reason']))
                        <p class="text-gray-500 uppercase mt-2">Reason</p>
                        <p class="text-gray-300 mt-0.5">{{ $manualOverride['reason'] }}</p>
                        @endif
                    </div>
                    @endif
                </div>
            </div>

            {{-- AI Runs --}}
            <div class="backend-panel">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-semibold text-white">AI Engine</h3>
                    <div class="flex items-center gap-2">
                        <button wire:click="openOverrideForm" class="backend-button-secondary border-amber-800/70 bg-amber-900/30 px-3 py-1.5 text-xs text-amber-300 hover:bg-amber-800/40">
                            Override
                        </button>
                        <button wire:click="rescoreLead" wire:loading.attr="disabled" class="backend-button-secondary px-3 py-1.5 text-xs">
                            <svg wire:loading.class="animate-spin" class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            Rescore Lead
                        </button>
                    </div>
                </div>

                @if($showOverrideForm)
                <div class="backend-panel-subtle mb-4 space-y-3 border-amber-900/50 bg-amber-950/10">
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="text-[10px] uppercase text-gray-500">Score</label>
                            <input type="number" min="1" max="100" wire:model.defer="overrideScore" class="backend-input mt-1">
                            @error('overrideScore') <p class="text-[10px] text-red-400 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-[10px] uppercase text-gray-500">Urgency</label>
                            <select wire:model.defer="overrideUrgency" class="backend-select mt-1">
                                @foreach(['low', 'medium', 'high', 'critical'] as $urg)
                                <option value="{{ $urg }}">{{ ucfirst($urg) }}</option>
                                @endforeach
                            </select>
                            @error('overrideUrgency') <p class="text-[10px] text-red-400 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="text-[10px] uppercase text-gray-500">Override Notes</label>
                        <textarea rows="3" wire:model.defer="overrideNotes" class="backend-textarea mt-1"></textarea>
                        @error('overrideNotes') <p class="text-[10px] text-red-400 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-[10px] uppercase text-gray-500">Reason (optional)</label>
                        <input type="text" wire:model.defer="overrideReason" class="backend-input mt-1" placeholder="Why this override is needed">
                        @error('overrideReason') <p class="text-[10px] text-red-400 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex items-center justify-end gap-2">
                        <button wire:click="cancelOverrideForm" class="backend-button-secondary px-3 py-1.5 text-xs">Cancel</button>
                        <button wire:click="saveManualOverride" class="backend-button-secondary border-amber-700/70 bg-amber-800/60 px-3 py-1.5 text-xs text-white hover:bg-amber-700/70">Save Override</button>
                    </div>
                </div>
                @endif

                @if($lead->aiRuns->count() > 0)
                <div class="mt-2 space-y-1">
                    @foreach($lead->aiRuns as $run)
                    <div class="py-2 border-b border-gray-700/50 last:border-0 flex justify-between items-center">
                        <div>
                            <p class="text-[10px] text-gray-400 font-mono tracking-wider">{{ $run->agent_type }}</p>
                            <p class="text-xs {{ $run->status === 'completed' ? 'text-green-400' : ($run->status === 'failed' ? 'text-red-400' : 'text-amber-400') }}">
                                {{ ucfirst($run->status) }}
                            </p>
                        </div>
                        <span class="text-[10px] text-gray-500">{{ $run->created_at->diffForHumans() }}</span>
                    </div>
                    @endforeach
                </div>
                @else
                <p class="text-xs text-gray-500 italic mt-3">No AI diagnostics executed.</p>
                @endif
            </div>
        </div>
    </div>
</div>
