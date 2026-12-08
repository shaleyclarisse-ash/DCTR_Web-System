<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    private const BUSINESS_TIMEZONE = 'Asia/Manila';

    protected $guarded = [];
    protected $casts = ['amount' => 'decimal:2', 'paid_at' => 'date', 'requested_at' => 'datetime', 'reversed_at' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(function (Payment $payment) {
            if ($payment->isDirty('or_number')) {
                throw new \LogicException('An issued receipt number cannot be changed.');
            }
        });
    }

    public function scopePosted($query) { return $query->whereNull('reversed_at'); }
    public function requester() { return $this->belongsTo(User::class, 'requested_by'); }
    public function approver() { return $this->belongsTo(User::class, 'approved_by'); }

    public function getMethodLabelAttribute(): string
    {
        return $this->method === 'gcash' ? 'GCash' : ucfirst((string) $this->method);
    }

    public static function formatReceiptNumber(int $sequence): string
    {
        return sprintf('OR-%s-%05d', substr(self::businessDate(), 0, 4), $sequence);
    }

    public static function businessDate(): string
    {
        return now(self::BUSINESS_TIMEZONE)->toDateString();
    }

    public function getRecordedAtLabelAttribute(): string
    {
        return $this->created_at?->copy()->setTimezone(self::BUSINESS_TIMEZONE)->format('M j, Y g:i:s A') ?? 'Unavailable';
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
