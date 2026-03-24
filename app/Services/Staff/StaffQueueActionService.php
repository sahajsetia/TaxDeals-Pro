<?php

namespace App\Services\Staff;

use App\Models\Lead;
use App\Models\ReviewPacket;
use App\Models\TaxCase;
use App\Models\User;
use App\Services\Analytics\PlatformEventRecorder;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use RuntimeException;

class StaffQueueActionService
{
    public function leadAssignableUsers(): Collection
    {
        return User::role(['Admin', 'Staff', 'Preparer'])
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    public function casePreparerUsers(): Collection
    {
        return User::role(['Preparer', 'Staff', 'Admin'])
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    public function caseReviewerUsers(): Collection
    {
        return User::role(['Reviewer', 'Admin'])
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    public function reviewAssignableUsers(): Collection
    {
        return $this->caseReviewerUsers();
    }

    public function assignLead(Lead $lead, ?int $userId, User $actor, ?string $note = null): bool
    {
        $newOwner = $this->resolveUser($userId);
        $previousOwner = $lead->assignee;

        if ((int) ($lead->assigned_to ?? 0) === (int) ($userId ?? 0)) {
            return false;
        }

        $meta = is_array($lead->metadata ?? null) ? $lead->metadata : [];
        $assignmentHistory = is_array($meta['assignment_history'] ?? null) ? $meta['assignment_history'] : [];
        $assignmentHistory[] = [
            'at' => now()->toIso8601String(),
            'by_user_id' => $actor->id,
            'by_name' => $actor->name,
            'from_user_id' => $previousOwner?->id,
            'from_name' => $previousOwner?->name,
            'to_user_id' => $newOwner?->id,
            'to_name' => $newOwner?->name,
            'reason' => $this->nullableTrim($note),
        ];
        $meta['assignment_history'] = array_slice($assignmentHistory, -100);

        $lead->update([
            'assigned_to' => $newOwner?->id,
            'metadata' => $meta,
        ]);
        $lead->refresh();

        app(PlatformEventRecorder::class)->recordForModel('lead.owner_assigned', $lead, [
            'actor_id' => $actor->id,
            'module' => 'lead_conversion',
            'metadata' => [
                'from_user_id' => $previousOwner?->id,
                'from_name' => $previousOwner?->name,
                'to_user_id' => $newOwner?->id,
                'to_name' => $newOwner?->name,
                'note' => $this->nullableTrim($note),
            ],
        ]);

        return true;
    }

    public function logLeadFirstTouch(Lead $lead, User $actor, string $channel = 'phone', ?string $note = null): void
    {
        if (!in_array($channel, ['phone', 'email', 'sms', 'portal', 'meeting', 'other'], true)) {
            throw new RuntimeException('Invalid first-touch channel.');
        }

        $meta = is_array($lead->metadata ?? null) ? $lead->metadata : [];
        $execution = $this->normalizeLeadExecutionMeta($meta);
        $timestamp = now()->toIso8601String();
        $note = $this->nullableTrim($note);

        $execution['first_touch'] = [
            'logged_at' => $timestamp,
            'by_user_id' => $actor->id,
            'by_name' => $actor->name,
            'channel' => $channel,
            'note' => $note,
        ];
        $execution['history'][] = [
            'event' => 'first_touch_logged',
            'at' => $timestamp,
            'by_user_id' => $actor->id,
            'by_name' => $actor->name,
            'channel' => $channel,
            'note' => $note,
        ];

        $meta['conversion_execution'] = $execution;
        $lead->update(['metadata' => $meta]);
        $lead->refresh();

        app(PlatformEventRecorder::class)->recordForModel('lead.first_touch_logged', $lead, [
            'actor_id' => $actor->id,
            'module' => 'lead_conversion',
            'metadata' => [
                'channel' => $channel,
                'note' => $note,
            ],
        ]);
    }

    public function setLeadFollowUp(Lead $lead, User $actor, Carbon|string $dueAt, ?string $note = null): void
    {
        $meta = is_array($lead->metadata ?? null) ? $lead->metadata : [];
        $execution = $this->normalizeLeadExecutionMeta($meta);
        $timestamp = now()->toIso8601String();
        $dueAt = $dueAt instanceof Carbon ? $dueAt : Carbon::parse($dueAt);
        $note = $this->nullableTrim($note);

        $execution['follow_up'] = [
            'state' => 'due',
            'due_at' => $dueAt->toIso8601String(),
            'set_at' => $timestamp,
            'set_by_user_id' => $actor->id,
            'set_by_name' => $actor->name,
            'note' => $note,
        ];
        $execution['history'][] = [
            'event' => 'follow_up_due_set',
            'at' => $timestamp,
            'by_user_id' => $actor->id,
            'by_name' => $actor->name,
            'due_at' => $dueAt->toIso8601String(),
            'note' => $note,
        ];

        $meta['conversion_execution'] = $execution;
        $lead->update(['metadata' => $meta]);
        $lead->refresh();
    }

    public function assignCaseRole(TaxCase $case, string $role, ?int $userId, User $actor, ?string $note = null): bool
    {
        if (!in_array($role, ['preparer', 'reviewer'], true)) {
            throw new RuntimeException('Invalid case assignment role.');
        }

        $field = $role === 'preparer' ? 'assigned_preparer_id' : 'assigned_reviewer_id';
        $previousOwner = $role === 'preparer' ? $case->assignedPreparer : $case->assignedReviewer;
        $newOwner = $this->resolveUser($userId);

        if ((int) ($case->{$field} ?? 0) === (int) ($userId ?? 0)) {
            return false;
        }

        $meta = is_array($case->metadata ?? null) ? $case->metadata : [];
        $assignmentHistory = is_array($meta['assignment_history'] ?? null) ? $meta['assignment_history'] : [];
        $assignmentHistory[] = [
            'at' => now()->toIso8601String(),
            'by_user_id' => $actor->id,
            'by_name' => $actor->name,
            'role' => $role,
            'from_user_id' => $previousOwner?->id,
            'from_name' => $previousOwner?->name,
            'to_user_id' => $newOwner?->id,
            'to_name' => $newOwner?->name,
            'reason' => $this->nullableTrim($note),
        ];
        $meta['assignment_history'] = array_slice($assignmentHistory, -100);

        $case->update([
            $field => $newOwner?->id,
            'metadata' => $meta,
        ]);
        $case->refresh();

        app(PlatformEventRecorder::class)->recordForModel("case.{$role}_assigned", $case, [
            'actor_id' => $actor->id,
            'module' => $case->serviceType?->slug === 'bookkeeping' ? 'bookkeeping' : 'case_operations',
            'metadata' => [
                'role' => $role,
                'from_user_id' => $previousOwner?->id,
                'from_name' => $previousOwner?->name,
                'to_user_id' => $newOwner?->id,
                'to_name' => $newOwner?->name,
                'note' => $this->nullableTrim($note),
            ],
        ]);

        return true;
    }

    public function confirmBookkeepingOwner(TaxCase $case, User $actor, ?string $note = null): void
    {
        if (($case->serviceType?->slug ?? null) !== 'bookkeeping') {
            throw new RuntimeException('Bookkeeping owner confirmation is only available for bookkeeping cases.');
        }

        $owner = $case->assignedPreparer ?? $case->assignedReviewer;
        if (!$owner) {
            throw new RuntimeException('Assign a preparer or reviewer before confirming a monthly owner.');
        }

        $meta = is_array($case->metadata ?? null) ? $case->metadata : [];
        $bookkeeping = is_array($meta['bookkeeping'] ?? null) ? $meta['bookkeeping'] : [];
        $periodLabel = trim((string) ($bookkeeping['service_period_label'] ?? $bookkeeping['period_label'] ?? now()->format('F Y')));
        $note = $this->nullableTrim($note);
        $timestamp = now()->toIso8601String();
        $currentState = is_string($bookkeeping['workflow_state'] ?? null) ? $bookkeeping['workflow_state'] : null;

        $bookkeeping['service_period_label'] = $periodLabel;
        $bookkeeping['period_label'] = $periodLabel;
        $bookkeeping['owner_confirmation'] = [
            'owner_user_id' => $owner->id,
            'owner_name' => $owner->name,
            'owner_role' => $case->assigned_preparer_id ? 'bookkeeper' : 'reviewer',
            'confirmed_at' => $timestamp,
            'confirmed_by_user_id' => $actor->id,
            'confirmed_by_name' => $actor->name,
            'note' => $note,
            'period_label' => $periodLabel,
        ];

        $history = is_array($bookkeeping['history'] ?? null) ? $bookkeeping['history'] : [];
        $history[] = [
            'action' => 'confirm_owner',
            'at' => $timestamp,
            'by_user_id' => $actor->id,
            'by_name' => $actor->name,
            'note' => $note,
            'period_label' => $periodLabel,
            'state_before' => $currentState,
            'state_after' => $currentState,
            'owner_user_id' => $owner->id,
            'owner_name' => $owner->name,
            'owner_role' => $bookkeeping['owner_confirmation']['owner_role'],
        ];

        $bookkeeping['history'] = array_slice($history, -200);
        $bookkeeping['last_action'] = [
            'action' => 'confirm_owner',
            'at' => $timestamp,
            'by_user_id' => $actor->id,
            'by_name' => $actor->name,
            'note' => $note,
            'period_label' => $periodLabel,
        ];
        $bookkeeping['last_activity_at'] = $timestamp;

        $meta['bookkeeping'] = $bookkeeping;
        $case->update(['metadata' => $meta]);
        $case->refresh();

        app(PlatformEventRecorder::class)->recordForModel('bookkeeping.owner_confirmed', $case, [
            'actor_id' => $actor->id,
            'module' => 'bookkeeping',
            'metadata' => [
                'period_label' => $periodLabel,
                'owner_user_id' => $owner->id,
                'owner_name' => $owner->name,
                'owner_role' => $bookkeeping['owner_confirmation']['owner_role'],
                'note' => $note,
            ],
        ]);
    }

    public function assignReviewPacketReviewer(ReviewPacket $packet, ?int $userId, User $actor, ?string $note = null): bool
    {
        $newReviewer = $this->resolveUser($userId);
        $previousReviewer = $packet->reviewer;

        if ((int) ($packet->assigned_reviewer ?? 0) === (int) ($userId ?? 0)) {
            return false;
        }

        $packet->update(['assigned_reviewer' => $newReviewer?->id]);
        $packet->refresh();

        app(PlatformEventRecorder::class)->recordForModel('review_packet.reviewer_assigned', $packet, [
            'actor_id' => $actor->id,
            'service_line' => $packet->taxCase?->serviceType?->slug,
            'module' => 'reviews',
            'metadata' => [
                'case_id' => $packet->case_id,
                'from_user_id' => $previousReviewer?->id,
                'from_name' => $previousReviewer?->name,
                'to_user_id' => $newReviewer?->id,
                'to_name' => $newReviewer?->name,
                'note' => $this->nullableTrim($note),
            ],
        ]);

        return true;
    }

    private function resolveUser(?int $userId): ?User
    {
        if (!$userId) {
            return null;
        }

        $user = User::find($userId);
        if (!$user) {
            throw new RuntimeException('Selected user does not exist.');
        }

        return $user;
    }

    private function nullableTrim(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private function normalizeLeadExecutionMeta(array $meta): array
    {
        $execution = is_array($meta['conversion_execution'] ?? null) ? $meta['conversion_execution'] : [];

        $execution['first_touch'] = is_array($execution['first_touch'] ?? null) ? $execution['first_touch'] : [];
        $execution['follow_up'] = is_array($execution['follow_up'] ?? null) ? $execution['follow_up'] : [];
        $execution['handoff'] = is_array($execution['handoff'] ?? null) ? $execution['handoff'] : [];
        $execution['history'] = is_array($execution['history'] ?? null) ? $execution['history'] : [];

        return $execution;
    }
}
