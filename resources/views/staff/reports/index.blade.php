@php
    use Illuminate\Support\Carbon;

    $window = $report['window'];
    $windowOptions = $report['window_options'];
    $windowLabel = $report['window_label'];
    $metrics = $report['metrics'];
    $benchmarks = $report['benchmarks'];
    $allTimeMetrics = $report['all_time_metrics'];
    $drilldowns = $report['drilldowns'];
    $trendSeries = $report['trends'];
    $exceptionIntelligence = $report['exceptions'];
    $funnelAnalytics = $report['funnels'];
    $ownershipSegmentation = $report['ownership'] ?? [];
    $slaAging = $report['sla_aging'] ?? [];
    $capacityLoad = $report['capacity_load'] ?? [];
    $cohortAnalytics = $report['cohorts'] ?? [];
    $sourceAttribution = $report['sources'] ?? [];
    $outcomeCorrelations = $report['correlations'] ?? [];
    $latestEventAt = $report['latest_event_at'];
    $selectedFilters = $report['filters'];
    $filterOptions = $report['filter_options'];
    $leadMetrics = $metrics['lead_conversion'];
    $documentMetrics = $metrics['document_review'];
    $bookkeepingMetrics = $metrics['bookkeeping'];
    $portalMetrics = $metrics['portal_responsiveness'];
    $comparison = $comparison ?? null;
    $compareWindow = $compareWindow ?? null;
    $compareSnapshotId = $compareSnapshotId ?? null;
    $routeState = array_filter([
        'window' => $window,
        'service_line' => $selectedFilters['service_line'] ?? null,
        'module' => $selectedFilters['module'] ?? null,
    ]);
    $comparisonModeLabel = $comparison ? ($comparison['baseline_type'] === 'snapshot' ? 'Snapshot comparison' : 'Window comparison') : null;
    $comparisonBaselineLabel = $comparison
        ? ($comparison['baseline_type'] === 'snapshot'
            ? 'Snapshot #' . $comparison['baseline_snapshot_id'] . ' • ' . $comparison['baseline_label']
            : $comparison['baseline_label'])
        : null;
    $selectedFilterSummary = collect([
        ($selectedFilters['service_line'] ?? null)
            ? 'Service line: ' . str($selectedFilters['service_line'])->replace('_', ' ')->headline()->value()
            : null,
        ($selectedFilters['module'] ?? null)
            ? 'Module: ' . str($selectedFilters['module'])->replace('_', ' ')->headline()->value()
            : null,
    ])->filter()->implode(' • ');

    $formatMetric = function ($value, string $suffix = ''): string {
        if ($value === null || $value === '') {
            return '—';
        }

        if (is_float($value)) {
            $formatted = rtrim(rtrim(number_format($value, 2), '0'), '.');
            return $formatted . $suffix;
        }

        if (is_int($value)) {
            return number_format($value) . $suffix;
        }

        if (is_numeric($value)) {
            return number_format((float) $value, 2) . $suffix;
        }

        return (string) $value . $suffix;
    };

    $formatDelta = function ($value, string $suffix = '') use ($formatMetric): string {
        if ($value === null || $value === '') {
            return '—';
        }

        $prefix = (float) $value > 0 ? '+' : '';

        return $prefix . $formatMetric($value, $suffix);
    };

    $toneForRate = function (?float $rate): string {
        if ($rate === null) {
            return 'neutral';
        }

        if ($rate >= 75) {
            return 'success';
        }

        if ($rate >= 40) {
            return 'warning';
        }

        return 'danger';
    };

    $documentFeed = [
        'Uploads captured' => $documentMetrics['uploads'],
        'Open review candidates' => $documentMetrics['open_review_candidates'],
        'Oldest open review age' => $documentMetrics['oldest_open_review_age_hours'] !== null
            ? $formatMetric($documentMetrics['oldest_open_review_age_hours'], 'h')
            : '—',
    ];

    $bookkeepingFeed = [
        'Requests logged' => $bookkeepingMetrics['request_count'],
        'Reminder / chase actions' => $bookkeepingMetrics['reminder_count'],
        'Top reject reason' => $bookkeepingMetrics['review_friction_signals']['top_reject_reason']
            ? str($bookkeepingMetrics['review_friction_signals']['top_reject_reason'])->replace('_', ' ')->headline()->value()
            : '—',
    ];

    $portalFeed = [
        'Awaiting staff response' => $portalMetrics['awaiting_staff_response_count'],
        'Awaiting client response' => $portalMetrics['awaiting_client_response_count'],
        'Avg staff reply time' => $portalMetrics['avg_staff_response_hours'] !== null
            ? $formatMetric($portalMetrics['avg_staff_response_hours'], 'h')
            : '—',
    ];

    $benchmarkStateLabel = function (?string $state): string {
        return match ($state) {
            'healthy' => 'Healthy',
            'watch' => 'Watch',
            'off_target' => 'Off Target',
            default => 'No Data',
        };
    };

    $trendDeltaLabel = function ($delta): string {
        if ($delta === null) {
            return 'No prior bucket';
        }

        if ($delta > 0) {
            return '+' . $delta . ' vs prior';
        }

        if ($delta < 0) {
            return (string) $delta . ' vs prior';
        }

        return 'Flat vs prior';
    };

    $agingBandLabel = function (?string $band): string {
        return match ($band) {
            'healthy' => 'Healthy',
            'watch' => 'Watch',
            'overdue' => 'Overdue',
            default => 'No Data',
        };
    };

    $loadStateLabel = function (?string $state): string {
        return match ($state) {
            'high_load' => 'High Load',
            'balanced' => 'Balanced',
            'low_load' => 'Low Load',
            default => 'No Data',
        };
    };

    $confidenceLabel = function (?array $confidence): string {
        return data_get($confidence, 'label', 'Low Confidence');
    };

    $confidenceTone = function (?array $confidence): string {
        return data_get($confidence, 'tone', 'neutral');
    };

    $sourceKindLabel = function (?string $kind): string {
        return match ($kind) {
            'lead_source' => 'Explicit source',
            'metadata_source' => 'Metadata source',
            'source_page' => 'Source-page fallback',
            default => 'Unknown / fallback',
        };
    };

    $qualityToneLabel = function (?string $tone): string {
        return match ($tone) {
            'success' => 'Stronger mix',
            'danger' => 'Higher friction',
            'warning' => 'Mixed',
            default => 'Limited data',
        };
    };
@endphp

<x-layouts.staff>
    <div class="backend-page">
        <div class="backend-page-header">
            <div>
                <p class="backend-page-kicker">Operational Intelligence</p>
                <h1 class="backend-page-title">Reports & Metrics</h1>
                <p class="backend-page-subtitle">
                    Read-only KPI surface built on normalized platform events. This view is intended for operational visibility only.
                </p>
            </div>

            <div class="backend-toolbar">
                <x-backend.badge tone="info">{{ $windowLabel }}</x-backend.badge>
                @if($selectedFilterSummary)
                    <x-backend.badge tone="review">{{ $selectedFilterSummary }}</x-backend.badge>
                @endif
                <x-backend.badge tone="neutral">
                    Latest event {{ $latestEventAt ? Carbon::parse($latestEventAt)->diffForHumans() : 'not captured yet' }}
                </x-backend.badge>
                <a href="{{ route('staff.reports.export', array_merge(['format' => 'json'], $routeState)) }}" class="backend-button-secondary text-xs">Export JSON</a>
                <a href="{{ route('staff.reports.export', array_merge(['format' => 'csv'], $routeState)) }}" class="backend-button-ghost text-xs">Export CSV</a>
                <form method="POST" action="{{ route('staff.reports.snapshots.store') }}">
                    @csrf
                    <input type="hidden" name="window" value="{{ $window }}">
                    <input type="hidden" name="service_line" value="{{ $selectedFilters['service_line'] ?? '' }}">
                    <input type="hidden" name="module" value="{{ $selectedFilters['module'] ?? '' }}">
                    <button type="submit" class="backend-button-primary text-xs">Capture Snapshot</button>
                </form>
            </div>
        </div>

        @if (session('success'))
            <div class="rounded-2xl border border-emerald-700/50 bg-emerald-900/20 px-4 py-3 text-sm text-emerald-200">
                {{ session('success') }}
            </div>
        @endif

        <x-backend.panel title="Filters & Segmentation" subtitle="Narrow current KPIs, drill-downs, exports, and snapshots by event-backed service line and module.">
            <form method="GET" action="{{ route('staff.reports.index') }}" class="grid gap-4 lg:grid-cols-[1fr_1fr_auto] lg:items-end">
                <input type="hidden" name="window" value="{{ $window }}">
                @if($compareWindow)
                    <input type="hidden" name="compare_window" value="{{ $compareWindow }}">
                @endif
                @if($compareSnapshotId)
                    <input type="hidden" name="compare_snapshot" value="{{ $compareSnapshotId }}">
                @endif

                <label class="space-y-2">
                    <span class="text-sm font-medium text-white">Service line</span>
                    <select name="service_line" class="backend-select">
                        <option value="">All service lines</option>
                        @foreach($filterOptions['service_line'] as $value => $label)
                            <option value="{{ $value }}" @selected(($selectedFilters['service_line'] ?? null) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="space-y-2">
                    <span class="text-sm font-medium text-white">Module</span>
                    <select name="module" class="backend-select">
                        <option value="">All modules</option>
                        @foreach($filterOptions['module'] as $value => $label)
                            <option value="{{ $value }}" @selected(($selectedFilters['module'] ?? null) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>

                <div class="flex flex-wrap gap-2">
                    <button type="submit" class="backend-button-primary text-xs">Apply Filters</button>
                    <a href="{{ route('staff.reports.index', ['window' => $window]) }}" class="backend-button-ghost text-xs" wire:navigate>Clear</a>
                </div>
            </form>
        </x-backend.panel>

        <div class="backend-tabs">
            @foreach($windowOptions as $key => $option)
                <a
                    href="{{ route('staff.reports.index', array_merge(['window' => $key], array_filter([
                        'service_line' => $selectedFilters['service_line'] ?? null,
                        'module' => $selectedFilters['module'] ?? null,
                        'compare_window' => $compareWindow,
                        'compare_snapshot' => $compareSnapshotId,
                    ]))) }}"
                    class="{{ $window === $key ? 'backend-tab backend-tab-active' : 'backend-tab' }}"
                    wire:navigate
                >
                    {{ $option['label'] }}
                </a>
            @endforeach
        </div>

        <x-backend.panel title="Comparison" subtitle="Compare the current live window against another live window or one saved snapshot.">
            <div class="space-y-4">
                <div class="flex flex-wrap items-center gap-2">
                    <x-backend.badge tone="info">Current {{ $windowLabel }}</x-backend.badge>
                    @if($comparison)
                        <x-backend.badge tone="review">{{ $comparisonModeLabel }}</x-backend.badge>
                        <x-backend.badge tone="neutral">{{ $comparisonBaselineLabel }}</x-backend.badge>
                        @if(!empty($comparison['baseline_filters']['service_line']) || !empty($comparison['baseline_filters']['module']))
                            <x-backend.badge tone="warning">
                                {{ collect([
                                    !empty($comparison['baseline_filters']['service_line']) ? 'Service line: ' . str($comparison['baseline_filters']['service_line'])->replace('_', ' ')->headline()->value() : null,
                                    !empty($comparison['baseline_filters']['module']) ? 'Module: ' . str($comparison['baseline_filters']['module'])->replace('_', ' ')->headline()->value() : null,
                                ])->filter()->implode(' • ') }}
                            </x-backend.badge>
                        @endif
                        <a href="{{ route('staff.reports.index', $routeState) }}" class="backend-button-ghost text-xs">Clear Comparison</a>
                    @else
                        <x-backend.badge tone="neutral">No comparison selected</x-backend.badge>
                    @endif
                </div>

                <div class="space-y-2">
                    <p class="text-sm font-medium text-white">Compare against another live window</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach($windowOptions as $key => $option)
                            @continue($key === $window)
                            <a
                                href="{{ route('staff.reports.index', array_merge($routeState, ['compare_window' => $key])) }}"
                                class="{{ $compareWindow === $key && ! $compareSnapshotId ? 'backend-button-primary text-xs' : 'backend-button-secondary text-xs' }}"
                                wire:navigate
                            >
                                {{ $option['label'] }}
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </x-backend.panel>

        @if($comparison)
            <div class="grid gap-6 xl:grid-cols-2">
                @foreach($comparison['groups'] as $group)
                    <x-backend.panel :title="$group['label'] . ' Deltas'" subtitle="Current selected window versus the chosen baseline.">
                        <div class="space-y-3">
                            @foreach($group['rows'] as $row)
                                <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-4">
                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                        <p class="text-sm font-medium text-white">{{ $row['label'] }}</p>
                                        <x-backend.badge :tone="$row['tone']">
                                            {{ match($row['direction']) {
                                                'up' => 'Up',
                                                'down' => 'Down',
                                                'flat' => 'No change',
                                                default => 'N/A',
                                            } }}
                                        </x-backend.badge>
                                    </div>
                                    <div class="mt-3 grid gap-3 md:grid-cols-3">
                                        <div class="rounded-2xl border border-slate-700/60 bg-slate-900/50 px-3 py-3">
                                            <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Current</p>
                                            <p class="mt-1 text-sm font-semibold text-white">{{ $formatMetric($row['current'], $row['suffix']) }}</p>
                                        </div>
                                        <div class="rounded-2xl border border-slate-700/60 bg-slate-900/50 px-3 py-3">
                                            <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Baseline</p>
                                            <p class="mt-1 text-sm font-semibold text-white">{{ $formatMetric($row['baseline'], $row['suffix']) }}</p>
                                        </div>
                                        <div class="rounded-2xl border border-slate-700/60 bg-slate-900/50 px-3 py-3">
                                            <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Delta</p>
                                            <p class="mt-1 text-sm font-semibold text-white">{{ $formatDelta($row['delta'], $row['suffix']) }}</p>
                                            <p class="mt-1 text-xs backend-muted">
                                                {{ $row['delta_percent'] !== null ? $formatDelta($row['delta_percent'], '%') : 'Percent change unavailable' }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </x-backend.panel>
                @endforeach
            </div>
        @endif

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
            @foreach($benchmarks['overview'] as $overview)
                <x-backend.stat :label="$overview['label'] . ' Target Band'" :value="$benchmarkStateLabel($overview['state'])" :tone="$overview['tone']">
                    <x-slot:detail>{{ $overview['summary'] }}</x-slot:detail>
                </x-backend.stat>
            @endforeach
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
            <x-backend.stat
                label="Lead Conversion Rate"
                :value="$leadMetrics['conversion_rate'] !== null ? $formatMetric($leadMetrics['conversion_rate'], '%') : '—'"
                :tone="$toneForRate($leadMetrics['conversion_rate'])"
            >
                <x-slot:detail>{{ $leadMetrics['conversions'] }} conversions from {{ $leadMetrics['leads_created'] }} leads.</x-slot:detail>
            </x-backend.stat>

            <x-backend.stat
                label="Document Reviews"
                :value="$documentMetrics['review_outcome_count']"
                :tone="$documentMetrics['review_outcome_count'] > 0 ? 'review' : 'neutral'"
            >
                <x-slot:detail>{{ $documentMetrics['review_confirmed_count'] }} confirmed, {{ $documentMetrics['review_rejected_count'] }} rejected.</x-slot:detail>
            </x-backend.stat>

            <x-backend.stat
                label="Bookkeeping Months Closed"
                :value="$bookkeepingMetrics['month_closed_count']"
                :tone="$bookkeepingMetrics['month_closed_count'] > 0 ? 'success' : 'neutral'"
            >
                <x-slot:detail>{{ $bookkeepingMetrics['request_count'] }} requests and {{ $bookkeepingMetrics['reminder_count'] }} reminder actions logged.</x-slot:detail>
            </x-backend.stat>

            <x-backend.stat
                label="Portal Responsiveness"
                :value="$portalMetrics['avg_staff_response_hours'] !== null ? $formatMetric($portalMetrics['avg_staff_response_hours'], 'h') : '—'"
                :tone="$portalMetrics['avg_staff_response_hours'] !== null && $portalMetrics['avg_staff_response_hours'] <= 24 ? 'success' : 'warning'"
            >
                <x-slot:detail>{{ $portalMetrics['messages_sent'] }} staff messages and {{ $portalMetrics['replies_received'] }} client replies captured.</x-slot:detail>
            </x-backend.stat>
        </div>

        <div class="grid gap-6 xl:grid-cols-2">
            <x-backend.panel title="Lead Conversion KPIs" subtitle="Event-derived conversion throughput and timing.">
                <div class="grid gap-3 md:grid-cols-2">
                    <x-backend.stat label="Leads Created" :value="$leadMetrics['leads_created']" />
                    <x-backend.stat label="First Touch Logged" :value="$leadMetrics['first_touch_completed']" tone="ai" />
                    <x-backend.stat label="First Touch Completion Rate" :value="$leadMetrics['first_touch_completion_rate'] !== null ? $formatMetric($leadMetrics['first_touch_completion_rate'], '%') : '—'" :tone="$toneForRate($leadMetrics['first_touch_completion_rate'])" />
                    <x-backend.stat label="Conversions" :value="$leadMetrics['conversions']" tone="success" />
                    <x-backend.stat label="Avg Time To First Touch" :value="$leadMetrics['avg_time_to_first_touch_hours'] !== null ? $formatMetric($leadMetrics['avg_time_to_first_touch_hours'], 'h') : '—'" />
                    <x-backend.stat label="Avg Time To Conversion" :value="$leadMetrics['avg_time_to_conversion_hours'] !== null ? $formatMetric($leadMetrics['avg_time_to_conversion_hours'], 'h') : '—'" />
                </div>

                <div class="backend-panel-subtle">
                    <p class="text-sm font-medium text-white">Metric notes</p>
                    <p class="mt-1 text-sm backend-muted">Timing metrics only use leads where both creation and downstream event timestamps exist in `platform_events`.</p>
                </div>

                <div class="space-y-2">
                    <p class="text-sm font-medium text-white">Target bands</p>
                    @foreach($benchmarks['groups']['lead_conversion']['rows'] as $row)
                        <div class="flex items-center justify-between rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                            <div>
                                <p class="text-sm text-slate-200">{{ $row['label'] }}</p>
                                <p class="mt-1 text-xs backend-muted">{{ $row['target'] }}</p>
                            </div>
                            <x-backend.badge :tone="$row['tone']">{{ $benchmarkStateLabel($row['state']) }}</x-backend.badge>
                        </div>
                    @endforeach
                </div>
            </x-backend.panel>

            <x-backend.panel title="Document Review KPIs" subtitle="Upload and review throughput from current review-confirmation loops.">
                <div class="grid gap-3 md:grid-cols-2">
                    <x-backend.stat label="Uploads" :value="$documentMetrics['uploads']" tone="info" />
                    <x-backend.stat label="Confirmed Reviews" :value="$documentMetrics['review_confirmed_count']" tone="success" />
                    <x-backend.stat label="Rejected Reviews" :value="$documentMetrics['review_rejected_count']" tone="danger" />
                    <x-backend.stat label="Open Review Candidates" :value="$documentMetrics['open_review_candidates']" tone="warning" />
                    <x-backend.stat label="Avg Review Resolution" :value="$documentMetrics['avg_review_resolution_hours'] !== null ? $formatMetric($documentMetrics['avg_review_resolution_hours'], 'h') : '—'" />
                    <x-backend.stat label="Rejection Rate" :value="$documentMetrics['review_rejection_rate'] !== null ? $formatMetric($documentMetrics['review_rejection_rate'], '%') : '—'" :tone="$toneForRate($documentMetrics['review_rejection_rate'] !== null ? 100 - $documentMetrics['review_rejection_rate'] : null)" />
                </div>

                <div class="backend-panel-subtle">
                    <p class="text-sm font-medium text-white">Oldest unresolved review</p>
                    <p class="mt-1 text-sm backend-muted">
                        {{ $documentMetrics['oldest_open_review_age_hours'] !== null ? $formatMetric($documentMetrics['oldest_open_review_age_hours'], 'h since upload') : 'No unresolved review candidates in the selected window.' }}
                    </p>
                </div>

                <div class="space-y-2">
                    <p class="text-sm font-medium text-white">Target bands</p>
                    @foreach($benchmarks['groups']['document_review']['rows'] as $row)
                        <div class="flex items-center justify-between rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                            <div>
                                <p class="text-sm text-slate-200">{{ $row['label'] }}</p>
                                <p class="mt-1 text-xs backend-muted">{{ $row['target'] }}</p>
                            </div>
                            <x-backend.badge :tone="$row['tone']">{{ $benchmarkStateLabel($row['state']) }}</x-backend.badge>
                        </div>
                    @endforeach
                </div>
            </x-backend.panel>
        </div>

        <div class="grid gap-6 xl:grid-cols-2">
            <x-backend.panel title="Bookkeeping KPIs" subtitle="Request-loop, upload-review, and close discipline for monthly bookkeeping work.">
                <div class="grid gap-3 md:grid-cols-2">
                    <x-backend.stat label="Requests Logged" :value="$bookkeepingMetrics['request_count']" tone="info" />
                    <x-backend.stat label="Reminder Actions" :value="$bookkeepingMetrics['reminder_count']" tone="warning" />
                    <x-backend.stat label="Requests Resolved" :value="$bookkeepingMetrics['request_resolved_count']" tone="success" />
                    <x-backend.stat label="Upload Confirmed" :value="$bookkeepingMetrics['upload_confirmed_count']" tone="success" />
                    <x-backend.stat label="Upload Rejected" :value="$bookkeepingMetrics['upload_rejected_count']" tone="danger" />
                    <x-backend.stat label="Months Closed" :value="$bookkeepingMetrics['month_closed_count']" tone="review" />
                </div>

                <div class="backend-panel-subtle">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-sm font-medium text-white">Review friction signals</p>
                        <x-backend.badge :tone="$bookkeepingMetrics['review_friction_signals']['high_rejection_volume'] ? 'danger' : 'neutral'">
                            {{ $bookkeepingMetrics['review_friction_signals']['high_rejection_volume'] ? 'High rejection volume' : 'Stable review volume' }}
                        </x-backend.badge>
                    </div>
                    <div class="mt-3 space-y-2 text-sm backend-muted">
                        <p>Reminders per request: {{ $bookkeepingMetrics['reminders_per_request'] !== null ? $formatMetric($bookkeepingMetrics['reminders_per_request']) : '—' }}</p>
                        <p>Upload rejection rate: {{ $bookkeepingMetrics['upload_rejection_rate'] !== null ? $formatMetric($bookkeepingMetrics['upload_rejection_rate'], '%') : '—' }}</p>
                        <p>Top reject reason: {{ $bookkeepingMetrics['review_friction_signals']['top_reject_reason'] ? str($bookkeepingMetrics['review_friction_signals']['top_reject_reason'])->replace('_', ' ')->headline()->value() : '—' }}</p>
                    </div>
                </div>

                <div class="space-y-2">
                    <p class="text-sm font-medium text-white">Reject reason breakdown</p>
                    @forelse($bookkeepingMetrics['reject_reason_breakdown'] as $reason => $count)
                        <div class="flex items-center justify-between rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                            <span class="text-sm text-slate-200">{{ str($reason)->replace('_', ' ')->headline() }}</span>
                            <span class="text-sm font-mono backend-muted">{{ $count }}</span>
                        </div>
                    @empty
                        <x-backend.empty-state title="No bookkeeping reject reasons yet" copy="Reject reason counts will appear here as bookkeeping upload reviews accumulate." />
                    @endforelse
                </div>

                <div class="space-y-2">
                    <p class="text-sm font-medium text-white">Target bands</p>
                    @foreach($benchmarks['groups']['bookkeeping']['rows'] as $row)
                        <div class="flex items-center justify-between rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                            <div>
                                <p class="text-sm text-slate-200">{{ $row['label'] }}</p>
                                <p class="mt-1 text-xs backend-muted">{{ $row['target'] }}</p>
                            </div>
                            <x-backend.badge :tone="$row['tone']">{{ $benchmarkStateLabel($row['state']) }}</x-backend.badge>
                        </div>
                    @endforeach
                </div>
            </x-backend.panel>

            <x-backend.panel title="Portal Responsiveness KPIs" subtitle="Read-only communication responsiveness from staff/client message turns.">
                <div class="grid gap-3 md:grid-cols-2">
                    <x-backend.stat label="Staff Messages" :value="$portalMetrics['messages_sent']" tone="info" />
                    <x-backend.stat label="Client Replies" :value="$portalMetrics['replies_received']" tone="review" />
                    <x-backend.stat label="Avg Staff Reply Time" :value="$portalMetrics['avg_staff_response_hours'] !== null ? $formatMetric($portalMetrics['avg_staff_response_hours'], 'h') : '—'" />
                    <x-backend.stat label="Avg Client Reply Time" :value="$portalMetrics['avg_client_response_hours'] !== null ? $formatMetric($portalMetrics['avg_client_response_hours'], 'h') : '—'" />
                    <x-backend.stat label="Awaiting Staff Response" :value="$portalMetrics['awaiting_staff_response_count']" tone="warning" />
                    <x-backend.stat label="Awaiting Client Response" :value="$portalMetrics['awaiting_client_response_count']" tone="neutral" />
                </div>

                <div class="backend-panel-subtle">
                    <p class="text-sm font-medium text-white">Metric notes</p>
                    <p class="mt-1 text-sm backend-muted">Response timing is derived from turn-based case/lead message events, without workflow mutation or AI interpretation.</p>
                </div>

                <div class="space-y-2">
                    <p class="text-sm font-medium text-white">Target bands</p>
                    @foreach($benchmarks['groups']['portal_responsiveness']['rows'] as $row)
                        <div class="flex items-center justify-between rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                            <div>
                                <p class="text-sm text-slate-200">{{ $row['label'] }}</p>
                                <p class="mt-1 text-xs backend-muted">{{ $row['target'] }}</p>
                            </div>
                            <x-backend.badge :tone="$row['tone']">{{ $benchmarkStateLabel($row['state']) }}</x-backend.badge>
                        </div>
                    @endforeach
                </div>
            </x-backend.panel>
        </div>

        <div class="backend-page-header">
            <div>
                <p class="backend-page-kicker">Trend Series</p>
                <h2 class="backend-page-title text-2xl">Sparkline-Ready History</h2>
                <p class="backend-page-subtitle">
                    Event-count series for the selected window and filters. Granularity: {{ str($trendSeries['granularity'] ?? 'daily')->headline() }}.
                </p>
            </div>
        </div>

        <div class="grid gap-6 xl:grid-cols-2">
            @foreach($trendSeries['groups'] as $group)
                <x-backend.panel :title="$group['label']" subtitle="Reusable trend rows from the same event-backed reporting window.">
                    <div class="space-y-3">
                        @forelse($group['series'] as $series)
                            @php
                                $recentPoints = collect($series['points'])->slice(-6)->values();
                            @endphp
                            <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-4">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <x-backend.badge :tone="$series['tone']">{{ $series['label'] }}</x-backend.badge>
                                    <span class="text-xs backend-muted">{{ $trendDeltaLabel($series['delta']) }}</span>
                                </div>
                                <div class="mt-3 grid gap-3 md:grid-cols-3">
                                    <div>
                                        <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Total</p>
                                        <p class="mt-1 text-sm font-semibold text-white">{{ $series['total'] }}</p>
                                    </div>
                                    <div>
                                        <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Latest bucket</p>
                                        <p class="mt-1 text-sm font-semibold text-white">{{ $series['latest'] }}</p>
                                    </div>
                                    <div>
                                        <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Recent history</p>
                                        <p class="mt-1 text-sm text-slate-200">
                                            {{ $recentPoints->map(fn ($point) => $point['label'] . ': ' . $point['value'])->implode(' / ') ?: 'No recent history' }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <x-backend.empty-state title="No trend rows in this window" copy="Trend history will appear here once matching events exist for the selected filters." />
                        @endforelse
                    </div>
                </x-backend.panel>
            @endforeach
        </div>

        <div class="backend-page-header">
            <div>
                <p class="backend-page-kicker">Exception Intelligence</p>
                <h2 class="backend-page-title text-2xl">Repeated Friction & Aged Queues</h2>
                <p class="backend-page-subtitle">
                    Conservative exception panels derived from repeated reject reasons, unresolved items, chase pressure, and off-target benchmark states.
                </p>
            </div>
        </div>

        <div class="grid gap-6 xl:grid-cols-3">
            <x-backend.panel title="Repeated Rejection Patterns" subtitle="Top reject reasons from current document and bookkeeping review loops.">
                <div class="space-y-4">
                    <div class="space-y-2">
                        <p class="text-sm font-medium text-white">Document review</p>
                        @forelse($exceptionIntelligence['document_rejection_patterns'] as $row)
                            <div class="flex items-center justify-between rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                                <span class="text-sm text-slate-200">{{ $row['reason'] }}</span>
                                <span class="text-sm font-mono backend-muted">{{ $row['count'] }}</span>
                            </div>
                        @empty
                            <x-backend.empty-state title="No document rejection clusters" copy="Repeated document reject reasons will surface here when they appear in the selected window." />
                        @endforelse
                    </div>

                    <div class="space-y-2">
                        <p class="text-sm font-medium text-white">Bookkeeping uploads</p>
                        @forelse($exceptionIntelligence['bookkeeping_rejection_patterns'] as $row)
                            <div class="flex items-center justify-between rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                                <span class="text-sm text-slate-200">{{ $row['reason'] }}</span>
                                <span class="text-sm font-mono backend-muted">{{ $row['count'] }}</span>
                            </div>
                        @empty
                            <x-backend.empty-state title="No bookkeeping rejection clusters" copy="Repeated bookkeeping reject reasons will surface here when they appear in the selected window." />
                        @endforelse
                    </div>
                </div>
            </x-backend.panel>

            <x-backend.panel title="Aging & Unresolved Work" subtitle="Oldest open document review items and bookkeeping requests that remain unresolved.">
                <div class="space-y-4">
                    <div class="space-y-2">
                        <p class="text-sm font-medium text-white">Oldest unresolved document reviews</p>
                        @forelse($exceptionIntelligence['oldest_unresolved_reviews'] as $row)
                            <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                                <p class="text-sm font-medium text-white">{{ $row['document_name'] }}</p>
                                <p class="mt-1 text-xs backend-muted">
                                    {{ $row['case_number'] ? 'Case ' . $row['case_number'] . ' • ' : '' }}{{ $formatMetric($row['age_hours'], 'h open') }}
                                </p>
                            </div>
                        @empty
                            <x-backend.empty-state title="No unresolved document reviews" copy="Open document review aging will appear here when uploads remain unresolved." />
                        @endforelse
                    </div>

                    <div class="space-y-2">
                        <p class="text-sm font-medium text-white">Oldest unresolved bookkeeping requests</p>
                        @forelse($exceptionIntelligence['oldest_unresolved_bookkeeping_requests'] as $row)
                            <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                                <p class="text-sm font-medium text-white">{{ $row['case_number'] }} • {{ $row['item_label'] }}</p>
                                <p class="mt-1 text-xs backend-muted">
                                    {{ ($row['period_label'] ?: 'Period unspecified') . ' • ' . $formatMetric($row['age_hours'], 'h open') . ' • ' . $row['reminder_count'] . ' reminders' }}
                                </p>
                            </div>
                        @empty
                            <x-backend.empty-state title="No unresolved bookkeeping request aging" copy="Aged bookkeeping request items will appear here when open request loops remain unresolved." />
                        @endforelse
                    </div>
                </div>
            </x-backend.panel>

            <x-backend.panel title="Pressure & Off-Target Clusters" subtitle="Repeated chase pressure and metrics that are persistently outside their target bands.">
                <div class="space-y-4">
                    <div class="space-y-2">
                        <p class="text-sm font-medium text-white">Chase pressure</p>
                        @forelse($exceptionIntelligence['chase_pressure_clusters'] as $row)
                            <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                                <p class="text-sm font-medium text-white">{{ $row['case_number'] }} • {{ $row['item_label'] }}</p>
                                <p class="mt-1 text-xs backend-muted">
                                    {{ ($row['period_label'] ?: 'Period unspecified') . ' • ' . $row['reminder_count'] . ' reminders • latest ' . $row['latest_event_at']->diffForHumans() }}
                                </p>
                            </div>
                        @empty
                            <x-backend.empty-state title="No chase clusters" copy="Repeated reminder pressure will appear here once the same bookkeeping requests are chased multiple times." />
                        @endforelse
                    </div>

                    <div class="space-y-2">
                        <p class="text-sm font-medium text-white">Off-target benchmark areas</p>
                        @forelse($exceptionIntelligence['off_target_benchmarks'] as $row)
                            <div class="flex items-center justify-between rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                                <div>
                                    <p class="text-sm font-medium text-white">{{ $row['group'] }} • {{ $row['metric'] }}</p>
                                    <p class="mt-1 text-xs backend-muted">{{ $row['target'] }}</p>
                                </div>
                                <x-backend.badge :tone="$row['tone']">{{ $benchmarkStateLabel($row['state']) }}</x-backend.badge>
                            </div>
                        @empty
                            <x-backend.empty-state title="No off-target benchmark clusters" copy="Watch/off-target benchmark areas will appear here when current KPI bands show repeated friction." />
                        @endforelse
                    </div>
                </div>
            </x-backend.panel>
        </div>

        <div class="backend-page-header">
            <div>
                <p class="backend-page-kicker">Funnels & Timing</p>
                <h2 class="backend-page-title text-2xl">Progression, Drop-Offs, and Stage Timing</h2>
                <p class="backend-page-subtitle">
                    Funnel counts and timing only where explicit start/end stage events exist in the current event model.
                </p>
            </div>
        </div>

        <div class="grid gap-6 xl:grid-cols-2">
            <x-backend.panel title="Lead Funnel" subtitle="Created, first-touch, and conversion progression with timing and drop-off visibility.">
                <div class="grid gap-3 md:grid-cols-3">
                    <x-backend.stat label="Created" :value="$funnelAnalytics['lead_flow']['stages']['created']" tone="info" />
                    <x-backend.stat label="First Touch" :value="$funnelAnalytics['lead_flow']['stages']['first_touch']" tone="ai" />
                    <x-backend.stat label="Converted" :value="$funnelAnalytics['lead_flow']['stages']['converted']" tone="success" />
                </div>
                <div class="space-y-2">
                    <div class="flex items-center justify-between rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                        <span class="text-sm text-slate-200">Created → First Touch</span>
                        <span class="text-sm font-mono backend-muted">{{ $funnelAnalytics['lead_flow']['rates']['created_to_first_touch'] !== null ? $formatMetric($funnelAnalytics['lead_flow']['rates']['created_to_first_touch'], '%') : '—' }}</span>
                    </div>
                    <div class="flex items-center justify-between rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                        <span class="text-sm text-slate-200">First Touch → Conversion</span>
                        <span class="text-sm font-mono backend-muted">{{ $funnelAnalytics['lead_flow']['rates']['first_touch_to_conversion'] !== null ? $formatMetric($funnelAnalytics['lead_flow']['rates']['first_touch_to_conversion'], '%') : '—' }}</span>
                    </div>
                    <div class="flex items-center justify-between rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                        <span class="text-sm text-slate-200">Avg Created → Conversion</span>
                        <span class="text-sm font-mono backend-muted">{{ $funnelAnalytics['lead_flow']['timings']['created_to_conversion_hours'] !== null ? $formatMetric($funnelAnalytics['lead_flow']['timings']['created_to_conversion_hours'], 'h') : '—' }}</span>
                    </div>
                    <div class="flex items-center justify-between rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                        <span class="text-sm text-slate-200">Drop-off: Created without first touch</span>
                        <span class="text-sm font-mono backend-muted">{{ $funnelAnalytics['lead_flow']['drop_offs']['created_without_first_touch'] }}</span>
                    </div>
                </div>
            </x-backend.panel>

            <x-backend.panel title="Document Review Funnel" subtitle="Upload-to-review progression, outcome share, and review timing.">
                <div class="grid gap-3 md:grid-cols-4">
                    <x-backend.stat label="Uploaded" :value="$funnelAnalytics['document_flow']['stages']['uploaded']" tone="info" />
                    <x-backend.stat label="Confirmed" :value="$funnelAnalytics['document_flow']['stages']['confirmed']" tone="success" />
                    <x-backend.stat label="Rejected" :value="$funnelAnalytics['document_flow']['stages']['rejected']" tone="danger" />
                    <x-backend.stat label="Pending" :value="$funnelAnalytics['document_flow']['stages']['pending']" tone="warning" />
                </div>
                <div class="space-y-2">
                    <div class="flex items-center justify-between rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                        <span class="text-sm text-slate-200">Upload → Review</span>
                        <span class="text-sm font-mono backend-muted">{{ $funnelAnalytics['document_flow']['rates']['upload_to_review'] !== null ? $formatMetric($funnelAnalytics['document_flow']['rates']['upload_to_review'], '%') : '—' }}</span>
                    </div>
                    <div class="flex items-center justify-between rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                        <span class="text-sm text-slate-200">Confirm Share</span>
                        <span class="text-sm font-mono backend-muted">{{ $funnelAnalytics['document_flow']['rates']['review_confirm_share'] !== null ? $formatMetric($funnelAnalytics['document_flow']['rates']['review_confirm_share'], '%') : '—' }}</span>
                    </div>
                    <div class="flex items-center justify-between rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                        <span class="text-sm text-slate-200">Avg Upload → Review</span>
                        <span class="text-sm font-mono backend-muted">{{ $funnelAnalytics['document_flow']['timings']['upload_to_review_hours'] !== null ? $formatMetric($funnelAnalytics['document_flow']['timings']['upload_to_review_hours'], 'h') : '—' }}</span>
                    </div>
                </div>
            </x-backend.panel>
        </div>

        <div class="grid gap-6 xl:grid-cols-2">
            <x-backend.panel title="Bookkeeping Request Funnel" subtitle="Request, chase, resolve, and rejection analytics for monthly input loops.">
                <div class="grid gap-3 md:grid-cols-4">
                    <x-backend.stat label="Requested" :value="$funnelAnalytics['bookkeeping_request_flow']['stages']['requested']" tone="warning" />
                    <x-backend.stat label="Reminded" :value="$funnelAnalytics['bookkeeping_request_flow']['stages']['reminded']" tone="warning" />
                    <x-backend.stat label="Resolved" :value="$funnelAnalytics['bookkeeping_request_flow']['stages']['resolved']" tone="success" />
                    <x-backend.stat label="Rejected" :value="$funnelAnalytics['bookkeeping_request_flow']['stages']['rejected']" tone="danger" />
                </div>
                <div class="space-y-2">
                    <div class="flex items-center justify-between rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                        <span class="text-sm text-slate-200">Request → Reminder</span>
                        <span class="text-sm font-mono backend-muted">{{ $funnelAnalytics['bookkeeping_request_flow']['rates']['request_to_reminder'] !== null ? $formatMetric($funnelAnalytics['bookkeeping_request_flow']['rates']['request_to_reminder'], '%') : '—' }}</span>
                    </div>
                    <div class="flex items-center justify-between rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                        <span class="text-sm text-slate-200">Request → Resolution</span>
                        <span class="text-sm font-mono backend-muted">{{ $funnelAnalytics['bookkeeping_request_flow']['rates']['request_to_resolution'] !== null ? $formatMetric($funnelAnalytics['bookkeeping_request_flow']['rates']['request_to_resolution'], '%') : '—' }}</span>
                    </div>
                    <div class="flex items-center justify-between rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                        <span class="text-sm text-slate-200">Avg Request → Resolution</span>
                        <span class="text-sm font-mono backend-muted">{{ $funnelAnalytics['bookkeeping_request_flow']['timings']['request_to_resolution_hours'] !== null ? $formatMetric($funnelAnalytics['bookkeeping_request_flow']['timings']['request_to_resolution_hours'], 'h') : '—' }}</span>
                    </div>
                </div>
            </x-backend.panel>

            <x-backend.panel title="Bookkeeping Close Funnel" subtitle="Explicit monthly close-stage progression from start work to month closed.">
                <div class="grid gap-3 md:grid-cols-4">
                    <x-backend.stat label="Started" :value="$funnelAnalytics['bookkeeping_close_flow']['stages']['started']" tone="info" />
                    <x-backend.stat label="Sent for Review" :value="$funnelAnalytics['bookkeeping_close_flow']['stages']['sent_for_review']" tone="review" />
                    <x-backend.stat label="Ready to Close" :value="$funnelAnalytics['bookkeeping_close_flow']['stages']['ready_to_close']" tone="success" />
                    <x-backend.stat label="Closed" :value="$funnelAnalytics['bookkeeping_close_flow']['stages']['closed']" tone="success" />
                </div>
                <div class="space-y-2">
                    <div class="flex items-center justify-between rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                        <span class="text-sm text-slate-200">Start → Review</span>
                        <span class="text-sm font-mono backend-muted">{{ $funnelAnalytics['bookkeeping_close_flow']['rates']['start_to_review'] !== null ? $formatMetric($funnelAnalytics['bookkeeping_close_flow']['rates']['start_to_review'], '%') : '—' }}</span>
                    </div>
                    <div class="flex items-center justify-between rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                        <span class="text-sm text-slate-200">Ready → Closed</span>
                        <span class="text-sm font-mono backend-muted">{{ $funnelAnalytics['bookkeeping_close_flow']['rates']['ready_to_closed'] !== null ? $formatMetric($funnelAnalytics['bookkeeping_close_flow']['rates']['ready_to_closed'], '%') : '—' }}</span>
                    </div>
                    <div class="flex items-center justify-between rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                        <span class="text-sm text-slate-200">Avg Start → Closed</span>
                        <span class="text-sm font-mono backend-muted">{{ $funnelAnalytics['bookkeeping_close_flow']['timings']['start_to_closed_hours'] !== null ? $formatMetric($funnelAnalytics['bookkeeping_close_flow']['timings']['start_to_closed_hours'], 'h') : '—' }}</span>
                    </div>
                </div>
            </x-backend.panel>
        </div>

        <div class="backend-page-header">
            <div>
                <p class="backend-page-kicker">Owner & Role Segmentation</p>
                <h2 class="backend-page-title text-2xl">Who Is Driving The Work</h2>
                <p class="backend-page-subtitle">
                    Windowed event activity by current owner, acting staff user, and current role where attribution is supported cleanly.
                </p>
            </div>
        </div>

        <div class="grid gap-6 xl:grid-cols-2">
            <x-backend.panel title="Lead Ownership Performance" subtitle="Lead activity grouped by the lead's current owner for leads created in the selected window.">
                <div class="space-y-3">
                    @forelse(data_get($ownershipSegmentation, 'lead_owners.rows', []) as $row)
                        <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="text-sm font-medium text-white">{{ $row['owner_name'] }}</p>
                                    <p class="mt-1 text-xs backend-muted">{{ $row['owner_role'] }} • Current owner attribution</p>
                                </div>
                                <x-backend.badge :tone="$row['tone']">{{ $row['unassigned'] ? 'Unassigned' : 'Owned' }}</x-backend.badge>
                            </div>
                            <div class="mt-3 grid gap-3 md:grid-cols-4">
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Leads</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['leads_created'] }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">First touch</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['first_touch_completed'] }} / {{ $row['first_touch_rate'] !== null ? $formatMetric($row['first_touch_rate'], '%') : '—' }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Converted</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['conversions'] }} / {{ $row['conversion_rate'] !== null ? $formatMetric($row['conversion_rate'], '%') : '—' }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Avg time to touch</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['avg_time_to_first_touch_hours'] !== null ? $formatMetric($row['avg_time_to_first_touch_hours'], 'h') : '—' }}</p>
                                </div>
                            </div>
                        </div>
                    @empty
                        <x-backend.empty-state title="No owner-segmented lead activity" :copy="data_get($ownershipSegmentation, 'lead_owners.note', 'No owner-attributed lead activity is available for the current filters.')" />
                    @endforelse
                </div>
            </x-backend.panel>

            <x-backend.panel title="Document Review By Reviewer" subtitle="Review outcomes grouped by the acting staff reviewer where an actor is explicitly recorded.">
                <div class="space-y-3">
                    @forelse(data_get($ownershipSegmentation, 'document_reviewers.rows', []) as $row)
                        <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="text-sm font-medium text-white">{{ $row['actor_name'] }}</p>
                                    <p class="mt-1 text-xs backend-muted">{{ $row['role_label'] }}</p>
                                </div>
                                <x-backend.badge :tone="$row['tone']">{{ $row['unknown'] ? 'Unknown attribution' : 'Reviewer activity' }}</x-backend.badge>
                            </div>
                            <div class="mt-3 grid gap-3 md:grid-cols-4">
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Total</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['total_reviews'] }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Confirmed</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['confirmed_count'] }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Rejected</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['rejected_count'] }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Reject rate</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['rejection_rate'] !== null ? $formatMetric($row['rejection_rate'], '%') : '—' }}</p>
                                </div>
                            </div>
                        </div>
                    @empty
                        <x-backend.empty-state title="No reviewer-attributed review outcomes" :copy="data_get($ownershipSegmentation, 'document_reviewers.note', 'No reviewer-attributed document review outcomes are available for the current filters.')" />
                    @endforelse
                </div>
            </x-backend.panel>
        </div>

        <div class="grid gap-6 xl:grid-cols-2">
            <x-backend.panel title="Bookkeeping Activity By Staff Actor" subtitle="Explicit bookkeeping request, review, and close actions grouped by the acting staff user.">
                <div class="space-y-3">
                    @forelse(data_get($ownershipSegmentation, 'bookkeeping_actors.rows', []) as $row)
                        <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="text-sm font-medium text-white">{{ $row['actor_name'] }}</p>
                                    <p class="mt-1 text-xs backend-muted">{{ $row['role_label'] }}</p>
                                </div>
                                <x-backend.badge :tone="$row['tone']">{{ $row['total_actions'] }} actions</x-backend.badge>
                            </div>
                            <div class="mt-3 grid gap-3 md:grid-cols-3">
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Requests / Reminders</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['request_count'] }} / {{ $row['reminder_count'] }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Resolved / Confirmed</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['resolved_count'] }} / {{ $row['confirmed_uploads'] }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Rejected / Closed</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['rejected_uploads'] }} / {{ $row['closed_months'] }}</p>
                                </div>
                            </div>
                        </div>
                    @empty
                        <x-backend.empty-state title="No bookkeeping actor activity" :copy="data_get($ownershipSegmentation, 'bookkeeping_actors.note', 'No bookkeeping actor activity is available for the current filters.')" />
                    @endforelse
                </div>
            </x-backend.panel>

            <x-backend.panel title="Role & Communication Mix" subtitle="Current-role activity mix for staff actors plus communication volume by actor type.">
                <div class="space-y-4">
                    <div class="space-y-2">
                        <p class="text-sm font-medium text-white">Staff activity by role</p>
                        @forelse(data_get($ownershipSegmentation, 'staff_roles.rows', []) as $row)
                            <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="text-sm font-medium text-white">{{ $row['role_label'] }}</p>
                                    <x-backend.badge :tone="$row['tone']">{{ $row['total_actions'] }} actions</x-backend.badge>
                                </div>
                                <p class="mt-2 text-xs backend-muted">
                                    {{ $row['unique_actors'] }} actors • Lead {{ $row['lead_actions'] }} • Review {{ $row['review_actions'] }} • Bookkeeping {{ $row['bookkeeping_actions'] }} • Communication {{ $row['communication_actions'] }}
                                </p>
                            </div>
                        @empty
                            <x-backend.empty-state title="No staff role mix yet" :copy="data_get($ownershipSegmentation, 'staff_roles.note', 'No role-attributed staff events are available for the current filters.')" />
                        @endforelse
                    </div>

                    <div class="space-y-2">
                        <p class="text-sm font-medium text-white">Communication actor mix</p>
                        @forelse(data_get($ownershipSegmentation, 'communication_actor_mix.rows', []) as $row)
                            <div class="flex items-center justify-between rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                                <div>
                                    <p class="text-sm text-slate-200">{{ $row['label'] }}</p>
                                    <p class="mt-1 text-xs backend-muted">Sent {{ $row['messages_sent'] }} • Replies {{ $row['replies'] }}</p>
                                </div>
                                <x-backend.badge :tone="$row['tone']">{{ $row['total_events'] }} total</x-backend.badge>
                            </div>
                        @empty
                            <x-backend.empty-state title="No communication actor mix yet" :copy="data_get($ownershipSegmentation, 'communication_actor_mix.note', 'No communication actor mix is available for the current filters.')" />
                        @endforelse
                    </div>
                </div>
            </x-backend.panel>
        </div>

        <div class="backend-page-header">
            <div>
                <p class="backend-page-kicker">SLA Aging Bands</p>
                <h2 class="backend-page-title text-2xl">Where Risk Is Accumulating</h2>
                <p class="backend-page-subtitle">
                    {{ data_get($slaAging, 'scope_note', 'Current open queue snapshot.') }}
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-5">
            @foreach(data_get($slaAging, 'overview', []) as $row)
                <x-backend.stat :label="$row['label']" :value="$row['total']" :tone="$row['tone']">
                    <x-slot:detail>{{ $row['overdue'] }} overdue</x-slot:detail>
                </x-backend.stat>
            @endforeach
        </div>

        <div class="grid gap-6 xl:grid-cols-2">
            @php
                $leadFirstTouchAging = data_get($slaAging, 'queues.lead_first_touch', []);
            @endphp
            <x-backend.panel title="Lead First-Touch Aging" :subtitle="data_get($leadFirstTouchAging, 'note', 'Current open lead queue.')">
                <div class="backend-panel-subtle">
                    <div class="flex flex-wrap gap-2">
                        <x-backend.badge tone="success">Healthy {{ data_get($leadFirstTouchAging, 'bands.healthy', 0) }}</x-backend.badge>
                        <x-backend.badge tone="warning">Watch {{ data_get($leadFirstTouchAging, 'bands.watch', 0) }}</x-backend.badge>
                        <x-backend.badge tone="danger">Overdue {{ data_get($leadFirstTouchAging, 'bands.overdue', 0) }}</x-backend.badge>
                    </div>
                    <p class="mt-2 text-sm backend-muted">{{ data_get($leadFirstTouchAging, 'thresholds') }}</p>
                </div>
                <div class="space-y-3">
                    @forelse(data_get($leadFirstTouchAging, 'rows', []) as $row)
                        <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-4">
                            <div class="flex items-center justify-between gap-3">
                                <p class="text-sm font-medium text-white">{{ $row['title'] }}</p>
                                <x-backend.badge :tone="$row['tone']">{{ $agingBandLabel($row['band']) }}</x-backend.badge>
                            </div>
                            <p class="mt-1 text-sm backend-muted">{{ $row['detail'] }}</p>
                            <p class="mt-2 text-xs backend-muted">{{ $formatMetric($row['age_hours'], 'h open') }}</p>
                        </div>
                    @empty
                        <x-backend.empty-state title="No leads awaiting first touch" copy="Open lead first-touch aging will appear here once leads remain untouched." />
                    @endforelse
                </div>
            </x-backend.panel>

            @php
                $documentReviewAging = data_get($slaAging, 'queues.document_review', []);
            @endphp
            <x-backend.panel title="Upload Review Aging" :subtitle="data_get($documentReviewAging, 'note', 'Current uploads awaiting review.')">
                <div class="backend-panel-subtle">
                    <div class="flex flex-wrap gap-2">
                        <x-backend.badge tone="success">Healthy {{ data_get($documentReviewAging, 'bands.healthy', 0) }}</x-backend.badge>
                        <x-backend.badge tone="warning">Watch {{ data_get($documentReviewAging, 'bands.watch', 0) }}</x-backend.badge>
                        <x-backend.badge tone="danger">Overdue {{ data_get($documentReviewAging, 'bands.overdue', 0) }}</x-backend.badge>
                    </div>
                    <p class="mt-2 text-sm backend-muted">{{ data_get($documentReviewAging, 'thresholds') }}</p>
                </div>
                <div class="space-y-3">
                    @forelse(data_get($documentReviewAging, 'rows', []) as $row)
                        <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-4">
                            <div class="flex items-center justify-between gap-3">
                                <p class="text-sm font-medium text-white">{{ $row['title'] }}</p>
                                <x-backend.badge :tone="$row['tone']">{{ $agingBandLabel($row['band']) }}</x-backend.badge>
                            </div>
                            <p class="mt-1 text-sm backend-muted">{{ $row['detail'] }}</p>
                            <p class="mt-2 text-xs backend-muted">{{ $formatMetric($row['age_hours'], 'h open') }}</p>
                        </div>
                    @empty
                        <x-backend.empty-state title="No uploads awaiting review" copy="Open upload review aging will appear here once uploads remain unresolved." />
                    @endforelse
                </div>
            </x-backend.panel>
        </div>

        <div class="grid gap-6 xl:grid-cols-2">
            @php
                $bookkeepingRequestAging = data_get($slaAging, 'queues.bookkeeping_requests', []);
            @endphp
            <x-backend.panel title="Bookkeeping Request Aging" :subtitle="data_get($bookkeepingRequestAging, 'note', 'Current open bookkeeping requests.')">
                <div class="backend-panel-subtle">
                    <div class="flex flex-wrap gap-2">
                        <x-backend.badge tone="success">Healthy {{ data_get($bookkeepingRequestAging, 'bands.healthy', 0) }}</x-backend.badge>
                        <x-backend.badge tone="warning">Watch {{ data_get($bookkeepingRequestAging, 'bands.watch', 0) }}</x-backend.badge>
                        <x-backend.badge tone="danger">Overdue {{ data_get($bookkeepingRequestAging, 'bands.overdue', 0) }}</x-backend.badge>
                    </div>
                    <p class="mt-2 text-sm backend-muted">{{ data_get($bookkeepingRequestAging, 'thresholds') }}</p>
                </div>
                <div class="space-y-3">
                    @forelse(data_get($bookkeepingRequestAging, 'rows', []) as $row)
                        <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-4">
                            <div class="flex items-center justify-between gap-3">
                                <p class="text-sm font-medium text-white">{{ $row['title'] }}</p>
                                <x-backend.badge :tone="$row['tone']">{{ $agingBandLabel($row['band']) }}</x-backend.badge>
                            </div>
                            <p class="mt-1 text-sm backend-muted">{{ $row['detail'] }}</p>
                            <p class="mt-2 text-xs backend-muted">{{ $formatMetric($row['age_hours'], 'h open') }}</p>
                        </div>
                    @empty
                        <x-backend.empty-state title="No open bookkeeping requests" copy="Bookkeeping request aging will appear here once request-loop items stay unresolved." />
                    @endforelse
                </div>
            </x-backend.panel>

            <x-backend.panel title="Response Aging" subtitle="Current communication turns waiting on staff or client replies.">
                <div class="space-y-4">
                    @foreach([
                        'Awaiting staff response' => data_get($slaAging, 'queues.awaiting_staff_response', []),
                        'Awaiting client response' => data_get($slaAging, 'queues.awaiting_client_response', []),
                    ] as $label => $queue)
                        <div class="space-y-3">
                            <div class="backend-panel-subtle">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-medium text-white">{{ $label }}</p>
                                    <x-backend.badge tone="success">Healthy {{ data_get($queue, 'bands.healthy', 0) }}</x-backend.badge>
                                    <x-backend.badge tone="warning">Watch {{ data_get($queue, 'bands.watch', 0) }}</x-backend.badge>
                                    <x-backend.badge tone="danger">Overdue {{ data_get($queue, 'bands.overdue', 0) }}</x-backend.badge>
                                </div>
                                <p class="mt-2 text-sm backend-muted">{{ data_get($queue, 'thresholds') }}</p>
                            </div>
                            @forelse(data_get($queue, 'rows', []) as $row)
                                <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-4">
                                    <div class="flex items-center justify-between gap-3">
                                        <p class="text-sm font-medium text-white">{{ $row['title'] }}</p>
                                        <x-backend.badge :tone="$row['tone']">{{ $agingBandLabel($row['band']) }}</x-backend.badge>
                                    </div>
                                    <p class="mt-1 text-sm backend-muted">{{ $row['detail'] }}</p>
                                    <p class="mt-2 text-xs backend-muted">{{ $formatMetric($row['age_hours'], 'h open') }}</p>
                                </div>
                            @empty
                                <x-backend.empty-state :title="'No rows for ' . strtolower($label)" copy="Open response aging will appear here once communication threads stay unresolved." />
                            @endforelse
                        </div>
                    @endforeach
                </div>
            </x-backend.panel>
        </div>

        <div class="backend-page-header">
            <div>
                <p class="backend-page-kicker">Capacity & Load</p>
                <h2 class="backend-page-title text-2xl">How Work Is Distributed</h2>
                <p class="backend-page-subtitle">
                    {{ data_get($capacityLoad, 'scope_note', 'Current assignment and queue snapshot.') }}
                </p>
            </div>
        </div>

        <div class="grid gap-6 xl:grid-cols-2">
            <x-backend.panel title="Lead Owner Load" :subtitle="data_get($capacityLoad, 'lead_owner_load.note', 'Current actionable lead ownership.')">
                <div class="space-y-3">
                    @forelse(data_get($capacityLoad, 'lead_owner_load.rows', []) as $row)
                        <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-4">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-sm font-medium text-white">{{ $row['owner_name'] }}</p>
                                    <p class="mt-1 text-xs backend-muted">{{ $row['owner_role'] }}</p>
                                </div>
                                <x-backend.badge :tone="$row['load_state']['tone']">{{ $loadStateLabel($row['load_state']['key']) }}</x-backend.badge>
                            </div>
                            <div class="mt-3 grid gap-3 md:grid-cols-4">
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Open leads</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['open_leads'] }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Pending touch</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['pending_first_touch'] }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Overdue touch</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['overdue_first_touch'] }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Qualified</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['qualified_leads'] }}</p>
                                </div>
                            </div>
                        </div>
                    @empty
                        <x-backend.empty-state title="No lead ownership load" :copy="data_get($capacityLoad, 'lead_owner_load.note', 'No lead ownership load matches the current filters.')" />
                    @endforelse
                </div>
            </x-backend.panel>

            <x-backend.panel title="Case Ownership Load" subtitle="Current preparer and reviewer distribution for active non-bookkeeping cases.">
                <div class="space-y-4">
                    <div class="space-y-2">
                        <p class="text-sm font-medium text-white">Preparers</p>
                        @forelse(data_get($capacityLoad, 'case_preparer_load.rows', []) as $row)
                            <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="text-sm font-medium text-white">{{ $row['owner_name'] }}</p>
                                    <x-backend.badge :tone="$row['load_state']['tone']">{{ $loadStateLabel($row['load_state']['key']) }}</x-backend.badge>
                                </div>
                                <p class="mt-2 text-xs backend-muted">{{ $row['owner_role'] }} • {{ $row['active_cases'] }} active • {{ $row['review_stage_cases'] }} in review stage • {{ $row['high_priority_cases'] }} high priority</p>
                            </div>
                        @empty
                            <x-backend.empty-state title="No preparer load rows" :copy="data_get($capacityLoad, 'case_preparer_load.note', 'No active preparer load rows match the current filters.')" />
                        @endforelse
                    </div>

                    <div class="space-y-2">
                        <p class="text-sm font-medium text-white">Reviewers</p>
                        @forelse(data_get($capacityLoad, 'case_reviewer_load.rows', []) as $row)
                            <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="text-sm font-medium text-white">{{ $row['owner_name'] }}</p>
                                    <x-backend.badge :tone="$row['load_state']['tone']">{{ $loadStateLabel($row['load_state']['key']) }}</x-backend.badge>
                                </div>
                                <p class="mt-2 text-xs backend-muted">{{ $row['owner_role'] }} • {{ $row['review_cases'] }} review-stage cases • {{ $row['client_review_cases'] }} in client review</p>
                            </div>
                        @empty
                            <x-backend.empty-state title="No reviewer load rows" :copy="data_get($capacityLoad, 'case_reviewer_load.note', 'No reviewer-stage case rows match the current filters.')" />
                        @endforelse
                    </div>
                </div>
            </x-backend.panel>
        </div>

        <div class="grid gap-6 xl:grid-cols-2">
            <x-backend.panel title="Bookkeeping Owner Load" :subtitle="data_get($capacityLoad, 'bookkeeping_owner_load.note', 'Current monthly bookkeeping ownership.')">
                <div class="space-y-3">
                    @forelse(data_get($capacityLoad, 'bookkeeping_owner_load.rows', []) as $row)
                        <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-4">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-sm font-medium text-white">{{ $row['owner_name'] }}</p>
                                    <p class="mt-1 text-xs backend-muted">{{ $row['owner_role'] }}</p>
                                </div>
                                <x-backend.badge :tone="$row['load_state']['tone']">{{ $loadStateLabel($row['load_state']['key']) }}</x-backend.badge>
                            </div>
                            <div class="mt-3 grid gap-3 md:grid-cols-4">
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Active months</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['active_months'] }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Open requests</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['open_requests'] }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Pending reviews</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['pending_upload_reviews'] }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Ready / Blocked close</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['close_ready_months'] }} / {{ $row['blocked_close_months'] }}</p>
                                </div>
                            </div>
                        </div>
                    @empty
                        <x-backend.empty-state title="No bookkeeping owner load" :copy="data_get($capacityLoad, 'bookkeeping_owner_load.note', 'No bookkeeping owner load matches the current filters.')" />
                    @endforelse
                </div>
            </x-backend.panel>

            <x-backend.panel title="Review & Response Obligations" subtitle="Current review ownership and open response-side obligations.">
                <div class="space-y-4">
                    <div class="space-y-2">
                        <p class="text-sm font-medium text-white">Pending review items by owner</p>
                        @forelse(data_get($capacityLoad, 'review_queue_owners.rows', []) as $row)
                            <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="text-sm font-medium text-white">{{ $row['owner_name'] }}</p>
                                    <x-backend.badge :tone="$row['load_state']['tone']">{{ $loadStateLabel($row['load_state']['key']) }}</x-backend.badge>
                                </div>
                                <p class="mt-2 text-xs backend-muted">{{ $row['owner_role'] }} • {{ $row['pending_reviews'] }} pending • oldest {{ $row['oldest_pending_hours'] !== null ? $formatMetric($row['oldest_pending_hours'], 'h') : '—' }}</p>
                            </div>
                        @empty
                            <x-backend.empty-state title="No pending review owner rows" :copy="data_get($capacityLoad, 'review_queue_owners.note', 'No pending review owner rows match the current filters.')" />
                        @endforelse
                    </div>

                    <div class="space-y-2">
                        <p class="text-sm font-medium text-white">Open response obligations</p>
                        @forelse(data_get($capacityLoad, 'response_obligations.rows', []) as $row)
                            <div class="flex items-center justify-between rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                                <span class="text-sm text-slate-200">{{ $row['label'] }}</span>
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-mono backend-muted">{{ $row['count'] }}</span>
                                    <x-backend.badge :tone="$row['load_state']['tone']">{{ $loadStateLabel($row['load_state']['key']) }}</x-backend.badge>
                                </div>
                            </div>
                        @empty
                            <x-backend.empty-state title="No response obligation rows" :copy="data_get($capacityLoad, 'response_obligations.note', 'No response obligations match the current filters.')" />
                        @endforelse
                    </div>
                </div>
            </x-backend.panel>
        </div>

        <div class="backend-page-header">
            <div>
                <p class="backend-page-kicker">Cohort Analytics</p>
                <h2 class="backend-page-title text-2xl">Which Cohorts Are Producing Better Outcomes</h2>
                <p class="backend-page-subtitle">
                    {{ data_get($cohortAnalytics, 'note', 'Lead cohorts are grouped conservatively using current lead records plus explicit downstream events where attribution exists.') }}
                </p>
            </div>
        </div>

        <div class="grid gap-6 xl:grid-cols-2">
            <x-backend.panel :title="'Lead Cohorts By Created ' . (data_get($cohortAnalytics, 'granularity') === 'monthly' ? 'Month' : 'Week')" subtitle="Lead creation cohorts with touch, conversion, and timing context.">
                <div class="space-y-3">
                    @forelse(data_get($cohortAnalytics, 'created_periods.rows', []) as $row)
                        <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <p class="text-sm font-medium text-white">{{ $row['label'] }}</p>
                                <x-backend.badge :tone="$confidenceTone($row['confidence'] ?? null)">{{ $confidenceLabel($row['confidence'] ?? null) }}</x-backend.badge>
                            </div>
                            <div class="mt-3 grid gap-3 md:grid-cols-5">
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Leads</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['leads_created'] }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Touch rate</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['first_touch_rate'] !== null ? $formatMetric($row['first_touch_rate'], '%') : '—' }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Conversion rate</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['conversion_rate'] !== null ? $formatMetric($row['conversion_rate'], '%') : '—' }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Avg to touch</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['avg_time_to_first_touch_hours'] !== null ? $formatMetric($row['avg_time_to_first_touch_hours'], 'h') : '—' }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Avg to convert</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['avg_time_to_conversion_hours'] !== null ? $formatMetric($row['avg_time_to_conversion_hours'], 'h') : '—' }}</p>
                                </div>
                            </div>
                        </div>
                    @empty
                        <x-backend.empty-state title="No lead cohorts yet" :copy="data_get($cohortAnalytics, 'note', 'No lead-created cohorts match the current filters.')" />
                    @endforelse
                </div>
            </x-backend.panel>

            <x-backend.panel title="Service-Line Cohorts" subtitle="Lead-created cohorts grouped by service line, with downstream friction fields only when related case events exist.">
                <div class="space-y-3">
                    @forelse(data_get($cohortAnalytics, 'service_lines.rows', []) as $row)
                        <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <p class="text-sm font-medium text-white">{{ $row['label'] }}</p>
                                <x-backend.badge :tone="$confidenceTone($row['confidence'] ?? null)">{{ $confidenceLabel($row['confidence'] ?? null) }}</x-backend.badge>
                            </div>
                            <div class="mt-3 grid gap-3 md:grid-cols-5">
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Leads</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['leads_created'] }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Touch rate</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['first_touch_rate'] !== null ? $formatMetric($row['first_touch_rate'], '%') : '—' }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Conversion rate</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['conversion_rate'] !== null ? $formatMetric($row['conversion_rate'], '%') : '—' }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Doc reject rate</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['document_rejection_rate'] !== null ? $formatMetric($row['document_rejection_rate'], '%') : '—' }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Reminders / request</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['bookkeeping_reminders_per_request'] !== null ? $formatMetric($row['bookkeeping_reminders_per_request']) : '—' }}</p>
                                </div>
                            </div>
                        </div>
                    @empty
                        <x-backend.empty-state title="No service-line cohorts yet" :copy="data_get($cohortAnalytics, 'note', 'No service-line cohorts match the current filters.')" />
                    @endforelse
                </div>
            </x-backend.panel>
        </div>

        <x-backend.panel title="Intake-Type Cohorts" subtitle="Simple intake grouping where the intake path/source can be derived safely from current lead data.">
            <div class="space-y-3">
                @forelse(data_get($cohortAnalytics, 'intake_types.rows', []) as $row)
                    <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="text-sm font-medium text-white">{{ $row['label'] }}</p>
                                <p class="mt-1 text-xs backend-muted">{{ $row['source_mix'] }}</p>
                            </div>
                            <x-backend.badge :tone="$confidenceTone($row['confidence'] ?? null)">{{ $confidenceLabel($row['confidence'] ?? null) }}</x-backend.badge>
                        </div>
                        <div class="mt-3 grid gap-3 md:grid-cols-3">
                            <div>
                                <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Leads</p>
                                <p class="mt-1 text-sm font-semibold text-white">{{ $row['leads_created'] }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Touch rate</p>
                                <p class="mt-1 text-sm font-semibold text-white">{{ $row['first_touch_rate'] !== null ? $formatMetric($row['first_touch_rate'], '%') : '—' }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Conversion rate</p>
                                <p class="mt-1 text-sm font-semibold text-white">{{ $row['conversion_rate'] !== null ? $formatMetric($row['conversion_rate'], '%') : '—' }}</p>
                            </div>
                        </div>
                    </div>
                @empty
                    <x-backend.empty-state title="No intake-type cohorts yet" :copy="data_get($cohortAnalytics, 'note', 'No intake-type cohorts match the current filters.')" />
                @endforelse
            </div>
        </x-backend.panel>

        <div class="backend-page-header">
            <div>
                <p class="backend-page-kicker">Source Attribution</p>
                <h2 class="backend-page-title text-2xl">Which Sources Are Driving Quality Vs Friction</h2>
                <p class="backend-page-subtitle">
                    {{ data_get($sourceAttribution, 'note', 'Source attribution uses explicit source fields first, then conservative fallbacks.') }}
                </p>
            </div>
        </div>

        <x-backend.panel title="Source Quality & Friction" subtitle="Volume, conversion, and downstream friction by lead source or conservative fallback bucket.">
            <div class="backend-panel-subtle">
                <div class="flex flex-wrap gap-2">
                    <x-backend.badge tone="info">Source rows {{ count(data_get($sourceAttribution, 'rows', [])) }}</x-backend.badge>
                    <x-backend.badge tone="warning">Unknown / fallback leads {{ data_get($sourceAttribution, 'unknown_count', 0) }}</x-backend.badge>
                </div>
            </div>
            <div class="space-y-3">
                @forelse(data_get($sourceAttribution, 'rows', []) as $row)
                    <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="text-sm font-medium text-white">{{ $row['label'] }}</p>
                                <p class="mt-1 text-xs backend-muted">{{ $sourceKindLabel($row['source_kind'] ?? null) }} • {{ $row['service_mix'] }}</p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <x-backend.badge :tone="$row['quality_tone'] ?? 'neutral'">{{ $qualityToneLabel($row['quality_tone'] ?? null) }}</x-backend.badge>
                                <x-backend.badge :tone="$confidenceTone($row['confidence'] ?? null)">{{ $confidenceLabel($row['confidence'] ?? null) }}</x-backend.badge>
                            </div>
                        </div>
                        <div class="mt-3 grid gap-3 md:grid-cols-4 xl:grid-cols-7">
                            <div>
                                <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Leads</p>
                                <p class="mt-1 text-sm font-semibold text-white">{{ $row['leads_created'] }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Touch rate</p>
                                <p class="mt-1 text-sm font-semibold text-white">{{ $row['first_touch_rate'] !== null ? $formatMetric($row['first_touch_rate'], '%') : '—' }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Conversion rate</p>
                                <p class="mt-1 text-sm font-semibold text-white">{{ $row['conversion_rate'] !== null ? $formatMetric($row['conversion_rate'], '%') : '—' }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Avg to convert</p>
                                <p class="mt-1 text-sm font-semibold text-white">{{ $row['avg_time_to_conversion_hours'] !== null ? $formatMetric($row['avg_time_to_conversion_hours'], 'h') : '—' }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Doc reject rate</p>
                                <p class="mt-1 text-sm font-semibold text-white">{{ $row['document_rejection_rate'] !== null ? $formatMetric($row['document_rejection_rate'], '%') : '—' }}</p>
                                <p class="mt-1 text-xs backend-muted">{{ $row['review_sample_size'] }} review outcomes</p>
                            </div>
                            <div>
                                <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Reminders / request</p>
                                <p class="mt-1 text-sm font-semibold text-white">{{ $row['bookkeeping_reminders_per_request'] !== null ? $formatMetric($row['bookkeeping_reminders_per_request']) : '—' }}</p>
                                <p class="mt-1 text-xs backend-muted">{{ $row['bookkeeping_request_sample_size'] }} request events</p>
                            </div>
                            <div>
                                <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Source basis</p>
                                <p class="mt-1 text-sm font-semibold text-white">{{ $sourceKindLabel($row['source_kind'] ?? null) }}</p>
                            </div>
                        </div>
                    </div>
                @empty
                    <x-backend.empty-state title="No source attribution rows yet" :copy="data_get($sourceAttribution, 'note', 'No source-attributed leads match the current filters.')" />
                @endforelse
            </div>
        </x-backend.panel>

        <div class="backend-page-header">
            <div>
                <p class="backend-page-kicker">Outcome Correlation</p>
                <h2 class="backend-page-title text-2xl">Which Operational Patterns Track With Better Or Worse Outcomes</h2>
                <p class="backend-page-subtitle">
                    {{ data_get($outcomeCorrelations, 'note', 'These are descriptive associations only. They do not imply causation or prediction.') }}
                </p>
            </div>
        </div>

        <div class="grid gap-6 xl:grid-cols-2">
            <x-backend.panel title="First-Touch Speed Vs Conversion" :subtitle="data_get($outcomeCorrelations, 'first_touch_speed.note', 'Lead outcome buckets by explicit time-to-first-touch.')">
                <div class="space-y-3">
                    @forelse(data_get($outcomeCorrelations, 'first_touch_speed.rows', []) as $row)
                        <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <p class="text-sm font-medium text-white">{{ $row['label'] }}</p>
                                <x-backend.badge :tone="$confidenceTone($row['confidence'] ?? null)">{{ $confidenceLabel($row['confidence'] ?? null) }}</x-backend.badge>
                            </div>
                            <div class="mt-3 grid gap-3 md:grid-cols-4">
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Leads</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['leads'] }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Converted</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['converted'] }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Conversion rate</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['conversion_rate'] !== null ? $formatMetric($row['conversion_rate'], '%') : '—' }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Avg to convert</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['avg_time_to_conversion_hours'] !== null ? $formatMetric($row['avg_time_to_conversion_hours'], 'h') : '—' }}</p>
                                </div>
                            </div>
                        </div>
                    @empty
                        <x-backend.empty-state title="No first-touch outcome buckets yet" :copy="data_get($outcomeCorrelations, 'first_touch_speed.note', 'No lead cohort is available for first-touch speed correlation.')" />
                    @endforelse
                </div>
            </x-backend.panel>

            <x-backend.panel title="Document Review Friction Vs Progression Proxy" :subtitle="data_get($outcomeCorrelations, 'document_review_friction.note', 'Document review friction uses current case stage as a conservative progression proxy.')">
                <div class="space-y-3">
                    @forelse(data_get($outcomeCorrelations, 'document_review_friction.rows', []) as $row)
                        <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <p class="text-sm font-medium text-white">{{ $row['label'] }}</p>
                                <x-backend.badge :tone="$confidenceTone($row['confidence'] ?? null)">{{ $confidenceLabel($row['confidence'] ?? null) }}</x-backend.badge>
                            </div>
                            <div class="mt-3 grid gap-3 md:grid-cols-4">
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Cases</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['cases'] }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Advanced share</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['advanced_case_share'] !== null ? $formatMetric($row['advanced_case_share'], '%') : '—' }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Open review rate</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['open_review_case_rate'] !== null ? $formatMetric($row['open_review_case_rate'], '%') : '—' }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Avg resolution</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['avg_resolution_hours'] !== null ? $formatMetric($row['avg_resolution_hours'], 'h') : '—' }}</p>
                                </div>
                            </div>
                        </div>
                    @empty
                        <x-backend.empty-state title="No document-friction buckets yet" :copy="data_get($outcomeCorrelations, 'document_review_friction.note', 'No document review events are available for correlation in the selected window.')" />
                    @endforelse
                </div>
            </x-backend.panel>
        </div>

        <div class="grid gap-6 xl:grid-cols-2">
            <x-backend.panel title="Bookkeeping Chase Pressure Vs Close Outcome" :subtitle="data_get($outcomeCorrelations, 'bookkeeping_chase_pressure.note', 'Current close-readiness outcomes for bookkeeping cases with request activity in the selected window.')">
                <div class="space-y-3">
                    @forelse(data_get($outcomeCorrelations, 'bookkeeping_chase_pressure.rows', []) as $row)
                        <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <p class="text-sm font-medium text-white">{{ $row['label'] }}</p>
                                <x-backend.badge :tone="$confidenceTone($row['confidence'] ?? null)">{{ $confidenceLabel($row['confidence'] ?? null) }}</x-backend.badge>
                            </div>
                            <div class="mt-3 grid gap-3 md:grid-cols-5">
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Cases</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['cases'] }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Ready / closed</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['ready_or_closed_rate'] !== null ? $formatMetric($row['ready_or_closed_rate'], '%') : '—' }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Blocked close</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['blocked_close_rate'] !== null ? $formatMetric($row['blocked_close_rate'], '%') : '—' }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Closed</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['closed_rate'] !== null ? $formatMetric($row['closed_rate'], '%') : '—' }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Open req / pending rev</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $formatMetric($row['avg_open_requests']) }} / {{ $formatMetric($row['avg_pending_reviews']) }}</p>
                                </div>
                            </div>
                        </div>
                    @empty
                        <x-backend.empty-state title="No bookkeeping-pressure buckets yet" :copy="data_get($outcomeCorrelations, 'bookkeeping_chase_pressure.note', 'No bookkeeping event cohort is available for chase-pressure correlation.')" />
                    @endforelse
                </div>
            </x-backend.panel>

            <x-backend.panel title="Portal Response Speed Vs Lead Outcome" :subtitle="data_get($outcomeCorrelations, 'portal_response_speed.note', 'Only lead-linked communication threads with a client reply are included.')">
                <div class="space-y-3">
                    @forelse(data_get($outcomeCorrelations, 'portal_response_speed.rows', []) as $row)
                        <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <p class="text-sm font-medium text-white">{{ $row['label'] }}</p>
                                <x-backend.badge :tone="$confidenceTone($row['confidence'] ?? null)">{{ $confidenceLabel($row['confidence'] ?? null) }}</x-backend.badge>
                            </div>
                            <div class="mt-3 grid gap-3 md:grid-cols-4">
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Threads</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['threads'] }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Converted</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['converted'] }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Conversion rate</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['conversion_rate'] !== null ? $formatMetric($row['conversion_rate'], '%') : '—' }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.2em] backend-muted">Avg response</p>
                                    <p class="mt-1 text-sm font-semibold text-white">{{ $row['avg_response_hours'] !== null ? $formatMetric($row['avg_response_hours'], 'h') : '—' }}</p>
                                </div>
                            </div>
                        </div>
                    @empty
                        <x-backend.empty-state title="No portal-response buckets yet" :copy="data_get($outcomeCorrelations, 'portal_response_speed.note', 'No lead-linked communication threads are available for response-speed correlation.')" />
                    @endforelse
                </div>
            </x-backend.panel>
        </div>

        <div class="grid gap-6 xl:grid-cols-3">
            <x-backend.panel title="Lead Conversion Feed" subtitle="Metric context from the selected event window.">
                <div class="space-y-3">
                    <div class="flex items-center justify-between rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                        <span class="text-sm text-slate-200">Time-to-first-touch sample</span>
                        <span class="text-sm font-mono backend-muted">{{ $leadMetrics['time_to_first_touch_sample_size'] }}</span>
                    </div>
                    <div class="flex items-center justify-between rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                        <span class="text-sm text-slate-200">Time-to-conversion sample</span>
                        <span class="text-sm font-mono backend-muted">{{ $leadMetrics['time_to_conversion_sample_size'] }}</span>
                    </div>
                    <div class="flex items-center justify-between rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                        <span class="text-sm text-slate-200">All-time conversions</span>
                        <span class="text-sm font-mono backend-muted">{{ $allTimeMetrics['lead_conversion']['conversions'] }}</span>
                    </div>
                </div>
            </x-backend.panel>

            <x-backend.panel title="Document Review Feed" subtitle="Queue health and review throughput context.">
                <div class="space-y-3">
                    @foreach($documentFeed as $label => $value)
                        <div class="flex items-center justify-between rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                            <span class="text-sm text-slate-200">{{ $label }}</span>
                            <span class="text-sm font-mono backend-muted">{{ $value }}</span>
                        </div>
                    @endforeach
                </div>
            </x-backend.panel>

            <x-backend.panel title="Bookkeeping / Portal Feed" subtitle="Operational context from the same event foundation.">
                <div class="space-y-3">
                    @foreach($bookkeepingFeed as $label => $value)
                        <div class="flex items-center justify-between rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                            <span class="text-sm text-slate-200">{{ $label }}</span>
                            <span class="text-sm font-mono backend-muted">{{ $value }}</span>
                        </div>
                    @endforeach
                    @foreach($portalFeed as $label => $value)
                        <div class="flex items-center justify-between rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3">
                            <span class="text-sm text-slate-200">{{ $label }}</span>
                            <span class="text-sm font-mono backend-muted">{{ $value }}</span>
                        </div>
                    @endforeach
                </div>
            </x-backend.panel>
        </div>

        <x-backend.panel title="Reporting Snapshots" subtitle="Timestamped captures of the current KPI surface for sharing and historical reference.">
            <div class="space-y-3">
                @forelse($snapshots as $snapshot)
                    @php
                        $snapshotFilters = data_get($snapshot->report_payload, 'filters', []);
                        $snapshotFilterSummary = collect([
                            !empty($snapshotFilters['service_line']) ? 'Service line: ' . str($snapshotFilters['service_line'])->replace('_', ' ')->headline()->value() : null,
                            !empty($snapshotFilters['module']) ? 'Module: ' . str($snapshotFilters['module'])->replace('_', ' ')->headline()->value() : null,
                        ])->filter()->implode(' • ');
                    @endphp
                    <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-4">
                        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-backend.badge tone="review">{{ $snapshot->window_label }}</x-backend.badge>
                                    <span class="text-xs backend-muted">Captured {{ $snapshot->captured_at?->diffForHumans() }}</span>
                                    @if($snapshotFilterSummary)
                                        <x-backend.badge tone="warning">{{ $snapshotFilterSummary }}</x-backend.badge>
                                    @endif
                                </div>
                                <p class="mt-2 text-sm font-medium text-white">
                                    Snapshot #{{ $snapshot->id }}
                                </p>
                                <p class="mt-1 text-sm backend-muted">
                                    {{ $snapshot->capturedBy?->name ?: 'System' }}
                                    •
                                    {{ $snapshot->captured_at?->format('M j, Y g:i A') }}
                                    @if($snapshot->generated_from || $snapshot->generated_to)
                                        • Window
                                        {{ $snapshot->generated_from?->format('M j, Y') ?: 'start' }}
                                        →
                                        {{ $snapshot->generated_to?->format('M j, Y') ?: 'now' }}
                                    @endif
                                </p>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <a
                                    href="{{ route('staff.reports.index', array_merge($routeState, ['compare_snapshot' => $snapshot->id])) }}"
                                    class="{{ (int) $compareSnapshotId === (int) $snapshot->id ? 'backend-button-primary text-xs' : 'backend-button-secondary text-xs' }}"
                                    wire:navigate
                                >
                                    Compare
                                </a>
                                <a href="{{ route('staff.reports.snapshots.download', ['snapshot' => $snapshot, 'format' => 'json']) }}" class="backend-button-secondary text-xs">JSON</a>
                                <a href="{{ route('staff.reports.snapshots.download', ['snapshot' => $snapshot, 'format' => 'csv']) }}" class="backend-button-ghost text-xs">CSV</a>
                            </div>
                        </div>
                    </div>
                @empty
                    <x-backend.empty-state title="No reporting snapshots yet" copy="Capture a snapshot to preserve the current KPI state for the selected window." />
                @endforelse
            </div>
        </x-backend.panel>

        <div class="grid gap-6 xl:grid-cols-2">
            <x-backend.panel title="Lead Conversion Drill-Down" subtitle="Recent event rows driving lead KPI values for the selected window.">
                <div class="space-y-3">
                    @forelse($drilldowns['lead_conversion'] as $row)
                        <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-4">
                            <div class="flex items-center justify-between gap-3">
                                <x-backend.badge :tone="$row['tone']">{{ $row['label'] }}</x-backend.badge>
                                <span class="text-xs backend-muted">{{ $row['event_at']?->diffForHumans() }}</span>
                            </div>
                            <p class="mt-3 text-sm font-medium text-white">{{ $row['title'] }}</p>
                            @if($row['detail'])
                                <p class="mt-1 text-sm backend-muted">{{ $row['detail'] }}</p>
                            @endif
                        </div>
                    @empty
                        <x-backend.empty-state title="No lead events in this window" copy="Lead conversion drill-down rows will appear here once instrumented lead activity exists in the selected period." />
                    @endforelse
                </div>
            </x-backend.panel>

            <x-backend.panel title="Document Review Drill-Down" subtitle="Recent uploads and review outcomes behind the document KPIs.">
                <div class="space-y-3">
                    @forelse($drilldowns['document_review'] as $row)
                        <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-4">
                            <div class="flex items-center justify-between gap-3">
                                <x-backend.badge :tone="$row['tone']">{{ $row['label'] }}</x-backend.badge>
                                <span class="text-xs backend-muted">{{ $row['event_at']?->diffForHumans() }}</span>
                            </div>
                            <p class="mt-3 text-sm font-medium text-white">{{ $row['title'] }}</p>
                            @if($row['detail'])
                                <p class="mt-1 text-sm backend-muted">{{ $row['detail'] }}</p>
                            @endif
                        </div>
                    @empty
                        <x-backend.empty-state title="No document events in this window" copy="Recent upload and review rows will appear here once document events exist in the selected period." />
                    @endforelse
                </div>
            </x-backend.panel>
        </div>

        <div class="grid gap-6 xl:grid-cols-2">
            <x-backend.panel title="Bookkeeping Drill-Down" subtitle="Recent bookkeeping request, review, and close events from platform events.">
                <div class="space-y-3">
                    @forelse($drilldowns['bookkeeping'] as $row)
                        <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-4">
                            <div class="flex items-center justify-between gap-3">
                                <x-backend.badge :tone="$row['tone']">{{ $row['label'] }}</x-backend.badge>
                                <span class="text-xs backend-muted">{{ $row['event_at']?->diffForHumans() }}</span>
                            </div>
                            <p class="mt-3 text-sm font-medium text-white">{{ $row['title'] }}</p>
                            @if($row['detail'])
                                <p class="mt-1 text-sm backend-muted">{{ $row['detail'] }}</p>
                            @endif
                        </div>
                    @empty
                        <x-backend.empty-state title="No bookkeeping events in this window" copy="Recent bookkeeping request and review rows will appear here once bookkeeping event activity exists in the selected period." />
                    @endforelse
                </div>
            </x-backend.panel>

            <x-backend.panel title="Portal Responsiveness Drill-Down" subtitle="Recent communication turns contributing to portal responsiveness metrics.">
                <div class="space-y-3">
                    @forelse($drilldowns['portal_responsiveness'] as $row)
                        <div class="rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-4">
                            <div class="flex items-center justify-between gap-3">
                                <x-backend.badge :tone="$row['tone']">{{ $row['label'] }}</x-backend.badge>
                                <span class="text-xs backend-muted">{{ $row['event_at']?->diffForHumans() }}</span>
                            </div>
                            <p class="mt-3 text-sm font-medium text-white">{{ $row['title'] }}</p>
                            @if($row['detail'])
                                <p class="mt-1 text-sm backend-muted">{{ $row['detail'] }}</p>
                            @endif
                        </div>
                    @empty
                        <x-backend.empty-state title="No communication events in this window" copy="Recent staff/client communication rows will appear here once portal response events exist in the selected period." />
                    @endforelse
                </div>
            </x-backend.panel>
        </div>
    </div>
</x-layouts.staff>
