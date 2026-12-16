@if(auth()->user()->hasRole('admin', 'cashier'))
    @php($summary = $owner->financial_summary)
    @if($summary['refunded'] > 0)
        <div class="panel-pad">Refunded <strong>₱{{ number_format($summary['refunded'] / 100, 2) }}</strong></div>
    @endif
    @if($summary['unapplied'] > 0)
        <div class="panel-pad">
            <strong>₱{{ number_format($summary['unapplied'] / 100, 2) }} in unapplied funds</strong>
            @if(request()->routeIs('payments.account') && $balance > 0 && auth()->user()->permits('payments.apply-credit'))
                @if($outstanding->count() === 1)
                    @php($targetId = $outstanding->keys()->first())
                    <form method="POST" action="{{ route('payments.apply-credit', [$type, $owner->id, $targetId]) }}">
                        @csrf
                        <button class="btn btn-sm btn-accent mt-2">Apply funds to charge #{{ $targetId }}</button>
                    </form>
                @else
                    <div>To apply an earlier payment, open <strong>View receipt</strong> and choose <strong>Apply funds</strong>.</div>
                @endif
            @endif
        </div>
    @endif
@endif
