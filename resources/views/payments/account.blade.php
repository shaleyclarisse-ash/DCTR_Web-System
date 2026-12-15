@extends('layouts.app')
@section('title', 'Account - '.$owner->full_name)
@section('content')
@php $charged = $charges->sum('amount'); $paid = $owner->total_paid; $balance = $owner->balance; @endphp
<div class="page-head">
    <div><h1>{{ $owner->full_name }}</h1><div class="sub">{{ $type === 'student' ? 'Senior High School · LRN' : 'Driving School · LTO Client ID' }} · {{ ($type === 'student' ? $owner->lrn : $owner->lto_client_id) ?: 'Unrecorded' }}</div></div>
    <a href="{{ route('payments.index', ['type' => $type]) }}" class="btn btn-outline-secondary">Back</a>
</div>

<div class="stat-strip">
    <div class="stat"><div class="num">₱{{ number_format($charged, 2) }}</div><div class="lbl">Total charges</div></div>
    <div class="stat"><div class="num">₱{{ number_format($paid, 2) }}</div><div class="lbl">Total paid</div></div>
    <div class="stat {{ $balance > 0 ? 'warn' : '' }}"><div class="num">₱{{ number_format($balance, 2) }}</div><div class="lbl">{{ $balance > 0 ? 'Remaining balance' : 'Account settled' }}</div></div>
</div>

@include('payments.account-figures')
@if($errors->any())<p class="text-danger">{{ $errors->first() }}</p>@endif
<div class="row g-3">
    <div class="col-lg-6">
        <div class="panel">
            <div class="panel-head"><h2>Charges</h2></div>
            <div class="table-responsive"><table class="table">
                <thead><tr><th>Description</th><th>Due</th><th class="text-end">Amount</th></tr></thead>
                <tbody>
                @forelse ($charges as $c)
                    <tr><td>{{ $c->description }}</td><td>{{ $c->due_date?->format('M d, Y') ?? '-' }}</td><td class="text-end">₱{{ number_format($c->amount, 2) }}</td></tr>
                @empty
                    <tr><td colspan="3" class="empty">No charges.</td></tr>
                @endforelse
                </tbody>
            </table></div>
            <form method="POST" action="{{ route('payments.charge', [$type, $owner->id]) }}" class="panel-pad border-top row g-2">
                @csrf
                <div class="col-12 fw-semibold small">Request charge</div>
                <div class="col-md-5"><input name="description" class="form-control" placeholder="Description" required value="{{ old('description') }}"></div>
                <div class="col-md-3"><input name="amount" type="number" step="0.01" min="0.01" class="form-control" placeholder="Amount" required value="{{ old('amount') }}"></div>
                <div class="col-md-4"><input name="due_date" type="date" class="form-control" title="Due date (optional)"></div>
                <div class="col-12"><button class="btn btn-sm btn-ink">Request charge</button></div>
                @if ($errors->hasAny(['description', 'amount', 'due_date']))<div class="text-danger small">{{ $errors->first() }}</div>@endif
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="panel">
            <div class="panel-head"><h2>Payments</h2></div>
            <div class="table-responsive"><table class="table">
                <thead><tr><th>OR no.</th><th>Payment date</th><th>Recorded at (PHT)</th><th>Method</th><th class="text-end">Amount</th><th></th></tr></thead>
                <tbody>
                @forelse ($payments as $p)
                    <tr><td>{{ $p->or_number }} @if($p->reversed_at)<strong>Voided</strong>@endif</td><td>{{ $p->paid_at->format('M d, Y') }}</td><td>{{ $p->recorded_at_label }}</td><td>{{ $p->method_label }}</td>
                        <td class="text-end">₱{{ number_format($p->amount, 2) }}</td>
                        <td class="text-end"><a target="_blank" rel="noopener" href="{{ route('payments.receipt', $p->id) }}" aria-label="Open receipt {{ $p->or_number }} in a new tab" class="text-nowrap">View receipt <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a></td></tr>
                @empty
                    <tr><td colspan="6" class="empty">No payments yet.</td></tr>
                @endforelse
                </tbody>
            </table></div>

            <form method="POST" action="{{ route('payments.pay', [$type, $owner->id]) }}" class="panel-pad border-top row g-2">
                @csrf
                <div class="col-12 fw-semibold small">Record payment</div>
                <input type="hidden" name="request_key" value="{{ Str::uuid() }}">
                @if($outstanding->count() === 1)
                    @php($target = $charges->find($outstanding->keys()->first()))
                    <input type="hidden" name="automatic_charge_id" value="{{ $target->id }}">
                    <small class="col-12">
                        This payment will apply automatically to <strong>{{ $target->description }} #{{ $target->id }}</strong>
                        (₱{{ number_format($outstanding->first() / 100, 2) }} outstanding).
                        Any excess stays on this account as unapplied funds.
                    </small>
                @else
                    <input type="hidden" name="manual_allocations" value="1">
                    @if($outstanding->isEmpty())
                        <small class="col-12">There are no outstanding charges. This payment will stay on the account as unapplied funds.</small>
                    @else
                        <small class="col-12">Enter how much to apply to each charge. Any unassigned amount stays on this account as unapplied funds.</small>
                        @include('payments.charge-inputs', ['refund' => false])
                    @endif
                @endif
                <label class="col-md-4">OR number
                    <input class="form-control" value="{{ $nextOr }}" readonly>
                </label>
                <label class="col-md-4">Payment amount (₱)
                    <input name="amount" type="number" step="0.01" min="0.01" max="9999999" class="form-control" required value="{{ old('amount') }}">
                </label>
                <label class="col-md-4">Payment date
                    <input name="paid_at" type="date" class="form-control" max="{{ \App\Models\Payment::businessDate() }}" required value="{{ old('paid_at', \App\Models\Payment::businessDate()) }}">
                </label>
                <div class="col-md-4">
                    <select name="method" class="form-select">
                        @foreach (['cash' => 'Cash', 'gcash' => 'GCash', 'bank' => 'Bank transfer', 'other' => 'Other'] as $k => $v)
                            <option value="{{ $k }}" @selected(old('method') === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-8"><input name="remarks" class="form-control" placeholder="Remarks (required for closed days)" value="{{ old('remarks') }}"></div>
                <div class="col-12"><button class="btn btn-accent">Record payment</button></div>
                @if ($errors->hasAny(['or_number', 'amount', 'paid_at', 'method']))<div class="text-danger small">{{ $errors->first() }}</div>@endif
            </form>

        </div>
    </div>
</div>
@endsection
