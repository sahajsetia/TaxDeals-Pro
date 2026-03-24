<?php

namespace App\Livewire\Staff;

use App\Models\ChecklistItem;
use App\Models\Document;
use App\Models\TaxCase;
use App\Services\Analytics\PlatformEventRecorder;
use App\Services\Bookkeeping\BookkeepingCommandCenterService;
use App\Services\Staff\StaffQueueActionService;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Component;
use Livewire\WithPagination;

class BookkeepingIndex extends Component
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
    public array $reviewNotes = [];
    public array $reviewReasonCodes = [];
    public array $selectedCaseIds = [];
    public ?int $bulkBookkeeperId = null;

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

    public function bulkAssignBookkeeper(): void
    {
        $selectedIds = $this->selectedCaseIds();
        if ($selectedIds === []) {
            session()->flash('bookkeeping_queue_message', 'Select at least one bookkeeping case first.');
            return;
        }

        if (!$this->bulkBookkeeperId) {
            session()->flash('bookkeeping_queue_message', 'Choose a bookkeeper before applying a bulk assignment.');
            return;
        }

        try {
            $service = app(StaffQueueActionService::class);
            $changed = 0;

            foreach (TaxCase::with(['assignedPreparer', 'assignedReviewer', 'serviceType'])->whereIn('id', $selectedIds)->get() as $case) {
                if ($service->assignCaseRole($case, 'preparer', $this->bulkBookkeeperId, auth()->user(), 'Bulk bookkeeper assignment from command center.')) {
                    $changed++;
                }
            }
        } catch (\RuntimeException $exception) {
            session()->flash('bookkeeping_queue_message', $exception->getMessage());
            return;
        }

        $this->clearCaseSelection();
        session()->flash('bookkeeping_queue_message', $changed > 0
            ? "Assigned {$changed} bookkeeping case(s) to the selected bookkeeper."
            : 'Selected bookkeeping cases already had that bookkeeper.');
    }

    public function assignBookkeeper(int $caseId, int|string|null $userId = null): void
    {
        $case = TaxCase::with(['assignedPreparer', 'assignedReviewer', 'serviceType'])->findOrFail($caseId);
        $userId = is_numeric($userId) ? (int) $userId : null;

        try {
            $changed = app(StaffQueueActionService::class)->assignCaseRole(
                $case,
                'preparer',
                $userId,
                auth()->user(),
                'Inline bookkeeper assignment from command center.'
            );
        } catch (\RuntimeException $exception) {
            session()->flash('bookkeeping_queue_message', $exception->getMessage());
            return;
        }

        session()->flash('bookkeeping_queue_message', $changed
            ? 'Bookkeeper assignment updated.'
            : 'Bookkeeper assignment unchanged.');
    }

    public function assignBookkeeperToMe(int $caseId): void
    {
        $this->assignBookkeeper($caseId, auth()->id());
    }

    public function confirmMonthlyOwner(int $caseId): void
    {
        $case = TaxCase::with(['serviceType', 'assignedPreparer', 'assignedReviewer'])->findOrFail($caseId);

        try {
            app(StaffQueueActionService::class)->confirmBookkeepingOwner(
                $case,
                auth()->user(),
                'Confirmed from bookkeeping command center.'
            );
        } catch (\RuntimeException $exception) {
            session()->flash('bookkeeping_queue_message', $exception->getMessage());
            return;
        }

        session()->flash('bookkeeping_queue_message', 'Monthly owner confirmed.');
    }

    public function confirmLinkedUpload(int $caseId, int $itemId, int $documentId, string $rowKey): void
    {
        $case = TaxCase::with(['serviceType', 'documents', 'checklists.items'])->findOrFail($caseId);
        abort_unless(($case->serviceType?->slug ?? null) === 'bookkeeping', 404);

        $item = ChecklistItem::where('id', $itemId)
            ->whereHas('checklist', fn ($query) => $query->where('case_id', $case->id)->where('type', 'bookkeeping_monthly'))
            ->firstOrFail();
        $document = Document::where('id', $documentId)->where('case_id', $case->id)->firstOrFail();

        $meta = is_array($case->metadata ?? null) ? $case->metadata : [];
        $meta['bookkeeping'] = is_array($meta['bookkeeping'] ?? null) ? $meta['bookkeeping'] : [];
        $bookkeeping = $meta['bookkeeping'];
        $requestLoop = is_array($bookkeeping['request_loop'] ?? null) ? $bookkeeping['request_loop'] : [];
        $requestLoop['items'] = is_array($requestLoop['items'] ?? null) ? $requestLoop['items'] : [];
        $requestItem = is_array($requestLoop['items'][(string) $itemId] ?? null) ? $requestLoop['items'][(string) $itemId] : null;

        if (!$requestItem || ($requestItem['review_state'] ?? null) !== 'awaiting_review' || (int) ($requestItem['last_uploaded_document_id'] ?? 0) !== $document->id) {
            session()->flash('bookkeeping_queue_message', 'This upload is no longer awaiting review.');
            return;
        }

        $reasonCode = $this->reviewReasonCodes[$rowKey] ?? null;
        if ($reasonCode !== null && $reasonCode !== '' && !$this->isValidRejectReasonCode($reasonCode)) {
            session()->flash('bookkeeping_queue_message', 'Invalid review reason code selected.');
            return;
        }

        $note = trim((string) ($this->reviewNotes[$rowKey] ?? ''));
        $item->markComplete($document->id);

        $requestItem['status'] = 'resolved';
        $requestItem['review_state'] = 'confirmed';
        $requestItem['reviewed_at'] = now()->toIso8601String();
        $requestItem['reviewed_by_user_id'] = auth()->id();
        $requestItem['reviewed_by_name'] = auth()->user()?->name;
        $requestItem['review_reason_code'] = $reasonCode ?: null;
        $requestItem['review_note'] = $note !== '' ? $note : null;
        $requestItem['confirmed_document_id'] = $document->id;
        $requestItem['confirmed_document_name'] = $document->original_filename;
        $requestItem['resolved_at'] = now()->toIso8601String();
        $requestItem['resolved_by_user_id'] = auth()->id();
        $requestItem['resolved_by_name'] = auth()->user()?->name;
        $requestLoop['items'][(string) $itemId] = $requestItem;

        $history = is_array($bookkeeping['history'] ?? null) ? $bookkeeping['history'] : [];
        $history[] = [
            'action' => 'confirm_upload',
            'at' => now()->toIso8601String(),
            'by_user_id' => auth()->id(),
            'by_name' => auth()->user()?->name,
            'note' => $note !== '' ? $note : null,
            'period_label' => $requestItem['period_label'] ?? ($bookkeeping['service_period_label'] ?? $bookkeeping['period_label'] ?? null),
            'checklist_item_id' => $item->id,
            'checklist_item_label' => $item->label,
            'document_id' => $document->id,
            'document_name' => $document->original_filename,
            'request_status' => 'resolved',
            'review_reason_code' => $reasonCode ?: null,
        ];

        $bookkeeping['request_loop'] = $requestLoop;
        $bookkeeping['history'] = array_slice($history, -200);
        $bookkeeping['last_action'] = [
            'action' => 'confirm_upload',
            'at' => now()->toIso8601String(),
            'by_user_id' => auth()->id(),
            'by_name' => auth()->user()?->name,
            'note' => $note !== '' ? $note : null,
            'period_label' => $requestItem['period_label'] ?? null,
        ];
        $bookkeeping['last_activity_at'] = now()->toIso8601String();
        $meta['bookkeeping'] = $bookkeeping;

        $case->update(['metadata' => $meta]);
        app(PlatformEventRecorder::class)->recordForModel('bookkeeping.upload_confirmed', $case, [
            'module' => 'bookkeeping',
            'metadata' => [
                'period_label' => $requestItem['period_label'] ?? ($bookkeeping['service_period_label'] ?? $bookkeeping['period_label'] ?? null),
                'checklist_item_id' => $item->id,
                'checklist_item_label' => $item->label,
                'document_id' => $document->id,
                'document_name' => $document->original_filename,
                'review_reason_code' => $reasonCode ?: null,
                'review_note' => $note !== '' ? $note : null,
            ],
        ]);
        unset($this->reviewNotes[$rowKey], $this->reviewReasonCodes[$rowKey]);
        session()->flash('bookkeeping_queue_message', 'Upload confirmed and monthly request marked received.');
    }

    public function rejectLinkedUpload(int $caseId, int $itemId, int $documentId, string $rowKey): void
    {
        $case = TaxCase::with(['serviceType', 'documents', 'checklists.items'])->findOrFail($caseId);
        abort_unless(($case->serviceType?->slug ?? null) === 'bookkeeping', 404);

        $item = ChecklistItem::where('id', $itemId)
            ->whereHas('checklist', fn ($query) => $query->where('case_id', $case->id)->where('type', 'bookkeeping_monthly'))
            ->firstOrFail();
        $document = Document::where('id', $documentId)->where('case_id', $case->id)->firstOrFail();

        $meta = is_array($case->metadata ?? null) ? $case->metadata : [];
        $meta['bookkeeping'] = is_array($meta['bookkeeping'] ?? null) ? $meta['bookkeeping'] : [];
        $bookkeeping = $meta['bookkeeping'];
        $requestLoop = is_array($bookkeeping['request_loop'] ?? null) ? $bookkeeping['request_loop'] : [];
        $requestLoop['items'] = is_array($requestLoop['items'] ?? null) ? $requestLoop['items'] : [];
        $requestItem = is_array($requestLoop['items'][(string) $itemId] ?? null) ? $requestLoop['items'][(string) $itemId] : null;

        if (!$requestItem || ($requestItem['review_state'] ?? null) !== 'awaiting_review' || (int) ($requestItem['last_uploaded_document_id'] ?? 0) !== $document->id) {
            session()->flash('bookkeeping_queue_message', 'This upload is no longer awaiting review.');
            return;
        }

        $reasonCode = $this->reviewReasonCodes[$rowKey] ?? null;
        if (!$this->isValidRejectReasonCode($reasonCode)) {
            session()->flash('bookkeeping_queue_message', 'Reject requires a valid reason code.');
            return;
        }

        $note = trim((string) ($this->reviewNotes[$rowKey] ?? ''));
        $requestItem['review_state'] = 'rejected';
        $requestItem['status'] = ($requestItem['reminder_count'] ?? 0) > 0 ? 'chased' : (($requestItem['requested_at'] ?? null) ? 'requested' : 'missing');
        $requestItem['reviewed_at'] = now()->toIso8601String();
        $requestItem['reviewed_by_user_id'] = auth()->id();
        $requestItem['reviewed_by_name'] = auth()->user()?->name;
        $requestItem['review_reason_code'] = $reasonCode;
        $requestItem['review_note'] = $note !== '' ? $note : null;
        $requestItem['rejected_document_id'] = $document->id;
        $requestItem['rejected_document_name'] = $document->original_filename;
        $requestLoop['items'][(string) $itemId] = $requestItem;

        $history = is_array($bookkeeping['history'] ?? null) ? $bookkeeping['history'] : [];
        $history[] = [
            'action' => 'reject_upload',
            'at' => now()->toIso8601String(),
            'by_user_id' => auth()->id(),
            'by_name' => auth()->user()?->name,
            'note' => $note !== '' ? $note : null,
            'period_label' => $requestItem['period_label'] ?? ($bookkeeping['service_period_label'] ?? $bookkeeping['period_label'] ?? null),
            'checklist_item_id' => $item->id,
            'checklist_item_label' => $item->label,
            'document_id' => $document->id,
            'document_name' => $document->original_filename,
            'request_status' => $requestItem['status'],
            'review_reason_code' => $reasonCode,
        ];

        $bookkeeping['request_loop'] = $requestLoop;
        $bookkeeping['history'] = array_slice($history, -200);
        $bookkeeping['last_action'] = [
            'action' => 'reject_upload',
            'at' => now()->toIso8601String(),
            'by_user_id' => auth()->id(),
            'by_name' => auth()->user()?->name,
            'note' => $note !== '' ? $note : null,
            'period_label' => $requestItem['period_label'] ?? null,
        ];
        $bookkeeping['last_activity_at'] = now()->toIso8601String();
        $meta['bookkeeping'] = $bookkeeping;

        $case->update(['metadata' => $meta]);
        app(PlatformEventRecorder::class)->recordForModel('bookkeeping.upload_rejected', $case, [
            'module' => 'bookkeeping',
            'metadata' => [
                'period_label' => $requestItem['period_label'] ?? ($bookkeeping['service_period_label'] ?? $bookkeeping['period_label'] ?? null),
                'checklist_item_id' => $item->id,
                'checklist_item_label' => $item->label,
                'document_id' => $document->id,
                'document_name' => $document->original_filename,
                'review_reason_code' => $reasonCode,
                'review_note' => $note !== '' ? $note : null,
            ],
        ]);
        unset($this->reviewNotes[$rowKey], $this->reviewReasonCodes[$rowKey]);
        session()->flash('bookkeeping_queue_message', 'Upload rejected. Monthly request remains open.');
    }

    public function render()
    {
        $service = app(BookkeepingCommandCenterService::class);
        $userId = auth()->id();

        $allCasesQuery = TaxCase::query()
            ->with(['serviceType', 'client', 'assignedPreparer', 'assignedReviewer', 'checklists.items', 'missingItems', 'documents', 'tasks'])
            ->whereHas('serviceType', fn ($query) => $query->where('slug', 'bookkeeping'))
            ->latest('updated_at');

        if ($this->mineOnly && $userId) {
            $allCasesQuery->where(function ($query) use ($userId) {
                $query->where('assigned_preparer_id', $userId)
                    ->orWhere('assigned_reviewer_id', $userId);
            });
        }

        $allCases = $allCasesQuery->get();

        $summary = $service->summarize($allCases);
        $reviewQueue = $service->buildUploadReviewQueue($allCases);
        $reviewMetrics = $service->reviewMetrics($allCases, $reviewQueue);

        $rows = $allCases->map(function (TaxCase $case) use ($service) {
            return [
                'case' => $case,
                'workbench' => $service->evaluate($case),
            ];
        });

        if ($this->filter === 'active') {
            $rows = $rows->filter(fn ($row) => $row['workbench']['status'] !== 'closed')->values();
        } elseif ($this->filter === 'upload_review') {
            // Preserve all cases; dedicated queue is rendered below.
        } elseif ($this->filter !== 'all') {
            $rows = $rows->filter(fn ($row) => $row['workbench']['status'] === $this->filter)->values();
        }

        if ($this->search !== '') {
            $needle = mb_strtolower($this->search);
            $rows = $rows->filter(function (array $row) use ($needle) {
                $case = $row['case'];
                $haystack = mb_strtolower(implode(' ', array_filter([
                    $case->case_number,
                    $case->client->name ?? null,
                    $case->client->email ?? null,
                    $row['workbench']['owner_name'] ?? null,
                ])));

                return str_contains($haystack, $needle);
            })->values();

            $reviewQueue = $reviewQueue->filter(function (array $row) use ($needle) {
                $haystack = mb_strtolower(implode(' ', array_filter([
                    $row['case_number'] ?? null,
                    $row['client_name'] ?? null,
                    $row['checklist_item_label'] ?? null,
                    $row['document_name'] ?? null,
                    $row['period_label'] ?? null,
                ])));

                return str_contains($haystack, $needle);
            })->values();
        }

        if ($this->prioritizeActionable) {
            $rows = $rows->sort(function (array $a, array $b) use ($service) {
                $aPriority = $service->statusPriority($a['workbench']['status']);
                $bPriority = $service->statusPriority($b['workbench']['status']);

                if ($aPriority !== $bPriority) {
                    return $aPriority <=> $bPriority;
                }

                $aDue = strtotime((string) ($a['workbench']['due_date'] ?? $a['case']->updated_at?->toDateString() ?? '')) ?: PHP_INT_MAX;
                $bDue = strtotime((string) ($b['workbench']['due_date'] ?? $b['case']->updated_at?->toDateString() ?? '')) ?: PHP_INT_MAX;

                if ($aDue !== $bDue) {
                    return $aDue <=> $bDue;
                }

                $aActivity = strtotime((string) ($a['workbench']['latest_activity']['at'] ?? $a['case']->updated_at?->toIso8601String() ?? '')) ?: 0;
                $bActivity = strtotime((string) ($b['workbench']['latest_activity']['at'] ?? $b['case']->updated_at?->toIso8601String() ?? '')) ?: 0;

                return $bActivity <=> $aActivity;
            })->values();
        }

        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 20;
        $items = new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            [
                'path' => request()->url(),
                'query' => request()->except('page'),
                'pageName' => 'page',
            ]
        );

        return view('livewire.staff.bookkeeping-index', [
            'items' => $items,
            'summary' => $summary,
            'reviewQueue' => $reviewQueue,
            'reviewMetrics' => $reviewMetrics,
            'reviewReasonOptions' => $this->rejectReasonOptions(),
            'bookkeepers' => app(StaffQueueActionService::class)->casePreparerUsers(),
            'canSelfAssignBookkeeper' => auth()->user()?->hasAnyRole(['Admin', 'Staff', 'Preparer']) ?? false,
        ]);
    }

    private function selectedCaseIds(): array
    {
        return array_values(array_unique(array_filter(array_map('intval', $this->selectedCaseIds))));
    }

    private function rejectReasonOptions(): array
    {
        return [
            'wrong_period' => 'Wrong period',
            'wrong_document_type' => 'Wrong document type',
            'incomplete_file' => 'Incomplete file',
            'unreadable' => 'Unreadable',
            'duplicate_upload' => 'Duplicate upload',
            'missing_pages' => 'Missing pages',
            'other' => 'Other',
        ];
    }

    private function isValidRejectReasonCode(?string $code): bool
    {
        if (!is_string($code) || trim($code) === '') {
            return false;
        }

        return array_key_exists($code, $this->rejectReasonOptions());
    }
}
