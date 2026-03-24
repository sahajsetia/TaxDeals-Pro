<?php

namespace App\Livewire\Staff;

use App\Models\Lead;
use App\Models\TaxCase;
use App\Models\User;
use App\Services\Analytics\PlatformEventRecorder;
use App\Services\Leads\LeadOperationsAdvisor;
use App\Services\Staff\StaffQueueActionService;
use Carbon\Carbon;
use Livewire\Component;

class LeadShow extends Component
{
    public Lead $lead;
    public string $newStatus = '';
    public ?int $assignToId = null;
    public bool $showOverrideForm = false;
    public int $overrideScore = 50;
    public string $overrideUrgency = 'medium';
    public string $overrideNotes = '';
    public string $overrideReason = '';
    public string $assignmentNote = '';
    public string $firstTouchChannel = 'phone';
    public string $firstTouchNote = '';
    public string $followUpDueAt = '';
    public string $followUpNote = '';
    public string $handoffTargetRole = 'Senior Tax Prep';
    public string $handoffNote = '';
    public string $handoffAckNote = '';

    public function mount(Lead $lead): void
    {
        $this->lead = $lead;
        $this->newStatus = $lead->status;
        $this->assignToId = $lead->assigned_to;
    }

    public function updateStatus(): void
    {
        $allowed = ['new', 'contacted', 'qualified', 'unqualified', 'converted', 'lost'];
        if (!in_array($this->newStatus, $allowed)) {
            $this->addError('newStatus', 'Invalid status.');
            return;
        }

        $this->lead->update(['status' => $this->newStatus]);
        session()->flash('message', 'Status updated.');
    }

    public function assignLead(): void
    {
        if ((int) ($this->lead->assigned_to ?? 0) === (int) ($this->assignToId ?? 0)) {
            session()->flash('message', 'Lead owner unchanged.');
            return;
        }

        try {
            app(StaffQueueActionService::class)->assignLead(
                $this->lead,
                $this->assignToId,
                auth()->user(),
                $this->assignmentNote
            );
        } catch (\RuntimeException $exception) {
            $this->addError('assignToId', $exception->getMessage());
            return;
        }

        $this->assignmentNote = '';
        session()->flash('message', 'Lead assignment updated.');
    }

    public function rescoreLead(): void
    {
        $meta = $this->lead->metadata ?? [];
        if (!empty($meta['manual_override']) && is_array($meta['manual_override'])) {
            $meta['manual_override']['active'] = false;
            $meta['manual_override']['deactivated_at'] = now()->toIso8601String();
            $meta['manual_override']['deactivated_by'] = auth()->id();
            $meta['manual_override']['deactivated_reason'] = 'AI rescore requested';
        }

        $this->lead->update([
            'score' => 50,
            'urgency' => 'medium',
            'ai_notes' => null,
            'recommended_action' => null,
            'metadata' => $meta,
        ]);

        \App\Jobs\ProcessLeadScoring::dispatch($this->lead);
        session()->flash('message', 'AI Scoring has been queued in the background. Please refresh in a few moments.');
    }

    public function openOverrideForm(): void
    {
        $this->overrideScore = (int) ($this->lead->score ?? 50);
        $this->overrideUrgency = $this->lead->urgency ?? 'medium';
        $this->overrideNotes = (string) ($this->lead->ai_notes ?? '');
        $this->overrideReason = '';
        $this->showOverrideForm = true;
    }

    public function cancelOverrideForm(): void
    {
        $this->showOverrideForm = false;
        $this->resetErrorBag();
    }

    public function saveManualOverride(): void
    {
        $this->validate([
            'overrideScore' => 'required|integer|min:1|max:100',
            'overrideUrgency' => 'required|in:low,medium,high,critical',
            'overrideNotes' => 'required|string|min:3|max:4000',
            'overrideReason' => 'nullable|string|max:1000',
        ]);

        $meta = $this->lead->metadata ?? [];

        if (!array_key_exists('ai_analysis_original', $meta) && isset($meta['ai_analysis'])) {
            $meta['ai_analysis_original'] = $meta['ai_analysis'];
        }

        $history = $meta['manual_override_history'] ?? [];
        if (!is_array($history)) {
            $history = [];
        }

        $history[] = [
            'at' => now()->toIso8601String(),
            'by_user_id' => auth()->id(),
            'by_name' => auth()->user()?->name,
            'reason' => trim($this->overrideReason) !== '' ? trim($this->overrideReason) : null,
            'previous' => [
                'score' => $this->lead->score,
                'urgency' => $this->lead->urgency,
                'ai_notes' => $this->lead->ai_notes,
            ],
            'new' => [
                'score' => $this->overrideScore,
                'urgency' => $this->overrideUrgency,
                'ai_notes' => trim($this->overrideNotes),
            ],
            'ai_snapshot' => $meta['ai_analysis'] ?? null,
        ];

        $meta['manual_override_history'] = $history;
        $meta['manual_override'] = [
            'active' => true,
            'at' => now()->toIso8601String(),
            'by_user_id' => auth()->id(),
            'by_name' => auth()->user()?->name,
            'reason' => trim($this->overrideReason) !== '' ? trim($this->overrideReason) : null,
            'fields' => ['score', 'urgency', 'ai_notes'],
        ];

        $this->lead->update([
            'score' => $this->overrideScore,
            'urgency' => $this->overrideUrgency,
            'ai_notes' => trim($this->overrideNotes),
            'metadata' => $meta,
        ]);

        $this->lead->refresh();
        $this->showOverrideForm = false;
        session()->flash('message', 'Lead scoring manually overridden. Original AI output has been preserved in metadata.');
    }

    public function convertToCase(): void
    {
        if ($this->lead->status === 'converted') {
            $this->addError('conversion', 'This lead has already been converted.');
            return;
        }

        if (!$this->lead->service_type_id) {
            $this->addError('conversion', 'Cannot convert: no service type assigned.');
            return;
        }

        if (empty($this->lead->email)) {
            $this->addError('conversion', 'Cannot convert to Client: Lead has no email address.');
            return;
        }

        // Determine tax year: use current year if after April 15, otherwise prior year
        $taxYear = now()->month > 4 ? now()->year : now()->year - 1;

        // 1. Silent Provisioning (User Lookup/Creation)
        $email = strtolower(trim($this->lead->email));
        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => trim($this->lead->first_name . ' ' . $this->lead->last_name),
                'phone' => $this->lead->phone,
                'password' => \Illuminate\Support\Facades\Hash::make(\Illuminate\Support\Str::random(16)),
            ]
        );

        // 2. Role Assignment
        if (!$user->hasRole('Client')) {
            $user->assignRole('Client');
        }

        // 3. TaxCase Creation linked to the Client
        $case = TaxCase::create([
            'client_id' => $user->id,
            'lead_id' => $this->lead->id,
            'service_type_id' => $this->lead->service_type_id,
            'status' => 'intake',
            'tax_year' => $taxYear,
        ]);

        // Securely hand off uploaded documents from Lead metadata to formal TaxCase Documents
        $uploadedDocs = $this->lead->metadata['uploaded_documents'] ?? [];
        if (!empty($uploadedDocs) && is_array($uploadedDocs)) {
            foreach ($uploadedDocs as $docInfo) {
                if (isset($docInfo['stored_path'])) {
                    $doc = \App\Models\Document::firstOrCreate([
                        'case_id' => $case->id,
                        'stored_path' => $docInfo['stored_path'],
                    ], [
                        // The lead has no User ID yet, so the converting Staff member becomes the uploader
                        'uploaded_by' => auth()->id(), 
                        'original_filename' => $docInfo['original_name'] ?? 'Refund Estimate File',
                        'mime_type' => $docInfo['mime_type'] ?? 'application/octet-stream',
                        'file_size' => $docInfo['size'] ?? 0,
                        'status' => 'uploaded',
                    ]);

                    if ($doc->wasRecentlyCreated) {
                        $doc->markExtractionPending();
                        dispatch(new \App\Jobs\ExtractDocumentTextJob($doc));
                        app(\App\Services\Documents\ChecklistSuggestionOrchestrator::class)
                            ->markStale($case->id, 'document_uploaded');
                    }
                }
            }
        }

        $this->lead->update([
            'status' => 'converted',
            'converted_to_client_id' => $user->id,
        ]);

        app(PlatformEventRecorder::class)->recordForModel('lead.converted', $this->lead, [
            'module' => 'lead_conversion',
            'metadata' => [
                'case_id' => $case->id,
                'case_number' => $case->case_number,
                'client_id' => $user->id,
                'service_type_id' => $this->lead->service_type_id,
                'transferred_document_count' => is_array($uploadedDocs) ? count($uploadedDocs) : 0,
            ],
        ]);

        $this->redirect(route('staff.cases.show', $case));
    }

    public function logFirstTouchMade(): void
    {
        $this->validate([
            'firstTouchChannel' => 'required|in:phone,email,sms,portal,meeting,other',
            'firstTouchNote' => 'nullable|string|max:1000',
        ]);

        app(StaffQueueActionService::class)->logLeadFirstTouch(
            $this->lead,
            auth()->user(),
            $this->firstTouchChannel,
            $this->firstTouchNote
        );
        $this->firstTouchNote = '';
        session()->flash('message', 'First touch logged.');
    }

    public function setFollowUpDue(): void
    {
        $this->validate([
            'followUpDueAt' => 'required|date',
            'followUpNote' => 'nullable|string|max:1000',
        ]);

        app(StaffQueueActionService::class)->setLeadFollowUp(
            $this->lead,
            auth()->user(),
            Carbon::parse($this->followUpDueAt),
            $this->followUpNote
        );
        $this->followUpNote = '';
        session()->flash('message', 'Follow-up due logged.');
    }

    public function clearFollowUp(): void
    {
        $meta = $this->lead->metadata ?? [];
        $execution = $this->normalizeExecutionMeta($meta);
        $timestamp = now()->toIso8601String();

        if (empty($execution['follow_up']['due_at'])) {
            session()->flash('message', 'No follow-up is currently logged.');
            return;
        }

        $execution['follow_up']['state'] = 'cleared';
        $execution['follow_up']['cleared_at'] = $timestamp;
        $execution['follow_up']['cleared_by_user_id'] = auth()->id();
        $execution['follow_up']['cleared_by_name'] = auth()->user()?->name;

        $execution['history'][] = [
            'event' => 'follow_up_cleared',
            'at' => $timestamp,
            'by_user_id' => auth()->id(),
            'by_name' => auth()->user()?->name,
        ];

        $meta['conversion_execution'] = $execution;

        $this->lead->update(['metadata' => $meta]);
        $this->lead->refresh();
        session()->flash('message', 'Follow-up cleared.');
    }

    public function logHandoffSent(): void
    {
        $this->validate([
            'handoffTargetRole' => 'required|string|max:120',
            'handoffNote' => 'nullable|string|max:1000',
        ]);

        $meta = $this->lead->metadata ?? [];
        $execution = $this->normalizeExecutionMeta($meta);
        $timestamp = now()->toIso8601String();

        $execution['handoff'] = [
            'sent_at' => $timestamp,
            'sent_by_user_id' => auth()->id(),
            'sent_by_name' => auth()->user()?->name,
            'target_role' => trim($this->handoffTargetRole),
            'note' => trim($this->handoffNote) !== '' ? trim($this->handoffNote) : null,
            'acknowledged_at' => null,
            'acknowledged_by_user_id' => null,
            'acknowledged_by_name' => null,
            'acknowledgment_note' => null,
        ];

        $execution['history'][] = [
            'event' => 'handoff_sent',
            'at' => $timestamp,
            'by_user_id' => auth()->id(),
            'by_name' => auth()->user()?->name,
            'target_role' => trim($this->handoffTargetRole),
            'note' => trim($this->handoffNote) !== '' ? trim($this->handoffNote) : null,
        ];

        $meta['conversion_execution'] = $execution;

        $this->lead->update(['metadata' => $meta]);
        $this->lead->refresh();
        $this->handoffNote = '';
        session()->flash('message', 'Handoff logged.');
    }

    public function acknowledgeHandoff(): void
    {
        $this->validate([
            'handoffAckNote' => 'nullable|string|max:1000',
        ]);

        $meta = $this->lead->metadata ?? [];
        $execution = $this->normalizeExecutionMeta($meta);

        if (empty($execution['handoff']['sent_at'])) {
            session()->flash('message', 'No handoff has been sent yet.');
            return;
        }

        $timestamp = now()->toIso8601String();
        $execution['handoff']['acknowledged_at'] = $timestamp;
        $execution['handoff']['acknowledged_by_user_id'] = auth()->id();
        $execution['handoff']['acknowledged_by_name'] = auth()->user()?->name;
        $execution['handoff']['acknowledgment_note'] = trim($this->handoffAckNote) !== '' ? trim($this->handoffAckNote) : null;

        $execution['history'][] = [
            'event' => 'handoff_acknowledged',
            'at' => $timestamp,
            'by_user_id' => auth()->id(),
            'by_name' => auth()->user()?->name,
            'target_role' => $execution['handoff']['target_role'] ?? null,
            'note' => trim($this->handoffAckNote) !== '' ? trim($this->handoffAckNote) : null,
        ];

        $meta['conversion_execution'] = $execution;

        $this->lead->update(['metadata' => $meta]);
        $this->lead->refresh();
        $this->handoffAckNote = '';
        session()->flash('message', 'Handoff acknowledged.');
    }

    public function render()
    {
        $this->lead->load(['serviceType', 'leadSource', 'assignee', 'bookings', 'communications', 'aiRuns', 'cases']);

        $staffUsers = User::role(['Admin', 'Staff', 'Preparer'])->get();
        $canonicalRun = $this->lead->aiRuns
            ->where('agent_type', 'lead_scoring')
            ->sortByDesc('created_at')
            ->first();

        $analysis = $this->lead->metadata['ai_analysis'] ?? [];
        $manualOverride = $this->lead->metadata['manual_override'] ?? [];
        $isManualOverride = (bool) ($manualOverride['active'] ?? false);
        $operationsAdvisory = app(LeadOperationsAdvisor::class)->summarizeLead($this->lead);

        return view('livewire.staff.lead-show', [
            'staffUsers' => $staffUsers,
            'canonicalRun' => $canonicalRun,
            'canonicalModel' => $analysis['model'] ?? null,
            'canonicalScoredAt' => $analysis['scored_at'] ?? null,
            'isManualOverride' => $isManualOverride,
            'manualOverride' => $manualOverride,
            'operationsAdvisory' => $operationsAdvisory,
        ]);
    }

    private function normalizeExecutionMeta(array $meta): array
    {
        $execution = $meta['conversion_execution'] ?? [];

        return [
            'first_touch' => is_array($execution['first_touch'] ?? null) ? $execution['first_touch'] : [],
            'follow_up' => is_array($execution['follow_up'] ?? null) ? $execution['follow_up'] : [],
            'handoff' => is_array($execution['handoff'] ?? null) ? $execution['handoff'] : [],
            'history' => is_array($execution['history'] ?? null) ? $execution['history'] : [],
        ];
    }
}
