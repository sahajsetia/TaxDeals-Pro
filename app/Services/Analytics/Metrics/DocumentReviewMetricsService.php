<?php

namespace App\Services\Analytics\Metrics;

use Carbon\CarbonInterface;

class DocumentReviewMetricsService extends PlatformMetricsService
{
    public function summarize(?CarbonInterface $from = null, ?CarbonInterface $to = null, array $filters = []): array
    {
        $events = $this->events([
            'document.uploaded',
            'document.review_confirmed',
            'document.review_rejected',
        ], $from, $to, $filters);

        $uploads = $events->where('event_type', 'document.uploaded');
        $confirmed = $events->where('event_type', 'document.review_confirmed');
        $rejected = $events->where('event_type', 'document.review_rejected');

        $resolutionHours = collect();
        $openReviewCandidates = collect();

        $events
            ->groupBy('entity_id')
            ->each(function ($documentEvents) use ($resolutionHours, $openReviewCandidates) {
                $uploaded = $documentEvents->firstWhere('event_type', 'document.uploaded');
                if (!$uploaded) {
                    return;
                }

                $resolution = $documentEvents
                    ->filter(fn ($event) => in_array($event->event_type, ['document.review_confirmed', 'document.review_rejected'], true))
                    ->first(fn ($event) => $event->event_at && $event->event_at->greaterThanOrEqualTo($uploaded->event_at));

                if ($resolution) {
                    $resolutionHours->push($this->hoursBetween($uploaded->event_at, $resolution->event_at));
                    return;
                }

                $openReviewCandidates->push([
                    'document_id' => $uploaded->entity_id,
                    'uploaded_at' => $uploaded->event_at,
                    'service_line' => $uploaded->service_line,
                ]);
            });

        $oldestPending = $openReviewCandidates
            ->sortBy('uploaded_at')
            ->first();

        return [
            'uploads' => $uploads->count(),
            'review_confirmed_count' => $confirmed->count(),
            'review_rejected_count' => $rejected->count(),
            'review_outcome_count' => $confirmed->count() + $rejected->count(),
            'open_review_candidates' => $openReviewCandidates->count(),
            'oldest_open_review_age_hours' => $oldestPending
                ? $this->hoursBetween($oldestPending['uploaded_at'], now())
                : null,
            'avg_review_resolution_hours' => $this->averageHours($resolutionHours),
            'review_resolution_sample_size' => $resolutionHours->count(),
            'review_rejection_rate' => $this->rate($rejected->count(), $confirmed->count() + $rejected->count()),
        ];
    }
}
