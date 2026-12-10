<div class="stat-strip dashboard-stat-strip">
    <div class="stat"><div class="num">₱{{ number_format($summary['total'], 2) }}</div><div class="lbl">Net collections</div></div>
    <div class="stat"><div class="num">{{ $summary['issued'] }}</div><div class="lbl">Receipts issued · {{ $summary['issued'] - $summary['receipts'] }} reversed</div></div>
    @if(isset($summary['refunds']))<div class="stat"><div class="num">₱{{ number_format($summary['refunds'],2) }}</div><div class="lbl">Refunds paid</div></div>@endif
    @foreach (['cash' => 'Cash', 'gcash' => 'GCash', 'bank' => 'Bank', 'other' => 'Other'] as $key => $label)
        <div class="stat"><div class="num">₱{{ number_format($summary['methods'][$key] ?? 0, 2) }}</div><div class="lbl">{{ $label }}</div></div>
    @endforeach
</div>
