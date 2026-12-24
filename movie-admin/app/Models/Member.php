<?php

namespace App\Models;

use App\Models\Concerns\Loggable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Member extends Model
{
    use Loggable;

    public const SUBJECT_NAME = 'สมาชิก';
    public const GENDERS = ['male' => 'ชาย', 'female' => 'หญิง', 'other' => 'อื่น ๆ'];
    public const STATUSES = ['active' => 'ใช้งานปกติ', 'suspended' => 'ระงับ'];

    protected $fillable = ['first_name', 'last_name', 'email', 'phone', 'birthday', 'gender', 'address', 'password', 'status'];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return ['birthday' => 'date', 'password' => 'hashed'];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        return $q->when($term, fn ($q) => $q->where(function ($q) use ($term) {
            $q->where('first_name', 'like', "%{$term}%")
                ->orWhere('last_name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%");
        }));
    }

    public function getFullNameAttribute(): string
    {
        return $this->first_name.' '.$this->last_name;
    }

    public function logLabel(): string
    {
        return $this->full_name;
    }
}
