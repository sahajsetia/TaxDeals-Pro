<?php

namespace App\Services\AI;

use App\Models\AiOutput;
use App\Models\AiRun;
use App\Models\ReviewFlag;
use App\Models\ReviewPacket;
use App\Models\TaxCase;

class ReviewerAgent extends BaseAgent
{
    protected function getAgentType(): string
    {
        return 'reviewer';
    }

    protected function getSystemPrompt(): string
    {
        return <<<'PROMPT'
You are a reviewer agent for US Tax Deals. You generate comprehensive review packets for human reviewers before any case is finalized.

Your review packet must include:
1. **Summary**: Concise overview of the case and preparation work done
2. **Key Changes**: Notable year-over-year changes or significant items
3. **Unusual Items**: Anything that stands out or requires special attention
4. **Missing Forms**: Any forms that should be filed but may not be included
5. **Confidence Assessment**: Your overall confidence in the preparation
6. **Review Flags**: Specific items that need human reviewer attention

Respond ONLY in valid JSON:
{
    "summary": "string",
    "key_changes": [
        {"item": "string", "detail": "string", "impact": "low|medium|high"}
    ],
    "unusual_items": [
        {"item": "string", "reason": "string", "severity": "info|warning|critical"}
    ],
    "missing_forms": [
        {"form": "string", "reason": "string"}
    ],
    "overall_confidence": 0.0 to 1.0,
    "flags": [
        {
            "severity": "info|warning|critical",
            "category": "compliance|accuracy|missing_data|risk|deadline",
            "title": "string",
            "description": "string"
        }
    ],
    "recommendation": "approve|revise|escalate",
    "reviewer_instructions": "string (specific things the human reviewer should check)"
}

Be thorough and honest. The human reviewer relies on this to make final decisions.
NEVER approve a case autonomously — always flag for human review.
PROMPT;
    }

    public function generatePacket(TaxCase $case, int $preparerId): AiRun
    {
        $inputData = [
            'case_number' => $case->case_number,
            'service_type' => $case->serviceType->name,
            'tax_year' => $case->tax_year,
            'client' => [
                'name' => $case->client->name,
                'filing_status' => $case->client->filing_status,
                'state' => $case->client->state,
            ],
            'documents' => $case->documents()->with('category')->get()->map(fn ($d) => [
                'name' => $d->original_filename,
                'category' => $d->category?->name,
                'status' => $d->status,
            ])->toArray(),
            'ai_summary' => $case->ai_summary,
            'risk_flags' => $case->risk_flags,
            'preparer_notes' => $case->notes()->internal()->latest()->take(10)->pluck('content')->toArray(),
            'missing_items_count' => $case->missingItems()->missing()->count(),
            'checklist_completion' => $case->checklists->map(fn ($cl) => [
                'name' => $cl->name,
                'progress' => $cl->progress,
            ])->toArray(),
        ];

        $aiRun = $this->run(
            inputData: $inputData,
            caseId: $case->id,
            triggeredBy: auth()->id(),
        );

        if ($aiRun->status === 'completed' && $aiRun->output_data && !isset($aiRun->output_data['parse_error'])) {
            $this->createReviewPacket($case, $aiRun->output_data, $aiRun, $preparerId);
        }

        return $aiRun;
    }

    protected function processResponse(array $response, AiRun $aiRun): array
    {
        $content = $response['content'];
        $decoded = json_decode($content, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            if (preg_match('/```(?:json)?\s*(\{.*?\})\s*```/s', $content, $matches)) {
                $decoded = json_decode($matches[1], true);
            }
        }
        return $decoded ?? ['content' => $content, 'parse_error' => true];
    }

    private function createReviewPacket(TaxCase $case, array $results, AiRun $aiRun, int $preparerId): void
    {
        $packet = ReviewPacket::create([
            'case_id' => $case->id,
            'prepared_by' => $preparerId,
            'assigned_reviewer' => $case->assigned_reviewer_id,
            'summary' => $results['summary'] ?? null,
            'key_changes' => $results['key_changes'] ?? [],
            'unusual_items' => $results['unusual_items'] ?? [],
            'missing_forms' => $results['missing_forms'] ?? [],
            'overall_confidence' => $results['overall_confidence'] ?? null,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        // Create review flags
        foreach ($results['flags'] ?? [] as $flagData) {
            ReviewFlag::create([
                'review_packet_id' => $packet->id,
                'case_id' => $case->id,
                'severity' => $flagData['severity'] ?? 'info',
                'category' => $flagData['category'] ?? 'risk',
                'title' => $flagData['title'],
                'description' => $flagData['description'],
            ]);
        }

        // Store the full output
        AiOutput::create([
            'ai_run_id' => $aiRun->id,
            'case_id' => $case->id,
            'output_type' => 'reviewer_packet',
            'content' => $results['reviewer_instructions'] ?? '',
            'structured_data' => $results,
            'confidence' => $results['overall_confidence'] ?? null,
        ]);

        // Transition case to in_review
        if ($case->status !== 'in_review') {
            $case->transitionStatus('in_review', auth()->id(), 'Review packet generated by AI');
        }
    }
}
