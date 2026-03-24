<?php

namespace App\Livewire\Staff;

use App\Models\ChecklistItem;
use App\Models\Document;
use App\Models\TaxCase;
use App\Services\Analytics\PlatformEventRecorder;
use App\Services\Cases\CaseReadinessService;
use App\Services\Staff\StaffQueueActionService;
use Livewire\Component;
use Livewire\WithPagination;

class CaseIndex extends Component
{
    use WithPagination;

    protected $queryString = [
        'filter' => ['except' => 'active'],
        'search' => ['except' => ''],
        'prioritizeActionable' => ['except' => true],
        'mineOnly' => ['except' => false],
    ];

    public string $filter = 'active';
    public string $search = '';
    public bool $prioritizeActionable = true;
    public bool $mineOnly = false;
    public array $decisionReasonCodes = [];
    public array $decisionNotes = [];
    public array $selectedCaseIds = [];
    public ?int $bulkPreparerId = null;
    public ?int $bulkReviewerId = null;

    public function updatingSearch(): void
    {
        $this->clearCaseSelection();
        $this->resetPage();
    }

    public function updatingFilter(): void
    {
        $this->clearCaseSelection();
        $this->resetPage();
    }

    public function updatingPrioritizeActionable(): void
    {
        $this->clearCaseSelection();
        $this->resetPage();
    }

    public function updatingMineOnly(): void
    {
        $this->clearCaseSelection();
        $this->resetPage();
    }

    public function selectVisibleCases(array $ids): void
    {
        $this->selectedCaseIds = array_values(array_unique(array_map('intval', $ids)));
    }

    public function clearCaseSelection(): void
    {
        $this->selectedCaseIds = [];
    }

    public function bulkAssignSelectedCases(string $role): void
    {
        $selectedIds = $this->selectedCaseIds();
        if ($selectedIds === []) {
            session()->flash('queue_message', 'Select at least one case first.');
            return;
        }

        $userId = $role === 'preparer' ? $this->bulkPreparerId : $this->bulkReviewerId;
        if (!$userId) {
            session()->flash('queue_message', 'Choose a team member before applying a bulk assignment.');
            return;
        }

        try {
            $service = app(StaffQueueActionService::class);
            $changed = 0;

            foreach (TaxCase::with(['assignedPreparer', 'assignedReviewer', 'serviceType'])->whereIn('id', $selectedIds)->get() as $case) {
                if ($service->assignCaseRole($case, $role, $userId, auth()->user(), 'Bulk queue assignment from case workbench.')) {
                    $changed++;
                }
            }
        } catch (\RuntimeException $exception) {
            session()->flash('queue_message', $exception->getMessage());
            return;
        }

        $this->clearCaseSelection();
        session()->flash('queue_message', $changed > 0
            ? "Updated {$role} assignment on {$changed} case(s)."
            : 'Selected cases already had that assignment.');
    }

    public function assignCaseRole(int $caseId, string $role, int|string|null $userId = null): void
    {
        $case = TaxCase::with(['assignedPreparer', 'assignedReviewer', 'serviceType'])->findOrFail($caseId);
        $userId = is_numeric($userId) ? (int) $userId : null;

        try {
            $changed = app(StaffQueueActionService::class)->assignCaseRole(
                $case,
                $role,
                $userId,
                auth()->user(),
                'Inline queue assignment from case workbench.'
            );
        } catch (\RuntimeException $exception) {
            session()->flash('queue_message', $exception->getMessage());
            return;
        }

        session()->flash('queue_message', $changed
            ? ucfirst($role) . ' assignment updated.'
            : ucfirst($role) . ' assignment unchanged.');
    }

    public function assignCaseRoleToMe(int $caseId, string $role): void
    {
        $this->assignCaseRole($caseId, $role, auth()->id());
    }

    public function confirmSuggestedMatch(int $caseId, int $itemId, int $documentId, string $expectedVersion, string $rowKey): void
    {
        $case = TaxCase::findOrFail($caseId);
        $meta = $case->metadata ?? [];

        if (($meta['checklist_match_suggestions_meta']['state'] ?? 'stale') !== 'fresh') {
            $this->logActionBlock($case, 'stale_suggestion_on_confirm', $itemId, $documentId, 'confirm');
            session()->flash('queue_message', 'Suggestion is stale. Refresh case suggestions before confirming.');
            return;
        }

        $current = $this->currentSuggestionForItem($meta, $itemId);
        if (!$current || $this->suggestionVersion($current, $meta, $itemId) !== $expectedVersion) {
            $this->logActionBlock($case, 'version_mismatch_on_confirm', $itemId, $documentId, 'confirm');
            session()->flash('queue_message', 'Suggestion changed since page load. Refresh required before confirming.');
            return;
        }

        $reasonCode = $this->decisionReasonCodes[$rowKey] ?? null;
        $note = isset($this->decisionNotes[$rowKey]) ? trim((string) $this->decisionNotes[$rowKey]) : null;
        if ($reasonCode !== null && !$this->isValidReasonCode($reasonCode)) {
            session()->flash('queue_message', 'Invalid reason code selected.');
            return;
        }
        if ($note === '') {
            $note = null;
        }

        $item = ChecklistItem::where('id', $itemId)
            ->whereHas('checklist', function ($q) use ($caseId) {
                $q->where('case_id', $caseId);
            })
            ->firstOrFail();

        if ($item->is_complete) {
            return;
        }

        $document = Document::where('id', $documentId)
            ->where('case_id', $case->id)
            ->firstOrFail();

        $item->markComplete($document->id);

        $confirmations = $meta['checklist_match_confirmations'] ?? [];
        if (!is_array($confirmations)) {
            $confirmations = [];
        }
        $confirmations[] = [
            'at' => now()->toIso8601String(),
            'by_user_id' => auth()->id(),
            'by_name' => auth()->user()?->name,
            'checklist_item_id' => $item->id,
            'document_id' => $document->id,
            'source' => 'staff_bulk_queue',
            'reason_code' => $reasonCode,
            'note' => $note,
            'suggestion_state' => $current['state'] ?? null,
            'suggestion_confidence' => $current['confidence'] ?? null,
        ];
        $meta['checklist_match_confirmations'] = $confirmations;

        $this->markSuggestionState($meta, $item->id, 'confirmed');

        $case->update(['metadata' => $meta]);
        app(PlatformEventRecorder::class)->recordForModel('document.review_confirmed', $document, [
            'module' => 'document_intelligence',
            'metadata' => [
                'case_id' => $case->id,
                'checklist_item_id' => $item->id,
                'checklist_item_label' => $item->label,
                'source' => 'staff_bulk_queue',
                'reason_code' => $reasonCode,
                'note' => $note,
                'suggestion_state' => $current['state'] ?? null,
                'suggestion_confidence' => $current['confidence'] ?? null,
            ],
        ]);
        app(\App\Services\Documents\ChecklistSuggestionOrchestrator::class)
            ->markStale($case->id, 'checklist_item_changed');
        unset($this->decisionReasonCodes[$rowKey], $this->decisionNotes[$rowKey]);
        session()->flash('queue_message', 'Suggestion confirmed and checklist item marked complete.');
    }

    public function rejectSuggestedMatch(int $caseId, int $itemId, int $documentId, string $expectedVersion, string $rowKey): void
    {
        $case = TaxCase::findOrFail($caseId);
        $meta = $case->metadata ?? [];

        if (($meta['checklist_match_suggestions_meta']['state'] ?? 'stale') !== 'fresh') {
            $this->logActionBlock($case, 'stale_suggestion_on_reject', $itemId, $documentId, 'reject');
            session()->flash('queue_message', 'Suggestion is stale. Refresh case suggestions before rejecting.');
            return;
        }

        $current = $this->currentSuggestionForItem($meta, $itemId);
        if (!$current || $this->suggestionVersion($current, $meta, $itemId) !== $expectedVersion) {
            $this->logActionBlock($case, 'version_mismatch_on_reject', $itemId, $documentId, 'reject');
            session()->flash('queue_message', 'Suggestion changed since page load. Refresh required before rejecting.');
            return;
        }

        $reasonCode = $this->decisionReasonCodes[$rowKey] ?? null;
        if (!$this->isValidReasonCode($reasonCode)) {
            session()->flash('queue_message', 'Reject requires a valid reason code.');
            return;
        }
        $note = isset($this->decisionNotes[$rowKey]) ? trim((string) $this->decisionNotes[$rowKey]) : null;
        if ($note === '') {
            $note = null;
        }

        $rejections = $meta['checklist_match_rejections'] ?? [];
        if (!is_array($rejections)) {
            $rejections = [];
        }

        $rejections[] = [
            'at' => now()->toIso8601String(),
            'by_user_id' => auth()->id(),
            'by_name' => auth()->user()?->name,
            'checklist_item_id' => $itemId,
            'document_id' => $documentId,
            'reason' => 'rejected_in_bulk_queue',
            'reason_code' => $reasonCode,
            'note' => $note,
            'suggestion_state' => $current['state'] ?? null,
            'suggestion_confidence' => $current['confidence'] ?? null,
        ];
        $meta['checklist_match_rejections'] = $rejections;

        $this->markSuggestionState($meta, $itemId, 'rejected');

        $case->update(['metadata' => $meta]);
        $document = Document::where('id', $documentId)
            ->where('case_id', $case->id)
            ->first();
        if ($document) {
            app(PlatformEventRecorder::class)->recordForModel('document.review_rejected', $document, [
                'module' => 'document_intelligence',
                'metadata' => [
                    'case_id' => $case->id,
                    'checklist_item_id' => $itemId,
                    'source' => 'staff_bulk_queue',
                    'reason_code' => $reasonCode,
                    'note' => $note,
                    'suggestion_state' => $current['state'] ?? null,
                    'suggestion_confidence' => $current['confidence'] ?? null,
                ],
            ]);
        }
        app(\App\Services\Documents\ChecklistSuggestionOrchestrator::class)
            ->markStale($case->id, 'checklist_item_changed');
        unset($this->decisionReasonCodes[$rowKey], $this->decisionNotes[$rowKey]);
        session()->flash('queue_message', 'Suggestion rejected and logged for audit.');
    }

    public function refreshCaseSuggestions(int $caseId): void
    {
        app(\App\Services\Documents\ChecklistSuggestionOrchestrator::class)
            ->refresh($caseId, auth()->id());
        session()->flash('queue_message', 'Suggestions refreshed for selected case.');
    }

    public function render()
    {
        $userId = auth()->id();
        $query = TaxCase::with(['serviceType', 'client', 'assignedPreparer', 'assignedReviewer', 'checklists.items', 'documents']);

        if ($this->filter === 'active') {
            $query->active();
        } elseif ($this->filter === 'match_review') {
            // No status constraint for cross-case match review queue.
        } elseif ($this->filter !== 'all') {
            $query->where('status', $this->filter);
        }

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('case_number', 'like', "%{$this->search}%")
                  ->orWhereHas('client', fn ($u) => $u->where('name', 'like', "%{$this->search}%"));
            });
        }

        if ($this->mineOnly && $userId) {
            $query->where(function ($assignedQuery) use ($userId) {
                $assignedQuery->where('assigned_preparer_id', $userId)
                    ->orWhere('assigned_reviewer_id', $userId);
            });
        }

        $query->latest('updated_at');

        $paginator = $query->paginate(20);
        $readinessByCase = [];
        $readinessService = app(CaseReadinessService::class);
        foreach ($paginator->getCollection() as $case) {
            $readinessByCase[$case->id] = $readinessService->evaluate($case);
        }

        if ($this->prioritizeActionable) {
            $sorted = $paginator->getCollection()->values()->all();
            usort($sorted, function ($a, $b) use ($readinessByCase) {
                $aState = $readinessByCase[$a->id]['state'] ?? 'blocked_missing_docs';
                $bState = $readinessByCase[$b->id]['state'] ?? 'blocked_missing_docs';
                $aPriority = $this->readinessPriority($aState);
                $bPriority = $this->readinessPriority($bState);

                if ($aPriority !== $bPriority) {
                    return $aPriority <=> $bPriority;
                }

                $aEnteredAt = strtotime((string) ($readinessByCase[$a->id]['entered_at'] ?? $a->updated_at?->toIso8601String() ?? '')) ?: PHP_INT_MAX;
                $bEnteredAt = strtotime((string) ($readinessByCase[$b->id]['entered_at'] ?? $b->updated_at?->toIso8601String() ?? '')) ?: PHP_INT_MAX;

                return $aEnteredAt <=> $bEnteredAt;
            });
            $paginator->setCollection(collect($sorted));
        }

        if ($this->filter === 'match_review') {
            $queueCases = (clone $query)
                ->with(['checklists.items', 'documents'])
                ->take(100)
                ->get();

            $queueItems = collect();

            foreach ($queueCases as $case) {
                $caseReadiness = $readinessService->evaluate($case);
                $caseReadinessState = $caseReadiness['state'] ?? 'blocked_missing_docs';
                $caseReadinessPriority = $this->readinessPriority($caseReadinessState);

                $meta = $case->metadata ?? [];
                $suggestions = $meta['checklist_match_suggestions']['items'] ?? [];
                $rejections = $meta['checklist_match_rejections'] ?? [];
                $suggestionsMeta = is_array($meta['checklist_match_suggestions_meta'] ?? null)
                    ? $meta['checklist_match_suggestions_meta']
                    : [];
                if (!is_array($suggestions)) {
                    continue;
                }

                $itemMap = $case->checklists
                    ->flatMap(fn ($checklist) => $checklist->items)
                    ->keyBy('id');

                foreach ($suggestions as $itemId => $suggestion) {
                    if (!is_array($suggestion)) {
                        continue;
                    }

                    $state = $suggestion['state'] ?? null;
                    if (!in_array($state, ['likely_satisfied', 'needs_human_confirm'], true)) {
                        continue;
                    }

                    $documentId = (int) ($suggestion['document_id'] ?? 0);
                    if ($documentId <= 0) {
                        continue;
                    }

                    $item = $itemMap->get((int) $itemId);
                    if (!$item || $item->is_complete) {
                        continue;
                    }

                    $rejected = collect(is_array($rejections) ? $rejections : [])
                        ->contains(fn ($r) => (int) ($r['checklist_item_id'] ?? 0) === (int) $itemId
                            && (int) ($r['document_id'] ?? 0) === $documentId);
                    if ($rejected) {
                        continue;
                    }

                    $queueItems->push([
                        'case_id' => $case->id,
                        'case_number' => $case->case_number,
                        'client_name' => $case->client->name ?? 'Unassigned',
                        'checklist_item_id' => (int) $itemId,
                        'checklist_label' => $item->label,
                        'state' => $state,
                        'confidence' => $suggestion['confidence'] ?? null,
                        'document_id' => $documentId,
                        'document_name' => $suggestion['document_name'] ?? 'Document',
                        'document_classification' => $suggestion['document_classification'] ?? null,
                        'reasons' => array_slice(is_array($suggestion['reasons'] ?? null) ? $suggestion['reasons'] : [], 0, 2),
                        'suggestions_state' => $suggestionsMeta['state'] ?? 'stale',
                        'last_generated_at' => $suggestionsMeta['last_generated_at'] ?? null,
                        'last_trigger_reason' => $suggestionsMeta['last_trigger_reason'] ?? null,
                        'suggestion_version' => $this->suggestionVersion($suggestion, $meta, (int) $itemId),
                        'row_key' => $this->rowKey((int) $case->id, (int) $itemId, $documentId),
                        'case_readiness_state' => $caseReadinessState,
                        'case_readiness_priority' => $caseReadinessPriority,
                        'case_readiness_entered_at' => $caseReadiness['entered_at'] ?? null,
                    ]);
                }
            }

            $queueItems = $queueItems->sort(function ($a, $b) {
                $aPriority = (int) ($a['case_readiness_priority'] ?? 99);
                $bPriority = (int) ($b['case_readiness_priority'] ?? 99);
                if ($aPriority !== $bPriority) {
                    return $aPriority <=> $bPriority;
                }

                $aAge = strtotime((string) ($a['case_readiness_entered_at'] ?? '')) ?: PHP_INT_MAX;
                $bAge = strtotime((string) ($b['case_readiness_entered_at'] ?? '')) ?: PHP_INT_MAX;
                if ($aAge !== $bAge) {
                    return $aAge <=> $bAge;
                }

                return ((int) ($b['confidence'] ?? 0)) <=> ((int) ($a['confidence'] ?? 0));
            })->values();

            return view('livewire.staff.case-index', [
                'cases' => $paginator,
                'matchQueue' => $queueItems,
                'matchQueueCount' => $queueItems->count(),
                'reviewReasonCodes' => $this->reviewReasonCodes(),
                'qaMetrics' => $this->computeQaMetrics(),
                'readinessByCase' => $readinessByCase,
                'prioritizeActionable' => $this->prioritizeActionable,
                'balancingCues' => $this->computeBalancingCues(),
                'closeoutSummary' => $this->computeCloseoutSummary(),
                'preparers' => app(StaffQueueActionService::class)->casePreparerUsers(),
                'reviewers' => app(StaffQueueActionService::class)->caseReviewerUsers(),
                'canSelfAssignPreparer' => auth()->user()?->hasAnyRole(['Admin', 'Staff', 'Preparer']) ?? false,
                'canSelfAssignReviewer' => auth()->user()?->hasAnyRole(['Admin', 'Reviewer']) ?? false,
            ]);
        }

        return view('livewire.staff.case-index', [
            'cases' => $paginator,
            'matchQueue' => collect(),
            'matchQueueCount' => 0,
            'reviewReasonCodes' => $this->reviewReasonCodes(),
            'qaMetrics' => $this->computeQaMetrics(),
            'readinessByCase' => $readinessByCase,
            'prioritizeActionable' => $this->prioritizeActionable,
            'balancingCues' => $this->computeBalancingCues(),
            'closeoutSummary' => $this->computeCloseoutSummary(),
            'preparers' => app(StaffQueueActionService::class)->casePreparerUsers(),
            'reviewers' => app(StaffQueueActionService::class)->caseReviewerUsers(),
            'canSelfAssignPreparer' => auth()->user()?->hasAnyRole(['Admin', 'Staff', 'Preparer']) ?? false,
            'canSelfAssignReviewer' => auth()->user()?->hasAnyRole(['Admin', 'Reviewer']) ?? false,
        ]);
    }

    private function selectedCaseIds(): array
    {
        return array_values(array_unique(array_filter(array_map('intval', $this->selectedCaseIds))));
    }

    private function markSuggestionState(array &$meta, int $itemId, string $state): void
    {
        if (!isset($meta['checklist_match_suggestions']['items']) || !is_array($meta['checklist_match_suggestions']['items'])) {
            return;
        }

        $key = (string) $itemId;
        if (!isset($meta['checklist_match_suggestions']['items'][$key]) || !is_array($meta['checklist_match_suggestions']['items'][$key])) {
            return;
        }

        $meta['checklist_match_suggestions']['items'][$key]['state'] = $state;
        $meta['checklist_match_suggestions']['items'][$key]['reviewed_at'] = now()->toIso8601String();
        $meta['checklist_match_suggestions']['items'][$key]['reviewed_by'] = auth()->id();
    }

    private function currentSuggestionForItem(array $meta, int $itemId): ?array
    {
        $suggestions = $meta['checklist_match_suggestions']['items'] ?? [];
        if (!is_array($suggestions)) {
            return null;
        }

        $candidate = $suggestions[(string) $itemId] ?? null;
        return is_array($candidate) ? $candidate : null;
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

    private function isValidReasonCode(?string $reasonCode): bool
    {
        if (!is_string($reasonCode) || trim($reasonCode) === '') {
            return false;
        }

        return array_key_exists($reasonCode, $this->reviewReasonCodes());
    }

    private function rowKey(int $caseId, int $itemId, int $documentId): string
    {
        return "{$caseId}-{$itemId}-{$documentId}";
    }

    private function logActionBlock(TaxCase $case, string $reason, int $itemId, int $documentId, string $action): void
    {
        $meta = $case->metadata ?? [];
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
            'source' => 'staff_bulk_queue',
        ];

        $meta['checklist_match_action_blocks'] = array_slice($blocks, -500);
        $case->update(['metadata' => $meta]);
    }

    private function computeQaMetrics(): array
    {
        $cases = TaxCase::query()->select(['id', 'metadata'])->get();

        $totalSuggestions = 0;
        $confirmed = 0;
        $rejected = 0;
        $reasonBreakdown = [];
        $confidenceBands = [
            '0-49' => 0,
            '50-69' => 0,
            '70-84' => 0,
            '85-100' => 0,
            'unknown' => 0,
        ];
        $blockedTotal = 0;
        $blockedByReason = [];
        $lowConfidenceConfirms = 0;

        foreach ($cases as $case) {
            $meta = $case->metadata ?? [];

            $suggestions = $meta['checklist_match_suggestions']['items'] ?? [];
            if (is_array($suggestions)) {
                $totalSuggestions += count($suggestions);
            }

            $confirms = is_array($meta['checklist_match_confirmations'] ?? null) ? $meta['checklist_match_confirmations'] : [];
            $rejects = is_array($meta['checklist_match_rejections'] ?? null) ? $meta['checklist_match_rejections'] : [];
            $blocks = is_array($meta['checklist_match_action_blocks'] ?? null) ? $meta['checklist_match_action_blocks'] : [];

            $confirmed += count($confirms);
            $rejected += count($rejects);
            $blockedTotal += count($blocks);

            foreach ($rejects as $entry) {
                $code = (string) ($entry['reason_code'] ?? 'unspecified');
                $reasonBreakdown[$code] = ($reasonBreakdown[$code] ?? 0) + 1;
                $this->bucketConfidence($confidenceBands, $entry['suggestion_confidence'] ?? null);
            }

            foreach ($confirms as $entry) {
                $confidence = $entry['suggestion_confidence'] ?? null;
                $this->bucketConfidence($confidenceBands, $confidence);
                if (is_numeric($confidence) && (int) $confidence < 70) {
                    $lowConfidenceConfirms++;
                }
            }

            foreach ($blocks as $block) {
                $reason = (string) ($block['reason'] ?? 'unknown');
                $blockedByReason[$reason] = ($blockedByReason[$reason] ?? 0) + 1;
            }
        }

        arsort($reasonBreakdown);
        arsort($blockedByReason);

        $decisions = $confirmed + $rejected;
        $confirmRate = $decisions > 0 ? round(($confirmed / $decisions) * 100, 1) : 0.0;
        $rejectRate = $decisions > 0 ? round(($rejected / $decisions) * 100, 1) : 0.0;
        $lowConfidenceConfirmRate = $confirmed > 0 ? round(($lowConfidenceConfirms / $confirmed) * 100, 1) : 0.0;

        $topReason = array_key_first($reasonBreakdown);
        $topReasonCount = $topReason ? ($reasonBreakdown[$topReason] ?? 0) : 0;
        $topReasonShare = $rejected > 0 ? round(($topReasonCount / $rejected) * 100, 1) : 0.0;

        return [
            'totals' => [
                'suggestions_generated' => $totalSuggestions,
                'confirmed' => $confirmed,
                'rejected' => $rejected,
                'confirm_rate' => $confirmRate,
                'reject_rate' => $rejectRate,
                'blocked_actions' => $blockedTotal,
            ],
            'reason_breakdown' => $reasonBreakdown,
            'confidence_bands' => $confidenceBands,
            'blocked_by_reason' => $blockedByReason,
            'drift_flags' => [
                'high_reject_rate' => $rejectRate >= 45.0,
                'low_confidence_confirm_rate' => $lowConfidenceConfirmRate,
                'top_reject_reason' => $topReason,
                'top_reject_reason_share' => $topReasonShare,
                'reason_spike' => $topReasonShare >= 50.0 && $rejected >= 5,
            ],
        ];
    }

    private function bucketConfidence(array &$bands, mixed $confidence): void
    {
        if (!is_numeric($confidence)) {
            $bands['unknown']++;
            return;
        }

        $value = (int) $confidence;
        if ($value < 50) {
            $bands['0-49']++;
        } elseif ($value < 70) {
            $bands['50-69']++;
        } elseif ($value < 85) {
            $bands['70-84']++;
        } else {
            $bands['85-100']++;
        }
    }

    private function readinessPriority(string $state): int
    {
        return match ($state) {
            'ready_for_preparer' => 1,
            'awaiting_staff_confirmation' => 2,
            'ready_for_reviewer' => 3,
            'needs_human_review' => 4,
            'blocked_missing_docs' => 5,
            default => 6,
        };
    }

    private function computeBalancingCues(): array
    {
        $cases = TaxCase::query()
            ->with(['assignedPreparer', 'assignedReviewer', 'checklists.items', 'documents'])
            ->active()
            ->get();

        $readiness = app(CaseReadinessService::class);
        $p1p2ByOwner = [];
        $unassignedP1P2 = 0;
        $awaitingReviewerAttention = 0;
        $awaitingStaffConfirmation = 0;

        foreach ($cases as $case) {
            $rd = $readiness->evaluate($case);
            $state = $rd['state'] ?? 'blocked_missing_docs';
            $priority = $this->readinessPriority($state);

            if ($state === 'ready_for_reviewer') {
                $awaitingReviewerAttention++;
            }
            if ($state === 'awaiting_staff_confirmation') {
                $awaitingStaffConfirmation++;
            }

            if ($priority <= 2) {
                $owner = $case->assignedPreparer?->name ?? 'Unassigned';
                $p1p2ByOwner[$owner] = ($p1p2ByOwner[$owner] ?? 0) + 1;
                if (!$case->assigned_preparer_id) {
                    $unassignedP1P2++;
                }
            }
        }

        arsort($p1p2ByOwner);

        return [
            'p1p2_by_owner' => $p1p2ByOwner,
            'unassigned_p1p2' => $unassignedP1P2,
            'awaiting_reviewer_attention' => $awaitingReviewerAttention,
            'awaiting_staff_confirmation' => $awaitingStaffConfirmation,
        ];
    }

    private function computeCloseoutSummary(): array
    {
        $cases = TaxCase::query()
            ->with(['client', 'checklists.items', 'documents'])
            ->active()
            ->get();

        $readiness = app(CaseReadinessService::class);

        $readinessCounts = [
            'blocked_missing_docs' => 0,
            'awaiting_staff_confirmation' => 0,
            'ready_for_preparer' => 0,
            'ready_for_reviewer' => 0,
        ];

        $buckets = [
            'repeated_extraction_failures' => [],
            'repeated_needs_human_review_docs' => [],
            'repeated_suggestion_rejections' => [],
            'repeated_action_blocks' => [],
        ];

        foreach ($cases as $case) {
            $rd = $readiness->evaluate($case);
            $state = $rd['state'] ?? null;
            if (is_string($state) && array_key_exists($state, $readinessCounts)) {
                $readinessCounts[$state]++;
            }

            $meta = $case->metadata ?? [];

            $failedExtractions = $case->documents->filter(function ($doc) {
                $payload = $doc->getExtractionPayload();
                return ($payload['extraction']['status'] ?? null) === 'failed';
            })->count();
            if ($failedExtractions >= 2) {
                $buckets['repeated_extraction_failures'][] = $this->exceptionCaseEntry($case, $failedExtractions);
            }

            $needsReviewDocs = $case->documents->filter(function ($doc) {
                $payload = $doc->getExtractionPayload();
                return ($payload['extraction']['status'] ?? null) === 'needs_review';
            })->count();
            if ($needsReviewDocs >= 2) {
                $buckets['repeated_needs_human_review_docs'][] = $this->exceptionCaseEntry($case, $needsReviewDocs);
            }

            $rejections = is_array($meta['checklist_match_rejections'] ?? null) ? $meta['checklist_match_rejections'] : [];
            if (count($rejections) >= 2) {
                $buckets['repeated_suggestion_rejections'][] = $this->exceptionCaseEntry($case, count($rejections));
            }

            $blocks = is_array($meta['checklist_match_action_blocks'] ?? null) ? $meta['checklist_match_action_blocks'] : [];
            if (count($blocks) >= 2) {
                $buckets['repeated_action_blocks'][] = $this->exceptionCaseEntry($case, count($blocks));
            }
        }

        foreach ($buckets as $key => $items) {
            usort($items, fn ($a, $b) => $b['count'] <=> $a['count']);
            $buckets[$key] = array_slice($items, 0, 5);
        }

        $exceptionBucketTotal = 0;
        foreach ($buckets as $items) {
            $exceptionBucketTotal += count($items);
        }

        return [
            'readiness_counts' => $readinessCounts,
            'exception_buckets' => $buckets,
            'exception_bucket_total' => $exceptionBucketTotal,
        ];
    }

    private function exceptionCaseEntry(TaxCase $case, int $count): array
    {
        return [
            'case_id' => $case->id,
            'case_number' => $case->case_number,
            'client_name' => $case->client->name ?? 'Unassigned',
            'count' => $count,
        ];
    }
}
