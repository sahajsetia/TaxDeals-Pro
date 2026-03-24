<?php

namespace App\Jobs;

use App\Models\AiRun;
use App\Models\Lead;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ProcessLeadScoring implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $lead;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(Lead $lead)
    {
        $this->lead = $lead;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Don't re-score if already high capability
        if ($this->lead->score !== 50 || !empty($this->lead->ai_notes)) {
            // Already scored, or actively handled
            // return; // Actually, maybe we want to allow re-scoring. Let's just run it.
        }

        $apiKey = env('OPENAI_API_KEY');

        if (!$apiKey) {
            Log::warning('ProcessLeadScoring failed: No OPENAI_API_KEY found in .env');
            return;
        }

        // 1. Build the Context Matrix
        $context = [
            'first_name' => $this->lead->first_name,
            'last_name' => $this->lead->last_name,
            'service_requested' => $this->lead->serviceType->name ?? 'Unknown',
            'is_returning_client' => $this->lead->metadata['is_returning_client'] ?? false,
            'source_page' => $this->lead->source_page,
            'comments' => $this->lead->metadata['comments'] ?? 'None provided.',
            'uploaded_documents' => $this->lead->metadata['uploaded_documents'] ?? [],
            'intake_answers' => $this->lead->intake_answers ?? [],
        ];

        // 2. Initialize the AiRun
        $aiRun = AiRun::create([
            'agent_type' => 'lead_scoring',
            'lead_id' => $this->lead->id,
            'status' => 'running',
            'input_data' => $context,
        ]);

        $prompt = "You are a senior tax firm intake director. Analyze the following inbound lead data and generate a strictly formatted JSON response scoring the prospect's intent and value.\n\n" .
            "Lead Data:\n" . json_encode($context) . "\n\n" .
            "Requirements:\n" .
            "- score: (int) 1-100. Higher means closer to booking or higher value.\n" .
            "- urgency: (string) exactly one of: 'low', 'medium', 'high', 'critical'.\n" .
            "- category: (string) what type of service this actually seems to be.\n" .
            "- risk_flags: (array of strings) missing info or red flags.\n" .
            "- recommended_action: (string) your immediate advice to the human preparer.\n" .
            "- summary: (string) 2-3 sentence overview of the lead.\n" .
            "- confidence: (int) 1-100 how confident you are in this read.\n";

        try {
            $response = Http::withToken($apiKey)
                ->timeout(30)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => 'gpt-4o-mini',
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'You are a CRM expert that ONLY outputs valid JSON.',
                        ],
                        [
                            'role' => 'user',
                            'content' => $prompt,
                        ],
                    ],
                ]);

            if ($response->successful()) {
                $payload = $response->json();
                $content = json_decode($payload['choices'][0]['message']['content'] ?? '', true);
                $rawValid = is_array($content);

                if (!$rawValid) {
                    $content = [];
                }

                $normalizedScore = $this->normalizeScore($content['score'] ?? null);
                $normalizedUrgency = $this->normalizeUrgency($content['urgency'] ?? null);
                $normalizedSummary = $this->normalizeSummary($content['summary'] ?? null);
                $normalizedConfidence = $this->normalizeConfidence($content['confidence'] ?? null);
                $normalizedRiskFlags = $this->normalizeRiskFlags($content['risk_flags'] ?? null);
                $normalizedRecommendedAction = $this->normalizeRecommendedAction($content['recommended_action'] ?? null);
                $normalizedCategory = $this->normalizeCategory($content['category'] ?? null);

                $normalizedAnalysis = [
                    'model' => 'gpt-4o-mini',
                    'scored_at' => now()->toIso8601String(),
                    'confidence' => $normalizedConfidence,
                    'risk_flags' => $normalizedRiskFlags,
                    'raw_valid' => $rawValid,
                    // Keep commonly used analysis keys in a stable shape
                    'score' => $normalizedScore,
                    'urgency' => $normalizedUrgency,
                    'summary' => $normalizedSummary,
                    'recommended_action' => $normalizedRecommendedAction,
                    'category' => $normalizedCategory,
                ];

                // 3. Update the Lead
                $meta = $this->lead->metadata ?? [];
                $meta['ai_analysis'] = $normalizedAnalysis;

                $this->lead->update([
                    'score' => $normalizedScore,
                    'urgency' => $normalizedUrgency,
                    'ai_notes' => $normalizedSummary,
                    'recommended_action' => $normalizedRecommendedAction,
                    'metadata' => $meta,
                ]);

                // 4. Conclude the AiRun
                $aiRun->update([
                    'status' => 'completed',
                    'output_data' => $normalizedAnalysis,
                    'tokens_used' => $payload['usage']['total_tokens'] ?? 0,
                    'duration_ms' => now()->diffInMilliseconds($aiRun->created_at),
                ]);

            } else {
                throw new \Exception('OpenAI API Error: ' . $response->body());
            }

        } catch (\Exception $e) {
            $aiRun->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'duration_ms' => now()->diffInMilliseconds($aiRun->created_at),
            ]);
            Log::error('ProcessLeadScoring Exception: ' . $e->getMessage());

            // By throwing the exception, Laravel Queue will automatically retry logic
            throw $e;
        }
    }

    private function normalizeScore(mixed $value): int
    {
        if (!is_numeric($value)) {
            return 50;
        }

        return (int) max(1, min(100, round((float) $value)));
    }

    private function normalizeUrgency(mixed $value): string
    {
        $urgency = is_string($value) ? strtolower(trim($value)) : '';
        $allowed = ['low', 'medium', 'high', 'critical'];

        return in_array($urgency, $allowed, true) ? $urgency : 'medium';
    }

    private function normalizeConfidence(mixed $value): ?int
    {
        if (!is_numeric($value)) {
            return null;
        }

        return (int) max(1, min(100, round((float) $value)));
    }

    private function normalizeSummary(mixed $value): string
    {
        if (is_string($value)) {
            $summary = trim($value);
            if ($summary !== '') {
                return $summary;
            }
        }

        return 'AI analysis completed, but no summary was provided. Please review intake details manually.';
    }

    private function normalizeRiskFlags(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $flags = array_values(array_filter(array_map(function ($flag) {
            if (!is_scalar($flag)) {
                return null;
            }

            $normalized = trim((string) $flag);
            return $normalized === '' ? null : $normalized;
        }, $value)));

        return array_slice($flags, 0, 25);
    }

    private function normalizeRecommendedAction(mixed $value): ?string
    {
        if (!is_scalar($value)) {
            return null;
        }

        $action = trim((string) $value);
        return $action === '' ? null : $action;
    }

    private function normalizeCategory(mixed $value): ?string
    {
        if (!is_scalar($value)) {
            return null;
        }

        $category = trim((string) $value);
        return $category === '' ? null : $category;
    }
}
