@extends('layouts.app')
@section('title', 'Receipt '.$payment->or_number)
@section('content')
<div class="page-head no-print"><h1>Receipt</h1>
    <button class="btn btn-accent" onclick="window.print()"><i class="bi bi-printer"></i> Print</button></div>
<div class="receipt">
    <div class="text-center mb-3">
        <h2 class="h5 fw-bold mb-0">DCTR College &amp; Driving School, Inc.</h2>
        <div class="text-secondary small">Digos City &middot; Official payment receipt (acknowledgment)</div>
        <div class="roadline" style="margin:.8rem auto;width:80px"></div>
    </div>
    <table class="table table-sm">
        <tr><th>OR number</th><td>{{ $payment->or_number }}</td></tr>
        <tr><th>Date and time</th><td>{{ $payment->recorded_at_label }}</td></tr>
        <tr><th>Received from</th><td>{{ $owner?->full_name ?? 'Former account #'.$payment->payable_id }} ({{ ucfirst($payment->payable_type) }})</td></tr>
        <tr><th>Amount</th><td class="fw-bold">₱{{ number_format($payment->amount, 2) }}</td></tr>
        <tr><th>Method</th><td>{{ $payment->method_label }}</td></tr>
        @if ($payment->balance_after !== null)<tr><th>Balance at payment</th><td>₱{{ number_format($payment->balance_after, 2) }}</td></tr>@endif
        @if ($payment->balance_after === null && $owner)<tr><th>Current account balance</th><td>₱{{ number_format($owner->balance, 2) }}</td></tr>@endif
        <tr><th>Received by</th><td>{{ $payment->receiver->name ?? '-' }}</td></tr>
        @if ($payment->remarks)<tr><th>Remarks</th><td>{{ $payment->remarks }}</td></tr>@endif
        @if ($payment->requested_at)
            <tr><th>Status</th><td>{{ $payment->reversed_at ? 'Reversed' : 'Pending reversal approval' }}</td></tr>
            <tr><th>Reason</th><td>{{ $payment->reversal_reason }}</td></tr>
            <tr><th>Requested by</th><td>{{ $payment->requester->name }} · {{ $payment->requested_at }}</td></tr>
            @if ($payment->reversed_at)<tr><th>Approved by</th><td>{{ $payment->approver->name }} · {{ $payment->reversed_at }}</td></tr>@endif
        @endif
    </table>
</div>
<section class="no-print mt-3">
    <a href="{{ route('payments.lookup') }}">Back to receipt lookup</a>
    @if (! $payment->requested_at)
        <form method="POST" action="{{ route('payments.reverse', $payment) }}" class="panel panel-pad mt-3">
            @csrf
            <label for="reason">Reason for reversing this payment</label>
            <textarea class="form-control mb-2" id="reason" name="reason" required maxlength="500">{{ old('reason') }}</textarea>
            @error('reason')<p class="text-danger">{{ $message }}</p>@enderror
            <button class="btn btn-outline-danger">Request reversal</button>
        </form>
    @elseif (! $payment->reversed_at && auth()->user()->hasRole('admin') && $payment->requested_by != auth()->id())
        <form method="POST" action="{{ route('payments.approve', $payment) }}" class="mt-3">@csrf
            <button class="btn btn-danger">Approve reversal of ₱{{ number_format($payment->amount, 2) }}</button>
        </form>
    @endif
</section>
@endsection
