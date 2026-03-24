<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChecklistItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'checklist_id', 'document_category_id', 'label', 'description',
        'is_required', 'is_complete', 'completed_by_document_id',
        'completed_at', 'sort_order',
    ];

    protected $casts = [
        'is_required' => 'boolean',
        'is_complete' => 'boolean',
        'completed_at' => 'datetime',
    ];

    public function checklist(): BelongsTo
    {
        return $this->belongsTo(Checklist::class);
    }

    public function documentCategory(): BelongsTo
    {
        return $this->belongsTo(DocumentCategory::class);
    }

    public function completedByDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'completed_by_document_id');
    }

    public function markComplete(?int $documentId = null): void
    {
        $this->update([
            'is_complete' => true,
            'completed_by_document_id' => $documentId,
            'completed_at' => now(),
        ]);

        $this->checklist->refreshCompletion();
    }
}
