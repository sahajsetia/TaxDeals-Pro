<?php

namespace App\Jobs;

use App\Models\TaxCase;
use App\Services\AI\ReviewerAgent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GenerateReviewPacketJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $backoff = 60;

    public function __construct(public TaxCase $taxCase)
    {
    }

    public function handle(): void
    {
        try {
            $agent = new ReviewerAgent();
            $agent->generatePacket($this->taxCase, $this->taxCase->assigned_preparer_id);

            Log::info("Review packet generated", ['case_id' => $this->taxCase->id]);
        } catch (\Exception $e) {
            Log::error("Review packet generation failed", [
                'case_id' => $this->taxCase->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
