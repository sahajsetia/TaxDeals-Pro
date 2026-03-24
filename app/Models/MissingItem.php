<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class MissingItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'case_id', 'checklist_item_id', 'label', 'description',
        'status', 'reminder_count', 'last_reminded_at', 'received_at',
    ];

    protected $casts = [
        'last_reminded_at' => 'datetime',
        'received_at' => 'datetime',
    ];

    public function taxCase(): BelongsTo
    {
        return $this->belongsTo(TaxCase::class, 'case_id');
    }

    public function checklistItem(): BelongsTo
    {
        return $this->belongsTo(ChecklistItem::class);
    }

    public function checklist(): HasOneThrough
    {
        return $this->hasOneThrough(
            Checklist::class,
            ChecklistItem::class,
            'id',
            'id',
            'checklist_item_id',
            'checklist_id'
        );
    }

    public function scopeMissing($query)
    {
        return $query->whereIn('status', ['missing', 'requested']);
    }

    public function markReceived(): void
    {
        $this->update([
            'status' => 'received',
            'received_at' => now(),
        ]);
    }
}
