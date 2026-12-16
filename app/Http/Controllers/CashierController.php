<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Student;
use App\Models\Trainee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CashierController extends Controller
{
    public function dashboard(Request $request)
    {
        $date = Payment::businessDate();
        $cashier = $request->user()->id;

        $saved = DB::table('cash_reconciliations')->where('cashier_id', $cashier)->where('business_date', $date)->first();
        $summary = Payment::collectionsFor($cashier, $date);
        $needsReview = $saved && ($saved->variance != 0 || json_decode($saved->collections, true) != $summary);

        return view('dashboard.cashier', [
            'date' => $date,
            'summary' => $summary,
            'reconciled' => (bool) $saved,
            'needsReview' => $needsReview,
            'receipts' => Payment::with('payable')->where('received_by', $cashier)
                ->whereDate('paid_at', $date)->latest('id')->limit(5)->get(),
        ]);
    }

    public function collections(Request $request)
    {
        $date = Payment::businessDate();
        $cashier = $request->user()->id;

        return view('payments.collections', [
            'date' => $date,
            'summary' => Payment::collectionsFor($cashier, $date),
            'receipts' => Payment::with('payable')->where('received_by', $cashier)
                ->whereDate('paid_at', $date)->latest('id')->paginate(20),
        ]);
    }

    public function reversals(Request $request)
    {
        $status = $request->validate(['status' => 'sometimes|in:pending,approved'])['status'] ?? 'pending';
        $requests = Payment::with('payable', 'requester', 'approver')->whereNotNull('requested_at');
        if ($status === 'approved') {
            $requests->whereNotNull('reversed_at')->latest('reversed_at');
        } else {
            $requests->posted()->oldest('requested_at');
        }

        return view('payments.reversals', ['status' => $status, 'requests' => $requests->orderBy('id')->paginate(20)->withQueryString()]);
    }

    public function receipts(Request $request)
    {
        $filters = $request->validate(['q' => 'nullable|string|max:150', 'date' => 'nullable|date_format:Y-m-d', 'pending' => 'nullable|boolean']);
        $receipts = Payment::with('payable', 'receiver')
            ->when($filters['date'] ?? null, fn ($query, $date) => $query->whereDate('paid_at', $date))
            ->when($request->boolean('pending'), fn ($query) => $query->whereNotNull('requested_at')->posted());
        foreach (preg_split('/[\s,]+/', trim($filters['q'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $term) {
            $receipts->where(fn ($query) => $query->whereLike('or_number', "%{$term}%")
                ->orWhereHasMorph('payable', [Student::class, Trainee::class], fn ($payer) => $payer->matchingProfile($term)));
        }

        return view('payments.receipts', ['receipts' => $receipts->latest('paid_at')->latest('id')->paginate(20)->withQueryString()]);
    }

    public function requestReversal(Request $request, Payment $payment)
    {
        $data = $request->validate(['reason' => 'required|string|max:500']);
        $changed = DB::transaction(function () use ($payment,$request,$data) {
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);
            if (\App\Support\PaymentLedger::refunded($payment)) {
                return 'A refunded receipt cannot be reversed.';
            }
            if (\App\Support\PaymentLedger::pendingRefund($payment)) {
                return 'A refund is awaiting approval for this receipt.';
            }
            return Payment::whereKey($payment->id)->whereNull('requested_at')->update([
            'requested_by' => $request->user()->id, 'requested_at' => now(), 'reversal_reason' => $data['reason'],
        ]);

        },5);
        if (is_string($changed)) {
            return back()->with('error', $changed);
        }
        return back()->with($changed ? 'success' : 'error', $changed ? 'Reversal submitted for approval.' : 'A request already exists for this receipt.');
    }

    public function approve(Request $request, Payment $payment)
    {
        abort_if((int) $payment->requested_by === (int) $request->user()->id, 403);
        $changed = DB::transaction(function () use ($payment,$request) {
            $owner = $payment->payable()->lockForUpdate()->firstOrFail();
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);
            if (!$payment->requested_at || $payment->reversed_at) return false;
            \App\Support\PaymentLedger::post($payment,'void',[],0,$request->user()->id,$payment->reversal_reason);
            $changed = Payment::whereKey($payment->id)->where('requested_by', '!=', $request->user()->id)->whereNotNull('requested_at')->whereNull('reversed_at')
            ->update(['approved_by' => $request->user()->id, 'reversed_at' => now()]);
            if ($changed) {
                \App\Support\PaymentLedger::applyCredit($owner, $request->user()->id);
            }

            return $changed;
        },5);

        return back()->with($changed ? 'success' : 'error', $changed ? 'Payment reversed. The balance and collections have been updated.' : 'No pending request for this receipt.');
    }

    public function reconciliation(Request $request)
    {
        $data = $request->validate(['date' => 'nullable|date_format:Y-m-d|before_or_equal:'.Payment::businessDate()]);
        $date = $data['date'] ?? Payment::businessDate();
        $cashierId = $request->user()->id;
        $saved = DB::table('cash_reconciliations')->where('cashier_id', $cashierId)->where('business_date', $date)->first();
        $current = Payment::collectionsFor($cashierId, $date);
        $summary = $saved ? json_decode($saved->collections, true, flags: JSON_THROW_ON_ERROR) : $current;

        return view('payments.reconciliation', compact('date', 'saved', 'current', 'summary'));
    }

    public function reconcile(Request $request)
    {
        $data = $request->validate([
            'date' => 'required|date_format:Y-m-d|before_or_equal:'.Payment::businessDate(),
            'counted_cash' => 'required|numeric|decimal:0,2|min:0|max:9999999999.99',
            'note' => 'nullable|string|max:500',
        ]);
        $cashierId = $request->user()->id;
        $saved = DB::transaction(function () use ($request, $cashierId, $data) {
            DB::table('users')->where('id', $cashierId)->lockForUpdate()->first();
            $summary = Payment::collectionsFor($cashierId, $data['date']);
            $variance = round($data['counted_cash'] - ($summary['methods']['cash'] ?? 0), 2);
            if ($variance != 0) {
                $request->validate(['note' => 'required|string|max:500'], ['note.required' => 'Explain the difference between counted and recorded cash.']);
            }
            return DB::table('cash_reconciliations')->insertOrIgnore([
                'variance' => $variance, 'business_date' => $data['date'], 'cashier_id' => $cashierId,
                'counted_cash' => $data['counted_cash'], 'note' => $data['note'] ?? null,
                'collections' => json_encode($summary, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }, 5);

        return redirect()->route('payments.reconciliation', ['date' => $data['date']])
            ->with($saved ? 'success' : 'error', $saved ? 'Daily reconciliation saved.' : 'This day already has a saved reconciliation.');
    }
}
