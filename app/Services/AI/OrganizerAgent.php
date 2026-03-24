<?php

namespace App\Services\AI;

use App\Models\AiRun;
use App\Models\AiOutput;
use App\Models\Checklist;
use App\Models\ChecklistItem;
use App\Models\DocumentCategory;
use App\Models\TaxCase;

class OrganizerAgent extends BaseAgent
{
    protected function getAgentType(): string
    {
        return 'organizer';
    }

    protected function getSystemPrompt(): string
    {
        return <<<'PROMPT'
You are an organizer agent for US Tax Deals. Your job is to build a client-specific checklist of required documents and information based on their case details.

Given a case's service type, intake answers, and any existing documents, produce:

1. A categorized checklist of required documents
2. Follow-up questions that need answers from the client
3. A completion assessment of what's already provided vs. what's missing

Respond ONLY in valid JSON:
{
    "checklists": [
        {
            "name": "Required Documents",
            "type": "documents",
            "items": [
                {
                    "label": "string",
                    "description": "string",
                    "document_category_slug": "string",
                    "is_required": true/false
                }
            ]
        }
    ],
    "follow_up_questions": [
        {
            "question": "string",
            "priority": "low|normal|high",
            "context": "why this question matters"
        }
    ],
    "completion_summary": "string"
}
PROMPT;
    }

    public function organize(TaxCase $case): AiRun
    {
        $inputData = [
            'case_number' => $case->case_number,
            'service_type' => $case->serviceType->name,
            'service_slug' => $case->serviceType->slug,
            'tax_year' => $case->tax_year,
            'lead_intake_answers' => $case->lead?->intake_answers ?? [],
            'existing_documents' => $case->documents->map(fn ($d) => [
                'name' => $d->original_filename,
                'category' => $d->category?->slug,
                'status' => $d->status,
            ])->toArray(),
            'required_documents' => $case->serviceType->required_documents ?? [],
        ];

        $aiRun = $this->run(
            inputData: $inputData,
            caseId: $case->id,
            triggeredBy: auth()->id(),
        );

        if ($aiRun->status === 'completed' && $aiRun->output_data && !isset($aiRun->output_data['parse_error'])) {
            $this->buildChecklists($case, $aiRun->output_data, $aiRun);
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

    private function buildChecklists(TaxCase $case, array $results, AiRun $aiRun): void
    {
        foreach ($results['checklists'] ?? [] as $checklistData) {
            $checklist = Checklist::create([
                'case_id' => $case->id,
                'name' => $checklistData['name'],
                'type' => $checklistData['type'] ?? 'documents',
            ]);

            foreach ($checklistData['items'] ?? [] as $index => $itemData) {
                $docCategory = isset($itemData['document_category_slug'])
                    ? DocumentCategory::where('slug', $itemData['document_category_slug'])->first()
                    : null;

                ChecklistItem::create([
                    'checklist_id' => $checklist->id,
                    'document_category_id' => $docCategory?->id,
                    'label' => $itemData['label'],
                    'description' => $itemData['description'] ?? null,
                    'is_required' => $itemData['is_required'] ?? true,
                    'sort_order' => $index,
                ]);
            }
        }

        // Store follow-up questions and summary as AI output
        AiOutput::create([
            'ai_run_id' => $aiRun->id,
            'case_id' => $case->id,
            'output_type' => 'organizer_summary',
            'content' => $results['completion_summary'] ?? '',
            'structured_data' => [
                'follow_up_questions' => $results['follow_up_questions'] ?? [],
            ],
        ]);
    }
}
