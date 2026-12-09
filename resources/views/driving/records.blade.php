@extends('layouts.app')
@section('title','Driving course records')
@section('content')
<h1>Driving course records</h1>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
@php($enrollmentLabels = $enrollments->mapWithKeys(fn($e)=>[$e->id => $e->trainee->full_name.' · '.$e->course->code.' #'.$e->id]))
<section class="panel p-3 mb-3">
<h2>TDC batches</h2>
<form method="post" action="{{ route('driving-records.batch') }}">@csrf
<label>Batch code <input name="code" required></label>
<label>Course <select name="course_id">@foreach($courses as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></label>
<label>Instructor <select name="instructor_id">@foreach($instructors as $i)<option value="{{ $i->id }}">{{ $i->name }}</option>@endforeach</select></label>
<label>Capacity <input type="number" name="capacity" min="1" required></label>
<button class="btn btn-primary">Create batch</button></form>
@foreach($batches as $b)
<details class="my-2"><summary>{{ $b->code }} · {{ $members->get($b->id,collect())->count() }} / {{ $b->capacity }} seats</summary>
<ul>@foreach($members->get($b->id,[]) as $m)<li>{{ $enrollmentLabels[$m->course_enrollment_id] }}</li>@endforeach</ul>
<form method="post" action="{{ route('driving-records.capacity',$b->id) }}">@csrf
<label>Capacity <input name="capacity" type="number" min="1" value="{{ $b->capacity }}" required></label>
<button class="btn btn-outline-primary">Update capacity</button></form>
<form method="post" action="{{ route('driving-records.member',$b->id) }}">@csrf
<label>Ongoing enrollment <select name="course_enrollment_id">@foreach($enrollments->where('course_id',$b->course_id)->where('status','ongoing') as $e)<option value="{{ $e->id }}">{{ $enrollmentLabels[$e->id] }}</option>@endforeach</select></label>
<button class="btn btn-outline-primary">Add member</button></form>
<ul>@foreach($lectures->get($b->id,[]) as $l)<li>{{ $l->session_date }} · {{ $l->start_time }}–{{ $l->end_time }}</li>@endforeach</ul>
<form method="post" action="{{ route('driving-records.lecture',$b->id) }}">@csrf
<label>Classroom <select name="room_id">@foreach($rooms as $id=>$name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></label>
<label>Lecture date <input type="date" name="session_date" required></label>
<label>Start <input type="time" name="start_time" required></label>
<label>End <input type="time" name="end_time" required></label>
<button class="btn btn-outline-primary">Schedule lecture</button></form></details>
@endforeach
<a href="{{ route('attendance.index',['department'=>'driving']) }}">Review individual attendance</a>
</section>
<section class="panel p-3 mb-3"><h2>Final examinations and practical assessments</h2>
<form method="post" action="{{ route('driving-records.assessment') }}">@csrf
<label>Enrollment <select name="course_enrollment_id">@foreach($enrollmentLabels as $id=>$name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></label>
<label>Assessment date <input type="date" name="exam_date" required></label>
<label>Score <input type="number" name="score" min="0" required></label>
<label>Maximum <input type="number" name="maximum" min="1" required></label>
<label>Assessor's result <select name="result"><option value="passed">Passed</option><option value="failed">Failed</option></select></label>
<label>Correct attempt <select name="corrects_id"><option value="">New attempt</option>@foreach($attempts as $a)<option value="{{ $a->id }}">#{{ $a->id }} {{ $enrollmentLabels[$a->course_enrollment_id] }} · {{ $a->exam_date }}</option>@endforeach</select></label>
<label>Correction reason <input name="reason" maxlength="255"></label>
<button class="btn btn-primary">Record assessment</button></form>
<ul>@foreach($attempts as $a)<li>#{{ $a->id }} {{ $enrollmentLabels[$a->course_enrollment_id] }} · {{ $a->exam_date }} · {{ $a->score }}/{{ $a->maximum }} · {{ $a->result }} {{ $a->corrects_id ? '· corrects #'.$a->corrects_id.' '.$a->reason : '' }}</li>@endforeach</ul></section>
<section class="panel p-3"><h2>Certificates and manual LTMS encoding</h2>
<form method="post" action="{{ route('driving-records.issue') }}">@csrf
<label>Completed enrollment <select name="course_enrollment_id">@foreach($enrollments->where('status','completed') as $e)<option value="{{ $e->id }}">{{ $enrollmentLabels[$e->id] }}</option>@endforeach</select></label>
<label>Certificate number <input name="number" maxlength="100" required></label>
<label>Issue date <input type="date" name="issued_on" required></label>
<button class="btn btn-primary">Record issuance</button></form>
@foreach($certificates as $c)
<p>{{ $c->number }} · {{ $enrollmentLabels[$c->course_enrollment_id] }} · {{ $c->issued_on }} · {{ $c->status }} · LTMS {{ str_replace('_',' ',$c->ltms_status) }}</p>
@if($c->status === 'issued')
<form method="post" action="{{ route('driving-records.event',$c->id) }}">@csrf
<label>Action <select name="action"><option value="encoded">Mark manually encoded</option><option value="requires_correction">Requires correction</option><option value="pending">Pending encoding</option><option value="void">Void certificate</option></select></label>
<label>Action date <input type="date" name="effective_on" value="{{ today()->toDateString() }}" required></label>
<label>Reason or reference <input name="reason" required></label><button class="btn btn-outline-primary">Save change</button></form>
@endif
@foreach($events->get($c->id,[]) as $event)
<p>{{ $event->effective_on }} · {{ str_replace('_',' ',$event->action) }} · {{ $event->reason }} · recorded by {{ $event->name }} on {{ $event->recorded_at }}</p>
@endforeach
@endforeach</section>
@endsection
