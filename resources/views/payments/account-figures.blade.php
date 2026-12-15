@if(auth()->user()->hasRole('admin', 'cashier'))
    @php($summary = $owner->financial_summary)
    @if($summary['refunded'] > 0)
        <div class="panel-pad">Refunded <strong>₱{{ number_format($summary['refunded'] / 100, 2) }}</strong></div>
    @endif
    @if($summary['unapplied'] > 0)
        <div class="panel-pad">
            <strong>₱{{ number_format($summary['unapplied'] / 100, 2) }} in unapplied funds</strong>
            @if(request()->routeIs('payments.account') && $balance > 0)
                <div>To apply an earlier payment, open <strong>View receipt</strong> and choose <strong>Apply funds</strong>.</div>
            @endif
        </div>
    @endif
@endif
