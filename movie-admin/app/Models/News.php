<?php

namespace App\Models;

use App\Models\Concerns\HasUniqueSlug;
use App\Models\Concerns\Loggable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class News extends Model
{
    use HasUniqueSlug, Loggable;

    public const SUBJECT_NAME = 'ข่าว';

    protected $table = 'news';

    protected $fillable = ['title', 'slug', 'excerpt', 'body', 'image', 'is_published', 'published_at'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'published_at' => 'datetime'];
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }

    public function logLabel(): string
    {
        return $this->title;
    }
}
