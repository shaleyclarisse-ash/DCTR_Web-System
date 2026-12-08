@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<div class="page-head">
    <div><h1>Dashboard</h1><div class="sub">{{ auth()->user()->name }} &middot; {{ $date }}</div></div>
    <a class="btn btn-primary" href="{{ route('payments.index') }}">Record a payment</a>
</div>

<h2 class="h5">My collections today</h2>
@include('payments.collection-totals')

<div class="panel p-3 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div><h2 class="h5 mb-1">Daily reconciliation</h2>{{ $needsReview ? 'Needs review' : ($reconciled ? 'Reconciliation saved' : 'Awaiting reconciliation') }}</div>
    <a class="btn btn-outline-primary" href="{{ route('payments.reconciliation') }}">{{ $reconciled ? 'View reconciliation' : 'Reconcile drawer' }}</a>
</div>

<div class="d-flex align-items-center justify-content-between mb-2">
    <h2 class="h5 mb-0">Latest receipts today</h2>
    <a href="{{ route('payments.collections') }}">View all collections</a>
</div>
@include('payments.receipt-table', ['showPaymentDate' => false])
@endsection
