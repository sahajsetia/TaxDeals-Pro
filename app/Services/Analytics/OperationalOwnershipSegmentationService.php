<?php

namespace App\Services\Analytics;

use App\Models\Lead;
use App\Models\PlatformEvent;
use App\Models\User;
use App\Services\Analytics\Metrics\PlatformMetricsService;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class OperationalOwnershipSegmentationService extends PlatformMetricsService
{
    public function summarize(?CarbonInterface $from = null, ?CarbonInterface $to = null, array $filters = []): array
    {
        $toAt = $to ? Carbon::parse($to) : now();

        return [
            'lead_owners' => $this->leadOwners($from, $toAt, $filters),
            'document_reviewers' => $this->documentReviewers($from, $toAt, $filters),
            'bookkeeping_actors' => $this->bookkeepingActors($from, $toAt, $filters),
            'staff_roles' => $this->staffRoles($from, $toAt, $filters),
            'communication_actor_mix' => $this->communicationActorMix($from, $toAt, $filters),
        ];
    }

    private function leadOwners(?CarbonInterface $from, CarbonInterface $to, array $filters): array
    {
        if (! $this->moduleAllowed($filters['module'] ?? null, ['lead_conversion'])) {
            return $this->emptySegment(
                'Lead ownership is not applicable for the current module filter.'
            );
        }

        $events = $this->events([
            'lead.created',
            'lead.first_touch_logged',
            'lead.converted',
        ], $from, $to, $filters);

        if ($events->isEmpty()) {
            return $this->emptySegment(
                'No lead events matched the selected reporting window and filters.'
            );
        }

        $leads = Lead::query()
            ->whereIn('id', $events->pluck('entity_id')->filter()->unique())
            ->with(['assignee.roles'])
            ->get()
            ->keyBy('id');

        $buckets = $events
            ->groupBy('entity_id')
            ->map(function (Collection $leadEvents, $leadId) use ($leads) {
                $created = $leadEvents->firstWhere('event_type', 'lead.created');
                if (! $created) {
                    return null;
                }

                $lead = $leads->get((int) $leadId);
                $owner = $lead?->assignee;
                $createdAt = Carbon::parse($created->event_at);
                $touch = $leadEvents
                    ->where('event_type', 'lead.first_touch_logged')
                    ->first(fn (PlatformEvent $event) => Carbon::parse($event->event_at)->greaterThanOrEqualTo($createdAt));
                $converted = $leadEvents
                    ->where('event_type', 'lead.converted')
                    ->first(fn (PlatformEvent $event) => Carbon::parse($event->event_at)->greaterThanOrEqualTo($createdAt));

                return [
                    'owner_key' => $owner?->id ? 'user:' . $owner->id : 'unassigned',
                    'owner_name' => $owner?->name ?? 'Unassigned',
                    'owner_role' => $this->roleLabel($owner),
                    'current_owner' => true,
                    'leads_created' => 1,
                    'first_touch_completed' => $touch ? 1 : 0,
                    'conversions' => $converted ? 1 : 0,
                    'time_to_first_touch_hours' => $touch ? $this->hoursBetween($createdAt, $touch->event_at) : null,
                    'time_to_conversion_hours' => $converted ? $this->hoursBetween($createdAt, $converted->event_at) : null,
                ];
            })
            ->filter()
            ->groupBy('owner_key')
            ->map(function (Collection $rows) {
                $first = $rows->first();
                $firstTouchDurations = $rows->pluck('time_to_first_touch_hours')->filter(fn ($value) => $value !== null);
                $conversionDurations = $rows->pluck('time_to_conversion_hours')->filter(fn ($value) => $value !== null);
                $leadsCreated = $rows->sum('leads_created');
                $firstTouches = $rows->sum('first_touch_completed');
                $conversions = $rows->sum('conversions');

                return [
                    'owner_name' => $first['owner_name'],
                    'owner_role' => $first['owner_role'],
                    'current_owner' => (bool) ($first['current_owner'] ?? false),
                    'leads_created' => $leadsCreated,
                    'first_touch_completed' => $firstTouches,
                    'conversions' => $conversions,
                    'first_touch_rate' => $this->rate($firstTouches, $leadsCreated),
                    'conversion_rate' => $this->rate($conversions, $leadsCreated),
                    'avg_time_to_first_touch_hours' => $this->averageHours($firstTouchDurations),
                    'avg_time_to_conversion_hours' => $this->averageHours($conversionDurations),
                    'unassigned' => $first['owner_name'] === 'Unassigned',
                    'tone' => $first['owner_name'] === 'Unassigned'
                        ? 'danger'
                        : ($conversions > 0 ? 'success' : ($firstTouches > 0 ? 'info' : 'warning')),
                ];
            })
            ->sortByDesc(fn (array $row) => ($row['conversions'] * 1000) + ($row['first_touch_completed'] * 100) + $row['leads_created'])
            ->values();

        return [
            'rows' => $buckets->take(8)->all(),
            'note' => 'Lead metrics are grouped by the lead\'s current assignee for leads created in the selected window.',
            'unknown_count' => $buckets->where('unassigned', true)->sum('leads_created'),
        ];
    }

    private function documentReviewers(?CarbonInterface $from, CarbonInterface $to, array $filters): array
    {
        if (! $this->moduleAllowed($filters['module'] ?? null, ['documents', 'document_intelligence', 'bookkeeping'])) {
            return $this->emptySegment(
                'Document review attribution is not applicable for the current module filter.'
            );
        }

        $events = $this->events([
            'document.review_confirmed',
            'document.review_rejected',
        ], $from, $to, $filters);

        if ($events->isEmpty()) {
            return $this->emptySegment(
                'No document review outcome events matched the selected reporting window and filters.'
            );
        }

        $users = $this->usersForEvents($events);

        $rows = $events
            ->groupBy(fn (PlatformEvent $event) => $this->actorKey($event))
            ->map(function (Collection $actorEvents, string $key) use ($users) {
                $first = $actorEvents->first();
                $user = $users->get($first?->actor_id);
                $confirmed = $actorEvents->where('event_type', 'document.review_confirmed')->count();
                $rejected = $actorEvents->where('event_type', 'document.review_rejected')->count();
                $total = $confirmed + $rejected;

                return [
                    'actor_name' => $this->actorLabel($first, $user),
                    'role_label' => $this->roleLabel($user, $first?->actor_type),
                    'confirmed_count' => $confirmed,
                    'rejected_count' => $rejected,
                    'total_reviews' => $total,
                    'rejection_rate' => $this->rate($rejected, $total),
                    'unknown' => str_starts_with($key, 'unknown'),
                    'tone' => $rejected > $confirmed ? 'warning' : ($total > 0 ? 'success' : 'neutral'),
                ];
            })
            ->sortByDesc(fn (array $row) => ($row['total_reviews'] * 100) - $row['rejected_count'])
            ->values();

        return [
            'rows' => $rows->take(8)->all(),
            'note' => 'Review outcome counts are attributed to the staff actor who explicitly confirmed or rejected the upload.',
            'unknown_count' => $rows->where('unknown', true)->sum('total_reviews'),
        ];
    }

    private function bookkeepingActors(?CarbonInterface $from, CarbonInterface $to, array $filters): array
    {
        if (! $this->moduleAllowed($filters['module'] ?? null, ['bookkeeping'])) {
            return $this->emptySegment(
                'Bookkeeping actor segmentation is not applicable for the current module filter.'
            );
        }

        $events = $this->events([
            'bookkeeping.start_work',
            'bookkeeping.request_docs',
            'bookkeeping.sent_for_review',
            'bookkeeping.ready_to_close',
            'bookkeeping.month_closed',
            'bookkeeping.request_input',
            'bookkeeping.remind_input',
            'bookkeeping.request_resolved',
            'bookkeeping.upload_confirmed',
            'bookkeeping.upload_rejected',
        ], $from, $to, $filters);

        if ($events->isEmpty()) {
            return $this->emptySegment(
                'No bookkeeping execution or request-loop events matched the selected reporting window and filters.'
            );
        }

        $users = $this->usersForEvents($events);

        $rows = $events
            ->groupBy(fn (PlatformEvent $event) => $this->actorKey($event))
            ->map(function (Collection $actorEvents, string $key) use ($users) {
                $first = $actorEvents->first();
                $user = $users->get($first?->actor_id);
                $requestCount = $actorEvents->where('event_type', 'bookkeeping.request_input')->count();
                $reminderCount = $actorEvents->where('event_type', 'bookkeeping.remind_input')->count();
                $resolvedCount = $actorEvents->where('event_type', 'bookkeeping.request_resolved')->count();
                $confirmedUploads = $actorEvents->where('event_type', 'bookkeeping.upload_confirmed')->count();
                $rejectedUploads = $actorEvents->where('event_type', 'bookkeeping.upload_rejected')->count();
                $closedMonths = $actorEvents->where('event_type', 'bookkeeping.month_closed')->count();
                $totalActions = $actorEvents->count();

                return [
                    'actor_name' => $this->actorLabel($first, $user),
                    'role_label' => $this->roleLabel($user, $first?->actor_type),
                    'request_count' => $requestCount,
                    'reminder_count' => $reminderCount,
                    'resolved_count' => $resolvedCount,
                    'confirmed_uploads' => $confirmedUploads,
                    'rejected_uploads' => $rejectedUploads,
                    'closed_months' => $closedMonths,
                    'total_actions' => $totalActions,
                    'unknown' => str_starts_with($key, 'unknown'),
                    'tone' => $closedMonths > 0
                        ? 'success'
                        : ($totalActions >= 4 ? 'info' : 'neutral'),
                ];
            })
            ->sortByDesc(fn (array $row) => ($row['total_actions'] * 100) + ($row['closed_months'] * 10) + $row['resolved_count'])
            ->values();

        return [
            'rows' => $rows->take(8)->all(),
            'note' => 'Bookkeeping action volume is attributed to the acting staff user recorded on each explicit bookkeeping event.',
            'unknown_count' => $rows->where('unknown', true)->sum('total_actions'),
        ];
    }

    private function staffRoles(?CarbonInterface $from, CarbonInterface $to, array $filters): array
    {
        $events = PlatformEvent::query()
            ->forEventTypes([
                'lead.first_touch_logged',
                'lead.converted',
                'document.review_confirmed',
                'document.review_rejected',
                'bookkeeping.start_work',
                'bookkeeping.request_docs',
                'bookkeeping.sent_for_review',
                'bookkeeping.ready_to_close',
                'bookkeeping.month_closed',
                'bookkeeping.request_input',
                'bookkeeping.remind_input',
                'bookkeeping.request_resolved',
                'bookkeeping.upload_confirmed',
                'bookkeeping.upload_rejected',
                'communication.sent',
            ])
            ->inWindow($from, $to)
            ->forServiceLine($filters['service_line'] ?? null)
            ->forModule($filters['module'] ?? null)
            ->where('actor_type', 'staff')
            ->orderBy('event_at')
            ->get();

        if ($events->isEmpty()) {
            return $this->emptySegment(
                'No staff-actor events matched the selected reporting window and filters.'
            );
        }

        $users = $this->usersForEvents($events);

        $rows = $events
            ->groupBy(function (PlatformEvent $event) use ($users) {
                $user = $users->get($event->actor_id);
                return mb_strtolower($this->roleLabel($user, $event->actor_type));
            })
            ->map(function (Collection $roleEvents, string $roleKey) use ($users) {
                return [
                    'role_label' => str($roleKey)->headline()->value(),
                    'total_actions' => $roleEvents->count(),
                    'lead_actions' => $roleEvents->whereIn('event_type', ['lead.first_touch_logged', 'lead.converted'])->count(),
                    'review_actions' => $roleEvents->whereIn('event_type', ['document.review_confirmed', 'document.review_rejected', 'bookkeeping.upload_confirmed', 'bookkeeping.upload_rejected'])->count(),
                    'bookkeeping_actions' => $roleEvents->filter(fn (PlatformEvent $event) => str_starts_with($event->event_type, 'bookkeeping.'))->count(),
                    'communication_actions' => $roleEvents->where('event_type', 'communication.sent')->count(),
                    'unique_actors' => $roleEvents->pluck('actor_id')->filter()->unique()->count(),
                    'tone' => $roleEvents->count() >= 10 ? 'info' : 'neutral',
                ];
            })
            ->sortByDesc('total_actions')
            ->values();

        return [
            'rows' => $rows->take(6)->all(),
            'note' => 'Role mix uses the current staff user role recorded for each event actor; multi-role users are shown by their primary current role.',
            'unknown_count' => $rows
                ->filter(fn (array $row) => $row['role_label'] === 'Unknown')
                ->sum('total_actions'),
        ];
    }

    private function communicationActorMix(?CarbonInterface $from, CarbonInterface $to, array $filters): array
    {
        if (! $this->moduleAllowed($filters['module'] ?? null, ['communications'])) {
            return $this->emptySegment(
                'Communication actor mix is not applicable for the current module filter.'
            );
        }

        $events = $this->events([
            'communication.sent',
            'communication.replied',
        ], $from, $to, $filters);

        if ($events->isEmpty()) {
            return $this->emptySegment(
                'No communication events matched the selected reporting window and filters.'
            );
        }

        $rows = $events
            ->groupBy(fn (PlatformEvent $event) => $event->actor_type ?: 'unknown')
            ->map(function (Collection $actorEvents, string $actorType) {
                $messagesSent = $actorEvents->where('event_type', 'communication.sent')->count();
                $replies = $actorEvents->where('event_type', 'communication.replied')->count();

                return [
                    'actor_type' => $actorType,
                    'label' => str($actorType)->replace('_', ' ')->headline()->value(),
                    'messages_sent' => $messagesSent,
                    'replies' => $replies,
                    'total_events' => $actorEvents->count(),
                    'tone' => match ($actorType) {
                        'staff' => 'info',
                        'client' => 'review',
                        default => 'neutral',
                    },
                ];
            })
            ->sortByDesc('total_events')
            ->values();

        return [
            'rows' => $rows->all(),
            'note' => 'Communication mix uses recorded event actor types only; no missing attribution is backfilled.',
            'unknown_count' => $rows
                ->filter(fn (array $row) => $row['actor_type'] === 'unknown')
                ->sum('total_events'),
        ];
    }

    private function usersForEvents(Collection $events): Collection
    {
        return User::query()
            ->whereIn('id', $events->pluck('actor_id')->filter()->unique())
            ->with('roles')
            ->get()
            ->keyBy('id');
    }

    private function actorKey(PlatformEvent $event): string
    {
        if ($event->actor_id) {
            return 'user:' . $event->actor_id;
        }

        return 'unknown:' . ($event->actor_type ?: 'unknown');
    }

    private function actorLabel(?PlatformEvent $event, ?User $user = null): string
    {
        if ($user) {
            return $user->name;
        }

        if (! $event) {
            return 'Unknown';
        }

        return match ($event->actor_type) {
            'system' => 'System',
            'client' => 'Client',
            'staff' => 'Unknown Staff',
            default => 'Unknown',
        };
    }

    private function roleLabel(?User $user = null, ?string $fallbackActorType = null): string
    {
        if ($user) {
            $primaryRole = $user->roles->pluck('name')->filter()->values()->first()
                ?? $user->role
                ?? null;

            if (is_string($primaryRole) && trim($primaryRole) !== '') {
                return trim($primaryRole);
            }
        }

        return match ($fallbackActorType) {
            'staff' => 'Staff',
            'client' => 'Client',
            'system' => 'System',
            default => 'Unknown',
        };
    }

    private function moduleAllowed(?string $selectedModule, array $allowedModules): bool
    {
        return $selectedModule === null || $selectedModule === '' || in_array($selectedModule, $allowedModules, true);
    }

    private function emptySegment(string $note): array
    {
        return [
            'rows' => [],
            'note' => $note,
            'unknown_count' => 0,
        ];
    }
}
