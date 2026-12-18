@extends('layouts.app')
@section('title', 'Reports')
@section('content')
<div class="page-head"><div><h1>Reports</h1></div></div>
<div class="row g-3">
    @if ($missing)
        <div class="col-12"><section class="panel panel-pad"><h2>Enrollment export checks</h2>
            @foreach ($missing as $type=>$count)
                <p>{{ $count }} enrolled {{ $type === 'student' ? 'students missing an LRN' : 'trainees missing an LTO Client ID' }}.
                    @if ($count)<a href="{{ route('registrar.learners',['type'=>$type,'missing'=>1,'enrolled'=>1]) }}">Review records</a>@endif
                </p>
            @endforeach
        </section></div>
    @endif
    @if (auth()->user()->permits('attendance.index'))
        <div class="col-md-6 col-xl-4">
            <section class="panel panel-pad action-panel">
                <h2 class="mb-1">Attendance report</h2>
                @if (auth()->user()->hasRole('admin', 'registrar', 'shs_staff'))
                    <a href="{{ route('attendance.index', ['department' => 'shs']) }}">SHS Attendance</a>
                @endif
                @if (auth()->user()->hasRole('admin', 'registrar', 'driving_staff'))
                    <a href="{{ route('attendance.index', ['department' => 'driving']) }}">Trainee Attendance</a>
                @endif
                @if (auth()->user()->hasRole('admin', 'registrar'))
                    <a href="{{ route('attendance.index', ['department' => 'shs']) }}#monthly-sf2" class="btn btn-outline-secondary btn-sm">Monthly attendance (SF2)</a>
                @endif
            </section>
        </div>
    @endif
    @foreach ($reports as $key => [$title, $desc])
        <div class="col-md-6 col-xl-4">
            <section class="panel panel-pad action-panel">
                <h2 class="mb-1"><a href="{{ route('reports.show', $key) }}">{{ $title }}</a></h2>
                <p class="text-secondary">{{ $desc }}</p>
                @if ($key === 'sf1')
                    <a href="{{ route('reports.show', $key) }}" class="btn btn-outline-secondary btn-sm">Select school year and section</a>
                @else
                    <a href="{{ route('reports.show', [$key, 'export' => 'print']) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm" aria-label="Print {{ $title }}"><i class="bi bi-printer" aria-hidden="true"></i> Print report</a>
                @endif
            </section>
        </div>
    @endforeach
</div>
@endsection
