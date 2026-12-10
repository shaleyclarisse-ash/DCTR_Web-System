<?php

namespace App\Models\Concerns;

use App\Models\Charge;
use App\Models\Document;
use App\Models\Payment;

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

    public function getTotalChargesAttribute(): float
    {
        return (float) $this->charges()->sum('amount');
    }

    public function getTotalPaidAttribute(): float
    {
        $summary=$this->financial_summary;
        return ($summary['gross']-$summary['voided']-$summary['refunded'])/100;
    }

    public function getFinancialSummaryAttribute(): array
    {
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
        return ((int)$this->charges()->selectRaw('coalesce(sum(round(amount*100,0)),0) as cents')->value('cents') - \App\Support\PaymentLedger::accountApplied($this)) / 100;
    }

    public function getFullNameAttribute(): string
    {
        $middle = $this->middle_name ?: $this->middle_initial;

        return trim("{$this->last_name}, {$this->first_name} {$middle}");
    }
}
