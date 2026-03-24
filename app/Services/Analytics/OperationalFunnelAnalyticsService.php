<?php

namespace App\Services\Analytics;

use App\Models\PlatformEvent;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class OperationalFunnelAnalyticsService
{
    public function summarize(?CarbonInterface $from = null, ?CarbonInterface $to = null, array $filters = []): array
    {
        $toAt = $to ? Carbon::parse($to) : now();

        return [
            'lead_flow' => $this->leadFlow($from, $toAt, $filters),
            'document_flow' => $this->documentFlow($from, $toAt, $filters),
            'bookkeeping_request_flow' => $this->bookkeepingRequestFlow($from, $toAt, $filters),
            'bookkeeping_close_flow' => $this->bookkeepingCloseFlow($from, $toAt, $filters),
        ];
    }

    private function leadFlow(?CarbonInterface $from, CarbonInterface $to, array $filters): array
    {
        $events = $this->events(['lead.created', 'lead.first_touch_logged', 'lead.converted'], $from, $to, $filters);

        $createdToTouch = collect();
        $createdToConversion = collect();
        $touchToConversion = collect();
        $counts = ['created' => 0, 'first_touch' => 0, 'converted' => 0];

        $events->groupBy('entity_id')->each(function (Collection $group) use (&$counts, $createdToTouch, $createdToConversion, $touchToConversion) {
            $created = $group->firstWhere('event_type', 'lead.created');
            if (! $created) {
                return;
            }

            $counts['created']++;
            $touch = $group->firstWhere('event_type', 'lead.first_touch_logged');
            $converted = $group->firstWhere('event_type', 'lead.converted');

            if ($touch) {
                $counts['first_touch']++;
                $createdToTouch->push($this->hoursBetween($created->event_at, $touch->event_at));
            }

            if ($converted) {
                $counts['converted']++;
                $createdToConversion->push($this->hoursBetween($created->event_at, $converted->event_at));
            }

            if ($touch && $converted && Carbon::parse($converted->event_at)->greaterThanOrEqualTo(Carbon::parse($touch->event_at))) {
                $touchToConversion->push($this->hoursBetween($touch->event_at, $converted->event_at));
            }
        });

        return [
            'stages' => $counts,
            'rates' => [
                'created_to_first_touch' => $this->rate($counts['first_touch'], $counts['created']),
                'first_touch_to_conversion' => $this->rate($counts['converted'], $counts['first_touch']),
                'created_to_conversion' => $this->rate($counts['converted'], $counts['created']),
            ],
            'timings' => [
                'created_to_first_touch_hours' => $this->average($createdToTouch),
                'created_to_conversion_hours' => $this->average($createdToConversion),
                'first_touch_to_conversion_hours' => $this->average($touchToConversion),
            ],
            'sample_sizes' => [
                'created_to_first_touch' => $createdToTouch->count(),
                'created_to_conversion' => $createdToConversion->count(),
                'first_touch_to_conversion' => $touchToConversion->count(),
            ],
            'drop_offs' => [
                'created_without_first_touch' => max(0, $counts['created'] - $counts['first_touch']),
                'first_touch_without_conversion' => max(0, $counts['first_touch'] - $counts['converted']),
            ],
        ];
    }

    private function documentFlow(?CarbonInterface $from, CarbonInterface $to, array $filters): array
    {
        $events = $this->events(['document.uploaded', 'document.review_confirmed', 'document.review_rejected'], $from, $to, $filters);

        $uploadToOutcome = collect();
        $uploadToConfirm = collect();
        $uploadToReject = collect();
        $counts = ['uploaded' => 0, 'confirmed' => 0, 'rejected' => 0, 'pending' => 0];

        $events->groupBy('entity_id')->each(function (Collection $group) use (&$counts, $uploadToOutcome, $uploadToConfirm, $uploadToReject) {
            $uploaded = $group->firstWhere('event_type', 'document.uploaded');
            if (! $uploaded) {
                return;
            }

            $counts['uploaded']++;
            $confirmed = $group->firstWhere('event_type', 'document.review_confirmed');
            $rejected = $group->firstWhere('event_type', 'document.review_rejected');

            if ($confirmed) {
                $counts['confirmed']++;
                $uploadToOutcome->push($this->hoursBetween($uploaded->event_at, $confirmed->event_at));
                $uploadToConfirm->push($this->hoursBetween($uploaded->event_at, $confirmed->event_at));
            }

            if ($rejected) {
                $counts['rejected']++;
                $uploadToOutcome->push($this->hoursBetween($uploaded->event_at, $rejected->event_at));
                $uploadToReject->push($this->hoursBetween($uploaded->event_at, $rejected->event_at));
            }

            if (! $confirmed && ! $rejected) {
                $counts['pending']++;
            }
        });

        $reviewed = $counts['confirmed'] + $counts['rejected'];

        return [
            'stages' => $counts,
            'rates' => [
                'upload_to_review' => $this->rate($reviewed, $counts['uploaded']),
                'review_confirm_share' => $this->rate($counts['confirmed'], $reviewed),
                'review_reject_share' => $this->rate($counts['rejected'], $reviewed),
            ],
            'timings' => [
                'upload_to_review_hours' => $this->average($uploadToOutcome),
                'upload_to_confirm_hours' => $this->average($uploadToConfirm),
                'upload_to_reject_hours' => $this->average($uploadToReject),
            ],
            'sample_sizes' => [
                'upload_to_review' => $uploadToOutcome->count(),
                'upload_to_confirm' => $uploadToConfirm->count(),
                'upload_to_reject' => $uploadToReject->count(),
            ],
        ];
    }

    private function bookkeepingRequestFlow(?CarbonInterface $from, CarbonInterface $to, array $filters): array
    {
        $events = $this->events([
            'bookkeeping.request_input',
            'bookkeeping.remind_input',
            'bookkeeping.request_resolved',
            'bookkeeping.upload_confirmed',
            'bookkeeping.upload_rejected',
        ], $from, $to, $filters);

        $requestToReminder = collect();
        $requestToResolution = collect();
        $counts = ['requested' => 0, 'reminded' => 0, 'resolved' => 0, 'rejected' => 0];

        $events
            ->groupBy(fn ($event) => implode(':', [
                $event->entity_id,
                data_get($event->metadata, 'period_label', 'period'),
                data_get($event->metadata, 'checklist_item_id', data_get($event->metadata, 'checklist_item_label', 'item')),
            ]))
            ->each(function (Collection $group) use (&$counts, $requestToReminder, $requestToResolution) {
                $ordered = $group->sortBy('event_at')->values();
                $requested = $ordered->firstWhere('event_type', 'bookkeeping.request_input');
                if (! $requested) {
                    return;
                }

                $counts['requested']++;
                $reminded = $ordered->firstWhere('event_type', 'bookkeeping.remind_input');
                $resolved = $ordered->first(fn ($event) => in_array($event->event_type, ['bookkeeping.request_resolved', 'bookkeeping.upload_confirmed'], true));
                $rejected = $ordered->firstWhere('event_type', 'bookkeeping.upload_rejected');

                if ($reminded) {
                    $counts['reminded']++;
                    $requestToReminder->push($this->hoursBetween($requested->event_at, $reminded->event_at));
                }

                if ($resolved) {
                    $counts['resolved']++;
                    $requestToResolution->push($this->hoursBetween($requested->event_at, $resolved->event_at));
                }

                if ($rejected) {
                    $counts['rejected']++;
                }
            });

        return [
            'stages' => $counts,
            'rates' => [
                'request_to_reminder' => $this->rate($counts['reminded'], $counts['requested']),
                'request_to_resolution' => $this->rate($counts['resolved'], $counts['requested']),
            ],
            'timings' => [
                'request_to_first_reminder_hours' => $this->average($requestToReminder),
                'request_to_resolution_hours' => $this->average($requestToResolution),
            ],
            'sample_sizes' => [
                'request_to_first_reminder' => $requestToReminder->count(),
                'request_to_resolution' => $requestToResolution->count(),
            ],
        ];
    }

    private function bookkeepingCloseFlow(?CarbonInterface $from, CarbonInterface $to, array $filters): array
    {
        $events = $this->events([
            'bookkeeping.start_work',
            'bookkeeping.sent_for_review',
            'bookkeeping.ready_to_close',
            'bookkeeping.month_closed',
        ], $from, $to, $filters);

        $startToReview = collect();
        $reviewToReady = collect();
        $readyToClosed = collect();
        $startToClosed = collect();
        $counts = ['started' => 0, 'sent_for_review' => 0, 'ready_to_close' => 0, 'closed' => 0];

        $events
            ->groupBy(fn ($event) => implode(':', [
                $event->entity_id,
                data_get($event->metadata, 'period_label', 'period'),
            ]))
            ->each(function (Collection $group) use (&$counts, $startToReview, $reviewToReady, $readyToClosed, $startToClosed) {
                $ordered = $group->sortBy('event_at')->values();
                $started = $ordered->firstWhere('event_type', 'bookkeeping.start_work');
                $review = $ordered->firstWhere('event_type', 'bookkeeping.sent_for_review');
                $ready = $ordered->firstWhere('event_type', 'bookkeeping.ready_to_close');
                $closed = $ordered->firstWhere('event_type', 'bookkeeping.month_closed');

                if ($started) {
                    $counts['started']++;
                }
                if ($review) {
                    $counts['sent_for_review']++;
                }
                if ($ready) {
                    $counts['ready_to_close']++;
                }
                if ($closed) {
                    $counts['closed']++;
                }

                if ($started && $review) {
                    $startToReview->push($this->hoursBetween($started->event_at, $review->event_at));
                }
                if ($review && $ready) {
                    $reviewToReady->push($this->hoursBetween($review->event_at, $ready->event_at));
                }
                if ($ready && $closed) {
                    $readyToClosed->push($this->hoursBetween($ready->event_at, $closed->event_at));
                }
                if ($started && $closed) {
                    $startToClosed->push($this->hoursBetween($started->event_at, $closed->event_at));
                }
            });

        return [
            'stages' => $counts,
            'rates' => [
                'start_to_review' => $this->rate($counts['sent_for_review'], $counts['started']),
                'review_to_ready' => $this->rate($counts['ready_to_close'], $counts['sent_for_review']),
                'ready_to_closed' => $this->rate($counts['closed'], $counts['ready_to_close']),
                'start_to_closed' => $this->rate($counts['closed'], $counts['started']),
            ],
            'timings' => [
                'start_to_review_hours' => $this->average($startToReview),
                'review_to_ready_hours' => $this->average($reviewToReady),
                'ready_to_closed_hours' => $this->average($readyToClosed),
                'start_to_closed_hours' => $this->average($startToClosed),
            ],
            'sample_sizes' => [
                'start_to_review' => $startToReview->count(),
                'review_to_ready' => $reviewToReady->count(),
                'ready_to_closed' => $readyToClosed->count(),
                'start_to_closed' => $startToClosed->count(),
            ],
        ];
    }

    private function events(array $eventTypes, ?CarbonInterface $from, CarbonInterface $to, array $filters): Collection
    {
        return PlatformEvent::query()
            ->forEventTypes($eventTypes)
            ->inWindow($from, $to)
            ->forServiceLine($filters['service_line'] ?? null)
            ->forModule($filters['module'] ?? null)
            ->orderBy('event_at')
            ->get();
    }

    private function average(Collection $values): ?float
    {
        return $values->isEmpty() ? null : round((float) $values->avg(), 2);
    }

    private function rate(int $numerator, int $denominator): ?float
    {
        if ($denominator <= 0) {
            return null;
        }

        return round(($numerator / $denominator) * 100, 2);
    }

    private function hoursBetween(CarbonInterface|string $start, CarbonInterface|string $end): float
    {
        $startAt = $start instanceof CarbonInterface ? Carbon::parse($start) : Carbon::parse($start);
        $endAt = $end instanceof CarbonInterface ? Carbon::parse($end) : Carbon::parse($end);

        return round($startAt->floatDiffInHours($endAt), 2);
    }
}
