<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ReviewPacket extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid', 'case_id', 'prepared_by', 'assigned_reviewer', 'summary',
        'key_changes', 'unusual_items', 'missing_forms', 'overall_confidence',
        'status', 'reviewer_notes', 'submitted_at', 'reviewed_at',
    ];

    protected $casts = [
        'key_changes' => 'array',
        'unusual_items' => 'array',
        'missing_forms' => 'array',
        'overall_confidence' => 'decimal:4',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (ReviewPacket $packet) {
            if (empty($packet->uuid)) {
                $packet->uuid = (string) Str::uuid();
            }
        });
    }

    public function taxCase(): BelongsTo
    {
        return $this->belongsTo(TaxCase::class, 'case_id');
    }

    public function preparer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_reviewer');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(Approval::class, 'review_packet_id');
    }

    public function flags(): HasMany
    {
        return $this->hasMany(ReviewFlag::class);
    }

    public function criticalFlags(): HasMany
    {
        return $this->hasMany(ReviewFlag::class)->where('severity', 'critical')->where('is_resolved', false);
    }

    public function hasUnresolvedCritical(): bool
    {
        return $this->criticalFlags()->exists();
    }
}
