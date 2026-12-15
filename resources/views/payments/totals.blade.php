<dl class="pay-totals">
    <div>
        <dt><i class="bi bi-receipt" aria-hidden="true"></i>{{ $chargeLabel }}</dt>
        <dd>₱{{ number_format($charged, 2) }}</dd>
    </div>
    <div class="pay-positive">
        <dt><i class="bi bi-wallet2" aria-hidden="true"></i>{{ $paidLabel }}</dt>
        <dd>₱{{ number_format($paid, 2) }}</dd>
    </div>
    <div class="{{ $balance > 0 ? 'pay-due' : 'pay-positive' }}">
        <dt><i class="bi {{ $balance > 0 ? 'bi-clock-history' : 'bi-check-circle' }}" aria-hidden="true"></i>{{ $balanceLabel }}</dt>
        <dd>₱{{ number_format($balance, 2) }}</dd>
    </div>
</dl>
