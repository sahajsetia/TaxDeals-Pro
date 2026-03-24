<div class="backend-page">
    <div class="backend-page-header">
        <div>
            <p class="backend-page-kicker">Monthly Ops Workbench</p>
            <h1 class="backend-page-title">Bookkeeping Command Center</h1>
            <p class="backend-page-subtitle">Monthly bookkeeping visibility across owner assignment, work stage, due signals, and trusted blockers.</p>
        </div>
        <div class="backend-toolbar">
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search by case #, client, or owner..."
                class="backend-input w-72" />
        </div>
    </div>

    <div class="flex items-center justify-between gap-3 flex-wrap">
        <div class="backend-tabs">
            @foreach([
                'active' => 'Active',
                'upload_review' => 'Upload Review Queue',
                'blocked' => 'Blocked',
                'waiting_for_docs' => 'Waiting for Docs',
                'in_progress' => 'In Progress',
                'review' => 'Review',
                'ready_to_close' => 'Ready to Close',
                'closed' => 'Closed',
                'all' => 'All',
            ] as $key => $label)
                <button wire:click="$set('filter', '{{ $key }}')"
                    class="{{ $filter === $key ? 'backend-tab backend-tab-active' : 'backend-tab' }}">
                    {{ $label }}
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
                Prioritize Overdue / Blocked Work
            </label>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
        <x-backend.stat label="Active Items" :value="$summary['active'] ?? 0" />
        <x-backend.stat label="Current Period" :value="$summary['current_period'] ?? now()->format('F Y')" />
        <x-backend.stat label="Overdue" :value="$summary['overdue'] ?? 0" tone="danger" />
        <x-backend.stat label="Waiting for Docs" :value="$summary['waiting_for_docs'] ?? 0" tone="warning" />
        <x-backend.stat label="Blocked" :value="$summary['blocked'] ?? 0" tone="danger" />
        <x-backend.stat label="Ready to Close" :value="$summary['ready_to_close'] ?? 0" tone="success" />
        <x-backend.stat label="Owner Unconfirmed" :value="$summary['owner_unconfirmed'] ?? 0" tone="warning" />
        <x-backend.stat label="Missing Input Cases" :value="$summary['missing_input_cases'] ?? 0" tone="warning" />
        <x-backend.stat label="Open Requests" :value="$summary['open_requests'] ?? 0" tone="info" />
        <x-backend.stat label="Pending Upload Review" :value="$summary['pending_upload_reviews'] ?? 0" tone="ai" />
        <x-backend.stat label="Confirmed Uploads" :value="$summary['confirmed_upload_reviews'] ?? 0" tone="success" />
        <x-backend.stat label="Rejected Uploads" :value="$summary['rejected_upload_reviews'] ?? 0" tone="danger" />
        <x-backend.stat label="Close Ready" :value="$summary['close_ready_months'] ?? 0" tone="success" />
        <x-backend.stat label="Nearly Ready" :value="$summary['nearly_ready_months'] ?? 0" tone="info" />
        <x-backend.stat label="Close Blocked" :value="$summary['blocked_close_months'] ?? 0" tone="warning" />
        <x-backend.stat label="Months Closed" :value="$summary['closed_months'] ?? 0" tone="success" />
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
        <x-backend.panel title="Operational Snapshot" subtitle="First-pass monthly bookkeeping visibility built from existing case, checklist, document, and task signals.">
            <x-slot:meta>
                <x-backend.badge tone="info">Advisory only</x-backend.badge>
            </x-slot:meta>

            <div class="grid grid-cols-2 gap-3">
                <x-backend.stat label="Bookkeeping Cases" :value="$summary['total'] ?? 0" />
                <x-backend.stat label="Unassigned" :value="$summary['unassigned'] ?? 0" tone="warning" />
                <x-backend.stat label="In Review" :value="$summary['in_review'] ?? 0" tone="ai" />
                <x-backend.stat label="Ready to Close" :value="$summary['ready_to_close'] ?? 0" tone="success" />
                <x-backend.stat label="Owner Unconfirmed" :value="$summary['owner_unconfirmed'] ?? 0" tone="warning" class="col-span-2" />
            </div>
        </x-backend.panel>

        <x-backend.panel title="Status Model" subtitle="Minimal monthly workflow state for bookkeeping work items.">
            <div class="flex flex-wrap gap-2">
                @foreach([
                    'not_started' => 'neutral',
                    'waiting_for_docs' => 'warning',
                    'in_progress' => 'info',
                    'review' => 'ai',
                    'ready_to_close' => 'success',
                    'closed' => 'success',
                    'blocked' => 'danger',
                ] as $status => $tone)
                    <x-backend.badge :tone="$tone">{{ str_replace('_', ' ', $status) }}</x-backend.badge>
                @endforeach
            </div>
            <div class="backend-panel-subtle text-xs text-gray-400 mt-4">
                Current state is computed from trusted existing signals first. No close progression is automated here.
            </div>
        </x-backend.panel>

        <x-backend.panel title="What This Screen Tracks" subtitle="Low-risk monthly command-center foundation.">
            <div class="space-y-2 text-sm text-gray-300">
                <p>Service period visibility by bookkeeping case.</p>
                <p>Assigned owner/bookkeeper and current work state.</p>
                <p>Due and overdue signals from bookkeeping metadata, task due dates, or existing case deadlines.</p>
                <p>Blockers from missing checklist items, missing-item records, and document extraction review issues.</p>
            </div>
        </x-backend.panel>

        <x-backend.panel title="Missing Input Queue" subtitle="Cases still missing monthly bookkeeping inputs for the active period.">
            <x-slot:meta>
                <x-backend.badge tone="warning">Human follow-through</x-backend.badge>
            </x-slot:meta>

            <div class="space-y-2">
                @php
                    $missingInputRows = collect($items->items())
                        ->filter(fn ($row) => ($row['workbench']['monthly_checklist']['missing_required'] ?? 0) > 0)
                        ->take(6);
                @endphp
                @forelse($missingInputRows as $row)
                    <x-backend.queue-row :href="route('staff.cases.show', $row['case'])" wire:navigate>
                        <x-slot:eyebrow>
                            <span class="font-mono text-[11px] text-gray-500">{{ $row['case']->case_number }}</span>
                        </x-slot:eyebrow>
                        <x-slot:badges>
                            <x-backend.badge tone="warning">{{ $row['workbench']['monthly_checklist']['missing_required'] }} missing</x-backend.badge>
                        </x-slot:badges>
                        <x-slot:title>
                            {{ $row['case']->client->name ?? 'Unassigned Client' }}
                        </x-slot:title>
                        <x-slot:meta>
                            {{ $row['workbench']['service_period']['label'] ?? 'Current month' }}
                        </x-slot:meta>
                        <x-slot:detail>
                            @if(($row['workbench']['monthly_checklist']['initialized'] ?? false) === false)
                                Monthly checklist not synced yet
                            @else
                                {{ ($row['workbench']['monthly_checklist']['completed_required'] ?? 0) }}/{{ ($row['workbench']['monthly_checklist']['required_total'] ?? 0) }} required inputs received
                                @if(($row['workbench']['request_loop']['requested_count'] ?? 0) > 0)
                                    · {{ $row['workbench']['request_loop']['requested_count'] }} open request(s)
                                @endif
                            @endif
                        </x-slot:detail>
                    </x-backend.queue-row>
                @empty
                    <x-backend.empty-state title="No missing-input cases in this view." copy="Cases missing required monthly inputs will appear here for follow-up." />
                @endforelse
            </div>
        </x-backend.panel>

        <x-backend.panel title="Review QA Metrics" subtitle="Read-only visibility into bookkeeping upload review quality.">
            <x-slot:meta>
                <x-backend.badge tone="ai">QA only</x-backend.badge>
            </x-slot:meta>

            <div class="grid grid-cols-2 gap-3">
                <x-backend.stat label="Pending" :value="$reviewMetrics['pending_count'] ?? 0" tone="ai" />
                <x-backend.stat label="Oldest Pending" :value="is_numeric($reviewMetrics['oldest_pending_days'] ?? null) ? (($reviewMetrics['oldest_pending_days'] ?? 0) . 'd') : '0d'" tone="warning" />
                <x-backend.stat label="Confirm Rate" :value="is_numeric($reviewMetrics['confirm_rate'] ?? null) ? (($reviewMetrics['confirm_rate'] ?? 0) . '%') : '—'" tone="success" />
                <x-backend.stat label="Reject Rate" :value="is_numeric($reviewMetrics['reject_rate'] ?? null) ? (($reviewMetrics['reject_rate'] ?? 0) . '%') : '—'" tone="danger" />
                <x-backend.stat label=">3d Pending" :value="$reviewMetrics['pending_over_3_days'] ?? 0" tone="warning" />
                <x-backend.stat label=">7d Pending" :value="$reviewMetrics['pending_over_7_days'] ?? 0" tone="danger" />
            </div>
        </x-backend.panel>

        <x-backend.panel title="Exception Trends" subtitle="Common reject reasons and recurring friction patterns.">
            <div class="space-y-3">
                <div>
                    <p class="text-[11px] uppercase tracking-wide text-gray-500 mb-2">Common reject reasons</p>
                    <div class="space-y-1.5">
                        @forelse(($reviewMetrics['reject_reason_breakdown'] ?? []) as $reason)
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-300">{{ $reason['label'] }}</span>
                                <x-backend.badge tone="danger">{{ $reason['count'] }}</x-backend.badge>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">No bookkeeping upload rejections logged yet.</p>
                        @endforelse
                    </div>
                </div>

                <div class="border-t border-gray-700/60 pt-3">
                    <p class="text-[11px] uppercase tracking-wide text-gray-500 mb-2">Repeated rejection clusters</p>
                    <div class="space-y-2">
                        @forelse(($reviewMetrics['repeated_rejection_clusters'] ?? []) as $cluster)
                            <div class="backend-panel-subtle">
                                <p class="text-sm text-white">{{ $cluster['input_label'] }}</p>
                                <p class="mt-1 text-[11px] text-gray-400">
                                    {{ $cluster['reason_label'] }} · {{ $cluster['count'] }} rejection(s)
                                    @if(!empty($cluster['latest_at']))
                                        · last {{ \Illuminate\Support\Carbon::parse($cluster['latest_at'])->diffForHumans() }}
                                    @endif
                                </p>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">No repeated rejection clusters yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </x-backend.panel>

        <x-backend.panel title="Monthly Close Readiness" subtitle="Read-only bookkeeping month close gate based on trusted operational signals.">
            <div class="space-y-2 text-sm text-gray-300">
                <p>Ready to close months: <span class="text-white">{{ $summary['close_ready_months'] ?? 0 }}</span></p>
                <p>Nearly ready months: <span class="text-white">{{ $summary['nearly_ready_months'] ?? 0 }}</span></p>
                <p>Blocked close months: <span class="text-white">{{ $summary['blocked_close_months'] ?? 0 }}</span></p>
                <p>Closed months: <span class="text-white">{{ $summary['closed_months'] ?? 0 }}</span></p>
            </div>
            <div class="backend-panel-subtle text-xs text-gray-400 mt-4">
                Close readiness is advisory only. It does not close the month or change bookkeeping workflow state.
            </div>
        </x-backend.panel>
    </div>

    @if(session()->has('bookkeeping_queue_message'))
        <div class="backend-panel-subtle border-emerald-700/50 bg-emerald-900/20 text-sm text-emerald-300">
            {{ session('bookkeeping_queue_message') }}
        </div>
    @endif

    @if($filter !== 'upload_review')
        @php
            $visibleBookkeepingCaseIds = collect($items->items())
                ->map(fn ($row) => $row['case']->id)
                ->values()
                ->all();
        @endphp

        <div class="backend-panel-subtle">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-sm text-white">Bulk queue triage</p>
                    <p class="text-xs text-gray-500">{{ count($selectedCaseIds) }} bookkeeping case(s) selected for staffing shortcuts.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button wire:click="selectVisibleCases(@js($visibleBookkeepingCaseIds))" class="backend-button-ghost px-3 py-2 text-xs">
                        Select Visible
                    </button>
                    <button wire:click="clearCaseSelection" class="backend-button-ghost px-3 py-2 text-xs">
                        Clear
                    </button>
                    <select wire:model.live="bulkBookkeeperId" class="backend-select w-56 text-xs">
                        <option value="">Bulk bookkeeper...</option>
                        @foreach($bookkeepers as $user)
                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endforeach
                    </select>
                    <button wire:click="bulkAssignBookkeeper" class="backend-button-secondary px-3 py-2 text-xs">
                        Assign Bookkeeper
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if($filter === 'upload_review')
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
            <x-backend.panel title="Oldest Pending Review Items" subtitle="Oldest uploaded bookkeeping items still waiting on staff review.">
                <div class="space-y-2">
                    @forelse(($reviewMetrics['oldest_pending'] ?? []) as $row)
                        <x-backend.queue-row :href="route('staff.cases.show', $row['case_id'])" wire:navigate>
                            <x-slot:eyebrow>
                                <span class="font-mono text-[11px] text-gray-500">{{ $row['case_number'] }}</span>
                            </x-slot:eyebrow>
                            <x-slot:badges>
                                <x-backend.badge :tone="($row['pending_age_days'] ?? 0) >= 7 ? 'danger' : (($row['pending_age_days'] ?? 0) >= 3 ? 'warning' : 'ai')">
                                    {{ $row['pending_age_days'] ?? 0 }}d pending
                                </x-backend.badge>
                            </x-slot:badges>
                            <x-slot:title>{{ $row['checklist_item_label'] }}</x-slot:title>
                            <x-slot:meta>{{ $row['client_name'] }} · {{ $row['period_label'] }}</x-slot:meta>
                            <x-slot:detail>{{ $row['document_name'] }}</x-slot:detail>
                        </x-backend.queue-row>
                    @empty
                        <x-backend.empty-state title="No pending upload-review items." copy="Pending review uploads will appear here once clients submit bookkeeping inputs for review." />
                    @endforelse
                </div>
            </x-backend.panel>

            <x-backend.panel title="Review Friction Signals" subtitle="Compact view of aging and rejection pressure in the upload-review loop.">
                <div class="space-y-2 text-sm">
                    <p class="text-gray-300">
                        Pending review items: <span class="text-white">{{ $reviewMetrics['pending_count'] ?? 0 }}</span>
                    </p>
                    <p class="text-gray-300">
                        Oldest pending age: <span class="text-white">{{ ($reviewMetrics['oldest_pending_days'] ?? 0) }} day(s)</span>
                    </p>
                    <p class="text-gray-300">
                        Pending over 3 days: <span class="text-white">{{ $reviewMetrics['pending_over_3_days'] ?? 0 }}</span>
                    </p>
                    <p class="text-gray-300">
                        Pending over 7 days: <span class="text-white">{{ $reviewMetrics['pending_over_7_days'] ?? 0 }}</span>
                    </p>
                    @if(!empty(($reviewMetrics['reject_reason_breakdown'] ?? [])[0]))
                        <p class="text-gray-300">
                            Most common reject reason: <span class="text-white">{{ ($reviewMetrics['reject_reason_breakdown'][0]['label'] ?? '—') }}</span>
                        </p>
                    @endif
                </div>
            </x-backend.panel>
        </div>

        <div class="backend-table-shell">
            <table class="backend-table">
                <thead>
                    <tr>
                        <th>Case</th>
                        <th>Period</th>
                        <th>Request Item</th>
                        <th>Uploaded File</th>
                        <th>Request Context</th>
                        <th>Review</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reviewQueue as $row)
                        <tr class="backend-table-row-hover">
                            <td>
                                <p class="font-mono text-xs text-blue-400">{{ $row['case_number'] }}</p>
                                <p class="text-xs text-gray-300">{{ $row['client_name'] }}</p>
                                <a href="{{ route('staff.cases.show', $row['case_id']) }}" class="mt-1 inline-flex text-xs text-blue-400 hover:text-blue-300" wire:navigate>Open Case</a>
                            </td>
                            <td>
                                <p class="text-sm text-gray-200">{{ $row['period_label'] }}</p>
                            </td>
                            <td>
                                <p class="text-sm text-white">{{ $row['checklist_item_label'] }}</p>
                                <p class="text-xs text-gray-500 mt-1">{{ str_replace('_', ' ', $row['request_status']) }}</p>
                            </td>
                            <td>
                                <p class="text-sm text-white">{{ $row['document_name'] }}</p>
                                @if(!empty($row['document_uploaded_at']))
                                    <p class="text-xs text-gray-500 mt-1">{{ \Illuminate\Support\Carbon::parse($row['document_uploaded_at'])->diffForHumans() }}</p>
                                @endif
                                <p class="text-[11px] mt-1 {{ ($row['pending_age_days'] ?? 0) >= 7 ? 'text-red-400' : (($row['pending_age_days'] ?? 0) >= 3 ? 'text-amber-400' : 'text-cyan-400') }}">
                                    {{ $row['pending_age_days'] ?? 0 }} day(s) pending review
                                </p>
                            </td>
                            <td>
                                <p class="text-xs text-gray-300">
                                    @if(!empty($row['requested_at']))
                                        Requested {{ \Illuminate\Support\Carbon::parse($row['requested_at'])->diffForHumans() }}
                                    @else
                                        Request timing not logged
                                    @endif
                                </p>
                                <p class="text-xs text-gray-500 mt-1">
                                    Chase count: {{ $row['reminder_count'] ?? 0 }}
                                    @if(!empty($row['last_reminded_at']))
                                        · last {{ \Illuminate\Support\Carbon::parse($row['last_reminded_at'])->diffForHumans() }}
                                    @endif
                                </p>
                                @if(!empty($row['last_note']))
                                    <p class="text-xs text-gray-500 mt-1">{{ $row['last_note'] }}</p>
                                @endif
                            </td>
                            <td>
                                <div class="space-y-2">
                                    <select wire:model.defer="reviewReasonCodes.{{ $row['row_key'] }}" class="backend-select text-xs">
                                        <option value="">Reason code (required for reject)</option>
                                        @foreach($reviewReasonOptions as $code => $label)
                                            <option value="{{ $code }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <p class="text-[10px] text-gray-500">
                                        Reject requires a structured reason code. Confirm may include an optional note.
                                    </p>
                                    <input wire:model.defer="reviewNotes.{{ $row['row_key'] }}" type="text" placeholder="Optional review note"
                                        class="backend-input text-xs px-2.5 py-2" />
                                    <div class="flex items-center gap-2">
                                        <button wire:click="confirmLinkedUpload({{ $row['case_id'] }}, {{ $row['checklist_item_id'] }}, {{ $row['document_id'] }}, '{{ $row['row_key'] }}')" class="backend-button-primary px-3 py-2 text-xs">
                                            Confirm
                                        </button>
                                        <button wire:click="rejectLinkedUpload({{ $row['case_id'] }}, {{ $row['checklist_item_id'] }}, {{ $row['document_id'] }}, '{{ $row['row_key'] }}')" class="backend-button-danger px-3 py-2 text-xs">
                                            Reject
                                        </button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6">
                                <x-backend.empty-state title="No bookkeeping uploads are awaiting review." copy="Request-linked portal uploads will appear here until staff confirms or rejects them." />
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
                        <th>Case</th>
                        <th>Client</th>
                        <th>Service Period</th>
                        <th>Owner</th>
                        <th>Work State</th>
                        <th>Due</th>
                        <th>Blockers</th>
                        <th>Updated</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $row)
                        @php
                            $case = $row['case'];
                            $workbench = $row['workbench'];
                            $rowTone = $prioritizeActionable && in_array($workbench['status'], ['blocked', 'waiting_for_docs'], true)
                                ? 'bg-amber-950/10'
                                : ($prioritizeActionable && $workbench['status'] === 'ready_to_close' ? 'bg-emerald-950/10' : '');
                        @endphp
                        <tr class="backend-table-row-hover cursor-pointer {{ $rowTone }}" wire:click="$dispatch('navigate', {url: '{{ route('staff.cases.show', $case) }}'})">
                            <td x-on:click.stop>
                                <input type="checkbox" wire:model.live="selectedCaseIds" value="{{ $case->id }}" class="backend-checkbox">
                            </td>
                            <td>
                                <p class="font-mono text-xs text-blue-400">{{ $case->case_number }}</p>
                                <p class="text-xs text-gray-500 mt-1">{{ $case->serviceType->name ?? 'Bookkeeping' }}</p>
                            </td>
                            <td>
                                <p class="text-white">{{ $case->client->name ?? 'Unassigned Client' }}</p>
                                <p class="text-xs text-gray-500 mt-1">{{ $case->client->email ?? 'No email on file' }}</p>
                            </td>
                            <td>
                                <p class="text-sm text-gray-200">{{ $workbench['service_period']['label'] ?? 'Current month' }}</p>
                                <p class="text-xs text-gray-500 mt-1">
                                    @if(!empty($workbench['period_start']) && !empty($workbench['period_end']))
                                        {{ \Illuminate\Support\Carbon::parse($workbench['period_start'])->format('M j') }} - {{ \Illuminate\Support\Carbon::parse($workbench['period_end'])->format('M j') }}
                                    @else
                                        Monthly bookkeeping cycle
                                    @endif
                                </p>
                            </td>
                            <td>
                                <p class="text-sm text-gray-200">{{ $workbench['owner_name'] }}</p>
                                <p class="text-xs text-gray-500 mt-1">{{ $workbench['owner_role'] }}</p>
                                <p class="text-xs mt-1 {{ $workbench['owner_confirmed'] ? 'text-emerald-400' : 'text-amber-400' }}">
                                    {{ $workbench['owner_confirmed'] ? 'Owner confirmed' : 'Owner unconfirmed' }}
                                </p>
                                @if(!empty($workbench['owner_confirmation']['confirmed_at']))
                                    <p class="text-[11px] text-gray-500 mt-1">
                                        {{ \Illuminate\Support\Carbon::parse($workbench['owner_confirmation']['confirmed_at'])->diffForHumans() }}
                                        @if(!empty($workbench['owner_confirmation']['confirmed_by_name']))
                                            · {{ $workbench['owner_confirmation']['confirmed_by_name'] }}
                                        @endif
                                    </p>
                                @endif
                            </td>
                            <td>
                                <x-backend.badge :tone="$workbench['status_tone']">{{ $workbench['status_label'] }}</x-backend.badge>
                                <div class="mt-2">
                                    <x-backend.badge :tone="$workbench['close_readiness']['tone'] ?? 'neutral'">
                                        Close: {{ str_replace('_', ' ', $workbench['close_readiness']['state'] ?? 'unknown') }}
                                    </x-backend.badge>
                                </div>
                                <p class="text-xs text-gray-500 mt-2">Progress {{ $workbench['progress'] }}%</p>
                                @if(!empty($workbench['latest_activity']['label']))
                                    <p class="text-xs text-gray-400 mt-1">
                                        Latest: {{ $workbench['latest_activity']['label'] }}
                                        @if(!empty($workbench['latest_activity']['at']))
                                            · {{ \Illuminate\Support\Carbon::parse($workbench['latest_activity']['at'])->diffForHumans() }}
                                        @endif
                                    </p>
                                @endif
                            </td>
                            <td>
                                @if($workbench['due_label'])
                                    <p class="text-sm {{ $workbench['overdue'] ? 'text-red-300' : 'text-gray-200' }}">{{ $workbench['due_label'] }}</p>
                                    <p class="text-xs mt-1 {{ $workbench['overdue'] ? 'text-red-400' : 'text-gray-500' }}">{{ str_replace('_', ' ', $workbench['due_state']) }}</p>
                                @else
                                    <p class="text-sm text-gray-500">No due date set</p>
                                    <p class="text-xs text-gray-600 mt-1">Add in bookkeeping metadata or tasks later</p>
                                @endif
                            </td>
                            <td>
                                @if($workbench['blocker_count'] > 0)
                                    <p class="text-sm text-amber-300">{{ $workbench['blocker_count'] }} blocker(s)</p>
                                    <p class="text-xs text-gray-500 mt-1">{{ implode(' · ', array_slice($workbench['blockers'], 0, 2)) }}</p>
                                @else
                                    <p class="text-sm text-emerald-300">No blockers detected</p>
                                    <p class="text-xs text-gray-500 mt-1">Checklist, docs, and extraction signals look clear</p>
                                @endif
                                @if(($workbench['monthly_checklist']['missing_required'] ?? 0) > 0)
                                    <p class="text-xs text-amber-400 mt-2">
                                        {{ $workbench['monthly_checklist']['missing_required'] }} required monthly input(s) missing
                                    </p>
                                @endif
                                @if(($workbench['request_loop']['requested_count'] ?? 0) > 0)
                                    <p class="text-xs text-cyan-400 mt-1">
                                        {{ $workbench['request_loop']['requested_count'] }} open request(s)
                                        @if(($workbench['request_loop']['chased_count'] ?? 0) > 0)
                                            · {{ $workbench['request_loop']['chased_count'] }} chased
                                        @endif
                                    </p>
                                @endif
                                @if(!empty($workbench['close_readiness']['reasons'][0]))
                                    <p class="text-xs text-gray-500 mt-2">
                                        {{ $workbench['close_readiness']['reasons'][0] }}
                                    </p>
                                @endif
                            </td>
                            <td class="text-xs text-gray-400">{{ $workbench['updated_label'] }}</td>
                            <td class="w-64" x-data="{ bookkeeperId: @js($case->assigned_preparer_id) }" x-on:click.stop>
                                <div class="space-y-2">
                                    <select x-model="bookkeeperId" class="backend-select text-xs">
                                        <option value="">Bookkeeper...</option>
                                        @foreach($bookkeepers as $user)
                                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                                        @endforeach
                                    </select>
                                    <div class="flex flex-wrap items-center gap-1">
                                        <button type="button" class="backend-button-secondary px-2.5 py-1.5 text-[11px]" x-on:click.stop.prevent="$wire.assignBookkeeper({{ $case->id }}, bookkeeperId || null)">
                                            Save
                                        </button>
                                        @if($canSelfAssignBookkeeper)
                                            <button type="button" class="backend-button-ghost px-2.5 py-1.5 text-[11px]" wire:click.stop="assignBookkeeperToMe({{ $case->id }})">
                                                Me
                                            </button>
                                        @endif
                                    </div>
                                    <div class="flex flex-wrap items-center gap-1">
                                        @if($workbench['owner_confirmed'])
                                            <x-backend.badge tone="success">Owner Confirmed</x-backend.badge>
                                        @else
                                            <button type="button" class="backend-button-ghost px-2.5 py-1.5 text-[11px]" wire:click.stop="confirmMonthlyOwner({{ $case->id }})">
                                                Confirm Owner
                                            </button>
                                        @endif
                                        <a href="{{ route('staff.cases.show', $case) }}" class="backend-button-ghost px-2.5 py-1.5 text-[11px]" wire:navigate>
                                            Open
                                        </a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-4 py-6">
                                <x-backend.empty-state title="No bookkeeping work items found." copy="Bookkeeping service cases will appear here once monthly work is opened in the staff side." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    <div>
        {{ $items->links() }}
    </div>
</div>
