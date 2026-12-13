@if(auth()->user()->hasRole('admin', 'cashier'))
    @php($summary = $owner->financial_summary)
    @if($summary['refunded'] > 0)
        <div class="panel-pad">Refunded <strong>₱{{ number_format($summary['refunded'] / 100, 2) }}</strong></div>
    @endif
    @if($summary['unapplied'] > 0)
        <div class="panel-pad"><strong>Review unapplied funds</strong></div>
    @endif
@endif
