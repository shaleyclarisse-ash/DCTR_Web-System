@extends('layouts.app')
@section('title', 'Training Sessions')
@section('content')
<a href="{{ route('training-sessions.index',['review'=>1]) }}">Review upcoming assignment issues</a>
@php
    $endOfWeek = $week->copy()->addDays(6);
    $defaultDate = \App\Support\Options::today()->betweenIncluded($week, $endOfWeek) ? \App\Support\Options::today() : $week;
@endphp
<div class="page-head">
    <h1>Training Sessions</h1>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-primary" href="{{ route('driving-records.index') }}">Schedule group lecture</a>
        <a class="btn btn-outline-secondary" href="{{ route('training-sessions.index', ['view' => 'list']) }}">List view</a>
        <a class="btn btn-accent" href="{{ route('training-sessions.create', ['session_date' => $defaultDate->toDateString(), 'instructor_id' => $instructorId]) }}">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Add session
        </a>
    </div>
</div>
<form method="GET" action="{{ route('training-sessions.index') }}" class="panel panel-pad mb-3">
    <div class="row g-3 align-items-end">
        <div class="col-sm">
            <label for="schedule-instructor" class="form-label">Instructor</label>
            <select id="schedule-instructor" name="instructor_id" class="form-select">
                <option value="">All instructors</option>
                @foreach ($instructors as $instructor)
                    <option value="{{ $instructor->id }}" @selected((string) $instructorId === (string) $instructor->id)>{{ $instructor->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm">
            <label for="schedule-week" class="form-label">Go to week of</label>
            <input id="schedule-week" name="week" type="date" class="form-control" value="{{ $week->toDateString() }}">
        </div>
        <div class="col-sm-auto"><button class="btn btn-ink w-100">Show calendar</button></div>
    </div>
</form>
@php
    $weekUrl = fn ($date) => route('training-sessions.index', ['week' => $date->toDateString(), 'instructor_id' => $instructorId]);
    $addSlot = fn ($day, $start = null, $end = null) => route('training-sessions.create', [
        'session_date' => $day, 'instructor_id' => $instructorId, 'start_time' => $start, 'end_time' => $end,
    ]);
@endphp
<section class="panel timetable-panel" aria-labelledby="training-week-heading">
    <div class="panel-head flex-wrap">
        <h2 id="training-week-heading">{{ $week->format('M j') }} &ndash; {{ $endOfWeek->format('M j, Y') }}</h2>
        <nav class="d-flex flex-wrap gap-2" aria-label="Calendar week">
            <a class="btn btn-sm btn-outline-secondary" href="{{ $weekUrl($week->copy()->subWeek()) }}">Previous week</a>
            <a class="btn btn-sm btn-outline-secondary" href="{{ $weekUrl(\App\Support\Options::today()) }}">This week</a>
            <a class="btn btn-sm btn-outline-secondary" href="{{ $weekUrl($week->copy()->addWeek()) }}">Next week</a>
        </nav>
    </div>
    @include('schedules.weekly-grid', ['emptyMessage' => 'No sessions scheduled this week.', 'selectedDay' => \App\Support\Options::today()->toDateString()])
</section>
@endsection
