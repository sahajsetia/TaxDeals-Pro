<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReviewFlag extends Model
{
    use HasFactory;

    protected $fillable = [
        'review_packet_id', 'case_id', 'severity', 'category',
        'title', 'description', 'is_resolved', 'resolved_by',
        'resolution_notes', 'resolved_at',
    ];

    protected $casts = [
        'is_resolved' => 'boolean',
        'resolved_at' => 'datetime',
    ];

    public function reviewPacket(): BelongsTo
    {
        return $this->belongsTo(ReviewPacket::class);
    }

    public function taxCase(): BelongsTo
    {
        return $this->belongsTo(TaxCase::class, 'case_id');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function resolve(int $userId, string $notes): void
    {
        $this->update([
            'is_resolved' => true,
            'resolved_by' => $userId,
            'resolution_notes' => $notes,
            'resolved_at' => now(),
        ]);
    }
}
