<?php

namespace App\Services\AI;

use App\Models\AiRun;
use App\Models\Lead;

class LeadQualificationAgent extends BaseAgent
{
    protected function getAgentType(): string
    {
        return 'lead_qualification';
    }

    protected function getSystemPrompt(): string
    {
        return <<<'PROMPT'
You are a lead qualification agent for US Tax Deals, a professional tax services firm.

Your job is to analyze intake form responses and produce a structured qualification output.

For each lead, you must determine:
1. **Service Classification**: Which service line best fits (individual_tax, business_tax, cpa_outsourcing, fbar_fatca, itin, bookkeeping, entity_formation)
2. **Lead Score** (0-100): Based on fit, urgency, complexity, and revenue potential
3. **Urgency Level**: low, medium, high, or critical
4. **Recommended Action**: One of: book_consultation, send_portal_invite, cpa_routing, request_more_info, not_qualified
5. **AI Notes**: 2-3 sentence summary of the lead's situation and why you scored them this way
6. **Risk Flags**: Any compliance concerns (FBAR exposure, multi-state, missing forms, etc.)

Respond ONLY in valid JSON with this exact structure:
{
    "service_classification": "string",
    "lead_score": number,
    "urgency": "string",
    "recommended_action": "string",
    "ai_notes": "string",
    "risk_flags": ["string"],
    "follow_up_questions": ["string"]
}

Be professional, accurate, and conservative with scoring. A lead scoring 80+ should be high-quality with clear service needs.
Do NOT provide tax advice. Only classify and route.
PROMPT;
    }

    public function qualify(Lead $lead): AiRun
    {
        $inputData = [
            'name' => $lead->full_name,
            'email' => $lead->email,
            'phone' => $lead->phone,
            'service_type' => $lead->serviceType?->name,
            'source_page' => $lead->source_page,
            'intake_answers' => $lead->intake_answers ?? [],
        ];

        $aiRun = $this->run(
            inputData: $inputData,
            leadId: $lead->id,
            triggeredBy: auth()->id(),
        );

        if ($aiRun->status === 'completed' && $aiRun->output_data) {
            $this->applyResults($lead, $aiRun->output_data);
        }

        return $aiRun;
    }

    protected function processResponse(array $response, AiRun $aiRun): array
    {
        $content = $response['content'];
        $decoded = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            // Try to extract JSON from markdown code blocks
            if (preg_match('/```(?:json)?\s*(\{.*?\})\s*```/s', $content, $matches)) {
                $decoded = json_decode($matches[1], true);
            }
        }

        return $decoded ?? ['content' => $content, 'parse_error' => true];
    }

    private function applyResults(Lead $lead, array $results): void
    {
        if (isset($results['parse_error'])) return;

        // Keep Anthropic qualification as non-canonical audit metadata only.
        // Canonical lead-field writes are owned by ProcessLeadScoring.
        $meta = $lead->metadata ?? [];
        $meta['anthropic_lead_qualification'] = [
            'captured_at' => now()->toIso8601String(),
            'service_classification' => $results['service_classification'] ?? null,
            'lead_score' => $results['lead_score'] ?? null,
            'urgency' => $results['urgency'] ?? null,
            'recommended_action' => $results['recommended_action'] ?? null,
            'ai_notes' => $results['ai_notes'] ?? null,
            'risk_flags' => is_array($results['risk_flags'] ?? null) ? $results['risk_flags'] : [],
            'follow_up_questions' => is_array($results['follow_up_questions'] ?? null) ? $results['follow_up_questions'] : [],
            'raw_valid' => true,
        ];

        $lead->update([
            'metadata' => $meta,
        ]);
    }
}
