<?php

namespace App\Livewire\Portal;

use App\Models\Checklist;
use App\Models\ChecklistItem;
use App\Models\Document;
use App\Models\MissingItem;
use App\Services\Bookkeeping\BookkeepingMonthlyChecklistService;
use App\Services\Documents\ChecklistDocumentMatcher;
use Livewire\Component;
use Livewire\WithFileUploads;

class ChecklistIndex extends Component
{
    use WithFileUploads;

    public array $uploads = [];

    public function updatedUploads(): void
    {
        $this->validate([
            'uploads.*' => 'file|max:20480|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,csv,txt',
        ]);
    }

    public function fulfillRequest(int $itemId): void
    {
        $this->validate([
            "uploads.{$itemId}" => 'required|file|max:20480|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,csv,txt',
        ]);

        $item = ChecklistItem::where('id', $itemId)
            ->whereHas('checklist.taxCase', function($q) {
                $q->where('client_id', auth()->id());
            })->firstOrFail();

        $file = $this->uploads[$itemId];
        $path = $file->store('documents/' . $item->checklist->taxCase->uuid, 'private');

        if (!$path) {
            $this->addError("uploads.{$itemId}", 'Failed to store file.');
            return;
        }

        $doc = Document::create([
            'case_id' => $item->checklist->taxCase->id,
            'uploaded_by' => auth()->id(),
            'original_filename' => $file->getClientOriginalName(),
            'stored_path' => $path,
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'status' => 'uploaded',
            'notes' => $this->uploadNotesForChecklistItem($item),
        ]);

        $doc->markExtractionPending();
        dispatch(new \App\Jobs\ExtractDocumentTextJob($doc));
        app(\App\Services\Documents\ChecklistSuggestionOrchestrator::class)
            ->markStale($item->checklist->taxCase->id, 'document_uploaded');

        if ($item->checklist->type === 'bookkeeping_monthly') {
            app(BookkeepingMonthlyChecklistService::class)->recordPortalUpload(
                $item->checklist->taxCase,
                $item,
                $doc,
                auth()->id(),
                auth()->user()?->name,
                'Client uploaded file from portal checklist.'
            );
            session()->flash("success_{$itemId}", 'File uploaded for staff review and linked to your bookkeeping request.');
        } else {
            $item->markComplete($doc->id);
            session()->flash("success_{$itemId}", 'Document successfully uploaded and request fulfilled!');
        }
        
        unset($this->uploads[$itemId]);
    }

    public function render()
    {
        $user = auth()->user();

        $checklists = Checklist::whereHas('taxCase', function ($q) use ($user) {
            $q->where('client_id', $user->id);
        })
            ->with(['taxCase.serviceType', 'taxCase.documents.category', 'items.documentCategory', 'items.completedByDocument', 'missingItems'])
            ->get();

        $missingItems = MissingItem::whereHas('checklist', function ($q) use ($user) {
            $q->whereHas('taxCase', fn ($c) => $c->where('client_id', $user->id));
        })
            ->with(['checklist.taxCase'])
            ->where('status', 'missing')
            ->get();

        $matcher = app(ChecklistDocumentMatcher::class);
        $guidanceByItem = [];
        $suggestionsByCase = [];
        $bookkeepingSummaries = [];
        $bookkeepingService = app(BookkeepingMonthlyChecklistService::class);

        foreach ($checklists as $checklist) {
            $caseId = (int) $checklist->taxCase->id;
            if (!isset($suggestionsByCase[$caseId])) {
                $suggestionsByCase[$caseId] = $matcher->buildSuggestions($checklist->taxCase);
                if (($checklist->taxCase->serviceType->slug ?? null) === 'bookkeeping') {
                    $bookkeepingSummaries[$caseId] = $bookkeepingService->summarizeForCase($checklist->taxCase);
                }
            }

            foreach ($checklist->items as $item) {
                if ($checklist->type === 'bookkeeping_monthly') {
                    $summaryItems = collect($bookkeepingSummaries[$caseId]['items'] ?? []);
                    $bookkeepingItem = $summaryItems->firstWhere('id', $item->id);

                    if ($item->is_complete) {
                        $guidanceByItem[$item->id] = [
                            'status' => 'confirmed_received',
                            'expected' => $item->label,
                            'message' => 'Confirmed received by staff for this bookkeeping month.',
                            'suggested_document_name' => $item->completedByDocument?->original_filename,
                            'period_label' => $bookkeepingSummaries[$caseId]['period_label'] ?? null,
                            'request_state' => $bookkeepingItem['request_state'] ?? null,
                        ];
                        continue;
                    }

                    if (($bookkeepingItem['portal_status'] ?? null) === 'uploaded_awaiting_review') {
                        $requestState = $bookkeepingItem['request_state'] ?? [];
                        $guidanceByItem[$item->id] = [
                            'status' => 'uploaded_awaiting_staff_review',
                            'expected' => $item->label,
                            'message' => 'Your upload was received for this bookkeeping request and is awaiting staff review.',
                            'suggested_document_name' => $requestState['last_uploaded_document_name'] ?? null,
                            'period_label' => $bookkeepingSummaries[$caseId]['period_label'] ?? null,
                            'request_state' => $requestState,
                        ];
                    } elseif (($bookkeepingItem['portal_status'] ?? null) === 'resolved') {
                        $requestState = $bookkeepingItem['request_state'] ?? [];
                        $guidanceByItem[$item->id] = [
                            'status' => 'resolved',
                            'expected' => $item->label,
                            'message' => 'This bookkeeping request was marked resolved by staff for the active month.',
                            'suggested_document_name' => $requestState['last_uploaded_document_name'] ?? null,
                            'period_label' => $bookkeepingSummaries[$caseId]['period_label'] ?? null,
                            'request_state' => $requestState,
                        ];
                    } else {
                        $requestState = $bookkeepingItem['request_state'] ?? [];
                        $guidanceByItem[$item->id] = [
                            'status' => 'still_needed',
                            'expected' => $item->label,
                            'message' => 'Still needed for ' . ($bookkeepingSummaries[$caseId]['period_label'] ?? 'the active month') . ': please upload this requested bookkeeping input.',
                            'suggested_document_name' => null,
                            'period_label' => $bookkeepingSummaries[$caseId]['period_label'] ?? null,
                            'request_state' => $requestState,
                        ];
                    }

                    continue;
                }

                $suggestion = $suggestionsByCase[$caseId]['items'][(string) $item->id] ?? null;
                $expected = $item->documentCategory?->name ?: $this->inferExpectedDocType($item->label);

                if ($item->is_complete) {
                    $guidanceByItem[$item->id] = [
                        'status' => 'confirmed_received',
                        'expected' => $expected,
                        'message' => 'Confirmed received by staff.',
                        'suggested_document_name' => $item->completedByDocument?->original_filename,
                    ];
                    continue;
                }

                if (
                    is_array($suggestion)
                    && in_array(($suggestion['state'] ?? null), ['likely_satisfied', 'needs_human_confirm'], true)
                    && !empty($suggestion['document_id'])
                ) {
                    $guidanceByItem[$item->id] = [
                        'status' => 'uploaded_awaiting_staff_review',
                        'expected' => $expected,
                        'message' => 'A related upload was found and is awaiting staff confirmation.',
                        'suggested_document_name' => $suggestion['document_name'] ?? null,
                    ];
                } else {
                    $guidanceByItem[$item->id] = [
                        'status' => 'still_needed',
                        'expected' => $expected,
                        'message' => "Still needed: please upload {$expected}.",
                        'suggested_document_name' => null,
                    ];
                }
            }
        }

        return view('livewire.portal.checklist-index', [
            'checklists' => $checklists,
            'missingItems' => $missingItems,
            'guidanceByItem' => $guidanceByItem,
            'bookkeepingSummaries' => $bookkeepingSummaries,
        ]);
    }

    private function uploadNotesForChecklistItem(ChecklistItem $item): string
    {
        if ($item->checklist->type !== 'bookkeeping_monthly') {
            return 'Uploaded in response to checklist request: ' . $item->label;
        }

        $periodLabel = app(BookkeepingMonthlyChecklistService::class)->activePeriodLabel($item->checklist->taxCase);

        return 'Bookkeeping portal upload for ' . $periodLabel . ' request: ' . $item->label;
    }

    private function inferExpectedDocType(string $label): string
    {
        $labelLower = strtolower($label);

        if (str_contains($labelLower, 'w-2') || str_contains($labelLower, 'w2')) {
            return 'a W-2 form';
        }

        if (str_contains($labelLower, '1099')) {
            return 'a 1099 form';
        }

        if (str_contains($labelLower, 'paystub') || str_contains($labelLower, 'pay stub') || str_contains($labelLower, 'earnings')) {
            return 'a paystub';
        }

        if (str_contains($labelLower, 'passport')) {
            return 'a passport copy';
        }

        if (str_contains($labelLower, 'ssn')) {
            return 'an SSN card copy';
        }

        if (str_contains($labelLower, 'id')) {
            return 'a government-issued ID';
        }

        return 'the requested document';
    }
}
