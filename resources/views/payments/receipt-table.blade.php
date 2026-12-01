<div class="panel table-responsive">
    <table class="table">
        <thead><tr><th>OR number</th><th>Date</th><th>Payer</th><th>Method</th><th class="text-end">Amount</th><th>Status</th><th>Receipt</th></tr></thead>
        <tbody>
        @forelse ($receipts as $receipt)
            <tr>
                <td>{{ $receipt->or_number }}</td><td>{{ $receipt->paid_at->format('M j, Y') }}</td>
                <td>{{ $receipt->payable?->full_name ?? 'Unavailable' }}</td><td>{{ strtoupper($receipt->method) }}</td>
                <td class="text-end">₱{{ number_format($receipt->amount, 2) }}</td>
                <td>{{ $receipt->reversed_at ? 'Reversed' : ($receipt->requested_at ? 'Pending approval' : 'Posted') }}</td>
                <td><a href="{{ route('payments.receipt', $receipt) }}">View / reprint</a></td>
            </tr>
        @empty
            <tr><td class="empty" colspan="7">No matching receipts.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
