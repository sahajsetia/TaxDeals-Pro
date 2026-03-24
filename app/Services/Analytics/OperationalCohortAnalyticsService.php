<?php

namespace App\Services\Analytics;

use App\Models\PlatformEvent;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class OperationalCohortAnalyticsService
{
    public function __construct(
        private readonly OperationalLeadAnalyticsSupportService $leadSupport,
    ) {
    }

    public function summarize(?CarbonInterface $from = null, ?CarbonInterface $to = null, array $filters = [], ?string $windowKey = null): array
    {
        if (! $this->moduleAllowed($filters['module'] ?? null, ['lead_conversion'])) {
            return $this->empty('Lead cohorts are only available when the report is unfiltered by module or scoped to Lead Conversion.');
        }

        $leads = $this->leadSupport->leadsInWindow($from, $to, $filters);
        $outcomes = $this->leadSupport->leadOutcomeRows($leads, $from, $to, $filters);

        if ($outcomes->isEmpty()) {
            return $this->empty('No lead-created cohorts match the selected reporting window and filters.');
        }

        $granularity = $this->leadSupport->cohortGranularity($windowKey);

        return [
            'granularity' => $granularity,
            'created_periods' => $this->createdPeriodCohorts($outcomes, $granularity),
            'service_lines' => $this->serviceLineCohorts($outcomes, $from, $to, $filters),
            'intake_types' => $this->intakeTypeCohorts($outcomes),
            'note' => 'Lead cohorts are anchored on lead creation time. Downstream friction fields only populate where explicit review/request events exist for related cases.',
        ];
    }

    private function createdPeriodCohorts(Collection $outcomes, string $granularity): array
    {
        $rows = $outcomes
            ->groupBy(fn (array $row) => $this->leadSupport->cohortKey($row['created_at'], $granularity) ?: 'unknown')
            ->map(function (Collection $bucket, string $cohortKey) use ($granularity) {
                $first = $bucket->first();
                $touchHours = $bucket->pluck('first_touch_hours')->filter(fn ($value) => $value !== null);
                $conversionHours = $bucket->pluck('time_to_conversion_hours')->filter(fn ($value) => $value !== null);
                $leadCount = $bucket->count();
                $firstTouchCount = $bucket->whereNotNull('first_touch_at')->count();
                $convertedCount = $bucket->where('converted', true)->count();

                return [
                    'sort_key' => $cohortKey,
                    'label' => $this->leadSupport->cohortLabel($first['created_at'] ?? null, $granularity),
                    'leads_created' => $leadCount,
                    'first_touch_rate' => $this->rate($firstTouchCount, $leadCount),
                    'conversion_rate' => $this->rate($convertedCount, $leadCount),
                    'avg_time_to_first_touch_hours' => $touchHours->isEmpty() ? null : round((float) $touchHours->avg(), 2),
                    'avg_time_to_conversion_hours' => $conversionHours->isEmpty() ? null : round((float) $conversionHours->avg(), 2),
                    'confidence' => $this->leadSupport->confidence($leadCount),
                ];
            })
            ->sortBy('sort_key')
            ->map(function (array $row) {
                unset($row['sort_key']);

                return $row;
            })
            ->values();

        return [
            'rows' => $rows->take(10)->all(),
            'sample_total' => $outcomes->count(),
        ];
    }

    private function serviceLineCohorts(Collection $outcomes, ?CarbonInterface $from, ?CarbonInterface $to, array $filters): array
    {
        $downstreamEvents = $this->downstreamCaseEvents($outcomes, $from, $to, $filters);

        $rows = $outcomes
            ->groupBy('service_line_key')
            ->map(function (Collection $bucket, string $serviceLineKey) use ($downstreamEvents) {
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

                return [
                    'label' => $first['service_line_label'] ?? 'Unknown Service',
                    'leads_created' => $leadCount,
                    'conversion_rate' => $this->rate($convertedCount, $leadCount),
                    'first_touch_rate' => $this->rate($bucket->whereNotNull('first_touch_at')->count(), $leadCount),
                    'document_rejection_rate' => $this->rate(
                        $reviewOutcomes->where('event_type', 'document.review_rejected')->count(),
                        $reviewOutcomes->count()
                    ),
                    'bookkeeping_reminders_per_request' => $requestCount > 0
                        ? round($reminderCount / $requestCount, 2)
                        : null,
                    'confidence' => $this->leadSupport->confidence($leadCount),
                ];
            })
            ->sortByDesc('leads_created')
            ->values();

        return [
            'rows' => $rows->all(),
        ];
    }

    private function intakeTypeCohorts(Collection $outcomes): array
    {
        $rows = $outcomes
            ->groupBy('intake_type')
            ->map(function (Collection $bucket, string $intakeType) {
                $leadCount = $bucket->count();
                $convertedCount = $bucket->where('converted', true)->count();

                return [
                    'label' => $intakeType ?: 'Other / Unknown',
                    'leads_created' => $leadCount,
                    'first_touch_rate' => $this->rate($bucket->whereNotNull('first_touch_at')->count(), $leadCount),
                    'conversion_rate' => $this->rate($convertedCount, $leadCount),
                    'source_mix' => $bucket->countBy('source_label')->sortDesc()->take(2)->keys()->implode(' • ') ?: 'Mixed / Unknown',
                    'confidence' => $this->leadSupport->confidence($leadCount),
                ];
            })
            ->sortByDesc('leads_created')
            ->values();

        return [
            'rows' => $rows->all(),
        ];
    }

    private function downstreamCaseEvents(Collection $outcomes, ?CarbonInterface $from, ?CarbonInterface $to, array $filters): Collection
    {
        $caseIds = $outcomes
            ->pluck('lead.cases')
            ->flatten(1)
            ->pluck('id')
            ->filter()
            ->unique();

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

    private function empty(string $note): array
    {
        return [
            'granularity' => 'weekly',
            'created_periods' => ['rows' => [], 'sample_total' => 0],
            'service_lines' => ['rows' => []],
            'intake_types' => ['rows' => []],
            'note' => $note,
        ];
    }
}
