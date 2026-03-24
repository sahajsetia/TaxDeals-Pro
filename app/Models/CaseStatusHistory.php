<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaseStatusHistory extends Model
{
    use HasFactory;

    protected $table = 'case_status_history';

    protected $fillable = [
        'case_id', 'from_status', 'to_status', 'changed_by', 'notes',
    ];

    public function taxCase(): BelongsTo
    {
        return $this->belongsTo(TaxCase::class, 'case_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
