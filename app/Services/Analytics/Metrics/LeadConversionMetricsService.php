<?php

namespace App\Services\Analytics\Metrics;

use Carbon\CarbonInterface;

class LeadConversionMetricsService extends PlatformMetricsService
{
    public function summarize(?CarbonInterface $from = null, ?CarbonInterface $to = null, array $filters = []): array
    {
        $events = $this->events([
            'lead.created',
            'lead.first_touch_logged',
            'lead.converted',
        ], $from, $to, $filters);

        $createdCount = $events->where('event_type', 'lead.created')->count();
        $firstTouchCount = $events->where('event_type', 'lead.first_touch_logged')->count();
        $conversionCount = $events->where('event_type', 'lead.converted')->count();

        $timeToFirstTouch = collect();
        $timeToConversion = collect();

        $events
            ->groupBy('entity_id')
            ->each(function ($leadEvents) use ($timeToFirstTouch, $timeToConversion) {
                $created = $leadEvents->firstWhere('event_type', 'lead.created');
                if (!$created) {
                    return;
                }

                $createdAt = $created->event_at;

                $firstTouch = $leadEvents
                    ->where('event_type', 'lead.first_touch_logged')
                    ->first(fn ($event) => $event->event_at && $event->event_at->greaterThanOrEqualTo($createdAt));

                if ($firstTouch) {
                    $timeToFirstTouch->push($this->hoursBetween($createdAt, $firstTouch->event_at));
                }

                $conversion = $leadEvents
                    ->where('event_type', 'lead.converted')
                    ->first(fn ($event) => $event->event_at && $event->event_at->greaterThanOrEqualTo($createdAt));

                if ($conversion) {
                    $timeToConversion->push($this->hoursBetween($createdAt, $conversion->event_at));
                }
            });

        return [
            'leads_created' => $createdCount,
            'first_touch_completed' => $firstTouchCount,
            'conversions' => $conversionCount,
            'first_touch_completion_rate' => $this->rate($firstTouchCount, $createdCount),
            'conversion_rate' => $this->rate($conversionCount, $createdCount),
            'avg_time_to_first_touch_hours' => $this->averageHours($timeToFirstTouch),
            'avg_time_to_conversion_hours' => $this->averageHours($timeToConversion),
            'time_to_first_touch_sample_size' => $timeToFirstTouch->count(),
            'time_to_conversion_sample_size' => $timeToConversion->count(),
        ];
    }
}
