<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class AiRun extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid', 'agent_type', 'case_id', 'lead_id', 'triggered_by',
        'status', 'input_data', 'output_data', 'error_message',
        'tokens_used', 'duration_ms',
    ];

    protected $casts = [
        'input_data' => 'array',
        'output_data' => 'array',
        'tokens_used' => 'integer',
        'duration_ms' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (AiRun $run) {
            if (empty($run->uuid)) {
                $run->uuid = (string) Str::uuid();
            }
        });
    }

    public function taxCase(): BelongsTo
    {
        return $this->belongsTo(TaxCase::class, 'case_id');
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }

    public function actions(): HasMany
    {
        return $this->hasMany(AgentAction::class, 'ai_run_id');
    }

    public function outputs(): HasMany
    {
        return $this->hasMany(AiOutput::class, 'ai_run_id');
    }

    public function markCompleted(array $outputData = []): void
    {
        $this->update([
            'status' => 'completed',
            'output_data' => $outputData,
            'duration_ms' => now()->diffInMilliseconds($this->created_at),
        ]);
    }

    public function markFailed(string $error): void
    {
        $this->update([
            'status' => 'failed',
            'error_message' => $error,
            'duration_ms' => now()->diffInMilliseconds($this->created_at),
        ]);
    }
}
