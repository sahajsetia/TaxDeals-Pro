<?php

namespace App\Services\Analytics\Metrics;

use Carbon\CarbonInterface;

class BookkeepingMetricsService extends PlatformMetricsService
{
    public function summarize(?CarbonInterface $from = null, ?CarbonInterface $to = null, array $filters = []): array
    {
        $events = $this->events([
            'bookkeeping.request_input',
            'bookkeeping.remind_input',
            'bookkeeping.request_resolved',
            'bookkeeping.upload_confirmed',
            'bookkeeping.upload_rejected',
            'bookkeeping.month_closed',
        ], $from, $to, $filters);

        $requests = $events->where('event_type', 'bookkeeping.request_input');
        $reminders = $events->where('event_type', 'bookkeeping.remind_input');
        $resolved = $events->where('event_type', 'bookkeeping.request_resolved');
        $confirmedUploads = $events->where('event_type', 'bookkeeping.upload_confirmed');
        $rejectedUploads = $events->where('event_type', 'bookkeeping.upload_rejected');
        $monthsClosed = $events->where('event_type', 'bookkeeping.month_closed');

        $rejectReasonBreakdown = $rejectedUploads
            ->map(fn ($event) => data_get($event->metadata, 'review_reason_code', 'unspecified'))
            ->filter()
            ->countBy()
            ->sortDesc()
            ->all();

        $reviewOutcomeCount = $confirmedUploads->count() + $rejectedUploads->count();

        return [
            'request_count' => $requests->count(),
            'reminder_count' => $reminders->count(),
            'request_resolved_count' => $resolved->count(),
            'upload_confirmed_count' => $confirmedUploads->count(),
            'upload_rejected_count' => $rejectedUploads->count(),
            'month_closed_count' => $monthsClosed->count(),
            'upload_rejection_rate' => $this->rate($rejectedUploads->count(), $reviewOutcomeCount),
            'reminders_per_request' => $requests->count() > 0 ? round($reminders->count() / $requests->count(), 2) : null,
            'reject_reason_breakdown' => $rejectReasonBreakdown,
            'review_friction_signals' => [
                'high_rejection_volume' => $rejectedUploads->count() >= 3,
                'heavy_chase_pattern' => $reminders->count() > $requests->count() && $reminders->count() > 0,
                'top_reject_reason' => array_key_first($rejectReasonBreakdown ?: []),
            ],
        ];
    }
}
