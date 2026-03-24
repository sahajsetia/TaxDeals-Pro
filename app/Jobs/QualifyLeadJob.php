<?php

namespace App\Jobs;

use App\Models\Lead;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class QualifyLeadJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $backoff = 30;

    public function __construct(public Lead $lead)
    {
    }

    public function handle(): void
    {
        try {
            // Canonical lead-field scoring path:
            // score/urgency/ai_notes/recommended_action/metadata.ai_analysis
            // are written only by ProcessLeadScoring.
            ProcessLeadScoring::dispatch($this->lead);

            Log::info("Lead scoring queued (canonical engine)", ['lead_id' => $this->lead->id]);
        } catch (\Exception $e) {
            Log::error("Lead scoring queue failed", ['lead_id' => $this->lead->id, 'error' => $e->getMessage()]);
            throw $e;
        }
    }
}
