<?php

namespace App\Models;

use App\Models\Concerns\HasUniqueSlug;
use App\Models\Concerns\Loggable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

class Genre extends Model
{
    use HasUniqueSlug, Loggable;

    public const SUBJECT_NAME = 'หมวดหมู่';

    protected $fillable = ['name', 'slug', 'description', 'image', 'sort_order'];

    public function movies(): BelongsToMany
    {
        return $this->belongsToMany(Movie::class);
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }

    public function logLabel(): string
    {
        return $this->name;
    }
}
