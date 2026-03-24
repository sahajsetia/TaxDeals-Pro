<?php

namespace App\Services\Analytics;

use App\Models\Communication;
use App\Models\Document;
use App\Models\Lead;
use App\Models\PlatformEvent;
use App\Models\TaxCase;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class OperationalReportFeedService
{
    public function summarize(?CarbonInterface $from = null, ?CarbonInterface $to = null, int $limit = 8, array $filters = []): array
    {
        return [
            'lead_conversion' => $this->leadConversionFeed($from, $to, $limit, $filters),
            'document_review' => $this->documentReviewFeed($from, $to, $limit, $filters),
            'bookkeeping' => $this->bookkeepingFeed($from, $to, $limit, $filters),
            'portal_responsiveness' => $this->portalResponsivenessFeed($from, $to, $limit, $filters),
        ];
    }

    public function leadConversionFeed(?CarbonInterface $from = null, ?CarbonInterface $to = null, int $limit = 8, array $filters = []): Collection
    {
        $events = $this->events(['lead.created', 'lead.first_touch_logged', 'lead.converted'], $from, $to, $limit, $filters);
        $leads = Lead::query()
            ->whereIn('id', $events->pluck('entity_id')->filter()->unique())
            ->with('serviceType')
            ->get()
            ->keyBy('id');

        return $events->map(function (PlatformEvent $event) use ($leads) {
            $lead = $leads->get($event->entity_id);
            $name = $lead?->full_name ?: 'Lead #' . $event->entity_id;

            return match ($event->event_type) {
                'lead.created' => $this->row(
                    'Lead created',
                    $name,
                    implode(' • ', array_filter([
                        $lead?->serviceType?->name,
                        data_get($event->metadata, 'status'),
                    ])),
                    'info',
                    $event
                ),
                'lead.first_touch_logged' => $this->row(
                    'First touch logged',
                    $name,
                    'Channel: ' . (data_get($event->metadata, 'channel') ?: 'unspecified'),
                    'ai',
                    $event
                ),
                'lead.converted' => $this->row(
                    'Lead converted',
                    $name,
                    'Case ' . (data_get($event->metadata, 'case_number') ?: data_get($event->metadata, 'case_id', 'created')),
                    'success',
                    $event
                ),
                default => $this->row('Lead event', $name, null, 'neutral', $event),
            };
        });
    }

    public function documentReviewFeed(?CarbonInterface $from = null, ?CarbonInterface $to = null, int $limit = 8, array $filters = []): Collection
    {
        $events = $this->events(['document.uploaded', 'document.review_confirmed', 'document.review_rejected'], $from, $to, $limit, $filters);
        $documents = Document::query()
            ->whereIn('id', $events->pluck('entity_id')->filter()->unique())
            ->with('taxCase')
            ->get()
            ->keyBy('id');

        return $events->map(function (PlatformEvent $event) use ($documents) {
            $document = $documents->get($event->entity_id);
            $filename = data_get($event->metadata, 'filename')
                ?: data_get($event->metadata, 'document_name')
                ?: $document?->original_filename
                ?: 'Document #' . $event->entity_id;
            $caseNumber = $document?->taxCase?->case_number ?: data_get($event->metadata, 'case_id');

            return match ($event->event_type) {
                'document.uploaded' => $this->row(
                    'Upload captured',
                    $filename,
                    $caseNumber ? 'Case ' . $caseNumber : null,
                    'info',
                    $event
                ),
                'document.review_confirmed' => $this->row(
                    'Review confirmed',
                    $filename,
                    data_get($event->metadata, 'checklist_item_label'),
                    'success',
                    $event
                ),
                'document.review_rejected' => $this->row(
                    'Review rejected',
                    $filename,
                    $this->headline(data_get($event->metadata, 'reason_code')),
                    'danger',
                    $event
                ),
                default => $this->row('Document event', $filename, null, 'neutral', $event),
            };
        });
    }

    public function bookkeepingFeed(?CarbonInterface $from = null, ?CarbonInterface $to = null, int $limit = 8, array $filters = []): Collection
    {
        $events = $this->events([
            'bookkeeping.request_input',
            'bookkeeping.remind_input',
            'bookkeeping.request_resolved',
            'bookkeeping.upload_confirmed',
            'bookkeeping.upload_rejected',
            'bookkeeping.month_closed',
        ], $from, $to, $limit, $filters);

        $cases = TaxCase::query()
            ->whereIn('id', $events->pluck('entity_id')->filter()->unique())
            ->with('client')
            ->get()
            ->keyBy('id');

        return $events->map(function (PlatformEvent $event) use ($cases) {
            $case = $cases->get($event->entity_id);
            $caseLabel = $case?->case_number ?: 'Case #' . $event->entity_id;
            $period = data_get($event->metadata, 'period_label');
            $item = data_get($event->metadata, 'checklist_item_label');

            return match ($event->event_type) {
                'bookkeeping.request_input' => $this->row('Input requested', $caseLabel, $this->joinDetail([$period, $item]), 'warning', $event),
                'bookkeeping.remind_input' => $this->row('Reminder logged', $caseLabel, $this->joinDetail([$period, $item]), 'warning', $event),
                'bookkeeping.request_resolved' => $this->row('Request resolved', $caseLabel, $this->joinDetail([$period, $item]), 'success', $event),
                'bookkeeping.upload_confirmed' => $this->row('Upload confirmed', $caseLabel, $this->joinDetail([$period, data_get($event->metadata, 'document_name')]), 'success', $event),
                'bookkeeping.upload_rejected' => $this->row('Upload rejected', $caseLabel, $this->joinDetail([$period, $this->headline(data_get($event->metadata, 'review_reason_code'))]), 'danger', $event),
                'bookkeeping.month_closed' => $this->row('Month closed', $caseLabel, $period, 'review', $event),
                default => $this->row('Bookkeeping event', $caseLabel, $period, 'neutral', $event),
            };
        });
    }

    public function portalResponsivenessFeed(?CarbonInterface $from = null, ?CarbonInterface $to = null, int $limit = 8, array $filters = []): Collection
    {
        $events = $this->events(['communication.sent', 'communication.replied'], $from, $to, $limit, $filters);
        $cases = TaxCase::query()
            ->whereIn('id', $events->pluck(fn ($event) => data_get($event->metadata, 'case_id'))->filter()->unique())
            ->get()
            ->keyBy('id');

        return $events->map(function (PlatformEvent $event) use ($cases) {
            $caseId = data_get($event->metadata, 'case_id');
            $case = $cases->get($caseId);
            $caseLabel = $case?->case_number ?: ($caseId ? 'Case #' . $caseId : 'Communication');
            $channel = data_get($event->metadata, 'channel');

            return match ($event->event_type) {
                'communication.sent' => $this->row('Staff message sent', $caseLabel, $channel ? strtoupper($channel) : null, 'info', $event),
                'communication.replied' => $this->row('Client reply received', $caseLabel, $channel ? strtoupper($channel) : null, 'review', $event),
                default => $this->row('Communication event', $caseLabel, null, 'neutral', $event),
            };
        });
    }

    private function events(array $eventTypes, ?CarbonInterface $from, ?CarbonInterface $to, int $limit, array $filters = []): Collection
    {
        return PlatformEvent::query()
            ->forEventTypes($eventTypes)
            ->inWindow($from, $to)
            ->forServiceLine($filters['service_line'] ?? null)
            ->forModule($filters['module'] ?? null)
            ->latest('event_at')
            ->limit($limit)
            ->get();
    }

    private function row(string $label, string $title, ?string $detail, string $tone, PlatformEvent $event): array
    {
        return [
            'label' => $label,
            'title' => $title,
            'detail' => $detail,
            'tone' => $tone,
            'event_type' => $event->event_type,
            'event_at' => $event->event_at,
            'actor_type' => $event->actor_type,
            'service_line' => $event->service_line,
            'entity_id' => $event->entity_id,
        ];
    }

    private function headline(?string $value): ?string
    {
        if (!$value) {
            return null;
        }

        return str($value)->replace('_', ' ')->headline()->value();
    }

    private function joinDetail(array $parts): ?string
    {
        $parts = array_values(array_filter($parts, fn ($value) => is_string($value) && trim($value) !== ''));

        return empty($parts) ? null : implode(' • ', $parts);
    }
}
