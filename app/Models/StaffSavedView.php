<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffSavedView extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'surface_key',
        'route_name',
        'name',
        'query_params',
        'is_pinned',
        'last_opened_at',
    ];

    protected $casts = [
        'query_params' => 'array',
        'is_pinned' => 'boolean',
        'last_opened_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
