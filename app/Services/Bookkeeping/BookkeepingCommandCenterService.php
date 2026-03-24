<?php

namespace App\Services\Bookkeeping;

use App\Models\TaxCase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class BookkeepingCommandCenterService
{
    private const STATUSES = [
        'not_started',
        'waiting_for_docs',
        'in_progress',
        'review',
        'ready_to_close',
        'closed',
        'blocked',
    ];

    public function evaluate(TaxCase $case): array
    {
        $case->loadMissing(['serviceType', 'client', 'assignedPreparer', 'assignedReviewer', 'checklists.items', 'missingItems', 'documents', 'tasks']);
        $checklistService = app(BookkeepingMonthlyChecklistService::class);

        $meta = is_array($case->metadata ?? null) ? $case->metadata : [];
        $bookkeepingMeta = is_array($meta['bookkeeping'] ?? null) ? $meta['bookkeeping'] : [];
        $requestLoop = is_array($bookkeepingMeta['request_loop'] ?? null) ? $bookkeepingMeta['request_loop'] : [];
        $requestItems = collect(is_array($requestLoop['items'] ?? null) ? $requestLoop['items'] : []);
        $history = collect(is_array($bookkeepingMeta['history'] ?? null) ? $bookkeepingMeta['history'] : [])
            ->filter(fn ($entry) => is_array($entry) && !empty($entry['at']))
            ->sortByDesc('at')
            ->values();
        $monthlyChecklist = $checklistService->summarizeForCase($case);

        $allItems = $case->checklists->flatMap(fn ($checklist) => $checklist->items);
        $requiredItems = $allItems->where('is_required', true);
        $incompleteRequired = $requiredItems->where('is_complete', false);

        $missingItems = $case->missingItems->filter(fn ($item) => in_array($item->status, ['missing', 'requested'], true));
        $extractionIssues = $case->documents->filter(function ($document) {
            $payload = $document->getExtractionPayload();
            return in_array($payload['extraction']['status'] ?? null, ['failed', 'needs_review'], true);
        });

        $pendingTasks = $case->tasks->filter(fn ($task) => in_array($task->status, ['pending', 'in_progress'], true));
        $earliestPendingTask = $pendingTasks
            ->filter(fn ($task) => !is_null($task->due_date))
            ->sortBy('due_date')
            ->first();

        $dueDate = $this->resolveDueDate($bookkeepingMeta, $earliestPendingTask?->due_date, $case->filing_deadline);
        $overdue = $dueDate?->isPast() && !$dueDate->isToday();

        $servicePeriod = $this->resolveServicePeriod($bookkeepingMeta, $dueDate, $case);
        $explicitPeriodLabel = $this->hasExplicitPeriodLabel($bookkeepingMeta);
        $explicitPeriodDates = $this->hasExplicitPeriodDates($bookkeepingMeta);
        $normalizedStage = $this->normalizeStage($bookkeepingMeta['workflow_state'] ?? $bookkeepingMeta['status'] ?? $bookkeepingMeta['stage'] ?? null);
        $ownerConfirmation = is_array($bookkeepingMeta['owner_confirmation'] ?? null) ? $bookkeepingMeta['owner_confirmation'] : [];

        $blockers = collect();
        if (!empty($bookkeepingMeta['blocked'])) {
            $blockers->push('Marked blocked in bookkeeping metadata');
        }
        if (!empty($bookkeepingMeta['blockers']) && is_array($bookkeepingMeta['blockers'])) {
            foreach ($bookkeepingMeta['blockers'] as $blocker) {
                if (is_string($blocker) && trim($blocker) !== '') {
                    $blockers->push(trim($blocker));
                }
            }
        }
        if ($missingItems->count() > 0) {
            $blockers->push($missingItems->count() . ' missing/requested item(s)');
        }
        if (($monthlyChecklist['missing_required'] ?? 0) > 0) {
            $blockers->push(($monthlyChecklist['missing_required'] ?? 0) . ' monthly input(s) missing for ' . ($monthlyChecklist['period_label'] ?? 'active period'));
        }
        if ($incompleteRequired->count() > 0) {
            $blockers->push($incompleteRequired->count() . ' required checklist item(s) incomplete');
        }
        if ($extractionIssues->count() > 0) {
            $blockers->push($extractionIssues->count() . ' uploaded document(s) need extraction review');
        }

        $status = $this->determineStatus(
            $case,
            $normalizedStage,
            $blockers->isNotEmpty(),
            $missingItems->count(),
            $incompleteRequired->count(),
            $extractionIssues->count(),
            $case->documents->count()
        );

        $owner = $case->assignedPreparer ?? $case->assignedReviewer;
        $ownerConfirmed = $this->isOwnerConfirmed($ownerConfirmation, $owner?->id, $servicePeriod['label'] ?? null);
        $pendingUploadReviewCount = $requestItems->filter(fn ($item) => ($item['review_state'] ?? null) === 'awaiting_review')->count();
        $rejectedUploadCount = $requestItems->filter(function ($item, $itemId) use ($allItems) {
            if (($item['review_state'] ?? null) !== 'rejected') {
                return false;
            }

            $checklistItem = $allItems->firstWhere('id', (int) $itemId);

            return !$checklistItem || !$checklistItem->is_complete;
        })->count();
        $closeReadiness = $this->evaluateCloseReadiness(
            $case,
            $status,
            $owner?->id,
            $ownerConfirmed,
            $servicePeriod['label'] ?? null,
            $explicitPeriodLabel,
            $explicitPeriodDates,
            !is_null($dueDate),
            (int) ($monthlyChecklist['missing_required'] ?? 0),
            (int) $requestItems->filter(fn ($item) => in_array($item['status'] ?? null, ['requested', 'chased'], true))->count(),
            $pendingUploadReviewCount,
            $rejectedUploadCount,
            $normalizedStage
        );
        $closeProgress = match ($status) {
            'not_started' => 5,
            'waiting_for_docs' => 20,
            'blocked' => 20,
            'in_progress' => 55,
            'review' => 75,
            'ready_to_close' => 90,
            'closed' => 100,
            default => 0,
        };

        return [
            'status' => $status,
            'status_label' => str_replace('_', ' ', $status),
            'status_tone' => $this->statusTone($status),
            'service_period' => $servicePeriod,
            'owner_name' => $owner?->name ?? 'Unassigned',
            'owner_role' => $case->assignedPreparer ? 'Bookkeeper' : ($case->assignedReviewer ? 'Reviewer' : 'Unassigned'),
            'owner_confirmed' => $ownerConfirmed,
            'owner_confirmation' => [
                'confirmed_at' => $ownerConfirmation['confirmed_at'] ?? null,
                'confirmed_by_name' => $ownerConfirmation['confirmed_by_name'] ?? null,
                'owner_name' => $ownerConfirmation['owner_name'] ?? null,
                'period_label' => $ownerConfirmation['period_label'] ?? null,
                'note' => $ownerConfirmation['note'] ?? null,
            ],
            'monthly_checklist' => $monthlyChecklist,
            'request_loop' => [
                'requested_count' => $requestItems->filter(fn ($item) => in_array($item['status'] ?? null, ['requested', 'chased'], true))->count(),
                'chased_count' => $requestItems->filter(fn ($item) => ($item['status'] ?? null) === 'chased')->count(),
                'resolved_count' => $requestItems->filter(fn ($item) => ($item['status'] ?? null) === 'resolved')->count(),
                'pending_review_count' => $pendingUploadReviewCount,
                'rejected_count' => $rejectedUploadCount,
                'last_chase_at' => $requestItems->pluck('last_reminded_at')->filter()->sortDesc()->first(),
            ],
            'due_date' => $dueDate?->toDateString(),
            'due_label' => $dueDate?->format('M j, Y'),
            'due_state' => $dueDate ? ($overdue ? 'overdue' : ($dueDate->isToday() ? 'due_today' : ($dueDate->isFuture() ? 'upcoming' : 'due'))) : 'unscheduled',
            'overdue' => $overdue,
            'blockers' => $blockers->values()->all(),
            'blocker_count' => $blockers->count(),
            'missing_items_count' => $missingItems->count(),
            'incomplete_required_count' => $incompleteRequired->count(),
            'extraction_issue_count' => $extractionIssues->count(),
            'document_count' => $case->documents->count(),
            'pending_task_count' => $pendingTasks->count(),
            'progress' => $closeProgress,
            'latest_activity' => $this->latestActivity($history),
            'latest_close_activity' => $this->latestCloseActivity($history),
            'period_start' => $servicePeriod['start'] ?? null,
            'period_end' => $servicePeriod['end'] ?? null,
            'explicit_period_defined' => $explicitPeriodLabel,
            'explicit_period_dates_defined' => $explicitPeriodDates,
            'due_defined' => !is_null($dueDate),
            'close_readiness' => $closeReadiness,
            'updated_label' => $case->updated_at?->diffForHumans(),
        ];
    }

    public function summarize(Collection $cases): array
    {
        $evaluated = $cases->mapWithKeys(fn (TaxCase $case) => [$case->id => $this->evaluate($case)]);
        $reviewQueue = $this->buildUploadReviewQueue($cases);
        $reviewMetrics = $this->reviewMetrics($cases, $reviewQueue);

        return [
            'total' => $cases->count(),
            'active' => $evaluated->filter(fn ($row) => $row['status'] !== 'closed')->count(),
            'unassigned' => $evaluated->filter(fn ($row) => $row['owner_name'] === 'Unassigned')->count(),
            'overdue' => $evaluated->filter(fn ($row) => $row['overdue'])->count(),
            'blocked' => $evaluated->filter(fn ($row) => $row['status'] === 'blocked')->count(),
            'waiting_for_docs' => $evaluated->filter(fn ($row) => $row['status'] === 'waiting_for_docs')->count(),
            'in_review' => $evaluated->filter(fn ($row) => $row['status'] === 'review')->count(),
            'ready_to_close' => $evaluated->filter(fn ($row) => $row['status'] === 'ready_to_close')->count(),
            'owner_unconfirmed' => $evaluated->filter(fn ($row) => !$row['owner_confirmed'])->count(),
            'missing_input_cases' => $evaluated->filter(fn ($row) => ($row['monthly_checklist']['missing_required'] ?? 0) > 0)->count(),
            'open_requests' => $evaluated->sum(fn ($row) => $row['request_loop']['requested_count'] ?? 0),
            'pending_upload_reviews' => $reviewQueue->count(),
            'confirmed_upload_reviews' => $reviewMetrics['confirmed_count'] ?? 0,
            'rejected_upload_reviews' => $reviewMetrics['rejected_count'] ?? 0,
            'close_ready_months' => $evaluated->filter(fn ($row) => ($row['close_readiness']['state'] ?? null) === 'ready_to_close')->count(),
            'nearly_ready_months' => $evaluated->filter(fn ($row) => ($row['close_readiness']['state'] ?? null) === 'nearly_ready')->count(),
            'blocked_close_months' => $evaluated->filter(fn ($row) => in_array($row['close_readiness']['state'] ?? null, ['blocked_missing_inputs', 'blocked_pending_review', 'blocked_owner_or_period'], true))->count(),
            'closed_months' => $evaluated->filter(fn ($row) => ($row['close_readiness']['state'] ?? null) === 'closed')->count(),
            'current_period' => $evaluated->pluck('service_period.label')->filter()->countBy()->sortDesc()->keys()->first() ?? now()->format('F Y'),
        ];
    }

    public function buildUploadReviewQueue(Collection $cases): Collection
    {
        return $cases->flatMap(function (TaxCase $case) {
            $case->loadMissing(['client', 'documents', 'checklists.items']);

            $meta = is_array($case->metadata ?? null) ? $case->metadata : [];
            $bookkeeping = is_array($meta['bookkeeping'] ?? null) ? $meta['bookkeeping'] : [];
            $requestLoop = is_array($bookkeeping['request_loop'] ?? null) ? $bookkeeping['request_loop'] : [];
            $requestItems = is_array($requestLoop['items'] ?? null) ? $requestLoop['items'] : [];
            $periodLabel = $bookkeeping['service_period_label'] ?? $bookkeeping['period_label'] ?? now()->format('F Y');

            return collect($requestItems)->map(function ($requestItem, $itemId) use ($case, $periodLabel) {
                if (!is_array($requestItem) || ($requestItem['review_state'] ?? null) !== 'awaiting_review') {
                    return null;
                }

                $checklistItem = $case->checklists
                    ->flatMap(fn ($checklist) => $checklist->items)
                    ->firstWhere('id', (int) $itemId);

                if (!$checklistItem || $checklistItem->is_complete) {
                    return null;
                }

                $documentId = (int) ($requestItem['last_uploaded_document_id'] ?? 0);
                $document = $case->documents->firstWhere('id', $documentId);
                if (!$document) {
                    return null;
                }

                return [
                    'row_key' => $case->id . '-' . $checklistItem->id . '-' . $document->id,
                    'case_id' => $case->id,
                    'case_number' => $case->case_number,
                    'client_name' => $case->client->name ?? 'Unassigned Client',
                    'period_label' => $requestItem['period_label'] ?? $periodLabel,
                    'checklist_item_id' => $checklistItem->id,
                    'checklist_item_label' => $checklistItem->label,
                    'document_id' => $document->id,
                    'document_name' => $document->original_filename,
                    'document_uploaded_at' => $requestItem['last_uploaded_at'] ?? null,
                    'request_status' => $requestItem['status'] ?? 'requested',
                    'requested_at' => $requestItem['requested_at'] ?? null,
                    'requested_by_name' => $requestItem['requested_by_name'] ?? null,
                    'reminder_count' => (int) ($requestItem['reminder_count'] ?? 0),
                    'last_reminded_at' => $requestItem['last_reminded_at'] ?? null,
                    'last_note' => $requestItem['last_note'] ?? null,
                    'pending_age_days' => $this->pendingAgeDays($requestItem['last_uploaded_at'] ?? null),
                ];
            })->filter();
        })->sort(function (array $a, array $b) {
            $aUploaded = strtotime((string) ($a['document_uploaded_at'] ?? '')) ?: PHP_INT_MAX;
            $bUploaded = strtotime((string) ($b['document_uploaded_at'] ?? '')) ?: PHP_INT_MAX;

            if ($aUploaded !== $bUploaded) {
                return $aUploaded <=> $bUploaded;
            }

            return strcmp((string) ($a['case_number'] ?? ''), (string) ($b['case_number'] ?? ''));
        })->values();
    }

    public function reviewMetrics(Collection $cases, ?Collection $reviewQueue = null): array
    {
        $reviewQueue = $reviewQueue ?? $this->buildUploadReviewQueue($cases);
        $history = $this->reviewHistory($cases);

        $confirmed = $history->where('action', 'confirm_upload')->values();
        $rejected = $history->where('action', 'reject_upload')->values();

        $rejectReasonBreakdown = $rejected
            ->countBy(fn (array $entry) => (string) ($entry['review_reason_code'] ?? 'other'))
            ->sortDesc()
            ->map(fn (int $count, string $reason) => [
                'reason_code' => $reason,
                'label' => $this->rejectReasonLabel($reason),
                'count' => $count,
            ])
            ->values()
            ->take(6);

        $repeatedRejectionClusters = $rejected
            ->groupBy(function (array $entry) {
                $label = mb_strtolower((string) ($entry['checklist_item_label'] ?? 'Unknown input'));
                $reason = (string) ($entry['review_reason_code'] ?? 'other');

                return $label . '|' . $reason;
            })
            ->map(function (Collection $entries, string $key) {
                [$label, $reason] = array_pad(explode('|', $key, 2), 2, 'other');
                $latest = $entries
                    ->pluck('at')
                    ->filter()
                    ->sortDesc()
                    ->first();

                return [
                    'input_label' => ucwords($label),
                    'reason_code' => $reason,
                    'reason_label' => $this->rejectReasonLabel($reason),
                    'count' => $entries->count(),
                    'latest_at' => $latest,
                ];
            })
            ->filter(fn (array $cluster) => $cluster['count'] >= 2)
            ->sortByDesc('count')
            ->values()
            ->take(5);

        $oldestPending = $reviewQueue
            ->map(function (array $row) {
                return array_merge($row, [
                    'pending_age_days' => $row['pending_age_days'] ?? $this->pendingAgeDays($row['document_uploaded_at'] ?? null),
                ]);
            })
            ->sortByDesc('pending_age_days')
            ->values()
            ->take(5);

        return [
            'pending_count' => $reviewQueue->count(),
            'confirmed_count' => $confirmed->count(),
            'rejected_count' => $rejected->count(),
            'confirm_rate' => ($confirmed->count() + $rejected->count()) > 0
                ? (int) round(($confirmed->count() / max(1, $confirmed->count() + $rejected->count())) * 100)
                : null,
            'reject_rate' => ($confirmed->count() + $rejected->count()) > 0
                ? (int) round(($rejected->count() / max(1, $confirmed->count() + $rejected->count())) * 100)
                : null,
            'pending_over_3_days' => $reviewQueue->filter(fn (array $row) => ($row['pending_age_days'] ?? 0) >= 3)->count(),
            'pending_over_7_days' => $reviewQueue->filter(fn (array $row) => ($row['pending_age_days'] ?? 0) >= 7)->count(),
            'oldest_pending_days' => $oldestPending->pluck('pending_age_days')->filter()->max(),
            'reject_reason_breakdown' => $rejectReasonBreakdown->all(),
            'repeated_rejection_clusters' => $repeatedRejectionClusters->all(),
            'oldest_pending' => $oldestPending->all(),
        ];
    }

    public function statusPriority(string $status): int
    {
        return match ($status) {
            'blocked' => 1,
            'waiting_for_docs' => 2,
            'review' => 3,
            'ready_to_close' => 4,
            'in_progress' => 5,
            'not_started' => 6,
            'closed' => 7,
            default => 8,
        };
    }

    private function determineStatus(
        TaxCase $case,
        ?string $normalizedStage,
        bool $hasBlockers,
        int $missingItemsCount,
        int $incompleteRequiredCount,
        int $extractionIssueCount,
        int $documentCount
    ): string {
        if ($case->completed_at || $case->status === 'completed') {
            return 'closed';
        }

        if ($normalizedStage && in_array($normalizedStage, self::STATUSES, true)) {
            return $normalizedStage;
        }

        if (!empty($case->metadata['bookkeeping']['blocked'] ?? false) || $extractionIssueCount > 0) {
            return 'blocked';
        }

        if ($missingItemsCount > 0 || $incompleteRequiredCount > 0) {
            return 'waiting_for_docs';
        }

        if (in_array($case->status, ['quality_check', 'in_review', 'client_review'], true)) {
            return 'review';
        }

        if (($case->metadata['bookkeeping']['ready_to_close'] ?? false) === true || in_array($case->status, ['approved', 'filed'], true)) {
            return 'ready_to_close';
        }

        if ($hasBlockers) {
            return 'blocked';
        }

        if ($documentCount > 0 || !is_null($case->assigned_preparer_id) || !is_null($case->assigned_reviewer_id)) {
            return 'in_progress';
        }

        return 'not_started';
    }

    private function resolveDueDate(array $bookkeepingMeta, mixed $taskDueDate, mixed $fallback): ?Carbon
    {
        $candidate = $bookkeepingMeta['due_date']
            ?? $bookkeepingMeta['close_due_date']
            ?? $bookkeepingMeta['monthly_close_due_at']
            ?? $bookkeepingMeta['next_due_at']
            ?? $taskDueDate
            ?? $fallback;

        if ($candidate instanceof Carbon) {
            return $candidate->copy()->startOfDay();
        }

        if (is_string($candidate) && trim($candidate) !== '') {
            try {
                return Carbon::parse($candidate)->startOfDay();
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    private function resolveServicePeriod(array $bookkeepingMeta, ?Carbon $dueDate, TaxCase $case): array
    {
        $label = $bookkeepingMeta['service_period_label'] ?? $bookkeepingMeta['period_label'] ?? null;
        $month = $bookkeepingMeta['service_month'] ?? $bookkeepingMeta['month'] ?? null;
        $year = $bookkeepingMeta['service_year'] ?? $bookkeepingMeta['year'] ?? null;
        $periodStart = $this->normalizeDateString($bookkeepingMeta['service_period_start'] ?? $bookkeepingMeta['period_start'] ?? null);
        $periodEnd = $this->normalizeDateString($bookkeepingMeta['service_period_end'] ?? $bookkeepingMeta['period_end'] ?? null);

        if (is_string($label) && trim($label) !== '') {
            return [
                'label' => trim($label),
                'key' => strtolower(str_replace(' ', '-', trim($label))),
                'start' => $periodStart,
                'end' => $periodEnd,
            ];
        }

        if (is_numeric($month) && is_numeric($year)) {
            $date = Carbon::createFromDate((int) $year, (int) $month, 1);
            return [
                'label' => $date->format('F Y'),
                'key' => $date->format('Y-m'),
                'start' => $periodStart ?? $date->copy()->startOfMonth()->toDateString(),
                'end' => $periodEnd ?? $date->copy()->endOfMonth()->toDateString(),
            ];
        }

        $date = $dueDate?->copy()->subMonthNoOverflow()
            ?? ($case->updated_at ? Carbon::parse($case->updated_at)->startOfMonth() : now()->startOfMonth());

        return [
            'label' => $date->format('F Y'),
            'key' => $date->format('Y-m'),
            'start' => $periodStart ?? $date->copy()->startOfMonth()->toDateString(),
            'end' => $periodEnd ?? $date->copy()->endOfMonth()->toDateString(),
        ];
    }

    private function normalizeStage(?string $value): ?string
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        $normalized = str_replace([' ', '-'], '_', strtolower(trim($value)));

        return in_array($normalized, self::STATUSES, true) ? $normalized : null;
    }

    private function statusTone(string $status): string
    {
        return match ($status) {
            'ready_to_close', 'closed' => 'success',
            'review' => 'ai',
            'waiting_for_docs' => 'warning',
            'blocked' => 'danger',
            'in_progress' => 'info',
            default => 'neutral',
        };
    }

    private function evaluateCloseReadiness(
        TaxCase $case,
        string $status,
        ?int $ownerId,
        bool $ownerConfirmed,
        ?string $periodLabel,
        bool $explicitPeriodDefined,
        bool $explicitPeriodDatesDefined,
        bool $dueDefined,
        int $missingRequiredInputs,
        int $openRequests,
        int $pendingUploadReviews,
        int $rejectedUploads,
        ?string $normalizedStage
    ): array {
        if ($case->completed_at || $status === 'closed' || $normalizedStage === 'closed') {
            return [
                'state' => 'closed',
                'tone' => 'success',
                'summary' => 'Month already closed.',
                'reasons' => [],
                'signals' => [
                    'owner_assigned' => !is_null($ownerId),
                    'owner_confirmed' => $ownerConfirmed,
                    'period_defined' => $explicitPeriodDefined,
                    'period_dates_defined' => $explicitPeriodDatesDefined,
                    'due_defined' => $dueDefined,
                    'missing_required_inputs' => $missingRequiredInputs,
                    'open_requests' => $openRequests,
                    'pending_upload_reviews' => $pendingUploadReviews,
                    'rejected_uploads' => $rejectedUploads,
                ],
            ];
        }

        $ownerOrPeriodReasons = [];
        if (is_null($ownerId)) {
            $ownerOrPeriodReasons[] = 'No monthly owner assigned.';
        }
        if (!$ownerConfirmed) {
            $ownerOrPeriodReasons[] = 'Monthly owner has not been confirmed for the active period.';
        }
        if (!$explicitPeriodDefined) {
            $ownerOrPeriodReasons[] = 'Active bookkeeping period is not explicitly set.';
        }
        if (!$explicitPeriodDatesDefined) {
            $ownerOrPeriodReasons[] = 'Period start/end dates are not fully defined.';
        }
        if (!$dueDefined) {
            $ownerOrPeriodReasons[] = 'Monthly close due date is not defined.';
        }
        if ($ownerOrPeriodReasons !== []) {
            return [
                'state' => 'blocked_owner_or_period',
                'tone' => 'warning',
                'summary' => 'Owner, period, or due-date discipline is incomplete.',
                'reasons' => $ownerOrPeriodReasons,
                'signals' => [
                    'owner_assigned' => !is_null($ownerId),
                    'owner_confirmed' => $ownerConfirmed,
                    'period_defined' => $explicitPeriodDefined,
                    'period_dates_defined' => $explicitPeriodDatesDefined,
                    'due_defined' => $dueDefined,
                    'missing_required_inputs' => $missingRequiredInputs,
                    'open_requests' => $openRequests,
                    'pending_upload_reviews' => $pendingUploadReviews,
                    'rejected_uploads' => $rejectedUploads,
                ],
            ];
        }

        if ($pendingUploadReviews > 0 || $rejectedUploads > 0) {
            $reasons = [];
            if ($pendingUploadReviews > 0) {
                $reasons[] = $pendingUploadReviews . ' upload(s) are still awaiting review.';
            }
            if ($rejectedUploads > 0) {
                $reasons[] = $rejectedUploads . ' rejected upload(s) still need resolution.';
            }

            return [
                'state' => 'blocked_pending_review',
                'tone' => 'danger',
                'summary' => 'Upload review outcomes are still unresolved.',
                'reasons' => $reasons,
                'signals' => [
                    'owner_assigned' => !is_null($ownerId),
                    'owner_confirmed' => $ownerConfirmed,
                    'period_defined' => $explicitPeriodDefined,
                    'period_dates_defined' => $explicitPeriodDatesDefined,
                    'due_defined' => $dueDefined,
                    'missing_required_inputs' => $missingRequiredInputs,
                    'open_requests' => $openRequests,
                    'pending_upload_reviews' => $pendingUploadReviews,
                    'rejected_uploads' => $rejectedUploads,
                ],
            ];
        }

        if ($missingRequiredInputs > 0 || $openRequests > 0) {
            $reasons = [];
            if ($missingRequiredInputs > 0) {
                $reasons[] = $missingRequiredInputs . ' required monthly input(s) are still missing.';
            }
            if ($openRequests > 0) {
                $reasons[] = $openRequests . ' request/chase item(s) remain open.';
            }

            return [
                'state' => 'blocked_missing_inputs',
                'tone' => 'danger',
                'summary' => 'Required monthly inputs are not fully cleared.',
                'reasons' => $reasons,
                'signals' => [
                    'owner_assigned' => !is_null($ownerId),
                    'owner_confirmed' => $ownerConfirmed,
                    'period_defined' => $explicitPeriodDefined,
                    'period_dates_defined' => $explicitPeriodDatesDefined,
                    'due_defined' => $dueDefined,
                    'missing_required_inputs' => $missingRequiredInputs,
                    'open_requests' => $openRequests,
                    'pending_upload_reviews' => $pendingUploadReviews,
                    'rejected_uploads' => $rejectedUploads,
                ],
            ];
        }

        if (in_array($status, ['review', 'ready_to_close'], true)) {
            return [
                'state' => 'ready_to_close',
                'tone' => 'success',
                'summary' => 'Operational close gates look clear for this month.',
                'reasons' => [],
                'signals' => [
                    'owner_assigned' => !is_null($ownerId),
                    'owner_confirmed' => $ownerConfirmed,
                    'period_defined' => $explicitPeriodDefined,
                    'period_dates_defined' => $explicitPeriodDatesDefined,
                    'due_defined' => $dueDefined,
                    'missing_required_inputs' => $missingRequiredInputs,
                    'open_requests' => $openRequests,
                    'pending_upload_reviews' => $pendingUploadReviews,
                    'rejected_uploads' => $rejectedUploads,
                ],
            ];
        }

        return [
            'state' => 'nearly_ready',
            'tone' => 'info',
            'summary' => 'Operational gates are clear, but the month has not moved into final close stage yet.',
            'reasons' => [
                'Inputs and upload review are clear.',
                'Move bookkeeping work into final review/close when appropriate.',
            ],
            'signals' => [
                'owner_assigned' => !is_null($ownerId),
                'owner_confirmed' => $ownerConfirmed,
                'period_defined' => $explicitPeriodDefined,
                'period_dates_defined' => $explicitPeriodDatesDefined,
                'due_defined' => $dueDefined,
                'missing_required_inputs' => $missingRequiredInputs,
                'open_requests' => $openRequests,
                'pending_upload_reviews' => $pendingUploadReviews,
                'rejected_uploads' => $rejectedUploads,
            ],
        ];
    }

    private function latestActivity(Collection $history): ?array
    {
        $entry = $history->first();

        if (!is_array($entry)) {
            return null;
        }

        return [
            'action' => $entry['action'] ?? null,
            'label' => $this->actionLabel($entry['action'] ?? null),
            'at' => $entry['at'] ?? null,
            'by_name' => $entry['by_name'] ?? 'Staff',
            'note' => $entry['note'] ?? null,
            'period_label' => $entry['period_label'] ?? null,
        ];
    }

    private function latestCloseActivity(Collection $history): ?array
    {
        $entry = $history->first(fn ($row) => in_array($row['action'] ?? null, ['mark_ready_to_close', 'close_month'], true));

        if (!is_array($entry)) {
            return null;
        }

        return [
            'action' => $entry['action'] ?? null,
            'label' => $this->actionLabel($entry['action'] ?? null),
            'at' => $entry['at'] ?? null,
            'by_name' => $entry['by_name'] ?? 'Staff',
            'note' => $entry['note'] ?? null,
            'period_label' => $entry['period_label'] ?? null,
        ];
    }

    private function actionLabel(?string $action): ?string
    {
        if (!is_string($action) || trim($action) === '') {
            return null;
        }

        return match ($action) {
            'start_work' => 'Started work',
            'request_docs' => 'Requested docs',
            'send_for_review' => 'Sent for review',
            'mark_ready_to_close' => 'Marked ready to close',
            'close_month' => 'Closed month',
            'update_period' => 'Updated period',
            'update_due_date' => 'Updated due date',
            'confirm_owner' => 'Confirmed monthly owner',
            'sync_monthly_checklist' => 'Synced monthly checklist',
            'mark_input_received' => 'Marked input received',
            'mark_input_pending' => 'Marked input pending',
            'request_input' => 'Requested input',
            'remind_input' => 'Logged reminder',
            'resolve_request' => 'Resolved request',
            'portal_upload_linked' => 'Portal upload linked',
            'confirm_upload' => 'Confirmed upload',
            'reject_upload' => 'Rejected upload',
            default => str_replace('_', ' ', $action),
        };
    }

    private function reviewHistory(Collection $cases): Collection
    {
        return $cases->flatMap(function (TaxCase $case) {
            $meta = is_array($case->metadata ?? null) ? $case->metadata : [];
            $bookkeeping = is_array($meta['bookkeeping'] ?? null) ? $meta['bookkeeping'] : [];
            $history = is_array($bookkeeping['history'] ?? null) ? $bookkeeping['history'] : [];

            return collect($history)
                ->filter(fn ($entry) => is_array($entry) && in_array($entry['action'] ?? null, ['confirm_upload', 'reject_upload'], true))
                ->map(function (array $entry) use ($case) {
                    return array_merge($entry, [
                        'case_id' => $case->id,
                        'case_number' => $case->case_number,
                    ]);
                });
        })->values();
    }

    private function rejectReasonLabel(?string $reason): string
    {
        return match ($reason) {
            'wrong_period' => 'Wrong period',
            'wrong_document_type' => 'Wrong document type',
            'incomplete_file' => 'Incomplete file',
            'unreadable' => 'Unreadable',
            'duplicate_upload' => 'Duplicate upload',
            'missing_pages' => 'Missing pages',
            'other', null, '' => 'Other',
            default => str_replace('_', ' ', (string) $reason),
        };
    }

    private function hasExplicitPeriodLabel(array $bookkeepingMeta): bool
    {
        $label = $bookkeepingMeta['service_period_label'] ?? $bookkeepingMeta['period_label'] ?? null;

        return is_string($label) && trim($label) !== '';
    }

    private function hasExplicitPeriodDates(array $bookkeepingMeta): bool
    {
        return !is_null($this->normalizeDateString($bookkeepingMeta['service_period_start'] ?? $bookkeepingMeta['period_start'] ?? null))
            && !is_null($this->normalizeDateString($bookkeepingMeta['service_period_end'] ?? $bookkeepingMeta['period_end'] ?? null));
    }

    private function pendingAgeDays(mixed $uploadedAt): int
    {
        if (!is_string($uploadedAt) || trim($uploadedAt) === '') {
            return 0;
        }

        try {
            return max(0, Carbon::parse($uploadedAt)->startOfDay()->diffInDays(now()->startOfDay()));
        } catch (\Throwable) {
            return 0;
        }
    }

    private function isOwnerConfirmed(array $ownerConfirmation, ?int $ownerId, ?string $periodLabel): bool
    {
        if (!$ownerId || !is_string($periodLabel) || trim($periodLabel) === '') {
            return false;
        }

        return (int) ($ownerConfirmation['owner_user_id'] ?? 0) === $ownerId
            && (string) ($ownerConfirmation['period_label'] ?? '') === $periodLabel
            && !empty($ownerConfirmation['confirmed_at']);
    }

    private function normalizeDateString(mixed $value): ?string
    {
        if ($value instanceof Carbon) {
            return $value->toDateString();
        }

        if (is_string($value) && trim($value) !== '') {
            try {
                return Carbon::parse($value)->toDateString();
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }
}
