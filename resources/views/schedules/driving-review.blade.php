@extends('layouts.app')
@section('title', 'Driving assignments awaiting review')
@section('content')
<div class="page-head"><h1>Driving assignments awaiting review</h1><a href="{{ route('training-sessions.index') }}">Weekly calendar</a></div>
@forelse ($affected as $session)
<div class="panel panel-pad mb-2">
<a href="{{ route('training-sessions.edit',$session) }}">{{ $session->session_date->toDateString() }} · {{ $session->time_range }} · {{ $session->instructor->name }}</a>
<p>{{ $session->courseEnrollment->trainee->full_name }} · {{ $session->courseEnrollment->course->code }}</p>
{{ implode(' ', $session->assignmentIssues()) }}
</div>
@empty
<p>No upcoming assignments need credential or vehicle review.</p>
@endforelse
{{ $affected->links() }}
@endsection
