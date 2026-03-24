<?php

namespace App\Services\Bookkeeping;

use App\Models\Checklist;
use App\Models\ChecklistItem;
use App\Models\Document;
use App\Models\TaxCase;

class BookkeepingMonthlyChecklistService
{
    public const TEMPLATE_VERSION = 'v1';

    public function templateItems(): array
    {
        return [
            ['key' => 'bank_statements', 'label' => 'Bank Statements', 'description' => 'Primary operating and savings account statements for the active month.', 'is_required' => true],
            ['key' => 'credit_card_statements', 'label' => 'Credit Card Statements', 'description' => 'All business credit card statements for the active month.', 'is_required' => true],
            ['key' => 'payroll_reports', 'label' => 'Payroll Reports', 'description' => 'Payroll register, tax filings, or payroll summary for the month.', 'is_required' => false],
            ['key' => 'sales_summaries', 'label' => 'Sales Summaries', 'description' => 'Monthly sales summaries, POS exports, or revenue detail.', 'is_required' => false],
            ['key' => 'loan_statements', 'label' => 'Loan Statements', 'description' => 'Any loan, line of credit, or financing statements for the month.', 'is_required' => false],
            ['key' => 'merchant_processor_reports', 'label' => 'Merchant Processor Reports', 'description' => 'Stripe, Square, PayPal, or merchant processor settlement reports.', 'is_required' => false],
        ];
    }

    public function activePeriodLabel(TaxCase $case): string
    {
        $meta = is_array($case->metadata ?? null) ? $case->metadata : [];
        $bookkeeping = is_array($meta['bookkeeping'] ?? null) ? $meta['bookkeeping'] : [];

        return (string) ($bookkeeping['service_period_label']
            ?? $bookkeeping['period_label']
            ?? now()->format('F Y'));
    }

    public function activeChecklist(TaxCase $case): ?Checklist
    {
        $case->loadMissing('checklists.items');

        $meta = is_array($case->metadata ?? null) ? $case->metadata : [];
        $bookkeeping = is_array($meta['bookkeeping'] ?? null) ? $meta['bookkeeping'] : [];
        $periodLabel = $this->activePeriodLabel($case);
        $activeChecklistId = (int) ($bookkeeping['monthly_checklist']['active_checklist_id'] ?? 0);

        if ($activeChecklistId > 0) {
            $found = $case->checklists->firstWhere('id', $activeChecklistId);
            if ($found && $found->type === 'bookkeeping_monthly' && $found->name === $this->checklistName($periodLabel)) {
                return $found;
            }
        }

        return $case->checklists
            ->first(fn ($checklist) => $checklist->type === 'bookkeeping_monthly' && $checklist->name === $this->checklistName($periodLabel));
    }

    public function summarizeForCase(TaxCase $case): array
    {
        $checklist = $this->activeChecklist($case);
        $templateItems = collect($this->templateItems());
        $requestLoopItems = $this->requestLoopItems($case);

        if (!$checklist) {
            $requiredTotal = $templateItems->where('is_required', true)->count();

            return [
                'initialized' => false,
                'checklist' => null,
                'period_label' => $this->activePeriodLabel($case),
                'template_version' => self::TEMPLATE_VERSION,
                'required_total' => $requiredTotal,
                'completed_required' => 0,
                'missing_required' => $requiredTotal,
                'items' => $templateItems->map(function (array $item) {
                    return array_merge($item, [
                        'id' => null,
                        'status' => 'pending',
                        'is_complete' => false,
                        'request_state' => null,
                        'portal_status' => 'still_needed',
                    ]);
                })->values(),
            ];
        }

        $checklist->loadMissing('items');
        $items = $checklist->items->map(function ($item) use ($requestLoopItems) {
            $requestState = is_array($requestLoopItems[(string) $item->id] ?? null) ? $requestLoopItems[(string) $item->id] : null;
            $portalStatus = $item->is_complete
                ? 'confirmed_received'
                : (($requestState['review_state'] ?? null) === 'awaiting_review'
                    ? 'uploaded_awaiting_review'
                    : (($requestState['status'] ?? null) === 'resolved'
                    ? 'resolved'
                    : 'still_needed'));

            return [
                'id' => $item->id,
                'key' => $this->slugify($item->label),
                'label' => $item->label,
                'description' => $item->description,
                'is_required' => (bool) $item->is_required,
                'is_complete' => (bool) $item->is_complete,
                'status' => $item->is_complete ? 'received' : 'missing',
                'request_state' => $requestState,
                'portal_status' => $portalStatus,
            ];
        })->values();

        $requiredTotal = $checklist->items->where('is_required', true)->count();
        $completedRequired = $checklist->items->where('is_required', true)->where('is_complete', true)->count();

        return [
            'initialized' => true,
            'checklist' => $checklist,
            'period_label' => $this->activePeriodLabel($case),
            'template_version' => self::TEMPLATE_VERSION,
            'required_total' => $requiredTotal,
            'completed_required' => $completedRequired,
            'missing_required' => max($requiredTotal - $completedRequired, 0),
            'items' => $items,
        ];
    }

    public function syncForActivePeriod(TaxCase $case, ?int $userId = null): Checklist
    {
        $case->loadMissing('checklists.items');

        $periodLabel = $this->activePeriodLabel($case);
        $name = $this->checklistName($periodLabel);

        $checklist = $case->checklists()->firstOrCreate(
            [
                'type' => 'bookkeeping_monthly',
                'name' => $name,
            ],
            [
                'description' => 'Recurring monthly bookkeeping inputs for ' . $periodLabel,
                'is_complete' => false,
            ]
        );

        $templateItems = collect($this->templateItems());

        foreach ($templateItems as $index => $templateItem) {
            $checklist->items()->firstOrCreate(
                ['label' => $templateItem['label']],
                [
                    'description' => $templateItem['description'],
                    'is_required' => $templateItem['is_required'],
                    'is_complete' => false,
                    'sort_order' => $index + 1,
                ]
            );
        }

        $checklist->refresh();
        $checklist->load('items');
        $checklist->refreshCompletion();

        $meta = is_array($case->metadata ?? null) ? $case->metadata : [];
        $meta['bookkeeping'] = is_array($meta['bookkeeping'] ?? null) ? $meta['bookkeeping'] : [];
        $meta['bookkeeping']['monthly_checklist'] = [
            'template_version' => self::TEMPLATE_VERSION,
            'active_period_label' => $periodLabel,
            'active_checklist_id' => $checklist->id,
            'synced_at' => now()->toIso8601String(),
            'synced_by_user_id' => $userId,
            'item_count' => $checklist->items->count(),
        ];
        $case->update(['metadata' => $meta]);

        return $checklist;
    }

    public function requestLoopItems(TaxCase $case): array
    {
        $meta = is_array($case->metadata ?? null) ? $case->metadata : [];
        $bookkeeping = is_array($meta['bookkeeping'] ?? null) ? $meta['bookkeeping'] : [];
        $requestLoop = is_array($bookkeeping['request_loop'] ?? null) ? $bookkeeping['request_loop'] : [];

        return is_array($requestLoop['items'] ?? null) ? $requestLoop['items'] : [];
    }

    public function recordPortalUpload(
        TaxCase $case,
        ChecklistItem $item,
        Document $document,
        ?int $userId = null,
        ?string $userName = null,
        ?string $note = null
    ): void {
        $meta = is_array($case->metadata ?? null) ? $case->metadata : [];
        $meta['bookkeeping'] = is_array($meta['bookkeeping'] ?? null) ? $meta['bookkeeping'] : [];
        $bookkeeping = $meta['bookkeeping'];
        $periodLabel = $this->activePeriodLabel($case);

        $requestLoop = is_array($bookkeeping['request_loop'] ?? null) ? $bookkeeping['request_loop'] : [];
        $requestLoop['period_label'] = $periodLabel;
        $requestLoop['items'] = is_array($requestLoop['items'] ?? null) ? $requestLoop['items'] : [];

        $existing = is_array($requestLoop['items'][(string) $item->id] ?? null) ? $requestLoop['items'][(string) $item->id] : [];
        $requestLoop['items'][(string) $item->id] = array_merge($existing, [
            'checklist_item_id' => $item->id,
            'label' => $item->label,
            'period_label' => $periodLabel,
            'status' => $item->is_complete ? 'resolved' : ($existing['status'] ?? 'requested'),
            'review_state' => 'awaiting_review',
            'last_uploaded_at' => now()->toIso8601String(),
            'last_uploaded_document_id' => $document->id,
            'last_uploaded_document_name' => $document->original_filename,
            'last_uploaded_by_user_id' => $userId,
            'last_uploaded_by_name' => $userName,
            'last_note' => $note ?: ($existing['last_note'] ?? null),
        ]);

        $history = is_array($bookkeeping['history'] ?? null) ? $bookkeeping['history'] : [];
        $history[] = [
            'action' => 'portal_upload_linked',
            'at' => now()->toIso8601String(),
            'by_user_id' => $userId,
            'by_name' => $userName,
            'note' => $note,
            'period_label' => $periodLabel,
            'checklist_item_id' => $item->id,
            'checklist_item_label' => $item->label,
            'document_id' => $document->id,
            'document_name' => $document->original_filename,
            'upload_source' => 'portal',
        ];

        $bookkeeping['request_loop'] = $requestLoop;
        $bookkeeping['history'] = array_slice($history, -200);
        $bookkeeping['last_action'] = [
            'action' => 'portal_upload_linked',
            'at' => now()->toIso8601String(),
            'by_user_id' => $userId,
            'by_name' => $userName,
            'note' => $note,
            'period_label' => $periodLabel,
        ];
        $bookkeeping['last_activity_at'] = now()->toIso8601String();

        $meta['bookkeeping'] = $bookkeeping;
        $case->update(['metadata' => $meta]);
    }

    private function checklistName(string $periodLabel): string
    {
        return 'Monthly Inputs · ' . $periodLabel;
    }

    private function slugify(string $value): string
    {
        return str($value)->lower()->replace(' ', '_')->toString();
    }
}
