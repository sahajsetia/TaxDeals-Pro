<?php

namespace App\Jobs;

use App\Models\TaxCase;
use App\Services\AI\ComplianceRiskAgent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class RunComplianceCheckJob implements ShouldQueue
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
            $agent = new ComplianceRiskAgent();
            $agent->assess($this->taxCase);

            Log::info("Compliance check completed", [
                'case_id' => $this->taxCase->id,
                'flags' => $this->taxCase->fresh()->risk_flags,
            ]);
        } catch (\Exception $e) {
            Log::error("Compliance check failed", [
                'case_id' => $this->taxCase->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
