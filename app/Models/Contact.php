<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Contact extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'name',
        'email',
        'phone',
        'message',
        'assigned_user',
        'availability',
    ];

    protected $casts = [
        'availability' => 'array',
    ];

    public function assignedUser()
    {
        return $this->belongsTo(\App\Models\User::class, 'assigned_user');
    }

    /**
     * Get formatted availability for display
     */
    public function getFormattedAvailability()
    {
        if (!$this->availability) {
            return null;
        }

        return [
            'date' => \Carbon\Carbon::parse($this->availability['date'])->format('M d, Y'),
            'slot' => $this->availability['slot'] ?? 'N/A',
            'timezone' => $this->availability['timezone'] ?? 'EST',
        ];
    }
}
