<?php

namespace App\Services\Analytics;

class OperationalMetricBenchmarkService
{
    public function evaluate(array $metrics): array
    {
        $groups = [
            'lead_conversion' => [
                'label' => 'Lead Conversion',
                'rows' => [
                    $this->higherBetter('conversion_rate', 'Conversion Rate', data_get($metrics, 'lead_conversion.conversion_rate'), 35, 20, '%'),
                    $this->higherBetter('first_touch_completion_rate', 'First Touch Completion', data_get($metrics, 'lead_conversion.first_touch_completion_rate'), 85, 60, '%'),
                    $this->lowerBetter('avg_time_to_first_touch_hours', 'Avg Time To First Touch', data_get($metrics, 'lead_conversion.avg_time_to_first_touch_hours'), 24, 48, 'h'),
                ],
            ],
            'document_review' => [
                'label' => 'Document Review',
                'rows' => [
                    $this->lowerBetter('review_rejection_rate', 'Review Rejection Rate', data_get($metrics, 'document_review.review_rejection_rate'), 10, 20, '%'),
                    $this->lowerBetter('avg_review_resolution_hours', 'Avg Review Resolution', data_get($metrics, 'document_review.avg_review_resolution_hours'), 24, 72, 'h'),
                    $this->lowerBetter('open_review_candidates', 'Open Review Candidates', data_get($metrics, 'document_review.open_review_candidates'), 5, 12),
                ],
            ],
            'bookkeeping' => [
                'label' => 'Bookkeeping',
                'rows' => [
                    $this->lowerBetter('reminders_per_request', 'Reminders Per Request', data_get($metrics, 'bookkeeping.reminders_per_request'), 0.75, 1.5),
                    $this->lowerBetter('upload_rejection_rate', 'Upload Rejection Rate', data_get($metrics, 'bookkeeping.upload_rejection_rate'), 15, 30, '%'),
                    $this->higherBetter('request_resolution_rate', 'Request Resolution Rate', $this->ratio(
                        data_get($metrics, 'bookkeeping.request_resolved_count'),
                        data_get($metrics, 'bookkeeping.request_count')
                    ), 70, 40, '%'),
                ],
            ],
            'portal_responsiveness' => [
                'label' => 'Portal Responsiveness',
                'rows' => [
                    $this->lowerBetter('avg_staff_response_hours', 'Avg Staff Reply Time', data_get($metrics, 'portal_responsiveness.avg_staff_response_hours'), 12, 24, 'h'),
                    $this->lowerBetter('avg_client_response_hours', 'Avg Client Reply Time', data_get($metrics, 'portal_responsiveness.avg_client_response_hours'), 48, 72, 'h'),
                    $this->lowerBetter('awaiting_staff_response_count', 'Awaiting Staff Response', data_get($metrics, 'portal_responsiveness.awaiting_staff_response_count'), 3, 8),
                ],
            ],
        ];

        foreach ($groups as $key => $group) {
            $groups[$key]['overall'] = $this->overall($group['rows']);
            $groups[$key]['lookup'] = collect($group['rows'])->keyBy('key')->all();
        }

        return [
            'groups' => $groups,
            'overview' => collect($groups)->mapWithKeys(fn ($group, $key) => [
                $key => [
                    'label' => $group['label'],
                    'state' => $group['overall']['state'],
                    'tone' => $group['overall']['tone'],
                    'summary' => $group['overall']['summary'],
                ],
            ])->all(),
        ];
    }

    private function higherBetter(string $key, string $label, mixed $value, float $healthyAt, float $watchAt, string $suffix = ''): array
    {
        if (! is_numeric($value)) {
            return $this->unknown($key, $label, $suffix, "Healthy >= {$healthyAt}{$suffix}; watch >= {$watchAt}{$suffix}");
        }

        $numeric = round((float) $value, 2);

        if ($numeric >= $healthyAt) {
            return $this->row($key, $label, $numeric, $suffix, 'healthy', 'success', "Healthy >= {$healthyAt}{$suffix}");
        }

        if ($numeric >= $watchAt) {
            return $this->row($key, $label, $numeric, $suffix, 'watch', 'warning', "Watch {$watchAt}{$suffix} to {$healthyAt}{$suffix}");
        }

        return $this->row($key, $label, $numeric, $suffix, 'off_target', 'danger', "Off target < {$watchAt}{$suffix}");
    }

    private function lowerBetter(string $key, string $label, mixed $value, float $healthyAt, float $watchAt, string $suffix = ''): array
    {
        if (! is_numeric($value)) {
            return $this->unknown($key, $label, $suffix, "Healthy <= {$healthyAt}{$suffix}; watch <= {$watchAt}{$suffix}");
        }

        $numeric = round((float) $value, 2);

        if ($numeric <= $healthyAt) {
            return $this->row($key, $label, $numeric, $suffix, 'healthy', 'success', "Healthy <= {$healthyAt}{$suffix}");
        }

        if ($numeric <= $watchAt) {
            return $this->row($key, $label, $numeric, $suffix, 'watch', 'warning', "Watch {$healthyAt}{$suffix} to {$watchAt}{$suffix}");
        }

        return $this->row($key, $label, $numeric, $suffix, 'off_target', 'danger', "Off target > {$watchAt}{$suffix}");
    }

    private function unknown(string $key, string $label, string $suffix, string $target): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'value' => null,
            'suffix' => $suffix,
            'state' => 'unknown',
            'tone' => 'neutral',
            'target' => $target,
        ];
    }

    private function row(string $key, string $label, float $value, string $suffix, string $state, string $tone, string $target): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'value' => $value,
            'suffix' => $suffix,
            'state' => $state,
            'tone' => $tone,
            'target' => $target,
        ];
    }

    private function overall(array $rows): array
    {
        $states = collect($rows)->pluck('state');

        if ($states->contains('off_target')) {
            return ['state' => 'off_target', 'tone' => 'danger', 'summary' => 'Off target signals present'];
        }

        if ($states->contains('watch')) {
            return ['state' => 'watch', 'tone' => 'warning', 'summary' => 'Watch list signals present'];
        }

        if ($states->contains('healthy')) {
            return ['state' => 'healthy', 'tone' => 'success', 'summary' => 'In target band'];
        }

        return ['state' => 'unknown', 'tone' => 'neutral', 'summary' => 'Not enough data'];
    }

    private function ratio(mixed $numerator, mixed $denominator): ?float
    {
        if (! is_numeric($numerator) || ! is_numeric($denominator) || (float) $denominator <= 0) {
            return null;
        }

        return round((((float) $numerator) / ((float) $denominator)) * 100, 2);
    }
}
