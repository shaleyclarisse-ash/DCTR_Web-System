@extends('layouts.app')
@section('title', 'Registrar dashboard')
@section('content')
<div class="page-head">
    <h1>Registrar dashboard</h1>
    <a class="btn btn-outline-primary" href="{{ route('attendance.index') }}">All attendance records</a>
</div>
<div class="row g-3 mb-4">
@foreach (['enrollments'=>'Enrollments awaiting review','documents'=>'Documents awaiting verification','corrections'=>'Pending corrections'] as $queue=>$label)
    <div class="col-md-4"><a class="panel panel-pad d-block" href="{{ route('registrar.'.$queue) }}">{{ $label }} <strong>{{ number_format($work[$queue]) }}</strong></a></div>
@endforeach
</div>
<h2 class="h5 mb-3">Attendance awaiting verification</h2>
<div class="row g-3">
    @foreach (['shs' => 'Senior High School', 'driving' => 'Driving School'] as $key => $department)
        <div class="col-md-6">
            <section class="panel panel-pad">
                <h3 class="h5">{{ $department }}</h3>
                <p>{{ number_format($pending[$key]) }} {{ Str::plural('record', $pending[$key]) }} awaiting verification</p>
                <a class="btn btn-ink" href="{{ route('attendance.index', ['department' => $key, 'verification' => 'pending']) }}">Review {{ $department }} attendance</a>
            </section>
        </div>
    @endforeach
</div>
@endsection
