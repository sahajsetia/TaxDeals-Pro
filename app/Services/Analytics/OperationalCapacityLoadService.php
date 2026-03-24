<?php

namespace App\Services\Analytics;

use App\Models\Document;
use App\Models\Lead;
use App\Models\PlatformEvent;
use App\Models\TaxCase;
use App\Models\User;
use App\Services\Analytics\Metrics\PlatformMetricsService;
use App\Services\Bookkeeping\BookkeepingCommandCenterService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class OperationalCapacityLoadService extends PlatformMetricsService
{
    public function __construct(
        private readonly BookkeepingCommandCenterService $bookkeeping,
    ) {
    }

    public function summarize(array $filters = []): array
    {
        return [
            'scope_note' => 'Current assignment and queue snapshot. Capacity/load views respect the active service line/module filters where those filters map cleanly to the underlying ownership model.',
            'lead_owner_load' => $this->leadOwnerLoad($filters),
            'case_preparer_load' => $this->casePreparerLoad($filters),
            'case_reviewer_load' => $this->caseReviewerLoad($filters),
            'bookkeeping_owner_load' => $this->bookkeepingOwnerLoad($filters),
            'review_queue_owners' => $this->reviewQueueOwners($filters),
            'response_obligations' => $this->responseObligations($filters),
        ];
    }

    private function leadOwnerLoad(array $filters): array
    {
        if (! $this->moduleAllowed($filters['module'] ?? null, ['lead_conversion'])) {
            return $this->emptyLoad(
                'Lead ownership load is not applicable for the current module filter.'
            );
        }

        $leads = Lead::query()
            ->with(['assignee.roles', 'serviceType'])
            ->whereIn('status', ['new', 'contacted', 'qualified'])
            ->when($filters['service_line'] ?? null, fn (Builder $query, string $serviceLine) => $query->whereHas('serviceType', fn (Builder $builder) => $builder->where('slug', $serviceLine)))
            ->get();

        if ($leads->isEmpty()) {
            return $this->emptyLoad(
                'No active lead ownership rows match the current filters.'
            );
        }

        $firstTouchEvents = PlatformEvent::query()
            ->forEventTypes(['lead.first_touch_logged'])
            ->whereIn('entity_id', $leads->pluck('id'))
            ->orderBy('event_at')
            ->get()
            ->groupBy('entity_id');

        $rows = $leads
            ->groupBy(fn (Lead $lead) => $lead->assigned_to ? 'user:' . $lead->assigned_to : 'unassigned')
            ->map(function (Collection $bucket) use ($firstTouchEvents) {
                $owner = $bucket->first()?->assignee;
                $pendingFirstTouch = $bucket->filter(fn (Lead $lead) => !$firstTouchEvents->has($lead->id))->count();
                $overdueFirstTouch = $bucket->filter(function (Lead $lead) use ($firstTouchEvents) {
                    return !$firstTouchEvents->has($lead->id) && $lead->created_at?->lt(now()->subDay());
                })->count();
                $qualified = $bucket->where('status', 'qualified')->count();

                return [
                    'owner_name' => $owner?->name ?? 'Unassigned',
                    'owner_role' => $this->roleLabel($owner),
                    'open_leads' => $bucket->count(),
                    'pending_first_touch' => $pendingFirstTouch,
                    'overdue_first_touch' => $overdueFirstTouch,
                    'qualified_leads' => $qualified,
                    'load_state' => $this->loadState(
                        $bucket->count(),
                        $owner ? 4 : 1,
                        $owner ? 8 : 3,
                        $overdueFirstTouch > 0
                    ),
                    'unassigned' => ! $owner,
                ];
            })
            ->sortByDesc(fn (array $row) => $this->loadWeight($row['load_state']['key']) + ($row['open_leads'] * 10) + ($row['overdue_first_touch'] * 5))
            ->values();

        return [
            'rows' => $rows->take(8)->all(),
            'note' => 'Current actionable lead ownership, with first-touch risk derived from explicit lead-touch events where available.',
            'unassigned_count' => $rows->where('unassigned', true)->sum('open_leads'),
        ];
    }

    private function casePreparerLoad(array $filters): array
    {
        if (($filters['service_line'] ?? null) === 'bookkeeping') {
            return $this->emptyLoad(
                'Case preparer load is suppressed for bookkeeping-only filters because bookkeeping ownership is shown separately below.'
            );
        }

        if (! $this->moduleAllowed($filters['module'] ?? null, ['case_operations'])) {
            return $this->emptyLoad(
                'Case preparer load is not applicable for the current module filter.'
            );
        }

        $cases = TaxCase::query()
            ->with(['assignedPreparer.roles', 'serviceType'])
            ->active()
            ->whereHas('serviceType', fn (Builder $builder) => $builder->where('slug', '!=', 'bookkeeping'))
            ->when($filters['service_line'] ?? null, fn (Builder $query, string $serviceLine) => $query->whereHas('serviceType', fn (Builder $builder) => $builder->where('slug', $serviceLine)))
            ->get();

        if ($cases->isEmpty()) {
            return $this->emptyLoad(
                'No active case preparer assignments match the current filters.'
            );
        }

        $rows = $cases
            ->groupBy(fn (TaxCase $case) => $case->assigned_preparer_id ? 'user:' . $case->assigned_preparer_id : 'unassigned')
            ->map(function (Collection $bucket) {
                $owner = $bucket->first()?->assignedPreparer;
                $reviewStageCount = $bucket->whereIn('status', ['quality_check', 'in_review', 'client_review'])->count();

                return [
                    'owner_name' => $owner?->name ?? 'Unassigned',
                    'owner_role' => $this->roleLabel($owner),
                    'active_cases' => $bucket->count(),
                    'review_stage_cases' => $reviewStageCount,
                    'high_priority_cases' => $bucket->where('priority', 'high')->count(),
                    'load_state' => $this->loadState($bucket->count(), $owner ? 5 : 1, $owner ? 12 : 3),
                    'unassigned' => ! $owner,
                ];
            })
            ->sortByDesc(fn (array $row) => $this->loadWeight($row['load_state']['key']) + ($row['active_cases'] * 10) + $row['review_stage_cases'])
            ->values();

        return [
            'rows' => $rows->take(8)->all(),
            'note' => 'Current non-bookkeeping case ownership by assigned preparer.',
            'unassigned_count' => $rows->where('unassigned', true)->sum('active_cases'),
        ];
    }

    private function caseReviewerLoad(array $filters): array
    {
        if (($filters['service_line'] ?? null) === 'bookkeeping') {
            return $this->emptyLoad(
                'Case reviewer load is suppressed for bookkeeping-only filters because bookkeeping ownership is shown separately below.'
            );
        }

        if (! $this->moduleAllowed($filters['module'] ?? null, ['case_operations'])) {
            return $this->emptyLoad(
                'Case reviewer load is not applicable for the current module filter.'
            );
        }

        $cases = TaxCase::query()
            ->with(['assignedReviewer.roles', 'serviceType'])
            ->whereIn('status', ['quality_check', 'in_review', 'client_review'])
            ->whereHas('serviceType', fn (Builder $builder) => $builder->where('slug', '!=', 'bookkeeping'))
            ->when($filters['service_line'] ?? null, fn (Builder $query, string $serviceLine) => $query->whereHas('serviceType', fn (Builder $builder) => $builder->where('slug', $serviceLine)))
            ->get();

        if ($cases->isEmpty()) {
            return $this->emptyLoad(
                'No reviewer-stage cases match the current filters.'
            );
        }

        $rows = $cases
            ->groupBy(fn (TaxCase $case) => $case->assigned_reviewer_id ? 'user:' . $case->assigned_reviewer_id : 'unassigned')
            ->map(function (Collection $bucket) {
                $reviewer = $bucket->first()?->assignedReviewer;

                return [
                    'owner_name' => $reviewer?->name ?? 'Unassigned',
                    'owner_role' => $this->roleLabel($reviewer),
                    'review_cases' => $bucket->count(),
                    'client_review_cases' => $bucket->where('status', 'client_review')->count(),
                    'load_state' => $this->loadState($bucket->count(), $reviewer ? 3 : 1, $reviewer ? 7 : 2),
                    'unassigned' => ! $reviewer,
                ];
            })
            ->sortByDesc(fn (array $row) => $this->loadWeight($row['load_state']['key']) + ($row['review_cases'] * 10))
            ->values();

        return [
            'rows' => $rows->take(8)->all(),
            'note' => 'Current reviewer-stage case ownership by assigned reviewer.',
            'unassigned_count' => $rows->where('unassigned', true)->sum('review_cases'),
        ];
    }

    private function bookkeepingOwnerLoad(array $filters): array
    {
        if (($filters['service_line'] ?? null) && ($filters['service_line'] ?? null) !== 'bookkeeping') {
            return $this->emptyLoad(
                'No bookkeeping owner load is available for the selected service line filter.'
            );
        }

        if (! $this->moduleAllowed($filters['module'] ?? null, ['bookkeeping'])) {
            return $this->emptyLoad(
                'Bookkeeping owner load is not applicable for the current module filter.'
            );
        }

        $cases = TaxCase::query()
            ->with([
                'serviceType',
                'client',
                'assignedPreparer.roles',
                'assignedReviewer.roles',
                'checklists.items',
                'missingItems',
                'documents',
                'tasks',
            ])
            ->active()
            ->whereHas('serviceType', fn (Builder $builder) => $builder->where('slug', 'bookkeeping'))
            ->get();

        if ($cases->isEmpty()) {
            return $this->emptyLoad(
                'No active bookkeeping cases are available for ownership load.'
            );
        }

        $rows = $cases
            ->map(fn (TaxCase $case) => ['case' => $case, 'workbench' => $this->bookkeeping->evaluate($case)])
            ->groupBy(fn (array $row) => $row['workbench']['owner_name'] ?? 'Unassigned')
            ->map(function (Collection $bucket, string $ownerName) {
                $firstCase = $bucket->first()['case'] ?? null;
                $workbenchRows = $bucket->pluck('workbench');
                $owner = $firstCase?->assignedPreparer ?? $firstCase?->assignedReviewer;
                $activeMonths = $workbenchRows->filter(fn (array $row) => ($row['status'] ?? null) !== 'closed')->count();
                $blockedClose = $workbenchRows->filter(fn (array $row) => str_starts_with((string) data_get($row, 'close_readiness.state'), 'blocked_'))->count();

                return [
                    'owner_name' => $ownerName,
                    'owner_role' => $this->roleLabel($owner),
                    'active_months' => $activeMonths,
                    'open_requests' => $workbenchRows->sum(fn (array $row) => (int) data_get($row, 'request_loop.requested_count', 0)),
                    'pending_upload_reviews' => $workbenchRows->sum(fn (array $row) => (int) data_get($row, 'request_loop.pending_review_count', 0)),
                    'close_ready_months' => $workbenchRows->filter(fn (array $row) => data_get($row, 'close_readiness.state') === 'ready_to_close')->count(),
                    'blocked_close_months' => $blockedClose,
                    'load_state' => $this->loadState(
                        $activeMonths,
                        $owner ? 3 : 1,
                        $owner ? 7 : 3,
                        $blockedClose > 0 || $workbenchRows->sum(fn (array $row) => (int) data_get($row, 'request_loop.pending_review_count', 0)) >= 3
                    ),
                    'unassigned' => $ownerName === 'Unassigned',
                ];
            })
            ->sortByDesc(fn (array $row) => $this->loadWeight($row['load_state']['key']) + ($row['active_months'] * 10) + ($row['open_requests'] * 5))
            ->values();

        return [
            'rows' => $rows->take(8)->all(),
            'note' => 'Current monthly bookkeeping ownership, including open requests and pending upload reviews.',
            'unassigned_count' => $rows->where('unassigned', true)->sum('active_months'),
        ];
    }

    private function reviewQueueOwners(array $filters): array
    {
        if (! $this->moduleAllowed($filters['module'] ?? null, ['documents', 'document_intelligence', 'bookkeeping'])) {
            return $this->emptyLoad(
                'Pending review ownership is not applicable for the current module filter.'
            );
        }

        $events = PlatformEvent::query()
            ->forEventTypes(['document.uploaded', 'document.review_confirmed', 'document.review_rejected'])
            ->forServiceLine($filters['service_line'] ?? null)
            ->forModule($filters['module'] ?? null)
            ->orderBy('event_at')
            ->get();

        if ($events->isEmpty()) {
            return $this->emptyLoad(
                'No document review events are available for reviewer load.'
            );
        }

        $openDocumentIds = $events
            ->groupBy('entity_id')
            ->map(function (Collection $documentEvents, $documentId) {
                $uploaded = $documentEvents->firstWhere('event_type', 'document.uploaded');
                if (! $uploaded) {
                    return null;
                }

                $uploadedAt = $uploaded->event_at;
                $resolved = $documentEvents
                    ->filter(fn (PlatformEvent $event) => in_array($event->event_type, ['document.review_confirmed', 'document.review_rejected'], true))
                    ->first(fn (PlatformEvent $event) => $event->event_at && $event->event_at->greaterThanOrEqualTo($uploadedAt));

                return $resolved ? null : (int) $documentId;
            })
            ->filter()
            ->values();

        if ($openDocumentIds->isEmpty()) {
            return $this->emptyLoad(
                'No pending review items remain open for ownership load.'
            );
        }

        $documents = Document::query()
            ->whereIn('id', $openDocumentIds)
            ->with(['taxCase.assignedReviewer.roles', 'taxCase.assignedPreparer.roles'])
            ->get();

        $rows = $documents
            ->groupBy(function (Document $document) {
                $reviewerId = $document->taxCase?->assigned_reviewer_id
                    ?: $document->taxCase?->assigned_preparer_id;

                return $reviewerId ? 'user:' . $reviewerId : 'unassigned';
            })
            ->map(function (Collection $bucket) {
                $document = $bucket->first();
                $owner = $document?->taxCase?->assignedReviewer ?? $document?->taxCase?->assignedPreparer;
                $oldestUploadedAt = $bucket->min('created_at');
                $oldestAge = $oldestUploadedAt ? $this->hoursBetween($oldestUploadedAt, now()) : null;

                return [
                    'owner_name' => $owner?->name ?? 'Unassigned',
                    'owner_role' => $this->roleLabel($owner),
                    'pending_reviews' => $bucket->count(),
                    'oldest_pending_hours' => $oldestAge,
                    'load_state' => $this->loadState($bucket->count(), $owner ? 2 : 1, $owner ? 5 : 2, ($oldestAge ?? 0) >= 72),
                    'unassigned' => ! $owner,
                ];
            })
            ->sortByDesc(fn (array $row) => $this->loadWeight($row['load_state']['key']) + ($row['pending_reviews'] * 10))
            ->values();

        return [
            'rows' => $rows->take(8)->all(),
            'note' => 'Pending document review items are attributed to the assigned reviewer, with preparer fallback when no reviewer is assigned.',
            'unassigned_count' => $rows->where('unassigned', true)->sum('pending_reviews'),
        ];
    }

    private function responseObligations(array $filters): array
    {
        if (! $this->moduleAllowed($filters['module'] ?? null, ['communications'])) {
            return [
                'rows' => [],
                'note' => 'Open response obligations are not applicable for the current module filter.',
            ];
        }

        $events = PlatformEvent::query()
            ->forEventTypes(['communication.sent', 'communication.replied'])
            ->forServiceLine($filters['service_line'] ?? null)
            ->forModule($filters['module'] ?? null)
            ->orderBy('event_at')
            ->get();

        if ($events->isEmpty()) {
            return [
                'rows' => [],
                'note' => 'No communication events are available for current response obligations.',
            ];
        }

        $awaitingStaff = 0;
        $awaitingClient = 0;

        $events
            ->groupBy(function (PlatformEvent $event) {
                $caseId = data_get($event->metadata, 'case_id');
                if ($caseId) {
                    return 'case:' . $caseId;
                }

                $leadId = data_get($event->metadata, 'lead_id');
                if ($leadId) {
                    return 'lead:' . $leadId;
                }

                return 'event:' . $event->id;
            })
            ->each(function (Collection $threadEvents) use (&$awaitingStaff, &$awaitingClient) {
                $ordered = $threadEvents->sortBy('event_at')->values();
                $pendingStaff = false;
                $pendingClient = false;

                foreach ($ordered as $event) {
                    if ($event->event_type === 'communication.replied' && $event->actor_type === 'client') {
                        $pendingClient = false;
                        $pendingStaff = true;
                    }

                    if ($event->event_type === 'communication.sent' && $event->actor_type === 'staff') {
                        $pendingStaff = false;
                        $pendingClient = true;
                    }
                }

                if ($pendingStaff) {
                    $awaitingStaff++;
                }

                if ($pendingClient) {
                    $awaitingClient++;
                }
            });

        return [
            'rows' => [
                [
                    'label' => 'Awaiting Staff Response',
                    'count' => $awaitingStaff,
                    'load_state' => $this->loadState($awaitingStaff, 3, 8),
                ],
                [
                    'label' => 'Awaiting Client Response',
                    'count' => $awaitingClient,
                    'load_state' => $this->loadState($awaitingClient, 4, 10),
                ],
            ],
            'note' => 'Current open response obligations by actor side. This is descriptive only and does not change queue ownership.',
        ];
    }

    private function roleLabel(?User $user = null): string
    {
        if ($user) {
            $primaryRole = $user->roles->pluck('name')->filter()->values()->first()
                ?? $user->role
                ?? null;

            if (is_string($primaryRole) && trim($primaryRole) !== '') {
                return trim($primaryRole);
            }
        }

        return 'Unknown';
    }

    private function loadState(int $count, int $watchAt, int $highAt, bool $forceHigh = false): array
    {
        if ($forceHigh || $count >= $highAt) {
            return ['key' => 'high_load', 'label' => 'High Load', 'tone' => 'danger'];
        }

        if ($count >= $watchAt) {
            return ['key' => 'balanced', 'label' => 'Balanced', 'tone' => 'warning'];
        }

        return ['key' => 'low_load', 'label' => 'Low Load', 'tone' => 'success'];
    }

    private function loadWeight(string $state): int
    {
        return match ($state) {
            'high_load' => 10_000,
            'balanced' => 5_000,
            default => 0,
        };
    }

    private function moduleAllowed(?string $selectedModule, array $allowedModules): bool
    {
        return $selectedModule === null || $selectedModule === '' || in_array($selectedModule, $allowedModules, true);
    }

    private function emptyLoad(string $note): array
    {
        return [
            'rows' => [],
            'note' => $note,
            'unassigned_count' => 0,
        ];
    }
}
