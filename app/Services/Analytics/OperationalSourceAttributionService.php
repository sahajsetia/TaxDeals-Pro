<?php

namespace App\Services\Analytics;

use App\Models\PlatformEvent;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class OperationalSourceAttributionService
{
    public function __construct(
        private readonly OperationalLeadAnalyticsSupportService $leadSupport,
    ) {
    }

    public function summarize(?CarbonInterface $from = null, ?CarbonInterface $to = null, array $filters = []): array
    {
        if (! $this->moduleAllowed($filters['module'] ?? null, ['lead_conversion'])) {
            return $this->empty('Source attribution is only available when the report is unfiltered by module or scoped to Lead Conversion.');
        }

        $leads = $this->leadSupport->leadsInWindow($from, $to, $filters);
        $outcomes = $this->leadSupport->leadOutcomeRows($leads, $from, $to, $filters);

        if ($outcomes->isEmpty()) {
            return $this->empty('No source-attributable leads match the selected reporting window and filters.');
        }

        $downstreamEvents = $this->downstreamEvents($outcomes, $from, $to, $filters);

        $rows = $outcomes
            ->groupBy('source_key')
            ->map(function (Collection $bucket, string $sourceKey) use ($downstreamEvents) {
                $first = $bucket->first();
                $leadCount = $bucket->count();
                $convertedCount = $bucket->where('converted', true)->count();
                $caseIds = $bucket->pluck('lead.cases')->flatten(1)->pluck('id')->filter()->unique();
                $events = $downstreamEvents->filter(function (PlatformEvent $event) use ($caseIds) {
                    $caseId = str_starts_with($event->event_type, 'bookkeeping.')
                        ? (int) $event->entity_id
                        : (int) data_get($event->metadata, 'case_id');

                    return $caseIds->contains($caseId);
                });
                $reviewOutcomes = $events->whereIn('event_type', ['document.review_confirmed', 'document.review_rejected']);
                $requestCount = $events->where('event_type', 'bookkeeping.request_input')->count();
                $reminderCount = $events->where('event_type', 'bookkeeping.remind_input')->count();
                $serviceMix = $this->leadSupport->serviceLineMixLabel($bucket);

                return [
                    'label' => $first['source_label'],
                    'source_kind' => $first['source_kind'],
                    'leads_created' => $leadCount,
                    'first_touch_rate' => $this->rate($bucket->whereNotNull('first_touch_at')->count(), $leadCount),
                    'conversion_rate' => $this->rate($convertedCount, $leadCount),
                    'avg_time_to_conversion_hours' => $this->average($bucket->pluck('time_to_conversion_hours')->filter(fn ($value) => $value !== null)),
                    'service_mix' => $serviceMix ?: 'Mixed / Unknown',
                    'document_rejection_rate' => $this->rate(
                        $reviewOutcomes->where('event_type', 'document.review_rejected')->count(),
                        $reviewOutcomes->count()
                    ),
                    'review_sample_size' => $reviewOutcomes->count(),
                    'bookkeeping_reminders_per_request' => $requestCount > 0
                        ? round($reminderCount / $requestCount, 2)
                        : null,
                    'bookkeeping_request_sample_size' => $requestCount,
                    'confidence' => $this->leadSupport->confidence($leadCount),
                    'quality_tone' => $this->qualityTone(
                        $this->rate($convertedCount, $leadCount),
                        $this->rate($reviewOutcomes->where('event_type', 'document.review_rejected')->count(), $reviewOutcomes->count()),
                        $requestCount > 0 ? round($reminderCount / $requestCount, 2) : null
                    ),
                ];
            })
            ->sortByDesc('leads_created')
            ->values();

        return [
            'rows' => $rows->all(),
            'note' => 'Source attribution uses explicit lead source fields first, then metadata/source-page fallbacks. Downstream friction fields only use explicit review/request events tied to related cases.',
            'unknown_count' => $rows
                ->filter(fn (array $row) => $row['source_kind'] === 'unknown')
                ->sum('leads_created'),
        ];
    }

    private function downstreamEvents(Collection $outcomes, ?CarbonInterface $from, ?CarbonInterface $to, array $filters): Collection
    {
        $caseIds = $outcomes->pluck('lead.cases')->flatten(1)->pluck('id')->filter()->unique();

        if ($caseIds->isEmpty()) {
            return collect();
        }

        return PlatformEvent::query()
            ->forEventTypes([
                'document.review_confirmed',
                'document.review_rejected',
                'bookkeeping.request_input',
                'bookkeeping.remind_input',
            ])
            ->inWindow($from, $to)
            ->forServiceLine($filters['service_line'] ?? null)
            ->forModule($filters['module'] ?? null)
            ->orderBy('event_at')
            ->get()
            ->filter(function (PlatformEvent $event) use ($caseIds) {
                $caseId = str_starts_with($event->event_type, 'bookkeeping.')
                    ? (int) $event->entity_id
                    : (int) data_get($event->metadata, 'case_id');

                return $caseIds->contains($caseId);
            })
            ->values();
    }

    private function moduleAllowed(?string $selectedModule, array $allowedModules): bool
    {
        return $selectedModule === null || $selectedModule === '' || in_array($selectedModule, $allowedModules, true);
    }

    private function rate(int $numerator, int $denominator): ?float
    {
        if ($denominator <= 0) {
            return null;
        }

        return round(($numerator / $denominator) * 100, 2);
    }

    private function average(Collection $values): ?float
    {
        if ($values->isEmpty()) {
            return null;
        }

        return round((float) $values->avg(), 2);
    }

    private function qualityTone(?float $conversionRate, ?float $rejectionRate, ?float $remindersPerRequest): string
    {
        if ($conversionRate === null) {
            return 'neutral';
        }

        if ($conversionRate >= 40 && ($rejectionRate === null || $rejectionRate <= 25) && ($remindersPerRequest === null || $remindersPerRequest <= 0.5)) {
            return 'success';
        }

        if ($conversionRate < 20 || ($rejectionRate !== null && $rejectionRate >= 40) || ($remindersPerRequest !== null && $remindersPerRequest >= 1.25)) {
            return 'danger';
        }

        return 'warning';
    }

    private function empty(string $note): array
    {
        return [
            'rows' => [],
            'note' => $note,
            'unknown_count' => 0,
        ];
    }
}
