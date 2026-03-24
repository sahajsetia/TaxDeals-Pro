<?php

namespace App\Services\AI;

use App\Models\AiOutput;
use App\Models\AiRun;
use App\Models\ReviewFlag;
use App\Models\TaxCase;

class ComplianceRiskAgent extends BaseAgent
{
    protected function getAgentType(): string
    {
        return 'compliance_risk';
    }

    protected function getSystemPrompt(): string
    {
        return <<<'PROMPT'
You are a compliance and risk assessment agent for US Tax Deals. You analyze case data to flag potential compliance issues, missing forms, and risk factors.

Analyze the case and produce risk flags in these categories:
- compliance: FBAR/FATCA issues, multi-state filing, international exposure
- accuracy: Data inconsistencies, unusual amounts, suspicious patterns
- missing_data: Missing documents, incomplete information, unsigned forms
- risk: High audit risk factors, aggressive positions, entity mismatches
- deadline: Approaching deadlines, extension needs, penalty exposure

Respond ONLY in valid JSON:
{
    "risk_assessment": {
        "overall_risk_level": "low|medium|high|critical",
        "confidence": 0.0 to 1.0
    },
    "flags": [
        {
            "severity": "info|warning|critical",
            "category": "compliance|accuracy|missing_data|risk|deadline",
            "title": "string",
            "description": "string",
            "recommended_action": "string"
        }
    ],
    "compliance_notes": "string",
    "requires_human_review": true/false,
    "review_reason": "string or null"
}

Be thorough but avoid false positives. Critical flags should only be raised for genuine compliance concerns.
Do NOT provide final tax advice. Flag issues for human review.
PROMPT;
    }

    public function assess(TaxCase $case): AiRun
    {
        $inputData = [
            'case_number' => $case->case_number,
            'service_type' => $case->serviceType->name,
            'tax_year' => $case->tax_year,
            'client_name' => $case->client->name,
            'filing_status' => $case->client->filing_status,
            'state' => $case->client->state,
            'lead_answers' => $case->lead?->intake_answers ?? [],
            'documents' => $case->documents->map(fn ($d) => [
                'name' => $d->original_filename,
                'category' => $d->ai_classification,
                'status' => $d->status,
            ])->toArray(),
            'missing_items_count' => $case->missingItems()->missing()->count(),
            'deadline' => $case->filing_deadline?->toDateString(),
        ];

        $aiRun = $this->run(
            inputData: $inputData,
            caseId: $case->id,
            triggeredBy: auth()->id(),
        );

        if ($aiRun->status === 'completed' && $aiRun->output_data && !isset($aiRun->output_data['parse_error'])) {
            $this->applyAssessment($case, $aiRun->output_data, $aiRun);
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

    private function applyAssessment(TaxCase $case, array $results, AiRun $aiRun): void
    {
        $riskFlags = $results['flags'] ?? [];
        $case->update([
            'risk_flags' => $riskFlags,
        ]);

        AiOutput::create([
            'ai_run_id' => $aiRun->id,
            'case_id' => $case->id,
            'output_type' => 'risk_assessment',
            'content' => $results['compliance_notes'] ?? '',
            'structured_data' => $results,
            'confidence' => $results['risk_assessment']['confidence'] ?? null,
        ]);
    }
}
