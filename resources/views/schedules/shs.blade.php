@extends('layouts.app')
@section('title', 'Class Schedules')
@section('content')
<div class="page-head">
    <h1>SHS Class Schedules</h1>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-secondary" href="{{ route('class-schedules.index', ['view' => 'list']) }}">List view</a>
        <a class="btn btn-accent" href="{{ route('class-schedules.create', ['section_id' => $section?->id, 'academic_term_id' => $academicTerm?->id]) }}"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add class</a>
    </div>
</div>
<form method="GET" action="{{ route('class-schedules.index') }}" class="panel panel-pad mb-3">
    <div class="row g-3 align-items-end">
        <div class="col-sm">
            <label for="schedule-section" class="form-label">Section</label>
            <select id="schedule-section" name="section_id" class="form-select">
                @foreach ($sections as $option)
                    <option value="{{ $option->id }}" @selected($section?->id === $option->id)>{{ $option->label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm">
            <label for="schedule-term" class="form-label">Term</label>
            <select id="schedule-term" name="academic_term_id" class="form-select">
                @foreach ($terms as $key => $label)
                    <option value="{{ $key }}" @selected($academicTerm?->id == $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-auto"><button class="btn btn-ink w-100">Show timetable</button></div>
    </div>
</form>
@if ($section)
    @php
        $addSlot = fn ($day, $start = null, $end = null) => route('class-schedules.create', [
            'section_id' => $section->id, 'academic_term_id' => $academicTerm?->id, 'day' => $day, 'start_time' => $start, 'end_time' => $end,
        ]);
    @endphp
    <section class="panel timetable-panel" aria-label="Section class program">
        @include('schedules.shs-heading', ['schoolYear' => $academicTerm?->school_year ?? \App\Support\Options::schoolYear()])
        @include('schedules.shs-grid', ['editable' => true])
    </section>
@else
    <div class="panel empty">Add a section to start building a class schedule.</div>
@endif
@endsection
