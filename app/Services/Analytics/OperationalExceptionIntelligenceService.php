<?php

namespace App\Services\Analytics;

use App\Models\Document;
use App\Models\PlatformEvent;
use App\Models\TaxCase;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class OperationalExceptionIntelligenceService
{
    public function summarize(?CarbonInterface $from = null, ?CarbonInterface $to = null, array $filters = [], array $benchmarks = []): array
    {
        $toAt = $to ? Carbon::parse($to) : now();

        return [
            'document_rejection_patterns' => $this->documentRejectionPatterns($from, $toAt, $filters),
            'bookkeeping_rejection_patterns' => $this->bookkeepingRejectionPatterns($from, $toAt, $filters),
            'oldest_unresolved_reviews' => $this->oldestUnresolvedReviews($from, $toAt, $filters),
            'oldest_unresolved_bookkeeping_requests' => $this->oldestUnresolvedBookkeepingRequests($from, $toAt, $filters),
            'chase_pressure_clusters' => $this->chasePressureClusters($from, $toAt, $filters),
            'off_target_benchmarks' => $this->offTargetBenchmarks($benchmarks),
        ];
    }

    private function documentRejectionPatterns(?CarbonInterface $from, CarbonInterface $to, array $filters): array
    {
        return PlatformEvent::query()
            ->forEventTypes(['document.review_rejected'])
            ->inWindow($from, $to)
            ->forServiceLine($filters['service_line'] ?? null)
            ->forModule($filters['module'] ?? null)
            ->get()
            ->map(fn ($event) => data_get($event->metadata, 'reason_code', 'unspecified'))
            ->filter()
            ->countBy()
            ->sortDesc()
            ->take(5)
            ->map(fn ($count, $reason) => [
                'reason' => str($reason)->replace('_', ' ')->headline()->value(),
                'count' => $count,
            ])
            ->values()
            ->all();
    }

    private function bookkeepingRejectionPatterns(?CarbonInterface $from, CarbonInterface $to, array $filters): array
    {
        return PlatformEvent::query()
            ->forEventTypes(['bookkeeping.upload_rejected'])
            ->inWindow($from, $to)
            ->forServiceLine($filters['service_line'] ?? null)
            ->forModule($filters['module'] ?? null)
            ->get()
            ->map(fn ($event) => data_get($event->metadata, 'review_reason_code', 'unspecified'))
            ->filter()
            ->countBy()
            ->sortDesc()
            ->take(5)
            ->map(fn ($count, $reason) => [
                'reason' => str($reason)->replace('_', ' ')->headline()->value(),
                'count' => $count,
            ])
            ->values()
            ->all();
    }

    private function oldestUnresolvedReviews(?CarbonInterface $from, CarbonInterface $to, array $filters): array
    {
        $events = PlatformEvent::query()
            ->forEventTypes(['document.uploaded', 'document.review_confirmed', 'document.review_rejected'])
            ->inWindow($from, $to)
            ->forServiceLine($filters['service_line'] ?? null)
            ->forModule($filters['module'] ?? null)
            ->orderBy('event_at')
            ->get();

        $open = $events
            ->groupBy('entity_id')
            ->map(function (Collection $documentEvents, $documentId) {
                $uploaded = $documentEvents->firstWhere('event_type', 'document.uploaded');
                if (! $uploaded) {
                    return null;
                }

                $resolved = $documentEvents
                    ->filter(fn ($event) => in_array($event->event_type, ['document.review_confirmed', 'document.review_rejected'], true))
                    ->first(fn ($event) => Carbon::parse($event->event_at)->greaterThanOrEqualTo(Carbon::parse($uploaded->event_at)));

                if ($resolved) {
                    return null;
                }

                return [
                    'document_id' => (int) $documentId,
                    'uploaded_at' => Carbon::parse($uploaded->event_at),
                ];
            })
            ->filter()
            ->sortBy('uploaded_at')
            ->values();

        $documents = Document::query()
            ->whereIn('id', $open->pluck('document_id'))
            ->with('taxCase')
            ->get()
            ->keyBy('id');

        return $open->take(5)->map(function (array $row) use ($documents) {
            $document = $documents->get($row['document_id']);

            return [
                'document_name' => $document?->original_filename ?: 'Document #' . $row['document_id'],
                'case_number' => $document?->taxCase?->case_number,
                'age_hours' => round($row['uploaded_at']->floatDiffInHours(now()), 2),
                'uploaded_at' => $row['uploaded_at'],
            ];
        })->all();
    }

    private function oldestUnresolvedBookkeepingRequests(?CarbonInterface $from, CarbonInterface $to, array $filters): array
    {
        $events = PlatformEvent::query()
            ->forEventTypes([
                'bookkeeping.request_input',
                'bookkeeping.remind_input',
                'bookkeeping.request_resolved',
                'bookkeeping.upload_confirmed',
            ])
            ->inWindow($from, $to)
            ->forServiceLine($filters['service_line'] ?? null)
            ->forModule($filters['module'] ?? null)
            ->orderBy('event_at')
            ->get();

        $cases = TaxCase::query()
            ->whereIn('id', $events->pluck('entity_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        return $events
            ->groupBy(fn ($event) => implode(':', [
                $event->entity_id,
                data_get($event->metadata, 'period_label', 'period'),
                data_get($event->metadata, 'checklist_item_id', data_get($event->metadata, 'checklist_item_label', 'item')),
            ]))
            ->map(function (Collection $group) use ($cases) {
                $ordered = $group->sortBy('event_at')->values();
                $latest = $ordered->last();
                if (! $latest || in_array($latest->event_type, ['bookkeeping.request_resolved', 'bookkeeping.upload_confirmed'], true)) {
                    return null;
                }

                $firstRequest = $ordered->firstWhere('event_type', 'bookkeeping.request_input');
                if (! $firstRequest) {
                    return null;
                }

                $case = $cases->get($latest->entity_id);

                return [
                    'case_number' => $case?->case_number ?: 'Case #' . $latest->entity_id,
                    'period_label' => data_get($latest->metadata, 'period_label'),
                    'item_label' => data_get($latest->metadata, 'checklist_item_label'),
                    'reminder_count' => $ordered->where('event_type', 'bookkeeping.remind_input')->count(),
                    'age_hours' => round(Carbon::parse($firstRequest->event_at)->floatDiffInHours(now()), 2),
                ];
            })
            ->filter()
            ->sortByDesc('age_hours')
            ->take(5)
            ->values()
            ->all();
    }

    private function chasePressureClusters(?CarbonInterface $from, CarbonInterface $to, array $filters): array
    {
        $events = PlatformEvent::query()
            ->forEventTypes(['bookkeeping.request_input', 'bookkeeping.remind_input', 'bookkeeping.request_resolved'])
            ->inWindow($from, $to)
            ->forServiceLine($filters['service_line'] ?? null)
            ->forModule($filters['module'] ?? null)
            ->orderBy('event_at')
            ->get();

        $cases = TaxCase::query()
            ->whereIn('id', $events->pluck('entity_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        return $events
            ->groupBy(fn ($event) => implode(':', [
                $event->entity_id,
                data_get($event->metadata, 'period_label', 'period'),
                data_get($event->metadata, 'checklist_item_id', data_get($event->metadata, 'checklist_item_label', 'item')),
            ]))
            ->map(function (Collection $group) use ($cases) {
                $reminders = $group->where('event_type', 'bookkeeping.remind_input')->count();
                if ($reminders < 2) {
                    return null;
                }

                $latest = $group->sortBy('event_at')->last();
                $case = $cases->get($latest->entity_id);

                return [
                    'case_number' => $case?->case_number ?: 'Case #' . $latest->entity_id,
                    'period_label' => data_get($latest->metadata, 'period_label'),
                    'item_label' => data_get($latest->metadata, 'checklist_item_label'),
                    'reminder_count' => $reminders,
                    'latest_event_at' => Carbon::parse($latest->event_at),
                ];
            })
            ->filter()
            ->sortByDesc('reminder_count')
            ->take(5)
            ->values()
            ->all();
    }

    private function offTargetBenchmarks(array $benchmarks): array
    {
        return collect(data_get($benchmarks, 'groups', []))
            ->flatMap(fn ($group) => collect($group['rows'] ?? [])->map(function ($row) use ($group) {
                return [
                    'group' => $group['label'] ?? 'Metrics',
                    'metric' => $row['label'] ?? 'Metric',
                    'state' => $row['state'] ?? 'unknown',
                    'tone' => $row['tone'] ?? 'neutral',
                    'target' => $row['target'] ?? null,
                ];
            }))
            ->filter(fn ($row) => in_array($row['state'], ['off_target', 'watch'], true))
            ->values()
            ->all();
    }
}
