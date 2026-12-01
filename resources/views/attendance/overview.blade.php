@extends('layouts.app')
@section('title', 'Attendance Overview')
@section('content')
<div class="page-head">
    <div>
        <h1>Attendance Overview</h1>
        <div class="sub">{{ $departments[$department] }}</div>
    </div>
    @if (count($departments) > 1)
        <nav class="btn-group" aria-label="Attendance department">
            @foreach ($departments as $key => $label)
                <a href="{{ route('attendance.index', ['department' => $key, 'date' => $filters['date'] ?? null]) }}"
                   class="btn btn-{{ $key === $department ? 'ink' : 'outline-primary' }}"
                   @if ($key === $department) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
    @endif
</div>
@if ($errors->any())
    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
@endif
<form method="GET" action="{{ route('attendance.index') }}" class="panel panel-pad mb-3">
    <input type="hidden" name="department" value="{{ $department }}">
    <div class="row g-3">
        <div class="col-sm-6 col-xl-3">
            <label class="form-label" for="attendance-search">{{ $department === 'shs' ? 'Student name' : 'Trainee name' }}</label>
            <input id="attendance-search" type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control">
        </div>
        <div class="col-sm-6 col-xl-3">
            <label class="form-label" for="overview-date">Attendance date</label>
            <input id="overview-date" type="date" name="date" value="{{ $filters['date'] ?? '' }}" class="form-control">
        </div>
        @foreach ($choices as $key => [$label, $options])
            <div class="col-sm-6 col-xl-3">
                <label class="form-label" for="filter-{{ $key }}">{{ $label }}</label>
                <select id="filter-{{ $key }}" name="{{ $key }}" class="form-select">
                    <option value="">All</option>
                    @foreach ($options as $id => $name)
                        <option value="{{ $id }}" @selected((string) ($filters[$key] ?? '') === (string) $id)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
        @endforeach
        <div class="col-sm-6 col-xl-3">
            <label class="form-label" for="verification">Verification</label>
            <select class="form-select" id="verification" name="verification">
                <option value="">All records</option>
                <option value="pending" @selected(($filters['verification'] ?? '') === 'pending')>Awaiting verification</option>
                <option value="verified" @selected(($filters['verification'] ?? '') === 'verified')>Verified</option>
            </select>
        </div>
        <div class="col-sm-6 col-xl-3">
            <label class="form-label" for="overview-status">Attendance status</label>
            <select id="overview-status" name="status" class="form-select">
                <option value="">All</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? null) === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2 mt-3">
        <button class="btn btn-ink" type="submit">Apply filters</button>
        <a class="btn btn-outline-secondary" href="{{ route('attendance.index', ['department' => $department]) }}">Clear filters</a>
        @if (auth()->user()->hasRole('admin','registrar'))
            <button class="btn btn-outline-primary" type="submit" name="export" value="csv"><i class="bi bi-download me-1" aria-hidden="true"></i> Export CSV</button>
            <button class="btn btn-outline-secondary no-print" type="button" onclick="window.print()"><i class="bi bi-printer me-1" aria-hidden="true"></i> Print page</button>
        @endif
    </div>
</form>
<p class="small text-secondary" role="status">{{ $rows->total() }} {{ Str::plural('record', $rows->total()) }}</p>
<div class="panel table-responsive mobile-card-table">
    <table class="table table-hover">
        <thead><tr>@foreach ($headers as $label)<th scope="col">{{ $label }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($columns($row) as $index => $value)
                        <td data-label="{{ $headers[$index] }}">
                            {{ $value }}
                            @if ($loop->last && ! $row->attendance_verified_at && auth()->user()->hasRole('registrar'))
                                <form method="POST" action="{{ route('attendance.verify', [$department, $row->id]) }}" class="mt-1">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-primary">Verify</button>
                                </form>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td class="empty" colspan="{{ count($headers) }}">No attendance records match these filters.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3 no-print">{{ $rows->links() }}</div>
@endsection
