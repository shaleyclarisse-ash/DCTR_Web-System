@extends('layouts.app')
@section('title', $title)
@section('content')
<div class="page-head">
    <div><h1>{{ $title }}</h1><div class="sub">DCTR College &amp; Driving School, Inc. &middot; generated {{ now('Asia/Manila')->format('M d, Y h:i A') }}</div></div>
    <div class="d-flex gap-2 no-print">
        <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">Back</a>
        @unless(isset($dateError))
        <a class="btn btn-ink" href="{{ request()->fullUrlWithQuery(['export' => 'print']) }}" target="_blank" rel="noopener"><i class="bi bi-printer" aria-hidden="true"></i> Print report</a>
        <a class="btn btn-accent" href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}"><i class="bi bi-filetype-csv"></i> Export CSV</a>
        @endunless
    </div>
</div>

@if ($filters)
@if (isset($dateError))
    <div class="alert alert-danger" role="alert">{{ $dateError }}</div>
@endif
<form method="GET" class="row g-2 mb-3 no-print" style="max-width:720px">
    @foreach ($filters as $f)
        <div class="col-sm">
            <label class="form-label" for="report-{{ $f['name'] }}">{{ $f['label'] }}</label>
            @if ($f['type'] === 'select')
                <select id="report-{{ $f['name'] }}" name="{{ $f['name'] }}" class="form-select">
                    <option value="">All</option>
                    @foreach ($f['options'] as $k => $v)<option value="{{ $k }}" @selected((string) $f['value'] === (string) $k)>{{ $v }}</option>@endforeach
                </select>
            @else
                <input id="report-{{ $f['name'] }}" type="{{ $f['type'] }}" name="{{ $f['name'] }}" value="{{ $f['value'] }}" class="form-control">
            @endif
        </div>
    @endforeach
    <div class="col-sm-auto d-flex align-items-end"><button class="btn btn-ink">Apply</button></div>
</form>
@endif

@unless(isset($dateError))
<div class="panel table-responsive">
    @include('reports.table')
</div>
<div class="text-secondary small mt-2">{{ count($rows) }} row(s)</div>
@endunless
@endsection
