<?php

namespace App\Services\Analytics\Metrics;

use App\Models\PlatformEvent;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

abstract class PlatformMetricsService
{
    protected function events(array $eventTypes, ?CarbonInterface $from = null, ?CarbonInterface $to = null, array $filters = []): EloquentCollection
    {
        return PlatformEvent::query()
            ->forEventTypes($eventTypes)
            ->inWindow($from, $to)
            ->forServiceLine($filters['service_line'] ?? null)
            ->forModule($filters['module'] ?? null)
            ->orderBy('event_at')
            ->get();
    }

    protected function averageHours(Collection $durations): ?float
    {
        if ($durations->isEmpty()) {
            return null;
        }

        return round((float) $durations->avg(), 2);
    }

    protected function rate(int $numerator, int $denominator): ?float
    {
        if ($denominator <= 0) {
            return null;
        }

        return round(($numerator / $denominator) * 100, 2);
    }

    protected function hoursBetween(CarbonInterface|string $start, CarbonInterface|string $end): float
    {
        $startAt = $start instanceof CarbonInterface ? $start : Carbon::parse($start);
        $endAt = $end instanceof CarbonInterface ? $end : Carbon::parse($end);

        return round($startAt->floatDiffInHours($endAt), 2);
    }

    protected function entityMetadataValue(object $event, string $key): mixed
    {
        return data_get($event->metadata, $key);
    }
}
