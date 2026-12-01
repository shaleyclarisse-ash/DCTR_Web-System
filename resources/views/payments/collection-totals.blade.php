<div class="stat-strip dashboard-stat-strip">
    <div class="stat"><div class="num">₱{{ number_format($summary['total'], 2) }}</div><div class="lbl">Total collected</div></div>
    <div class="stat"><div class="num">{{ $summary['issued'] }}</div><div class="lbl">Receipts issued · {{ $summary['issued'] - $summary['receipts'] }} reversed</div></div>
    @foreach (['cash' => 'Cash', 'gcash' => 'GCash', 'bank' => 'Bank', 'other' => 'Other'] as $key => $label)
        <div class="stat"><div class="num">₱{{ number_format($summary['methods'][$key] ?? 0, 2) }}</div><div class="lbl">{{ $label }}</div></div>
    @endforeach
</div>
