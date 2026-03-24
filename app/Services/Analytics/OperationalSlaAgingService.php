<?php

namespace App\Services\Analytics;

use App\Models\Document;
use App\Models\Lead;
use App\Models\PlatformEvent;
use App\Models\TaxCase;
use App\Services\Analytics\Metrics\PlatformMetricsService;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class OperationalSlaAgingService extends PlatformMetricsService
{
    public function summarize(?CarbonInterface $from = null, ?CarbonInterface $to = null, array $filters = []): array
    {
        $leadFirstTouch = $this->leadFirstTouchQueue($filters);
        $documentReview = $this->documentReviewQueue($filters);
        $bookkeepingRequests = $this->bookkeepingRequestQueue($filters);
        $awaitingStaff = $this->communicationQueue($filters, 'staff');
        $awaitingClient = $this->communicationQueue($filters, 'client');

        return [
            'scope_note' => 'Current open queue snapshot filtered by the selected service line/module. Aging bands are read-only and not period-compared.',
            'queues' => [
                'lead_first_touch' => $leadFirstTouch,
                'document_review' => $documentReview,
                'bookkeeping_requests' => $bookkeepingRequests,
                'awaiting_staff_response' => $awaitingStaff,
                'awaiting_client_response' => $awaitingClient,
            ],
            'overview' => [
                $this->overviewRow('Leads Awaiting First Touch', $leadFirstTouch),
                $this->overviewRow('Uploads Awaiting Review', $documentReview),
                $this->overviewRow('Bookkeeping Requests Open', $bookkeepingRequests),
                $this->overviewRow('Awaiting Staff Reply', $awaitingStaff),
                $this->overviewRow('Awaiting Client Reply', $awaitingClient),
            ],
        ];
    }

    private function leadFirstTouchQueue(array $filters): array
    {
        if (! $this->moduleAllowed($filters['module'] ?? null, ['lead_conversion'])) {
            return $this->emptyQueue(
                'Leads awaiting first touch are not applicable for the current module filter.',
                'Healthy < 4h • Watch 4-24h • Overdue > 24h'
            );
        }

        $events = PlatformEvent::query()
            ->forEventTypes(['lead.created', 'lead.first_touch_logged', 'lead.converted'])
            ->forServiceLine($filters['service_line'] ?? null)
            ->forModule($filters['module'] ?? null)
            ->orderBy('event_at')
            ->get();

        if ($events->isEmpty()) {
            return $this->emptyQueue(
                'No lead events are available for current first-touch aging.',
                'Healthy < 4h • Watch 4-24h • Overdue > 24h'
            );
        }

        $openRows = $events
            ->groupBy('entity_id')
            ->map(function (Collection $leadEvents, $leadId) {
                $created = $leadEvents->firstWhere('event_type', 'lead.created');
                if (! $created) {
                    return null;
                }

                $createdAt = Carbon::parse($created->event_at);
                $firstTouch = $leadEvents
                    ->where('event_type', 'lead.first_touch_logged')
                    ->first(fn (PlatformEvent $event) => Carbon::parse($event->event_at)->greaterThanOrEqualTo($createdAt));
                $converted = $leadEvents
                    ->where('event_type', 'lead.converted')
                    ->first(fn (PlatformEvent $event) => Carbon::parse($event->event_at)->greaterThanOrEqualTo($createdAt));

                if ($firstTouch || $converted) {
                    return null;
                }

                return [
                    'lead_id' => (int) $leadId,
                    'opened_at' => $createdAt,
                ];
            })
            ->filter()
            ->values();

        $leads = Lead::query()
            ->whereIn('id', $openRows->pluck('lead_id'))
            ->with('assignee')
            ->get()
            ->keyBy('id');

        $rows = $openRows
            ->map(function (array $row) use ($leads) {
                $lead = $leads->get($row['lead_id']);
                $ageHours = $this->hoursBetween($row['opened_at'], now());
                $band = $this->agingBand($ageHours, 4, 24);

                return [
                    'title' => $lead?->full_name ?: 'Lead #' . $row['lead_id'],
                    'detail' => collect([
                        $lead?->email,
                        $lead?->assignee?->name ? 'Owner: ' . $lead->assignee->name : 'Unassigned owner',
                    ])->filter()->implode(' • '),
                    'opened_at' => $row['opened_at'],
                    'age_hours' => $ageHours,
                    'band' => $band['key'],
                    'tone' => $band['tone'],
                ];
            })
            ->sortByDesc('age_hours')
            ->values();

        return $this->queuePayload(
            $rows,
            'Healthy < 4h • Watch 4-24h • Overdue > 24h',
            'Current lead queue items missing an explicit first-touch event.'
        );
    }

    private function documentReviewQueue(array $filters): array
    {
        if (! $this->moduleAllowed($filters['module'] ?? null, ['documents', 'document_intelligence', 'bookkeeping'])) {
            return $this->emptyQueue(
                'Uploads awaiting review are not applicable for the current module filter.',
                'Healthy < 24h • Watch 24-72h • Overdue > 72h'
            );
        }

        $events = PlatformEvent::query()
            ->forEventTypes(['document.uploaded', 'document.review_confirmed', 'document.review_rejected'])
            ->forServiceLine($filters['service_line'] ?? null)
            ->forModule($filters['module'] ?? null)
            ->orderBy('event_at')
            ->get();

        if ($events->isEmpty()) {
            return $this->emptyQueue(
                'No document events are available for current review aging.',
                'Healthy < 24h • Watch 24-72h • Overdue > 72h'
            );
        }

        $openRows = $events
            ->groupBy('entity_id')
            ->map(function (Collection $documentEvents, $documentId) {
                $uploaded = $documentEvents->firstWhere('event_type', 'document.uploaded');
                if (! $uploaded) {
                    return null;
                }

                $uploadedAt = Carbon::parse($uploaded->event_at);
                $resolved = $documentEvents
                    ->filter(fn (PlatformEvent $event) => in_array($event->event_type, ['document.review_confirmed', 'document.review_rejected'], true))
                    ->first(fn (PlatformEvent $event) => Carbon::parse($event->event_at)->greaterThanOrEqualTo($uploadedAt));

                if ($resolved) {
                    return null;
                }

                return [
                    'document_id' => (int) $documentId,
                    'opened_at' => $uploadedAt,
                ];
            })
            ->filter()
            ->values();

        $documents = Document::query()
            ->whereIn('id', $openRows->pluck('document_id'))
            ->with('taxCase')
            ->get()
            ->keyBy('id');

        $rows = $openRows
            ->map(function (array $row) use ($documents) {
                $document = $documents->get($row['document_id']);
                $ageHours = $this->hoursBetween($row['opened_at'], now());
                $band = $this->agingBand($ageHours, 24, 72);

                return [
                    'title' => $document?->original_filename ?: 'Document #' . $row['document_id'],
                    'detail' => $document?->taxCase?->case_number
                        ? 'Case ' . $document->taxCase->case_number
                        : 'No case context',
                    'opened_at' => $row['opened_at'],
                    'age_hours' => $ageHours,
                    'band' => $band['key'],
                    'tone' => $band['tone'],
                ];
            })
            ->sortByDesc('age_hours')
            ->values();

        return $this->queuePayload(
            $rows,
            'Healthy < 24h • Watch 24-72h • Overdue > 72h',
            'Current uploads still awaiting an explicit review outcome.'
        );
    }

    private function bookkeepingRequestQueue(array $filters): array
    {
        if (($filters['service_line'] ?? null) && ($filters['service_line'] ?? null) !== 'bookkeeping') {
            return $this->emptyQueue(
                'No bookkeeping request queue is available for the selected service line filter.',
                'Healthy < 48h • Watch 48-120h • Overdue > 120h'
            );
        }

        if (! $this->moduleAllowed($filters['module'] ?? null, ['bookkeeping'])) {
            return $this->emptyQueue(
                'Bookkeeping request aging is not applicable for the current module filter.',
                'Healthy < 48h • Watch 48-120h • Overdue > 120h'
            );
        }

        $events = PlatformEvent::query()
            ->forEventTypes([
                'bookkeeping.request_input',
                'bookkeeping.remind_input',
                'bookkeeping.request_resolved',
                'bookkeeping.upload_confirmed',
                'bookkeeping.upload_rejected',
            ])
            ->forServiceLine($filters['service_line'] ?? null)
            ->forModule($filters['module'] ?? null)
            ->orderBy('event_at')
            ->get();

        if ($events->isEmpty()) {
            return $this->emptyQueue(
                'No bookkeeping request-loop events are available for current aging.',
                'Healthy < 48h • Watch 48-120h • Overdue > 120h'
            );
        }

        $cases = TaxCase::query()
            ->whereIn('id', $events->pluck('entity_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        $rows = $events
            ->groupBy(fn (PlatformEvent $event) => $this->bookkeepingRequestKey($event))
            ->map(function (Collection $requestEvents) use ($cases) {
                $ordered = $requestEvents->sortBy('event_at')->values();
                $requested = $ordered->firstWhere('event_type', 'bookkeeping.request_input');
                if (! $requested) {
                    return null;
                }

                $latest = $ordered->last();
                if (! $latest) {
                    return null;
                }

                if (in_array($latest->event_type, ['bookkeeping.request_resolved', 'bookkeeping.upload_confirmed'], true)) {
                    return null;
                }

                $case = $cases->get($latest->entity_id);
                $openedAt = Carbon::parse($requested->event_at);
                $ageHours = $this->hoursBetween($openedAt, now());
                $band = $this->agingBand($ageHours, 48, 120);

                return [
                    'title' => ($case?->case_number ?: 'Case #' . $latest->entity_id) . ' • ' . (data_get($latest->metadata, 'checklist_item_label') ?: 'Request item'),
                    'detail' => collect([
                        data_get($latest->metadata, 'period_label') ?: 'Period unspecified',
                        $ordered->where('event_type', 'bookkeeping.remind_input')->count() . ' reminders',
                    ])->implode(' • '),
                    'opened_at' => $openedAt,
                    'age_hours' => $ageHours,
                    'band' => $band['key'],
                    'tone' => $band['tone'],
                ];
            })
            ->filter()
            ->sortByDesc('age_hours')
            ->values();

        return $this->queuePayload(
            $rows,
            'Healthy < 48h • Watch 48-120h • Overdue > 120h',
            'Current bookkeeping request items that remain unresolved or rejected.'
        );
    }

    private function communicationQueue(array $filters, string $side): array
    {
        if (! $this->moduleAllowed($filters['module'] ?? null, ['communications'])) {
            return $this->emptyQueue(
                'Communication response aging is not applicable for the current module filter.',
                $side === 'staff'
                    ? 'Healthy < 12h • Watch 12-24h • Overdue > 24h'
                    : 'Healthy < 24h • Watch 24-72h • Overdue > 72h'
            );
        }

        $events = PlatformEvent::query()
            ->forEventTypes(['communication.sent', 'communication.replied'])
            ->forServiceLine($filters['service_line'] ?? null)
            ->forModule($filters['module'] ?? null)
            ->orderBy('event_at')
            ->get();

        if ($events->isEmpty()) {
            return $this->emptyQueue(
                'No communication events are available for current response aging.',
                $side === 'staff'
                    ? 'Healthy < 12h • Watch 12-24h • Overdue > 24h'
                    : 'Healthy < 24h • Watch 24-72h • Overdue > 72h'
            );
        }

        $threadKeys = $events->map(fn (PlatformEvent $event) => $this->communicationThreadKey($event))->unique();
        $caseIds = $events->pluck('metadata.case_id')->filter()->unique();
        $leadIds = $events->pluck('metadata.lead_id')->filter()->unique();
        $cases = TaxCase::query()->whereIn('id', $caseIds)->get()->keyBy('id');
        $leads = Lead::query()->whereIn('id', $leadIds)->get()->keyBy('id');

        $rows = $threadKeys
            ->map(function (string $threadKey) use ($events, $cases, $leads, $side) {
                $threadEvents = $events
                    ->filter(fn (PlatformEvent $event) => $this->communicationThreadKey($event) === $threadKey)
                    ->sortBy('event_at')
                    ->values();

                $pendingStaffAt = null;
                $pendingClientAt = null;
                $lastEvent = null;

                foreach ($threadEvents as $event) {
                    $lastEvent = $event;

                    if ($event->event_type === 'communication.replied' && $event->actor_type === 'client') {
                        $pendingClientAt = null;
                        $pendingStaffAt = Carbon::parse($event->event_at);
                    }

                    if ($event->event_type === 'communication.sent' && $event->actor_type === 'staff') {
                        $pendingStaffAt = null;
                        $pendingClientAt = Carbon::parse($event->event_at);
                    }
                }

                $pendingAt = $side === 'staff' ? $pendingStaffAt : $pendingClientAt;
                if (! $pendingAt || ! $lastEvent) {
                    return null;
                }

                $caseId = data_get($lastEvent->metadata, 'case_id');
                $leadId = data_get($lastEvent->metadata, 'lead_id');
                $label = $caseId
                    ? ($cases->get($caseId)?->case_number ? 'Case ' . $cases->get($caseId)->case_number : 'Case #' . $caseId)
                    : ($leadId
                        ? ($leads->get($leadId)?->full_name ?: 'Lead #' . $leadId)
                        : 'Communication thread');
                $ageHours = $this->hoursBetween($pendingAt, now());
                $band = $side === 'staff'
                    ? $this->agingBand($ageHours, 12, 24)
                    : $this->agingBand($ageHours, 24, 72);

                return [
                    'title' => $label,
                    'detail' => $side === 'staff'
                        ? 'Awaiting staff reply'
                        : 'Awaiting client reply',
                    'opened_at' => $pendingAt,
                    'age_hours' => $ageHours,
                    'band' => $band['key'],
                    'tone' => $band['tone'],
                ];
            })
            ->filter()
            ->sortByDesc('age_hours')
            ->values();

        return $this->queuePayload(
            $rows,
            $side === 'staff'
                ? 'Healthy < 12h • Watch 12-24h • Overdue > 24h'
                : 'Healthy < 24h • Watch 24-72h • Overdue > 72h',
            $side === 'staff'
                ? 'Current communication turns waiting on staff to reply.'
                : 'Current communication turns waiting on the client to reply.'
        );
    }

    private function overviewRow(string $label, array $queue): array
    {
        $overdueCount = (int) data_get($queue, 'bands.overdue', 0);

        return [
            'label' => $label,
            'total' => (int) ($queue['total_open'] ?? 0),
            'overdue' => $overdueCount,
            'tone' => $overdueCount > 0
                ? 'danger'
                : (((int) data_get($queue, 'bands.watch', 0)) > 0 ? 'warning' : 'success'),
        ];
    }

    private function queuePayload(Collection $rows, string $thresholds, string $note): array
    {
        $bandCounts = [
            'healthy' => $rows->where('band', 'healthy')->count(),
            'watch' => $rows->where('band', 'watch')->count(),
            'overdue' => $rows->where('band', 'overdue')->count(),
        ];

        return [
            'total_open' => $rows->count(),
            'bands' => $bandCounts,
            'oldest_age_hours' => $rows->max('age_hours'),
            'thresholds' => $thresholds,
            'note' => $note,
            'rows' => $rows->take(5)->all(),
        ];
    }

    private function emptyQueue(string $note, string $thresholds): array
    {
        return [
            'total_open' => 0,
            'bands' => [
                'healthy' => 0,
                'watch' => 0,
                'overdue' => 0,
            ],
            'oldest_age_hours' => null,
            'thresholds' => $thresholds,
            'note' => $note,
            'rows' => [],
        ];
    }

    private function agingBand(float $ageHours, float $watchAt, float $overdueAt): array
    {
        if ($ageHours >= $overdueAt) {
            return ['key' => 'overdue', 'tone' => 'danger'];
        }

        if ($ageHours >= $watchAt) {
            return ['key' => 'watch', 'tone' => 'warning'];
        }

        return ['key' => 'healthy', 'tone' => 'success'];
    }

    private function moduleAllowed(?string $selectedModule, array $allowedModules): bool
    {
        return $selectedModule === null || $selectedModule === '' || in_array($selectedModule, $allowedModules, true);
    }

    private function bookkeepingRequestKey(PlatformEvent $event): string
    {
        return implode(':', [
            $event->entity_id,
            data_get($event->metadata, 'period_label', 'period'),
            data_get($event->metadata, 'checklist_item_id', data_get($event->metadata, 'checklist_item_label', 'item')),
        ]);
    }

    private function communicationThreadKey(PlatformEvent $event): string
    {
        $caseId = data_get($event->metadata, 'case_id');
        if ($caseId) {
            return 'case:' . $caseId;
        }

        $leadId = data_get($event->metadata, 'lead_id');
        if ($leadId) {
            return 'lead:' . $leadId;
        }

        return 'event:' . $event->id;
    }
}
