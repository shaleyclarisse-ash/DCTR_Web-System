@php($ledgerSummary=$owner->financial_summary)
<div class="panel-pad">
@foreach(['gross'=>'Gross receipts','allocated'=>'Allocated','unapplied'=>'Unapplied','refunded'=>'Refunded','voided'=>'Voided'] as $key=>$caption)
<span class="me-3">{{ $caption }} ₱{{ number_format($ledgerSummary[$key]/100,2) }}</span>
@endforeach
@if($ledgerSummary['unapplied']>0 && auth()->user()->hasRole('admin','cashier'))<strong>Review unapplied funds</strong>@endif
</div>
