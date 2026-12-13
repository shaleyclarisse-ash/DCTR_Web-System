@extends('layouts.app')
@section('title', 'Financial reconciliation')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/reconciliation.css') }}">
@endpush
@section('content')
@php
    $money = fn ($cents) => '₱'.number_format($cents / 100, 2);
    $departments = ['student' => 'SHS', 'trainee' => 'Driving'];
    $metrics = [
        'assessed' => 'Charges assessed', 'gross' => 'Gross receipts', 'voided' => 'Voided receipts',
        'old_balance' => 'Previous net balance', 'new_balance' => 'Balance after migration',
        'unapplied' => 'Unapplied funds', 'allocated' => 'Allocated funds',
        'receipts_for_review' => 'Receipts for review', 'fee_discrepancies' => 'Fee discrepancies',
    ];
@endphp
<div class="recon">
    <header class="page-head">
        <div>
            <h1>Financial reconciliation</h1>
            <div class="sub">Review payments that still need to be matched to charges.</div>
        </div>
        <a class="btn btn-light border" href="{{ route('payments.index', ['type' => $department]) }}"><i class="bi bi-arrow-left me-2"></i>Payments and balances</a>
    </header>

    <nav class="recon-filters" aria-label="Filter current receipts by department">
        @foreach (['' => 'All departments'] + $departments as $key => $label)
            @php
                $count = $key ? ($summary[$key]->receipts ?? 0) : $summary->sum('receipts');
                $amount = $key ? ($summary[$key]->cents ?? 0) : $summary->sum('cents');
            @endphp
            <a href="{{ request()->fullUrlWithQuery(['department' => $key ?: null, 'page' => null]) }}"
               @if (($department ?? '') === $key) aria-current="true" @endif>
                <i class="bi {{ $key === 'student' ? 'bi-mortarboard' : ($key ? 'bi-car-front' : 'bi-wallet2') }}" aria-hidden="true"></i>
                <span>{{ $label }}</span>
                <strong>{{ $money($amount) }}</strong>
                <small>Unapplied across {{ $count }} {{ $count == 1 ? 'receipt' : 'receipts' }}</small>
            </a>
        @endforeach
    </nav>

    <div class="recon-grid">
        <section class="panel" id="receipts" aria-labelledby="receipt-title">
            <div class="panel-head">
                <div>
                    <h2 id="receipt-title">Receipts with unapplied funds <span class="recon-count">{{ $unapplied->total() }}</span></h2>
                    <p>Open a receipt to verify the learner and charge before choosing <strong>Apply funds</strong>.</p>
                </div>
            </div>
            @if ($unapplied->count())
                <div class="table-responsive mobile-card-table">
                    <table class="table table-hover">
                        <thead><tr>
                            <th scope="col">Receipt / Date</th><th scope="col">Learner</th>
                            <th scope="col" class="text-end">Unapplied</th><th scope="col" class="text-end">Action</th>
                        </tr></thead>
                        <tbody>
                            @foreach ($unapplied as $payment)
                                <tr>
                                    <td data-label="Receipt"><div><strong>{{ $payment->or_number }}</strong><small>{{ $payment->paid_at?->format('M j, Y') }}</small></div></td>
                                    <td data-label="Learner"><div>{{ $payment->payable?->full_name ?? 'Missing learner profile' }}
                                        <small><span class="recon-dot {{ $payment->payable_type }}"></span>{{ $departments[$payment->payable_type] ?? ucfirst($payment->payable_type) }}</small>
                                    </div></td>
                                    <td class="text-end" data-label="Unapplied"><div><strong>{{ $money($payment->available) }}</strong>
                                        @if ($payment->requested_at)<small class="text-danger">Reversal pending</small>@endif
                                    </div></td>
                                    <td class="text-end actions-cell"><a class="btn btn-sm" aria-label="Review receipt {{ $payment->or_number }}" href="{{ route('payments.receipt', $payment) }}">Review <i class="bi bi-arrow-right ms-1"></i></a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="empty">{{ $unapplied->total() ? 'No receipts on this page.' : 'No receipts awaiting allocation.' }}</div>
            @endif
            @if ($unapplied->hasPages())<div class="panel-pad">{{ $unapplied->links() }}</div>@endif
        </section>

        <aside class="panel recon-history" aria-labelledby="snapshot-title">
            <div class="panel-head"><h2 id="snapshot-title"><i class="bi bi-clock-history me-2"></i>Migration snapshot</h2></div>
            <p>These figures show both departments when the payment records moved to the new system. They stay fixed as receipts are applied.</p>
            @if ($totals->isNotEmpty())
                <table class="table">
                    <thead><tr><th scope="col">At migration</th><th scope="col">SHS</th><th scope="col">Driving</th></tr></thead>
                    <tbody>
                        @foreach ($metrics as $field => $label)
                            <tr @class(['recon-emphasis' => $field === 'unapplied'])>
                                <th scope="row">{{ $label }}</th>
                                @foreach ($departments as $key => $name)
                                    <td>{{ !isset($totals[$key]) ? '—' : (in_array($field, ['receipts_for_review', 'fee_discrepancies']) ? $totals[$key]->$field : $money($totals[$key]->$field)) }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <div class="empty">No migration snapshot recorded.</div>
            @endif
            <div class="recon-help">
                <strong><i class="bi bi-info-circle me-1"></i> Why did balances change?</strong>
                <p>The old system subtracted payments from total charges. The new ledger reduces a charge only when a payment is matched to it. Unapplied funds are already paid. Check the receipt before collecting again.</p>
            </div>
        </aside>
    </div>

    @if ($fees->total())
        <section class="panel mt-3" id="fee-review">
            <div class="panel-head"><h2>SHS enrollment fee discrepancies at migration <span class="recon-count">{{ $fees->total() }}</span></h2></div>
            <div class="table-responsive mobile-card-table">
                <table class="table">
                    <thead><tr><th scope="col">Enrollment</th><th scope="col">Original fee</th><th scope="col">Linked assessment</th><th scope="col">Action</th></tr></thead>
                    <tbody>
                        @foreach ($fees as $fee)
                            <tr>
                                <td data-label="Enrollment">#{{ $fee->enrollment_id }}</td>
                                <td data-label="Original fee">₱{{ number_format($fee->legacy_fee, 2) }}</td>
                                <td data-label="Linked assessment">{{ $fee->linked_charge === null ? 'Missing' : '₱'.number_format($fee->linked_charge, 2) }}</td>
                                <td class="actions-cell"><a href="{{ route('payments.account', ['student', $fee->student_id]) }}">Open account</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($fees->hasPages())<div class="panel-pad">{{ $fees->links() }}</div>@endif
        </section>
    @endif
</div>
@endsection
