<?php

namespace App\Livewire\Staff;

use App\Mail\CaseStatusChanged;
use App\Models\ChecklistItem;
use App\Models\TaxCase;
use App\Models\User;
use App\Services\Analytics\PlatformEventRecorder;
use App\Services\Cases\CaseReadinessService;
use App\Services\Staff\StaffQueueActionService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Livewire\Component;

class CaseShow extends Component
{
    public TaxCase $taxCase;
    public string $newStatus = '';
    public string $noteContent = '';
    public bool $noteInternal = true;
    public string $newMessageBody = '';
    public ?float $engagementFee = null;
    public string $paymentStatus = 'unpaid';
    public array $checklistSuggestions = [];
    public array $checklistSuggestionMeta = [];
    public array $checklistAuditTimeline = [];
    public string $bookkeepingActionNote = '';
    public string $bookkeepingRequestNote = '';
    public string $bookkeepingPeriodLabel = '';
    public string $bookkeepingPeriodStart = '';
    public string $bookkeepingPeriodEnd = '';
    public string $bookkeepingDueDate = '';
    public string $bookkeepingPeriodNote = '';
    public string $bookkeepingDueNote = '';
    public string $bookkeepingOwnerNote = '';

    public function mount(TaxCase $case): void
    {
        $this->taxCase = $case;
        $this->newStatus = $case->status;
        $this->engagementFee = $case->engagement_fee;
        $this->paymentStatus = $case->payment_status ?? 'unpaid';
        $this->loadChecklistSuggestionsFromMetadata();
        $this->loadBookkeepingControls();
    }

    public function updateBilling(): void
    {
        $this->validate([
            'engagementFee' => 'nullable|numeric|min:0',
            'paymentStatus' => 'required|in:unpaid,paid,waived',
        ]);

        $this->taxCase->update([
            'engagement_fee' => $this->engagementFee,
            'payment_status' => $this->paymentStatus,
        ]);

        $this->taxCase->refresh();
        session()->flash('billing_success', 'Billing ledger synced successfully.');
    }

    public function transitionStatus(): void
    {
        $oldStatus = $this->taxCase->status;

        $this->taxCase->transitionStatus($this->newStatus, auth()->id(), 'Manual status change');
        $this->taxCase->refresh();

        // Notify client if status actually changed and client has an email
        if ($oldStatus !== $this->newStatus && $this->taxCase->client?->email) {
            try {
                \Illuminate\Support\Facades\Mail::to($this->taxCase->client->email)
                    ->queue(new \App\Mail\CaseStatusChanged($this->taxCase, $oldStatus, $this->newStatus));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('CaseStatusChanged queue failed: ' . $e->getMessage());
            }
        }
    }

    public function assignPreparer(int $userId): void
    {
        app(StaffQueueActionService::class)->assignCaseRole(
            $this->taxCase,
            'preparer',
            $userId,
            auth()->user(),
            'Assigned from case detail.'
        );
    }

    public function assignReviewer(int $userId): void
    {
        app(StaffQueueActionService::class)->assignCaseRole(
            $this->taxCase,
            'reviewer',
            $userId,
            auth()->user(),
            'Assigned from case detail.'
        );
    }

    public function sendPortalInvitation(): void
    {
        $client = $this->taxCase->client;
        if (!$client || $client->portal_onboarded) return;

        $token = \Illuminate\Support\Facades\Password::broker()->createToken($client);
        $activationUrl = route('portal.activate', ['token' => $token, 'email' => $client->email]);

        \Illuminate\Support\Facades\Mail::to($client->email)->send(
            new \App\Mail\PortalInvitationMail($client, $this->taxCase, $activationUrl)
        );

        session()->flash('success', 'Portal invitation sent successfully.');
    }

    public function addNote(): void
    {
        if (empty(trim($this->noteContent))) return;

        $this->taxCase->notes()->create([
            'user_id' => auth()->id(),
            'content' => $this->noteContent,
            'is_internal' => $this->noteInternal,
        ]);

        $this->noteContent = '';
    }

    public function sendMessage(): void
    {
        if (empty(trim($this->newMessageBody))) return;

        $this->taxCase->communications()->create([
            'user_id' => $this->taxCase->client_id,
            'sent_by' => auth()->id(),
            'channel' => 'portal',
            'direction' => 'outbound',
            'subject' => 'Message regarding ' . $this->taxCase->case_number,
            'body' => $this->newMessageBody,
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        if ($this->taxCase->client?->email) {
            try {
                \Illuminate\Support\Facades\Mail::to($this->taxCase->client->email)
                    ->queue(new \App\Mail\NewStaffMessageMail($this->taxCase));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('NewStaffMessageMail queue failed: ' . $e->getMessage());
            }
        }

        $this->newMessageBody = '';
        
        // Refresh the relation cleanly so the frontend live-updates
        $this->taxCase->load('communications.sender');
    }

    public string $newChecklistItemName = '';

    public function requestDocument(): void
    {
        $this->validate([
            'newChecklistItemName' => 'required|string|max:255',
        ]);

        $checklist = $this->taxCase->checklists()->firstOrCreate(
            ['type' => 'documents', 'name' => 'Requested Documents'],
            ['description' => 'Documents required to complete your case']
        );

        $sortOrder = $checklist->items()->max('sort_order') + 1;

        $checklist->items()->create([
            'label' => $this->newChecklistItemName,
            'is_required' => true,
            'is_complete' => false,
            'sort_order' => $sortOrder,
        ]);

        $this->newChecklistItemName = '';
        $checklist->refreshCompletion();
        $this->taxCase->refresh();
        app(\App\Services\Documents\ChecklistSuggestionOrchestrator::class)
            ->markStale($this->taxCase->id, 'checklist_item_changed');
        session()->flash('checklist_success', 'Document requested successfully.');
    }

    public function startBookkeepingWork(): void
    {
        $this->recordBookkeepingAction('start_work');
    }

    public function requestBookkeepingDocs(): void
    {
        $this->recordBookkeepingAction('request_docs');
    }

    public function sendBookkeepingForReview(): void
    {
        $this->recordBookkeepingAction('send_for_review');
    }

    public function markBookkeepingReadyToClose(): void
    {
        $this->recordBookkeepingAction('mark_ready_to_close');
    }

    public function closeBookkeepingMonth(): void
    {
        $this->recordBookkeepingAction('close_month');
    }

    public function saveBookkeepingPeriod(): void
    {
        if (($this->taxCase->serviceType?->slug ?? null) !== 'bookkeeping') {
            session()->flash('bookkeeping_success', 'Bookkeeping controls are only available for bookkeeping cases.');
            return;
        }

        $this->validate([
            'bookkeepingPeriodLabel' => 'required|string|max:80',
            'bookkeepingPeriodStart' => 'nullable|date',
            'bookkeepingPeriodEnd' => 'nullable|date|after_or_equal:bookkeepingPeriodStart',
            'bookkeepingPeriodNote' => 'nullable|string|max:500',
        ]);

        $meta = $this->bookkeepingMeta();
        $periodLabel = trim($this->bookkeepingPeriodLabel);
        $note = trim($this->bookkeepingPeriodNote);

        $meta['service_period_label'] = $periodLabel;
        $meta['period_label'] = $periodLabel;
        $meta['service_period_start'] = $this->nullableDate($this->bookkeepingPeriodStart);
        $meta['service_period_end'] = $this->nullableDate($this->bookkeepingPeriodEnd);

        $this->persistBookkeepingMeta(
            $meta,
            'update_period',
            [
                'period_label' => $periodLabel,
                'period_start' => $meta['service_period_start'],
                'period_end' => $meta['service_period_end'],
            ],
            $note !== '' ? $note : null
        );

        $this->bookkeepingPeriodNote = '';
        session()->flash('bookkeeping_success', 'Bookkeeping period updated.');
    }

    public function saveBookkeepingDueDate(): void
    {
        if (($this->taxCase->serviceType?->slug ?? null) !== 'bookkeeping') {
            session()->flash('bookkeeping_success', 'Bookkeeping controls are only available for bookkeeping cases.');
            return;
        }

        $this->validate([
            'bookkeepingDueDate' => 'required|date',
            'bookkeepingDueNote' => 'nullable|string|max:500',
        ]);

        $meta = $this->bookkeepingMeta();
        $dueDate = $this->nullableDate($this->bookkeepingDueDate);
        $note = trim($this->bookkeepingDueNote);

        $meta['due_date'] = $dueDate;
        $meta['close_due_date'] = $dueDate;

        $this->persistBookkeepingMeta(
            $meta,
            'update_due_date',
            [
                'due_date' => $dueDate,
                'period_label' => $meta['service_period_label'] ?? $meta['period_label'] ?? null,
            ],
            $note !== '' ? $note : null
        );

        $this->bookkeepingDueNote = '';
        session()->flash('bookkeeping_success', 'Bookkeeping due date updated.');
    }

    public function confirmBookkeepingOwner(): void
    {
        try {
            app(StaffQueueActionService::class)->confirmBookkeepingOwner(
                $this->taxCase,
                auth()->user(),
                $this->bookkeepingOwnerNote
            );
        } catch (\RuntimeException $exception) {
            session()->flash('bookkeeping_success', $exception->getMessage());
            return;
        }

        $this->bookkeepingOwnerNote = '';
        $this->loadBookkeepingControls();
        session()->flash('bookkeeping_success', 'Monthly owner confirmed.');
    }

    public function syncBookkeepingMonthlyChecklist(): void
    {
        if (($this->taxCase->serviceType?->slug ?? null) !== 'bookkeeping') {
            session()->flash('bookkeeping_success', 'Bookkeeping controls are only available for bookkeeping cases.');
            return;
        }

        $checklist = app(\App\Services\Bookkeeping\BookkeepingMonthlyChecklistService::class)
            ->syncForActivePeriod($this->taxCase, auth()->id());

        $bookkeeping = $this->bookkeepingMeta();
        $periodLabel = $bookkeeping['service_period_label'] ?? $bookkeeping['period_label'] ?? now()->format('F Y');

        $this->persistBookkeepingMeta(
            $bookkeeping,
            'sync_monthly_checklist',
            [
                'period_label' => $periodLabel,
                'checklist_id' => $checklist->id,
                'checklist_name' => $checklist->name,
                'item_count' => $checklist->items()->count(),
            ],
            'Monthly checklist synced for active bookkeeping period.'
        );

        session()->flash('bookkeeping_success', 'Monthly checklist synced for active period.');
    }

    public function markBookkeepingInputReceived(int $itemId): void
    {
        $this->toggleBookkeepingInputState($itemId, true);
    }

    public function markBookkeepingInputPending(int $itemId): void
    {
        $this->toggleBookkeepingInputState($itemId, false);
    }

    public function requestBookkeepingInput(int $itemId): void
    {
        $this->updateBookkeepingRequestLoop($itemId, 'request_input');
    }

    public function remindBookkeepingInput(int $itemId): void
    {
        $this->updateBookkeepingRequestLoop($itemId, 'remind_input');
    }

    public function resolveBookkeepingInputRequest(int $itemId): void
    {
        $this->updateBookkeepingRequestLoop($itemId, 'resolve_request');
    }

    public function refreshChecklistSuggestions(): void
    {
        $suggestions = app(\App\Services\Documents\ChecklistSuggestionOrchestrator::class)
            ->refresh($this->taxCase->id, auth()->id());
        $this->taxCase->refresh();

        $this->checklistSuggestions = $suggestions;
        $this->loadChecklistSuggestionsFromMetadata();
        session()->flash('checklist_success', 'Checklist match suggestions refreshed.');
    }

    public function confirmChecklistSuggestion(int $itemId, string $expectedVersion = '', ?string $reasonCode = null, ?string $note = null): void
    {
        $this->taxCase->refresh();
        $meta = $this->taxCase->metadata ?? [];

        if (($meta['checklist_match_suggestions_meta']['state'] ?? 'stale') !== 'fresh') {
            $this->logActionBlock('stale_suggestion_on_confirm', $itemId, (int) ($currentSuggestion['document_id'] ?? 0), 'confirm');
            session()->flash('checklist_success', 'Suggestion is stale. Refresh suggestions before confirming.');
            return;
        }

        $currentSuggestion = $meta['checklist_match_suggestions']['items'][(string) $itemId] ?? null;
        if (!is_array($currentSuggestion)) {
            session()->flash('checklist_success', 'No valid suggestion found for this item.');
            return;
        }

        $currentVersion = $this->suggestionVersion($currentSuggestion, $meta, $itemId);
        if ($expectedVersion === '' || $currentVersion !== $expectedVersion) {
            $this->logActionBlock('version_mismatch_on_confirm', $itemId, (int) ($currentSuggestion['document_id'] ?? 0), 'confirm');
            session()->flash('checklist_success', 'Suggestion changed since load. Refresh required before confirming.');
            return;
        }

        if ($reasonCode !== null && !$this->isValidReasonCode($reasonCode)) {
            session()->flash('checklist_success', 'Invalid reason code selected.');
            return;
        }

        $item = ChecklistItem::where('id', $itemId)
            ->whereHas('checklist', function ($q) {
                $q->where('case_id', $this->taxCase->id);
            })
            ->firstOrFail();

        if ($item->is_complete) {
            session()->flash('checklist_success', 'Checklist item is already complete.');
            return;
        }

        $suggestion = $currentSuggestion;

        if (!is_array($suggestion) || empty($suggestion['document_id'])) {
            session()->flash('checklist_success', 'No valid suggestion found for this item.');
            return;
        }

        $doc = $this->taxCase->documents()->where('id', $suggestion['document_id'])->first();
        if (!$doc) {
            session()->flash('checklist_success', 'Suggested document is no longer available.');
            return;
        }

        $item->markComplete($doc->id);

        $history = $meta['checklist_match_confirmations'] ?? [];
        if (!is_array($history)) {
            $history = [];
        }

        $history[] = [
            'at' => now()->toIso8601String(),
            'by_user_id' => auth()->id(),
            'by_name' => auth()->user()?->name,
            'checklist_item_id' => $item->id,
            'document_id' => $doc->id,
            'suggestion_state' => $suggestion['state'] ?? null,
            'suggestion_confidence' => $suggestion['confidence'] ?? null,
            'reason_code' => $reasonCode,
            'note' => is_string($note) && trim($note) !== '' ? trim($note) : null,
        ];

        $meta['checklist_match_confirmations'] = $history;
        $this->taxCase->update(['metadata' => $meta]);
        app(PlatformEventRecorder::class)->recordForModel('document.review_confirmed', $doc, [
            'module' => 'document_intelligence',
            'metadata' => [
                'case_id' => $this->taxCase->id,
                'checklist_item_id' => $item->id,
                'checklist_item_label' => $item->label,
                'source' => 'staff_case_show',
                'reason_code' => $reasonCode,
                'note' => is_string($note) && trim($note) !== '' ? trim($note) : null,
                'suggestion_state' => $suggestion['state'] ?? null,
                'suggestion_confidence' => $suggestion['confidence'] ?? null,
            ],
        ]);

        $this->taxCase->refresh();
        $this->refreshChecklistSuggestions();
        session()->flash('checklist_success', 'Checklist item marked complete from reviewed suggestion.');
    }

    private function loadChecklistSuggestionsFromMetadata(): void
    {
        $meta = $this->taxCase->metadata ?? [];
        $stored = $meta['checklist_match_suggestions'] ?? null;
        $this->checklistSuggestions = is_array($stored) ? $stored : [
            'rule_version' => 'v1',
            'generated_at' => null,
            'items' => [],
        ];

        $storedMeta = $meta['checklist_match_suggestions_meta'] ?? null;
        $this->checklistSuggestionMeta = is_array($storedMeta) ? $storedMeta : [
            'state' => 'stale',
            'last_generated_at' => $this->checklistSuggestions['generated_at'] ?? null,
            'stale_since' => null,
            'last_trigger_reason' => null,
            'last_trigger_at' => null,
            'stale_reasons' => [],
            'last_refreshed_by' => null,
        ];

        $this->loadChecklistAuditTimeline();
    }

    private function suggestionVersion(array $suggestion, array $meta, int $itemId): string
    {
        if (!empty($suggestion['_version']) && is_string($suggestion['_version'])) {
            return $suggestion['_version'];
        }

        return hash('sha256', json_encode([
            'item_id' => (string) $itemId,
            'generated_at' => $meta['checklist_match_suggestions']['generated_at'] ?? null,
            'rule_version' => $meta['checklist_match_suggestions']['rule_version'] ?? 'v1',
            'suggestion' => $suggestion,
        ], JSON_UNESCAPED_UNICODE));
    }

    private function loadChecklistAuditTimeline(): void
    {
        $meta = $this->taxCase->metadata ?? [];
        $suggestions = $meta['checklist_match_suggestions']['items'] ?? [];
        $generatedAt = $meta['checklist_match_suggestions']['generated_at'] ?? null;
        $confirmations = is_array($meta['checklist_match_confirmations'] ?? null) ? $meta['checklist_match_confirmations'] : [];
        $rejections = is_array($meta['checklist_match_rejections'] ?? null) ? $meta['checklist_match_rejections'] : [];

        $timeline = [];

        foreach ($suggestions as $itemId => $suggestion) {
            if (!is_array($suggestion)) {
                continue;
            }

            if ($generatedAt) {
                $timeline[(string) $itemId][] = [
                    'event' => 'suggestion_generated',
                    'at' => $generatedAt,
                    'by_name' => 'System',
                    'reason_code' => null,
                    'note' => null,
                    'summary' => 'Suggestion generated',
                ];
            }
        }

        foreach ($confirmations as $entry) {
            $itemId = (string) ($entry['checklist_item_id'] ?? '');
            if ($itemId === '') {
                continue;
            }
            $timeline[$itemId][] = [
                'event' => 'confirmed',
                'at' => $entry['at'] ?? null,
                'by_name' => $entry['by_name'] ?? 'Staff',
                'reason_code' => $entry['reason_code'] ?? null,
                'note' => $entry['note'] ?? null,
                'summary' => 'Suggestion confirmed',
            ];
        }

        foreach ($rejections as $entry) {
            $itemId = (string) ($entry['checklist_item_id'] ?? '');
            if ($itemId === '') {
                continue;
            }
            $timeline[$itemId][] = [
                'event' => 'rejected',
                'at' => $entry['at'] ?? null,
                'by_name' => $entry['by_name'] ?? 'Staff',
                'reason_code' => $entry['reason_code'] ?? null,
                'note' => $entry['note'] ?? null,
                'summary' => 'Suggestion rejected',
            ];
        }

        foreach ($timeline as $itemId => $events) {
            usort($events, function ($a, $b) {
                return strcmp((string) ($b['at'] ?? ''), (string) ($a['at'] ?? ''));
            });
            $timeline[$itemId] = array_slice($events, 0, 4);
        }

        $this->checklistAuditTimeline = $timeline;
    }

    private function isValidReasonCode(?string $reasonCode): bool
    {
        if (!is_string($reasonCode) || trim($reasonCode) === '') {
            return false;
        }

        return array_key_exists($reasonCode, $this->reviewReasonCodes());
    }

    private function reviewReasonCodes(): array
    {
        return [
            'doc_type_mismatch' => 'Document type mismatch',
            'insufficient_quality' => 'Insufficient extraction quality',
            'wrong_tax_year' => 'Wrong tax year',
            'duplicate_or_old_doc' => 'Duplicate or older version',
            'incomplete_document' => 'Incomplete document',
            'manual_override_needed' => 'Manual override needed',
            'other' => 'Other',
        ];
    }

    private function logActionBlock(string $reason, int $itemId, int $documentId, string $action): void
    {
        $meta = $this->taxCase->metadata ?? [];
        $blocks = $meta['checklist_match_action_blocks'] ?? [];
        if (!is_array($blocks)) {
            $blocks = [];
        }

        $blocks[] = [
            'at' => now()->toIso8601String(),
            'by_user_id' => auth()->id(),
            'by_name' => auth()->user()?->name,
            'action' => $action,
            'reason' => $reason,
            'checklist_item_id' => $itemId,
            'document_id' => $documentId,
            'source' => 'staff_case_show',
        ];

        $meta['checklist_match_action_blocks'] = array_slice($blocks, -500);
        $this->taxCase->update(['metadata' => $meta]);
    }

    private function recordBookkeepingAction(string $action): void
    {
        if (($this->taxCase->serviceType?->slug ?? null) !== 'bookkeeping') {
            session()->flash('bookkeeping_success', 'Bookkeeping controls are only available for bookkeeping cases.');
            return;
        }

        $stateMap = [
            'start_work' => 'in_progress',
            'request_docs' => 'waiting_for_docs',
            'send_for_review' => 'review',
            'mark_ready_to_close' => 'ready_to_close',
            'close_month' => 'closed',
        ];

        $bookkeeping = $this->bookkeepingMeta();
        $periodLabel = $bookkeeping['service_period_label'] ?? $bookkeeping['period_label'] ?? now()->format('F Y');
        $stateBefore = is_string($bookkeeping['workflow_state'] ?? null) ? $bookkeeping['workflow_state'] : null;
        $note = trim($this->bookkeepingActionNote);
        $stateAfter = $stateMap[$action] ?? $stateBefore;
        $bookkeeping['workflow_state'] = $stateAfter;

        if ($action === 'close_month') {
            $bookkeeping['last_closed_at'] = now()->toIso8601String();
            $bookkeeping['last_closed_by_user_id'] = auth()->id();
            $bookkeeping['last_closed_by_name'] = auth()->user()?->name;
            $bookkeeping['last_closed_period_label'] = $periodLabel;
        }

        $this->persistBookkeepingMeta(
            $bookkeeping,
            $action,
            ['period_label' => $periodLabel, 'state_before' => $stateBefore],
            $note !== '' ? $note : null,
            $stateAfter
        );

        $eventType = match ($action) {
            'start_work' => 'bookkeeping.start_work',
            'request_docs' => 'bookkeeping.request_docs',
            'send_for_review' => 'bookkeeping.sent_for_review',
            'mark_ready_to_close' => 'bookkeeping.ready_to_close',
            'close_month' => 'bookkeeping.month_closed',
            default => null,
        };

        if ($eventType) {
            app(PlatformEventRecorder::class)->recordForModel($eventType, $this->taxCase, [
                'module' => 'bookkeeping',
                'metadata' => [
                    'period_label' => $periodLabel,
                    'state_before' => $stateBefore,
                    'state_after' => $stateAfter,
                    'note' => $note !== '' ? $note : null,
                ],
            ]);
        }

        $this->bookkeepingActionNote = '';
        session()->flash('bookkeeping_success', 'Bookkeeping action logged.');
    }

    public function bookkeepingActionLabels(): array
    {
        return [
            'start_work' => 'Started work',
            'request_docs' => 'Requested docs',
            'send_for_review' => 'Sent for review',
            'mark_ready_to_close' => 'Marked ready to close',
            'close_month' => 'Closed month',
            'update_period' => 'Updated period',
            'update_due_date' => 'Updated due date',
            'confirm_owner' => 'Confirmed monthly owner',
            'sync_monthly_checklist' => 'Synced monthly checklist',
            'mark_input_received' => 'Marked input received',
            'mark_input_pending' => 'Marked input pending',
            'request_input' => 'Requested input',
            'remind_input' => 'Logged reminder',
            'resolve_request' => 'Resolved request',
            'portal_upload_linked' => 'Portal upload linked',
            'confirm_upload' => 'Confirmed upload',
            'reject_upload' => 'Rejected upload',
        ];
    }

    private function bookkeepingMeta(): array
    {
        $meta = is_array($this->taxCase->metadata ?? null) ? $this->taxCase->metadata : [];

        return is_array($meta['bookkeeping'] ?? null) ? $meta['bookkeeping'] : [];
    }

    private function persistBookkeepingMeta(array $bookkeeping, string $action, array $context = [], ?string $note = null, ?string $stateAfter = null): void
    {
        $meta = is_array($this->taxCase->metadata ?? null) ? $this->taxCase->metadata : [];
        $history = is_array($bookkeeping['history'] ?? null) ? $bookkeeping['history'] : [];
        $currentState = is_string($bookkeeping['workflow_state'] ?? null) ? $bookkeeping['workflow_state'] : null;
        $periodLabel = $context['period_label'] ?? $bookkeeping['service_period_label'] ?? $bookkeeping['period_label'] ?? now()->format('F Y');
        $stateBefore = $context['state_before'] ?? $currentState;
        unset($context['state_before']);

        $entry = array_merge([
            'action' => $action,
            'at' => now()->toIso8601String(),
            'by_user_id' => auth()->id(),
            'by_name' => auth()->user()?->name,
            'note' => $note,
            'period_label' => $periodLabel,
            'state_before' => $stateBefore,
            'state_after' => $stateAfter ?? $currentState,
        ], $context);

        $history[] = $entry;

        $bookkeeping['last_action'] = [
            'action' => $action,
            'at' => $entry['at'],
            'by_user_id' => $entry['by_user_id'],
            'by_name' => $entry['by_name'],
            'note' => $entry['note'],
            'period_label' => $periodLabel,
        ];
        $bookkeeping['last_activity_at'] = $entry['at'];
        $bookkeeping['history'] = array_slice($history, -200);

        $meta['bookkeeping'] = $bookkeeping;
        $this->taxCase->update(['metadata' => $meta]);
        $this->taxCase->refresh();
        $this->loadBookkeepingControls();
    }

    private function loadBookkeepingControls(): void
    {
        if (($this->taxCase->serviceType?->slug ?? null) !== 'bookkeeping') {
            return;
        }

        $bookkeeping = $this->bookkeepingMeta();

        $this->bookkeepingPeriodLabel = (string) ($bookkeeping['service_period_label']
            ?? $bookkeeping['period_label']
            ?? now()->format('F Y'));
        $this->bookkeepingPeriodStart = $this->nullableDate($bookkeeping['service_period_start'] ?? $bookkeeping['period_start'] ?? null) ?? '';
        $this->bookkeepingPeriodEnd = $this->nullableDate($bookkeeping['service_period_end'] ?? $bookkeeping['period_end'] ?? null) ?? '';
        $this->bookkeepingDueDate = $this->nullableDate($bookkeeping['due_date'] ?? $bookkeeping['close_due_date'] ?? null) ?? '';
    }

    private function toggleBookkeepingInputState(int $itemId, bool $complete): void
    {
        if (($this->taxCase->serviceType?->slug ?? null) !== 'bookkeeping') {
            session()->flash('bookkeeping_success', 'Bookkeeping controls are only available for bookkeeping cases.');
            return;
        }

        $item = ChecklistItem::where('id', $itemId)
            ->whereHas('checklist', function ($query) {
                $query->where('case_id', $this->taxCase->id)
                    ->where('type', 'bookkeeping_monthly');
            })
            ->firstOrFail();

        if ($complete) {
            $item->markComplete();
        } else {
            $item->update([
                'is_complete' => false,
                'completed_by_document_id' => null,
                'completed_at' => null,
            ]);
            $item->checklist->refreshCompletion();
        }

        $bookkeeping = $this->bookkeepingMeta();
        $periodLabel = $bookkeeping['service_period_label'] ?? $bookkeeping['period_label'] ?? now()->format('F Y');

        $this->persistBookkeepingMeta(
            $bookkeeping,
            $complete ? 'mark_input_received' : 'mark_input_pending',
            [
                'period_label' => $periodLabel,
                'checklist_item_id' => $item->id,
                'checklist_item_label' => $item->label,
            ],
            null
        );

        $this->syncBookkeepingRequestItemState($item->id, $item->label, $periodLabel, $complete ? 'resolved' : 'missing');

        session()->flash('bookkeeping_success', $complete ? 'Monthly input marked received.' : 'Monthly input reopened as missing.');
    }

    private function updateBookkeepingRequestLoop(int $itemId, string $action): void
    {
        if (($this->taxCase->serviceType?->slug ?? null) !== 'bookkeeping') {
            session()->flash('bookkeeping_success', 'Bookkeeping controls are only available for bookkeeping cases.');
            return;
        }

        $item = ChecklistItem::where('id', $itemId)
            ->whereHas('checklist', function ($query) {
                $query->where('case_id', $this->taxCase->id)
                    ->where('type', 'bookkeeping_monthly');
            })
            ->firstOrFail();

        $bookkeeping = $this->bookkeepingMeta();
        $periodLabel = $bookkeeping['service_period_label'] ?? $bookkeeping['period_label'] ?? now()->format('F Y');
        $note = trim($this->bookkeepingRequestNote);
        $requestLoop = is_array($bookkeeping['request_loop'] ?? null) ? $bookkeeping['request_loop'] : [];
        $requestItems = is_array($requestLoop['items'] ?? null) ? $requestLoop['items'] : [];
        $existing = is_array($requestItems[(string) $itemId] ?? null) ? $requestItems[(string) $itemId] : [];

        $entry = [
            'checklist_item_id' => $item->id,
            'label' => $item->label,
            'period_label' => $periodLabel,
            'status' => $existing['status'] ?? 'missing',
            'requested_at' => $existing['requested_at'] ?? null,
            'requested_by_user_id' => $existing['requested_by_user_id'] ?? null,
            'requested_by_name' => $existing['requested_by_name'] ?? null,
            'reminder_count' => (int) ($existing['reminder_count'] ?? 0),
            'last_reminded_at' => $existing['last_reminded_at'] ?? null,
            'last_reminded_by_user_id' => $existing['last_reminded_by_user_id'] ?? null,
            'last_reminded_by_name' => $existing['last_reminded_by_name'] ?? null,
            'resolved_at' => $existing['resolved_at'] ?? null,
            'resolved_by_user_id' => $existing['resolved_by_user_id'] ?? null,
            'resolved_by_name' => $existing['resolved_by_name'] ?? null,
            'last_note' => $existing['last_note'] ?? null,
        ];

        if ($action === 'request_input') {
            $entry['status'] = 'requested';
            $entry['requested_at'] = now()->toIso8601String();
            $entry['requested_by_user_id'] = auth()->id();
            $entry['requested_by_name'] = auth()->user()?->name;
            $entry['last_note'] = $note !== '' ? $note : null;
            $flash = 'Missing input request logged.';
        } elseif ($action === 'remind_input') {
            $entry['status'] = 'chased';
            $entry['reminder_count'] = ((int) ($entry['reminder_count'] ?? 0)) + 1;
            $entry['last_reminded_at'] = now()->toIso8601String();
            $entry['last_reminded_by_user_id'] = auth()->id();
            $entry['last_reminded_by_name'] = auth()->user()?->name;
            $entry['last_note'] = $note !== '' ? $note : null;
            $flash = 'Reminder/chase logged.';
        } else {
            $entry['status'] = 'resolved';
            $entry['resolved_at'] = now()->toIso8601String();
            $entry['resolved_by_user_id'] = auth()->id();
            $entry['resolved_by_name'] = auth()->user()?->name;
            $entry['last_note'] = $note !== '' ? $note : null;
            $flash = 'Input request marked resolved.';
        }

        $requestItems[(string) $itemId] = $entry;
        $requestLoop['period_label'] = $periodLabel;
        $requestLoop['items'] = $requestItems;
        $bookkeeping['request_loop'] = $requestLoop;

        $this->persistBookkeepingMeta(
            $bookkeeping,
            $action,
            [
                'period_label' => $periodLabel,
                'checklist_item_id' => $item->id,
                'checklist_item_label' => $item->label,
                'request_status' => $entry['status'],
                'reminder_count' => $entry['reminder_count'],
            ],
            $note !== '' ? $note : null
        );

        $eventType = match ($action) {
            'request_input' => 'bookkeeping.request_input',
            'remind_input' => 'bookkeeping.remind_input',
            'resolve_request' => 'bookkeeping.request_resolved',
            default => null,
        };

        if ($eventType) {
            app(PlatformEventRecorder::class)->recordForModel($eventType, $this->taxCase, [
                'module' => 'bookkeeping',
                'metadata' => [
                    'period_label' => $periodLabel,
                    'checklist_item_id' => $item->id,
                    'checklist_item_label' => $item->label,
                    'request_status' => $entry['status'],
                    'reminder_count' => $entry['reminder_count'],
                    'note' => $note !== '' ? $note : null,
                ],
            ]);
        }

        $this->bookkeepingRequestNote = '';
        session()->flash('bookkeeping_success', $flash);
    }

    private function syncBookkeepingRequestItemState(int $itemId, string $label, string $periodLabel, string $status): void
    {
        $meta = is_array($this->taxCase->metadata ?? null) ? $this->taxCase->metadata : [];
        $bookkeeping = is_array($meta['bookkeeping'] ?? null) ? $meta['bookkeeping'] : [];
        $requestLoop = is_array($bookkeeping['request_loop'] ?? null) ? $bookkeeping['request_loop'] : [];
        $items = is_array($requestLoop['items'] ?? null) ? $requestLoop['items'] : [];
        $existing = is_array($items[(string) $itemId] ?? null) ? $items[(string) $itemId] : [];

        $updated = array_merge($existing, [
            'checklist_item_id' => $itemId,
            'label' => $label,
            'period_label' => $periodLabel,
            'status' => $status,
            'last_note' => $existing['last_note'] ?? null,
            'reminder_count' => (int) ($existing['reminder_count'] ?? 0),
        ]);

        if ($status === 'resolved') {
            $updated['resolved_at'] = now()->toIso8601String();
            $updated['resolved_by_user_id'] = auth()->id();
            $updated['resolved_by_name'] = auth()->user()?->name;
        } elseif ($status === 'missing') {
            $updated['resolved_at'] = null;
            $updated['resolved_by_user_id'] = null;
            $updated['resolved_by_name'] = null;
            if (!in_array($updated['status'] ?? '', ['requested', 'chased'], true)) {
                $updated['status'] = 'missing';
            }
        }

        $items[(string) $itemId] = $updated;
        $requestLoop['period_label'] = $periodLabel;
        $requestLoop['items'] = $items;
        $bookkeeping['request_loop'] = $requestLoop;
        $meta['bookkeeping'] = $bookkeeping;

        $this->taxCase->update(['metadata' => $meta]);
        $this->taxCase->refresh();
        $this->loadBookkeepingControls();
    }

    private function nullableDate(mixed $value): ?string
    {
        if ($value instanceof Carbon) {
            return $value->toDateString();
        }

        if (is_string($value) && trim($value) !== '') {
            try {
                return Carbon::parse($value)->toDateString();
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    public function render()
    {
        $this->taxCase->load([
            'serviceType', 'client', 'assignedPreparer', 'assignedReviewer',
            'documents.category', 'checklists.items', 'notes.user',
            'tasks', 'statusHistory', 'aiRuns', 'lead', 'communications.sender',
        ]);

        $this->loadChecklistSuggestionsFromMetadata();

        $readiness = app(CaseReadinessService::class)->evaluate($this->taxCase);
        $bookkeepingChecklistSummary = null;
        $bookkeepingWorkbench = null;
        if (($this->taxCase->serviceType?->slug ?? null) === 'bookkeeping') {
            $bookkeepingChecklistSummary = app(\App\Services\Bookkeeping\BookkeepingMonthlyChecklistService::class)->summarizeForCase($this->taxCase);
            $bookkeepingWorkbench = app(\App\Services\Bookkeeping\BookkeepingCommandCenterService::class)->evaluate($this->taxCase);
        }

        return view('livewire.staff.case-show', [
            'preparers' => User::role(['Preparer', 'Staff', 'Admin'])->get(),
            'reviewers' => User::role(['Reviewer', 'Admin'])->get(),
            'statuses' => ['intake', 'documents_pending', 'organizing', 'in_preparation', 'quality_check', 'in_review', 'client_review', 'revisions', 'approved', 'filing', 'filed', 'completed'],
            'readiness' => $readiness,
            'bookkeepingActionLabels' => $this->bookkeepingActionLabels(),
            'bookkeepingChecklistSummary' => $bookkeepingChecklistSummary,
            'bookkeepingWorkbench' => $bookkeepingWorkbench,
        ]);
    }
}
