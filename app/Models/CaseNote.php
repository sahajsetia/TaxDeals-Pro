<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CaseNote extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'case_id', 'user_id', 'content', 'is_internal', 'ai_generated',
    ];

    protected $casts = [
        'is_internal' => 'boolean',
        'ai_generated' => 'boolean',
    ];

    public function taxCase(): BelongsTo
    {
        return $this->belongsTo(TaxCase::class, 'case_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeInternal($query)
    {
        return $query->where('is_internal', true);
    }

    public function scopeClientVisible($query)
    {
        return $query->where('is_internal', false);
    }
}
