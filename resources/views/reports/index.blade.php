@extends('layouts.app')
@section('title', 'Reports')
@section('content')
<div class="page-head"><div><h1>Reports</h1><div class="sub">View, print or export to CSV (opens in Excel).</div></div></div>
<div class="row g-3">
    @if ($missing)
        <div class="col-12"><section class="panel panel-pad"><h2>Enrollment export checks</h2>
            @foreach ($missing as $type=>$count)
                <p>{{ $count }} enrolled {{ $type === 'student' ? 'students missing an LRN' : 'trainees missing an LTO Client ID' }}.
                    @if ($count)<a href="{{ route('registrar.learners',['type'=>$type,'missing'=>1,'enrolled'=>1]) }}">Review records</a>@endif
                </p>
            @endforeach
            <a href="{{ route('attendance.index') }}">Open attendance reports and CSV exports</a>
        </section></div>
    @endif
    @foreach ($reports as $key => [$title, $desc])
        <div class="col-md-6 col-xl-4">
            <a href="{{ route('reports.show', $key) }}" class="panel panel-pad d-block text-decoration-none text-reset h-100">
                <h2 class="mb-1">{{ $title }}</h2>
                <div class="text-secondary">{{ $desc }}</div>
            </a>
        </div>
    @endforeach
</div>
@endsection
