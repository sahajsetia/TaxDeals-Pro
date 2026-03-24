<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles, SoftDeletes;

    protected $fillable = [
        'name', 'email', 'password', 'role', 'phone', 'avatar',
        'organization_id', 'ssn_last_four', 'date_of_birth',
        'address', 'city', 'state', 'zip', 'filing_status',
        'timezone', 'last_login_at', 'portal_onboarded',
    ];

    protected $hidden = [
        'password', 'remember_token', 'ssn_last_four',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'date_of_birth' => 'date',
            'last_login_at' => 'datetime',
            'portal_onboarded' => 'boolean',
        ];
    }

    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn ($word) => Str::substr($word, 0, 1))
            ->implode('');
    }

    // Relationships
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function cases(): HasMany
    {
        return $this->hasMany(TaxCase::class, 'client_id');
    }

    public function assignedCases(): HasMany
    {
        return $this->hasMany(TaxCase::class, 'assigned_preparer_id');
    }

    public function reviewCases(): HasMany
    {
        return $this->hasMany(TaxCase::class, 'assigned_reviewer_id');
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class, 'assigned_to');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'uploaded_by');
    }

    public function communications(): HasMany
    {
        return $this->hasMany(Communication::class, 'user_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(CaseTask::class, 'assigned_to');
    }

    // Role helpers
    public function isClient(): bool
    {
        return $this->hasRole('Client');
    }

    public function isStaff(): bool
    {
        return $this->hasAnyRole(['Admin', 'Staff', 'Preparer', 'Reviewer', 'Editor']);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('Admin');
    }

    // Scopes
    public function scopeClients($query)
    {
        return $query->role('Client');
    }

    public function scopeStaff($query)
    {
        return $query->role(['Admin', 'Staff', 'Preparer', 'Reviewer']);
    }
}
