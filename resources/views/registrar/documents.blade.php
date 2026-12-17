@extends('layouts.app')
@section('title','Document requirements')
@section('content')
<div class="page-head"><h1>Document requirements</h1><a href="{{ route('registrar.learners') }}">Choose learner to add a requirement</a></div>
@include('registrar.filters',['options'=>['missing'=>'Missing','submitted'=>'Submitted','verified'=>'Verified','replacement'=>'Needs replacement']])
@forelse ($documents as $doc)
<section class="panel panel-pad mb-3"><h2>{{ $doc->title }}</h2>
@if ($doc->documentable)<p><a href="{{ route('registrar.learner',[$doc->documentable_type,$doc->documentable_id]) }}">{{ $doc->documentable->full_name }}</a></p>@endif
@if ($doc->path)<p><a href="{{ route('documents.download',$doc) }}">Open {{ $doc->original_name }}</a></p>@endif
@if ($doc->reviewed_at)<p>{{ $doc->reviewer?->name }} · {{ $doc->reviewed_at }} · {{ $doc->review_note }}</p>@endif
@if ($status === 'submitted')
<form class="review-form" method="POST" action="{{ route('registrar.review-document',$doc) }}">@csrf
<input type="hidden" name="file_version" value="{{ $doc->path }}">
<label>Review note <input class="form-control" name="note" maxlength="500"></label>
<button class="btn btn-outline-primary" name="status" value="replacement">Request replacement</button>
<button class="btn btn-ink" name="status" value="verified">Verify document</button></form>@endif</section>
@empty <p>No documents in this queue.</p>@endforelse
{{ $documents->links() }}
@endsection
