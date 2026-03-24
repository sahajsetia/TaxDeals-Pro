<?php

namespace App\Services\Cases;

use App\Models\TaxCase;

class CaseReadinessService
{
    public function evaluate(TaxCase $case): array
    {
        $case->loadMissing(['checklists.items', 'documents']);

        $allItems = $case->checklists->flatMap(fn ($checklist) => $checklist->items);
        $requiredItems = $allItems->where('is_required', true);
        $incompleteRequired = $requiredItems->where('is_complete', false);

        $meta = $case->metadata ?? [];
        $suggestions = is_array($meta['checklist_match_suggestions']['items'] ?? null)
            ? $meta['checklist_match_suggestions']['items']
            : [];

        $pendingSuggestionCount = $incompleteRequired->filter(function ($item) use ($suggestions) {
            $s = $suggestions[(string) $item->id] ?? null;
            if (!is_array($s)) {
                return false;
            }

            return in_array(($s['state'] ?? null), ['likely_satisfied', 'needs_human_confirm'], true)
                && !empty($s['document_id']);
        })->count();

        $extractionIssueCount = $case->documents->filter(function ($doc) {
            $payload = $doc->getExtractionPayload();
            $status = $payload['extraction']['status'] ?? null;
            return in_array($status, ['failed', 'needs_review'], true);
        })->count();

        $missingRequiredCount = $incompleteRequired->count();

        $state = 'blocked_missing_docs';
        $reasons = [];

        if ($missingRequiredCount > 0) {
            if ($pendingSuggestionCount > 0) {
                $state = 'awaiting_staff_confirmation';
                $reasons[] = "{$pendingSuggestionCount} checklist item(s) have suggested document matches awaiting staff confirmation";
            } else {
                $state = 'blocked_missing_docs';
                $reasons[] = "{$missingRequiredCount} required checklist item(s) still incomplete";
            }
        } else {
            if ($extractionIssueCount > 0) {
                $state = 'needs_human_review';
                $reasons[] = "{$extractionIssueCount} uploaded document(s) still in failed/needs-review extraction state";
            } elseif (in_array($case->status, ['in_preparation', 'quality_check', 'in_review', 'client_review', 'approved', 'filing', 'filed', 'completed'], true)) {
                $state = 'ready_for_reviewer';
                $reasons[] = 'Required checklist items are complete and no extraction review blockers remain';
            } else {
                $state = 'ready_for_preparer';
                $reasons[] = 'Required checklist items are complete and no extraction review blockers remain';
            }
        }

        $meta = $case->metadata ?? [];
        $readinessMeta = is_array($meta['case_readiness_meta'] ?? null) ? $meta['case_readiness_meta'] : [];
        $enteredAt = $readinessMeta['entered_at'] ?? null;

        if (($readinessMeta['last_state'] ?? null) !== $state || !$enteredAt) {
            $enteredAt = $this->inferEnteredAt($case, $state, $incompleteRequired->all());
            $meta['case_readiness_meta'] = [
                'last_state' => $state,
                'entered_at' => $enteredAt,
                'updated_at' => now()->toIso8601String(),
            ];
            $case->update(['metadata' => $meta]);
        }

        return [
            'state' => $state,
            'reasons' => $reasons,
            'signals' => [
                'required_total' => $requiredItems->count(),
                'missing_required' => $missingRequiredCount,
                'pending_staff_confirmation' => $pendingSuggestionCount,
                'extraction_issues' => $extractionIssueCount,
            ],
            'entered_at' => $enteredAt,
            'computed_at' => now()->toIso8601String(),
        ];
    }

    private function inferEnteredAt(TaxCase $case, string $state, array $incompleteRequiredItems): string
    {
        if ($state === 'awaiting_staff_confirmation') {
            $meta = $case->metadata ?? [];
            $lastGeneratedAt = $meta['checklist_match_suggestions_meta']['last_generated_at'] ?? null;
            return is_string($lastGeneratedAt) && $lastGeneratedAt !== '' ? $lastGeneratedAt : $case->updated_at->toIso8601String();
        }

        if ($state === 'blocked_missing_docs') {
            $oldest = collect($incompleteRequiredItems)
                ->filter(fn ($item) => $item && $item->updated_at)
                ->sortBy('updated_at')
                ->first();

            return $oldest?->updated_at?->toIso8601String() ?? $case->updated_at->toIso8601String();
        }

        if ($state === 'needs_human_review') {
            $oldest = $case->documents
                ->filter(function ($doc) {
                    $payload = $doc->getExtractionPayload();
                    return in_array($payload['extraction']['status'] ?? null, ['failed', 'needs_review'], true);
                })
                ->sortBy('updated_at')
                ->first();

            return $oldest?->updated_at?->toIso8601String() ?? $case->updated_at->toIso8601String();
        }

        return $case->updated_at->toIso8601String();
    }
}
