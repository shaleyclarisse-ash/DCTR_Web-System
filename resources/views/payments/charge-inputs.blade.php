@foreach($charges as $charge)
@php($available=$refund ? DB::table('payment_allocations')->where('payment_id',$payment->id)->where('charge_id',$charge->id)->sum('centavos') : \App\Support\PaymentLedger::open($charge))
@if($available>0)
<label>{{ $charge->description }} #{{ $charge->id }} · {{ $refund ? 'Allocated on receipt' : 'Outstanding' }} ₱{{ number_format($available/100,2) }}
<input class="form-control" type="number" name="allocations[{{ $charge->id }}]" min="0" max="{{ number_format($available/100,2,'.','') }}" step="0.01"></label>
@endif
@endforeach
