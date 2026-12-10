@extends('layouts.app')
@section('title', 'Financial approvals')
@section('content')
<div class="page-head"><h1>Financial approvals</h1></div>
<div class="panel table-responsive"><table class="table">
<thead><tr><th>Account</th><th>Request</th><th>Details</th><th>Amount</th><th>Requested by</th><th>Action</th></tr></thead>
<tbody>
@forelse ($requests as $entry)
    @php
        $data = json_decode($entry->details, true);
        $type = $entry->student_id ? 'student' : 'trainee';
        $id = $entry->student_id ?? $entry->trainee_id;
    @endphp
    <tr><td><a href="{{ route('payments.account', [$type, $id]) }}">{{ ucfirst($type) }} #{{ $id }}</a></td>
        <td>{{ $entry->kind === 'charge' ? 'Manual charge' : ($entry->kind==='refund' ? 'Refund on receipt #'.$data['payment_id'] : 'Closed-day payment') }}</td>
        <td>{{ $data['description'] ?? $data['reason'] ?? $data['remarks'] ?? '' }}<br>{{ $data['due_date'] ?? $data['paid_at'] ?? '' }} {{ $data['refund_method'] ?? $data['method'] ?? '' }}
            @if($entry->kind==='refund')<a href="{{ route('payments.receipt',$data['payment_id']) }}">Review original receipt</a>@endif
            @foreach($data['allocations'] ?? [] as $chargeId=>$amount)
                @if(is_numeric($amount) && $amount>0)<div>Charge #{{ $chargeId }} · ₱{{ number_format($amount,2) }}</div>@endif
            @endforeach
        </td>
        <td>&#8369;{{ number_format($data['amount'], 2) }}</td><td>{{ $entry->requester }}</td>
        <td>@if ($entry->requested_by != auth()->id())
            <form method="POST" action="{{ route('payments.review.approve', $entry->id) }}">@csrf<button class="btn btn-outline-primary">Approve</button></form>
        @else Requires another administrator @endif</td></tr>
@empty
    <tr><td colspan="6">No requests awaiting approval.</td></tr>
@endforelse
</tbody></table></div>
{{ $requests->links() }}
<h2 class="h5">Drawer differences</h2>
<div class="panel table-responsive"><table class="table">
<thead><tr><th>Business date</th><th>Cashier</th><th>Difference</th><th>Explanation</th></tr></thead>
<tbody>@forelse ($variances as $count)
    <tr><td>{{ $count->business_date }}</td><td>{{ $count->name }}</td><td>{{ number_format($count->variance, 2) }}</td><td>{{ $count->note }}</td></tr>
@empty
    <tr><td colspan="4">No drawer differences.</td></tr>
@endforelse</tbody></table></div>
{{ $variances->links() }}
@endsection
