<?php

namespace App\Services\Documents;

use App\Models\TaxCase;

class ChecklistSuggestionOrchestrator
{
    public function markStale(TaxCase|int $caseOrId, string $reason): void
    {
        $case = $caseOrId instanceof TaxCase ? $caseOrId : TaxCase::find($caseOrId);
        if (!$case) {
            return;
        }

        $meta = $case->metadata ?? [];
        $state = $meta['checklist_match_suggestions_meta'] ?? [];
        if (!is_array($state)) {
            $state = [];
        }

        $reasons = is_array($state['stale_reasons'] ?? null) ? $state['stale_reasons'] : [];
        if (!in_array($reason, $reasons, true)) {
            $reasons[] = $reason;
        }

        $state['state'] = 'stale';
        $state['stale_since'] = $state['stale_since'] ?? now()->toIso8601String();
        $state['last_trigger_reason'] = $reason;
        $state['last_trigger_at'] = now()->toIso8601String();
        $state['stale_reasons'] = array_slice($reasons, -5);
        $state['last_generated_at'] = $state['last_generated_at'] ?? ($meta['checklist_match_suggestions']['generated_at'] ?? null);

        $meta['checklist_match_suggestions_meta'] = $state;
        $case->update(['metadata' => $meta]);
    }

    public function refresh(TaxCase|int $caseOrId, ?int $refreshedByUserId = null): array
    {
        $case = $caseOrId instanceof TaxCase ? $caseOrId : TaxCase::findOrFail($caseOrId);
        $case->load(['checklists.items.documentCategory', 'documents.category']);

        $suggestions = app(ChecklistDocumentMatcher::class)->buildSuggestions($case);
        $suggestions = $this->attachSuggestionVersions($suggestions);

        $meta = $case->metadata ?? [];
        $meta['checklist_match_suggestions'] = $suggestions;
        $meta['checklist_match_suggestions_meta'] = [
            'state' => 'fresh',
            'last_generated_at' => $suggestions['generated_at'] ?? now()->toIso8601String(),
            'stale_since' => null,
            'last_trigger_reason' => null,
            'last_trigger_at' => now()->toIso8601String(),
            'stale_reasons' => [],
            'last_refreshed_by' => $refreshedByUserId,
        ];

        $case->update(['metadata' => $meta]);

        return $suggestions;
    }

    private function attachSuggestionVersions(array $suggestions): array
    {
        $generatedAt = (string) ($suggestions['generated_at'] ?? now()->toIso8601String());
        $ruleVersion = (string) ($suggestions['rule_version'] ?? 'v1');
        $items = $suggestions['items'] ?? [];

        if (!is_array($items)) {
            $items = [];
        }

        foreach ($items as $itemId => $suggestion) {
            if (!is_array($suggestion)) {
                continue;
            }

            $items[$itemId]['_version'] = hash('sha256', json_encode([
                'item_id' => (string) $itemId,
                'generated_at' => $generatedAt,
                'rule_version' => $ruleVersion,
                'suggestion' => $suggestion,
            ], JSON_UNESCAPED_UNICODE));
        }

        $suggestions['items'] = $items;
        return $suggestions;
    }
}
