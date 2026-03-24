<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortalAnswer extends Model
{
    use HasFactory;

    protected $fillable = [
        'portal_question_id', 'answered_by', 'answer', 'attachments',
    ];

    protected $casts = [
        'attachments' => 'array',
    ];

    public function question(): BelongsTo
    {
        return $this->belongsTo(PortalQuestion::class, 'portal_question_id');
    }

    public function answeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'answered_by');
    }

    protected static function booted(): void
    {
        static::created(function (PortalAnswer $answer) {
            $answer->question->update(['is_answered' => true]);
        });
    }
}
