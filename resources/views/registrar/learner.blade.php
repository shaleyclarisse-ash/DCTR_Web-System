@extends('layouts.app')
@section('title', $owner->full_name)
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/learner-records.css') }}">
@endpush
@section('content')
<div class="lr">
    <a class="lr-back" href="{{ route('registrar.learners', ['type' => $type] + request()->only(['q', 'missing', 'enrolled', $type.'_page'])) }}">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Learner records
    </a>
    <header class="page-head">
        <div>
            <h1>{{ $owner->full_name }}</h1>
            <div class="sub">{{ $student ? 'Senior High School' : 'Driving School' }}</div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
        @php($enrollment = $student ? 'enrollments' : 'course-enrollments')
        @if ($owner->status === 'active' && auth()->user()->permits($enrollment.'.create') && auth()->user()->permits($enrollment.'.store'))
            <a class="btn btn-ink" href="{{ route($enrollment.'.create', [$type.'_id' => $owner->id]) }}">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> {{ $student ? 'Enroll student' : 'Enroll trainee' }}
            </a>
        @endif
        @if ($linked)
            <a class="btn btn-outline-primary" href="{{ route('registrar.learner', [$otherType, $linked]) }}">
                <i class="bi bi-link-45deg" aria-hidden="true"></i> Open confirmed {{ $otherType }} profile
            </a>
        @endif
        </div>
    </header>
    @include('registrar.errors')
    <dl class="panel panel-pad lr-profile">
        <div>
            <dt>{{ $student ? 'LRN' : 'LTO Client ID' }}</dt>
            <dd>{{ ($student ? $owner->lrn : $owner->lto_client_id) ?: 'Missing' }}</dd>
        </div>
        <div><dt>Birthdate</dt><dd>{{ $owner->birthdate?->format('M j, Y') ?? 'Unrecorded' }}</dd></div>
        <div><dt>Contact number</dt><dd>{{ $owner->contact_no ?: 'Unrecorded' }}</dd></div>
        <div><dt>Email</dt><dd>{{ $owner->email ?: 'Unrecorded' }}</dd></div>
    </dl>

    <div class="lr-details">
        <div>
            <section class="panel panel-pad mb-3">
                <h2><i class="bi bi-clock-history" aria-hidden="true"></i> Enrollment history</h2>
                @forelse ($history as $row)
                    <div class="lr-entry">
                        <div class="d-flex justify-content-between flex-wrap gap-2">
                            <strong>{{ $student ? $row->section->label : $row->course->name }}</strong>
                            <span class="lr-status">{{ Str::headline($row->status) }}</span>
                        </div>
                        <div class="lr-meta">{{ $student ? $row->school_year.' / '.$row->semester : $row->enrolled_at->format('M j, Y') }}</div>
                        <div class="lr-meta">Review &middot; {{ Str::headline($row->review_status) }}</div>
                        @if ($row->review_note)<p class="mt-1 mb-0">{{ $row->review_note }}</p>@endif
                    </div>
                @empty
                    <p class="lr-meta mb-0">No enrollments.</p>
                @endforelse
            </section>
            <section class="panel panel-pad">
                <h2><i class="bi bi-folder2-open" aria-hidden="true"></i> Document requirements</h2>
                @forelse ($owner->documents as $doc)
                    <div class="lr-entry">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                            @if ($doc->path)
                                <a href="{{ route('documents.download', $doc) }}"><i class="bi bi-download" aria-hidden="true"></i> {{ $doc->title }}</a>
                            @else
                                <strong>{{ $doc->title }}</strong>
                            @endif
                            <span @class(['lr-status', 'lr-warn' => in_array($doc->review_status, ['missing','replacement']), 'lr-good' => $doc->review_status === 'verified'])>
                                {{ $doc->review_status === 'replacement' ? 'Needs replacement' : ucfirst($doc->review_status) }}
                            </span>
                        </div>
                        @if ($doc->review_note)<p class="mt-1 mb-0">{{ $doc->review_note }}</p>@endif
                        @if ($doc->reviewer || $doc->reviewed_at)
                            <div class="lr-meta">
                                {{ $doc->reviewer?->name }}
                                @if ($doc->reviewed_at)
                                    &middot; {{ \Illuminate\Support\Carbon::parse($doc->reviewed_at)->timezone('Asia/Manila')->format('M j, Y g:i A') }}
                                @endif
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="lr-meta">No requirements recorded.</p>
                @endforelse
                <form class="lr-add" method="POST" action="{{ route('registrar.requirement', [$type, $owner]) }}">
                    @csrf
                    <div>
                        <label class="form-label" for="lr-title">Required document</label>
                        <input class="form-control" id="lr-title" name="title" value="{{ old('title') }}" placeholder="e.g. Birth certificate" maxlength="150" required>
                    </div>
                    <button class="btn btn-ink">Add requirement</button>
                </form>
            </section>
        </div>
        <section class="panel panel-pad">
            <h2><i class="bi bi-pencil-square" aria-hidden="true"></i> Request a correction</h2>
            <form method="POST" action="{{ route('registrar.request-correction', [$type, $owner]) }}">
                @csrf
                <label class="form-label" for="lr-field">Field</label>
                <select class="form-select mb-3" id="lr-field" name="field">
                    @foreach ($fields as $field)
                        <option value="{{ $field }}" @selected(old('field') === $field)>{{ match ($field) { 'lrn' => 'LRN', 'lto_client_id' => 'LTO Client ID', default => Str::headline($field) } }}</option>
                    @endforeach
                </select>
                <label class="form-label" for="lr-value">Corrected value</label>
                <input class="form-control mb-3" id="lr-value" name="value" value="{{ old('value') }}" required>
                <label class="form-label" for="lr-reason">Reason</label>
                <textarea class="form-control mb-3" id="lr-reason" name="reason" rows="3" maxlength="500" required>{{ old('reason') }}</textarea>
                <button class="btn btn-ink w-100">Submit correction</button>
            </form>
        </section>
    </div>
</div>
@endsection
