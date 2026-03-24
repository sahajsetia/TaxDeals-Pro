<?php

namespace App\Services\Analytics\Metrics;

use Carbon\CarbonInterface;

class PortalResponsivenessMetricsService extends PlatformMetricsService
{
    public function summarize(?CarbonInterface $from = null, ?CarbonInterface $to = null, array $filters = []): array
    {
        $events = $this->events([
            'communication.sent',
            'communication.replied',
        ], $from, $to, $filters);

        $staffMessages = $events->filter(fn ($event) => $event->event_type === 'communication.sent' && $event->actor_type === 'staff');
        $clientReplies = $events->filter(fn ($event) => $event->event_type === 'communication.replied' && $event->actor_type === 'client');

        $staffResponseHours = collect();
        $clientResponseHours = collect();
        $awaitingStaff = 0;
        $awaitingClient = 0;

        $events
            ->groupBy(function ($event) {
                $caseId = data_get($event->metadata, 'case_id');
                $leadId = data_get($event->metadata, 'lead_id');

                if ($caseId) {
                    return 'case:' . $caseId;
                }

                if ($leadId) {
                    return 'lead:' . $leadId;
                }

                return 'event:' . $event->id;
            })
            ->each(function ($threadEvents) use ($staffResponseHours, $clientResponseHours, &$awaitingStaff, &$awaitingClient) {
                $ordered = $threadEvents->sortBy('event_at')->values();
                $pendingStaffAt = null;
                $pendingClientAt = null;

                foreach ($ordered as $index => $event) {
                    if ($event->event_type === 'communication.replied' && $event->actor_type === 'client') {
                        if ($pendingClientAt) {
                            $clientResponseHours->push($this->hoursBetween($pendingClientAt, $event->event_at));
                            $pendingClientAt = null;
                        }

                        $pendingStaffAt = $event->event_at;
                    }

                    if ($event->event_type === 'communication.sent' && $event->actor_type === 'staff') {
                        if ($pendingStaffAt) {
                            $staffResponseHours->push($this->hoursBetween($pendingStaffAt, $event->event_at));
                            $pendingStaffAt = null;
                        }

                        $pendingClientAt = $event->event_at;
                    }
                }

                if ($pendingStaffAt) {
                    $awaitingStaff++;
                }

                if ($pendingClientAt) {
                    $awaitingClient++;
                }
            });

        return [
            'messages_sent' => $staffMessages->count(),
            'replies_received' => $clientReplies->count(),
            'avg_staff_response_hours' => $this->averageHours($staffResponseHours),
            'avg_client_response_hours' => $this->averageHours($clientResponseHours),
            'staff_response_sample_size' => $staffResponseHours->count(),
            'client_response_sample_size' => $clientResponseHours->count(),
            'awaiting_staff_response_count' => $awaitingStaff,
            'awaiting_client_response_count' => $awaitingClient,
        ];
    }
}
