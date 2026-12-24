<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;

/** บันทึกประวัติ เพิ่ม/แก้ไข/ลบ อัตโนมัติ เมื่อมีแอดมินล็อกอินอยู่ */
trait Loggable
{
    public static function bootLoggable(): void
    {
        static::created(fn ($m) => ActivityLog::record('created', $m));
        static::updated(function ($m) {
            $changed = array_keys($m->getChanges());
            if (array_diff($changed, ['updated_at', 'views', 'last_login_at', 'remember_token']) !== []) {
                ActivityLog::record('updated', $m);
            }
        });
        static::deleted(fn ($m) => ActivityLog::record('deleted', $m));
    }

    abstract public function logLabel(): string;

    public static function subjectName(): string
    {
        return static::SUBJECT_NAME;
    }
}
