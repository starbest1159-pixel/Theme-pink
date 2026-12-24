<?php

namespace App\Models;

use App\Models\Concerns\HasUniqueSlug;
use App\Models\Concerns\Loggable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Movie extends Model
{
    use HasUniqueSlug, Loggable, SoftDeletes;

    public const SUBJECT_NAME = 'หนัง';
    public const STATUSES = ['draft' => 'ฉบับร่าง', 'published' => 'เผยแพร่แล้ว', 'archived' => 'เก็บถาวร'];
    public const AGE_RATINGS = ['G', 'PG', '13+', '15+', '18+'];

    protected $fillable = [
        'title', 'original_title', 'slug', 'synopsis', 'release_year', 'duration_min', 'age_rating',
        'imdb_score', 'director', 'cast', 'country', 'language', 'poster', 'backdrop',
        'trailer_url', 'video_url', 'is_premium', 'price', 'status', 'is_featured', 'views', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'is_premium' => 'boolean',
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
            'price' => 'decimal:2',
            'imdb_score' => 'decimal:1',
        ];
    }

    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        return $q->when($term, fn ($q) => $q->where(function ($q) use ($term) {
            $q->where('title', 'like', "%{$term}%")
                ->orWhere('original_title', 'like', "%{$term}%")
                ->orWhere('director', 'like', "%{$term}%")
                ->orWhere('cast', 'like', "%{$term}%");
        }));
    }

    public function getPosterUrlAttribute(): string
    {
        return $this->poster
            ? Storage::disk('public')->url($this->poster)
            : self::placeholder($this->title);
    }

    public function getBackdropUrlAttribute(): ?string
    {
        return $this->backdrop ? Storage::disk('public')->url($this->backdrop) : null;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getDurationTextAttribute(): ?string
    {
        if (! $this->duration_min) {
            return null;
        }

        return intdiv($this->duration_min, 60).' ชม. '.($this->duration_min % 60).' นาที';
    }

    /** โปสเตอร์สำรอง (SVG อัตราส่วน 2:3) เมื่อยังไม่ได้อัปโหลดรูป */
    public static function placeholder(?string $title = ''): string
    {
        $initial = htmlspecialchars(mb_substr(trim($title ?? '') ?: '?', 0, 1), ENT_XML1);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 300"><rect width="200" height="300" fill="#2A3744"/>'
            .'<rect x="10" y="10" width="180" height="280" fill="none" stroke="#4A5B6C" stroke-width="2" stroke-dasharray="6 6"/>'
            .'<text x="100" y="175" font-size="90" text-anchor="middle" fill="#8FA1B3" font-family="sans-serif">'.$initial.'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    public function logLabel(): string
    {
        return $this->title;
    }
}
