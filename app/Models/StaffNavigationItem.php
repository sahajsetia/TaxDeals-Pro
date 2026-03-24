<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffNavigationItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'item_key',
        'item_type',
        'title',
        'subtitle',
        'href',
        'meta',
        'is_favorite',
        'favorited_at',
        'last_accessed_at',
    ];

    protected $casts = [
        'meta' => 'array',
        'is_favorite' => 'boolean',
        'favorited_at' => 'datetime',
        'last_accessed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
