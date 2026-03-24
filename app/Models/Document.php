<?php

namespace App\Models;

use App\Services\Analytics\PlatformEventRecorder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Document extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid', 'case_id', 'uploaded_by', 'category_id',
        'source_type', 'source_label',
        'original_filename', 'stored_path', 'file_hash', 'mime_type',
        'file_size', 'ai_classification', 'ai_confidence', 'ai_extracted_data',
        'status', 'rejection_reason', 'version', 'replaces_document_id',
        'duplicate_of_document_id', 'notes', 'metadata',
    ];

    protected $casts = [
        'file_size' => 'integer',
        'ai_confidence' => 'decimal:4',
        'version' => 'integer',
        'metadata' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (Document $doc) {
            if (empty($doc->uuid)) {
                $doc->uuid = (string) Str::uuid();
            }
        });

        static::created(function (Document $doc) {
            app(PlatformEventRecorder::class)->recordForModel('document.uploaded', $doc, [
                'actor_id' => $doc->uploaded_by,
                'module' => $doc->taxCase?->serviceType?->slug === 'bookkeeping' ? 'bookkeeping' : 'documents',
                'metadata' => [
                    'case_id' => $doc->case_id,
                    'category_id' => $doc->category_id,
                    'filename' => $doc->original_filename,
                    'mime_type' => $doc->mime_type,
                    'file_size' => $doc->file_size,
                    'status' => $doc->status,
                    'source_type' => $doc->resolved_source_type,
                    'source_label' => $doc->source_label,
                    'duplicate_of_document_id' => $doc->duplicate_of_document_id,
                    'replaces_document_id' => $doc->replaces_document_id,
                ],
            ]);
        });
    }

    public function taxCase(): BelongsTo
    {
        return $this->belongsTo(TaxCase::class, 'case_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(DocumentCategory::class, 'category_id');
    }

    public function replacedDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'replaces_document_id');
    }

    public function duplicateOfDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'duplicate_of_document_id');
    }

    public function replacementDocuments(): HasMany
    {
        return $this->hasMany(Document::class, 'replaces_document_id');
    }

    public function duplicateDocuments(): HasMany
    {
        return $this->hasMany(Document::class, 'duplicate_of_document_id');
    }

    public function getFileSizeFormattedAttribute(): string
    {
        $bytes = $this->file_size;
        if ($bytes >= 1048576) return round($bytes / 1048576, 1) . ' MB';
        if ($bytes >= 1024) return round($bytes / 1024, 1) . ' KB';
        return $bytes . ' B';
    }

    public function getResolvedSourceTypeAttribute(): string
    {
        if (is_string($this->source_type) && trim($this->source_type) !== '') {
            return trim($this->source_type);
        }

        if ($this->uploaded_by && $this->case_id && (int) $this->uploaded_by === (int) $this->taxCase?->client_id) {
            return 'portal_upload';
        }

        if ($this->uploader?->hasRole('Client')) {
            return 'portal_upload';
        }

        return 'staff_manual';
    }

    public function getSourceLabelTextAttribute(): string
    {
        $labels = [
            'portal_upload' => 'Portal Upload',
            'staff_manual' => 'Manual Staff Upload',
            'email_intake' => 'Email Intake',
            'whatsapp_import' => 'WhatsApp Import',
            'api_upload' => 'API Upload',
            'system_generated' => 'System Generated',
        ];

        return $this->source_label ?: ($labels[$this->resolved_source_type] ?? Str::headline(str_replace('_', ' ', $this->resolved_source_type)));
    }

    public function getSourceToneAttribute(): string
    {
        return match ($this->resolved_source_type) {
            'portal_upload' => 'info',
            'whatsapp_import', 'email_intake' => 'warning',
            'api_upload', 'system_generated' => 'ai',
            default => 'neutral',
        };
    }

    public function getIsSupersededAttribute(): bool
    {
        return $this->relationLoaded('replacementDocuments')
            ? $this->replacementDocuments->isNotEmpty()
            : $this->replacementDocuments()->exists();
    }

    public function getDownloadUrl(): string
    {
        return Storage::disk('private')->url($this->stored_path);
    }

    public function getExtractionPayload(): array
    {
        $decoded = is_string($this->ai_extracted_data)
            ? json_decode($this->ai_extracted_data, true)
            : null;

        if (is_array($decoded) && isset($decoded['extraction']) && is_array($decoded['extraction'])) {
            return $this->ensureExtractionPayloadShape($decoded);
        }

        if (is_string($this->ai_extracted_data) && trim($this->ai_extracted_data) !== '') {
            $legacy = $this->defaultExtractionPayload();
            $legacy['extraction']['status'] = 'completed';
            $legacy['extraction']['raw_valid'] = true;
            $legacy['extraction']['completed_at'] = now()->toIso8601String();
            $legacy['raw_text'] = $this->ai_extracted_data;
            return $legacy;
        }

        return $this->defaultExtractionPayload();
    }

    public function saveExtractionPayload(array $payload): void
    {
        $this->update([
            'ai_extracted_data' => json_encode(
                $this->ensureExtractionPayloadShape($payload),
                JSON_UNESCAPED_UNICODE
            ),
        ]);
    }

    public function markExtractionPending(string $engineName = 'local_text_extractor', string $engineVersion = 'v1'): void
    {
        $payload = $this->getExtractionPayload();
        $payload['extraction']['status'] = 'pending';
        $payload['extraction']['queued_at'] = now()->toIso8601String();
        $payload['extraction']['started_at'] = null;
        $payload['extraction']['completed_at'] = null;
        $payload['extraction']['failed_at'] = null;
        $payload['extraction']['confidence'] = null;
        $payload['extraction']['error'] = null;
        $payload['extraction']['raw_valid'] = false;
        $payload['extraction']['engine'] = [
            'name' => $engineName,
            'version' => $engineVersion,
        ];

        $this->saveExtractionPayload($payload);
    }

    private function defaultExtractionPayload(): array
    {
        return [
            'version' => 1,
            'extraction' => [
                'status' => 'pending',
                'confidence' => null,
                'queued_at' => null,
                'started_at' => null,
                'completed_at' => null,
                'failed_at' => null,
                'error' => null,
                'raw_valid' => false,
                'engine' => [
                    'name' => 'local_text_extractor',
                    'version' => 'v1',
                ],
            ],
            'raw_text' => null,
            'field_candidates' => [
                'w2' => [
                    'status' => 'pending',
                    'confidence' => null,
                    'fields' => [],
                    'updated_at' => null,
                ],
                'form_1099' => [
                    'status' => 'pending',
                    'confidence' => null,
                    'fields' => [],
                    'updated_at' => null,
                ],
                'paystub' => [
                    'status' => 'pending',
                    'confidence' => null,
                    'fields' => [],
                    'updated_at' => null,
                ],
            ],
        ];
    }

    private function ensureExtractionPayloadShape(array $payload): array
    {
        $defaults = $this->defaultExtractionPayload();

        $payload['version'] = $payload['version'] ?? $defaults['version'];
        $payload['extraction'] = array_merge($defaults['extraction'], $payload['extraction'] ?? []);
        $payload['raw_text'] = $payload['raw_text'] ?? $defaults['raw_text'];

        $payload['field_candidates'] = array_merge(
            $defaults['field_candidates'],
            is_array($payload['field_candidates'] ?? null) ? $payload['field_candidates'] : []
        );

        foreach (array_keys($defaults['field_candidates']) as $candidateKey) {
            $payload['field_candidates'][$candidateKey] = array_merge(
                $defaults['field_candidates'][$candidateKey],
                is_array($payload['field_candidates'][$candidateKey] ?? null)
                    ? $payload['field_candidates'][$candidateKey]
                    : []
            );
        }

        return $payload;
    }
}
