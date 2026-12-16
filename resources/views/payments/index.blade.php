@extends('layouts.app')
@section('title', 'Payments and balances')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/payments.css') }}">
@endpush
@section('content')
@php
    $student = $type === 'student';
    $identifier = $student ? 'LRN' : 'LTO Client ID';
@endphp
<div class="pay">
    <div class="page-head">
        <div>
            <h1>Payments and balances</h1>
            <div class="sub">{{ $student ? 'Senior High School' : 'Driving School' }} · Department totals</div>
        </div>
        <nav class="pay-tabs" aria-label="Payment account type">
            <a href="{{ route('payments.index', ['type' => 'student']) }}" @if($student) aria-current="page" @endif>
                <i class="bi bi-mortarboard" aria-hidden="true"></i> Students
            </a>
            <a href="{{ route('payments.index', ['type' => 'trainee']) }}" @unless($student) aria-current="page" @endunless>
                <i class="bi bi-car-front" aria-hidden="true"></i> Trainees
            </a>
        </nav>
    </div>

    @include('payments.totals', [
        'chargeLabel' => 'Total charged', 'paidLabel' => 'Collected', 'balanceLabel' => 'Outstanding',
        'paid' => $collected, 'balance' => $outstanding,
    ])

    <section class="panel" aria-labelledby="account-title">
        <div class="pay-tools">
            <h2 id="account-title">{{ $student ? 'Student' : 'Trainee' }} accounts
                <span class="pay-count" role="status">{{ $accounts->total() }}<span class="visually-hidden"> {{ Str::plural('account', $accounts->total()) }}</span></span>
            </h2>
            <form method="GET" class="pay-filter" role="search">
                <input type="hidden" name="type" value="{{ $type }}">
                <label class="pay-search">
                    <span class="visually-hidden">Name or {{ $identifier }}</span>
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input id="payment-search" type="search" name="q" value="{{ $term }}" class="form-control" placeholder="Name or {{ $identifier }}">
                </label>
                <label class="visually-hidden" for="payment-status">Account status</label>
                <select id="payment-status" name="filter" class="form-select">
                    <option value="">All accounts</option>
                    <option value="balance" @selected($filter === 'balance')>With balance</option>
                    <option value="settled" @selected($filter === 'settled')>Settled</option>
                </select>
                <button class="btn btn-accent">Search</button>
                @if($term !== '' || $filter)
                    <a href="{{ route('payments.index', ['type' => $type]) }}" class="pay-clear">Clear</a>
                @endif
            </form>
        </div>
        <table class="table table-hover pay-list" aria-labelledby="account-title">
            <thead>
                <tr>
                    <th scope="col">Name</th>
                    <th scope="col" class="text-end">Charges</th>
                    <th scope="col" class="text-end">Net paid</th>
                    <th scope="col" class="text-end">Unapplied</th>
                    <th scope="col" class="text-end">Balance</th>
                    <th scope="col">Status</th>
                    <th scope="col"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
            @forelse($accounts as $a)
                @php
                    $balance = $a->balance;
                    $unapplied = $a->financial_summary['unapplied'];
                @endphp
                <tr>
                    <th scope="row">{{ $a->full_name }}
                        <small>{{ $identifier }} · {{ ($student ? $a->lrn : $a->lto_client_id) ?: 'Unrecorded' }}</small>
                    </th>
                    <td data-label="Charges" class="text-end">₱{{ number_format($a->total_charges, 2) }}</td>
                    <td data-label="Net paid" class="text-end">₱{{ number_format($a->total_paid, 2) }}</td>
                    <td data-label="Unapplied" class="text-end {{ $unapplied ? 'pay-credit' : 'pay-muted' }}">₱{{ number_format($unapplied / 100, 2) }}</td>
                    <td data-label="Balance" class="text-end fw-bold">₱{{ number_format($balance, 2) }}</td>
                    <td class="pay-status">
                        <span class="pay-tag {{ $balance > 0 ? 'pay-due' : 'pay-positive' }}">{{ $balance > 0 ? 'With balance' : 'Settled' }}</span>
                    </td>
                    <td class="pay-action">
                        @if($creditTargets->has($a->id) && auth()->user()->permits('payments.apply-credit'))
                            <form method="POST" action="{{ route('payments.apply-credit', [$type, $a->id, $creditTargets[$a->id]]) }}">
                                @csrf
                                <button class="btn btn-sm btn-accent">Open and apply credit</button>
                            </form>
                        @endif
                        <a aria-label="Open account for {{ $a->full_name }}" href="{{ route('payments.account', [$type, $a->id]) }}">
                            Open account <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">No accounts found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
    <div class="mt-3">{{ $accounts->links() }}</div>
</div>
@endsection
