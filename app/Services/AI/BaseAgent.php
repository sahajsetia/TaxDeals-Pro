<?php

namespace App\Services\AI;

use App\Models\AiRun;
use Illuminate\Support\Facades\Log;

abstract class BaseAgent
{
    protected ClaudeClient $claude;
    protected string $agentType;

    public function __construct(ClaudeClient $claude)
    {
        $this->claude = $claude;
    }

    abstract protected function getSystemPrompt(): string;

    abstract protected function getAgentType(): string;

    protected function run(array $inputData, ?int $caseId = null, ?int $leadId = null, ?int $triggeredBy = null): AiRun
    {
        $aiRun = AiRun::create([
            'agent_type' => $this->getAgentType(),
            'case_id' => $caseId,
            'lead_id' => $leadId,
            'triggered_by' => $triggeredBy,
            'status' => 'running',
            'input_data' => $inputData,
        ]);

        try {
            $messages = $this->buildMessages($inputData);
            $response = $this->claude->message(
                systemPrompt: $this->getSystemPrompt(),
                messages: $messages,
                maxTokens: $this->getMaxTokens(),
                temperature: $this->getTemperature(),
                tools: $this->getTools(),
            );

            $outputData = $this->processResponse($response, $aiRun);
            $tokensUsed = $this->claude->getTotalTokens($response);

            $aiRun->update([
                'status' => 'completed',
                'output_data' => $outputData,
                'tokens_used' => $tokensUsed,
                'duration_ms' => now()->diffInMilliseconds($aiRun->created_at),
            ]);

        } catch (\Throwable $e) {
            Log::error("AI Agent [{$this->getAgentType()}] failed", [
                'run_id' => $aiRun->id,
                'error' => $e->getMessage(),
            ]);

            $aiRun->markFailed($e->getMessage());
        }

        return $aiRun;
    }

    protected function buildMessages(array $inputData): array
    {
        return [
            ['role' => 'user', 'content' => json_encode($inputData, JSON_PRETTY_PRINT)],
        ];
    }

    protected function processResponse(array $response, AiRun $aiRun): array
    {
        return [
            'content' => $response['content'],
            'tool_use' => $response['tool_use'],
        ];
    }

    protected function getMaxTokens(): int
    {
        return 4096;
    }

    protected function getTemperature(): float
    {
        return 0.3;
    }

    protected function getTools(): ?array
    {
        return null;
    }
}
