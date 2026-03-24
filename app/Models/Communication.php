<?php

namespace App\Models;

use App\Services\Analytics\PlatformEventRecorder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Communication extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid', 'case_id', 'lead_id', 'user_id', 'sent_by',
        'template_id', 'channel', 'direction', 'subject', 'body',
        'status', 'ai_generated', 'sent_at', 'read_at', 'metadata',
    ];

    protected $casts = [
        'ai_generated' => 'boolean',
        'sent_at' => 'datetime',
        'read_at' => 'datetime',
        'metadata' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (Communication $comm) {
            if (empty($comm->uuid)) {
                $comm->uuid = (string) Str::uuid();
            }
        });

        static::created(function (Communication $comm) {
            app(PlatformEventRecorder::class)->recordForModel(
                $comm->direction === 'inbound' ? 'communication.replied' : 'communication.sent',
                $comm,
                [
                    'actor_id' => $comm->sent_by,
                    'metadata' => [
                        'case_id' => $comm->case_id,
                        'lead_id' => $comm->lead_id,
                        'recipient_user_id' => $comm->user_id,
                        'channel' => $comm->channel,
                        'direction' => $comm->direction,
                        'status' => $comm->status,
                        'sent_at' => optional($comm->sent_at)->toIso8601String(),
                    ],
                ]
            );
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

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(CommunicationTemplate::class, 'template_id');
    }
}
