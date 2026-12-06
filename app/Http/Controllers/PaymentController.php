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
            'charges' => $owner->charges()->latest()->get(),
            'payments' => $owner->payments()->with('receiver')->latest('paid_at')->latest('id')->get(),
            'nextOr' => 'OR-'.date('Y').'-'.str_pad((string) (Payment::max('id') + 1), 5, '0', STR_PAD_LEFT),
        ]);
    }

    public function storeCharge(Request $request, string $type, int $id)
    {
        $data = $request->validate([
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01|max:9999999',
            'due_date' => 'nullable|date',
        ]);

        DB::transaction(fn () => $this->owner($type, $id, lock: true)->charges()->create($data));

        return back()->with('success', 'Charge added.');
    }

    public function storePayment(Request $request, string $type, int $id)
    {
        return DB::transaction(fn () => $this->recordPayment($request, $type, $id));
    }

    private function recordPayment(Request $request, string $type, int $id)
    {
        $owner = $this->owner($type, $id, lock: true);
        $balance = round($owner->balance, 2);

        if ($balance <= 0) {
            return back()->with('error', 'This account is already settled.');
        }

        $data = $request->validate([
            'or_number' => 'required|string|max:30|unique:payments,or_number',
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', "max:{$balance}"],
            'method' => 'required|in:cash,gcash,bank,other',
            'paid_at' => 'required|date',
            'remarks' => 'nullable|string|max:255',
        ], ['amount.max' => 'The amount cannot be more than the remaining balance (₱'.number_format($balance, 2).').']);

        $payment = $owner->payments()->create($data + ['received_by' => auth()->id(), 'balance_after' => round($balance - $data['amount'], 2)]);

        return redirect()->route('payments.account', [$type, $id])
            ->with('success', 'Payment recorded. Receipt '.$payment->or_number.' is ready to print.')
            ->with('receipt', $payment->id);
    }

    public function receipt(Payment $payment)
    {
        $owner = $payment->payable;

        return view('payments.receipt', ['payment' => $payment->load('receiver'), 'owner' => $owner]);
    }
}
