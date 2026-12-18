@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<div class="page-head">
    <h1>Dashboard</h1>
</div>
<h2 class="section-heading mb-3">Review queues</h2>
<div class="row g-3 mb-4">
@foreach (['enrollments'=>'Enrollments awaiting review','documents'=>'Documents awaiting verification','corrections'=>'Pending corrections'] as $queue=>$label)
    <div class="col-md-4">
        <a class="panel panel-pad queue-link" href="{{ route('registrar.'.$queue) }}">
            <strong>{{ number_format($work[$queue]) }}</strong>
            <span>{{ $label }}</span>
            <i class="bi bi-chevron-right ms-auto" aria-hidden="true"></i>
        </a>
    </div>
@endforeach
</div>
<h2 class="section-heading mb-3">Attendance</h2>
<div class="row g-3">
    <div class="col-md-6">
        <section class="panel panel-pad action-panel">
            <h3 class="h5 section-heading department-shs">Senior High School</h3>
            <p class="text-secondary">View student attendance and export monthly reports (SF2).</p>
            <a class="btn btn-ink" href="{{ route('attendance.index', ['department' => 'shs']) }}">View SHS attendance</a>
        </section>
    </div>
    <div class="col-md-6">
        <section class="panel panel-pad action-panel">
            <h3 class="h5 section-heading department-driving">Driving School</h3>
            <p class="text-secondary">{{ number_format($pendingDriving) }} {{ Str::plural('record', $pendingDriving) }} awaiting verification</p>
            <a class="btn btn-ink" href="{{ route('attendance.index', ['department' => 'driving', 'verification' => 'pending']) }}">Review Driving School attendance</a>
            <a class="btn btn-outline-primary" href="{{ route('attendance.index', ['department' => 'driving']) }}">All trainee attendance</a>
        </section>
    </div>
</div>
@endsection
