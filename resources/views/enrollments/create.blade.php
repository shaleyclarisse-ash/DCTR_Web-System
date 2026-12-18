@extends('layouts.app')
@section('title', 'Add enrollment')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/autocomplete.css') }}">
    <link rel="stylesheet" href="{{ asset('css/enrollment.css') }}">
@endpush
@push('scripts')
    <script type="module" src="{{ asset('js/enrollment.js') }}"></script>
@endpush
@section('content')
@php
    $user = auth()->user();
    $registrar = $user->hasRole('registrar');
    $back = $registrar ? route('registrar.learners', ['type' => 'student']) : route('enrollments.index');
    $fields = collect($fields)->keyBy('name');
    $placement = [
        'student_id' => ['Choose an active student', 'No active students', 'students.create', 'Register a student', 'Ask the registrar to register the student.'],
        'academic_term_id' => ['Choose an academic term', 'No academic terms', 'academic-terms.create', 'Add academic term', 'Ask an administrator to add an academic term.'],
        'section_id' => ['Choose a section', 'No sections', 'sections.create', 'Add section', 'Ask SHS staff to add a section.'],
    ];
    $missing = $fields->only(array_keys($placement))->contains(fn ($field) => empty($field['options']));
@endphp
<div class="page-head">
    <h1>Add enrollment</h1>
    <a href="{{ $back }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back</a>
</div>
<form method="post" action="{{ route('enrollments.store') }}" class="enrollment-form">
    @csrf
    <section class="panel" aria-labelledby="placement-heading">
        <div class="enrollment-heading">
            <h2 id="placement-heading"><i class="bi bi-mortarboard" aria-hidden="true"></i> Student placement</h2>
            @if ($fields['student_id']['options'] && $user->permits('students.create'))
                <a href="{{ route('students.create') }}"><i class="bi bi-person-plus" aria-hidden="true"></i> Add student</a>
            @endif
        </div>
        @foreach ($placement as $name => [$placeholder, $empty, $route, $action, $help])
            @php
                $field = $fields[$name];
                $selected = old($name, $field['default'] ?? '');
            @endphp
            <div class="enrollment-field">
                <label class="form-label" for="{{ $name }}">{{ $field['label'] }}</label>
                <select name="{{ $name }}" id="{{ $name }}" class="form-select @error($name) is-invalid @enderror"
                        required @disabled(! $field['options'])
                        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
                    <option value="">{{ $field['options'] ? $placeholder : $empty }}</option>
                    @foreach ($field['options'] as $id => $label)
                        <option value="{{ $id }}" @selected((string) $id === (string) $selected)>{{ $label }}</option>
                    @endforeach
                </select>
                @if (! $field['options'])
                    <div class="form-text">
                        @if ($user->permits($route))
                            <a href="{{ route($route) }}"><i class="bi bi-plus-circle" aria-hidden="true"></i> {{ $action }}</a>
                        @else
                            {{ $help }}
                        @endif
                    </div>
                @endif
                @error($name)<div id="{{ $name }}-error" class="text-danger small mt-1" role="alert">{{ $message }}</div>@enderror
            </div>
        @endforeach
    </section>

    <section class="panel" aria-labelledby="details-heading">
        <div class="enrollment-heading">
            <h2 id="details-heading"><i class="bi bi-journal-check" aria-hidden="true"></i> Enrollment details</h2>
        </div>
        <div class="enrollment-field">
            <label for="status" class="form-label">Status</label>
            <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required
                    @error('status') aria-invalid="true" aria-describedby="status-error" @enderror>
                @foreach ($fields['status']['options'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('status', $fields['status']['default']) === $value)>{{ ucfirst($label) }}</option>
                @endforeach
            </select>
            @error('status')<div id="status-error" class="invalid-feedback" role="alert">{{ $message }}</div>@enderror
        </div>
        <div class="enrollment-field">
            <label for="fee" class="form-label">Tuition and fees</label>
            <div class="input-group">
                <span class="input-group-text" id="fee-currency">₱</span>
                <input class="form-control @error('fee') is-invalid @enderror" type="number" id="fee" name="fee" inputmode="decimal"
                       min="0" max="9999999" step="{{ $fields['fee']['step'] }}" value="{{ old('fee', $fields['fee']['default']) }}" required
                       aria-describedby="fee-currency fee-help{{ $errors->has('fee') ? ' fee-error' : '' }}" @error('fee') aria-invalid="true" @enderror>
            </div>
            @error('fee')<div id="fee-error" class="text-danger small mt-1" role="alert">{{ $message }}</div>@enderror
            <div class="form-text" id="fee-help">Saving adds this charge to the student’s account. Enter 0 for no charge.</div>
        </div>
        <div class="enrollment-actions">
            @if ($missing)
                <p class="enrollment-setup"><i class="bi bi-info-circle" aria-hidden="true"></i>
                    An active student, academic term and section must be available before you can save.
                </p>
            @endif
            <button type="submit" class="btn btn-accent" @disabled($missing)>
                <i class="bi bi-check2" aria-hidden="true"></i> {{ $registrar ? 'Enroll student' : 'Save enrollment' }}
            </button>
            <a class="btn btn-outline-secondary" href="{{ $back }}">Cancel</a>
        </div>
    </section>
</form>
@endsection
