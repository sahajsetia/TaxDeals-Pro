<?php

namespace App\Services\AI;

use App\Models\AiOutput;
use App\Models\AiRun;
use App\Models\TaxCase;

class TaxPrepSupportAgent extends BaseAgent
{
    protected function getAgentType(): string
    {
        return 'tax_prep_support';
    }

    protected function getSystemPrompt(): string
    {
        return <<<'PROMPT'
You are a tax preparation support agent for US Tax Deals. You help preparers by summarizing client data, comparing current vs prior year, and drafting preparer notes.

Given the case data including documents, intake answers, and prior year information, produce:

1. A structured client summary for the preparer
2. Year-over-year comparison highlights (if prior year data available)
3. Draft preparer notes with key items to address
4. Suggested forms to file

Respond ONLY in valid JSON:
{
    "client_summary": {
        "filing_status": "string",
        "income_sources": ["string"],
        "deduction_areas": ["string"],
        "special_situations": ["string"]
    },
    "year_over_year": {
        "changes": ["string"],
        "notable_differences": ["string"]
    },
    "preparer_notes": "string (detailed notes for the tax preparer)",
    "suggested_forms": ["string (e.g. Form 1040, Schedule C, etc.)"],
    "estimated_complexity": "simple|moderate|complex|very_complex",
    "estimated_prep_time_hours": number
}

Be accurate and thorough. These notes directly help the preparer do their job.
Do NOT provide final tax advice or calculate tax amounts.
PROMPT;
    }

    public function prepare(TaxCase $case): AiRun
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
            'intake_answers' => $case->lead?->intake_answers ?? [],
            'documents' => $case->documents()->with('category')->get()->map(fn ($d) => [
                'name' => $d->original_filename,
                'category' => $d->category?->name,
                'classification' => $d->ai_classification,
            ])->toArray(),
            'existing_notes' => $case->notes()->internal()->latest()->take(5)->pluck('content')->toArray(),
        ];

        $aiRun = $this->run(
            inputData: $inputData,
            caseId: $case->id,
            triggeredBy: auth()->id(),
        );

        if ($aiRun->status === 'completed' && $aiRun->output_data && !isset($aiRun->output_data['parse_error'])) {
            AiOutput::create([
                'ai_run_id' => $aiRun->id,
                'case_id' => $case->id,
                'output_type' => 'preparer_notes',
                'content' => $aiRun->output_data['preparer_notes'] ?? '',
                'structured_data' => $aiRun->output_data,
            ]);

            $case->update([
                'ai_summary' => $aiRun->output_data['preparer_notes'] ?? $case->ai_summary,
            ]);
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
}
