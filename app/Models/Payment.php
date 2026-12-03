<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $guarded = [];
    protected $casts = ['amount' => 'decimal:2', 'paid_at' => 'date', 'requested_at' => 'datetime', 'reversed_at' => 'datetime'];

    public function scopePosted($query) { return $query->whereNull('reversed_at'); }
    public function requester() { return $this->belongsTo(User::class, 'requested_by'); }
    public function approver() { return $this->belongsTo(User::class, 'approved_by'); }

    public function getMethodLabelAttribute(): string
    {
        return $this->method === 'gcash' ? 'GCash' : ucfirst((string) $this->method);
    }

    public static function businessDate(): string
    {
        return now('Asia/Manila')->toDateString();
    }

    public static function collectionsFor(int $cashierId, string $date): array
    {
        $rows = self::where('received_by', $cashierId)->whereDate('paid_at', $date)
            ->selectRaw('method, count(*) as issued, count(*) - count(reversed_at) as receipts,
                sum(case when reversed_at is null then amount else 0 end) as total')
            ->groupBy('method')->get();

        return [
            'issued' => (int) $rows->sum('issued'),
            'receipts' => (int) $rows->sum('receipts'),
            'total' => round($rows->sum('total'), 2),
            'methods' => $rows->pluck('total', 'method')->all(),
        ];
    }

    public function payable()  { return $this->morphTo(); }
    public function receiver() { return $this->belongsTo(User::class, 'received_by'); }
}
