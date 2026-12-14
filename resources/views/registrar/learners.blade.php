@extends('layouts.app')
@section('title', 'Learner Records')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/learner-records.css') }}">
@endpush
@section('content')
@php
    $student = $type === 'student';
    $identifier = $student ? 'LRN' : 'LTO Client ID';
    $filters = request()->only(['q', 'missing', 'enrolled']);
    $reset = route('registrar.learners', ['type' => $type]);
@endphp
<div class="lr">
    <header class="page-head">
        <div>
            <h1>Learner Records</h1>
            <div class="sub">Find a learner to review enrollments, check documents or request a correction.</div>
        </div>
        @php($enrollment = $student ? 'enrollments' : 'course-enrollments')
        @if (auth()->user()->permits($enrollment.'.create') && auth()->user()->permits($enrollment.'.store'))
            <div class="d-flex flex-wrap gap-2">
                @if ($student && auth()->user()->permits('students.create') && auth()->user()->permits('students.store'))
                    <a class="btn btn-outline-primary" href="{{ route('students.create') }}">Register student</a>
                @elseif (! $student && auth()->user()->hasRole('registrar'))
                    <a class="btn btn-outline-primary" href="{{ route('course-enrollments.create', ['new_applicant' => 1]) }}">Register new trainee</a>
                @endif
                <a class="btn btn-ink" href="{{ route($enrollment.'.create') }}">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> {{ $student ? 'Enroll student' : 'Enroll trainee' }}
                </a>
            </div>
        @endif
    </header>
    @include('registrar.errors')
    <section class="panel">
        <nav class="lr-tabs" aria-label="Learner department">
            @foreach (['student' => 'SHS Students', 'trainee' => 'Driving School Trainees'] as $key => $label)
                <a href="{{ route('registrar.learners', ['type' => $key] + $filters) }}" @if ($type === $key) aria-current="page" @endif>
                    <i aria-hidden="true" class="bi {{ $key === 'student' ? 'bi-mortarboard' : 'bi-car-front' }}"></i>
                    {{ $label }}
                </a>
            @endforeach
        </nav>
        <form method="GET" role="search" class="lr-filters panel-pad">
            <input type="hidden" name="type" value="{{ $type }}">
            <div class="lr-search">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input class="form-control" type="search" name="q" aria-label="Name or {{ $identifier }}"
                       placeholder="Search by name or {{ $identifier }}" value="{{ request('q') }}" maxlength="150">
            </div>
            <label><input class="form-check-input" type="checkbox" name="missing" value="1" @checked(request()->boolean('missing'))> Missing {{ $identifier }}</label>
            <label><input class="form-check-input" type="checkbox" name="enrolled" value="1" @checked(request()->boolean('enrolled'))> Has enrollment</label>
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-ink">Search</button>
                @if (request()->filled('q') || request()->boolean('missing') || request()->boolean('enrolled'))
                    <a href="{{ $reset }}">Reset</a>
                @endif
            </div>
        </form>
    </section>

    <section class="panel mt-3" aria-labelledby="lr-results">
        <div class="panel-pad d-flex align-items-center justify-content-between gap-2 flex-wrap">
            <h2 class="mb-0" id="lr-results">{{ $student ? 'Senior High School' : 'Driving School' }}</h2>
            <span class="lr-count">{{ number_format($rows->total()) }} {{ Str::plural('learner', $rows->total()) }}</span>
        </div>
        @if ($rows->isNotEmpty())
            <div class="lr-row lr-head" aria-hidden="true">
                <span>Learner</span><span>{{ $identifier }}</span><span>Enrollments</span><span></span>
            </div>
            <ul class="list-unstyled mb-0">
                @foreach ($rows as $row)
                    @php($number = $student ? $row->lrn : $row->lto_client_id)
                    <li>
                        <a class="lr-row lr-record" href="{{ route('registrar.learner', [$type, $row] + $filters + request()->only($type.'_page')) }}">
                            <span class="lr-name">
                                <span class="lr-avatar" aria-hidden="true">{{ Str::upper(Str::substr($row->first_name, 0, 1).Str::substr($row->last_name, 0, 1)) }}</span>
                                {{ $row->full_name }}
                            </span>
                            <span class="lr-id"><span class="lr-label">{{ $identifier }} </span>@if (filled($number)){{ $number }}@else<span class="lr-status lr-warn">Missing</span>@endif</span>
                            <span class="lr-enrollments">{{ $row->enrollment_count }} <span class="lr-label">{{ Str::plural('enrollment', $row->enrollment_count) }}</span></span>
                            <span class="lr-open"><span>View record</span> <i class="bi bi-chevron-right" aria-hidden="true"></i></span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @else
            <div class="empty">
                <i class="bi bi-person-x fs-3" aria-hidden="true"></i>
                <p class="mt-2 mb-1">No matching learners.</p>
                @if ($filters || $rows->currentPage() > 1)<a href="{{ $reset }}">Show all {{ $student ? 'SHS students' : 'driving school trainees' }}</a>@endif
            </div>
        @endif
        @if ($rows->hasPages())<div class="panel-pad">{{ $rows->onEachSide(1)->links() }}</div>@endif
    </section>
</div>
@endsection
