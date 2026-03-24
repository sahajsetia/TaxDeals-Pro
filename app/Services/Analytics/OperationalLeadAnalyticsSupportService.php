<?php

namespace App\Services\Analytics;

use App\Models\Lead;
use App\Models\PlatformEvent;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class OperationalLeadAnalyticsSupportService
{
    public function leadsInWindow(?CarbonInterface $from = null, ?CarbonInterface $to = null, array $filters = []): Collection
    {
        return Lead::query()
            ->with(['serviceType', 'leadSource', 'cases.serviceType'])
            ->when($from, fn (Builder $query) => $query->where('created_at', '>=', $from))
            ->when($to, fn (Builder $query) => $query->where('created_at', '<=', $to))
            ->when($filters['service_line'] ?? null, fn (Builder $query, string $serviceLine) => $query->whereHas('serviceType', fn (Builder $builder) => $builder->where('slug', $serviceLine)))
            ->orderBy('created_at')
            ->get();
    }

    public function leadOutcomeRows(Collection $leads, ?CarbonInterface $from = null, ?CarbonInterface $to = null, array $filters = []): Collection
    {
        if ($leads->isEmpty()) {
            return collect();
        }

        $events = PlatformEvent::query()
            ->forEventTypes(['lead.created', 'lead.first_touch_logged', 'lead.converted'])
            ->inWindow($from, $to)
            ->forServiceLine($filters['service_line'] ?? null)
            ->forModule($filters['module'] ?? null)
            ->whereIn('entity_id', $leads->pluck('id'))
            ->orderBy('event_at')
            ->get()
            ->groupBy('entity_id');

        return $leads->map(function (Lead $lead) use ($events) {
            $leadEvents = $events->get($lead->id, collect());
            $createdAt = $lead->created_at ? Carbon::parse($lead->created_at) : null;
            $createdEvent = $leadEvents->firstWhere('event_type', 'lead.created');

            if (! $createdAt && $createdEvent?->event_at) {
                $createdAt = Carbon::parse($createdEvent->event_at);
            }

            $firstTouch = $leadEvents
                ->where('event_type', 'lead.first_touch_logged')
                ->first(fn (PlatformEvent $event) => ! $createdAt || Carbon::parse($event->event_at)->greaterThanOrEqualTo($createdAt));
            $converted = $leadEvents
                ->where('event_type', 'lead.converted')
                ->first(fn (PlatformEvent $event) => ! $createdAt || Carbon::parse($event->event_at)->greaterThanOrEqualTo($createdAt));

            $source = $this->sourceBucket($lead);

            return [
                'lead_id' => $lead->id,
                'lead' => $lead,
                'created_at' => $createdAt,
                'service_line_label' => $lead->serviceType?->name ?? 'Unknown Service',
                'service_line_key' => $lead->serviceType?->slug ?? 'unknown_service',
                'source_key' => $source['key'],
                'source_label' => $source['label'],
                'source_kind' => $source['kind'],
                'intake_type' => $this->intakeType($lead, $source),
                'first_touch_at' => $firstTouch?->event_at ? Carbon::parse($firstTouch->event_at) : null,
                'first_touch_hours' => $createdAt && $firstTouch?->event_at
                    ? round($createdAt->floatDiffInHours(Carbon::parse($firstTouch->event_at)), 2)
                    : null,
                'converted_at' => $converted?->event_at ? Carbon::parse($converted->event_at) : null,
                'converted' => (bool) $converted,
                'time_to_conversion_hours' => $createdAt && $converted?->event_at
                    ? round($createdAt->floatDiffInHours(Carbon::parse($converted->event_at)), 2)
                    : null,
            ];
        });
    }

    public function sourceBucket(Lead $lead): array
    {
        if ($lead->leadSource?->name) {
            return [
                'key' => 'lead_source:' . ($lead->leadSource->slug ?: str($lead->leadSource->name)->slug()->value()),
                'label' => $lead->leadSource->name,
                'kind' => 'lead_source',
            ];
        }

        $metadataSource = data_get($lead->metadata, 'source');
        if (is_string($metadataSource) && trim($metadataSource) !== '') {
            $label = trim($metadataSource);

            return [
                'key' => 'metadata_source:' . str($label)->slug()->value(),
                'label' => $label,
                'kind' => 'metadata_source',
            ];
        }

        $sourcePage = is_string($lead->source_page) ? trim($lead->source_page) : null;
        if ($sourcePage) {
            $path = parse_url($sourcePage, PHP_URL_PATH) ?: $sourcePage;
            $pathLabel = $this->sourcePathLabel($path);

            return [
                'key' => 'source_page:' . str($pathLabel)->slug()->value(),
                'label' => $pathLabel,
                'kind' => 'source_page',
            ];
        }

        return [
            'key' => 'unknown',
            'label' => 'Direct / Unknown',
            'kind' => 'unknown',
        ];
    }

    public function intakeType(Lead $lead, ?array $sourceBucket = null): string
    {
        $source = $sourceBucket ?? $this->sourceBucket($lead);
        $label = mb_strtolower($source['label'] ?? '');
        $path = mb_strtolower((string) (parse_url((string) $lead->source_page, PHP_URL_PATH) ?: $lead->source_page));

        if (str_contains($label, 'refund estimate') || str_contains($path, 'refund-estimate')) {
            return 'Refund Estimate';
        }

        if (str_contains($label, 'website api')) {
            return 'API Intake';
        }

        if (str_contains($label, 'website intake') || str_contains($path, 'get-started')) {
            return 'Guided Intake';
        }

        if (str_contains($path, '/intake/')) {
            return 'Direct Intake';
        }

        return 'Other / Unknown';
    }

    public function cohortGranularity(?string $windowKey = null): string
    {
        return $windowKey === 'all' ? 'monthly' : 'weekly';
    }

    public function cohortKey(?CarbonInterface $date, string $granularity): ?string
    {
        if (! $date) {
            return null;
        }

        $at = Carbon::parse($date);

        return $granularity === 'monthly'
            ? $at->copy()->startOfMonth()->toDateString()
            : $at->copy()->startOfWeek()->toDateString();
    }

    public function cohortLabel(?CarbonInterface $date, string $granularity): string
    {
        if (! $date) {
            return 'Unknown cohort';
        }

        $at = Carbon::parse($date);

        return $granularity === 'monthly'
            ? $at->format('M Y')
            : 'Week of ' . $at->copy()->startOfWeek()->format('M j');
    }

    public function confidence(int $sampleSize, int $mediumAt = 5, int $highAt = 12): array
    {
        if ($sampleSize >= $highAt) {
            return ['key' => 'high', 'label' => 'High Confidence', 'tone' => 'success'];
        }

        if ($sampleSize >= $mediumAt) {
            return ['key' => 'medium', 'label' => 'Medium Confidence', 'tone' => 'warning'];
        }

        return ['key' => 'low', 'label' => 'Low Confidence', 'tone' => 'neutral'];
    }

    public function serviceLineMixLabel(Collection $rows): string
    {
        return $rows
            ->countBy('service_line_label')
            ->sortDesc()
            ->take(2)
            ->map(fn (int $count, string $label) => $label . ' (' . $count . ')')
            ->implode(' • ');
    }

    private function sourcePathLabel(?string $path): string
    {
        $normalized = '/' . ltrim((string) $path, '/');

        return match (true) {
            $normalized === '/' => 'Homepage',
            str_contains($normalized, '/refund-estimate') => 'Refund Estimate Page',
            str_contains($normalized, '/get-started') => 'Guided Intake',
            str_contains($normalized, '/intake/') => 'Direct Intake Page',
            str_contains($normalized, '/contact') => 'Contact Page',
            str_contains($normalized, '/services') => 'Services Page',
            default => str(trim($normalized, '/'))->replace(['-', '/'], ' ')->headline()->value() ?: 'Direct / Unknown',
        };
    }
}
