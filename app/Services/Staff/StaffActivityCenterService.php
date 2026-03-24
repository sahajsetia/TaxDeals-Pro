<?php

namespace App\Services\Staff;

use App\Models\Communication;
use App\Models\Document;
use App\Models\Lead;
use App\Models\PlatformEvent;
use App\Models\TaxCase;
use App\Models\User;
use App\Services\Bookkeeping\BookkeepingCommandCenterService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class StaffActivityCenterService
{
    public function __construct(
        private readonly BookkeepingCommandCenterService $bookkeeping,
    ) {
    }

    public function summarize(User $user): array
    {
        $leadAttention = $this->leadFirstTouchAttention();
        $followUpAttention = $this->followUpAttention();
        $reviewAttention = $this->uploadReviewAttention($user);
        $bookkeepingAttention = $this->bookkeepingAttention();
        $staffReplyAttention = $this->communicationAttention('staff');
        $clientReplyAttention = $this->communicationAttention('client');

        $summary = $this->orderedSummary($user, [
            $this->summaryItem('leads', 'Leads awaiting first touch', $leadAttention['count'], 'warning', route('staff.leads.index')),
            $this->summaryItem('follow_ups', 'Follow-ups due', $followUpAttention['count'], 'info', route('staff.leads.index')),
            $this->summaryItem('reviews', 'Uploads awaiting review', $reviewAttention['count'], 'review', $this->reviewActionHref($user)),
            $this->summaryItem('bookkeeping', 'Bookkeeping items needing attention', $bookkeepingAttention['count'], 'danger', route('staff.bookkeeping.index')),
            $this->summaryItem('responses', 'Awaiting staff reply', $staffReplyAttention['count'], 'success', route('staff.communications.index')),
            $this->summaryItem('client_responses', 'Awaiting client reply', $clientReplyAttention['count'], 'neutral', route('staff.communications.index')),
        ]);

        $sections = $this->orderedSections($user, [
            $leadAttention,
            $followUpAttention,
            $reviewAttention,
            $bookkeepingAttention,
            $staffReplyAttention,
            $clientReplyAttention,
        ]);

        return [
            'focus_label' => $this->focusLabel($user),
            'generated_at' => now()->toIso8601String(),
            'attention_total' => collect($summary)->sum('count'),
            'summary' => $summary,
            'sections' => $sections,
            'feed' => $this->recentActivityFeed(),
        ];
    }

    private function leadFirstTouchAttention(): array
    {
        $events = PlatformEvent::query()
            ->forEventTypes(['lead.created', 'lead.first_touch_logged', 'lead.converted'])
            ->where('module', 'lead_conversion')
            ->orderBy('event_at')
            ->get();

        if ($events->isEmpty()) {
            return $this->section('leads', 'Leads Awaiting First Touch', 'warning', route('staff.leads.index'), 'Open Leads', []);
        }

        $open = $events
            ->groupBy('entity_id')
            ->map(function (Collection $leadEvents, $leadId) {
                $created = $leadEvents->firstWhere('event_type', 'lead.created');
                if (! $created) {
                    return null;
                }

                $createdAt = Carbon::parse($created->event_at);
                $touched = $leadEvents
                    ->where('event_type', 'lead.first_touch_logged')
                    ->first(fn (PlatformEvent $event) => Carbon::parse($event->event_at)->greaterThanOrEqualTo($createdAt));
                $converted = $leadEvents
                    ->where('event_type', 'lead.converted')
                    ->first(fn (PlatformEvent $event) => Carbon::parse($event->event_at)->greaterThanOrEqualTo($createdAt));

                if ($touched || $converted) {
                    return null;
                }

                return [
                    'lead_id' => (int) $leadId,
                    'opened_at' => $createdAt,
                ];
            })
            ->filter()
            ->sortByDesc('opened_at')
            ->values();

        $leads = Lead::query()
            ->with(['assignee', 'serviceType'])
            ->whereIn('id', $open->pluck('lead_id'))
            ->get()
            ->keyBy('id');

        $rows = $open
            ->map(function (array $row) use ($leads) {
                $lead = $leads->get($row['lead_id']);
                $ageHours = round($row['opened_at']->floatDiffInHours(now()), 2);

                return [
                    'key' => 'lead:' . $row['lead_id'],
                    'title' => $lead?->full_name ?: 'Lead #' . $row['lead_id'],
                    'detail' => collect([
                        $lead?->serviceType?->name,
                        $lead?->email,
                        $lead?->assignee?->name ? 'Owner: ' . $lead->assignee->name : 'Unassigned owner',
                    ])->filter()->implode(' • '),
                    'age_label' => $this->ageLabel($ageHours),
                    'href' => $lead ? route('staff.leads.show', $lead) : route('staff.leads.index'),
                    'tone' => $this->ageTone($ageHours, 4, 24),
                ];
            })
            ->sortByDesc(fn (array $row) => $this->ageValue($row['age_label']))
            ->take(6)
            ->values()
            ->all();

        return $this->section('leads', 'Leads Awaiting First Touch', 'warning', route('staff.leads.index'), 'Open Leads', $rows, $open->count());
    }

    private function uploadReviewAttention(User $user): array
    {
        $events = PlatformEvent::query()
            ->forEventTypes(['document.uploaded', 'document.review_confirmed', 'document.review_rejected'])
            ->whereIn('module', ['documents', 'document_intelligence', 'bookkeeping'])
            ->orderBy('event_at')
            ->get();

        if ($events->isEmpty()) {
            return $this->section('reviews', 'Uploads Awaiting Review', 'review', $this->reviewActionHref($user), 'Open Review Queue', []);
        }

        $open = $events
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
                    'uploaded_at' => $uploadedAt,
                ];
            })
            ->filter()
            ->values();

        $documents = Document::query()
            ->with(['taxCase.client', 'taxCase.serviceType'])
            ->whereIn('id', $open->pluck('document_id'))
            ->get()
            ->keyBy('id');

        $rows = $open
            ->map(function (array $row) use ($documents) {
                $document = $documents->get($row['document_id']);
                $ageHours = round($row['uploaded_at']->floatDiffInHours(now()), 2);
                $case = $document?->taxCase;

                return [
                    'key' => 'document:' . $row['document_id'],
                    'title' => $document?->original_filename ?: 'Document #' . $row['document_id'],
                    'detail' => collect([
                        $case?->case_number ? 'Case ' . $case->case_number : null,
                        $case?->client?->name,
                        $case?->serviceType?->name,
                    ])->filter()->implode(' • '),
                    'age_label' => $this->ageLabel($ageHours),
                    'href' => $case ? route('staff.cases.show', $case) . '#documents' : route('staff.cases.index'),
                    'tone' => $this->ageTone($ageHours, 24, 72),
                ];
            })
            ->sortByDesc(fn (array $row) => $this->ageValue($row['age_label']))
            ->take(6)
            ->values()
            ->all();

        return $this->section('reviews', 'Uploads Awaiting Review', 'review', $this->reviewActionHref($user), 'Open Review Queue', $rows, $open->count());
    }

    private function followUpAttention(): array
    {
        $now = now();

        $rows = Lead::query()
            ->with(['assignee', 'serviceType'])
            ->whereNull('converted_to_client_id')
            ->latest('updated_at')
            ->get()
            ->filter(function (Lead $lead) use ($now) {
                $followUp = data_get($lead->metadata, 'conversion_execution.follow_up', []);
                $dueAt = data_get($followUp, 'due_at');
                $state = data_get($followUp, 'state');

                if (! $dueAt || $state === 'cleared') {
                    return false;
                }

                return Carbon::parse($dueAt)->lessThanOrEqualTo($now->copy()->addHours(24));
            })
            ->map(function (Lead $lead) use ($now) {
                $dueAt = Carbon::parse((string) data_get($lead->metadata, 'conversion_execution.follow_up.due_at'));
                [$label, $tone] = $this->dueLabelAndTone($dueAt, $now);

                return [
                    'key' => 'follow-up:' . $lead->id,
                    'title' => $lead->full_name ?: 'Lead #' . $lead->id,
                    'detail' => collect([
                        $lead->serviceType?->name,
                        $lead->email,
                        $lead->assignee?->name ? 'Owner: ' . $lead->assignee->name : 'Unassigned owner',
                    ])->filter()->implode(' • '),
                    'age_label' => $label,
                    'href' => route('staff.leads.show', $lead),
                    'tone' => $tone,
                    'sort_value' => $dueAt->getTimestamp(),
                ];
            })
            ->sortBy('sort_value')
            ->values();

        $visibleRows = $rows
            ->take(6)
            ->values();

        return $this->section(
            'follow_ups',
            'Follow-Ups Due',
            'info',
            route('staff.leads.index'),
            'Open Leads',
            $visibleRows->map(fn (array $row) => collect($row)->except('sort_value')->all())->all(),
            $rows->count()
        );
    }

    private function bookkeepingAttention(): array
    {
        $cases = TaxCase::query()
            ->with(['serviceType', 'client', 'assignedPreparer', 'assignedReviewer', 'checklists.items', 'missingItems', 'documents', 'tasks'])
            ->whereHas('serviceType', fn ($query) => $query->where('slug', 'bookkeeping'))
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->latest('updated_at')
            ->get();

        if ($cases->isEmpty()) {
            return $this->section('bookkeeping', 'Bookkeeping Attention', 'danger', route('staff.bookkeeping.index'), 'Open Bookkeeping', []);
        }

        $rows = $cases
            ->map(fn (TaxCase $case) => ['case' => $case, 'workbench' => $this->bookkeeping->evaluate($case)])
            ->filter(function (array $row) {
                $workbench = $row['workbench'];

                return ($workbench['overdue'] ?? false)
                    || (($workbench['request_loop']['requested_count'] ?? 0) > 0)
                    || (($workbench['request_loop']['pending_review_count'] ?? 0) > 0)
                    || in_array($workbench['close_readiness']['state'] ?? null, ['blocked_missing_inputs', 'blocked_pending_review', 'blocked_owner_or_period'], true);
            })
            ->sortByDesc(function (array $row) {
                $workbench = $row['workbench'];

                return (($workbench['overdue'] ?? false) ? 100000 : 0)
                    + (($workbench['request_loop']['pending_review_count'] ?? 0) * 1000)
                    + (($workbench['request_loop']['requested_count'] ?? 0) * 100)
                    + (($workbench['blocker_count'] ?? 0) * 10);
            })
            ->values();

        $items = $rows
            ->take(6)
            ->map(function (array $row) {
                /** @var TaxCase $case */
                $case = $row['case'];
                $workbench = $row['workbench'];
                $closeState = data_get($workbench, 'close_readiness.summary');

                return [
                    'key' => 'bookkeeping:' . $case->id,
                    'title' => $case->case_number . ' • ' . ($case->client?->name ?? 'Unassigned Client'),
                    'detail' => collect([
                        data_get($workbench, 'service_period.label'),
                        $closeState,
                        (($workbench['request_loop']['requested_count'] ?? 0) > 0) ? (($workbench['request_loop']['requested_count'] ?? 0) . ' open requests') : null,
                        (($workbench['request_loop']['pending_review_count'] ?? 0) > 0) ? (($workbench['request_loop']['pending_review_count'] ?? 0) . ' pending upload reviews') : null,
                    ])->filter()->implode(' • '),
                    'age_label' => $workbench['due_label'] ? ('Due ' . $workbench['due_label']) : ($workbench['updated_label'] ?? 'Recently updated'),
                    'href' => route('staff.cases.show', $case),
                    'tone' => ($workbench['overdue'] ?? false)
                        ? 'danger'
                        : (str_starts_with((string) data_get($workbench, 'close_readiness.state'), 'blocked_') ? 'warning' : 'review'),
                ];
            })
            ->all();

        return $this->section('bookkeeping', 'Bookkeeping Attention', 'danger', route('staff.bookkeeping.index'), 'Open Bookkeeping', $items, $rows->count());
    }

    private function communicationAttention(string $side): array
    {
        $events = PlatformEvent::query()
            ->forEventTypes(['communication.sent', 'communication.replied'])
            ->where('module', 'communications')
            ->orderBy('event_at')
            ->get();

        if ($events->isEmpty()) {
            return $this->section(
                $side === 'staff' ? 'responses' : 'client_responses',
                $side === 'staff' ? 'Awaiting Staff Reply' : 'Awaiting Client Reply',
                $side === 'staff' ? 'success' : 'neutral',
                route('staff.communications.index'),
                'Open Communications',
                []
            );
        }

        $open = $events
            ->groupBy(function (PlatformEvent $event) {
                $caseId = data_get($event->metadata, 'case_id');
                $leadId = data_get($event->metadata, 'lead_id');

                return $caseId ? 'case:' . $caseId : ($leadId ? 'lead:' . $leadId : 'event:' . $event->id);
            })
            ->map(function (Collection $threadEvents) use ($side) {
                $ordered = $threadEvents->sortBy('event_at')->values();
                $pendingAt = null;
                $pendingEvent = null;

                foreach ($ordered as $event) {
                    if ($event->event_type === 'communication.replied' && $event->actor_type === 'client') {
                        $pendingAt = $side === 'staff' ? $event->event_at : null;
                        $pendingEvent = $side === 'staff' ? $event : null;
                    }

                    if ($event->event_type === 'communication.sent' && $event->actor_type === 'staff') {
                        $pendingAt = $side === 'client' ? $event->event_at : null;
                        $pendingEvent = $side === 'client' ? $event : null;

                        if ($side === 'staff') {
                            $pendingAt = null;
                            $pendingEvent = null;
                        }
                    }
                }

                if (! $pendingAt || ! $pendingEvent) {
                    return null;
                }

                return [
                    'communication_id' => (int) $pendingEvent->entity_id,
                    'opened_at' => Carbon::parse($pendingAt),
                    'case_id' => (int) data_get($pendingEvent->metadata, 'case_id'),
                    'lead_id' => (int) data_get($pendingEvent->metadata, 'lead_id'),
                ];
            })
            ->filter()
            ->values();

        $communications = Communication::query()
            ->with(['taxCase', 'lead', 'sender', 'recipient'])
            ->whereIn('id', $open->pluck('communication_id'))
            ->get()
            ->keyBy('id');

        $rows = $open
            ->map(function (array $row) use ($communications, $side) {
                $communication = $communications->get($row['communication_id']);
                $ageHours = round($row['opened_at']->floatDiffInHours(now()), 2);

                return [
                    'key' => 'communication:' . $row['communication_id'],
                    'title' => $communication?->subject ?: ($side === 'staff' ? 'Client reply needs attention' : 'Awaiting client reply'),
                    'detail' => collect([
                        $communication?->taxCase?->case_number,
                        $communication?->lead?->full_name,
                        $communication?->recipient?->name,
                    ])->filter()->implode(' • '),
                    'age_label' => $this->ageLabel($ageHours),
                    'href' => $communication
                        ? route('staff.communications.show', ['communication' => $communication->id])
                        : route('staff.communications.index'),
                    'tone' => $side === 'staff'
                        ? $this->ageTone($ageHours, 12, 24)
                        : $this->ageTone($ageHours, 24, 72),
                ];
            })
            ->sortByDesc(fn (array $row) => $this->ageValue($row['age_label']))
            ->take(6)
            ->values()
            ->all();

        return $this->section(
            $side === 'staff' ? 'responses' : 'client_responses',
            $side === 'staff' ? 'Awaiting Staff Reply' : 'Awaiting Client Reply',
            $side === 'staff' ? 'success' : 'neutral',
            route('staff.communications.index'),
            'Open Communications',
            $rows,
            $open->count()
        );
    }

    private function recentActivityFeed(): array
    {
        $events = PlatformEvent::query()
            ->forEventTypes([
                'lead.first_touch_logged',
                'lead.converted',
                'document.uploaded',
                'document.review_confirmed',
                'document.review_rejected',
                'bookkeeping.request_input',
                'bookkeeping.remind_input',
                'bookkeeping.upload_confirmed',
                'bookkeeping.upload_rejected',
                'bookkeeping.month_closed',
                'communication.replied',
                'communication.sent',
            ])
            ->latest('event_at')
            ->take(12)
            ->get();

        if ($events->isEmpty()) {
            return [];
        }

        $leadIds = $events->where('entity_type', 'lead')->pluck('entity_id')->filter()->unique();
        $caseIds = $events
            ->filter(fn (PlatformEvent $event) => in_array($event->entity_type, ['case'], true) || data_get($event->metadata, 'case_id'))
            ->map(fn (PlatformEvent $event) => (int) ($event->entity_type === 'case' ? $event->entity_id : data_get($event->metadata, 'case_id')))
            ->filter()
            ->unique();

        $leads = Lead::query()->whereIn('id', $leadIds)->get()->keyBy('id');
        $cases = TaxCase::query()->with('client')->whereIn('id', $caseIds)->get()->keyBy('id');

        return $events->map(function (PlatformEvent $event) use ($leads, $cases) {
            $lead = $event->entity_type === 'lead' ? $leads->get($event->entity_id) : null;
            $caseId = (int) ($event->entity_type === 'case' ? $event->entity_id : data_get($event->metadata, 'case_id'));
            $case = $caseId > 0 ? $cases->get($caseId) : null;

            return match ($event->event_type) {
                'lead.first_touch_logged' => $this->feedItem(
                    'Lead touched',
                    $lead?->full_name ?: 'Lead #' . $event->entity_id,
                    $case?->case_number ? 'Linked case ' . $case->case_number : 'First touch logged by staff',
                    route('staff.leads.show', $event->entity_id),
                    'warning',
                    $event
                ),
                'lead.converted' => $this->feedItem(
                    'Lead converted',
                    $lead?->full_name ?: 'Lead #' . $event->entity_id,
                    data_get($event->metadata, 'case_number') ? 'Created ' . data_get($event->metadata, 'case_number') : 'Converted into a case',
                    route('staff.leads.show', $event->entity_id),
                    'success',
                    $event
                ),
                'document.uploaded' => $this->feedItem(
                    'Document uploaded',
                    data_get($event->metadata, 'filename', 'New document'),
                    $case?->case_number ? 'Case ' . $case->case_number : 'Awaiting review context',
                    $case ? route('staff.cases.show', $case) . '#documents' : route('staff.cases.index'),
                    'info',
                    $event
                ),
                'document.review_confirmed' => $this->feedItem(
                    'Document confirmed',
                    data_get($event->metadata, 'checklist_item_label', 'Checklist item'),
                    $case?->case_number ? 'Case ' . $case->case_number : 'Document review confirmed',
                    $case ? route('staff.cases.show', $case) . '#documents' : route('staff.cases.index'),
                    'success',
                    $event
                ),
                'document.review_rejected' => $this->feedItem(
                    'Document rejected',
                    data_get($event->metadata, 'reason_code')
                        ? str((string) data_get($event->metadata, 'reason_code'))->replace('_', ' ')->headline()->value()
                        : 'Review rejected',
                    $case?->case_number ? 'Case ' . $case->case_number : 'Document review rejected',
                    $case ? route('staff.cases.show', $case) . '#documents' : route('staff.cases.index'),
                    'danger',
                    $event
                ),
                'bookkeeping.request_input' => $this->feedItem(
                    'Bookkeeping request',
                    $case?->case_number ?: 'Bookkeeping case',
                    collect([
                        data_get($event->metadata, 'period_label'),
                        data_get($event->metadata, 'checklist_item_label'),
                    ])->filter()->implode(' • '),
                    $case ? route('staff.cases.show', $case) : route('staff.bookkeeping.index'),
                    'warning',
                    $event
                ),
                'bookkeeping.remind_input' => $this->feedItem(
                    'Bookkeeping reminder',
                    $case?->case_number ?: 'Bookkeeping case',
                    collect([
                        data_get($event->metadata, 'period_label'),
                        data_get($event->metadata, 'checklist_item_label'),
                    ])->filter()->implode(' • '),
                    $case ? route('staff.cases.show', $case) : route('staff.bookkeeping.index'),
                    'warning',
                    $event
                ),
                'bookkeeping.upload_confirmed' => $this->feedItem(
                    'Bookkeeping upload confirmed',
                    $case?->case_number ?: 'Bookkeeping case',
                    collect([
                        data_get($event->metadata, 'period_label'),
                        data_get($event->metadata, 'checklist_item_label'),
                    ])->filter()->implode(' • '),
                    $case ? route('staff.cases.show', $case) : route('staff.bookkeeping.index'),
                    'success',
                    $event
                ),
                'bookkeeping.upload_rejected' => $this->feedItem(
                    'Bookkeeping upload rejected',
                    $case?->case_number ?: 'Bookkeeping case',
                    collect([
                        data_get($event->metadata, 'period_label'),
                        data_get($event->metadata, 'review_reason_code')
                            ? str((string) data_get($event->metadata, 'review_reason_code'))->replace('_', ' ')->headline()->value()
                            : null,
                    ])->filter()->implode(' • '),
                    $case ? route('staff.cases.show', $case) : route('staff.bookkeeping.index'),
                    'danger',
                    $event
                ),
                'bookkeeping.month_closed' => $this->feedItem(
                    'Month closed',
                    $case?->case_number ?: 'Bookkeeping case',
                    data_get($event->metadata, 'period_label', 'Monthly close logged'),
                    $case ? route('staff.cases.show', $case) : route('staff.bookkeeping.index'),
                    'review',
                    $event
                ),
                'communication.replied' => $this->feedItem(
                    'Client replied',
                    $case?->case_number ?: ($lead?->full_name ?: 'Communication thread'),
                    data_get($event->metadata, 'channel')
                        ? str((string) data_get($event->metadata, 'channel'))->headline()->value() . ' reply received'
                        : 'Inbound communication received',
                    route('staff.communications.show', ['communication' => $event->entity_id]),
                    'success',
                    $event
                ),
                'communication.sent' => $this->feedItem(
                    'Staff sent message',
                    $case?->case_number ?: ($lead?->full_name ?: 'Communication thread'),
                    data_get($event->metadata, 'channel')
                        ? str((string) data_get($event->metadata, 'channel'))->headline()->value() . ' outbound message'
                        : 'Outbound communication sent',
                    route('staff.communications.show', ['communication' => $event->entity_id]),
                    'info',
                    $event
                ),
                default => $this->feedItem(
                    'Activity',
                    'Operational activity',
                    'Recent platform event',
                    route('staff.dashboard'),
                    'neutral',
                    $event
                ),
            };
        })->all();
    }

    private function orderedSummary(User $user, array $summary): array
    {
        $priority = $this->priorityMap($user);

        return collect($summary)
            ->sortBy(fn (array $row) => $priority[$row['key']] ?? 99)
            ->values()
            ->all();
    }

    private function orderedSections(User $user, array $sections): array
    {
        $priority = $this->priorityMap($user);

        return collect($sections)
            ->filter(fn (array $section) => ($section['count'] ?? 0) > 0 || !empty($section['rows']))
            ->sortBy(fn (array $section) => $priority[$section['key']] ?? 99)
            ->values()
            ->all();
    }

    private function priorityMap(User $user): array
    {
        if ($user->hasAnyRole(['Admin', 'Reviewer'])) {
            return [
                'reviews' => 1,
                'responses' => 2,
                'bookkeeping' => 3,
                'follow_ups' => 4,
                'leads' => 5,
                'client_responses' => 6,
            ];
        }

        if ($user->hasRole('Preparer')) {
            return [
                'bookkeeping' => 1,
                'follow_ups' => 2,
                'leads' => 3,
                'responses' => 4,
                'reviews' => 5,
                'client_responses' => 6,
            ];
        }

        return [
            'leads' => 1,
            'follow_ups' => 2,
            'responses' => 3,
            'reviews' => 4,
            'bookkeeping' => 5,
            'client_responses' => 6,
        ];
    }

    private function focusLabel(User $user): string
    {
        if ($user->hasAnyRole(['Admin', 'Reviewer'])) {
            return 'Reviewer-focused attention mix';
        }

        if ($user->hasRole('Preparer')) {
            return 'Preparer-focused attention mix';
        }

        return 'General staff attention mix';
    }

    private function reviewActionHref(User $user): string
    {
        return $user->hasAnyRole(['Admin', 'Reviewer'])
            ? route('staff.reviews.index')
            : route('staff.cases.index');
    }

    private function summaryItem(string $key, string $label, int $count, string $tone, string $href): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'count' => $count,
            'tone' => $tone,
            'href' => $href,
        ];
    }

    private function section(
        string $key,
        string $label,
        string $tone,
        string $actionHref,
        string $actionLabel,
        array $rows,
        ?int $count = null,
    ): array {
        return [
            'key' => $key,
            'label' => $label,
            'tone' => $tone,
            'count' => $count ?? count($rows),
            'action_href' => $actionHref,
            'action_label' => $actionLabel,
            'rows' => $rows,
        ];
    }

    private function feedItem(
        string $label,
        string $title,
        ?string $detail,
        string $href,
        string $tone,
        PlatformEvent $event,
    ): array {
        return [
            'label' => $label,
            'title' => $title,
            'detail' => $detail,
            'href' => $href,
            'tone' => $tone,
            'at_human' => $event->event_at?->diffForHumans(),
            'at' => $event->event_at?->toIso8601String(),
        ];
    }

    private function ageTone(float $ageHours, int $healthyThreshold, int $watchThreshold): string
    {
        if ($ageHours < $healthyThreshold) {
            return 'success';
        }

        if ($ageHours < $watchThreshold) {
            return 'warning';
        }

        return 'danger';
    }

    private function ageLabel(float $ageHours): string
    {
        if ($ageHours < 24) {
            return round($ageHours, 1) . 'h open';
        }

        return round($ageHours / 24, 1) . 'd open';
    }

    private function ageValue(string $label): float
    {
        if (str_contains($label, 'd open')) {
            return (float) str_replace('d open', '', $label) * 24;
        }

        return (float) str_replace('h open', '', $label);
    }

    private function dueLabelAndTone(Carbon $dueAt, Carbon $now): array
    {
        if ($dueAt->lessThanOrEqualTo($now)) {
            $hoursOverdue = round($dueAt->floatDiffInHours($now), 1);

            if ($hoursOverdue >= 24) {
                return [round($hoursOverdue / 24, 1) . 'd overdue', 'danger'];
            }

            return [$hoursOverdue . 'h overdue', 'danger'];
        }

        $hoursUntil = round($now->floatDiffInHours($dueAt), 1);

        if ($hoursUntil >= 24) {
            return ['Due in ' . round($hoursUntil / 24, 1) . 'd', 'warning'];
        }

        return ['Due in ' . $hoursUntil . 'h', 'warning'];
    }
}
