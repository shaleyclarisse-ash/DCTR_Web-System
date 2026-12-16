<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Charge extends Model
{
    protected $guarded = [];
    protected $casts = ['amount' => 'decimal:2', 'due_date' => 'date'];

    public function payable() { return $this->morphTo(); }

    public function scopeOutstanding(Builder $query): Builder
    {
        return $query->whereRaw('round(charges.amount * 100, 0) > (
            select coalesce(sum(centavos), 0) from payment_allocations where charge_id = charges.id
        )');
    }
}
