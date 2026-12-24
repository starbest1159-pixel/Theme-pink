<?php

namespace App\Models;

use App\Models\Concerns\Loggable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    use Loggable;

    public const SUBJECT_NAME = 'คำสั่งซื้อ';
    public const TYPES = ['rent' => 'เช่า', 'buy' => 'ซื้อขาด'];
    public const STATUSES = [
        'pending' => 'รอชำระเงิน', 'paid' => 'ชำระแล้ว',
        'cancelled' => 'ยกเลิก', 'refunded' => 'คืนเงินแล้ว',
    ];

    protected $fillable = ['order_no', 'member_id', 'movie_id', 'bank_id', 'type', 'amount', 'status', 'paid_at', 'expires_at', 'note'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function movie(): BelongsTo
    {
        return $this->belongsTo(Movie::class)->withTrashed();
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    public static function generateNumber(): string
    {
        do {
            $no = 'ORD-'.now()->format('Ymd').'-'.strtoupper(\Illuminate\Support\Str::random(4));
        } while (static::where('order_no', $no)->exists());

        return $no;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function logLabel(): string
    {
        return $this->order_no;
    }
}
