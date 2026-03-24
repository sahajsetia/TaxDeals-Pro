<?php

namespace App\Models;

use App\Services\Analytics\PlatformEventRecorder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Lead extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid', 'first_name', 'last_name', 'email', 'phone',
        'service_type_id', 'lead_source_id', 'source_page', 'status',
        'score', 'urgency', 'intake_answers', 'ai_notes',
        'recommended_action', 'assigned_to', 'converted_to_client_id',
        'organization_id', 'metadata',
    ];

    protected $casts = [
        'intake_answers' => 'array',
        'metadata' => 'array',
        'score' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (Lead $lead) {
            if (empty($lead->uuid)) {
                $lead->uuid = (string) Str::uuid();
            }
        });

        static::created(function (Lead $lead) {
            app(PlatformEventRecorder::class)->recordForModel('lead.created', $lead, [
                'metadata' => [
                    'status' => $lead->status,
                    'source_page' => $lead->source_page,
                    'service_type_id' => $lead->service_type_id,
                    'lead_source_id' => $lead->lead_source_id,
                    'urgency' => $lead->urgency,
                ],
            ]);
        });
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(ServiceType::class);
    }

    public function leadSource(): BelongsTo
    {
        return $this->belongsTo(LeadSource::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function convertedClient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'converted_to_client_id');
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function cases(): HasMany
    {
        return $this->hasMany(TaxCase::class);
    }

    public function communications(): HasMany
    {
        return $this->hasMany(Communication::class);
    }

    public function aiRuns(): HasMany
    {
        return $this->hasMany(AiRun::class);
    }

    public function scopeNew($query)
    {
        return $query->where('status', 'new');
    }

    public function scopeQualified($query)
    {
        return $query->where('status', 'qualified');
    }

    public function scopeHighScore($query, int $min = 70)
    {
        return $query->where('score', '>=', $min);
    }
}
