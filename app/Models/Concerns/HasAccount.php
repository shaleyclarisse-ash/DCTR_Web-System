<?php

namespace App\Models\Concerns;

use App\Models\Charge;
use App\Models\Document;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/** Shared by Student and Trainee: financial account + documents + display name. */
trait HasAccount
{
    public function charges()
    {
        return $this->morphMany(Charge::class, 'payable');
    }

    public function payments()
    {
        return $this->morphMany(Payment::class, 'payable')->posted();
    }

    public function documents()
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    /** Aggregate each ledger separately so multiple allocations never multiply receipts. */
    public function scopeWithLedgerTotals(Builder $query): Builder
    {
        $type = $this->getMorphClass();
        $totals = [
            'fees' => DB::table('charges')->where('payable_type', $type)
                ->selectRaw('payable_id, sum(round(amount * 100, 0)) as ledger_charged'),
            'receipts' => DB::table('payments')->where('payable_type', $type)
                ->selectRaw('payable_id, sum(round(amount * 100, 0)) as ledger_gross,
                    sum(case when reversed_at is not null then round(amount * 100, 0) else 0 end) as ledger_voided'),
            'refunds' => DB::table('payment_events as e')->join('payments as p', 'p.id', '=', 'e.payment_id')
                ->where('p.payable_type', $type)->where('e.kind', 'refund')
                ->selectRaw('p.payable_id, sum(e.centavos) as ledger_refunded'),
            'applied' => DB::table('payment_allocations as a')->join('charges as c', 'c.id', '=', 'a.charge_id')
                ->where('c.payable_type', $type)->selectRaw('c.payable_id, sum(a.centavos) as ledger_allocated'),
        ];
        $query->select($this->qualifyColumn('*'), 'ledger_charged', 'ledger_gross', 'ledger_voided', 'ledger_refunded', 'ledger_allocated');
        foreach ($totals as $alias => $total) {
            $query->leftJoinSub($total->groupBy('payable_id'), $alias, "$alias.payable_id", '=', $this->qualifyColumn('id'));
        }

        return $query;
    }

    public function getTotalChargesAttribute(): float
    {
        if (array_key_exists('ledger_charged', $this->attributes)) {
            return (int) $this->ledger_charged / 100;
        }

        return (float) $this->charges()->sum('amount');
    }

    public function getTotalPaidAttribute(): float
    {
        $summary=$this->financial_summary;
        return ($summary['gross']-$summary['voided']-$summary['refunded'])/100;
    }

    public function getFinancialSummaryAttribute(): array
    {
        if (array_key_exists('ledger_gross', $this->attributes)) {
            $gross = (int) $this->ledger_gross;
            $voided = (int) $this->ledger_voided;
            $refunded = (int) $this->ledger_refunded;
            $allocated = (int) $this->ledger_allocated;
            $unapplied = $gross - $voided - $refunded - $allocated;

            return compact('gross', 'voided', 'refunded', 'allocated', 'unapplied');
        }

        $receipts=Payment::where('payable_type',$this->getMorphClass())->where('payable_id',$this->id);
        $gross=(int)(clone $receipts)->selectRaw('coalesce(sum(round(amount*100,0)),0) as cents')->value('cents');
        $voided=(int)(clone $receipts)->whereNotNull('reversed_at')->selectRaw('coalesce(sum(round(amount*100,0)),0) as cents')->value('cents');
        $refunded=(int)\Illuminate\Support\Facades\DB::table('payment_events')->where('kind','refund')->whereIn('payment_id',$receipts->select('id'))->sum('centavos');
        $allocated=\App\Support\PaymentLedger::accountApplied($this);
        $unapplied=$gross-$voided-$refunded-$allocated;
        return compact('gross','voided','refunded','allocated','unapplied');
    }

    public function getBalanceAttribute(): float
    {
        if (array_key_exists('ledger_charged', $this->attributes)) {
            return ((int) $this->ledger_charged - (int) $this->ledger_allocated) / 100;
        }

        return ((int)$this->charges()->selectRaw('coalesce(sum(round(amount*100,0)),0) as cents')->value('cents') - \App\Support\PaymentLedger::accountApplied($this)) / 100;
    }

    public function getFullNameAttribute(): string
    {
        $middle = $this->middle_name ?: $this->middle_initial;

        return trim("{$this->last_name}, {$this->first_name} {$middle}");
    }
}
