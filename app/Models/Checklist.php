<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Checklist extends Model
{
    use HasFactory;

    protected $fillable = [
        'case_id', 'name', 'description', 'type', 'is_complete',
    ];

    protected $casts = [
        'is_complete' => 'boolean',
    ];

    public function taxCase(): BelongsTo
    {
        return $this->belongsTo(TaxCase::class, 'case_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ChecklistItem::class)->orderBy('sort_order');
    }

    public function getProgressAttribute(): array
    {
        $total = $this->items()->count();
        $completed = $this->items()->where('is_complete', true)->count();

        return [
            'total' => $total,
            'completed' => $completed,
            'percentage' => $total > 0 ? round(($completed / $total) * 100) : 0,
        ];
    }

    public function refreshCompletion(): void
    {
        $allComplete = $this->items()->where('is_required', true)->where('is_complete', false)->doesntExist();
        $this->update(['is_complete' => $allComplete]);
    }
}
