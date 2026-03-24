<?php

namespace App\Jobs;

use App\Models\AiRun;
use App\Models\Document;
use App\Services\Documents\DocumentTextExtractor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ExtractDocumentTextJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $backoff = 15;

    public function __construct(public Document $document)
    {
    }

    public function handle(DocumentTextExtractor $extractor): void
    {
        $document = $this->document->fresh();
        if (!$document) {
            return;
        }

        $aiRun = AiRun::create([
            'agent_type' => 'document_extraction',
            'case_id' => $document->case_id,
            'triggered_by' => null,
            'status' => 'running',
            'input_data' => [
                'document_id' => $document->id,
                'mime_type' => $document->mime_type,
                'file_size' => $document->file_size,
                'stored_path' => $document->stored_path,
            ],
        ]);

        $payload = $document->getExtractionPayload();
        $payload['extraction']['status'] = 'processing';
        $payload['extraction']['started_at'] = now()->toIso8601String();
        $payload['extraction']['error'] = null;
        $document->saveExtractionPayload($payload);

        try {
            $result = $extractor->extract($document);
            $payload = $document->fresh()->getExtractionPayload();

            $payload['raw_text'] = $result['text'];
            $payload['extraction']['engine'] = $result['engine'] ?? $payload['extraction']['engine'];
            $payload['extraction']['confidence'] = $result['confidence'];
            $payload['extraction']['error'] = $result['error'];
            $payload['extraction']['raw_valid'] = (bool) ($result['raw_valid'] ?? false);

            if ($result['status'] === 'completed') {
                $payload['extraction']['status'] = 'completed';
                $payload['extraction']['completed_at'] = now()->toIso8601String();
                $payload['extraction']['failed_at'] = null;
            } elseif ($result['status'] === 'needs_review') {
                $payload['extraction']['status'] = 'needs_review';
                $payload['extraction']['completed_at'] = now()->toIso8601String();
                $payload['extraction']['failed_at'] = null;
            } else {
                $payload['extraction']['status'] = 'failed';
                $payload['extraction']['failed_at'] = now()->toIso8601String();
            }

            $document->saveExtractionPayload($payload);

            $aiRun->update([
                'status' => $payload['extraction']['status'] === 'failed' ? 'failed' : 'completed',
                'output_data' => [
                    'document_id' => $document->id,
                    'extraction_status' => $payload['extraction']['status'],
                    'confidence' => $payload['extraction']['confidence'],
                    'raw_valid' => $payload['extraction']['raw_valid'],
                    'error' => $payload['extraction']['error'],
                ],
                'error_message' => $payload['extraction']['status'] === 'failed'
                    ? $payload['extraction']['error']
                    : null,
                'duration_ms' => now()->diffInMilliseconds($aiRun->created_at),
            ]);

            if (
                $payload['extraction']['status'] === 'completed'
                && (bool) ($payload['extraction']['raw_valid'] ?? false) === true
            ) {
                if (!$document->category_id) {
                    dispatch(new ClassifyDocumentJob($document->fresh()));
                } else {
                    dispatch(new ExtractDocumentFieldCandidatesJob($document->fresh()));
                }
            }

            app(\App\Services\Documents\ChecklistSuggestionOrchestrator::class)
                ->markStale($document->case_id, 'extraction_updated');

        } catch (\Throwable $e) {
            $payload = $document->fresh()->getExtractionPayload();
            $payload['extraction']['status'] = 'failed';
            $payload['extraction']['failed_at'] = now()->toIso8601String();
            $payload['extraction']['error'] = $e->getMessage();
            $payload['extraction']['raw_valid'] = false;
            $document->saveExtractionPayload($payload);

            $aiRun->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'output_data' => [
                    'document_id' => $document->id,
                    'extraction_status' => 'failed',
                    'error' => $e->getMessage(),
                ],
                'duration_ms' => now()->diffInMilliseconds($aiRun->created_at),
            ]);

            Log::error('Document extraction failed', [
                'document_id' => $document->id,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
