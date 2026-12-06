@extends('layouts.app')
@section('title', 'Receipt lookup')
@section('content')
<div class="page-head"><h1>Receipt lookup</h1><a href="{{ route('payments.index') }}">Back to payments</a></div>
<form method="GET" class="row g-2 align-items-end mb-3">
    <div class="col-md-4"><label for="receipt-search">OR number or payer name</label><input class="form-control" id="receipt-search" name="q" value="{{ request('q') }}"></div>
    <div class="col-md-auto"><label for="receipt-date">Payment date</label><input class="form-control" type="date" id="receipt-date" name="date" value="{{ request('date') }}"></div>
    <div class="col-md-auto"><label><input type="checkbox" name="pending" value="1" @checked(request()->boolean('pending'))> Pending reversal only</label></div>
    <div class="col-md-auto"><button class="btn btn-ink">Search receipts</button></div>
</form>
@include('payments.receipt-table', ['showPaymentDate' => false])
{{ $receipts->links() }}
@endsection
