<?php

namespace App\Models;

use App\Models\Concerns\Loggable;
use Illuminate\Database\Eloquent\Model;

class Bank extends Model
{
    use Loggable;

    public const SUBJECT_NAME = 'บัญชีธนาคาร';

    protected $fillable = ['bank_name', 'account_name', 'account_no', 'branch', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function logLabel(): string
    {
        return $this->bank_name.' '.$this->account_no;
    }
}
