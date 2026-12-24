<?php

namespace App\Models;

use App\Models\Concerns\Loggable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/** ผู้ดูแลระบบ */
class User extends Authenticatable
{
    use HasFactory, Notifiable, Loggable;

    public const SUBJECT_NAME = 'ผู้ดูแลระบบ';
    public const ROLES = ['super_admin' => 'ผู้ดูแลสูงสุด', 'editor' => 'ผู้ดูแลเนื้อหา'];

    protected $fillable = ['name', 'email', 'phone', 'role', 'is_active', 'password', 'last_login_at'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function getRoleLabelAttribute(): string
    {
        return self::ROLES[$this->role] ?? $this->role;
    }

    public function logLabel(): string
    {
        return $this->email;
    }
}
