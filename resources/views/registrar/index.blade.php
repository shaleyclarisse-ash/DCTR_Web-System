@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<div class="page-head">
    <h1>Dashboard</h1>
    <a class="btn btn-outline-primary" href="{{ route('attendance.index') }}">All attendance records</a>
</div>
<div class="row g-3 mb-4">
@foreach (['enrollments'=>'Enrollments awaiting review','documents'=>'Documents awaiting verification','corrections'=>'Pending corrections'] as $queue=>$label)
    <div class="col-md-4"><a class="panel panel-pad d-block" href="{{ route('registrar.'.$queue) }}">{{ $label }} <strong>{{ number_format($work[$queue]) }}</strong></a></div>
@endforeach
</div>
<h2 class="h5 mb-3">Attendance</h2>
<div class="row g-3">
    <div class="col-md-6">
        <section class="panel panel-pad">
            <h3 class="h5">Senior High School</h3>
            <p>View student attendance and export monthly reports (SF2).</p>
            <a class="btn btn-ink" href="{{ route('attendance.index', ['department' => 'shs']) }}">View SHS attendance</a>
        </section>
    </div>
    <div class="col-md-6">
        <section class="panel panel-pad">
            <h3 class="h5">Driving School</h3>
            <p>{{ number_format($pendingDriving) }} {{ Str::plural('record', $pendingDriving) }} awaiting verification</p>
            <a class="btn btn-ink" href="{{ route('attendance.index', ['department' => 'driving', 'verification' => 'pending']) }}">Review Driving School attendance</a>
        </section>
    </div>
</div>
@endsection
