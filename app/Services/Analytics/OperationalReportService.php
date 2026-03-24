<?php

namespace App\Services\Analytics;

use App\Models\OperationalReportSnapshot;
use App\Models\PlatformEvent;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class OperationalReportService
{
    public function __construct(
        private readonly CoreOperationalMetricsService $metrics,
        private readonly OperationalReportFeedService $feeds,
        private readonly OperationalMetricBenchmarkService $benchmarks,
        private readonly OperationalTrendSeriesService $trends,
        private readonly OperationalExceptionIntelligenceService $exceptions,
        private readonly OperationalFunnelAnalyticsService $funnels,
        private readonly OperationalOwnershipSegmentationService $ownership,
        private readonly OperationalSlaAgingService $slaAging,
        private readonly OperationalCapacityLoadService $capacityLoad,
        private readonly OperationalCohortAnalyticsService $cohorts,
        private readonly OperationalSourceAttributionService $sources,
        private readonly OperationalOutcomeCorrelationService $correlations,
    ) {
    }

    public function windowOptions(): array
    {
        return [
            '7d' => ['label' => 'Last 7 days', 'from' => now()->subDays(7)->startOfDay(), 'to' => now()->endOfDay()],
            '30d' => ['label' => 'Last 30 days', 'from' => now()->subDays(30)->startOfDay(), 'to' => now()->endOfDay()],
            '90d' => ['label' => 'Last 90 days', 'from' => now()->subDays(90)->startOfDay(), 'to' => now()->endOfDay()],
            'all' => ['label' => 'All time', 'from' => null, 'to' => now()->endOfDay()],
        ];
    }

    public function build(?string $window = '30d', int $feedLimit = 8, array $filters = []): array
    {
        $windowOptions = $this->windowOptions();
        $selectedKey = array_key_exists($window, $windowOptions) ? $window : '30d';
        $selectedWindow = $windowOptions[$selectedKey];
        $from = $selectedWindow['from'];
        $to = $selectedWindow['to'];
        $generatedAt = now();
        $normalizedFilters = $this->normalizeFilters($filters);

        $metrics = $this->metrics->summarize($from, $to, $normalizedFilters);
        $allTimeMetrics = $this->metrics->summarize(null, null, $normalizedFilters);
        $drilldowns = $this->feeds->summarize($from, $to, $feedLimit, $normalizedFilters);
        $benchmarks = $this->benchmarks->evaluate($metrics);
        $trends = $this->trends->summarize($from, $to, $normalizedFilters, $selectedKey);
        $exceptions = $this->exceptions->summarize($from, $to, $normalizedFilters, $benchmarks);
        $funnels = $this->funnels->summarize($from, $to, $normalizedFilters);
        $ownership = $this->ownership->summarize($from, $to, $normalizedFilters);
        $slaAging = $this->slaAging->summarize($from, $to, $normalizedFilters);
        $capacityLoad = $this->capacityLoad->summarize($normalizedFilters);
        $cohorts = $this->cohorts->summarize($from, $to, $normalizedFilters, $selectedKey);
        $sources = $this->sources->summarize($from, $to, $normalizedFilters);
        $correlations = $this->correlations->summarize($from, $to, $normalizedFilters);
        $latestEventAt = PlatformEvent::query()
            ->forServiceLine($normalizedFilters['service_line'])
            ->forModule($normalizedFilters['module'])
            ->latest('event_at')
            ->first()
            ?->event_at;

        return [
            'window' => $selectedKey,
            'window_options' => $windowOptions,
            'window_label' => $selectedWindow['label'],
            'window_start' => $from,
            'window_end' => $to,
            'generated_at' => $generatedAt,
            'latest_event_at' => $latestEventAt,
            'filters' => $normalizedFilters,
            'filter_options' => $this->filterOptions(),
            'metrics' => $metrics,
            'benchmarks' => $benchmarks,
            'all_time_metrics' => $allTimeMetrics,
            'drilldowns' => $drilldowns,
            'trends' => $trends,
            'exceptions' => $exceptions,
            'funnels' => $funnels,
            'ownership' => $ownership,
            'sla_aging' => $slaAging,
            'capacity_load' => $capacityLoad,
            'cohorts' => $cohorts,
            'sources' => $sources,
            'correlations' => $correlations,
            'summary_rows' => $this->summaryRows($metrics, $benchmarks, $selectedKey, $selectedWindow['label'], $generatedAt, $from, $to, $normalizedFilters),
        ];
    }

    public function exportPayload(array $report): array
    {
        return [
            'window' => [
                'key' => $report['window'],
                'label' => $report['window_label'],
                'from' => $this->serializeDate($report['window_start']),
                'to' => $this->serializeDate($report['window_end']),
            ],
            'filters' => $report['filters'] ?? $this->normalizeFilters([]),
            'generated_at' => $this->serializeDate($report['generated_at']),
            'latest_event_at' => $this->serializeDate($report['latest_event_at']),
            'metrics' => $report['metrics'],
            'benchmarks' => $report['benchmarks'] ?? [],
            'all_time_metrics' => $report['all_time_metrics'],
            'drilldowns' => $this->serializeValue($report['drilldowns']),
            'trends' => $this->serializeValue($report['trends'] ?? []),
            'exceptions' => $this->serializeValue($report['exceptions'] ?? []),
            'funnels' => $this->serializeValue($report['funnels'] ?? []),
            'ownership' => $this->serializeValue($report['ownership'] ?? []),
            'sla_aging' => $this->serializeValue($report['sla_aging'] ?? []),
            'capacity_load' => $this->serializeValue($report['capacity_load'] ?? []),
            'cohorts' => $this->serializeValue($report['cohorts'] ?? []),
            'sources' => $this->serializeValue($report['sources'] ?? []),
            'correlations' => $this->serializeValue($report['correlations'] ?? []),
            'summary_rows' => $report['summary_rows'],
        ];
    }

    public function captureSnapshot(array $report, ?User $capturedBy = null): OperationalReportSnapshot
    {
        return OperationalReportSnapshot::query()->create([
            'window_key' => $report['window'],
            'window_label' => $report['window_label'],
            'captured_by_user_id' => $capturedBy?->id,
            'captured_at' => now(),
            'generated_from' => $report['window_start'],
            'generated_to' => $report['window_end'],
            'latest_event_at' => $report['latest_event_at'],
            'report_payload' => $this->exportPayload($report),
        ]);
    }

    public function snapshotCsvRows(OperationalReportSnapshot $snapshot): array
    {
        return data_get($snapshot->report_payload, 'summary_rows', []);
    }

    public function reportFromSnapshot(OperationalReportSnapshot $snapshot): array
    {
        $payload = $snapshot->report_payload ?? [];

        return [
            'window' => data_get($payload, 'window.key', $snapshot->window_key),
            'window_options' => $this->windowOptions(),
            'window_label' => data_get($payload, 'window.label', $snapshot->window_label),
            'window_start' => $this->deserializeDate(data_get($payload, 'window.from')),
            'window_end' => $this->deserializeDate(data_get($payload, 'window.to')),
            'generated_at' => $this->deserializeDate(data_get($payload, 'generated_at')) ?: $snapshot->captured_at,
            'latest_event_at' => $this->deserializeDate(data_get($payload, 'latest_event_at')) ?: $snapshot->latest_event_at,
            'filters' => $this->normalizeFilters(data_get($payload, 'filters', [])),
            'filter_options' => $this->filterOptions(),
            'metrics' => data_get($payload, 'metrics', []),
            'benchmarks' => data_get($payload, 'benchmarks', []),
            'all_time_metrics' => data_get($payload, 'all_time_metrics', []),
            'drilldowns' => data_get($payload, 'drilldowns', []),
            'trends' => data_get($payload, 'trends', []),
            'exceptions' => data_get($payload, 'exceptions', []),
            'funnels' => data_get($payload, 'funnels', []),
            'ownership' => data_get($payload, 'ownership', []),
            'sla_aging' => data_get($payload, 'sla_aging', []),
            'capacity_load' => data_get($payload, 'capacity_load', []),
            'cohorts' => data_get($payload, 'cohorts', []),
            'sources' => data_get($payload, 'sources', []),
            'correlations' => data_get($payload, 'correlations', []),
            'summary_rows' => data_get($payload, 'summary_rows', []),
            'snapshot_id' => $snapshot->id,
            'snapshot_captured_at' => $snapshot->captured_at,
            'snapshot_captured_by' => $snapshot->capturedBy?->name,
        ];
    }

    public function compare(array $currentReport, array $baselineReport, string $baselineType = 'window'): array
    {
        $definitions = [
            'lead_conversion' => [
                ['key' => 'leads_created', 'label' => 'Leads Created', 'preference' => 'up'],
                ['key' => 'first_touch_completed', 'label' => 'First Touch Logged', 'preference' => 'up'],
                ['key' => 'conversions', 'label' => 'Conversions', 'preference' => 'up'],
                ['key' => 'conversion_rate', 'label' => 'Conversion Rate', 'preference' => 'up', 'suffix' => '%'],
                ['key' => 'avg_time_to_first_touch_hours', 'label' => 'Avg Time To First Touch', 'preference' => 'down', 'suffix' => 'h'],
                ['key' => 'avg_time_to_conversion_hours', 'label' => 'Avg Time To Conversion', 'preference' => 'down', 'suffix' => 'h'],
            ],
            'document_review' => [
                ['key' => 'uploads', 'label' => 'Uploads', 'preference' => null],
                ['key' => 'review_confirmed_count', 'label' => 'Confirmed Reviews', 'preference' => 'up'],
                ['key' => 'review_rejected_count', 'label' => 'Rejected Reviews', 'preference' => 'down'],
                ['key' => 'open_review_candidates', 'label' => 'Open Review Candidates', 'preference' => 'down'],
                ['key' => 'avg_review_resolution_hours', 'label' => 'Avg Review Resolution', 'preference' => 'down', 'suffix' => 'h'],
                ['key' => 'review_rejection_rate', 'label' => 'Rejection Rate', 'preference' => 'down', 'suffix' => '%'],
            ],
            'bookkeeping' => [
                ['key' => 'request_count', 'label' => 'Requests Logged', 'preference' => null],
                ['key' => 'reminder_count', 'label' => 'Reminder Actions', 'preference' => 'down'],
                ['key' => 'request_resolved_count', 'label' => 'Requests Resolved', 'preference' => 'up'],
                ['key' => 'upload_confirmed_count', 'label' => 'Upload Confirmed', 'preference' => 'up'],
                ['key' => 'upload_rejected_count', 'label' => 'Upload Rejected', 'preference' => 'down'],
                ['key' => 'month_closed_count', 'label' => 'Months Closed', 'preference' => 'up'],
            ],
            'portal_responsiveness' => [
                ['key' => 'messages_sent', 'label' => 'Staff Messages', 'preference' => null],
                ['key' => 'replies_received', 'label' => 'Client Replies', 'preference' => null],
                ['key' => 'avg_staff_response_hours', 'label' => 'Avg Staff Reply Time', 'preference' => 'down', 'suffix' => 'h'],
                ['key' => 'avg_client_response_hours', 'label' => 'Avg Client Reply Time', 'preference' => 'down', 'suffix' => 'h'],
                ['key' => 'awaiting_staff_response_count', 'label' => 'Awaiting Staff Response', 'preference' => 'down'],
                ['key' => 'awaiting_client_response_count', 'label' => 'Awaiting Client Response', 'preference' => 'down'],
            ],
        ];

        $groups = [];

        foreach ($definitions as $groupKey => $rows) {
            $groups[$groupKey] = [
                'key' => $groupKey,
                'label' => $this->headline($groupKey),
                'rows' => array_map(function (array $row) use ($currentReport, $baselineReport, $groupKey) {
                    $current = data_get($currentReport, 'metrics.' . $groupKey . '.' . $row['key']);
                    $baseline = data_get($baselineReport, 'metrics.' . $groupKey . '.' . $row['key']);

                    return [
                        'key' => $row['key'],
                        'label' => $row['label'],
                        'suffix' => $row['suffix'] ?? '',
                        'current' => $current,
                        'baseline' => $baseline,
                        'delta' => $this->delta($current, $baseline),
                        'delta_percent' => $this->deltaPercent($current, $baseline),
                        'direction' => $this->direction($current, $baseline),
                        'tone' => $this->deltaTone($current, $baseline, $row['preference'] ?? null),
                    ];
                }, $rows),
            ];
        }

        return [
            'baseline_type' => $baselineType,
            'baseline_label' => data_get($baselineReport, 'window_label', 'Comparison'),
            'baseline_window' => data_get($baselineReport, 'window'),
            'baseline_generated_at' => data_get($baselineReport, 'generated_at'),
            'baseline_snapshot_id' => data_get($baselineReport, 'snapshot_id'),
            'baseline_snapshot_captured_at' => data_get($baselineReport, 'snapshot_captured_at'),
            'baseline_filters' => data_get($baselineReport, 'filters', $this->normalizeFilters([])),
            'groups' => $groups,
        ];
    }

    public function filterOptions(): array
    {
        $serviceLines = PlatformEvent::query()
            ->whereNotNull('service_line')
            ->distinct()
            ->orderBy('service_line')
            ->pluck('service_line')
            ->mapWithKeys(fn ($value) => [$value => str($value)->replace('_', ' ')->headline()->value()])
            ->all();

        $modules = PlatformEvent::query()
            ->whereNotNull('module')
            ->distinct()
            ->orderBy('module')
            ->pluck('module')
            ->mapWithKeys(fn ($value) => [$value => str($value)->replace('_', ' ')->headline()->value()])
            ->all();

        return [
            'service_line' => $serviceLines,
            'module' => $modules,
        ];
    }

    private function summaryRows(
        array $metrics,
        array $benchmarks,
        string $windowKey,
        string $windowLabel,
        CarbonInterface $generatedAt,
        ?CarbonInterface $from,
        ?CarbonInterface $to,
        array $filters,
    ): array {
        $rows = [];

        foreach ($metrics as $groupKey => $groupMetrics) {
            foreach ($this->flatten($groupMetrics) as $metricKey => $value) {
                $benchmark = data_get($benchmarks, 'groups.' . $groupKey . '.lookup.' . $metricKey);
                $rows[] = [
                    'window_key' => $windowKey,
                    'window_label' => $windowLabel,
                    'metric_group' => $this->headline($groupKey),
                    'metric_key' => $metricKey,
                    'metric_label' => $this->headline($metricKey),
                    'value' => is_array($value) ? json_encode($value) : $value,
                    'generated_at' => $generatedAt->toIso8601String(),
                    'window_from' => $this->serializeDate($from),
                    'window_to' => $this->serializeDate($to),
                    'service_line_filter' => $filters['service_line'],
                    'module_filter' => $filters['module'],
                    'benchmark_state' => data_get($benchmark, 'state'),
                    'benchmark_target' => data_get($benchmark, 'target'),
                ];
            }
        }

        return $rows;
    }

    private function flatten(array $values, string $prefix = ''): array
    {
        $rows = [];

        foreach ($values as $key => $value) {
            $rowKey = $prefix === '' ? (string) $key : $prefix . '.' . $key;

            if (is_array($value)) {
                $rows += $this->flatten($value, $rowKey);
                continue;
            }

            $rows[$rowKey] = $value;
        }

        return $rows;
    }

    private function headline(string $value): string
    {
        return str($value)->replace('.', ' ')->replace('_', ' ')->headline()->value();
    }

    private function serializeValue(mixed $value): mixed
    {
        if ($value instanceof CarbonInterface) {
            return $value->toIso8601String();
        }

        if (is_array($value)) {
            return array_map(fn ($item) => $this->serializeValue($item), $value);
        }

        if ($value instanceof \Illuminate\Support\Collection) {
            return $value->map(fn ($item) => $this->serializeValue($item))->all();
        }

        return $value;
    }

    private function serializeDate(?CarbonInterface $value): ?string
    {
        return $value?->toIso8601String();
    }

    private function normalizeFilters(array $filters): array
    {
        $normalize = function (?string $value): ?string {
            return ($value === null || $value === '') ? null : $value;
        };

        return [
            'service_line' => $normalize($filters['service_line'] ?? null),
            'module' => $normalize($filters['module'] ?? null),
        ];
    }

    private function deserializeDate(?string $value): ?Carbon
    {
        return $value ? Carbon::parse($value) : null;
    }

    private function delta(mixed $current, mixed $baseline): ?float
    {
        if (! is_numeric($current) || ! is_numeric($baseline)) {
            return null;
        }

        return round((float) $current - (float) $baseline, 2);
    }

    private function deltaPercent(mixed $current, mixed $baseline): ?float
    {
        if (! is_numeric($current) || ! is_numeric($baseline)) {
            return null;
        }

        $baselineValue = (float) $baseline;

        if ($baselineValue == 0.0) {
            return null;
        }

        return round((((float) $current - $baselineValue) / $baselineValue) * 100, 2);
    }

    private function direction(mixed $current, mixed $baseline): string
    {
        if (! is_numeric($current) || ! is_numeric($baseline)) {
            return 'none';
        }

        $delta = (float) $current - (float) $baseline;

        if ($delta > 0) {
            return 'up';
        }

        if ($delta < 0) {
            return 'down';
        }

        return 'flat';
    }

    private function deltaTone(mixed $current, mixed $baseline, ?string $preference): string
    {
        $direction = $this->direction($current, $baseline);

        if ($direction === 'flat' || $direction === 'none') {
            return 'neutral';
        }

        if ($preference === null) {
            return 'info';
        }

        if (($preference === 'up' && $direction === 'up') || ($preference === 'down' && $direction === 'down')) {
            return 'success';
        }

        return 'danger';
    }
}
