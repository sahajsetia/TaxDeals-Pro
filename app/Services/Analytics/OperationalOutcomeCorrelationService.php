<?php

namespace App\Services\Analytics;

use App\Models\Lead;
use App\Models\PlatformEvent;
use App\Models\TaxCase;
use App\Services\Bookkeeping\BookkeepingCommandCenterService;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class OperationalOutcomeCorrelationService
{
    public function __construct(
        private readonly OperationalLeadAnalyticsSupportService $leadSupport,
        private readonly BookkeepingCommandCenterService $bookkeeping,
    ) {
    }

    public function summarize(?CarbonInterface $from = null, ?CarbonInterface $to = null, array $filters = []): array
    {
        return [
            'first_touch_speed' => $this->firstTouchSpeed($from, $to, $filters),
            'document_review_friction' => $this->documentReviewFriction($from, $to, $filters),
            'bookkeeping_chase_pressure' => $this->bookkeepingChasePressure($from, $to, $filters),
            'portal_response_speed' => $this->portalResponseSpeed($from, $to, $filters),
            'note' => 'These are descriptive associations only. They do not imply causation or prediction.',
        ];
    }

    private function firstTouchSpeed(?CarbonInterface $from, ?CarbonInterface $to, array $filters): array
    {
        if (! $this->moduleAllowed($filters['module'] ?? null, ['lead_conversion'])) {
            return $this->empty('First-touch speed correlation is only available when the report is unfiltered by module or scoped to Lead Conversion.');
        }

        $leads = $this->leadSupport->leadsInWindow($from, $to, $filters);
        $outcomes = $this->leadSupport->leadOutcomeRows($leads, $from, $to, $filters);

        if ($outcomes->isEmpty()) {
            return $this->empty('No lead cohort is available for first-touch speed correlation.');
        }

        $rows = $outcomes
            ->groupBy(fn (array $row) => $this->firstTouchBucketKey($row['first_touch_hours']))
            ->map(function (Collection $bucket, string $key) {
                $leadCount = $bucket->count();
                $convertedCount = $bucket->where('converted', true)->count();

                return [
                    'label' => $this->firstTouchBucketLabel($key),
                    'leads' => $leadCount,
                    'converted' => $convertedCount,
                    'conversion_rate' => $this->rate($convertedCount, $leadCount),
                    'avg_time_to_conversion_hours' => $this->average($bucket->pluck('time_to_conversion_hours')->filter(fn ($value) => $value !== null)),
                    'confidence' => $this->leadSupport->confidence($leadCount),
                ];
            })
            ->sortBy(fn (array $row) => $this->firstTouchBucketOrder($row['label']))
            ->values();

        return [
            'rows' => $rows->all(),
            'note' => 'Leads are grouped by explicit time-to-first-touch where that event exists; a separate bucket keeps untouched leads visible.',
        ];
    }

    private function documentReviewFriction(?CarbonInterface $from, ?CarbonInterface $to, array $filters): array
    {
        if (! $this->moduleAllowed($filters['module'] ?? null, ['documents', 'document_intelligence'])) {
            return $this->empty('Document review friction correlation is not applicable for the current module filter.');
        }

        $events = PlatformEvent::query()
            ->forEventTypes(['document.uploaded', 'document.review_confirmed', 'document.review_rejected'])
            ->inWindow($from, $to)
            ->forServiceLine($filters['service_line'] ?? null)
            ->forModule($filters['module'] ?? null)
            ->orderBy('event_at')
            ->get();

        if ($events->isEmpty()) {
            return $this->empty('No document review events are available for correlation in the selected window.');
        }

        $caseIds = $events->pluck('metadata.case_id')->filter()->unique();
        $cases = TaxCase::query()
            ->whereIn('id', $caseIds)
            ->get()
            ->keyBy('id');

        $caseRows = $events
            ->groupBy(fn (PlatformEvent $event) => (int) data_get($event->metadata, 'case_id'))
            ->map(function (Collection $caseEvents, int $caseId) use ($cases) {
                if ($caseId <= 0) {
                    return null;
                }

                $uploads = $caseEvents->where('event_type', 'document.uploaded');
                if ($uploads->isEmpty()) {
                    return null;
                }

                $resolutionHours = collect();
                $openCount = 0;

                $caseEvents
                    ->groupBy('entity_id')
                    ->each(function (Collection $documentEvents) use ($resolutionHours, &$openCount) {
                        $uploaded = $documentEvents->firstWhere('event_type', 'document.uploaded');
                        if (! $uploaded) {
                            return;
                        }

                        $resolved = $documentEvents
                            ->filter(fn (PlatformEvent $event) => in_array($event->event_type, ['document.review_confirmed', 'document.review_rejected'], true))
                            ->first(fn (PlatformEvent $event) => Carbon::parse($event->event_at)->greaterThanOrEqualTo(Carbon::parse($uploaded->event_at)));

                        if ($resolved) {
                            $resolutionHours->push(round(Carbon::parse($uploaded->event_at)->floatDiffInHours(Carbon::parse($resolved->event_at)), 2));
                            return;
                        }

                        $openCount++;
                    });

                $case = $cases->get($caseId);
                $rejectedCount = $caseEvents->where('event_type', 'document.review_rejected')->count();

                return [
                    'bucket' => $rejectedCount > 0 ? 'has_rejections' : 'no_rejections',
                    'current_advanced' => in_array($case?->status, ['approved', 'filed', 'completed'], true),
                    'open_review_case' => $openCount > 0,
                    'avg_resolution_hours' => $this->average($resolutionHours),
                ];
            })
            ->filter()
            ->values();

        $rows = $caseRows
            ->groupBy('bucket')
            ->map(function (Collection $bucket, string $key) {
                $caseCount = $bucket->count();

                return [
                    'label' => $key === 'has_rejections' ? 'Cases With Rejections' : 'Cases Without Rejections',
                    'cases' => $caseCount,
                    'advanced_case_share' => $this->rate($bucket->where('current_advanced', true)->count(), $caseCount),
                    'open_review_case_rate' => $this->rate($bucket->where('open_review_case', true)->count(), $caseCount),
                    'avg_resolution_hours' => $this->average($bucket->pluck('avg_resolution_hours')->filter(fn ($value) => $value !== null)),
                    'confidence' => $this->leadSupport->confidence($caseCount),
                ];
            })
            ->values();

        return [
            'rows' => $rows->all(),
            'note' => 'Current advanced-case share uses the current case status as a conservative progression proxy for cases with document activity in the selected window.',
        ];
    }

    private function bookkeepingChasePressure(?CarbonInterface $from, ?CarbonInterface $to, array $filters): array
    {
        if (($filters['service_line'] ?? null) && ($filters['service_line'] ?? null) !== 'bookkeeping') {
            return $this->empty('No bookkeeping chase-pressure correlation is available for the selected service line filter.');
        }

        if (! $this->moduleAllowed($filters['module'] ?? null, ['bookkeeping'])) {
            return $this->empty('Bookkeeping chase-pressure correlation is not applicable for the current module filter.');
        }

        $eventCaseIds = PlatformEvent::query()
            ->forEventTypes([
                'bookkeeping.request_input',
                'bookkeeping.remind_input',
                'bookkeeping.request_resolved',
                'bookkeeping.upload_confirmed',
                'bookkeeping.upload_rejected',
                'bookkeeping.ready_to_close',
                'bookkeeping.month_closed',
            ])
            ->inWindow($from, $to)
            ->forServiceLine($filters['service_line'] ?? null)
            ->forModule($filters['module'] ?? null)
            ->pluck('entity_id')
            ->filter()
            ->unique();

        if ($eventCaseIds->isEmpty()) {
            return $this->empty('No bookkeeping event cohort is available for chase-pressure correlation.');
        }

        $cases = TaxCase::query()
            ->with([
                'serviceType',
                'client',
                'assignedPreparer',
                'assignedReviewer',
                'checklists.items',
                'missingItems',
                'documents',
                'tasks',
            ])
            ->whereIn('id', $eventCaseIds)
            ->whereHas('serviceType', fn (Builder $builder) => $builder->where('slug', 'bookkeeping'))
            ->get();

        $rows = $cases
            ->map(function (TaxCase $case) {
                $workbench = $this->bookkeeping->evaluate($case);
                $chasedCount = (int) data_get($workbench, 'request_loop.chased_count', 0);

                return [
                    'bucket' => $chasedCount >= 2 ? 'heavy_chase' : ($chasedCount === 1 ? 'one_chase' : 'no_chase'),
                    'ready_or_closed' => in_array(data_get($workbench, 'close_readiness.state'), ['ready_to_close', 'closed'], true),
                    'blocked_close' => str_starts_with((string) data_get($workbench, 'close_readiness.state'), 'blocked_'),
                    'closed' => data_get($workbench, 'close_readiness.state') === 'closed',
                    'open_requests' => (int) data_get($workbench, 'request_loop.requested_count', 0),
                    'pending_reviews' => (int) data_get($workbench, 'request_loop.pending_review_count', 0),
                ];
            })
            ->groupBy('bucket')
            ->map(function (Collection $bucket, string $key) {
                $count = $bucket->count();

                return [
                    'label' => match ($key) {
                        'heavy_chase' => 'Heavy Chase Pressure (2+ reminders)',
                        'one_chase' => 'One Reminder',
                        default => 'No Chase Pressure',
                    },
                    'cases' => $count,
                    'ready_or_closed_rate' => $this->rate($bucket->where('ready_or_closed', true)->count(), $count),
                    'blocked_close_rate' => $this->rate($bucket->where('blocked_close', true)->count(), $count),
                    'closed_rate' => $this->rate($bucket->where('closed', true)->count(), $count),
                    'avg_open_requests' => round((float) $bucket->avg('open_requests'), 2),
                    'avg_pending_reviews' => round((float) $bucket->avg('pending_reviews'), 2),
                    'confidence' => $this->leadSupport->confidence($count),
                ];
            })
            ->values();

        return [
            'rows' => $rows->all(),
            'note' => 'Close readiness and closure are current-state outcomes for bookkeeping cases that had request/review activity in the selected window.',
        ];
    }

    private function portalResponseSpeed(?CarbonInterface $from, ?CarbonInterface $to, array $filters): array
    {
        if (! $this->moduleAllowed($filters['module'] ?? null, ['communications'])) {
            return $this->empty('Portal response-speed correlation is not applicable for the current module filter.');
        }

        $events = PlatformEvent::query()
            ->forEventTypes(['communication.sent', 'communication.replied'])
            ->inWindow($from, $to)
            ->forServiceLine($filters['service_line'] ?? null)
            ->forModule($filters['module'] ?? null)
            ->orderBy('event_at')
            ->get()
            ->filter(fn (PlatformEvent $event) => (int) data_get($event->metadata, 'lead_id') > 0)
            ->values();

        if ($events->isEmpty()) {
            return $this->empty('No lead-linked communication threads are available for response-speed correlation.');
        }

        $leadIds = $events->pluck('metadata.lead_id')->filter()->unique();
        $leads = Lead::query()
            ->with('cases:id,lead_id')
            ->whereIn('id', $leadIds)
            ->get()
            ->keyBy('id');

        $rows = $events
            ->groupBy(fn (PlatformEvent $event) => (int) data_get($event->metadata, 'lead_id'))
            ->map(function (Collection $threadEvents, int $leadId) use ($leads) {
                $clientReply = $threadEvents
                    ->where('event_type', 'communication.replied')
                    ->where('actor_type', 'client')
                    ->sortBy('event_at')
                    ->first();

                if (! $clientReply) {
                    return null;
                }

                $replyAt = Carbon::parse($clientReply->event_at);
                $staffReply = $threadEvents
                    ->where('event_type', 'communication.sent')
                    ->where('actor_type', 'staff')
                    ->first(fn (PlatformEvent $event) => Carbon::parse($event->event_at)->greaterThanOrEqualTo($replyAt));

                $responseHours = $staffReply
                    ? round($replyAt->floatDiffInHours(Carbon::parse($staffReply->event_at)), 2)
                    : null;
                $lead = $leads->get($leadId);

                return [
                    'bucket' => $this->portalResponseBucketKey($responseHours),
                    'converted' => ($lead?->status === 'converted') || $lead?->cases?->isNotEmpty(),
                    'response_hours' => $responseHours,
                ];
            })
            ->filter()
            ->groupBy('bucket')
            ->map(function (Collection $bucket, string $key) {
                $count = $bucket->count();

                return [
                    'label' => $this->portalResponseBucketLabel($key),
                    'threads' => $count,
                    'converted' => $bucket->where('converted', true)->count(),
                    'conversion_rate' => $this->rate($bucket->where('converted', true)->count(), $count),
                    'avg_response_hours' => $this->average($bucket->pluck('response_hours')->filter(fn ($value) => $value !== null)),
                    'confidence' => $this->leadSupport->confidence($count),
                ];
            })
            ->values();

        return [
            'rows' => $rows->all(),
            'note' => 'Only lead-linked communication threads with a client reply are included. Conversion is current-state for the associated lead.',
        ];
    }

    private function firstTouchBucketKey(?float $hours): string
    {
        if ($hours === null) {
            return 'no_touch';
        }

        if ($hours < 4) {
            return 'under_4h';
        }

        if ($hours < 24) {
            return 'between_4_and_24h';
        }

        return 'over_24h';
    }

    private function firstTouchBucketLabel(string $key): string
    {
        return match ($key) {
            'under_4h' => 'Touched Under 4 Hours',
            'between_4_and_24h' => 'Touched In 4-24 Hours',
            'over_24h' => 'Touched After 24 Hours',
            default => 'No First Touch Logged',
        };
    }

    private function firstTouchBucketOrder(string $label): int
    {
        return match ($label) {
            'Touched Under 4 Hours' => 1,
            'Touched In 4-24 Hours' => 2,
            'Touched After 24 Hours' => 3,
            default => 4,
        };
    }

    private function portalResponseBucketKey(?float $hours): string
    {
        if ($hours === null) {
            return 'no_staff_reply';
        }

        if ($hours < 12) {
            return 'under_12h';
        }

        if ($hours < 24) {
            return 'between_12_and_24h';
        }

        return 'over_24h';
    }

    private function portalResponseBucketLabel(string $key): string
    {
        return match ($key) {
            'under_12h' => 'Staff Reply Under 12 Hours',
            'between_12_and_24h' => 'Staff Reply In 12-24 Hours',
            'over_24h' => 'Staff Reply After 24 Hours',
            default => 'No Staff Reply Logged',
        };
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

    private function empty(string $note): array
    {
        return [
            'rows' => [],
            'note' => $note,
        ];
    }
}
