<?php

namespace App\Jobs;

use App\Models\TaxCase;
use App\Services\AI\ClientCommunicationAgent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class DraftClientCommunicationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $backoff = 15;

    public function __construct(
        public TaxCase $taxCase,
        public string $messageType,
        public array $context = [],
    ) {
    }

    public function handle(): void
    {
        try {
            $agent = new ClientCommunicationAgent();
            $agent->draft($this->taxCase, $this->messageType, $this->context);

            Log::info("Communication drafted", [
                'case_id' => $this->taxCase->id,
                'type' => $this->messageType,
            ]);
        } catch (\Exception $e) {
            Log::error("Communication drafting failed", [
                'case_id' => $this->taxCase->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
