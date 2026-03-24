<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentAction extends Model
{
    use HasFactory;

    protected $fillable = [
        'ai_run_id', 'action', 'input', 'output', 'status',
        'requires_human_review', 'human_approved', 'reviewed_by', 'reviewed_at',
    ];

    protected $casts = [
        'input' => 'array',
        'output' => 'array',
        'requires_human_review' => 'boolean',
        'human_approved' => 'boolean',
        'reviewed_at' => 'datetime',
    ];

    public function aiRun(): BelongsTo
    {
        return $this->belongsTo(AiRun::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function approve(int $userId, ?string $notes = null): void
    {
        $this->update([
            'human_approved' => true,
            'reviewed_by' => $userId,
            'reviewed_at' => now(),
        ]);
    }

    public function reject(int $userId): void
    {
        $this->update([
            'human_approved' => false,
            'reviewed_by' => $userId,
            'reviewed_at' => now(),
        ]);
    }
}
