<?php

namespace App\Support;

use App\Models\Charge;
use App\Models\Payment;
use App\Models\Student;
use App\Models\Trainee;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentLedger
{
    public static function cents($amount): int
    {
        $parts = explode('.', (string) $amount);
        if (! preg_match('/^\d{1,12}(?:\.\d{1,2})?$/D', (string) $amount)) {
            throw ValidationException::withMessages(['amount' => 'Enter a non-negative amount with up to two decimal places.']);
        }

        return (int) $parts[0] * 100 + (int) str_pad($parts[1] ?? '', 2, '0');
    }

    public static function applied(Payment $payment): int
    {
        return (int) DB::table('payment_allocations')->where('payment_id', $payment->id)->sum('centavos');
    }

    public static function refunded(Payment $payment): int
    {
        return (int) DB::table('payment_events')->where('payment_id', $payment->id)->where('kind', 'refund')->sum('centavos');
    }

    public static function pendingRefund(Payment $payment): bool
    {
        return DB::table('financial_requests')->where('kind', 'refund')
            ->whereNull('approved_by')->where('details->payment_id', $payment->id)->exists();
    }

    public static function accountApplied($owner): int
    {
        return (int) DB::table('payment_allocations as a')->join('charges as c', 'c.id', '=', 'a.charge_id')->where('c.payable_type', $owner->getMorphClass())->where('c.payable_id', $owner->id)->sum('centavos');
    }

    public static function open(Charge $charge): int
    {
        return self::cents($charge->amount) - (int) DB::table('payment_allocations')->where('charge_id', $charge->id)->sum('centavos');
    }

    /** Apply existing credit in receipt order, only when there is a single destination. */
    public static function applyCredit(Student|Trainee $owner, int $user, ?int $expectedCharge = null): int
    {
        return DB::transaction(function () use ($owner, $user, $expectedCharge) {
            $owner->newQueryWithoutRelationships()->whereKey($owner->id)->lockForUpdate()->firstOrFail(['id']);
            $charges = $owner->charges()->outstanding()->limit(2)->lockForUpdate()->get();
            if ($charges->count() !== 1 || ($expectedCharge !== null && $charges->first()->id !== $expectedCharge)) {
                return 0;
            }

            $charge = $charges->first();
            $due = self::open($charge);
            $applied = 0;
            $receipts = $owner->payments()->whereNull('requested_at')
                ->select('payments.*')->selectRaw("round(payments.amount * 100, 0) -
                    (select coalesce(sum(centavos), 0) from payment_allocations where payment_id = payments.id)
                    - (select coalesce(sum(centavos), 0) from payment_events where payment_id = payments.id and kind = 'refund') as available_cents")
                ->orderBy('paid_at')->orderBy('id')->lockForUpdate()->get();

            foreach ($receipts as $receipt) {
                $cents = min($due - $applied, (int) $receipt->available_cents);
                if ($cents <= 0 || self::pendingRefund($receipt)) {
                    continue;
                }
                self::post($receipt, 'allocate', [$charge->id => number_format($cents / 100, 2, '.', '')],
                    0, $user, 'Credit automatically applied to the only outstanding charge');
                $applied += $cents;
                if ($applied === $due) {
                    break;
                }
            }

            return $applied;
        }, 5);
    }

    public static function postReceipt(Payment $payment, array $lines, int $user, string $reason, ?string $key = null, ?int $approvedBy = null): void
    {
        self::post($payment, 'post', $lines, 0, $user, $reason, $key);
        $owner = $payment->payable;
        $applied = self::applyCredit($owner, $approvedBy ?? $user);
        // The receipt view already subtracts later allocations on this particular receipt.
        $later = $applied ? DB::table('payment_events')->where('payment_id', $payment->id)
            ->where('kind', 'allocate')->sum('centavos') : 0;
        $payment->update(['balance_after' => $owner->balance + $later / 100]);
    }

    public static function post(Payment $payment, string $kind, array $amounts, int $amount, int $user, string $reason, ?string $key = null, ?string $refundMethod = null, ?int $cashier = null, bool $validateOnly = false): void
    {
        DB::transaction(function () use ($payment, $kind, $amounts, $amount, $user, $reason, $key, $refundMethod, $cashier, $validateOnly) {
            $owner = $payment->payable()->lockForUpdate()->firstOrFail();
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);
            $reject = static function ($message) {
                throw ValidationException::withMessages(['ledger' => $message]);
            };
            if ($payment->reversed_at || ($kind !== 'void' && $payment->requested_at)) {
                $reject('This receipt is void or awaiting reversal.');
            }
            if (($validateOnly || $kind === 'allocate') && self::pendingRefund($payment)) {
                $reject('A refund is awaiting approval for this receipt.');
            }
            if ($key && DB::table('payment_events')->where('request_key', $key)->exists()) {
                $reject('This action was already recorded.');
            }
            $net = self::cents($payment->amount) - self::refunded($payment);
            $free = $net - self::applied($payment);
            $lines = [];
            if ($kind === 'void') {
                if ($net !== self::cents($payment->amount)) {
                    $reject('A refunded receipt cannot also be voided. Review the remaining refundable amount.');
                }
                $amount = $net;
                $lines = DB::table('payment_allocations')->where('payment_id', $payment->id)->selectRaw('charge_id, sum(centavos) as total')->groupBy('charge_id')->pluck('total', 'charge_id')->map(fn ($v) => -(int) $v)->all();
            } else {
                foreach ($amounts as $id => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }
                    $cents = self::cents($value);
                    if (! $cents) {
                        continue;
                    }
                    $charge = $owner->charges()->lockForUpdate()->find($id);
                    if (! $charge || (string) $id !== (string) $charge->id) {
                        $reject('Select charges belonging to this learner and department.');
                    }
                    if ($kind === 'refund') {
                        $previous = DB::table('payment_allocations')->where('payment_id', $payment->id)->where('charge_id', $id)->sum('centavos');
                        if ($cents > $previous) {
                            $reject('The refund exceeds this receipt’s allocation to the charge.');
                        }
                        $lines[$id] = -$cents;
                    } else {
                        if ($cents > self::open($charge)) {
                            $reject('The allocation exceeds the outstanding charge.');
                        }
                        $lines[$id] = $cents;
                    }
                }
                $total = abs(array_sum($lines));
                if ($kind === 'refund') {
                    if ($amount <= 0 || $amount > $net || $total > $amount || $amount - $total > $free) {
                        $reject('Select the allocated amounts to reverse and check the available unapplied funds.');
                    }
                } else {
                    $amount = $total;
                    if ($amount > $free || (! $amount && $kind === 'allocate')) {
                        $reject('Enter allocations within the available payment.');
                    }
                }
            }
            if ($validateOnly) {
                return;
            }
            $event = DB::table('payment_events')->insertGetId(['payment_id' => $payment->id, 'kind' => $kind, 'centavos' => $kind === 'post' ? self::cents($payment->amount) : $amount, 'action_date' => Payment::businessDate(), 'cashier_id' => $cashier, 'refund_method' => $refundMethod, 'user_id' => $user, 'reason' => $reason, 'request_key' => $key ?? (string) Str::uuid(), 'created_at' => now()]);
            foreach ($lines as $id => $cents) {
                if ($cents) {
                    DB::table('payment_allocations')->insert(['event_id' => $event, 'payment_id' => $payment->id, 'charge_id' => $id, 'centavos' => $cents]);
                }
            }
        }, 5);
    }
}
