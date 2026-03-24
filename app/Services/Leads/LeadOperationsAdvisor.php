<?php

namespace App\Services\Leads;

use App\Models\Lead;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class LeadOperationsAdvisor
{
    private const ACTIONABLE_STATUSES = ['new', 'contacted', 'qualified'];

    public function summarizeLead(Lead $lead): array
    {
        $now = now();
        $createdAt = $lead->created_at ?? $now;
        $ageMinutes = $createdAt->diffInMinutes($now);
        $ageHours = (int) floor($ageMinutes / 60);
        $execution = $this->normalizeExecution($lead);
        $uploadedDocuments = collect($lead->metadata['uploaded_documents'] ?? [])
            ->filter(fn ($doc) => is_array($doc))
            ->values();
        $firstTouchAt = $this->resolveFirstTouchAt($lead, $execution);
        $route = $this->inferRoute($lead);
        $firstTouch = $this->buildFirstTouchSignal($lead, $ageMinutes, $firstTouchAt, $execution);
        $messageResponse = $this->buildMessageResponseSignal($lead, $now);
        $documentResponse = $this->buildDocumentResponseSignal($lead, $uploadedDocuments, $now);
        $band = $this->buildConversionBand($lead, $ageMinutes, $firstTouch);
        $nextAction = $this->suggestNextAction($lead, $firstTouch, $messageResponse, $documentResponse, $uploadedDocuments->count());
        $ownerRole = $this->suggestOwnerRole($lead, $route, $uploadedDocuments->count());
        $handoff = $this->buildHandoffSignal($lead, $uploadedDocuments->count(), $execution);
        $followUp = $this->buildFollowUpSignal($execution, $now);
        $timeline = $this->buildTimeline($lead, $execution);
        $pendingActions = $this->buildPendingActions($lead, $execution, $band, $firstTouch, $followUp, $handoff);
        $conversionReadiness = $this->buildConversionReadiness($lead, $execution, $firstTouch, $followUp, $handoff, $documentResponse);

        return [
            'is_actionable' => $this->isActionable($lead),
            'age_minutes' => $ageMinutes,
            'age_hours' => $ageHours,
            'age_label' => $createdAt->diffForHumans($now, [
                'parts' => 2,
                'short' => true,
                'syntax' => CarbonInterface::DIFF_RELATIVE_TO_NOW,
            ]),
            'created_label' => $createdAt->format('M j, g:i A'),
            'band' => $band,
            'route' => $route,
            'suggested_owner_role' => $ownerRole,
            'next_action' => $nextAction,
            'first_touch' => $firstTouch,
            'message_response' => $messageResponse,
            'document_response' => $documentResponse,
            'uploaded_documents_count' => $uploadedDocuments->count(),
            'follow_up' => $followUp,
            'handoff' => $handoff,
            'execution' => $execution,
            'timeline' => $timeline,
            'last_activity' => $timeline[0] ?? null,
            'pending_actions' => $pendingActions,
            'conversion_readiness' => $conversionReadiness,
            'priority' => $this->priorityForLead($lead, $band, $firstTouch, $messageResponse, $handoff),
        ];
    }

    public function buildWorkbenchSummary(Collection $leads): array
    {
        $items = $leads->map(function (Lead $lead) {
            return [
                'lead' => $lead,
                'advisory' => $this->summarizeLead($lead),
            ];
        });

        $actionable = $items->filter(fn (array $item) => $item['advisory']['is_actionable']);
        $overloadedOwners = $actionable
            ->groupBy(fn (array $item) => $item['lead']->assignee?->name ?? 'Unassigned')
            ->map(function (Collection $bucket, string $owner) {
                $overdue = $bucket->filter(fn (array $item) => ($item['advisory']['band']['key'] ?? null) === 'overdue')->count();

                return [
                    'owner' => $owner,
                    'count' => $bucket->count(),
                    'overdue' => $overdue,
                    'is_overloaded' => $bucket->count() >= 4 || $overdue >= 2,
                ];
            })
            ->sortByDesc(function (array $bucket) {
                return ($bucket['is_overloaded'] ? 1000 : 0) + ($bucket['count'] * 10) + $bucket['overdue'];
            })
            ->values();

        $awaitingResponse = $actionable
            ->filter(fn (array $item) => in_array(($item['advisory']['message_response']['state'] ?? null), ['waiting_on_staff', 'at_risk', 'overdue'], true))
            ->count();
        $readyForConversion = $actionable
            ->filter(fn (array $item) => ($item['advisory']['handoff']['state'] ?? null) === 'ready_for_conversion_review')
            ->count();
        $handoffBlocked = $actionable
            ->filter(fn (array $item) => in_array(($item['advisory']['handoff']['state'] ?? null), ['owner_needed', 'awaiting_client_documents'], true))
            ->count();
        $firstTouchOverdue = $actionable
            ->filter(fn (array $item) => ($item['advisory']['first_touch']['state'] ?? null) === 'overdue')
            ->count();
        $pendingInbox = $actionable
            ->flatMap(function (array $item) {
                $lead = $item['lead'];
                $advisory = $item['advisory'];

                return collect($advisory['pending_actions'] ?? [])->map(function (array $action) use ($lead, $advisory) {
                    return [
                        'lead_id' => $lead->id,
                        'lead_name' => $lead->full_name,
                        'lead_email' => $lead->email,
                        'status' => $lead->status,
                        'owner_name' => $lead->assignee?->name,
                        'priority' => $advisory['priority'] ?? 6,
                        'age_minutes' => $advisory['age_minutes'] ?? 0,
                        'action_key' => $action['key'],
                        'action_label' => $action['label'],
                        'action_detail' => $action['detail'] ?? null,
                        'action_tone' => $action['tone'] ?? 'slate',
                    ];
                });
            })
            ->sortBy([
                ['priority', 'asc'],
                ['age_minutes', 'desc'],
                ['lead_id', 'asc'],
            ])
            ->values();

        return [
            'actionable_total' => $actionable->count(),
            'overdue_24h' => $actionable->filter(fn (array $item) => ($item['advisory']['band']['key'] ?? null) === 'overdue')->count(),
            'due_soon_24h' => $actionable->filter(fn (array $item) => ($item['advisory']['band']['key'] ?? null) === 'closing_window')->count(),
            'unassigned_actionable' => $actionable->filter(fn (array $item) => empty($item['lead']->assigned_to))->count(),
            'first_touch_overdue' => $firstTouchOverdue,
            'awaiting_staff_response' => $awaitingResponse,
            'ready_for_conversion' => $readyForConversion,
            'handoff_blocked' => $handoffBlocked,
            'overloaded_owners' => $overloadedOwners->filter(fn (array $bucket) => $bucket['is_overloaded'])->take(4)->values()->all(),
            'owner_buckets' => $overloadedOwners->take(5)->all(),
            'pending_inbox_summary' => [
                'total' => $pendingInbox->count(),
                'unassigned_owner' => $pendingInbox->where('action_key', 'unassigned_owner')->count(),
                'first_touch_missing' => $pendingInbox->where('action_key', 'first_touch_missing')->count(),
                'follow_up_due' => $pendingInbox->where('action_key', 'follow_up_due')->count(),
                'handoff_unacknowledged' => $pendingInbox->where('action_key', 'handoff_unacknowledged')->count(),
                'conversion_overdue' => $pendingInbox->where('action_key', 'conversion_overdue')->count(),
            ],
            'pending_inbox' => $pendingInbox->take(8)->all(),
        ];
    }

    private function buildPendingActions(
        Lead $lead,
        array $execution,
        array $band,
        array $firstTouch,
        array $followUp,
        array $handoff
    ): array {
        if (!$this->isActionable($lead)) {
            return [];
        }

        $actions = [];

        if (empty($lead->assigned_to)) {
            $actions[] = [
                'key' => 'unassigned_owner',
                'label' => 'Assign owner',
                'detail' => 'Lead has no current owner.',
                'tone' => 'amber',
            ];
        }

        if (empty($execution['first_touch']['logged_at'])) {
            $actions[] = [
                'key' => 'first_touch_missing',
                'label' => $firstTouch['state'] === 'overdue' ? 'First touch overdue' : 'First touch missing',
                'detail' => $firstTouch['detail'] ?? 'No explicit first-touch log exists yet.',
                'tone' => $firstTouch['state'] === 'overdue' ? 'red' : 'cyan',
            ];
        }

        if (($followUp['state'] ?? null) === 'due_now') {
            $actions[] = [
                'key' => 'follow_up_due',
                'label' => 'Follow-up due',
                'detail' => $followUp['detail'] ?? 'A logged follow-up deadline is due.',
                'tone' => 'amber',
            ];
        }

        if (!empty($execution['handoff']['sent_at']) && empty($execution['handoff']['acknowledged_at'])) {
            $actions[] = [
                'key' => 'handoff_unacknowledged',
                'label' => 'Handoff awaiting acknowledgment',
                'detail' => $handoff['detail'] ?? 'Handoff was sent but not yet acknowledged.',
                'tone' => 'blue',
            ];
        }

        if (($band['key'] ?? null) === 'overdue') {
            $actions[] = [
                'key' => 'conversion_overdue',
                'label' => '24h conversion overdue',
                'detail' => $band['detail'] ?? 'Lead is past the 24-hour conversion window.',
                'tone' => 'red',
            ];
        }

        return $actions;
    }

    private function buildConversionReadiness(
        Lead $lead,
        array $execution,
        array $firstTouch,
        array $followUp,
        array $handoff,
        array $documentResponse
    ): array {
        if ($lead->status === 'converted') {
            return [
                'state' => 'already_converted',
                'label' => 'Already converted',
                'tone' => 'slate',
                'summary' => 'This lead is already a case.',
                'reasons' => [],
                'checklist' => [
                    'owner_assigned' => !empty($lead->assigned_to),
                    'first_touch_logged' => !empty($execution['first_touch']['logged_at']),
                    'follow_up_clear' => ($followUp['state'] ?? null) !== 'due_now',
                    'handoff_ready' => true,
                    'documents_present' => ($documentResponse['state'] ?? null) === 'received',
                ],
            ];
        }

        $checklist = [
            'owner_assigned' => !empty($lead->assigned_to),
            'first_touch_logged' => !empty($execution['first_touch']['logged_at']),
            'follow_up_clear' => ($followUp['state'] ?? null) !== 'due_now',
            'handoff_ready' => empty($execution['handoff']['sent_at']) || !empty($execution['handoff']['acknowledged_at']),
            'documents_present' => $lead->status !== 'qualified' || ($documentResponse['state'] ?? null) === 'received',
        ];

        $reasons = [];

        if (!$checklist['owner_assigned']) {
            $reasons[] = 'Owner still needs to be assigned.';
        }

        if (!$checklist['first_touch_logged']) {
            $reasons[] = 'First touch has not been explicitly logged.';
        }

        if (!$checklist['follow_up_clear']) {
            $reasons[] = 'A logged follow-up is still due.';
        }

        if (!$checklist['handoff_ready']) {
            $reasons[] = 'Handoff was sent but not yet acknowledged.';
        }

        if ($lead->status === 'qualified' && !$checklist['documents_present']) {
            $reasons[] = 'Qualified lead still has no uploaded documents on file.';
        }

        if ($lead->status !== 'qualified') {
            $reasons[] = 'Lead is not yet marked qualified.';
        }

        if (!$this->isActionable($lead)) {
            return [
                'state' => 'not_in_conversion_lane',
                'label' => 'Not in conversion lane',
                'tone' => 'slate',
                'summary' => 'Lead is not currently in an actionable conversion status.',
                'reasons' => [],
                'checklist' => $checklist,
            ];
        }

        if (empty($reasons)) {
            return [
                'state' => 'ready_now',
                'label' => 'Ready to convert',
                'tone' => 'emerald',
                'summary' => 'Core operational gates are satisfied for conversion review now.',
                'reasons' => [],
                'checklist' => $checklist,
            ];
        }

        if (
            $checklist['owner_assigned']
            && $checklist['first_touch_logged']
            && $checklist['follow_up_clear']
            && $lead->status === 'qualified'
        ) {
            return [
                'state' => 'nearly_ready',
                'label' => 'Nearly ready',
                'tone' => 'amber',
                'summary' => 'Most operational gates are satisfied, but a small blocker remains.',
                'reasons' => $reasons,
                'checklist' => $checklist,
            ];
        }

        return [
            'state' => 'blocked',
            'label' => 'Not ready',
            'tone' => 'red',
            'summary' => 'Core conversion gates are still missing.',
            'reasons' => $reasons,
            'checklist' => $checklist,
        ];
    }

    private function isActionable(Lead $lead): bool
    {
        return in_array($lead->status, self::ACTIONABLE_STATUSES, true);
    }

    private function resolveFirstTouchAt(Lead $lead, array $execution): ?CarbonInterface
    {
        if (!empty($execution['first_touch']['logged_at'])) {
            return Carbon::parse($execution['first_touch']['logged_at']);
        }

        $firstOutbound = $lead->communications
            ->filter(fn ($comm) => $comm->direction === 'outbound')
            ->sortBy(fn ($comm) => $comm->sent_at ?? $comm->created_at)
            ->first();

        if ($firstOutbound) {
            return $firstOutbound->sent_at ?? $firstOutbound->created_at;
        }

        if (in_array($lead->status, ['contacted', 'qualified', 'converted', 'lost', 'unqualified'], true)) {
            return $lead->updated_at;
        }

        return null;
    }

    private function buildFirstTouchSignal(Lead $lead, int $ageMinutes, ?CarbonInterface $firstTouchAt, array $execution): array
    {
        if (!$this->isActionable($lead)) {
            return [
                'state' => 'not_applicable',
                'label' => 'No first-touch SLA',
                'detail' => 'Lead is not in an active conversion lane.',
            ];
        }

        if ($firstTouchAt) {
            return [
                'state' => 'met',
                'label' => 'First touch completed',
                'detail' => 'Touched ' . $firstTouchAt->diffForHumans(now(), [
                    'parts' => 1,
                    'short' => true,
                    'syntax' => CarbonInterface::DIFF_RELATIVE_TO_NOW,
                ]) . (!empty($execution['first_touch']['channel']) ? ' via ' . $execution['first_touch']['channel'] : ''),
            ];
        }

        if ($ageMinutes >= 24 * 60) {
            return [
                'state' => 'overdue',
                'label' => 'First touch overdue',
                'detail' => 'Over 24h with no confirmed first touch.',
            ];
        }

        if ($ageMinutes >= 8 * 60) {
            return [
                'state' => 'at_risk',
                'label' => 'First touch at risk',
                'detail' => 'Touch should happen before the 24h window closes.',
            ];
        }

        return [
            'state' => 'on_track',
            'label' => 'First touch on track',
            'detail' => 'Still inside the first-touch window.',
        ];
    }

    private function buildMessageResponseSignal(Lead $lead, CarbonInterface $now): array
    {
        $lastInbound = $lead->communications
            ->filter(fn ($comm) => $comm->direction === 'inbound')
            ->sortByDesc(fn ($comm) => $comm->sent_at ?? $comm->created_at)
            ->first();
        $lastOutbound = $lead->communications
            ->filter(fn ($comm) => $comm->direction === 'outbound')
            ->sortByDesc(fn ($comm) => $comm->sent_at ?? $comm->created_at)
            ->first();

        if (!$lastInbound) {
            return [
                'state' => 'clear',
                'label' => 'No inbound waiting',
                'detail' => 'No client reply is currently waiting on staff.',
            ];
        }

        $lastInboundAt = $lastInbound->sent_at ?? $lastInbound->created_at;
        $lastOutboundAt = $lastOutbound?->sent_at ?? $lastOutbound?->created_at;

        if ($lastOutboundAt && $lastOutboundAt->gte($lastInboundAt)) {
            return [
                'state' => 'clear',
                'label' => 'Reply loop clear',
                'detail' => 'Most recent inbound already has a later staff reply.',
            ];
        }

        $lagMinutes = $lastInboundAt->diffInMinutes($now);

        if ($lagMinutes >= 24 * 60) {
            $state = 'overdue';
            $label = 'Reply overdue';
        } elseif ($lagMinutes >= 8 * 60) {
            $state = 'at_risk';
            $label = 'Reply aging';
        } else {
            $state = 'waiting_on_staff';
            $label = 'Reply pending';
        }

        return [
            'state' => $state,
            'label' => $label,
            'detail' => 'Last inbound arrived ' . $lastInboundAt->diffForHumans($now, [
                'parts' => 1,
                'short' => true,
                'syntax' => CarbonInterface::DIFF_RELATIVE_TO_NOW,
            ]),
        ];
    }

    private function buildDocumentResponseSignal(Lead $lead, Collection $uploadedDocuments, CarbonInterface $now): array
    {
        if ($uploadedDocuments->isNotEmpty()) {
            $latestUpload = $uploadedDocuments
                ->map(fn (array $doc) => $doc['uploaded_at'] ?? $doc['created_at'] ?? null)
                ->filter()
                ->map(fn (string $value) => Carbon::parse($value))
                ->sortDesc()
                ->first();

            return [
                'state' => 'received',
                'label' => 'Documents received',
                'detail' => $latestUpload
                    ? 'Last upload ' . $latestUpload->diffForHumans($now, [
                        'parts' => 1,
                        'short' => true,
                        'syntax' => CarbonInterface::DIFF_RELATIVE_TO_NOW,
                    ])
                    : 'At least one document is already attached to this lead.',
            ];
        }

        if (!$this->documentsExpected($lead)) {
            return [
                'state' => 'not_requested',
                'label' => 'No document SLA yet',
                'detail' => 'This lead has no clear document request signal yet.',
            ];
        }

        $lastOutbound = $lead->communications
            ->filter(fn ($comm) => $comm->direction === 'outbound')
            ->sortByDesc(fn ($comm) => $comm->sent_at ?? $comm->created_at)
            ->first();
        $anchor = $lastOutbound?->sent_at ?? $lastOutbound?->created_at ?? $lead->created_at ?? $now;

        return [
            'state' => 'waiting_on_client',
            'label' => 'Waiting on documents',
            'detail' => 'No uploads yet since ' . $anchor->diffForHumans($now, [
                'parts' => 1,
                'short' => true,
                'syntax' => CarbonInterface::DIFF_RELATIVE_TO_NOW,
            ]),
        ];
    }

    private function inferRoute(Lead $lead): array
    {
        if (($lead->metadata['is_returning_client'] ?? false) === true) {
            return [
                'key' => 'returning_client',
                'label' => 'Returning Client',
            ];
        }

        $haystack = Str::lower(trim(($lead->serviceType?->slug ?? '') . ' ' . ($lead->serviceType?->category ?? '') . ' ' . ($lead->serviceType?->name ?? '')));

        if (Str::contains($haystack, ['bookkeeping', 'payroll', 'accounting'])) {
            return [
                'key' => 'bookkeeping',
                'label' => 'Bookkeeping',
            ];
        }

        if (Str::contains($haystack, ['resolution', 'irs', 'offer', 'installment', 'audit'])) {
            return [
                'key' => 'tax_resolution',
                'label' => 'Tax Resolution',
            ];
        }

        if (Str::contains($haystack, ['business', 'corporate', 'llc', 's-corp', 'partnership'])) {
            return [
                'key' => 'business_tax',
                'label' => 'Business Tax',
            ];
        }

        return [
            'key' => 'tax_prep',
            'label' => 'Tax Prep',
        ];
    }

    private function suggestOwnerRole(Lead $lead, array $route, int $uploadedDocumentsCount): array
    {
        if ($route['key'] === 'returning_client') {
            return [
                'key' => 'client_success',
                'label' => 'Client Success',
            ];
        }

        if ($route['key'] === 'bookkeeping') {
            return [
                'key' => 'bookkeeping_team',
                'label' => 'Bookkeeping Team',
            ];
        }

        if (in_array($route['key'], ['tax_resolution', 'business_tax'], true) || ($lead->score ?? 0) >= 80 || $uploadedDocumentsCount > 0) {
            return [
                'key' => 'senior_tax_prep',
                'label' => 'Senior Tax Prep',
            ];
        }

        return [
            'key' => 'intake_coordinator',
            'label' => 'Intake Coordinator',
        ];
    }

    private function buildConversionBand(Lead $lead, int $ageMinutes, array $firstTouch): array
    {
        if (!$this->isActionable($lead)) {
            return [
                'key' => 'closed',
                'label' => 'Closed lane',
                'detail' => 'No active conversion countdown.',
            ];
        }

        if ($ageMinutes >= 24 * 60) {
            return [
                'key' => 'overdue',
                'label' => '24h overdue',
                'detail' => 'Past the 24-hour conversion window.',
            ];
        }

        if ($ageMinutes >= 12 * 60 || $firstTouch['state'] === 'at_risk') {
            return [
                'key' => 'closing_window',
                'label' => 'Closing window',
                'detail' => max(0, 24 - (int) floor($ageMinutes / 60)) . 'h left in the 24-hour window.',
            ];
        }

        return [
            'key' => 'fresh',
            'label' => 'Fresh',
            'detail' => max(0, 24 - (int) floor($ageMinutes / 60)) . 'h left in the 24-hour window.',
        ];
    }

    private function suggestNextAction(
        Lead $lead,
        array $firstTouch,
        array $messageResponse,
        array $documentResponse,
        int $uploadedDocumentsCount
    ): array {
        if (!$this->isActionable($lead)) {
            return [
                'label' => 'No conversion action',
                'detail' => 'Lead is no longer in an active conversion lane.',
            ];
        }

        if (empty($lead->assigned_to)) {
            return [
                'label' => 'Assign an owner',
                'detail' => 'This lead is still unassigned and should be routed first.',
            ];
        }

        if (in_array($firstTouch['state'], ['overdue', 'at_risk'], true)) {
            return [
                'label' => 'Make first touch',
                'detail' => 'Reach out before the first-touch window slips further.',
            ];
        }

        if (in_array($messageResponse['state'], ['waiting_on_staff', 'at_risk', 'overdue'], true)) {
            return [
                'label' => 'Reply to client',
                'detail' => $messageResponse['detail'],
            ];
        }

        if ($lead->status === 'qualified' && $uploadedDocumentsCount > 0) {
            return [
                'label' => 'Review for conversion',
                'detail' => 'Docs are present and the lead is already qualified.',
            ];
        }

        if ($lead->status === 'qualified' || $documentResponse['state'] === 'waiting_on_client') {
            return [
                'label' => 'Push document follow-up',
                'detail' => $documentResponse['detail'],
            ];
        }

        if (($lead->score ?? 0) >= 75) {
            return [
                'label' => 'Qualify and book consult',
                'detail' => 'High-score lead should move into a human conversion touch.',
            ];
        }

        return [
            'label' => 'Continue qualification',
            'detail' => 'Confirm service fit, owner, and next human touch.',
        ];
    }

    private function buildHandoffSignal(Lead $lead, int $uploadedDocumentsCount, array $execution): array
    {
        if (!$this->isActionable($lead)) {
            return [
                'state' => 'inactive',
                'label' => 'No active handoff',
                'detail' => 'Lead is not in an active conversion lane.',
            ];
        }

        if (!empty($execution['handoff']['acknowledged_at'])) {
            $ackAt = Carbon::parse($execution['handoff']['acknowledged_at']);

            return [
                'state' => 'acknowledged',
                'label' => 'Handoff acknowledged',
                'detail' => 'Acknowledged ' . $ackAt->diffForHumans(now(), [
                    'parts' => 1,
                    'short' => true,
                    'syntax' => CarbonInterface::DIFF_RELATIVE_TO_NOW,
                ]) . (!empty($execution['handoff']['acknowledged_by_name']) ? ' by ' . $execution['handoff']['acknowledged_by_name'] : ''),
            ];
        }

        if (!empty($execution['handoff']['sent_at'])) {
            $sentAt = Carbon::parse($execution['handoff']['sent_at']);

            return [
                'state' => 'sent',
                'label' => 'Handoff sent',
                'detail' => 'Sent ' . $sentAt->diffForHumans(now(), [
                    'parts' => 1,
                    'short' => true,
                    'syntax' => CarbonInterface::DIFF_RELATIVE_TO_NOW,
                ]) . (!empty($execution['handoff']['target_role']) ? ' to ' . $execution['handoff']['target_role'] : ''),
            ];
        }

        if (empty($lead->assigned_to)) {
            return [
                'state' => 'owner_needed',
                'label' => 'Owner needed',
                'detail' => 'No staff owner is assigned yet.',
            ];
        }

        if ($lead->status === 'qualified' && $uploadedDocumentsCount > 0) {
            return [
                'state' => 'ready_for_conversion_review',
                'label' => 'Ready for conversion review',
                'detail' => 'Qualified lead already has uploaded documents.',
            ];
        }

        if ($lead->status === 'qualified') {
            return [
                'state' => 'awaiting_client_documents',
                'label' => 'Waiting on client docs',
                'detail' => 'Qualified lead still needs supporting uploads.',
            ];
        }

        return [
            'state' => 'in_motion',
            'label' => 'Conversion in motion',
            'detail' => 'Lead has an owner and is still moving through qualification.',
        ];
    }

    private function buildFollowUpSignal(array $execution, CarbonInterface $now): array
    {
        if (empty($execution['follow_up']['due_at'])) {
            return [
                'state' => 'not_set',
                'label' => 'No follow-up due',
                'detail' => 'No explicit follow-up deadline is logged.',
            ];
        }

        $dueAt = Carbon::parse($execution['follow_up']['due_at']);
        $isCleared = ($execution['follow_up']['state'] ?? null) === 'cleared';

        if ($isCleared) {
            return [
                'state' => 'cleared',
                'label' => 'Follow-up cleared',
                'detail' => !empty($execution['follow_up']['cleared_at'])
                    ? 'Cleared ' . Carbon::parse($execution['follow_up']['cleared_at'])->diffForHumans($now, [
                        'parts' => 1,
                        'short' => true,
                        'syntax' => CarbonInterface::DIFF_RELATIVE_TO_NOW,
                    ])
                    : 'Follow-up was explicitly cleared.',
            ];
        }

        return [
            'state' => $dueAt->isPast() ? 'due_now' : 'scheduled',
            'label' => $dueAt->isPast() ? 'Follow-up due' : 'Follow-up scheduled',
            'detail' => 'Due ' . $dueAt->diffForHumans($now, [
                'parts' => 1,
                'short' => true,
                'syntax' => $dueAt->isPast()
                    ? CarbonInterface::DIFF_RELATIVE_TO_NOW
                    : CarbonInterface::DIFF_RELATIVE_TO_NOW,
            ]),
        ];
    }

    private function priorityForLead(Lead $lead, array $band, array $firstTouch, array $messageResponse, array $handoff): int
    {
        if (!$this->isActionable($lead)) {
            return 6;
        }

        if ($band['key'] === 'overdue' || $firstTouch['state'] === 'overdue' || $messageResponse['state'] === 'overdue') {
            return 1;
        }

        if ($handoff['state'] === 'ready_for_conversion_review' || $band['key'] === 'closing_window') {
            return 2;
        }

        if (empty($lead->assigned_to) || in_array($messageResponse['state'], ['waiting_on_staff', 'at_risk'], true)) {
            return 3;
        }

        if ($lead->status === 'qualified') {
            return 4;
        }

        return 5;
    }

    private function normalizeExecution(Lead $lead): array
    {
        $execution = $lead->metadata['conversion_execution'] ?? [];

        return [
            'first_touch' => is_array($execution['first_touch'] ?? null) ? $execution['first_touch'] : [],
            'follow_up' => is_array($execution['follow_up'] ?? null) ? $execution['follow_up'] : [],
            'handoff' => is_array($execution['handoff'] ?? null) ? $execution['handoff'] : [],
            'history' => is_array($execution['history'] ?? null) ? $execution['history'] : [],
        ];
    }

    private function buildTimeline(Lead $lead, array $execution): array
    {
        $events = [];

        if ($lead->created_at) {
            $events[] = $this->makeTimelineEvent(
                'lead_created',
                $lead->created_at,
                'Lead created',
                'Lead entered the pipeline.',
                null,
                'slate'
            );
        }

        $leadScoringRuns = $lead->aiRuns
            ->where('agent_type', 'lead_scoring')
            ->sortBy('created_at')
            ->values();

        foreach ($leadScoringRuns as $index => $run) {
            $at = $run->created_at ?? null;
            if (!$at) {
                continue;
            }

            if ($run->status === 'completed') {
                $events[] = $this->makeTimelineEvent(
                    $index === 0 ? 'ai_scored' : 'ai_rescored',
                    $at,
                    $index === 0 ? 'AI score completed' : 'AI rescore completed',
                    !empty(data_get($run, 'output_data.model'))
                        ? 'Model: ' . data_get($run, 'output_data.model')
                        : 'Lead scoring run completed.',
                    null,
                    'cyan'
                );
            } elseif ($run->status === 'failed') {
                $events[] = $this->makeTimelineEvent(
                    'ai_scoring_failed',
                    $at,
                    'AI scoring failed',
                    $run->error_message ?: 'Lead scoring run failed.',
                    null,
                    'red'
                );
            }
        }

        $manualOverrideHistory = collect($lead->metadata['manual_override_history'] ?? [])
            ->filter(fn ($entry) => is_array($entry) && !empty($entry['at']))
            ->values();

        foreach ($manualOverrideHistory as $entry) {
            $events[] = $this->makeTimelineEvent(
                'manual_override',
                Carbon::parse($entry['at']),
                'Manual score override',
                $entry['reason'] ?? 'Staff replaced the displayed AI score.',
                $entry['by_name'] ?? null,
                'amber'
            );
        }

        foreach ($execution['history'] as $entry) {
            if (!is_array($entry) || empty($entry['event']) || empty($entry['at'])) {
                continue;
            }

            $events[] = $this->mapExecutionHistoryEvent($entry);
        }

        $assignmentHistory = collect($lead->metadata['assignment_history'] ?? [])
            ->filter(fn ($entry) => is_array($entry) && !empty($entry['at']))
            ->values();

        foreach ($assignmentHistory as $entry) {
            $events[] = $this->makeTimelineEvent(
                'assignment_changed',
                Carbon::parse($entry['at']),
                'Assignment updated',
                !empty($entry['to_name']) ? 'Assigned to ' . $entry['to_name'] : 'Lead assignment was updated.',
                $entry['by_name'] ?? null,
                'blue'
            );
        }

        $case = $lead->cases->sortBy('created_at')->first();
        if ($case?->created_at) {
            $events[] = $this->makeTimelineEvent(
                'converted_to_case',
                $case->created_at,
                'Converted to case',
                'Lead was converted into a case.',
                null,
                'emerald'
            );
        }

        return collect($events)
            ->filter()
            ->sortByDesc('sort_at')
            ->take(12)
            ->map(function (array $event) {
                unset($event['sort_at']);

                return $event;
            })
            ->values()
            ->all();
    }

    private function mapExecutionHistoryEvent(array $entry): array
    {
        $at = Carbon::parse($entry['at']);

        return match ($entry['event']) {
            'first_touch_logged' => $this->makeTimelineEvent(
                'first_touch_logged',
                $at,
                'First touch logged',
                !empty($entry['channel']) ? 'Channel: ' . strtoupper($entry['channel']) : 'Initial client touch was logged.',
                $entry['by_name'] ?? null,
                'cyan'
            ),
            'follow_up_due_set' => $this->makeTimelineEvent(
                'follow_up_due_set',
                $at,
                'Follow-up due set',
                !empty($entry['due_at']) ? 'Due ' . Carbon::parse($entry['due_at'])->format('M j, g:i A') : 'Follow-up deadline was set.',
                $entry['by_name'] ?? null,
                'amber'
            ),
            'follow_up_cleared' => $this->makeTimelineEvent(
                'follow_up_cleared',
                $at,
                'Follow-up cleared',
                'Outstanding follow-up was cleared.',
                $entry['by_name'] ?? null,
                'emerald'
            ),
            'handoff_sent' => $this->makeTimelineEvent(
                'handoff_sent',
                $at,
                'Handoff sent',
                !empty($entry['target_role']) ? 'Sent to ' . $entry['target_role'] : 'Handoff was logged.',
                $entry['by_name'] ?? null,
                'emerald'
            ),
            'handoff_acknowledged' => $this->makeTimelineEvent(
                'handoff_acknowledged',
                $at,
                'Handoff acknowledged',
                !empty($entry['target_role']) ? 'Acknowledged for ' . $entry['target_role'] : 'Handoff was acknowledged.',
                $entry['by_name'] ?? null,
                'blue'
            ),
            default => $this->makeTimelineEvent(
                (string) $entry['event'],
                $at,
                Str::headline((string) $entry['event']),
                $entry['note'] ?? 'Operational event logged.',
                $entry['by_name'] ?? null,
                'slate'
            ),
        };
    }

    private function makeTimelineEvent(
        string $event,
        CarbonInterface $at,
        string $label,
        ?string $detail,
        ?string $actor,
        string $tone
    ): array {
        return [
            'event' => $event,
            'label' => $label,
            'detail' => $detail,
            'actor' => $actor,
            'tone' => $tone,
            'at' => $at->toIso8601String(),
            'at_label' => $at->format('M j, g:i A'),
            'at_human' => $at->diffForHumans(now(), [
                'parts' => 1,
                'short' => true,
                'syntax' => CarbonInterface::DIFF_RELATIVE_TO_NOW,
            ]),
            'sort_at' => $at->timestamp,
        ];
    }

    private function documentsExpected(Lead $lead): bool
    {
        $serviceDocuments = $lead->serviceType?->required_documents ?? [];
        if (is_array($serviceDocuments) && count($serviceDocuments) > 0) {
            return true;
        }

        $haystack = Str::lower(trim(($lead->recommended_action ?? '') . ' ' . ($lead->ai_notes ?? '')));

        return Str::contains($haystack, ['document', 'upload', 'portal', 'w-2', '1099', 'paystub']);
    }
}
