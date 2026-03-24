<?php

namespace App\Services\Documents;

use App\Models\ChecklistItem;
use App\Models\TaxCase;

class ChecklistDocumentMatcher
{
    public function buildSuggestions(TaxCase $case): array
    {
        $case->loadMissing(['checklists.items.documentCategory', 'documents.category']);

        $items = [];

        foreach ($case->checklists as $checklist) {
            foreach ($checklist->items as $item) {
                if ($item->is_complete) {
                    continue;
                }

                $items[(string) $item->id] = $this->suggestForItem($item, $case);
            }
        }

        return [
            'rule_version' => 'v1',
            'generated_at' => now()->toIso8601String(),
            'items' => $items,
        ];
    }

    private function suggestForItem(ChecklistItem $item, TaxCase $case): array
    {
        $expected = $this->resolveExpectedCategory($item);
        $best = null;

        foreach ($case->documents as $doc) {
            $payload = $doc->getExtractionPayload();
            $extraction = $payload['extraction'] ?? [];
            $classification = $doc->ai_classification ?: $doc->category?->slug;
            $classification = is_string($classification) ? strtolower(trim($classification)) : null;

            $score = 0.0;
            $reasons = [];

            if (($extraction['status'] ?? null) === 'completed' && (bool) ($extraction['raw_valid'] ?? false) === true) {
                $score += 0.25;
                $reasons[] = 'extraction completed';
            } else {
                continue;
            }

            if ($expected !== null) {
                if ($classification === $expected) {
                    $score += 0.50;
                    $reasons[] = "classification matches {$expected}";
                } elseif ($expected === '1099' && is_string($classification) && str_starts_with($classification, '1099-')) {
                    $score += 0.45;
                    $reasons[] = 'classification matches 1099 family';
                } else {
                    $score -= 0.10;
                }
            }

            $fields = $payload['field_candidates'] ?? [];
            $fieldQuality = $this->fieldQualityBoost($classification, $fields);
            if ($fieldQuality['boost'] > 0) {
                $score += $fieldQuality['boost'];
                $reasons[] = $fieldQuality['reason'];
            }

            if ($this->labelMatchesFilename($item->label, $doc->original_filename)) {
                $score += 0.10;
                $reasons[] = 'filename matches checklist wording';
            }

            $score = max(0.0, min(1.0, $score));

            if ($best === null || $score > $best['score']) {
                $best = [
                    'score' => $score,
                    'doc' => $doc,
                    'classification' => $classification,
                    'reasons' => $reasons,
                    'field_schema' => $fieldQuality['schema'],
                    'field_confidence' => $fieldQuality['confidence'],
                    'extraction_status' => $extraction['status'] ?? null,
                ];
            }
        }

        if ($best === null || $best['score'] < 0.60) {
            return [
                'state' => 'not_matched',
                'confidence' => $best ? (int) round($best['score'] * 100) : 0,
                'document_id' => null,
                'document_name' => null,
                'document_classification' => null,
                'expected_category' => $expected,
                'reasons' => $best['reasons'] ?? ['no suitable document match found'],
                'evidence' => [
                    'extraction_status' => $best['extraction_status'] ?? null,
                    'field_schema' => $best['field_schema'] ?? null,
                    'field_confidence' => $best['field_confidence'] ?? null,
                ],
            ];
        }

        $state = $best['score'] >= 0.80 ? 'likely_satisfied' : 'needs_human_confirm';

        return [
            'state' => $state,
            'confidence' => (int) round($best['score'] * 100),
            'document_id' => $best['doc']->id,
            'document_name' => $best['doc']->original_filename,
            'document_classification' => $best['classification'],
            'expected_category' => $expected,
            'reasons' => $best['reasons'],
            'evidence' => [
                'extraction_status' => $best['extraction_status'],
                'field_schema' => $best['field_schema'],
                'field_confidence' => $best['field_confidence'],
            ],
        ];
    }

    private function resolveExpectedCategory(ChecklistItem $item): ?string
    {
        if ($item->documentCategory?->slug) {
            return strtolower($item->documentCategory->slug);
        }

        $label = strtolower($item->label);

        if (str_contains($label, 'w-2') || str_contains($label, 'w2')) {
            return 'w-2';
        }

        if (str_contains($label, '1099')) {
            return '1099';
        }

        if (str_contains($label, 'paystub') || str_contains($label, 'pay stub') || str_contains($label, 'earnings statement')) {
            return 'paystub';
        }

        if (str_contains($label, 'id') || str_contains($label, 'passport') || str_contains($label, 'ssn')) {
            return 'id-document';
        }

        return null;
    }

    private function fieldQualityBoost(?string $classification, array $fieldCandidates): array
    {
        $schema = null;

        if ($classification === 'w-2') {
            $schema = 'w2';
        } elseif (is_string($classification) && str_starts_with($classification, '1099-')) {
            $schema = 'form_1099';
        } elseif (isset($fieldCandidates['paystub']['updated_at'])) {
            $schema = 'paystub';
        }

        if (!$schema || !is_array($fieldCandidates[$schema] ?? null)) {
            return ['boost' => 0.0, 'reason' => '', 'schema' => $schema, 'confidence' => null];
        }

        $candidate = $fieldCandidates[$schema];
        $status = $candidate['status'] ?? null;
        $confidence = is_numeric($candidate['confidence'] ?? null) ? (int) $candidate['confidence'] : null;

        if ($status === 'completed' && $confidence !== null && $confidence >= 70) {
            return [
                'boost' => 0.20,
                'reason' => "{$schema} field candidate confidence {$confidence}",
                'schema' => $schema,
                'confidence' => $confidence,
            ];
        }

        if ($status === 'needs_review' && $confidence !== null && $confidence >= 55) {
            return [
                'boost' => 0.10,
                'reason' => "{$schema} field candidate needs review ({$confidence})",
                'schema' => $schema,
                'confidence' => $confidence,
            ];
        }

        return ['boost' => 0.0, 'reason' => '', 'schema' => $schema, 'confidence' => $confidence];
    }

    private function labelMatchesFilename(string $label, string $filename): bool
    {
        $label = strtolower($label);
        $filename = strtolower($filename);

        foreach (['w-2', 'w2', '1099', 'paystub', 'pay stub', 'passport', 'ssn', 'id'] as $token) {
            if (str_contains($label, $token) && str_contains($filename, str_replace(' ', '', $token))) {
                return true;
            }
        }

        return false;
    }
}

