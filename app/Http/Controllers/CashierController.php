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

        return view('dashboard.cashier', [
            'date' => $date,
            'summary' => Payment::collectionsFor($cashier, $date),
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
}
