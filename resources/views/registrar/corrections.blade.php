@extends('layouts.app')
@section('title','Record corrections')
@section('content')
<div class="page-head"><h1>Record corrections</h1><a href="{{ route('registrar.learners') }}">Choose learner for correction</a></div>
@include('registrar.filters',['options'=>['pending'=>'Pending','applied'=>'Applied','declined'=>'Declined']])
@forelse ($rows as $row)<section class="panel panel-pad mb-3">
<h2>{{ $row->learner?->full_name ?? 'Archived learner' }} · {{ Str::headline($row->field) }}</h2>
<dl><dt>Original value</dt><dd>{{ $row->original_value ?? 'Unrecorded' }}</dd><dt>Proposed value</dt><dd>{{ $row->corrected_value }}</dd>
<dt>Reason</dt><dd>{{ $row->reason }}</dd><dt>Requested by</dt><dd>{{ $row->requester->name }} · {{ $row->created_at }}</dd>
@if ($row->reviewed_at)<dt>Reviewed by</dt><dd>{{ $row->reviewer->name }} · {{ $row->reviewed_at }}</dd>@endif</dl>
@if ($status === 'pending')<form class="review-form" method="POST" action="{{ route('registrar.decide',$row) }}">@csrf
<button name="decision" value="applied" class="btn btn-ink">Apply correction</button>
<button name="decision" value="declined" class="btn btn-outline-secondary">Decline</button></form>@endif</section>
@empty <p>No correction requests in this queue.</p>@endforelse
{{ $rows->links() }}
@endsection
