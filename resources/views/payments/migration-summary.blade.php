@extends('layouts.app')
@section('title','Financial reconciliation')
@section('content')
<h1>Financial reconciliation</h1>
<h2>Migration snapshot</h2>
<table class="table"><thead><tr><th>Department</th>@foreach(['Assessed','Gross receipts','Voided','Previous net balance','Outstanding after migration','Unapplied','Allocated','Receipts for review','Enrollment fee discrepancies'] as $label)<th>{{ $label }}</th>@endforeach</tr></thead><tbody>
@foreach($totals as $total)<tr><td>{{ $total->department==='student'?'SHS':'Driving' }}</td>@foreach(['assessed','gross','voided','old_balance','new_balance','unapplied','allocated'] as $key)<td>₱{{ number_format($total->$key/100,2) }}</td>@endforeach<td>{{ $total->receipts_for_review }}</td><td>{{ $total->fee_discrepancies }}</td></tr>@endforeach</tbody></table>
@if($fees->total())
<h2>Enrollment fees requiring review at migration</h2>
@foreach($fees as $fee)<p><a href="{{ route('payments.account',['student',$fee->student_id]) }}">SHS enrollment #{{ $fee->enrollment_id }}</a> · Original fee ₱{{ number_format($fee->legacy_fee,2) }} · Linked assessment {{ $fee->linked_charge===null ? 'missing' : '₱'.number_format($fee->linked_charge,2) }}</p>@endforeach
{{ $fees->links() }}
@endif
<h2>Receipts with unapplied funds</h2>
@forelse($unapplied as $payment)<p><a href="{{ route('payments.receipt',$payment) }}">{{ $payment->or_number }}</a> · {{ $payment->payable?->full_name ?? 'Missing learner profile' }} · {{ $payment->payable_type }}</p>@empty<p>No receipts awaiting allocation.</p>@endforelse
{{ $unapplied->links() }}
@endsection
