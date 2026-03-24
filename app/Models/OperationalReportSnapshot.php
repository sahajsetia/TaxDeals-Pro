<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OperationalReportSnapshot extends Model
{
    use HasFactory;

    protected $fillable = [
        'window_key',
        'window_label',
        'captured_by_user_id',
        'captured_at',
        'generated_from',
        'generated_to',
        'latest_event_at',
        'report_payload',
    ];

    protected $casts = [
        'captured_at' => 'datetime',
        'generated_from' => 'datetime',
        'generated_to' => 'datetime',
        'latest_event_at' => 'datetime',
        'report_payload' => 'array',
    ];

    public function capturedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'captured_by_user_id');
    }
}
