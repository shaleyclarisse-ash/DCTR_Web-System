<?php

namespace App\Http\Controllers;

use App\Models\Charge;
use App\Models\Payment;
use App\Support\PaymentLedger;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Charges, payments and outstanding balances of students and trainees. */
class PaymentController extends Controller
{
    private function owner(string $type, int $id, bool $lock = false)
    {
        abort_unless(in_array($type, ['student', 'trainee'], true), 404);

        $class = Relation::getMorphedModel($type);

        return $class::query()->when($lock, fn ($query) => $query->lockForUpdate())->findOrFail($id);
    }

    public function index(Request $request)
    {
        $type = $request->query('type') === 'trainee' ? 'trainee' : 'student';
        $class = Relation::getMorphedModel($type);
        $query = $class::query();
        $table = $query->getModel()->getTable();
        $term = trim((string) $request->query('q', ''));
        $filter = $request->query('filter');

        $query->withLedgerTotals();

        foreach (preg_split('/[\s,]+/', $term, -1, PREG_SPLIT_NO_EMPTY) as $namePart) {
            $query->matchingProfile($namePart, [$type === 'student' ? 'lrn' : 'lto_client_id']);
        }

        $due = "(select coalesce(sum(amount),0) from charges where charges.payable_type = ? and charges.payable_id = {$table}.id)"
             ." - (select coalesce(sum(a.centavos),0)/100.0 from payment_allocations a join charges c on c.id=a.charge_id where c.payable_type = ? and c.payable_id = {$table}.id)";

        if ($filter === 'balance') {
            $query->whereRaw("({$due}) > 0", [$type, $type]);
        } elseif ($filter === 'settled') {
            $query->whereRaw("({$due}) <= 0", [$type, $type]);
        }

        $accounts = $query->inNameOrder()->paginate(15)->withQueryString();
        $withCredit = $accounts->getCollection()->filter(fn ($account) => $account->financial_summary['unapplied'] > 0);
        $targets = Charge::outstanding()->where('payable_type', $type)->whereIn('payable_id', $withCredit->modelKeys())
            ->groupBy('payable_id')->havingRaw('count(*) = 1')
            ->selectRaw('payable_id, min(id) as charge_id')->pluck('charge_id', 'payable_id');

        return view('payments.index', [
            'type' => $type,
            'term' => $term,
            'filter' => $filter,
            'accounts' => $accounts,
            'creditTargets' => $targets,
            'charged' => (float) Charge::where('payable_type', $type)->sum('amount'),
            'collected' => (float) Payment::posted()->where('payable_type', $type)->sum('amount') - DB::table('payment_events')->where('kind', 'refund')->whereIn('payment_id', Payment::where('payable_type', $type)->select('id'))->sum('centavos') / 100,
            'outstanding' => DB::query()->fromSub($class::selectRaw("({$due}) as balance", [$type, $type]), 'account_balances')
                ->where('balance', '>', 0)->sum('balance'),
        ]);
    }

    public function applyCredit(Request $request, string $type, int $id, int $charge)
    {
        $applied = PaymentLedger::applyCredit($this->owner($type, $id), $request->user()->id, $charge);
        $redirect = redirect()->route('payments.account', [$type, $id]);

        return $applied > 0
            ? $redirect->with('success', 'Applied ₱'.number_format($applied / 100, 2).' from earlier payments to charge #'.$charge.'.')
            : $redirect->with('error', 'No credit applied. Check the current charges and any pending refunds or reversals.');
    }

    public function account(string $type, int $id)
    {
        $owner = $this->owner($type, $id);
        $charges = $owner->charges()->orderBy('id')->get();

        return view('payments.account', [
            'type' => $type,
            'owner' => $owner,
            'nextOr' => Payment::formatReceiptNumber(DB::table('receipt_counter')->where('id', 1)->value('last_number') + 1),
            'charges' => $charges,
            'outstanding' => $this->outstanding($charges),
            'payments' => Payment::where('payable_type', $type)->where('payable_id', $id)->with('receiver')->latest('paid_at')->latest('id')->get(),
        ]);
    }

    private function outstanding(Collection $charges): Collection
    {
        return $charges->mapWithKeys(fn (Charge $charge) => [$charge->id => PaymentLedger::open($charge)])
            ->filter(fn (int $cents) => $cents > 0);
    }

    private function automaticAllocation($owner, array $data): array
    {
        $open = $this->outstanding($owner->charges()->orderBy('id')->get());
        if ((isset($data['automatic_charge_id']) && $open->keys()->all() !== [(int) $data['automatic_charge_id']])
            || (isset($data['charge_state']) && $data['charge_state'] !== $open->toJson())) {
            throw ValidationException::withMessages(['ledger' => 'Outstanding charges changed. Review the account before recording this payment.']);
        }

        $remaining = PaymentLedger::cents($data['amount']);
        $lines = [];
        foreach ($open as $id => $due) {
            $cents = min($remaining, $due);
            $lines[$id] = number_format($cents / 100, 2, '.', '');
            $remaining -= $cents;
            if ($remaining === 0) {
                break;
            }
        }

        return $lines;
    }

    public function storeCharge(Request $request, string $type, int $id)
    {
        $data = $request->validate([
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|decimal:0,2|min:0.01|max:9999999',
            'due_date' => 'nullable|date',
        ]);

        $this->submitRequest('charge', $type, $id, $data, $request->user()->id);

        return back()->with('success', 'Charge submitted for administrator approval.');
    }

    private function submitRequest(string $kind, string $type, int $id, array $details, int $cashier): void
    {
        $this->owner($type, $id);
        DB::table('financial_requests')->insert([
            'kind' => $kind, $type.'_id' => $id, 'requested_by' => $cashier,
            'details' => json_encode($details, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function reviews()
    {
        $requests = DB::table('financial_requests as r')
            ->join('users', 'users.id', '=', 'r.requested_by')
            ->whereNull('approved_by')->select('r.*', 'users.name as requester')->orderBy('r.id')->paginate(25);

        $variances = DB::table('cash_reconciliations')->join('users', 'users.id', '=', 'cashier_id')
            ->where('variance', '!=', 0)->select('business_date', 'variance', 'note', 'users.name')
            ->orderByDesc('business_date')->orderByDesc('cash_reconciliations.id')->paginate(15, ['*'], 'counts');

        return view('payments.reviews', compact('requests', 'variances'));
    }

    public function approveRequest(Request $request, int $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $entry = DB::table('financial_requests')->where('id', $id)->lockForUpdate()->first();
            abort_unless($entry, 404);
            abort_if((int) $entry->requested_by === (int) $request->user()->id, 403);
            if ($entry->approved_by) {
                return back()->with('error', 'This request has already been approved.');
            }
            $type = $entry->student_id ? 'student' : 'trainee';
            $owner = $this->owner($type, $entry->student_id ?? $entry->trainee_id, lock: true);
            $data = json_decode($entry->details, true, flags: JSON_THROW_ON_ERROR);
            if ($entry->kind === 'charge') {
                $record = $owner->charges()->create($data);
            } elseif ($entry->kind === 'refund') {
                $record = $owner->payments()->findOrFail($data['payment_id']);
                PaymentLedger::post($record, 'refund', $data['allocations'] ?? [], PaymentLedger::cents($data['amount']), $request->user()->id, $data['reason'], $data['request_key'], $data['refund_method'], $entry->requested_by);
            } else {
                $record = $this->issueReceipt($owner, $data, $entry->requested_by, $request->user()->id);
            }
            DB::table('financial_requests')->where('id', $id)->update([
                'approved_by' => $request->user()->id, ($entry->kind === 'charge' ? 'charge_id' : 'payment_id') => $record->id, 'updated_at' => now(),
            ]);
            if (in_array($entry->kind, ['charge', 'refund'], true)) {
                PaymentLedger::applyCredit($owner, $request->user()->id);
            }

            return back()->with('success', 'Request approved and posted.');
        }, 5);
    }

    public function storePayment(Request $request, string $type, int $id)
    {
        return DB::transaction(fn () => $this->recordPayment($request, $type, $id), 5);
    }

    private function recordPayment(Request $request, string $type, int $id)
    {
        $owner = $this->owner($type, $id, lock: true);
        $data = $request->validate([
            'or_number' => 'prohibited',
            'allocations' => 'sometimes|array',
            'allocations.*' => 'nullable|numeric|decimal:0,2|min:0|max:9999999',
            'manual_allocations' => 'sometimes|boolean',
            'automatic_charge_id' => 'sometimes|integer|min:1|prohibits:manual_allocations,allocations',
            'charge_state' => 'sometimes|string|prohibits:manual_allocations,allocations',
            'request_key' => 'sometimes|uuid',
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999'],
            'method' => 'required|in:cash,gcash,bank,other',
            'paid_at' => 'required|date_format:Y-m-d|before_or_equal:'.Payment::businessDate(),
            'remarks' => 'nullable|string|max:255',
        ]);

        unset($data['or_number']);
        // Older forms sent blank allocation fields. Only honor an explicit split.
        if (! array_filter($data['allocations'] ?? [], fn ($value) => $value > 0)) {
            $data['allocations'] = $this->automaticAllocation($owner, $data);
        }
        // Closed-day approvals must post the same breakdown the reviewer sees.
        unset($data['automatic_charge_id'], $data['charge_state'], $data['manual_allocations']);
        $cashier = $request->user()->id;
        DB::table('users')->where('id', $cashier)->lockForUpdate()->first();
        if (DB::table('cash_reconciliations')->where('cashier_id', $cashier)->where('business_date', $data['paid_at'])->exists()) {
            $request->validate(['remarks' => 'required|string|max:255'], ['remarks.required' => 'Explain the adjustment to this closed day.']);
            $this->submitRequest('payment', $type, $id, $data, $cashier);

            return back()->with('success', 'Closed-day payment submitted for administrator approval.');
        }
        $payment = $this->issueReceipt($owner, $data, $cashier);

        return redirect()->route('payments.account', [$type, $id])
            ->with('success', 'Payment recorded. Receipt '.$payment->or_number.' is ready to print.')
            ->with('receipt', $payment->id);
    }

    private function issueReceipt($owner, array $data, int $cashier, ?int $approvedBy = null): Payment
    {
        $counter = DB::table('receipt_counter')->where('id', 1);
        $counter->increment('last_number');
        $number = Payment::formatReceiptNumber($counter->value('last_number'));

        $lines = $data['allocations'] ?? [];
        if (! isset($data['manual_allocations']) && ! isset($data['allocations'])) {
            $lines = $this->automaticAllocation($owner, $data);
        }
        $key = $data['request_key'] ?? null;
        unset($data['allocations'],$data['manual_allocations'],$data['request_key']);
        $payment = $owner->payments()->create($data + [
            'or_number' => $number, 'received_by' => $cashier,
            'balance_after' => null,
        ]);
        PaymentLedger::postReceipt($payment, $lines, $cashier, 'Receipt issued', $key, $approvedBy);

        return $payment;
    }

    public function ledger(Request $request, Payment $payment, string $kind)
    {
        abort_unless(in_array($kind, ['allocate', 'refund'], true), 404);

        $data = $request->validate(['request_key' => 'required|uuid', 'reason' => 'required|string|max:500', 'amount' => 'nullable|numeric|decimal:0,2|min:0.01|max:9999999', 'allocations' => 'sometimes|array', 'allocations.*' => 'nullable|numeric|decimal:0,2|min:0|max:9999999']);
        if ($kind === 'refund') {
            $data += $request->validate(['amount' => 'required|numeric|decimal:0,2|min:0.01|max:9999999', 'refund_method' => 'required|in:cash,gcash,bank,other']);
            // Keep the ledger's receipt lock until the pending request is visible.
            DB::transaction(function () use ($payment, $data, $request) {
                PaymentLedger::post($payment, 'refund', $data['allocations'] ?? [], PaymentLedger::cents($data['amount']), $request->user()->id, $data['reason'], $data['request_key'], validateOnly: true);
                $this->submitRequest('refund', $payment->payable_type, $payment->payable_id, $data + ['payment_id' => $payment->id], $request->user()->id);
            }, 5);

            return back()->with('success', 'Refund submitted for independent approval.');
        }
        DB::transaction(function () use ($payment, $data, $request) {
            PaymentLedger::post($payment, 'allocate', $data['allocations'] ?? [], 0, $request->user()->id, $data['reason'], $data['request_key']);
            PaymentLedger::applyCredit($payment->payable, $request->user()->id);
        }, 5);

        return back()->with('success', 'Financial action recorded.');
    }

    public function receipt(Payment $payment)
    {
        $owner = $payment->payable;
        $events = DB::table('payment_events')
            ->join('users', 'users.id', '=', 'payment_events.user_id')
            ->where('payment_id', $payment->id)
            ->select('payment_events.*', 'users.name')->orderBy('payment_events.id')->get();
        // Pre-ledger snapshots already deducted the whole payment. For ledger
        // receipts, only later allocations on this receipt adjust the snapshot.
        $remainingBalance = $payment->balance_after;
        if ($remainingBalance !== null && $events->contains('kind', 'post')) {
            $later = $events->where('kind', 'allocate')->sum('centavos');
            $remainingBalance = max(0, PaymentLedger::cents($remainingBalance) - $later) / 100;
        }

        return view('payments.receipt', [
            'payment' => $payment->load('receiver'), 'owner' => $owner,
            'events' => $events, 'remainingBalance' => $remainingBalance,
        ]);
    }
}
