@extends('layouts.app')
@section('title', "Today's collections")
@section('content')
<div class="page-head">
    <div><h1>Today's collections</h1><div class="sub">{{ auth()->user()->name }} · {{ $date }}</div></div>
    <a class="btn btn-outline-primary" href="{{ route('payments.reconciliation') }}">Reconcile drawer</a>
</div>
@include('payments.collection-totals')
<h2 class="h5">Receipts for today</h2>
@include('payments.receipt-table', ['showPaymentDate' => true])
{{ $receipts->links() }}
@endsection
