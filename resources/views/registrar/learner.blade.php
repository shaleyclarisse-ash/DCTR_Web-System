@extends('layouts.app')
@section('title',$owner->full_name)
@section('content')
<div class="page-head"><div><h1>{{ $owner->full_name }}</h1><p>{{ $student ? 'Senior High School · LRN' : 'Driving School · LTO Client ID' }} · {{ ($student ? $owner->lrn : $owner->lto_client_id) ?: 'Missing' }}</p></div>
<a href="{{ route('registrar.learners', ['type' => $type]) }}">Learner records</a></div>
<p>Birthdate · {{ $owner->birthdate?->toDateString() ?? 'Unrecorded' }} · Contact · {{ $owner->contact_no ?: 'Unrecorded' }} {{ $owner->email }}</p>
@if ($linked)<p><a href="{{ route('registrar.learner',[$otherType,$linked]) }}">Open confirmed {{ $otherType }} profile</a></p>@endif
<section class="panel panel-pad mb-3"><h2>Enrollment history</h2>
@forelse ($history as $row)<p>{{ $student ? $row->section->label.' · '.$row->school_year.' · '.$row->semester : $row->course->name.' · '.$row->enrolled_at->toDateString() }} · {{ ucfirst($row->status) }} · Review {{ $row->review_status }} {{ $row->review_note }}</p>
@empty <p>No enrollments.</p>@endforelse</section>
<section class="panel panel-pad mb-3"><h2>Document requirements</h2>
@forelse ($owner->documents as $doc)<p>@if ($doc->path)<a href="{{ route('documents.download',$doc) }}">{{ $doc->title }}</a>@else {{ $doc->title }} @endif
 · {{ $doc->review_status === 'replacement' ? 'Needs replacement' : ucfirst($doc->review_status) }} · {{ $doc->review_note }} {{ $doc->reviewer?->name }} {{ $doc->reviewed_at }}</p>
@empty <p>No requirements recorded.</p>@endforelse
<form method="POST" action="{{ route('registrar.requirement',[$type,$owner]) }}">@csrf
<label>Required document <input class="form-control" name="title" maxlength="150" required></label> <button class="btn btn-ink">Add requirement</button></form></section>
<section class="panel panel-pad"><h2>Request a correction</h2>
<form method="POST" action="{{ route('registrar.request-correction',[$type,$owner]) }}">@csrf
<label>Field <select class="form-select" name="field">@foreach ($fields as $field)<option value="{{ $field }}">{{ Str::headline($field) }}</option>@endforeach</select></label>
<label>Corrected value <input class="form-control" name="value" required></label>
<label>Reason <input class="form-control" name="reason" maxlength="500" required></label>
<button class="btn btn-ink">Submit correction</button></form></section>
@include('registrar.errors')
@endsection
