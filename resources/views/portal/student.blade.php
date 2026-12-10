@extends('layouts.app')
@php
    $page = $page ?? 'dashboard';
    $pageTitles = ['announcements' => 'Announcements', 'schedule' => 'Class Schedule', 'grades' => 'Grades', 'payments' => 'Payment History'];
@endphp
@section('title', $pageTitles[$page] ?? 'Dashboard')
@section('content')
@include('payments.account-figures',['owner'=>$student])
@if (in_array($page, ['announcements', 'schedule', 'grades'], true))
    @include('portal.student-records.'.$page)
@else
@if ($page === 'dashboard')
<section class="portal-hero portal-hero-shs" aria-labelledby="portal-title">
    <div><div class="portal-kicker">Senior High School student</div>
        <h1 id="portal-title">Welcome, {{ $student->first_name }}</h1>
        <p>{{ $student->full_name }}
            @if ($enrollment)<span class="portal-divider">·</span>{{ $enrollment->section->label }}<span class="portal-divider">·</span>SY {{ $enrollment->school_year }}, {{ $enrollment->semester }} semester @endif
        </p>
    </div>
    <div class="portal-hero-icon" aria-hidden="true"><i class="bi bi-mortarboard"></i></div>
</section>
@else
<div class="page-head">
    <div><div class="sub">Senior High School student</div><h1>{{ $pageTitles[$page] ?? 'Dashboard' }}</h1></div>
    <a class="btn btn-outline-secondary" href="{{ route('portal.student') }}"><i class="bi bi-speedometer2" aria-hidden="true"></i> Dashboard</a>
</div>
@endif

@if ($page === 'dashboard')
<div id="announcements" class="dashboard-anchor">@include('partials.announcements')</div>
@endif

@if (in_array($page, ['dashboard', 'payments'], true))
@php
    $charged = $student->total_charges; $paid = $student->total_paid; $balance = $student->balance;
@endphp
<section aria-labelledby="student-summary-title" class="portal-summary">
    <div class="portal-section-head">
        <h2 id="student-summary-title">{{ $page === 'payments' ? 'Payment summary' : 'Account summary' }}</h2>
    </div>
<div class="stat-strip portal-stat-strip">
    <div class="stat"><div class="num">₱{{ number_format($charged, 2) }}</div><div class="lbl">Total charges</div></div>
    <div class="stat"><div class="num">₱{{ number_format($paid, 2) }}</div><div class="lbl">Total paid</div></div>
    <div class="stat {{ $balance > 0 ? 'warn' : '' }}"><div class="num">₱{{ number_format($balance, 2) }}</div><div class="lbl">{{ $balance > 0 ? 'Remaining balance' : 'Settled' }}</div></div>
</div>
</section>
@endif

@if ($page === 'payments')
<div class="row g-3">
    <div id="payment-history" class="col-12 dashboard-anchor">
        <div class="panel">
            <div class="panel-head"><h2>Recent payments</h2></div>
            <div class="table-responsive"><table class="table">
                <thead><tr><th scope="col">OR no.</th><th scope="col">Payment date</th><th scope="col">Recorded at (PHT)</th><th scope="col">Method</th><th scope="col" class="text-end">Amount</th></tr></thead>
                <tbody>
                @forelse ($payments as $p)
                    <tr><td>{{ $p->or_number }}</td><td>{{ $p->paid_at->format('M d, Y') }}</td><td>{{ $p->recorded_at_label }}</td><td>{{ $p->method_label }}</td><td class="text-end">₱{{ number_format($p->amount, 2) }}</td></tr>
                @empty
                    <tr><td colspan="5" class="empty">No payments yet.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
</div>
@endif
@endif
@endsection
