<div class="backend-page">
    <div class="backend-page-header">
        <div>
            <p class="backend-page-kicker">Operational Workbench</p>
            <h1 class="backend-page-title">Case Workbench</h1>
            <p class="backend-page-subtitle">Readiness queues, document review, QA drift, and exception visibility for active work.</p>
        </div>
        <div class="backend-toolbar">
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search by case # or client..."
                class="backend-input w-72" />
        </div>
    </div>

    <div class="flex items-center justify-between gap-3 flex-wrap">
        <div class="backend-tabs">
            @foreach(['active' => 'Active', 'documents_pending' => 'Docs Pending', 'in_preparation' => 'In Prep', 'in_review' => 'In Review', 'match_review' => 'Match Review Queue', 'filed' => 'Filed', 'all' => 'All'] as $key => $label)
                <button wire:click="$set('filter', '{{ $key }}')"
                    class="{{ $filter === $key ? 'backend-tab backend-tab-active' : 'backend-tab' }}">
                    {{ $label }}
                    @if($key === 'match_review')
                        <span class="ml-1 text-xs">({{ $matchQueueCount ?? 0 }})</span>
                    @endif
                </button>
            @endforeach
        </div>

        <div class="flex items-center gap-4 flex-wrap">
            <label class="inline-flex items-center gap-2 text-xs text-gray-400">
                <input type="checkbox" wire:model.live="mineOnly" class="backend-checkbox">
                Only mine
            </label>
            <label class="inline-flex items-center gap-2 text-xs text-gray-400">
                <input type="checkbox" wire:model.live="prioritizeActionable" class="backend-checkbox">
                Prioritize Actionable Readiness
            </label>
        </div>
    </div>

    @php
        $m = $qaMetrics ?? ['totals' => [], 'reason_breakdown' => [], 'confidence_bands' => [], 'blocked_by_reason' => [], 'drift_flags' => []];
        $totals = $m['totals'] ?? [];
        $drift = $m['drift_flags'] ?? [];
        $bc = $balancingCues ?? ['p1p2_by_owner' => [], 'unassigned_p1p2' => 0, 'awaiting_reviewer_attention' => 0, 'awaiting_staff_confirmation' => 0];
        $cs = $closeoutSummary ?? ['readiness_counts' => [], 'exception_buckets' => [], 'exception_bucket_total' => 0];
        $rc = $cs['readiness_counts'] ?? [];
        $eb = $cs['exception_buckets'] ?? [];
    @endphp

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
        <x-backend.panel title="Reviewer QA Metrics" subtitle="Read-only matcher quality and drift monitor.">
            <x-slot:meta>
                <x-backend.badge tone="review">Drift monitor</x-backend.badge>
            </x-slot:meta>

            <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                <x-backend.stat label="Suggestions" :value="$totals['suggestions_generated'] ?? 0" />
                <x-backend.stat label="Confirmed" :value="$totals['confirmed'] ?? 0" tone="success" />
                <x-backend.stat label="Rejected" :value="$totals['rejected'] ?? 0" tone="danger" />
                <x-backend.stat label="Confirm Rate" :value="($totals['confirm_rate'] ?? 0) . '%'" />
                <x-backend.stat label="Reject Rate" :value="($totals['reject_rate'] ?? 0) . '%'" />
                <x-backend.stat label="Stale Blocks" :value="$totals['blocked_actions'] ?? 0" tone="warning" />
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                <div class="backend-panel-subtle">
                    <p class="backend-stat-label mb-1">Reject Reason Breakdown</p>
                    @forelse(array_slice($m['reason_breakdown'] ?? [], 0, 5, true) as $code => $count)
                        <p class="text-gray-300">{{ str_replace('_', ' ', $code) }}: {{ $count }}</p>
                    @empty
                        <p class="text-gray-500">No rejection data yet.</p>
                    @endforelse
                </div>
                <div class="backend-panel-subtle">
                    <p class="backend-stat-label mb-1">Confidence Bands (Reviewed)</p>
                    @foreach(($m['confidence_bands'] ?? []) as $band => $count)
                        <p class="text-gray-300">{{ $band }}: {{ $count }}</p>
                    @endforeach
                </div>
                <div class="backend-panel-subtle">
                    <p class="backend-stat-label mb-1">Drift Indicators</p>
                    <p class="{{ !empty($drift['high_reject_rate']) ? 'text-red-300' : 'text-gray-300' }}">High reject rate: {{ !empty($drift['high_reject_rate']) ? 'yes' : 'no' }}</p>
                    <p class="text-gray-300">Low-confidence confirms: {{ $drift['low_confidence_confirm_rate'] ?? 0 }}%</p>
                    <p class="{{ !empty($drift['reason_spike']) ? 'text-amber-300' : 'text-gray-300' }}">
                        Reason-code spike: {{ !empty($drift['reason_spike']) ? 'yes' : 'no' }}
                        @if(!empty($drift['top_reject_reason']))
                            ({{ str_replace('_', ' ', $drift['top_reject_reason']) }} {{ $drift['top_reject_reason_share'] ?? 0 }}%)
                        @endif
                    </p>
                </div>
            </div>
        </x-backend.panel>

        <x-backend.panel title="Workload Balancing Cues" subtitle="Active case advisory across high-priority readiness states.">
            <x-slot:meta>
                <x-backend.badge>Read-only</x-backend.badge>
            </x-slot:meta>

            <div class="grid grid-cols-2 gap-3">
                <x-backend.stat label="Unassigned P1/P2" :value="$bc['unassigned_p1p2']" tone="warning" />
                <x-backend.stat label="Awaiting Reviewer" :value="$bc['awaiting_reviewer_attention']" tone="ai" />
                <x-backend.stat label="Awaiting Staff Confirm" :value="$bc['awaiting_staff_confirmation']" tone="warning" />
                <x-backend.stat label="Owners With P1/P2" :value="count($bc['p1p2_by_owner'])" />
            </div>

            <div class="backend-panel-subtle text-xs">
                <p class="backend-stat-label mb-1">P1/P2 by Owner</p>
                @forelse(array_slice($bc['p1p2_by_owner'], 0, 8, true) as $owner => $count)
                    <p class="text-gray-300">{{ $owner }}: {{ $count }}</p>
                @empty
                    <p class="text-gray-500">No P1/P2 workload currently detected.</p>
                @endforelse
            </div>
        </x-backend.panel>

        <x-backend.panel title="Document-Intelligence Closeout Summary" subtitle="Read-only branch snapshot across readiness and exception buckets.">
            <x-slot:meta>
                <x-backend.badge tone="ai">Branch snapshot</x-backend.badge>
            </x-slot:meta>

            <div class="grid grid-cols-2 gap-3">
                <x-backend.stat label="Blocked Missing Docs" :value="$rc['blocked_missing_docs'] ?? 0" tone="danger" />
                <x-backend.stat label="Awaiting Staff Confirm" :value="$rc['awaiting_staff_confirmation'] ?? 0" tone="warning" />
                <x-backend.stat label="Ready for Preparer" :value="$rc['ready_for_preparer'] ?? 0" tone="success" />
                <x-backend.stat label="Ready for Reviewer" :value="$rc['ready_for_reviewer'] ?? 0" tone="ai" />
                <x-backend.stat label="Exception Bucket Items" :value="$cs['exception_bucket_total'] ?? 0" tone="warning" class="col-span-2" />
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                @foreach([
                    'repeated_extraction_failures' => 'Repeated Extraction Failures',
                    'repeated_needs_human_review_docs' => 'Repeated Needs-Human-Review Docs',
                    'repeated_suggestion_rejections' => 'Repeated Suggestion Rejections',
                    'repeated_action_blocks' => 'Repeated Stale/Version Blocks',
                ] as $bucketKey => $label)
                    <div class="backend-panel-subtle">
                        <p class="backend-stat-label mb-1">{{ $label }}</p>
                        @forelse(($eb[$bucketKey] ?? []) as $entry)
                            <p class="text-gray-300">
                                <a href="{{ route('staff.cases.show', $entry['case_id']) }}" class="text-blue-400 hover:text-blue-300" wire:navigate>{{ $entry['case_number'] }}</a>
                                · {{ $entry['count'] }}
                            </p>
                        @empty
                            <p class="text-gray-500">No current cases.</p>
                        @endforelse
                    </div>
                @endforeach
            </div>
        </x-backend.panel>
    </div>

    @if(session()->has('queue_message'))
        <div class="backend-panel-subtle border-emerald-700/50 bg-emerald-900/20 text-sm text-emerald-300">
            {{ session('queue_message') }}
        </div>
    @endif

    @if($filter !== 'match_review')
        <div class="backend-panel-subtle">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-sm text-white">Bulk queue triage</p>
                    <p class="text-xs text-gray-500">{{ count($selectedCaseIds) }} case(s) selected for staffing shortcuts.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button wire:click="selectVisibleCases(@js($cases->pluck('id')->values()->all()))" class="backend-button-ghost px-3 py-2 text-xs">
                        Select Visible
                    </button>
                    <button wire:click="clearCaseSelection" class="backend-button-ghost px-3 py-2 text-xs">
                        Clear
                    </button>
                    <select wire:model.live="bulkPreparerId" class="backend-select w-52 text-xs">
                        <option value="">Bulk preparer...</option>
                        @foreach($preparers as $user)
                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endforeach
                    </select>
                    <button wire:click="bulkAssignSelectedCases('preparer')" class="backend-button-secondary px-3 py-2 text-xs">
                        Assign Preparer
                    </button>
                    <select wire:model.live="bulkReviewerId" class="backend-select w-52 text-xs">
                        <option value="">Bulk reviewer...</option>
                        @foreach($reviewers as $user)
                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endforeach
                    </select>
                    <button wire:click="bulkAssignSelectedCases('reviewer')" class="backend-button-secondary px-3 py-2 text-xs">
                        Assign Reviewer
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if($filter === 'match_review')
        <div class="backend-panel-subtle text-xs text-gray-400">
            Reject requires a reason code. Confirm may include optional reason code and note.
        </div>
    @endif

    @if($filter === 'match_review')
        <div class="backend-table-shell">
            <table class="backend-table">
                <thead>
                    <tr>
                        <th>Case</th>
                        <th>Checklist Item</th>
                        <th>Suggested Document</th>
                        <th>Suggestion</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($matchQueue as $row)
                        <tr class="backend-table-row-hover">
                            <td>
                                <p class="font-mono text-xs text-blue-400">{{ $row['case_number'] }}</p>
                                <p class="text-xs text-gray-300">{{ $row['client_name'] }}</p>
                                @php
                                    $rqColors = [
                                        'ready_for_preparer' => 'backend-badge backend-badge-success',
                                        'awaiting_staff_confirmation' => 'backend-badge backend-badge-warning',
                                        'ready_for_reviewer' => 'backend-badge backend-badge-ai',
                                        'needs_human_review' => 'backend-badge backend-badge-warning',
                                        'blocked_missing_docs' => 'backend-badge backend-badge-danger',
                                    ];
                                @endphp
                                <p class="mt-1">
                                    <span class="{{ $rqColors[$row['case_readiness_state'] ?? 'blocked_missing_docs'] ?? 'backend-badge backend-badge-neutral' }}">
                                        {{ str_replace('_', ' ', $row['case_readiness_state'] ?? 'blocked_missing_docs') }}
                                    </span>
                                </p>
                                @if(!empty($row['case_readiness_entered_at']))
                                    <p class="text-[10px] text-gray-500 mt-1">
                                        In readiness state: {{ \Illuminate\Support\Carbon::parse($row['case_readiness_entered_at'])->diffForHumans() }}
                                    </p>
                                @endif
                                <p class="text-[10px] mt-1 {{ ($row['suggestions_state'] ?? 'stale') === 'fresh' ? 'text-emerald-400' : 'text-amber-400' }}">
                                    Suggestions: {{ $row['suggestions_state'] ?? 'stale' }}
                                    @if(!empty($row['last_generated_at']))
                                        · {{ \Illuminate\Support\Carbon::parse($row['last_generated_at'])->diffForHumans() }}
                                    @endif
                                </p>
                                @if(($row['suggestions_state'] ?? 'stale') !== 'fresh')
                                    <button wire:click="refreshCaseSuggestions({{ $row['case_id'] }})" class="backend-button-secondary mt-2 px-2.5 py-1 text-[11px]">
                                        Refresh Case Suggestions
                                    </button>
                                    @if(!empty($row['last_trigger_reason']))
                                        <p class="text-[10px] text-gray-500 mt-1">Trigger: {{ str_replace('_', ' ', $row['last_trigger_reason']) }}</p>
                                    @endif
                                @endif
                                <a href="{{ route('staff.cases.show', $row['case_id']) }}" class="mt-2 inline-flex text-xs text-blue-400 hover:text-blue-300" wire:navigate>Open Case</a>
                            </td>
                            <td class="text-gray-200">
                                <p class="text-sm">{{ $row['checklist_label'] }}</p>
                            </td>
                            <td>
                                <p class="text-sm text-white">{{ $row['document_name'] }}</p>
                                <p class="text-xs text-gray-500">{{ $row['document_classification'] ?: 'unclassified' }}</p>
                            </td>
                            <td>
                                <span class="{{ $row['state'] === 'likely_satisfied' ? 'backend-badge backend-badge-success' : 'backend-badge backend-badge-warning' }}">
                                    {{ str_replace('_', ' ', $row['state']) }} · {{ $row['confidence'] ?? 0 }}%
                                </span>
                                @if(!empty($row['reasons']))
                                    <p class="text-xs text-gray-500 mt-1">{{ implode(' · ', $row['reasons']) }}</p>
                                @endif
                                <div class="mt-2 space-y-2">
                                    <select wire:model.defer="decisionReasonCodes.{{ $row['row_key'] }}" class="backend-select text-xs">
                                        <option value="">Select reason code (required for reject)</option>
                                        @foreach($reviewReasonCodes as $code => $label)
                                            <option value="{{ $code }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <input wire:model.defer="decisionNotes.{{ $row['row_key'] }}" type="text" placeholder="Optional note for confirm/reject"
                                        class="backend-input text-xs px-2.5 py-2" />
                                </div>
                            </td>
                            <td>
                                <div class="flex items-center gap-2">
                                    <button wire:click="confirmSuggestedMatch({{ $row['case_id'] }}, {{ $row['checklist_item_id'] }}, {{ $row['document_id'] }}, '{{ $row['suggestion_version'] }}', '{{ $row['row_key'] }}')" class="backend-button-primary px-3 py-2 text-xs">
                                        Confirm
                                    </button>
                                    <button wire:click="rejectSuggestedMatch({{ $row['case_id'] }}, {{ $row['checklist_item_id'] }}, {{ $row['document_id'] }}, '{{ $row['suggestion_version'] }}', '{{ $row['row_key'] }}')" class="backend-button-danger px-3 py-2 text-xs">
                                        Reject
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-6">
                                <x-backend.empty-state title="No pending match suggestions to review." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @else
        <div class="backend-table-shell">
            <table class="backend-table">
                <thead>
                    <tr>
                        <th class="w-10">
                            <span class="sr-only">Select</span>
                        </th>
                        <th>Case #</th>
                        <th>Client</th>
                        <th>Service</th>
                        <th>Status</th>
                        <th>Preparer</th>
                        <th>Progress</th>
                        <th>Readiness</th>
                        <th>Updated</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($cases as $case)
                        @php
                            $rd = $readinessByCase[$case->id] ?? ['state' => 'blocked_missing_docs', 'reasons' => []];
                            $rp = match($rd['state']) {
                                'ready_for_preparer' => 1,
                                'awaiting_staff_confirmation' => 2,
                                'ready_for_reviewer' => 3,
                                'needs_human_review' => 4,
                                'blocked_missing_docs' => 5,
                                default => 6
                            };
                            $rowTone = $prioritizeActionable
                                ? ($rp <= 2 ? 'bg-emerald-900/10' : ($rp >= 5 ? 'bg-gray-900/30' : ''))
                                : '';
                        @endphp
                        <tr class="backend-table-row-hover cursor-pointer {{ $rowTone }}" wire:click="$dispatch('navigate', {url: '{{ route('staff.cases.show', $case) }}'})">
                            <td x-on:click.stop>
                                <input type="checkbox" wire:model.live="selectedCaseIds" value="{{ $case->id }}" class="backend-checkbox">
                            </td>
                            <td class="font-mono text-xs text-blue-400">{{ $case->case_number }}</td>
                            <td class="text-white">{{ $case->client->name ?? 'Unassigned' }}</td>
                            <td class="text-gray-300">{{ $case->serviceType->name ?? '—' }}</td>
                            <td>
                                @php
                                    $sc = [
                                        'intake' => 'text-gray-400', 'documents_pending' => 'text-amber-400',
                                        'organizing' => 'text-blue-400', 'in_preparation' => 'text-indigo-400',
                                        'in_review' => 'text-purple-400', 'client_review' => 'text-cyan-400',
                                        'approved' => 'text-green-400', 'filed' => 'text-emerald-400',
                                        'completed' => 'text-green-300',
                                    ];
                                @endphp
                                <span class="text-xs font-medium {{ $sc[$case->status] ?? 'text-gray-400' }}">{{ str_replace('_', ' ', ucfirst($case->status)) }}</span>
                            </td>
                            <td class="text-gray-400 text-xs">{{ $case->assignedPreparer->name ?? '—' }}</td>
                            <td>
                                <div class="w-20 bg-gray-700 rounded-full h-1.5">
                                    <div class="bg-blue-500 h-1.5 rounded-full" style="width: {{ $case->completion_percentage }}%"></div>
                                </div>
                            </td>
                            <td>
                                @php
                                    $readinessClasses = [
                                        'blocked_missing_docs' => 'backend-badge backend-badge-danger',
                                        'awaiting_staff_confirmation' => 'backend-badge backend-badge-warning',
                                        'needs_human_review' => 'backend-badge backend-badge-warning',
                                        'ready_for_preparer' => 'backend-badge backend-badge-success',
                                        'ready_for_reviewer' => 'backend-badge backend-badge-ai',
                                    ];
                                @endphp
                                <div class="flex items-center gap-1 flex-wrap">
                                    <span class="{{ $readinessClasses[$rd['state']] ?? 'backend-badge backend-badge-neutral' }}">
                                        {{ str_replace('_', ' ', $rd['state']) }}
                                    </span>
                                    @if($prioritizeActionable)
                                        <span class="backend-badge backend-badge-neutral">P{{ $rp }}</span>
                                    @endif
                                </div>
                                @if(!empty($rd['entered_at']))
                                    <p class="text-[10px] text-gray-500 mt-1">
                                        In state: {{ \Illuminate\Support\Carbon::parse($rd['entered_at'])->diffForHumans() }}
                                    </p>
                                @endif
                            </td>
                            <td class="text-gray-500 text-xs">{{ $case->updated_at->diffForHumans() }}</td>
                            <td class="w-64" x-data="{ preparerId: @js($case->assigned_preparer_id), reviewerId: @js($case->assigned_reviewer_id) }" x-on:click.stop>
                                <div class="space-y-2">
                                    <div class="grid grid-cols-1 gap-2">
                                        <select x-model="preparerId" class="backend-select text-xs">
                                            <option value="">Preparer...</option>
                                            @foreach($preparers as $user)
                                                <option value="{{ $user->id }}">{{ $user->name }}</option>
                                            @endforeach
                                        </select>
                                        <div class="flex flex-wrap items-center gap-1">
                                            <button type="button" class="backend-button-secondary px-2.5 py-1.5 text-[11px]" x-on:click.stop.prevent="$wire.assignCaseRole({{ $case->id }}, 'preparer', preparerId || null)">
                                                Save
                                            </button>
                                            @if($canSelfAssignPreparer)
                                                <button type="button" class="backend-button-ghost px-2.5 py-1.5 text-[11px]" wire:click.stop="assignCaseRoleToMe({{ $case->id }}, 'preparer')">
                                                    Me
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 gap-2">
                                        <select x-model="reviewerId" class="backend-select text-xs">
                                            <option value="">Reviewer...</option>
                                            @foreach($reviewers as $user)
                                                <option value="{{ $user->id }}">{{ $user->name }}</option>
                                            @endforeach
                                        </select>
                                        <div class="flex flex-wrap items-center gap-1">
                                            <button type="button" class="backend-button-secondary px-2.5 py-1.5 text-[11px]" x-on:click.stop.prevent="$wire.assignCaseRole({{ $case->id }}, 'reviewer', reviewerId || null)">
                                                Save
                                            </button>
                                            @if($canSelfAssignReviewer)
                                                <button type="button" class="backend-button-ghost px-2.5 py-1.5 text-[11px]" wire:click.stop="assignCaseRoleToMe({{ $case->id }}, 'reviewer')">
                                                    Me
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-4 py-6">
                                <x-backend.empty-state title="No cases found." copy="Adjust the search term or workbench filter to widen results." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $cases->links() }}</div>
    @endif
</div>
