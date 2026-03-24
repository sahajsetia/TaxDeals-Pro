<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaseTask extends Model
{
    use HasFactory;

    protected $fillable = [
        'case_id', 'assigned_to', 'created_by', 'title', 'description',
        'status', 'priority', 'due_date', 'ai_generated', 'completed_at',
    ];

    protected $casts = [
        'due_date' => 'date',
        'ai_generated' => 'boolean',
        'completed_at' => 'datetime',
    ];

    public function taxCase(): BelongsTo
    {
        return $this->belongsTo(TaxCase::class, 'case_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function markComplete(): void
    {
        $this->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);
    }

    public function scopePending($query)
    {
        return $query->whereIn('status', ['pending', 'in_progress']);
    }

    public function scopeOverdue($query)
    {
        return $query->where('due_date', '<', now()->toDateString())
            ->whereIn('status', ['pending', 'in_progress']);
    }
}
