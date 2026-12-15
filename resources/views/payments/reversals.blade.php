@extends('layouts.app')
@section('title', 'Payment reversals')
@section('content')
<div class="page-head"><h1>Payment reversals</h1><a class="btn btn-outline-primary" href="{{ route('payments.lookup') }}">Find receipt to reverse</a></div>
<nav class="btn-group mb-3" aria-label="Reversal status">
    @foreach (['pending' => 'Pending approval', 'approved' => 'Approved'] as $key => $label)
        <a class="btn btn-{{ $status === $key ? 'ink' : 'outline-primary' }}" href="{{ route('payments.reversals', ['status' => $key]) }}" @if ($status === $key) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
<div class="panel table-responsive"><table class="table">
    <thead><tr><th>OR number</th><th>Payer</th><th>Amount</th><th>Reason</th><th>Requested by</th>@if ($status === 'approved')<th>Approved by</th>@endif<th>Receipt</th></tr></thead>
    <tbody>
    @forelse ($requests as $payment)
        <tr><td>{{ $payment->or_number }}</td><td>{{ $payment->payable?->full_name }}</td><td>₱{{ number_format($payment->amount, 2) }}</td><td>{{ $payment->reversal_reason }}</td>
            <td>{{ $payment->requester?->name }}<div class="small">{{ $payment::businessTimeLabel($payment->requested_at) }} PHT</div></td>
            @if ($status === 'approved')<td>{{ $payment->approver?->name }}<div class="small">{{ $payment::businessTimeLabel($payment->reversed_at) }} PHT</div></td>@endif
            <td><a href="{{ route('payments.receipt', $payment) }}">{{ $status === 'pending' && auth()->user()->hasRole('admin') ? 'Review request' : 'View receipt' }}</a></td></tr>
    @empty
        <tr><td colspan="{{ $status === 'approved' ? 7 : 6 }}" class="empty">{{ $status === 'approved' ? 'No approved reversals.' : 'No requests awaiting approval.' }}</td></tr>
    @endforelse
    </tbody>
</table></div>
{{ $requests->links() }}
@endsection
