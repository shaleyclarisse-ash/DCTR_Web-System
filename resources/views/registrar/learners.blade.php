@extends('layouts.app')
@section('title','Learner Records')
@section('content')
<div class="page-head">
    <h1>Learner Records</h1>
    <nav class="btn-group ms-auto" aria-label="Learner department">
        @foreach (['student' => 'SHS Students', 'trainee' => 'Driving School Trainees'] as $key => $label)
            <a href="{{ route('registrar.learners', ['type' => $key] + request()->only(['q', 'missing', 'enrolled'])) }}"
               class="btn {{ $type === $key ? 'btn-primary' : 'btn-outline-primary' }}"
               @if ($type === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
</div>
<form method="GET" class="d-flex gap-2 flex-wrap mb-3">
    <input class="form-control w-auto" type="search" name="q" aria-label="Name, LRN or LTO Client ID" placeholder="Name, LRN or LTO Client ID" value="{{ request('q') }}">
    <input type="hidden" name="type" value="{{ $type }}">
    <label><input type="checkbox" name="missing" value="1" @checked(request()->boolean('missing'))> Missing identifier</label>
    <label><input type="checkbox" name="enrolled" value="1" @checked(request()->boolean('enrolled'))> Has enrollment</label>
    <button class="btn btn-ink">Search</button>
</form>
<section class="panel panel-pad mb-3"><h2>{{ $type === 'student' ? 'Senior High School' : 'Driving School' }}</h2>
<table class="table"><thead><tr><th>Learner</th><th>{{ $type === 'student' ? 'LRN' : 'LTO Client ID' }}</th></tr></thead><tbody>
@forelse ($rows as $row)<tr><td><a href="{{ route('registrar.learner',[$type,$row]) }}">{{ $row->full_name }}</a></td><td>{{ ($type === 'student' ? $row->lrn : $row->lto_client_id) ?: 'Missing' }}</td></tr>
@empty <tr><td colspan="2">No matching learners.</td></tr>@endforelse
</tbody></table>{{ $rows->links() }}</section>
@endsection
