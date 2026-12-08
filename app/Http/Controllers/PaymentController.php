<?php

namespace App\Http\Controllers;

use App\Models\Charge;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

        $query->withSum('charges as charges_total', 'amount')
            ->withSum('payments as payments_total', 'amount');

        foreach (preg_split('/[\s,]+/', $term, -1, PREG_SPLIT_NO_EMPTY) as $namePart) {
            $query->where(fn ($names) => $names->where('first_name', 'like', "%{$namePart}%")
                ->orWhere('middle_name', 'like', "%{$namePart}%")
                ->orWhere('last_name', 'like', "%{$namePart}%")
                ->orWhere($type === 'student' ? 'lrn' : 'lto_client_id', 'like', "%{$namePart}%"));
        }

        $due = "(select coalesce(sum(amount),0) from charges where charges.payable_type = ? and charges.payable_id = {$table}.id)"
             ." - (select coalesce(sum(amount),0) from payments where reversed_at is null and payments.payable_type = ? and payments.payable_id = {$table}.id)";

        if ($filter === 'balance') {
            $query->whereRaw("({$due}) > 0", [$type, $type]);
        } elseif ($filter === 'settled') {
            $query->whereRaw("({$due}) <= 0", [$type, $type]);
        }

        return view('payments.index', [
            'type' => $type,
            'term' => $term,
            'filter' => $filter,
            'accounts' => $query->orderBy('last_name')->orderBy('first_name')->orderBy('id')->paginate(15)->withQueryString(),
            'charged' => (float) Charge::where('payable_type', $type)->sum('amount'),
            'collected' => (float) Payment::posted()->where('payable_type', $type)->sum('amount'),
            'outstanding' => DB::query()->fromSub($class::selectRaw("({$due}) as balance", [$type, $type]), 'account_balances')
                ->where('balance', '>', 0)->sum('balance'),
        ]);
    }

    public function account(string $type, int $id)
    {
        $owner = $this->owner($type, $id);

        return view('payments.account', [
            'type' => $type,
            'owner' => $owner,
            'nextOr' => Payment::formatReceiptNumber(DB::table('receipt_counter')->where('id', 1)->value('last_number') + 1),
            'charges' => $owner->charges()->latest()->get(),
            'payments' => $owner->payments()->with('receiver')->latest('paid_at')->latest('id')->get(),
        ]);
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
            } else {
                if ($data['amount'] > round($owner->balance, 2)) {
                    return back()->with('error', 'The requested payment exceeds the current balance.');
                }
                $record = $this->issueReceipt($owner, $data, $entry->requested_by);
            }
            DB::table('financial_requests')->where('id', $id)->update([
                'approved_by' => $request->user()->id, $entry->kind.'_id' => $record->id, 'updated_at' => now(),
            ]);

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
        $balance = round($owner->balance, 2);

        if ($balance <= 0) {
            return back()->with('error', 'This account is already settled.');
        }

        $data = $request->validate([
            'or_number' => 'prohibited',
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', "max:{$balance}"],
            'method' => 'required|in:cash,gcash,bank,other',
            'paid_at' => 'required|date_format:Y-m-d|before_or_equal:'.Payment::businessDate(),
            'remarks' => 'nullable|string|max:255',
        ], ['amount.max' => 'The amount cannot be more than the remaining balance (â‚±'.number_format($balance, 2).').']);

        unset($data['or_number']);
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

    private function issueReceipt($owner, array $data, int $cashier): Payment
    {
        $counter = DB::table('receipt_counter')->where('id', 1);
        $counter->increment('last_number');
        $number = Payment::formatReceiptNumber($counter->value('last_number'));

        return $owner->payments()->create($data + [
            'or_number' => $number, 'received_by' => $cashier,
            'balance_after' => round($owner->balance - $data['amount'], 2),
        ]);
    }

    public function receipt(Payment $payment)
    {
        $owner = $payment->payable;

        return view('payments.receipt', ['payment' => $payment->load('receiver'), 'owner' => $owner]);
    }
}
