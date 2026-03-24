<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Referral extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'ref_name',
        'ref_email',
        'ref_phone',
        'comments',
        'user_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}


