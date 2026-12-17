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
        <tr><th>Date and time (PHT)</th><td>{{ $payment->recorded_at_label }}</td></tr>
        <tr><th>Received from</th><td>{{ $owner?->full_name ?? 'Former account #'.$payment->payable_id }} ({{ ucfirst($payment->payable_type) }})</td></tr>
        <tr><th>Amount</th><td class="fw-bold">₱{{ number_format($payment->amount, 2) }}</td></tr>
        <tr><th>Method</th><td>{{ $payment->method_label }}</td></tr>
        <tr><th>Remaining balance</th><td class="fw-bold">{{ $remainingBalance === null ? 'Unavailable' : '₱'.number_format($remainingBalance, 2) }}</td></tr>
        <tr><th>Received by</th><td>{{ $payment->receiver->name ?? '-' }}</td></tr>
        @if ($payment->remarks)<tr><th>Remarks</th><td>{{ $payment->remarks }}</td></tr>@endif
        @if ($payment->requested_at)
            <tr><th>Status</th><td>{{ $payment->reversed_at ? 'Reversed' : 'Pending reversal approval' }}</td></tr>
            <tr><th>Reason</th><td>{{ $payment->reversal_reason }}</td></tr>
            <tr><th>Requested by</th><td>{{ $payment->requester->name }} · {{ $payment::businessTimeLabel($payment->requested_at) }} PHT</td></tr>
            @if ($payment->reversed_at)<tr><th>Approved by</th><td>{{ $payment->approver->name }} · {{ $payment::businessTimeLabel($payment->reversed_at) }} PHT</td></tr>@endif
        @endif
        @php($allocated=\App\Support\PaymentLedger::applied($payment))
        @php($refunded=\App\Support\PaymentLedger::refunded($payment))
        <tr><th>Allocated</th><td>₱{{ number_format($allocated/100,2) }}</td></tr>
        @if ($refunded > 0)
            <tr><th>Refunded</th><td>₱{{ number_format($refunded/100,2) }}</td></tr>
        @endif
        @php($unapplied = $payment->reversed_at ? 0 : \App\Support\PaymentLedger::cents($payment->amount) - $allocated - $refunded)
        @if ($unapplied > 0)
            <tr><th>Unapplied</th><td>₱{{ number_format($unapplied/100,2) }}</td></tr>
        @endif
    </table>
    @foreach($events as $event)
    <p>{{ ucfirst($event->kind) }} · {{ $payment::businessTimeLabel($event->created_at) }} PHT · {{ $event->name }} · {{ $event->reason }}</p>
    @foreach(DB::table('payment_allocations')->join('charges','charges.id','=','payment_allocations.charge_id')->where('event_id',$event->id)->get() as $line)
    <p>{{ $line->description }} #{{ $line->charge_id }} · ₱{{ number_format($line->centavos/100,2) }}</p>
    @endforeach
    @endforeach
</div>
<section class="no-print receipt-actions mt-3">
    <a href="{{ route('payments.lookup') }}">Back to receipt lookup</a>
    @php($pendingRefund = \App\Support\PaymentLedger::pendingRefund($payment))
    @if ($pendingRefund)
        <p class="alert alert-info">A refund is awaiting approval for this receipt.</p>
    @elseif($owner && !$payment->requested_at && !$payment->reversed_at)
    @foreach(['allocate'=>'Apply funds','refund'=>'Request refund'] as $kind=>$label)
    @continue($kind === 'allocate' && $allocated + $refunded >= \App\Support\PaymentLedger::cents($payment->amount))
    <details class="panel panel-pad mt-3">
    <summary>{{ $label }}</summary>
    <form class="review-form mt-3" method="post" action="{{ route('payments.ledger',[$payment,$kind]) }}">@csrf
    <input type="hidden" name="request_key" value="{{ Str::uuid() }}">
    @if($kind==='refund')
        <label>Refund method
            <select class="form-select" name="refund_method">
                @foreach(['cash','gcash','bank','other'] as $method)
                    <option value="{{ $method }}">{{ ucfirst($method) }}</option>
                @endforeach
            </select>
        </label>
        <label>Refund amount <input class="form-control" name="amount" type="number" step="0.01" min="0.01" required></label>
        <p class="small text-secondary mb-0">Enter the portion to reverse against each charge. The remainder comes from unapplied funds.</p>
    @endif
    @include('payments.charge-inputs',['charges'=>$owner->charges()->get(),'refund'=>$kind==='refund'])
    <label>Reason <input class="form-control" name="reason" required maxlength="500"></label>
    <button class="btn btn-outline-primary">{{ $label }}</button>
    </form></details>
    @endforeach
    @endif
    @if($errors->any())<p class="text-danger">{{ $errors->first() }}</p>@endif
    @if ($refunded)
        <p class="text-muted">A refunded receipt cannot be reversed.</p>
    @elseif (! $payment->requested_at && ! $pendingRefund)
        <form method="POST" action="{{ route('payments.reverse', $payment) }}" class="panel panel-pad mt-3">
            @csrf
            <label for="reason">Reason for reversing this payment</label>
            <textarea class="form-control mb-2" id="reason" name="reason" required maxlength="500">{{ old('reason') }}</textarea>
            @error('reason')<p class="text-danger">{{ $message }}</p>@enderror
            <button class="btn btn-outline-danger">Request reversal</button>
        </form>
    @elseif ($payment->requested_at && ! $payment->reversed_at && auth()->user()->hasRole('admin') && $payment->requested_by != auth()->id())
        <form method="POST" action="{{ route('payments.approve', $payment) }}" class="mt-3">@csrf
            <button class="btn btn-danger">Approve reversal of ₱{{ number_format($payment->amount, 2) }}</button>
        </form>
    @endif
</section>
@endsection
