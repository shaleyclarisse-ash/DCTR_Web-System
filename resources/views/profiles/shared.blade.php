@extends('layouts.app')
@section('title', 'Shared profiles')
@section('content')
<div class="page-head"><h1>Shared profiles</h1></div>
<h2 class="h5">Possible matches</h2>
<p>These pairs share a name or both a birthdate and email. Verify identity against the original records before linking. Select the profile whose personal details should take precedence. Missing fields are filled from the other record.</p>
@forelse ($pairs as $pair)
<section class="panel panel-pad mb-3">
    <h3 class="h6">{{ $pair->first_name }} {{ $pair->last_name }}</h3>
    <div class="table-responsive"><table class="table"><thead><tr><th>Profile</th><th>Middle name</th><th>Birthdate</th><th>Phone</th><th>Email</th></tr></thead>
    <tbody>@foreach (['student' => 'SHS student', 'trainee' => 'Driving trainee'] as $key => $label)
        <tr><td><a href="{{ route($key === 'student' ? 'students.show' : 'trainees.show', $pair->{$key.'_id'}) }}">{{ $label }} #{{ $pair->{$key.'_id'} }} · {{ $key === 'student' ? $pair->first_name.' '.$pair->last_name : $pair->trainee_first.' '.$pair->trainee_last }}</a></td>
        @foreach (['middle','birth','phone','email'] as $field)<td>{{ $pair->{$key.'_'.$field} ?: '—' }}</td>@endforeach</tr>
    @endforeach</tbody></table></div>
    <form method="POST" class="review-form mt-3" action="{{ route('profiles.link') }}">@csrf
        <input type="hidden" name="student_id" value="{{ $pair->student_id }}"><input type="hidden" name="trainee_id" value="{{ $pair->trainee_id }}">
        <label>Preferred personal record <select class="form-select" name="source" required><option value="">Choose profile</option><option value="student">SHS student</option><option value="trainee">Driving trainee</option></select></label>
        <button class="btn btn-ink">Confirm same person and link</button>
    </form>
</section>
@empty <p>No matching unlinked profiles.</p> @endforelse
{{ $pairs->links() }}
<h2 class="h5">Linked profiles</h2>
@forelse ($linked as $link)<p>{{ $link->first_name }} {{ $link->last_name }} · <a href="{{ route('students.show', $link->student_id) }}">Student record</a> · <a href="{{ route('trainees.show', $link->trainee_id) }}">Trainee record</a></p>
@if ($link->identity_conflicts)
    <details class="mb-3"><summary>Differences recorded at linking</summary>
        <div class="panel table-responsive mt-2">
        <table class="table"><thead><tr><th>Field</th><th>Student value</th><th>Trainee value</th></tr></thead><tbody>
        @foreach (json_decode($link->identity_conflicts, true) as $field => $values)
            <tr><td>{{ Str::headline($field) }}</td><td>{{ $values['student'] }}</td><td>{{ $values['trainee'] }}</td></tr>
        @endforeach
        </tbody></table>
        </div>
    </details>
@endif
@empty <p>No confirmed links.</p> @endforelse
{{ $linked->links() }}
@endsection
