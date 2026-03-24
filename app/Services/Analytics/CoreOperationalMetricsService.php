<?php

namespace App\Services\Analytics;

use App\Services\Analytics\Metrics\BookkeepingMetricsService;
use App\Services\Analytics\Metrics\DocumentReviewMetricsService;
use App\Services\Analytics\Metrics\LeadConversionMetricsService;
use App\Services\Analytics\Metrics\PortalResponsivenessMetricsService;
use Carbon\CarbonInterface;

class CoreOperationalMetricsService
{
    public function __construct(
        private readonly LeadConversionMetricsService $leadConversion,
        private readonly DocumentReviewMetricsService $documentReview,
        private readonly BookkeepingMetricsService $bookkeeping,
        private readonly PortalResponsivenessMetricsService $portalResponsiveness,
    ) {
    }

    public function summarize(?CarbonInterface $from = null, ?CarbonInterface $to = null, array $filters = []): array
    {
        return [
            'lead_conversion' => $this->leadConversion->summarize($from, $to, $filters),
            'document_review' => $this->documentReview->summarize($from, $to, $filters),
            'bookkeeping' => $this->bookkeeping->summarize($from, $to, $filters),
            'portal_responsiveness' => $this->portalResponsiveness->summarize($from, $to, $filters),
        ];
    }
}
