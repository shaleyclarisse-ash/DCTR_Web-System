@extends('layouts.app')
@section('title', 'Daily reconciliation')
@section('content')
<div class="page-head"><h1>Daily reconciliation</h1><a class="no-print" href="{{ route('payments.index') }}">Back to payments</a></div>
<form method="GET" class="d-flex gap-2 align-items-end mb-3 no-print">
    <div><label for="business-day">Business date</label><input class="form-control" id="business-day" name="date" type="date" value="{{ $date }}" max="{{ \App\Models\Payment::businessDate() }}" required></div>
    <button class="btn btn-outline-primary">Open day</button>
</form>
<h2 class="h5">{{ auth()->user()->name }} · {{ $date }}</h2>
@include('payments.collection-totals')
@if ($saved)
    <div class="panel panel-pad">
        <h2>Saved drawer count</h2>
        <p>Counted cash <strong>₱{{ number_format($saved->counted_cash, 2) }}</strong></p>
        <p>Difference (counted minus recorded cash) <strong>₱{{ number_format($saved->counted_cash - ($summary['methods']['cash'] ?? 0), 2) }}</strong></p>
        @if ($saved->note)<p>{{ $saved->note }}</p>@endif
        <p>Saved {{ $saved->created_at }}</p>
        @if ($current != $summary)
            <h3 class="h6">Collections changed after this count</h3>
            @include('payments.collection-totals', ['summary' => $current])
        @endif
        <button type="button" class="btn btn-ink no-print" onclick="window.print()">Print daily summary</button>
    </div>
@else
    <form method="POST" action="{{ route('payments.reconcile') }}" class="panel panel-pad">
        @csrf
        <input type="hidden" name="date" value="{{ $date }}">
        <label for="counted">Cash counted from collections (₱)</label>
        <input class="form-control mb-2" id="counted" type="number" name="counted_cash" step=".01" min="0" required value="{{ old('counted_cash') }}">
        <p>Difference <output id="variance" for="counted">—</output></p>
        <label for="note">Explanation of any difference</label>
        <textarea class="form-control mb-3" id="note" name="note" maxlength="500">{{ old('note') }}</textarea>
        @foreach ($errors->all() as $error)<p class="text-danger">{{ $error }}</p>@endforeach
        <button class="btn btn-ink">Save daily count</button>
    </form>
    <script>
        const counted = document.getElementById('counted');
        const variance = document.getElementById('variance');
        function updateDifference() {
            const expected = @json((float) ($summary['methods']['cash'] ?? 0));
            variance.value = counted.value === '' ? '—' : new Intl.NumberFormat('en-PH', {style: 'currency', currency: 'PHP'}).format(counted.valueAsNumber - expected);
        }
        counted.addEventListener('input', updateDifference);
        updateDifference();
    </script>
@endif
@endsection
