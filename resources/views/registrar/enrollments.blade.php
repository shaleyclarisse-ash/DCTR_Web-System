@extends('layouts.app')
@section('title','Enrollment review')
@section('content')
<h1>Enrollment review</h1>
@include('registrar.filters',['options'=>['pending'=>'Awaiting review','flagged'=>'Flagged','reviewed'=>'Reviewed']])
@foreach ($lists as $type=>$rows)
<section class="panel panel-pad mb-3"><h2>{{ $type === 'student' ? 'Senior High School' : 'Driving School' }}</h2>
@forelse ($rows as $row)
@php $person = $row->{$type}; @endphp
<article class="border-bottom py-3"><h3 class="h6"><a href="{{ route('registrar.learner',[$type,$person]) }}">{{ $person->full_name }}</a></h3>
<p>{{ $type === 'student' ? $row->section->label.' · '.$row->school_year.' · '.$row->semester : $row->course->name.' · '.$row->enrolled_at->toDateString() }} ·
{{ ($type === 'student' ? $person->lrn : $person->lto_client_id) ?: 'Missing identifier' }}</p>
@if ($row->review_note)<p>{{ $row->review_note }}</p>@endif
<form class="review-form" method="POST" action="{{ route('registrar.review-enrollment',[$type,$row]) }}">@csrf
<label>Review note <input class="form-control" name="note" maxlength="500"></label>
<button class="btn btn-outline-primary" name="status" value="flagged">Flag issue</button>
<button class="btn btn-ink" name="status" value="reviewed">Mark reviewed</button></form></article>
@empty <p>No enrollments in this queue.</p>@endforelse
{{ $rows->links() }}</section>
@endforeach
@endsection
