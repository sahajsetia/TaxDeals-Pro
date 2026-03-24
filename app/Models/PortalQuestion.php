<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PortalQuestion extends Model
{
    use HasFactory;

    protected $fillable = [
        'case_id', 'asked_by', 'question', 'priority', 'is_answered',
    ];

    protected $casts = [
        'is_answered' => 'boolean',
    ];

    public function taxCase(): BelongsTo
    {
        return $this->belongsTo(TaxCase::class, 'case_id');
    }

    public function askedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asked_by');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(PortalAnswer::class);
    }

    public function scopeUnanswered($query)
    {
        return $query->where('is_answered', false);
    }
}
