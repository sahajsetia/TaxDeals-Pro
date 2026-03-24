<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiOutput extends Model
{
    use HasFactory;

    protected $fillable = [
        'ai_run_id', 'case_id', 'output_type', 'content',
        'structured_data', 'confidence', 'is_active',
    ];

    protected $casts = [
        'structured_data' => 'array',
        'confidence' => 'decimal:4',
        'is_active' => 'boolean',
    ];

    public function aiRun(): BelongsTo
    {
        return $this->belongsTo(AiRun::class);
    }

    public function taxCase(): BelongsTo
    {
        return $this->belongsTo(TaxCase::class, 'case_id');
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('output_type', $type)->where('is_active', true);
    }
}
