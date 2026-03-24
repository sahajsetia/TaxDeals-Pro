<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\OperationalReportSnapshot;
use App\Services\Analytics\OperationalReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportsController extends Controller
{
    public function __construct(
        private readonly OperationalReportService $reports,
    ) {
    }

    public function index(Request $request)
    {
        $filters = [
            'service_line' => $request->string('service_line')->toString() ?: null,
            'module' => $request->string('module')->toString() ?: null,
        ];

        $report = $this->reports->build($request->string('window')->toString() ?: '30d', 8, $filters);
        $snapshots = OperationalReportSnapshot::query()
            ->with('capturedBy')
            ->latest('captured_at')
            ->limit(12)
            ->get();
        $compareSnapshotId = $request->integer('compare_snapshot') ?: null;
        $compareWindow = $request->string('compare_window')->toString() ?: null;
        $comparison = null;

        if ($compareSnapshotId) {
            $snapshot = $snapshots->firstWhere('id', $compareSnapshotId)
                ?: OperationalReportSnapshot::query()->with('capturedBy')->find($compareSnapshotId);

            if ($snapshot) {
                $comparison = $this->reports->compare(
                    $report,
                    $this->reports->reportFromSnapshot($snapshot),
                    'snapshot'
                );
            }
        } elseif ($compareWindow && $compareWindow !== $report['window']) {
            $comparison = $this->reports->compare(
                $report,
                $this->reports->build($compareWindow, 8, $filters),
                'window'
            );
        }

        return view('staff.reports.index', compact('report', 'snapshots', 'comparison', 'compareSnapshotId', 'compareWindow'));
    }

    public function export(Request $request, string $format): StreamedResponse
    {
        $filters = [
            'service_line' => $request->string('service_line')->toString() ?: null,
            'module' => $request->string('module')->toString() ?: null,
        ];

        $report = $this->reports->build($request->string('window')->toString() ?: '30d', 8, $filters);
        $filenameBase = 'operational-metrics-' . $report['window'] . '-' . now()->format('Ymd-His');

        if ($format === 'json') {
            $payload = $this->reports->exportPayload($report);

            return response()->streamDownload(function () use ($payload) {
                echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            }, $filenameBase . '.json', [
                'Content-Type' => 'application/json',
            ]);
        }

        $rows = $report['summary_rows'];

        return response()->streamDownload(function () use ($rows) {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Window Key', 'Window Label', 'Metric Group', 'Metric Key', 'Metric Label', 'Value', 'Generated At', 'Window From', 'Window To', 'Service Line Filter', 'Module Filter', 'Benchmark State', 'Benchmark Target']);

            foreach ($rows as $row) {
                fputcsv($output, [
                    $row['window_key'],
                    $row['window_label'],
                    $row['metric_group'],
                    $row['metric_key'],
                    $row['metric_label'],
                    $row['value'],
                    $row['generated_at'],
                    $row['window_from'],
                    $row['window_to'],
                    $row['service_line_filter'],
                    $row['module_filter'],
                    $row['benchmark_state'],
                    $row['benchmark_target'],
                ]);
            }

            fclose($output);
        }, $filenameBase . '.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function storeSnapshot(Request $request): RedirectResponse
    {
        $window = $request->string('window')->toString() ?: '30d';
        $filters = [
            'service_line' => $request->string('service_line')->toString() ?: null,
            'module' => $request->string('module')->toString() ?: null,
        ];
        $report = $this->reports->build($window, 8, $filters);
        $this->reports->captureSnapshot($report, $request->user());

        return redirect()
            ->route('staff.reports.index', array_filter([
                'window' => $report['window'],
                'service_line' => data_get($report, 'filters.service_line'),
                'module' => data_get($report, 'filters.module'),
            ]))
            ->with('success', 'Metrics snapshot captured.');
    }

    public function downloadSnapshot(OperationalReportSnapshot $snapshot, string $format): StreamedResponse
    {
        $filenameBase = 'operational-metrics-snapshot-' . $snapshot->id . '-' . $snapshot->captured_at?->format('Ymd-His');

        if ($format === 'json') {
            $payload = $snapshot->report_payload;

            return response()->streamDownload(function () use ($payload) {
                echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            }, $filenameBase . '.json', [
                'Content-Type' => 'application/json',
            ]);
        }

        $rows = $this->reports->snapshotCsvRows($snapshot);

        return response()->streamDownload(function () use ($rows) {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Window Key', 'Window Label', 'Metric Group', 'Metric Key', 'Metric Label', 'Value', 'Generated At', 'Window From', 'Window To', 'Service Line Filter', 'Module Filter', 'Benchmark State', 'Benchmark Target']);

            foreach ($rows as $row) {
                fputcsv($output, [
                    data_get($row, 'window_key'),
                    data_get($row, 'window_label'),
                    data_get($row, 'metric_group'),
                    data_get($row, 'metric_key'),
                    data_get($row, 'metric_label'),
                    data_get($row, 'value'),
                    data_get($row, 'generated_at'),
                    data_get($row, 'window_from'),
                    data_get($row, 'window_to'),
                    data_get($row, 'service_line_filter'),
                    data_get($row, 'module_filter'),
                    data_get($row, 'benchmark_state'),
                    data_get($row, 'benchmark_target'),
                ]);
            }

            fclose($output);
        }, $filenameBase . '.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }
}
