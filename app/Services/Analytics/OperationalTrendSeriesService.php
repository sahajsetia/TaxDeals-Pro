<?php

namespace App\Services\Analytics;

use App\Models\PlatformEvent;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class OperationalTrendSeriesService
{
    public function summarize(?CarbonInterface $from = null, ?CarbonInterface $to = null, array $filters = [], ?string $windowKey = null): array
    {
        $toAt = $to ? Carbon::parse($to) : now();
        $granularity = $this->granularity($from, $toAt, $windowKey);
        $events = $this->events($from, $toAt, $filters);

        $startAt = $from
            ? Carbon::parse($from)
            : ($events->min('event_at') ? Carbon::parse($events->min('event_at')) : null);

        if (! $startAt) {
            return [
                'granularity' => $granularity,
                'buckets' => [],
                'groups' => $this->emptyGroups(),
            ];
        }

        $buckets = $this->buildBuckets($startAt, $toAt, $granularity);

        return [
            'granularity' => $granularity,
            'buckets' => $buckets,
            'groups' => [
                'lead_conversion' => [
                    'label' => 'Lead Conversion Trends',
                    'series' => [
                        $this->series('lead.created', 'Leads Created', 'info', $events, $buckets, $granularity),
                        $this->series('lead.first_touch_logged', 'First Touch Logged', 'ai', $events, $buckets, $granularity),
                        $this->series('lead.converted', 'Conversions', 'success', $events, $buckets, $granularity),
                    ],
                ],
                'document_review' => [
                    'label' => 'Document Review Trends',
                    'series' => [
                        $this->series('document.uploaded', 'Uploads', 'info', $events, $buckets, $granularity),
                        $this->series('document.review_confirmed', 'Review Confirmed', 'success', $events, $buckets, $granularity),
                        $this->series('document.review_rejected', 'Review Rejected', 'danger', $events, $buckets, $granularity),
                    ],
                ],
                'bookkeeping' => [
                    'label' => 'Bookkeeping Trends',
                    'series' => [
                        $this->series('bookkeeping.request_input', 'Requests', 'warning', $events, $buckets, $granularity),
                        $this->series('bookkeeping.remind_input', 'Reminders', 'warning', $events, $buckets, $granularity),
                        $this->series('bookkeeping.request_resolved', 'Resolved', 'success', $events, $buckets, $granularity),
                        $this->series('bookkeeping.upload_confirmed', 'Upload Confirmed', 'success', $events, $buckets, $granularity),
                        $this->series('bookkeeping.upload_rejected', 'Upload Rejected', 'danger', $events, $buckets, $granularity),
                        $this->series('bookkeeping.month_closed', 'Months Closed', 'review', $events, $buckets, $granularity),
                    ],
                ],
                'portal_responsiveness' => [
                    'label' => 'Portal Responsiveness Trends',
                    'series' => [
                        $this->series('communication.sent', 'Staff Messages', 'info', $events, $buckets, $granularity),
                        $this->series('communication.replied', 'Client Replies', 'review', $events, $buckets, $granularity),
                    ],
                ],
            ],
        ];
    }

    private function events(?CarbonInterface $from, CarbonInterface $to, array $filters): Collection
    {
        return PlatformEvent::query()
            ->forEventTypes([
                'lead.created',
                'lead.first_touch_logged',
                'lead.converted',
                'document.uploaded',
                'document.review_confirmed',
                'document.review_rejected',
                'bookkeeping.request_input',
                'bookkeeping.remind_input',
                'bookkeeping.request_resolved',
                'bookkeeping.upload_confirmed',
                'bookkeeping.upload_rejected',
                'bookkeeping.month_closed',
                'communication.sent',
                'communication.replied',
            ])
            ->inWindow($from, $to)
            ->forServiceLine($filters['service_line'] ?? null)
            ->forModule($filters['module'] ?? null)
            ->orderBy('event_at')
            ->get();
    }

    private function granularity(?CarbonInterface $from, CarbonInterface $to, ?string $windowKey): string
    {
        if (in_array($windowKey, ['90d', 'all'], true)) {
            return 'weekly';
        }

        if (! $from) {
            return 'weekly';
        }

        return Carbon::parse($from)->diffInDays($to) > 45 ? 'weekly' : 'daily';
    }

    private function buildBuckets(CarbonInterface $start, CarbonInterface $end, string $granularity): array
    {
        $cursor = Carbon::parse($start);
        $endAt = Carbon::parse($end);

        if ($granularity === 'weekly') {
            $cursor = $cursor->startOfWeek();
            $endAt = $endAt->copy()->endOfWeek();
        } else {
            $cursor = $cursor->startOfDay();
            $endAt = $endAt->copy()->endOfDay();
        }

        $buckets = [];

        while ($cursor->lte($endAt)) {
            $bucketStart = $cursor->copy();
            $bucketKey = $granularity === 'weekly' ? $bucketStart->toDateString() : $bucketStart->toDateString();

            $buckets[] = [
                'key' => $bucketKey,
                'label' => $granularity === 'weekly'
                    ? $bucketStart->format('M j')
                    : $bucketStart->format('M j'),
                'start' => $bucketStart,
            ];

            $cursor = $granularity === 'weekly'
                ? $cursor->addWeek()
                : $cursor->addDay();
        }

        return $buckets;
    }

    private function series(string $eventType, string $label, string $tone, Collection $events, array $buckets, string $granularity): array
    {
        $matching = $events->where('event_type', $eventType);
        $counts = $matching
            ->groupBy(function ($event) use ($granularity) {
                $at = Carbon::parse($event->event_at);
                return $granularity === 'weekly' ? $at->startOfWeek()->toDateString() : $at->toDateString();
            })
            ->map->count();

        $points = collect($buckets)->map(function (array $bucket) use ($counts) {
            return [
                'key' => $bucket['key'],
                'label' => $bucket['label'],
                'value' => (int) ($counts[$bucket['key']] ?? 0),
            ];
        })->all();

        $latest = $points[count($points) - 1]['value'] ?? 0;
        $previous = $points[count($points) - 2]['value'] ?? null;

        return [
            'event_type' => $eventType,
            'label' => $label,
            'tone' => $tone,
            'points' => $points,
            'total' => $matching->count(),
            'latest' => $latest,
            'previous' => $previous,
            'delta' => $previous === null ? null : $latest - $previous,
        ];
    }

    private function emptyGroups(): array
    {
        return [
            'lead_conversion' => ['label' => 'Lead Conversion Trends', 'series' => []],
            'document_review' => ['label' => 'Document Review Trends', 'series' => []],
            'bookkeeping' => ['label' => 'Bookkeeping Trends', 'series' => []],
            'portal_responsiveness' => ['label' => 'Portal Responsiveness Trends', 'series' => []],
        ];
    }
}
