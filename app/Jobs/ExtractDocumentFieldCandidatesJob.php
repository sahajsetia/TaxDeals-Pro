<?php

namespace App\Jobs;

use App\Models\AiRun;
use App\Models\Document;
use App\Services\Documents\DocumentFieldCandidateExtractor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ExtractDocumentFieldCandidatesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $backoff = 15;

    public function __construct(public Document $document)
    {
    }

    public function handle(DocumentFieldCandidateExtractor $extractor): void
    {
        $document = $this->document->fresh(['category']);
        if (!$document) {
            return;
        }

        $aiRun = AiRun::create([
            'agent_type' => 'document_field_extraction',
            'case_id' => $document->case_id,
            'triggered_by' => auth()->id(),
            'status' => 'running',
            'input_data' => [
                'document_id' => $document->id,
                'classification' => $document->ai_classification ?: $document->category?->slug,
            ],
        ]);

        try {
            $result = $extractor->extract($document);

            if (($result['status'] ?? null) === 'skipped') {
                $aiRun->update([
                    'status' => 'completed',
                    'output_data' => $result,
                    'duration_ms' => now()->diffInMilliseconds($aiRun->created_at),
                ]);
                return;
            }

            $schema = $result['schema'] ?? null;
            if (!is_string($schema) || $schema === '') {
                $aiRun->update([
                    'status' => 'failed',
                    'error_message' => 'No target schema resolved for field extraction.',
                    'output_data' => $result,
                    'duration_ms' => now()->diffInMilliseconds($aiRun->created_at),
                ]);
                return;
            }

            $payload = $document->getExtractionPayload();
            $payload['field_candidates'][$schema] = array_merge(
                $payload['field_candidates'][$schema] ?? [],
                [
                    'status' => $result['status'] ?? 'needs_review',
                    'confidence' => $result['confidence'] ?? null,
                    'fields' => $result['fields'] ?? [],
                    'updated_at' => now()->toIso8601String(),
                    'reason' => $result['reason'] ?? null,
                    'classification_used' => $document->ai_classification ?: $document->category?->slug,
                ]
            );

            $document->saveExtractionPayload($payload);

            $aiRun->update([
                'status' => 'completed',
                'output_data' => [
                    'schema' => $schema,
                    'status' => $result['status'] ?? 'needs_review',
                    'confidence' => $result['confidence'] ?? null,
                    'reason' => $result['reason'] ?? null,
                    'field_count' => is_array($result['fields'] ?? null) ? count($result['fields']) : 0,
                ],
                'duration_ms' => now()->diffInMilliseconds($aiRun->created_at),
            ]);

            app(\App\Services\Documents\ChecklistSuggestionOrchestrator::class)
                ->markStale($document->case_id, 'field_candidates_updated');
        } catch (\Throwable $e) {
            Log::error('Document field extraction failed', [
                'document_id' => $document->id,
                'error' => $e->getMessage(),
            ]);

            $aiRun->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'duration_ms' => now()->diffInMilliseconds($aiRun->created_at),
            ]);

            throw $e;
        }
    }
}
