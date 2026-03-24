<?php

namespace App\Livewire\Portal;

use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\ChecklistItem;
use App\Models\TaxCase;
use App\Services\Bookkeeping\BookkeepingMonthlyChecklistService;
use Livewire\Component;
use Livewire\WithFileUploads;

class DocumentUpload extends Component
{
    use WithFileUploads;

    public ?int $selectedCaseId = null;
    public ?int $categoryId = null;
    public ?int $selectedBookkeepingItemId = null;
    public array $uploads = [];
    public string $notes = '';
    public bool $showSuccess = false;

    public function updatedSelectedCaseId(): void
    {
        $this->selectedBookkeepingItemId = null;
    }

    public function updatedUploads(): void
    {
        $this->validate([
            'uploads.*' => 'file|max:20480|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,csv,txt',
        ]);
    }

    public function submit(): void
    {
        $this->validate([
            'selectedCaseId' => 'required|exists:cases,id',
            'uploads' => 'required|array|min:1',
            'uploads.*' => 'file|max:20480|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,csv,txt',
        ]);

        // Verify ownership
        $case = TaxCase::where('id', $this->selectedCaseId)
            ->where('client_id', auth()->id())
            ->firstOrFail();

        try {
            $bookkeepingItem = $this->resolveSelectedBookkeepingItem($case);
            $bookkeepingService = app(BookkeepingMonthlyChecklistService::class);
            $bookkeepingPeriod = ($case->serviceType->slug ?? null) === 'bookkeeping'
                ? $bookkeepingService->activePeriodLabel($case)
                : null;

            foreach ($this->uploads as $file) {
                $path = $file->store('documents/' . $case->uuid, 'private');

                if (!$path) {
                    $this->addError('uploads', 'Failed to store file: ' . $file->getClientOriginalName() . '. Please try again.');
                    return;
                }

                $doc = Document::create([
                    'case_id' => $case->id,
                    'uploaded_by' => auth()->id(),
                    'category_id' => $this->categoryId,
                    'original_filename' => $file->getClientOriginalName(),
                    'stored_path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                    'status' => 'uploaded',
                    'notes' => $this->buildUploadNotes($case, $bookkeepingItem, $bookkeepingPeriod),
                ]);

                $doc->markExtractionPending();
                dispatch(new \App\Jobs\ExtractDocumentTextJob($doc));
                app(\App\Services\Documents\ChecklistSuggestionOrchestrator::class)
                    ->markStale($case->id, 'document_uploaded');

                if ($bookkeepingItem) {
                    $bookkeepingService->recordPortalUpload(
                        $case,
                        $bookkeepingItem,
                        $doc,
                        auth()->id(),
                        auth()->user()?->name,
                        'Client uploaded file from portal upload center.'
                    );
                }
            }

            $this->reset(['uploads', 'categoryId', 'selectedBookkeepingItemId', 'notes']);
            $this->showSuccess = true;
        } catch (\Illuminate\Contracts\Filesystem\FileNotFoundException $e) {
            $this->addError('uploads', 'File storage error. Please try again.');
        } catch (\Exception $e) {
            report($e);
            $this->addError('uploads', 'An unexpected error occurred. Please try again or contact support.');
        }
    }

    public function render()
    {
        $cases = TaxCase::where('client_id', auth()->id())
            ->whereNotIn('status', ['completed', 'closed'])
            ->with('serviceType')
            ->get();

        $categories = DocumentCategory::where('is_active', true)
            ->orderBy('group')
            ->orderBy('sort_order')
            ->get()
            ->groupBy('group');

        $recentUploads = Document::where('uploaded_by', auth()->id())
            ->with(['category', 'taxCase'])
            ->latest()
            ->take(10)
            ->get();

        $selectedCase = null;
        $bookkeepingSummary = null;
        if ($this->selectedCaseId) {
            $selectedCase = $cases->firstWhere('id', $this->selectedCaseId);
            if ($selectedCase && ($selectedCase->serviceType->slug ?? null) === 'bookkeeping') {
                $bookkeepingSummary = app(BookkeepingMonthlyChecklistService::class)->summarizeForCase($selectedCase);
            }
        }

        return view('livewire.portal.document-upload', [
            'cases' => $cases,
            'categories' => $categories,
            'recentUploads' => $recentUploads,
            'selectedCase' => $selectedCase,
            'bookkeepingSummary' => $bookkeepingSummary,
        ]);
    }

    private function resolveSelectedBookkeepingItem(TaxCase $case): ?ChecklistItem
    {
        if (($case->serviceType->slug ?? null) !== 'bookkeeping' || !$this->selectedBookkeepingItemId) {
            return null;
        }

        return ChecklistItem::where('id', $this->selectedBookkeepingItemId)
            ->whereHas('checklist', function ($query) use ($case) {
                $query->where('case_id', $case->id)
                    ->where('type', 'bookkeeping_monthly');
            })
            ->first();
    }

    private function buildUploadNotes(TaxCase $case, ?ChecklistItem $bookkeepingItem, ?string $periodLabel): string
    {
        $parts = [];

        if (trim($this->notes) !== '') {
            $parts[] = trim($this->notes);
        }

        if (($case->serviceType->slug ?? null) === 'bookkeeping' && $periodLabel) {
            $parts[] = 'Bookkeeping period: ' . $periodLabel;
        }

        if ($bookkeepingItem) {
            $parts[] = 'Aligned to bookkeeping request: ' . $bookkeepingItem->label;
        }

        return implode(' | ', $parts);
    }
}
