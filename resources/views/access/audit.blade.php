@extends('layouts.app')
@section('title', 'Audit log')
@section('content')
@php($filters = request()->only('user_id', 'module', 'action', 'from', 'to'))
<div class="audit-log">
    <header class="page-head">
        <h1>Audit log</h1>
        @if(auth()->user()->permits('audit.export'))
            <a class="btn btn-outline-primary" href="{{ route('audit.export', $filters) }}">
                <i class="bi bi-download me-1" aria-hidden="true"></i> Export filtered CSV
            </a>
        @endif
    </header>

    <section class="panel panel-pad mb-3" aria-labelledby="audit-filter-heading">
        <h2 id="audit-filter-heading">Filter events</h2>
        <form method="get" action="{{ route('audit.index') }}">
            <div class="audit-fields">
                @foreach(['user_id' => 'User ID', 'module' => 'Module', 'action' => 'Action', 'from' => 'From date', 'to' => 'Through date'] as $field => $label)
                    <div>
                        <label class="form-label" for="audit-{{ $field }}">{{ $label }}</label>
                        <input class="form-control" id="audit-{{ $field }}" name="{{ $field }}"
                               type="{{ in_array($field, ['from', 'to']) ? 'date' : ($field === 'user_id' ? 'number' : 'text') }}"
                               value="{{ $filters[$field] ?? '' }}"
                               @if($field === 'module') maxlength="40" @elseif($field === 'action') maxlength="80" @endif>
                    </div>
                @endforeach
            </div>
            <div class="d-flex align-items-center gap-3 mt-3">
                <button class="btn btn-accent">Apply filters</button>
                @if(array_filter($filters, fn ($value) => filled($value)))
                    <a href="{{ route('audit.index') }}">Clear filters</a>
                @endif
            </div>
        </form>
    </section>

    <section class="panel" aria-labelledby="audit-results-heading">
        <div class="panel-head flex-wrap">
            <h2 id="audit-results-heading">Recorded events</h2>
            <span class="small text-secondary">
                @if($rows->count()){{ $rows->firstItem() }}–{{ $rows->lastItem() }} of {{ number_format($rows->total()) }}
                @else{{ number_format($rows->total()) }} matching events @endif
            </span>
        </div>
        @if($rows->count())
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <caption class="visually-hidden">Audit events, newest first</caption>
                    <thead><tr><th scope="col">Timestamp (UTC)</th><th scope="col">User ID</th><th scope="col">Action / module</th><th scope="col">Record</th><th scope="col">Changes</th></tr></thead>
                    <tbody>
                    @foreach($rows as $row)
                        <tr>
                            <td>{{ $row->created_at }}</td>
                            <td>{{ $row->user_id ?? 'System' }}</td>
                            <td><strong>{{ $row->action }}</strong><small class="d-block text-secondary">{{ $row->module }}</small></td>
                            <td>{{ $row->record_type }} {{ $row->record_id }}</td>
                            <td>
                                @if(filled($row->changes))
                                    <details>
                                        <summary>View changes<span class="visually-hidden"> for event {{ $row->id }}</span></summary>
                                        <pre>{{ $row->changes }}</pre>
                                    </details>
                                @else
                                    <span class="text-secondary">None recorded</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="panel-pad mb-0">No events on this page. <a href="{{ route('audit.index') }}">View all events</a></p>
        @endif
        @if($rows->hasPages())
            <div class="panel-pad border-top">{{ $rows->links() }}</div>
        @endif
    </section>
</div>
@endsection
