<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Carbon\CarbonInterface;

class PlatformEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_type',
        'entity_type',
        'entity_id',
        'actor_type',
        'actor_id',
        'service_line',
        'module',
        'event_at',
        'metadata',
    ];

    protected $casts = [
        'event_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function scopeForEventTypes(Builder $query, array $eventTypes): Builder
    {
        return $query->whereIn('event_type', $eventTypes);
    }

    public function scopeInWindow(Builder $query, ?CarbonInterface $from = null, ?CarbonInterface $to = null): Builder
    {
        return $query
            ->when($from, fn (Builder $builder) => $builder->where('event_at', '>=', $from))
            ->when($to, fn (Builder $builder) => $builder->where('event_at', '<=', $to));
    }

    public function scopeForServiceLine(Builder $query, ?string $serviceLine = null): Builder
    {
        if ($serviceLine === null || $serviceLine === '') {
            return $query;
        }

        if ($serviceLine === '__unassigned') {
            return $query->whereNull('service_line');
        }

        return $query->where('service_line', $serviceLine);
    }

    public function scopeForModule(Builder $query, ?string $module = null): Builder
    {
        if ($module === null || $module === '') {
            return $query;
        }

        if ($module === '__unassigned') {
            return $query->whereNull('module');
        }

        return $query->where('module', $module);
    }
}
