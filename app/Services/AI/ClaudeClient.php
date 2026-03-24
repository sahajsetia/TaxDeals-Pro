<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ClaudeClient
{
    private string $apiKey;
    private string $model;
    private string $baseUrl = 'https://api.anthropic.com/v1';

    public function __construct()
    {
        $this->apiKey = config('services.anthropic.api_key', '');
        $this->model = config('services.anthropic.model', 'claude-sonnet-4-20250514');
    }

    public function message(
        string $systemPrompt,
        array $messages,
        int $maxTokens = 4096,
        float $temperature = 0.3,
        ?array $tools = null
    ): array {
        $payload = [
            'model' => $this->model,
            'max_tokens' => $maxTokens,
            'system' => $systemPrompt,
            'messages' => $messages,
            'temperature' => $temperature,
        ];

        if ($tools) {
            $payload['tools'] = $tools;
        }

        $response = Http::withHeaders([
            'x-api-key' => $this->apiKey,
            'anthropic-version' => '2023-06-01',
            'content-type' => 'application/json',
        ])->timeout(120)->post("{$this->baseUrl}/messages", $payload);

        if ($response->failed()) {
            Log::error('Claude API error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new \RuntimeException("Claude API request failed: {$response->status()}");
        }

        $data = $response->json();

        return [
            'content' => $this->extractTextContent($data),
            'tool_use' => $this->extractToolUse($data),
            'usage' => $data['usage'] ?? [],
            'stop_reason' => $data['stop_reason'] ?? null,
            'raw' => $data,
        ];
    }

    private function extractTextContent(array $data): string
    {
        $blocks = $data['content'] ?? [];
        $text = '';
        foreach ($blocks as $block) {
            if ($block['type'] === 'text') {
                $text .= $block['text'];
            }
        }
        return $text;
    }

    private function extractToolUse(array $data): ?array
    {
        $blocks = $data['content'] ?? [];
        foreach ($blocks as $block) {
            if ($block['type'] === 'tool_use') {
                return $block;
            }
        }
        return null;
    }

    public function getTotalTokens(array $response): int
    {
        $usage = $response['usage'] ?? [];
        return ($usage['input_tokens'] ?? 0) + ($usage['output_tokens'] ?? 0);
    }
}
