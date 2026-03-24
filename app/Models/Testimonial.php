<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Testimonial extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_name',
        'client_title',
        'headline',
        'quote',
        'service_line',
        'location_label',
        'rating',
        'photo_path',
        'video_url',
        'is_featured',
        'sort_order',
        'published_at',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'published_at' => 'datetime',
    ];

    public const SERVICE_LINES = [
        'general' => 'General trust proof',
        'bookkeeping' => 'Bookkeeping',
        'tax_filing' => 'Tax filing',
        'representation' => 'Representation',
        'entity_formation' => 'Entity formation',
        'compliance' => 'FBAR / FATCA / compliance',
        'outsourcing' => 'CPA outsourcing',
        'international' => 'Cross-border',
    ];

    public function scopePublished($query)
    {
        return $query->whereNotNull('published_at');
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function getPhotoUrlAttribute(): ?string
    {
        if (! $this->photo_path) {
            return null;
        }

        return Storage::url($this->photo_path);
    }

    public function getInitialsAttribute(): string
    {
        return Str::of($this->client_name)
            ->explode(' ')
            ->take(2)
            ->map(fn (string $word) => Str::upper(Str::substr($word, 0, 1)))
            ->implode('');
    }

    public function getServiceLineLabelAttribute(): ?string
    {
        if (! $this->service_line) {
            return null;
        }

        return self::SERVICE_LINES[$this->service_line] ?? str($this->service_line)->replace('_', ' ')->headline()->toString();
    }

    public function getVideoEmbedUrlAttribute(): ?string
    {
        if (! $this->video_url) {
            return null;
        }

        $url = trim($this->video_url);

        if (preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/)([A-Za-z0-9_-]{6,})~', $url, $matches)) {
            return 'https://www.youtube.com/embed/' . $matches[1];
        }

        if (preg_match('~vimeo\.com/(?:video/)?([0-9]+)~', $url, $matches)) {
            return 'https://player.vimeo.com/video/' . $matches[1];
        }

        return null;
    }
}
