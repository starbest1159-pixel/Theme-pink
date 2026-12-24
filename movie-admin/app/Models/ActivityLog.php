<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'subject_type', 'subject_id', 'description', 'ip_address'];

    public const ACTIONS = [
        'created' => 'เพิ่ม', 'updated' => 'แก้ไข', 'deleted' => 'ลบ',
        'login' => 'เข้าสู่ระบบ', 'logout' => 'ออกจากระบบ',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getActionLabelAttribute(): string
    {
        return self::ACTIONS[$this->action] ?? $this->action;
    }

    public static function record(string $action, ?Model $subject = null, ?string $description = null): void
    {
        if (! Auth::check() && ! in_array($action, ['login'], true)) {
            return;
        }

        $label = $subject && method_exists($subject, 'logLabel') ? $subject->logLabel() : '';
        $type = $subject ? $subject::SUBJECT_NAME : null;
        $verb = self::ACTIONS[$action] ?? $action;

        static::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'subject_type' => $type,
            'subject_id' => $subject?->getKey(),
            'description' => $description ?? trim("{$verb} {$type} {$label}"),
            'ip_address' => request()?->ip(),
        ]);
    }
}
