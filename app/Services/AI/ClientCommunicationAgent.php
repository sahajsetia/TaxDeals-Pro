<?php

namespace App\Services\AI;

use App\Models\AiOutput;
use App\Models\AiRun;
use App\Models\TaxCase;

class ClientCommunicationAgent extends BaseAgent
{
    protected function getAgentType(): string
    {
        return 'client_communication';
    }

    protected function getSystemPrompt(): string
    {
        return <<<'PROMPT'
You are a client communication agent for US Tax Deals. You draft professional, clear, and friendly communications to clients.

Types of communications you draft:
- missing_items: Request missing documents with specific list
- status_update: Inform client of case progress
- reminder: Gentle nudge for pending actions
- follow_up: Post-completion follow-up
- welcome: Welcome message for new portal users
- question: Ask clarifying questions about their tax situation

Rules:
- Professional but warm tone
- Plain English, no jargon
- Specific and actionable
- Include clear next steps
- Never provide tax advice in communications
- Keep emails under 200 words unless detailed list needed

Respond ONLY in valid JSON:
{
    "subject": "string",
    "body": "string (the email/message body, with line breaks as \\n)",
    "channel": "email|sms|portal",
    "tone": "formal|friendly|urgent",
    "call_to_action": "string (what the client should do next)"
}
PROMPT;
    }

    public function draft(TaxCase $case, string $messageType, array $context = []): AiRun
    {
        $inputData = [
            'message_type' => $messageType,
            'client_name' => $case->client->name,
            'case_number' => $case->case_number,
            'service_type' => $case->serviceType->name,
            'case_status' => $case->status,
            'context' => $context,
            'missing_items' => $case->missingItems()->missing()->pluck('label')->toArray(),
            'unanswered_questions' => $case->portalQuestions()->unanswered()->count(),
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
                'output_type' => 'client_message',
                'content' => $aiRun->output_data['body'] ?? '',
                'structured_data' => $aiRun->output_data,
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
