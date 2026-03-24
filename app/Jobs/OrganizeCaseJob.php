<?php

namespace App\Jobs;

use App\Models\TaxCase;
use App\Services\AI\OrganizerAgent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class OrganizeCaseJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $backoff = 30;

    public function __construct(public TaxCase $taxCase)
    {
    }

    public function handle(): void
    {
        try {
            $agent = new OrganizerAgent();
            $agent->organize($this->taxCase);

            $this->taxCase->transitionStatus('organizing', null, 'AI organizer completed');

            Log::info("Case organized", ['case_id' => $this->taxCase->id]);
        } catch (\Exception $e) {
            Log::error("Case organization failed", [
                'case_id' => $this->taxCase->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
