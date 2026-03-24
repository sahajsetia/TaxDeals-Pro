<?php

namespace App\Services\Analytics;

use App\Models\ChecklistItem;
use App\Models\Communication;
use App\Models\Document;
use App\Models\Lead;
use App\Models\PlatformEvent;
use App\Models\TaxCase;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class PlatformEventRecorder
{
    private ?bool $eventsTableExists = null;

    public function record(string $eventType, string $entityType, mixed $entityId = null, array $context = []): ?PlatformEvent
    {
        if (!$this->eventsAvailable()) {
            return null;
        }

        $actorId = array_key_exists('actor_id', $context) ? $this->nullableInt($context['actor_id']) : auth()->id();
        $actorType = $context['actor_type'] ?? $this->resolveActorType($actorId);
        $eventAt = $this->normalizeEventAt($context['event_at'] ?? null);
        $metadata = is_array($context['metadata'] ?? null) ? $context['metadata'] : [];

        return PlatformEvent::create([
            'event_type' => $eventType,
            'entity_type' => $entityType,
            'entity_id' => $this->nullableInt($entityId),
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'service_line' => $context['service_line'] ?? null,
            'module' => $context['module'] ?? null,
            'event_at' => $eventAt,
            'metadata' => $metadata,
        ]);
    }

    public function recordForModel(string $eventType, Model $model, array $context = []): ?PlatformEvent
    {
        [$entityType, $serviceLine, $module] = $this->modelContext($model);

        return $this->record($eventType, $entityType, $model->getKey(), array_merge([
            'service_line' => $context['service_line'] ?? $serviceLine,
            'module' => $context['module'] ?? $module,
        ], $context));
    }

    private function eventsAvailable(): bool
    {
        if ($this->eventsTableExists === null) {
            $this->eventsTableExists = Schema::hasTable('platform_events');
        }

        return $this->eventsTableExists;
    }

    private function modelContext(Model $model): array
    {
        return match (true) {
            $model instanceof Lead => ['lead', $model->serviceType?->slug, 'lead_conversion'],
            $model instanceof TaxCase => ['case', $model->serviceType?->slug, $model->serviceType?->slug === 'bookkeeping' ? 'bookkeeping' : 'case_operations'],
            $model instanceof Document => ['document', $model->taxCase?->serviceType?->slug, 'documents'],
            $model instanceof Communication => ['communication', $model->taxCase?->serviceType?->slug ?? $model->lead?->serviceType?->slug, 'communications'],
            $model instanceof ChecklistItem => ['checklist_item', $model->checklist?->taxCase?->serviceType?->slug, 'documents'],
            default => [str($model::class)->classBasename()->snake()->value(), null, null],
        };
    }

    private function resolveActorType(?int $actorId): ?string
    {
        if ($actorId === null) {
            return auth()->check() ? $this->actorTypeFromUser(auth()->user()) : 'guest';
        }

        $actor = auth()->id() === $actorId ? auth()->user() : User::find($actorId);
        if (!$actor instanceof User) {
            return 'system';
        }

        return $this->actorTypeFromUser($actor);
    }

    private function actorTypeFromUser(?User $user): ?string
    {
        if (!$user) {
            return null;
        }

        if ($user->hasRole('Client')) {
            return 'client';
        }

        if ($user->hasAnyRole(['Admin', 'Staff', 'Preparer', 'Reviewer', 'Editor'])) {
            return 'staff';
        }

        return 'user';
    }

    private function normalizeEventAt(mixed $value): Carbon
    {
        if ($value instanceof Carbon) {
            return $value;
        }

        if (is_string($value) && trim($value) !== '') {
            return Carbon::parse($value);
        }

        return now();
    }

    private function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }
}
