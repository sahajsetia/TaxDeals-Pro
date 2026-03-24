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

class TaxCase extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'cases';

    protected $fillable = [
        'uuid', 'case_number', 'client_id', 'organization_id',
        'service_type_id', 'lead_id', 'tax_year', 'status', 'priority',
        'assigned_preparer_id', 'assigned_reviewer_id', 'internal_notes',
        'ai_summary', 'risk_flags', 'engagement_fee', 'payment_status',
        'engagement_signed', 'engagement_signed_at', 'filing_deadline',
        'completed_at', 'metadata',
    ];

    protected $casts = [
        'risk_flags' => 'array',
        'metadata' => 'array',
        'engagement_signed' => 'boolean',
        'engagement_signed_at' => 'datetime',
        'filing_deadline' => 'date',
        'completed_at' => 'datetime',
        'engagement_fee' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (TaxCase $case) {
            if (empty($case->uuid)) {
                $case->uuid = (string) Str::uuid();
            }
            if (empty($case->case_number)) {
                $case->case_number = static::generateCaseNumber();
            }
        });
    }

    public static function generateCaseNumber(): string
    {
        $year = now()->year;
        $latest = static::withTrashed()
            ->where('case_number', 'like', "UTD-{$year}-%")
            ->orderByDesc('case_number')
            ->value('case_number');

        $nextNum = 1;
        if ($latest) {
            $parts = explode('-', $latest);
            $nextNum = (int) end($parts) + 1;
        }

        return sprintf('UTD-%d-%06d', $year, $nextNum);
    }

    // Relationships
    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(ServiceType::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function assignedPreparer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_preparer_id');
    }

    public function assignedReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_reviewer_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'case_id');
    }

    public function checklists(): HasMany
    {
        return $this->hasMany(Checklist::class, 'case_id');
    }

    public function missingItems(): HasMany
    {
        return $this->hasMany(MissingItem::class, 'case_id');
    }

    public function portalQuestions(): HasMany
    {
        return $this->hasMany(PortalQuestion::class, 'case_id');
    }

    public function communications(): HasMany
    {
        return $this->hasMany(Communication::class, 'case_id');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(CaseStatusHistory::class, 'case_id')->orderByDesc('created_at');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(CaseTask::class, 'case_id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(CaseNote::class, 'case_id');
    }

    public function aiRuns(): HasMany
    {
        return $this->hasMany(AiRun::class, 'case_id');
    }

    public function aiOutputs(): HasMany
    {
        return $this->hasMany(AiOutput::class, 'case_id');
    }

    public function reviewPackets(): HasMany
    {
        return $this->hasMany(ReviewPacket::class, 'case_id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(Approval::class, 'case_id');
    }

    public function latestReviewPacket(): HasOne
    {
        return $this->hasOne(ReviewPacket::class, 'case_id')->latestOfMany();
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->whereNotIn('status', ['completed', 'cancelled']);
    }

    public function scopeForPreparer($query, int $userId)
    {
        return $query->where('assigned_preparer_id', $userId);
    }

    public function scopeForReviewer($query, int $userId)
    {
        return $query->where('assigned_reviewer_id', $userId);
    }

    public function scopeNeedsReview($query)
    {
        return $query->where('status', 'in_review');
    }

    // Helpers
    public function transitionStatus(string $newStatus, ?int $changedBy = null, ?string $notes = null): void
    {
        $oldStatus = $this->status;
        $this->update(['status' => $newStatus]);

        $this->statusHistory()->create([
            'from_status' => $oldStatus,
            'to_status' => $newStatus,
            'changed_by' => $changedBy,
            'notes' => $notes,
        ]);

        if ($oldStatus !== $newStatus) {
            app(PlatformEventRecorder::class)->recordForModel('case.status_changed', $this, [
                'actor_id' => $changedBy,
                'module' => $this->serviceType?->slug === 'bookkeeping' ? 'bookkeeping' : 'case_operations',
                'metadata' => [
                    'from_status' => $oldStatus,
                    'to_status' => $newStatus,
                    'note' => $notes,
                    'lead_id' => $this->lead_id,
                    'client_id' => $this->client_id,
                ],
            ]);
        }
    }

    public function getCompletionPercentageAttribute(): int
    {
        $statusWeights = [
            'intake' => 5, 'documents_pending' => 15, 'organizing' => 25,
            'in_preparation' => 40, 'quality_check' => 55, 'in_review' => 65,
            'client_review' => 75, 'revisions' => 70, 'approved' => 85,
            'filing' => 90, 'filed' => 95, 'completed' => 100,
            'on_hold' => 0, 'cancelled' => 0,
        ];

        return $statusWeights[$this->status] ?? 0;
    }
}
