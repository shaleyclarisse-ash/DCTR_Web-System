<section class="panel" id="record-payment" aria-labelledby="payment-title">
    <div class="panel-head">
        <h2 id="payment-title"><i class="bi bi-wallet2" aria-hidden="true"></i> Record payment</h2>
        <span class="pay-muted" title="Next available receipt number">{{ $nextOr }}</span>
    </div>
    <form method="POST" action="{{ route('payments.pay', [$type, $owner->id]) }}" class="pay-fields panel-pad">
        @csrf
        <input type="hidden" name="request_key" value="{{ Str::uuid() }}">
        <input type="hidden" name="charge_state" value="{{ $outstanding->toJson() }}">
        <label>Payment amount
            <span class="pay-amount">
                <span>₱</span>
                <input name="amount" type="number" step="0.01" min="0.01" max="9999999" class="form-control" placeholder="0.00" required value="{{ $chargeError ? '' : old('amount') }}">
            </span>
        </label>
        @if($outstanding->count() === 1)
            @php($target = $charges->find($outstanding->keys()->first()))
            <input type="hidden" name="automatic_charge_id" value="{{ $target->id }}">
            <div class="pay-allocation">
                <div><i class="bi bi-check-circle" aria-hidden="true"></i> This payment will apply automatically to</div>
                <strong>{{ $target->description }} #{{ $target->id }}</strong>
                <div>₱{{ number_format($outstanding->first() / 100, 2) }} outstanding. Any excess stays on the account as unapplied funds.</div>
            </div>
        @elseif($outstanding->isEmpty())
            <div class="pay-allocation">There are no outstanding charges. This payment will stay on the account as unapplied funds.</div>
        @else
            <div class="pay-allocation">
                <i class="bi bi-check-circle" aria-hidden="true"></i>
                This payment will apply automatically to the oldest unpaid charge first, then to the next.
                Any excess stays on the account as unapplied funds.
            </div>
        @endif
        <div class="pay-pair">
            <label>Payment date
                <input name="paid_at" type="date" class="form-control" max="{{ \App\Models\Payment::businessDate() }}" required value="{{ old('paid_at', \App\Models\Payment::businessDate()) }}">
            </label>
            <label>Method
                <select name="method" class="form-select">
                    @foreach(['cash' => 'Cash', 'gcash' => 'GCash', 'bank' => 'Bank transfer', 'other' => 'Other'] as $k => $v)
                        <option value="{{ $k }}" @selected(old('method') === $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <label>Remarks
            <input name="remarks" class="form-control" maxlength="255" placeholder="Required for closed days" value="{{ old('remarks') }}">
        </label>
        <button class="btn btn-accent">Record payment <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></button>
    </form>
</section>
