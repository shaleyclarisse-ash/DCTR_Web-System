@extends('layouts.app')
@section('title', 'Batches & certificates')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/driving-records.css') }}">
@endpush
@section('content')
@php
    $tabs = ['batches' => 'TDC batches', 'assessments' => 'Assessments', 'certificates' => 'Certificates'];
    $tab = request()->query('view');
    $tab = is_string($tab) && isset($tabs[$tab]) ? $tab : 'batches';
    $labels = $enrollments->mapWithKeys(fn ($e) => [$e->id => $e->trainee->full_name.' · '.$e->course->code.' #'.$e->id]);
    $today = \App\Support\Options::today()->toDateString();
@endphp
<div class="driving-records">
<header class="page-head">
    <h1>Batches &amp; certificates</h1>
    <a class="btn btn-outline-primary" href="{{ route('attendance.index', ['department' => 'driving']) }}"><i class="bi bi-clipboard-check me-1" aria-hidden="true"></i> Review attendance</a>
</header>
<nav class="records-tabs" aria-label="Driving course records">
    @foreach($tabs as $key => $label)
        <a @if($tab === $key) aria-current="page" @endif href="{{ route('driving-records.index', ['view' => $key]) }}">
            <i class="bi bi-{{ ['batches' => 'people', 'assessments' => 'journal-check', 'certificates' => 'award'][$key] }}" aria-hidden="true"></i>
            {{ $label }}
        </a>
    @endforeach
</nav>
@if($errors->any())
    <div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
@if($tab === 'batches')
    @include('driving.batches')
@elseif($tab === 'assessments')
@php($assessmentDates = $enrollments->mapWithKeys(fn ($enrollment) => [$enrollment->id => $enrollment->earliestAssessmentDate()]))
<section class="panel panel-pad mb-3">
    <h2>Record a final examination or practical assessment</h2>
    <p class="text-secondary">Trainees must complete the required hours and have their attendance verified before assessment.</p>
    @if($assessmentDates->filter()->isEmpty())
        <div class="alert alert-info mb-0">No enrollments are ready for assessment.</div>
    @else
    <form id="driving-assessment" method="post" action="{{ route('driving-records.assessment') }}">@csrf
        <label>Enrollment
            <select class="form-select" name="course_enrollment_id" required>
                <option value="">Select enrollment</option>
                @foreach($labels as $id => $name)
                    <option value="{{ $id }}" data-earliest="{{ $assessmentDates[$id] }}"
                            @disabled(! $assessmentDates[$id]) @selected($assessmentDates[$id] && old('course_enrollment_id') == $id)>
                        {{ $name }}{{ $assessmentDates[$id] ? '' : ' · Not eligible' }}
                    </option>
                @endforeach
            </select>
        </label>
        <label>Assessment date<input class="form-control" type="date" name="exam_date" max="{{ $today }}" value="{{ old('exam_date') }}" required></label>
        <label>Score<input class="form-control" type="number" name="score" min="0" value="{{ old('score') }}" required></label>
        <label>Maximum score<input class="form-control" type="number" name="maximum" min="1" max="1000000" value="{{ old('maximum') }}" required></label>
        <label>Assessor’s result<select class="form-select" name="result" required><option value="">Select result</option>@foreach(['passed','failed'] as $result)<option value="{{ $result }}" @selected(old('result') === $result)>{{ ucfirst($result) }}</option>@endforeach</select></label>
        <label>Attempt to correct<select class="form-select" name="corrects_id"><option value="">New attempt</option>@foreach($attempts as $a)<option value="{{ $a->id }}" @selected(old('corrects_id') == $a->id)>#{{ $a->id }} · {{ $labels[$a->course_enrollment_id] }} · {{ $a->exam_date }}</option>@endforeach</select></label>
        <label>Reason for correction<input class="form-control" name="reason" maxlength="255" value="{{ old('reason') }}"></label>
        <div class="record-actions">
            <p id="assessment-date-hint" class="small mb-2" role="status"></p>
            <button class="btn btn-accent">Record assessment</button>
        </div>
    </form>
    @push('scripts')
        <script src="{{ asset('js/driving-assessment.js') }}" defer></script>
    @endpush
    @endif
</section>
<section class="panel panel-pad">
    <h2>Assessment history</h2>
    @if($attempts->isEmpty())<p class="text-secondary mb-0">No assessments recorded.</p>
    @else
        <div class="table-responsive"><table class="table align-middle">
            <thead><tr><th>Attempt</th><th>Enrollment</th><th>Date</th><th>Score</th><th>Result</th></tr></thead>
            <tbody>
            @foreach($attempts as $a)
                <tr>
                    <th scope="row">#{{ $a->id }}</th>
                    <td>{{ $labels[$a->course_enrollment_id] }}@if($a->corrects_id)<small class="d-block">Corrects #{{ $a->corrects_id }} · {{ $a->reason }}</small>@endif</td>
                    <td>{{ $a->exam_date }}</td>
                    <td>{{ $a->score }}/{{ $a->maximum }}</td>
                    <td>
                        {{ ucfirst($a->result) }}
                        @unless($enrollments[$a->course_enrollment_id]->hadRequiredHoursFor($a))
                            <strong class="d-block text-danger">Ineligible for certification</strong>
                            <small>Required training hours were incomplete or unverified at assessment.</small>
                        @endunless
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
</section>
@else
@php($completed = $enrollments->where('status', 'completed')->whereNotIn('id', $certificates->where('status', 'issued')->pluck('course_enrollment_id')))
<section class="panel panel-pad mb-3">
    <h2>Issue a certificate</h2>
    @if($completed->isEmpty())
        <p class="text-secondary mb-0">No completed enrollments are awaiting certificate issuance.</p>
    @else
        <p class="text-secondary">The trainee must pass the assessment after completing the required verified hours and by the issue date.</p>
        <form method="post" action="{{ route('driving-records.issue') }}">@csrf
            <label>Completed enrollment<select class="form-select" name="course_enrollment_id" required><option value="">Select enrollment</option>@foreach($completed as $e)<option value="{{ $e->id }}" @selected(old('course_enrollment_id') == $e->id)>{{ $labels[$e->id] }}</option>@endforeach</select></label>
            <label>Certificate number<input class="form-control" name="number" maxlength="100" value="{{ old('number') }}" required></label>
            <label>Issue date<input class="form-control" type="date" name="issued_on" max="{{ $today }}" value="{{ old('issued_on') }}" required></label>
            <div class="record-actions"><button class="btn btn-accent">Record issuance</button></div>
        </form>
    @endif
</section>
<section class="panel panel-pad">
    <h2>Certificate register and manual LTMS encoding</h2>
    @forelse($certificates as $c)
        <details class="record-entry" @if(old('_certificate') == $c->id) open @endif>
            <summary>{{ $c->number }} · {{ $labels[$c->course_enrollment_id] }} <span>{{ ucfirst($c->status) }}</span></summary>
            <p>Issue date {{ $c->issued_on }} · LTMS status {{ str_replace('_', ' ', $c->ltms_status) }}</p>
            @if($c->status === 'issued')
                <form method="post" action="{{ route('driving-records.event', $c->id) }}">@csrf
                    <input type="hidden" name="_certificate" value="{{ $c->id }}">
                    <label>Action<select class="form-select" name="action" required><option value="">Select action</option><option value="encoded">Mark manually encoded</option><option value="requires_correction">Requires correction</option><option value="pending">Pending encoding</option><option value="void">Void certificate</option></select></label>
                    <label>Action date<input class="form-control" type="date" name="effective_on" min="{{ $c->issued_on }}" max="{{ $today }}" value="{{ $today }}" required></label>
                    <label>Reason or reference<input class="form-control" name="reason" maxlength="255" required></label>
                    <div class="record-actions"><button class="btn btn-outline-primary">Save change</button></div>
                </form>
            @endif
            <h3>Certificate history</h3>
            <ul>@forelse($events->get($c->id, []) as $event)<li>{{ $event->effective_on }} · {{ ucfirst(str_replace('_', ' ', $event->action)) }} · {{ $event->reason }}<small class="d-block">Recorded by {{ $event->name }} on {{ $event->recorded_at }}</small></li>@empty<li>No status changes recorded.</li>@endforelse</ul>
        </details>
    @empty
        <p class="text-secondary mb-0">No certificates issued.</p>
    @endforelse
</section>
@endif
</div>
@endsection
