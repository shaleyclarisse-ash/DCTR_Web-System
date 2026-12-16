@extends('layouts.app')
@section('title', 'Account - '.$owner->full_name)
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/payments.css') }}">
@endpush
@section('content')
@php
    $balance = $owner->balance;
    $chargeError = array_key_exists('description', old());
@endphp
<div class="pay">
    <div class="page-head">
        <div>
            <h1>{{ $owner->full_name }}</h1>
            <div class="sub">{{ $type === 'student' ? 'Senior High School · LRN' : 'Driving School · LTO Client ID' }} · {{ ($type === 'student' ? $owner->lrn : $owner->lto_client_id) ?: 'Unrecorded' }}</div>
        </div>
        <div class="pay-nav">
            <a href="{{ route('payments.index', ['type' => $type]) }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> All accounts</a>
            <a class="btn btn-accent" href="#record-payment">Record payment</a>
        </div>
    </div>

    @include('payments.totals', [
        'chargeLabel' => 'Total charges', 'paidLabel' => 'Total paid',
        'balanceLabel' => $balance > 0 ? 'Remaining balance' : 'Account settled',
        'charged' => $charges->sum('amount'), 'paid' => $owner->total_paid,
    ])
    <div class="pay-notices">
        @include('payments.account-figures')
    </div>
    @if($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="pay-layout">
        <div class="pay-ledger">
            <section class="panel" aria-labelledby="charge-title">
                <div class="panel-head">
                    <h2 id="charge-title"><i class="bi bi-receipt" aria-hidden="true"></i> Charges</h2>
                    <span class="pay-count">{{ $charges->count() }}</span>
                </div>
                @forelse($charges as $charge)
                    @php($due = $outstanding->get($charge->id, 0))
                    <div class="pay-entry">
                        <div>
                            <strong>{{ $charge->description }}</strong>
                            <small>Charge #{{ $charge->id }} · {{ $charge->due_date ? 'Due '.$charge->due_date->format('M d, Y') : 'No due date' }}</small>
                        </div>
                        <div class="text-end">
                            <strong>₱{{ number_format($charge->amount, 2) }}</strong>
                            <small class="{{ $due ? 'pay-due' : 'pay-positive' }}">{{ $due ? '₱'.number_format($due / 100, 2).' due' : 'Paid in full' }}</small>
                        </div>
                    </div>
                @empty
                    <p class="empty">No charges.</p>
                @endforelse
                <details class="pay-request" @if($chargeError) open @endif>
                    <summary><i class="bi bi-plus-circle" aria-hidden="true"></i> Request charge <i class="bi bi-chevron-down ms-auto" aria-hidden="true"></i></summary>
                    <form method="POST" action="{{ route('payments.charge', [$type, $owner->id]) }}" class="pay-fields">
                        @csrf
                        <label>Description
                            <input name="description" class="form-control" placeholder="e.g. Tuition fee" required maxlength="255" value="{{ old('description') }}">
                        </label>
                        <div class="pay-pair">
                            <label>Charge amount (₱)
                                <input name="amount" type="number" step="0.01" min="0.01" max="9999999" class="form-control" placeholder="0.00" required value="{{ $chargeError ? old('amount') : '' }}">
                            </label>
                            <label>Due date (optional)
                                <input name="due_date" type="date" min="{{ \App\Models\Payment::businessDate() }}" class="form-control" value="{{ old('due_date') }}">
                            </label>
                        </div>
                        <button class="btn btn-ink">Submit for approval</button>
                    </form>
                </details>
            </section>

            <section class="panel" aria-labelledby="history-title">
                <div class="panel-head">
                    <h2 id="history-title"><i class="bi bi-clock-history" aria-hidden="true"></i> Payment history</h2>
                    <span class="pay-count">{{ $payments->count() }}</span>
                </div>
                @forelse($payments as $p)
                    <div class="pay-entry">
                        <div>
                            <strong>{{ $p->or_number }}</strong>
                            @if($p->reversed_at)<span class="text-danger fw-semibold">Voided</span>@endif
                            <div>{{ $p->paid_at->format('M d, Y') }} · {{ $p->method_label }}</div>
                            <small>Recorded {{ $p->recorded_at_label }} PHT</small>
                        </div>
                        <div class="text-end">
                            <strong>₱{{ number_format($p->amount, 2) }}</strong>
                            <a target="_blank" rel="noopener" href="{{ route('payments.receipt', $p->id) }}" aria-label="Open receipt {{ $p->or_number }} in a new tab">
                                View receipt <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                            </a>
                        </div>
                    </div>
                @empty
                    <p class="empty">No payments yet.</p>
                @endforelse
            </section>
        </div>

        @include('payments.record-payment')
    </div>
</div>
@endsection
