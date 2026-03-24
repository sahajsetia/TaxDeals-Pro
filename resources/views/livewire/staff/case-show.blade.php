<div class="backend-page">
    <a href="{{ route('staff.cases.index') }}" class="backend-button-ghost w-fit px-0 text-sm text-gray-400 hover:text-white" wire:navigate>
        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Back to Workbench
    </a>

    {{-- Header --}}
    <div class="backend-page-header">
        <div>
            <p class="backend-page-kicker font-mono">{{ $taxCase->case_number }}</p>
            <h1 class="backend-page-title mt-1">{{ $taxCase->serviceType->name ?? 'Tax Case' }}</h1>
            <div class="flex items-center gap-3 mt-2">
                <p class="backend-page-subtitle mt-0">Client: {{ $taxCase->client->name ?? 'Unassigned' }} <span class="text-xs text-gray-500">({{ $taxCase->client->email ?? 'No email' }})</span></p>
                @if($taxCase->client)
                    <a href="{{ route('staff.clients.show', $taxCase->client) }}" class="backend-button-ghost border border-blue-800/50 bg-blue-950/20 px-3 py-1.5 text-xs text-blue-200 hover:bg-blue-900/30" wire:navigate>
                        Open Client Control
                    </a>
                @endif
                @if($taxCase->client && !$taxCase->client->portal_onboarded)
                    <button wire:click="sendPortalInvitation" class="backend-button-secondary border-amber-700/60 bg-amber-900/20 px-3 py-1.5 text-xs text-amber-300 hover:bg-amber-800/30">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        Send Portal Invite
                    </button>
                    
                    @if(session()->has('success'))
                        <span class="text-xs text-green-400">{{ session('success') }}</span>
                    @endif
                @elseif($taxCase->client && $taxCase->client->portal_onboarded)
                    <x-backend.badge tone="success">Portal Active</x-backend.badge>
                @endif
            </div>
        </div>
        <div class="flex items-center gap-3">
            <div class="text-right">
                <p class="text-2xl font-bold text-blue-400">{{ $taxCase->completion_percentage }}%</p>
                <p class="text-xs text-gray-500">complete</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Main Content --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- Status + Progress --}}
            <div class="backend-panel">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="font-semibold text-white">Status & Progress</h2>
                    <div class="flex items-center gap-2">
                        <select wire:model="newStatus" class="backend-select py-2">
                            @foreach($statuses as $s)
                            <option value="{{ $s }}">{{ str_replace('_', ' ', ucfirst($s)) }}</option>
                            @endforeach
                        </select>
                        <button wire:click="transitionStatus" class="backend-button-primary px-3 py-2 text-xs">Update</button>
                    </div>
                </div>
                <div class="w-full bg-gray-700 rounded-full h-2">
                    <div class="bg-blue-500 h-2 rounded-full transition-all" style="width: {{ $taxCase->completion_percentage }}%"></div>
                </div>

                {{-- Timeline --}}
                <div class="mt-4 space-y-2">
                    @foreach($taxCase->statusHistory->sortByDesc('created_at')->take(5) as $h)
                    <div class="flex items-center gap-3 text-xs">
                        <span class="text-gray-500 w-24">{{ $h->created_at->format('M j g:iA') }}</span>
                        <span class="text-gray-400">{{ str_replace('_', ' ', $h->from_status ?? '—') }}</span>
                        <svg class="w-3 h-3 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        <span class="text-white font-medium">{{ str_replace('_', ' ', ucfirst($h->to_status)) }}</span>
                    </div>
                    @endforeach
                </div>
            </div>

            {{-- Invoicing & Payments --}}
            <div class="backend-panel mt-6 border-l-4 border-l-green-500">
                <h2 class="font-semibold text-white mb-4">Invoicing & Payments</h2>
                <div class="flex gap-4 items-end">
                    <div class="flex-1">
                        <label class="block text-xs text-gray-400 mb-1">Total Engagement Fee ($)</label>
                        <input type="number" step="0.01" wire:model.defer="engagementFee" class="backend-input" placeholder="0.00">
                    </div>
                    <div class="flex-1">
                        <label class="block text-xs text-gray-400 mb-1">Payment Status</label>
                        <select wire:model.defer="paymentStatus" class="backend-select">
                            <option value="unpaid">Unpaid</option>
                            <option value="paid">Paid</option>
                            <option value="waived">Waived</option>
                        </select>
                    </div>
                    <button wire:click="updateBilling" class="backend-button-primary">Save Ledger</button>
                </div>
                @if(session()->has('billing_success'))
                    <div class="mt-3 text-xs text-green-400">{{ session('billing_success') }}</div>
                @endif
                @error('engagementFee') <div class="mt-1 text-xs text-red-500">{{ $message }}</div> @enderror
            </div>

            {{-- Requested Documents --}}
            <div class="backend-panel mt-6 mb-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-semibold text-white">Requested Documents</h2>
                    <button wire:click="refreshChecklistSuggestions" class="backend-button-secondary border-indigo-700/60 bg-indigo-900/30 px-3 py-2 text-xs text-indigo-200 hover:bg-indigo-800/40">
                        Refresh Match Suggestions
                    </button>
                </div>

                @php
                    $suggestionMeta = $checklistSuggestions ?? ['generated_at' => null, 'rule_version' => 'v1', 'items' => []];
                    $suggestionStateMeta = $checklistSuggestionMeta ?? ['state' => 'stale'];
                    $isSuggestionsStale = ($suggestionStateMeta['state'] ?? 'stale') !== 'fresh';
                @endphp
                <div class="mb-3">
                    <p class="text-[11px] text-gray-500">
                        Match Rules {{ $suggestionMeta['rule_version'] ?? 'v1' }} ·
                        Last generated:
                        {{ !empty($suggestionStateMeta['last_generated_at']) ? \Illuminate\Support\Carbon::parse($suggestionStateMeta['last_generated_at'])->diffForHumans() : (!empty($suggestionMeta['generated_at']) ? \Illuminate\Support\Carbon::parse($suggestionMeta['generated_at'])->diffForHumans() : 'not generated yet') }}
                    </p>
                    <p class="text-[11px] mt-1 {{ $isSuggestionsStale ? 'text-amber-400' : 'text-emerald-400' }}">
                        {{ $isSuggestionsStale ? 'Status: stale' : 'Status: fresh' }}
                        @if(!empty($suggestionStateMeta['last_trigger_reason']))
                            · trigger: {{ str_replace('_', ' ', $suggestionStateMeta['last_trigger_reason']) }}
                        @endif
                    </p>
                </div>
                
                <div class="flex gap-2 mb-4">
                    <input type="text" wire:model.defer="newChecklistItemName" wire:keydown.enter="requestDocument" class="backend-input flex-1" placeholder="e.g. 2023 W-2 from Employer">
                    <button wire:click="requestDocument" class="backend-button-secondary whitespace-nowrap border-amber-700/60 bg-amber-900/30 px-3 py-2 text-xs text-amber-200 hover:bg-amber-800/40">Request</button>
                </div>
                
                @if(session()->has('checklist_success'))
                    <div class="mb-3 text-xs text-green-400">{{ session('checklist_success') }}</div>
                @endif
                @error('newChecklistItemName')
                    <div class="mb-3 text-xs text-red-500">{{ $message }}</div>
                @enderror

                <div class="space-y-2">
                    @php $hasRequests = false; @endphp
                    @foreach($taxCase->checklists as $checklist)
                        @foreach($checklist->items as $item)
                        @php $hasRequests = true; @endphp
                        <div class="flex items-center justify-between py-2 border-b border-gray-700/50 last:border-0">
                            <div class="flex items-center gap-3">
                                @if($item->is_complete)
                                    <svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    <span class="text-sm text-gray-400 line-through">{{ $item->label }}</span>
                                @else
                                    <div class="w-4 h-4 rounded-full border-2 border-gray-500 flex-shrink-0"></div>
                                    <div>
                                        <span class="text-sm text-white">{{ $item->label }}</span>
                                        @php
                                            $suggestion = $checklistSuggestions['items'][(string) $item->id] ?? null;
                                            $suggestionState = is_array($suggestion) ? ($suggestion['state'] ?? null) : null;
                                            $suggestionConfidence = is_array($suggestion) ? ($suggestion['confidence'] ?? null) : null;
                                            $suggestedDocName = is_array($suggestion) ? ($suggestion['document_name'] ?? null) : null;
                                            $suggestionReasons = is_array($suggestion) && is_array($suggestion['reasons'] ?? null) ? $suggestion['reasons'] : [];
                                            $suggestionVersion = is_array($suggestion) ? ($suggestion['_version'] ?? '') : '';
                                        @endphp
                                        @if($suggestionState)
                                            <div class="mt-1">
                                                <span class="text-[10px] px-1.5 py-0.5 rounded border {{ $suggestionState === 'likely_satisfied' ? 'text-emerald-300 border-emerald-700/70 bg-emerald-900/20' : ($suggestionState === 'needs_human_confirm' ? 'text-amber-300 border-amber-700/70 bg-amber-900/20' : 'text-gray-300 border-gray-600/70 bg-gray-700/40') }}">
                                                    {{ str_replace('_', ' ', $suggestionState) }}
                                                    @if(is_numeric($suggestionConfidence)) · {{ $suggestionConfidence }}% @endif
                                                </span>
                                                @if($suggestedDocName)
                                                    <p class="text-[10px] text-gray-400 mt-1">Suggested doc: {{ $suggestedDocName }}</p>
                                                @endif
                                                @if(count($suggestionReasons) > 0)
                                                    <p class="text-[10px] text-gray-500 mt-0.5">Why: {{ implode(' · ', array_slice($suggestionReasons, 0, 2)) }}</p>
                                                @endif
                                            </div>
                                        @endif

                                        @php $timelineEvents = $checklistAuditTimeline[(string) $item->id] ?? []; @endphp
                                        @if(count($timelineEvents) > 0)
                                                    <div class="backend-panel-subtle mt-2">
                                                        <p class="text-[10px] uppercase tracking-wide text-gray-500 mb-1">Audit Timeline</p>
                                                @foreach($timelineEvents as $ev)
                                                    <p class="text-[10px] text-gray-400">
                                                        {{ !empty($ev['at']) ? \Illuminate\Support\Carbon::parse($ev['at'])->diffForHumans() : 'time unknown' }}
                                                        · {{ $ev['summary'] ?? str_replace('_', ' ', $ev['event'] ?? 'event') }}
                                                        · {{ $ev['by_name'] ?? 'Staff' }}
                                                        @if(!empty($ev['reason_code']))
                                                            · reason: {{ str_replace('_', ' ', $ev['reason_code']) }}
                                                        @endif
                                                        @if(!empty($ev['note']))
                                                            · note: {{ $ev['note'] }}
                                                        @endif
                                                    </p>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </div>
                            @if($item->is_complete)
                                <span class="text-xs text-green-400">Received</span>
                            @else
                                <div class="flex items-center gap-2">
                                    @if(isset($suggestion) && is_array($suggestion) && !empty($suggestion['document_id']) && in_array($suggestion['state'] ?? '', ['likely_satisfied', 'needs_human_confirm'], true))
                                        <button wire:click="confirmChecklistSuggestion({{ $item->id }}, '{{ $suggestionVersion }}')" class="backend-button-primary px-2.5 py-1.5 text-[10px]">
                                            Confirm Match
                                        </button>
                                    @endif
                                    <span class="text-xs text-amber-500">Pending</span>
                                </div>
                            @endif
                        </div>
                        @endforeach
                    @endforeach
                    @if(!$hasRequests)
                        <p class="text-gray-500 text-sm py-2 italic">No documents currently requested.</p>
                    @endif
                </div>
            </div>

            {{-- Documents --}}
            <div class="backend-panel">
                <h2 class="font-semibold text-white mb-4">Documents ({{ $taxCase->documents->count() }})</h2>
                <div class="space-y-2">
                    @forelse($taxCase->documents as $doc)
                    @php
                        $extractionPayload = is_string($doc->ai_extracted_data) ? json_decode($doc->ai_extracted_data, true) : null;
                        $extraction = is_array($extractionPayload) ? ($extractionPayload['extraction'] ?? []) : [];
                        $extractionStatus = $extraction['status'] ?? 'pending';
                        $rawValid = (bool) ($extraction['raw_valid'] ?? false);
                        $classificationReady = $extractionStatus === 'completed' && $rawValid;
                        $classificationLabel = $doc->ai_classification
                            ? ('Classified: ' . strtoupper($doc->ai_classification))
                            : ($classificationReady ? 'Ready for classification' : 'Classification blocked');

                        $fieldCandidates = is_array($extractionPayload) ? ($extractionPayload['field_candidates'] ?? []) : [];
                        $schemaKey = null;
                        if (($doc->ai_classification ?? null) === 'w-2') {
                            $schemaKey = 'w2';
                        } elseif (is_string($doc->ai_classification ?? null) && str_starts_with($doc->ai_classification, '1099-')) {
                            $schemaKey = 'form_1099';
                        } elseif (isset($fieldCandidates['paystub']['updated_at'])) {
                            $schemaKey = 'paystub';
                        }

                        $schemaCandidate = is_string($schemaKey) ? ($fieldCandidates[$schemaKey] ?? null) : null;
                        $schemaStatus = is_array($schemaCandidate) ? ($schemaCandidate['status'] ?? null) : null;
                        $schemaFields = is_array($schemaCandidate) && is_array($schemaCandidate['fields'] ?? null)
                            ? $schemaCandidate['fields']
                            : [];
                        $fieldSummaryParts = [];
                        foreach ($schemaFields as $fieldKey => $fieldData) {
                            if (!is_array($fieldData) || !array_key_exists('value', $fieldData) || $fieldData['value'] === null) {
                                continue;
                            }
                            $label = str_replace('_', ' ', $fieldKey);
                            $fieldSummaryParts[] = $label . ': ' . $fieldData['value'];
                            if (count($fieldSummaryParts) >= 2) {
                                break;
                            }
                        }
                    @endphp
                    <div class="flex items-center justify-between py-2 border-b border-gray-700/50 last:border-0">
                        <div class="flex items-center gap-3">
                            <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                            <div>
                                <p class="text-sm text-white">{{ $doc->original_filename }}</p>
                                <p class="text-xs text-gray-500">{{ $doc->category->name ?? 'Uncategorized' }} · {{ $doc->file_size_formatted }}</p>
                                <div class="mt-1 flex items-center gap-2 text-[10px]">
                                    <span class="px-2 py-0.5 rounded border {{ $extractionStatus === 'completed' ? 'text-green-300 border-green-700/70 bg-green-900/20' : ($extractionStatus === 'failed' ? 'text-red-300 border-red-700/70 bg-red-900/20' : ($extractionStatus === 'needs_review' ? 'text-amber-300 border-amber-700/70 bg-amber-900/20' : 'text-gray-300 border-gray-600/70 bg-gray-700/40')) }}">
                                        Extraction: {{ str_replace('_', ' ', $extractionStatus) }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded border {{ $classificationReady || $doc->ai_classification ? 'text-blue-300 border-blue-700/70 bg-blue-900/20' : 'text-gray-300 border-gray-600/70 bg-gray-700/40' }}">
                                        {{ $classificationLabel }}
                                    </span>
                                </div>
                                @if($schemaStatus)
                                    <p class="mt-1 text-[10px] {{ $schemaStatus === 'completed' ? 'text-emerald-300' : 'text-amber-300' }}">
                                        Fields v1 ({{ $schemaKey }}): {{ str_replace('_', ' ', $schemaStatus) }}
                                        @if(count($fieldSummaryParts) > 0)
                                            · {{ implode(' · ', $fieldSummaryParts) }}
                                        @endif
                                    </p>
                                @endif
                            </div>
                        </div>
                        <span class="text-xs {{ $doc->status === 'classified' ? 'text-green-400' : 'text-gray-500' }}">{{ ucfirst($doc->status) }}</span>
                    </div>
                    @empty
                    <p class="text-gray-500 text-sm text-center py-4">No documents uploaded.</p>
                    @endforelse
                </div>
            </div>

            {{-- Communications --}}
            <div class="backend-panel flex flex-col max-h-[600px]">
                <h2 class="font-semibold text-white mb-4">Client Communications</h2>
                
                {{-- Messages Thread --}}
                <div class="flex-1 overflow-y-auto space-y-4 mb-4 pr-2">
                    @forelse($taxCase->communications->sortBy('created_at') as $msg)
                        @if($msg->direction === 'inbound')
                            <div class="flex flex-col items-start">
                                <span class="text-xs text-gray-500 mb-1">{{ $msg->sender->name ?? 'Client' }} · {{ $msg->created_at->format('M j g:iA') }}</span>
                                <div class="bg-gray-700 text-white p-3 rounded-lg rounded-tl-none max-w-[85%] text-sm">
                                    {{ $msg->body }}
                                </div>
                            </div>
                        @else
                            <div class="flex flex-col items-end">
                                <span class="text-xs text-gray-500 mb-1">Staff ({{ $msg->sender->name ?? 'You' }}) · {{ $msg->created_at->format('M j g:iA') }}</span>
                                <div class="bg-blue-600 text-white p-3 rounded-lg rounded-tr-none max-w-[85%] text-sm">
                                    {{ $msg->body }}
                                </div>
                            </div>
                        @endif
                    @empty
                        <p class="text-gray-500 text-sm text-center italic mt-6 mb-6">No messages yet.</p>
                    @endforelse
                </div>

                {{-- Reply Box --}}
                <div class="border-t border-gray-700 pt-4 flex gap-2">
                    <textarea wire:model.defer="newMessageBody" rows="2"
                        class="backend-textarea flex-1" placeholder="Type a reply to the client (sent via portal)..."></textarea>
                    <div class="flex flex-col justify-end">
                        <button wire:click="sendMessage" class="backend-button-primary">Send</button>
                    </div>
                </div>
            </div>

            {{-- Notes --}}
            <div class="backend-panel">
                <h2 class="font-semibold text-white mb-4">Case Notes</h2>

                <div class="flex gap-2 mb-4">
                    <textarea wire:model="noteContent" rows="2"
                        class="backend-textarea flex-1" placeholder="Add a note..."></textarea>
                    <div class="flex flex-col gap-2">
                        <label class="flex items-center gap-1.5 text-xs text-gray-400">
                            <input type="checkbox" wire:model="noteInternal" class="backend-checkbox">
                            Internal
                        </label>
                        <button wire:click="addNote" class="backend-button-primary px-3 py-2 text-xs">Add</button>
                    </div>
                </div>

                @foreach($taxCase->notes->sortByDesc('created_at') as $note)
                <div class="py-3 border-b border-gray-700/50 last:border-0">
                    <div class="flex items-center gap-2 mb-1">
                        <span class="text-sm font-medium text-white">{{ $note->user->name ?? 'System' }}</span>
                        @if($note->is_internal)
                        <span class="text-[10px] px-1.5 py-0.5 bg-amber-900/50 text-amber-400 rounded">Internal</span>
                        @endif
                        <span class="text-xs text-gray-500">{{ $note->created_at->diffForHumans() }}</span>
                    </div>
                    <p class="text-sm text-gray-300">{{ $note->content }}</p>
                </div>
                @endforeach
            </div>
        </div>

        {{-- Sidebar --}}
        <div class="space-y-6">
            {{-- Assignment --}}
            <div class="backend-panel">
                <h3 class="font-semibold text-white mb-3">Assignment</h3>
                <div class="space-y-3">
                    <div>
                        <label class="text-xs text-gray-500">Preparer</label>
                        <select wire:change="assignPreparer($event.target.value)"
                            class="backend-select mt-1">
                            <option value="">Unassigned</option>
                            @foreach($preparers as $p)
                            <option value="{{ $p->id }}" {{ $taxCase->assigned_preparer_id == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-xs text-gray-500">Reviewer</label>
                        <select wire:change="assignReviewer($event.target.value)"
                            class="backend-select mt-1">
                            <option value="">Unassigned</option>
                            @foreach($reviewers as $r)
                            <option value="{{ $r->id }}" {{ $taxCase->assigned_reviewer_id == $r->id ? 'selected' : '' }}>{{ $r->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            {{-- Case Info --}}
            <div class="backend-panel">
                <h3 class="font-semibold text-white mb-3">Details</h3>
                @php
                    $readinessState = $readiness['state'] ?? 'blocked_missing_docs';
                    $readinessReasons = is_array($readiness['reasons'] ?? null) ? $readiness['reasons'] : [];
                    $readinessColors = [
                        'blocked_missing_docs' => 'text-red-300 border-red-700/70 bg-red-900/20',
                        'awaiting_staff_confirmation' => 'text-amber-300 border-amber-700/70 bg-amber-900/20',
                        'needs_human_review' => 'text-orange-300 border-orange-700/70 bg-orange-900/20',
                        'ready_for_preparer' => 'text-emerald-300 border-emerald-700/70 bg-emerald-900/20',
                        'ready_for_reviewer' => 'text-cyan-300 border-cyan-700/70 bg-cyan-900/20',
                    ];
                @endphp
                <div class="mb-3">
                    <p class="text-xs text-gray-500 mb-1">Operational Readiness</p>
                    <span class="text-[11px] px-2 py-0.5 rounded border {{ $readinessColors[$readinessState] ?? 'text-gray-300 border-gray-600' }}">
                        {{ str_replace('_', ' ', $readinessState) }}
                    </span>
                    @if(count($readinessReasons) > 0)
                        <p class="text-[11px] text-gray-400 mt-1">{{ $readinessReasons[0] }}</p>
                    @endif
                </div>
                <dl class="space-y-2 text-sm">
                    @if($taxCase->tax_year)
                    <div class="flex justify-between"><dt class="text-gray-500">Tax Year</dt><dd class="text-white">{{ $taxCase->tax_year }}</dd></div>
                    @endif
                    @if($taxCase->filing_deadline)
                    <div class="flex justify-between"><dt class="text-gray-500">Deadline</dt><dd class="text-white">{{ $taxCase->filing_deadline->format('M j, Y') }}</dd></div>
                    @endif
                    @if($taxCase->engagement_fee)
                    <div class="flex justify-between"><dt class="text-gray-500">Fee</dt><dd class="text-white">${{ number_format($taxCase->engagement_fee, 2) }}</dd></div>
                    @endif
                    <div class="flex justify-between"><dt class="text-gray-500">Created</dt><dd class="text-white">{{ $taxCase->created_at->format('M j, Y') }}</dd></div>
                </dl>
            </div>

            @if(($taxCase->serviceType->slug ?? null) === 'bookkeeping')
                @php
                    $caseMeta = is_array($taxCase->metadata ?? null) ? $taxCase->metadata : [];
                    $bookkeepingMeta = is_array($caseMeta['bookkeeping'] ?? null) ? $caseMeta['bookkeeping'] : [];
                    $bookkeepingReadiness = is_array($bookkeepingWorkbench['close_readiness'] ?? null) ? $bookkeepingWorkbench['close_readiness'] : ['state' => 'blocked_owner_or_period', 'tone' => 'warning', 'summary' => 'Close readiness not available.', 'reasons' => [], 'signals' => []];
                    $ownerConfirmation = is_array($bookkeepingMeta['owner_confirmation'] ?? null) ? $bookkeepingMeta['owner_confirmation'] : [];
                    $requestLoop = is_array($bookkeepingMeta['request_loop'] ?? null) ? $bookkeepingMeta['request_loop'] : [];
                    $requestItems = is_array($requestLoop['items'] ?? null) ? $requestLoop['items'] : [];
                    $bookkeepingRejectReasonLabels = [
                        'wrong_period' => 'Wrong period',
                        'wrong_document_type' => 'Wrong document type',
                        'incomplete_file' => 'Incomplete file',
                        'unreadable' => 'Unreadable',
                        'duplicate_upload' => 'Duplicate upload',
                        'missing_pages' => 'Missing pages',
                        'other' => 'Other',
                    ];
                    $monthlyChecklistSummary = is_array($bookkeepingChecklistSummary ?? null) ? $bookkeepingChecklistSummary : ['initialized' => false, 'items' => [], 'required_total' => 0, 'completed_required' => 0, 'missing_required' => 0];
                    $bookkeepingHistory = collect(is_array($bookkeepingMeta['history'] ?? null) ? $bookkeepingMeta['history'] : [])
                        ->filter(fn ($entry) => is_array($entry) && !empty($entry['at']))
                        ->sortByDesc('at')
                        ->values();
                    $latestBookkeeping = $bookkeepingHistory->first();
                @endphp
                <div class="backend-panel">
                    <h3 class="font-semibold text-white mb-3">Monthly Close Readiness</h3>
                    <div class="backend-panel-subtle">
                        <div class="flex items-center gap-2 flex-wrap">
                            <x-backend.badge :tone="$bookkeepingReadiness['tone'] ?? 'warning'">
                                {{ str_replace('_', ' ', $bookkeepingReadiness['state'] ?? 'blocked_owner_or_period') }}
                            </x-backend.badge>
                            @if(!empty($bookkeepingPeriodLabel))
                                <span class="text-[11px] text-gray-500">{{ $bookkeepingPeriodLabel }}</span>
                            @endif
                        </div>
                        <p class="mt-2 text-sm text-white">{{ $bookkeepingReadiness['summary'] ?? 'Close readiness not available.' }}</p>
                        @if(!empty($bookkeepingReadiness['reasons']) && is_array($bookkeepingReadiness['reasons']))
                            <div class="mt-2 space-y-1">
                                @foreach(array_slice($bookkeepingReadiness['reasons'], 0, 3) as $reason)
                                    <p class="text-[11px] text-gray-400">{{ $reason }}</p>
                                @endforeach
                            </div>
                        @endif
                        @php $closeSignals = is_array($bookkeepingReadiness['signals'] ?? null) ? $bookkeepingReadiness['signals'] : []; @endphp
                        <div class="mt-3 grid grid-cols-2 gap-2 text-[11px]">
                            <p class="{{ !empty($closeSignals['owner_confirmed']) ? 'text-emerald-400' : 'text-amber-400' }}">
                                {{ !empty($closeSignals['owner_confirmed']) ? 'Owner confirmed' : 'Owner confirmation missing' }}
                            </p>
                            <p class="{{ !empty($closeSignals['period_defined']) ? 'text-emerald-400' : 'text-amber-400' }}">
                                {{ !empty($closeSignals['period_defined']) ? 'Period defined' : 'Period label missing' }}
                            </p>
                            <p class="{{ !empty($closeSignals['period_dates_defined']) ? 'text-emerald-400' : 'text-amber-400' }}">
                                {{ !empty($closeSignals['period_dates_defined']) ? 'Period dates defined' : 'Period dates missing' }}
                            </p>
                            <p class="{{ !empty($closeSignals['due_defined']) ? 'text-emerald-400' : 'text-amber-400' }}">
                                {{ !empty($closeSignals['due_defined']) ? 'Due date defined' : 'Due date missing' }}
                            </p>
                            <p class="{{ (($closeSignals['missing_required_inputs'] ?? 0) === 0) ? 'text-emerald-400' : 'text-red-400' }}">
                                Missing inputs: {{ $closeSignals['missing_required_inputs'] ?? 0 }}
                            </p>
                            <p class="{{ (($closeSignals['open_requests'] ?? 0) === 0) ? 'text-emerald-400' : 'text-red-400' }}">
                                Open requests: {{ $closeSignals['open_requests'] ?? 0 }}
                            </p>
                            <p class="{{ (($closeSignals['pending_upload_reviews'] ?? 0) === 0) ? 'text-emerald-400' : 'text-red-400' }}">
                                Pending reviews: {{ $closeSignals['pending_upload_reviews'] ?? 0 }}
                            </p>
                            <p class="{{ (($closeSignals['rejected_uploads'] ?? 0) === 0) ? 'text-emerald-400' : 'text-red-400' }}">
                                Rejected uploads: {{ $closeSignals['rejected_uploads'] ?? 0 }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="backend-panel">
                    <h3 class="font-semibold text-white mb-3">Period, Due Date & Owner</h3>

                    @if(session()->has('bookkeeping_success'))
                        <div class="mb-3 text-xs text-green-400">{{ session('bookkeeping_success') }}</div>
                    @endif

                    <div class="space-y-4">
                        <div class="backend-panel-subtle">
                            <p class="text-[11px] uppercase tracking-wide text-gray-500">Current monthly discipline</p>
                            <div class="mt-2 space-y-1 text-sm">
                                <p class="text-white">Period: {{ $bookkeepingPeriodLabel ?: 'Not set' }}</p>
                                <p class="text-gray-400">
                                    @if($bookkeepingPeriodStart && $bookkeepingPeriodEnd)
                                        {{ \Illuminate\Support\Carbon::parse($bookkeepingPeriodStart)->format('M j, Y') }} - {{ \Illuminate\Support\Carbon::parse($bookkeepingPeriodEnd)->format('M j, Y') }}
                                    @else
                                        Start/end not fully set
                                    @endif
                                </p>
                                <p class="{{ $bookkeepingDueDate ? 'text-gray-300' : 'text-gray-500' }}">
                                    Due: {{ $bookkeepingDueDate ? \Illuminate\Support\Carbon::parse($bookkeepingDueDate)->format('M j, Y') : 'Not set' }}
                                </p>
                                <p class="{{ !empty($ownerConfirmation['confirmed_at']) ? 'text-emerald-400' : 'text-amber-400' }}">
                                    {{ !empty($ownerConfirmation['confirmed_at']) ? 'Owner confirmed' : 'Owner not confirmed for active period' }}
                                    @if(!empty($ownerConfirmation['owner_name']))
                                        · {{ $ownerConfirmation['owner_name'] }}
                                    @endif
                                </p>
                            </div>
                        </div>

                        <div>
                            <label class="text-xs text-gray-500">Active Period Label</label>
                            <input type="text" wire:model.defer="bookkeepingPeriodLabel" class="backend-input mt-1" placeholder="e.g. March 2026">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="text-xs text-gray-500">Period Start</label>
                                <input type="date" wire:model.defer="bookkeepingPeriodStart" class="backend-input mt-1">
                            </div>
                            <div>
                                <label class="text-xs text-gray-500">Period End</label>
                                <input type="date" wire:model.defer="bookkeepingPeriodEnd" class="backend-input mt-1">
                            </div>
                        </div>
                        <div>
                            <label class="text-xs text-gray-500">Period Note</label>
                            <textarea wire:model.defer="bookkeepingPeriodNote" rows="2" class="backend-textarea mt-1" placeholder="Optional note about this monthly period..."></textarea>
                        </div>
                        <button wire:click="saveBookkeepingPeriod" class="backend-button-secondary justify-center text-xs">Save Period</button>

                        <div class="border-t border-gray-700/60 pt-4">
                            <label class="text-xs text-gray-500">Monthly Close Due Date</label>
                            <input type="date" wire:model.defer="bookkeepingDueDate" class="backend-input mt-1">
                            <label class="text-xs text-gray-500 mt-3 block">Due Date Note</label>
                            <textarea wire:model.defer="bookkeepingDueNote" rows="2" class="backend-textarea mt-1" placeholder="Optional note about the close deadline..."></textarea>
                            <button wire:click="saveBookkeepingDueDate" class="backend-button-secondary justify-center text-xs mt-3">Save Due Date</button>
                        </div>

                        <div class="border-t border-gray-700/60 pt-4">
                            <p class="text-xs text-gray-500">Monthly Owner Confirmation</p>
                            <p class="mt-1 text-sm text-white">
                                Active owner: {{ $taxCase->assignedPreparer->name ?? ($taxCase->assignedReviewer->name ?? 'No owner assigned') }}
                            </p>
                            @if(!empty($ownerConfirmation['confirmed_at']))
                                <p class="mt-1 text-[11px] text-gray-400">
                                    Confirmed {{ \Illuminate\Support\Carbon::parse($ownerConfirmation['confirmed_at'])->format('M j, Y g:i A') }}
                                    @if(!empty($ownerConfirmation['confirmed_by_name']))
                                        · by {{ $ownerConfirmation['confirmed_by_name'] }}
                                    @endif
                                </p>
                            @endif
                            <label class="text-xs text-gray-500 mt-3 block">Owner Confirmation Note</label>
                            <textarea wire:model.defer="bookkeepingOwnerNote" rows="2" class="backend-textarea mt-1" placeholder="Optional note for monthly owner confirmation..."></textarea>
                            <button wire:click="confirmBookkeepingOwner" class="backend-button-primary justify-center text-xs mt-3">Confirm Monthly Owner</button>
                        </div>
                    </div>
                </div>

                <div class="backend-panel">
                    <h3 class="font-semibold text-white mb-3">Bookkeeping Execution</h3>

                    <div class="space-y-3">
                        <div>
                            <label class="text-xs text-gray-500">Execution Note</label>
                            <textarea wire:model.defer="bookkeepingActionNote" rows="2" class="backend-textarea mt-1" placeholder="Optional note for the bookkeeping action..."></textarea>
                        </div>

                        <div class="grid grid-cols-1 gap-2">
                            <button wire:click="startBookkeepingWork" class="backend-button-secondary justify-center text-xs">Start Work</button>
                            <button wire:click="requestBookkeepingDocs" class="backend-button-secondary justify-center text-xs">Request Docs</button>
                            <button wire:click="sendBookkeepingForReview" class="backend-button-secondary justify-center text-xs">Send for Review</button>
                            <button wire:click="markBookkeepingReadyToClose" class="backend-button-primary justify-center text-xs">Mark Ready to Close</button>
                            <button wire:click="closeBookkeepingMonth" class="backend-button-secondary justify-center text-xs">Close Month</button>
                        </div>

                        <div class="backend-panel-subtle">
                            <p class="text-[11px] uppercase tracking-wide text-gray-500">Latest activity</p>
                            @if(is_array($latestBookkeeping))
                                <p class="mt-1 text-sm text-white">{{ $bookkeepingActionLabels[$latestBookkeeping['action'] ?? ''] ?? str_replace('_', ' ', $latestBookkeeping['action'] ?? 'Activity logged') }}</p>
                                <p class="mt-1 text-[11px] text-gray-400">
                                    {{ !empty($latestBookkeeping['by_name']) ? $latestBookkeeping['by_name'] : 'Staff' }}
                                    · {{ !empty($latestBookkeeping['at']) ? \Illuminate\Support\Carbon::parse($latestBookkeeping['at'])->diffForHumans() : 'time unknown' }}
                                    @if(!empty($latestBookkeeping['period_label']))
                                        · {{ $latestBookkeeping['period_label'] }}
                                    @endif
                                </p>
                                @if(!empty($latestBookkeeping['note']))
                                    <p class="mt-1 text-[11px] text-gray-500">{{ $latestBookkeeping['note'] }}</p>
                                @endif
                            @else
                                <p class="mt-1 text-sm text-gray-400">No bookkeeping actions logged yet.</p>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="backend-panel">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="font-semibold text-white">Monthly Input Checklist</h3>
                        <button wire:click="syncBookkeepingMonthlyChecklist" class="backend-button-secondary justify-center text-xs">
                            {{ ($monthlyChecklistSummary['initialized'] ?? false) ? 'Resync Checklist' : 'Sync Checklist' }}
                        </button>
                    </div>

                    <div class="backend-panel-subtle mb-3">
                        <p class="text-[11px] uppercase tracking-wide text-gray-500">Active period</p>
                        <p class="mt-1 text-sm text-white">{{ $monthlyChecklistSummary['period_label'] ?? $bookkeepingPeriodLabel ?: 'Current month' }}</p>
                        <p class="mt-1 text-[11px] text-gray-400">
                            Required received: {{ $monthlyChecklistSummary['completed_required'] ?? 0 }}/{{ $monthlyChecklistSummary['required_total'] ?? 0 }}
                            · Missing: {{ $monthlyChecklistSummary['missing_required'] ?? 0 }}
                            · Open requests: {{ collect($requestItems)->filter(fn ($entry) => in_array($entry['status'] ?? null, ['requested', 'chased'], true))->count() }}
                        </p>
                    </div>

                    <div>
                        <label class="text-xs text-gray-500">Request / Chase Note</label>
                        <textarea wire:model.defer="bookkeepingRequestNote" rows="2" class="backend-textarea mt-1" placeholder="Optional note for input request or follow-up..."></textarea>
                    </div>

                    <div class="space-y-2">
                        @forelse(($monthlyChecklistSummary['items'] ?? []) as $item)
                            @php
                                $requestState = is_array($requestItems[(string) ($item['id'] ?? '')] ?? null) ? $requestItems[(string) ($item['id'] ?? '')] : [];
                                $requestStatus = $requestState['status'] ?? null;
                                $reviewState = $requestState['review_state'] ?? null;
                                $reviewReasonCode = $requestState['review_reason_code'] ?? null;
                                $reviewReasonLabel = is_string($reviewReasonCode)
                                    ? ($bookkeepingRejectReasonLabels[$reviewReasonCode] ?? str_replace('_', ' ', $reviewReasonCode))
                                    : null;
                                $bookkeepingOutcomeEvents = $bookkeepingHistory
                                    ->filter(fn ($entry) => (int) ($entry['checklist_item_id'] ?? 0) === (int) ($item['id'] ?? 0))
                                    ->filter(fn ($entry) => in_array($entry['action'] ?? null, ['request_input', 'remind_input', 'resolve_request', 'portal_upload_linked', 'confirm_upload', 'reject_upload'], true))
                                    ->take(4);
                            @endphp
                            <div class="backend-panel-subtle flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <p class="text-sm text-white">{{ $item['label'] }}</p>
                                        @if(!empty($item['is_required']))
                                            <x-backend.badge tone="warning">Required</x-backend.badge>
                                        @endif
                                        <x-backend.badge :tone="!empty($item['is_complete']) ? 'success' : 'neutral'">
                                            {{ !empty($item['is_complete']) ? 'Received' : 'Missing' }}
                                        </x-backend.badge>
                                        @if($requestStatus)
                                            <x-backend.badge :tone="in_array($requestStatus, ['requested', 'chased'], true) ? 'info' : ($requestStatus === 'resolved' ? 'success' : 'neutral')">
                                                {{ str_replace('_', ' ', $requestStatus) }}
                                            </x-backend.badge>
                                        @endif
                                        @if($reviewState)
                                            <x-backend.badge :tone="$reviewState === 'awaiting_review' ? 'ai' : ($reviewState === 'confirmed' ? 'success' : ($reviewState === 'rejected' ? 'danger' : 'neutral'))">
                                                {{ str_replace('_', ' ', $reviewState) }}
                                            </x-backend.badge>
                                        @endif
                                    </div>
                                    @if(!empty($item['description']))
                                        <p class="mt-1 text-[11px] text-gray-500">{{ $item['description'] }}</p>
                                    @endif
                                    @if(!empty($requestState))
                                        <p class="mt-1 text-[11px] text-gray-400">
                                            @if(!empty($requestState['requested_at']))
                                                Requested {{ \Illuminate\Support\Carbon::parse($requestState['requested_at'])->diffForHumans() }}
                                            @endif
                                            @if(!empty($requestState['reminder_count']))
                                                · {{ $requestState['reminder_count'] }} chase{{ $requestState['reminder_count'] === 1 ? '' : 's' }}
                                            @endif
                                            @if(!empty($requestState['last_reminded_at']))
                                                · last chase {{ \Illuminate\Support\Carbon::parse($requestState['last_reminded_at'])->diffForHumans() }}
                                            @endif
                                            @if(!empty($requestState['last_uploaded_at']))
                                                · upload {{ \Illuminate\Support\Carbon::parse($requestState['last_uploaded_at'])->diffForHumans() }}
                                            @endif
                                        </p>
                                    @endif
                                    @if(!empty($requestState['last_uploaded_document_name']) || $reviewState || !empty($requestState['reviewed_at']))
                                        <div class="mt-2 rounded-xl border border-gray-700/60 bg-gray-950/40 px-3 py-2">
                                            <p class="text-[10px] uppercase tracking-wide text-gray-500">Review outcome</p>
                                            @if(!empty($requestState['last_uploaded_document_name']))
                                                <p class="mt-1 text-[11px] text-gray-300">
                                                    Upload: {{ $requestState['last_uploaded_document_name'] }}
                                                    @if(!empty($requestState['last_uploaded_at']))
                                                        · {{ \Illuminate\Support\Carbon::parse($requestState['last_uploaded_at'])->diffForHumans() }}
                                                    @endif
                                                </p>
                                            @endif
                                            @if($reviewState)
                                                <p class="mt-1 text-[11px] {{ $reviewState === 'confirmed' ? 'text-emerald-300' : ($reviewState === 'rejected' ? 'text-red-300' : 'text-cyan-300') }}">
                                                    {{ str_replace('_', ' ', $reviewState) }}
                                                    @if($reviewReasonLabel)
                                                        · {{ $reviewReasonLabel }}
                                                    @endif
                                                </p>
                                            @endif
                                            @if(!empty($requestState['reviewed_at']) || !empty($requestState['reviewed_by_name']))
                                                <p class="mt-1 text-[11px] text-gray-400">
                                                    Reviewed
                                                    @if(!empty($requestState['reviewed_at']))
                                                        {{ \Illuminate\Support\Carbon::parse($requestState['reviewed_at'])->diffForHumans() }}
                                                    @else
                                                        recently
                                                    @endif
                                                    @if(!empty($requestState['reviewed_by_name']))
                                                        · {{ $requestState['reviewed_by_name'] }}
                                                    @endif
                                                </p>
                                            @endif
                                            @if(!empty($requestState['review_note']))
                                                <p class="mt-1 text-[11px] text-gray-500">{{ $requestState['review_note'] }}</p>
                                            @endif
                                        </div>
                                    @endif
                                    @if($bookkeepingOutcomeEvents->isNotEmpty())
                                        <div class="mt-2 space-y-1">
                                            <p class="text-[10px] uppercase tracking-wide text-gray-500">Outcome history</p>
                                            @foreach($bookkeepingOutcomeEvents as $event)
                                                <p class="text-[11px] text-gray-500">
                                                    {{ !empty($event['at']) ? \Illuminate\Support\Carbon::parse($event['at'])->diffForHumans() : 'time unknown' }}
                                                    · {{ $bookkeepingActionLabels[$event['action'] ?? ''] ?? str_replace('_', ' ', $event['action'] ?? 'activity') }}
                                                    @if(!empty($event['document_name']))
                                                        · {{ $event['document_name'] }}
                                                    @endif
                                                    @if(!empty($event['review_reason_code']))
                                                        · reason: {{ $bookkeepingRejectReasonLabels[$event['review_reason_code']] ?? str_replace('_', ' ', $event['review_reason_code']) }}
                                                    @endif
                                                    @if(!empty($event['by_name']))
                                                        · {{ $event['by_name'] }}
                                                    @endif
                                                    @if(!empty($event['note']))
                                                        · note: {{ $event['note'] }}
                                                    @endif
                                                </p>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                                @if(!empty($monthlyChecklistSummary['initialized']) && !empty($item['id']))
                                    <div class="shrink-0 flex items-center gap-2 flex-wrap justify-end">
                                        @if(!empty($item['is_complete']))
                                            <button wire:click="markBookkeepingInputPending({{ $item['id'] }})" class="backend-button-ghost text-xs">
                                                Mark Missing
                                            </button>
                                            @if(in_array($requestStatus, ['requested', 'chased'], true))
                                                <button wire:click="resolveBookkeepingInputRequest({{ $item['id'] }})" class="backend-button-secondary text-xs">
                                                    Resolve Request
                                                </button>
                                            @endif
                                        @else
                                            <button wire:click="requestBookkeepingInput({{ $item['id'] }})" class="backend-button-secondary text-xs">
                                                Request
                                            </button>
                                            <button wire:click="remindBookkeepingInput({{ $item['id'] }})" class="backend-button-ghost text-xs">
                                                Chase
                                            </button>
                                            <button wire:click="markBookkeepingInputReceived({{ $item['id'] }})" class="backend-button-secondary text-xs">
                                                Mark Received
                                            </button>
                                            @if(in_array($requestStatus, ['requested', 'chased'], true))
                                                <button wire:click="resolveBookkeepingInputRequest({{ $item['id'] }})" class="backend-button-ghost text-xs">
                                                    Resolve
                                                </button>
                                            @endif
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @empty
                            <p class="text-sm text-gray-400">No monthly checklist synced yet for this bookkeeping period.</p>
                        @endforelse
                    </div>
                </div>

                <div class="backend-panel">
                    <h3 class="font-semibold text-white mb-3">Monthly Close Log</h3>
                    <div class="space-y-2">
                        @forelse($bookkeepingHistory->take(6) as $entry)
                            <div class="backend-panel-subtle">
                                <p class="text-sm text-white">{{ $bookkeepingActionLabels[$entry['action'] ?? ''] ?? str_replace('_', ' ', $entry['action'] ?? 'Activity') }}</p>
                                <p class="mt-1 text-[11px] text-gray-400">
                                    {{ $entry['by_name'] ?? 'Staff' }}
                                    · {{ !empty($entry['at']) ? \Illuminate\Support\Carbon::parse($entry['at'])->format('M j, Y g:i A') : 'time unknown' }}
                                    @if(!empty($entry['period_label']))
                                        · {{ $entry['period_label'] }}
                                    @endif
                                </p>
                                @if(!empty($entry['state_after']))
                                    <p class="mt-1 text-[11px] text-gray-500">State: {{ str_replace('_', ' ', $entry['state_after']) }}</p>
                                @endif
                                @if(!empty($entry['due_date']))
                                    <p class="mt-1 text-[11px] text-gray-500">Due: {{ \Illuminate\Support\Carbon::parse($entry['due_date'])->format('M j, Y') }}</p>
                                @endif
                                @if(!empty($entry['period_start']) || !empty($entry['period_end']))
                                    <p class="mt-1 text-[11px] text-gray-500">
                                        Period:
                                        {{ !empty($entry['period_start']) ? \Illuminate\Support\Carbon::parse($entry['period_start'])->format('M j, Y') : '—' }}
                                        -
                                        {{ !empty($entry['period_end']) ? \Illuminate\Support\Carbon::parse($entry['period_end'])->format('M j, Y') : '—' }}
                                    </p>
                                @endif
                                @if(!empty($entry['owner_name']))
                                    <p class="mt-1 text-[11px] text-gray-500">Owner: {{ $entry['owner_name'] }}@if(!empty($entry['owner_role'])) · {{ str_replace('_', ' ', $entry['owner_role']) }}@endif</p>
                                @endif
                                @if(!empty($entry['checklist_item_label']))
                                    <p class="mt-1 text-[11px] text-gray-500">Input: {{ $entry['checklist_item_label'] }}</p>
                                @endif
                                @if(!empty($entry['checklist_name']))
                                    <p class="mt-1 text-[11px] text-gray-500">Checklist: {{ $entry['checklist_name'] }}</p>
                                @endif
                                @if(!empty($entry['note']))
                                    <p class="mt-1 text-[11px] text-gray-500">{{ $entry['note'] }}</p>
                                @endif
                            </div>
                        @empty
                            <p class="text-sm text-gray-400">No monthly close activity logged yet.</p>
                        @endforelse
                    </div>
                </div>
            @endif

            {{-- Tasks --}}
            @if($taxCase->tasks->count() > 0)
            <div class="backend-panel">
                <h3 class="font-semibold text-white mb-3">Tasks</h3>
                @foreach($taxCase->tasks as $task)
                <div class="flex items-center gap-2 py-1.5">
                    @if($task->is_completed)
                    <svg class="w-4 h-4 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    @else
                    <div class="w-4 h-4 rounded-full border border-gray-600"></div>
                    @endif
                    <span class="text-sm {{ $task->is_completed ? 'text-gray-500 line-through' : 'text-gray-300' }}">{{ $task->title }}</span>
                </div>
                @endforeach
            </div>
            @endif

            {{-- AI Runs --}}
            @if($taxCase->aiRuns->count() > 0)
            <div class="backend-panel">
                <h3 class="font-semibold text-white mb-3">AI Activity</h3>
                @foreach($taxCase->aiRuns->sortByDesc('created_at')->take(5) as $run)
                <div class="py-2 border-b border-gray-700/50 last:border-0">
                    <p class="text-xs text-gray-400">{{ $run->agent_type }}</p>
                    <p class="text-xs {{ $run->status === 'completed' ? 'text-green-400' : ($run->status === 'failed' ? 'text-red-400' : 'text-amber-400') }}">
                        {{ ucfirst($run->status) }} · {{ $run->duration_ms ? $run->duration_ms . 'ms' : '' }} · {{ $run->created_at->diffForHumans() }}
                    </p>
                </div>
                @endforeach
            </div>
            @endif
        </div>
    </div>
</div>
