<?php

namespace App\Jobs;

use App\Models\Document;
use App\Services\AI\DocumentIntakeAgent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ClassifyDocumentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $backoff = 15;

    public function __construct(public Document $document)
    {
    }

    public function handle(): void
    {
        try {
            $document = $this->document->fresh();
            if (!$document) {
                return;
            }

            /** @var DocumentIntakeAgent $agent */
            $agent = app(DocumentIntakeAgent::class);
            $aiRun = $agent->classify($document);

            Log::info("Document classified", [
                'document_id' => $document->id,
                'category' => $document->fresh()->category_id,
                'skipped' => (bool) ($aiRun->output_data['skipped'] ?? false),
                'status' => $aiRun->status,
            ]);

            dispatch(new ExtractDocumentFieldCandidatesJob($document->fresh()));
            app(\App\Services\Documents\ChecklistSuggestionOrchestrator::class)
                ->markStale($document->case_id, 'classification_updated');
        } catch (\Exception $e) {
            Log::error("Document classification failed", [
                'document_id' => $this->document->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
