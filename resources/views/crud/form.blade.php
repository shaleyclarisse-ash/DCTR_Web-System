@extends('layouts.app')
@section('title', ($record->exists ? 'Edit ' : 'Add ').strtolower($cfg['singular']))
@section('content')
@php
    $registrar = auth()->user()->hasRole('registrar') && in_array($cfg['route'], ['students', 'enrollments', 'course-enrollments'], true);
    $department = $cfg['route'] === 'course-enrollments' ? 'trainee' : 'student';
    $backUrl = $registrar ? route('registrar.learners', ['type' => $department]) : route($cfg['route'].'.index');
    $teacherAccount = $cfg['route'] === 'users' && $cfg['title'] === 'Teachers';
    $params = $teacherAccount ? ['from' => 'teachers'] : [];
    if ($teacherAccount) {
        $backUrl = route('teachers.index');
    }
    $newApplicant = $registrar && $department === 'trainee' && request()->boolean('new_applicant');
    $studentForm = $cfg['route'] === 'students';
    $addressFields = [];
@endphp
@if ($studentForm)
    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/autocomplete.css') }}">
        <link rel="stylesheet" href="{{ asset('css/student-form.css') }}?v=3">
    @endpush
@endif
<div class="page-head">
    <h1>{{ $record->exists ? 'Edit' : 'Add' }} {{ strtolower($cfg['singular']) }}</h1>
    <a href="{{ $backUrl }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Back</a>
</div>
@if ($registrar && $department === 'trainee')
    <p>{{ $newApplicant ? 'Register a new applicant and enroll them in a course.' : 'Select a registered trainee and a course.' }}
        <a href="{{ route('course-enrollments.create', $newApplicant ? [] : ['new_applicant' => 1]) }}">{{ $newApplicant ? 'Choose an existing trainee' : 'Register a new trainee' }}</a>
    </p>
@elseif ($registrar && $cfg['route'] === 'students')
    <p>Save the student profile first, then select a section and academic term.</p>
@elseif ($registrar)
    <p>Choose an existing student or <a href="{{ route('students.create') }}">register a new student</a>.</p>
@elseif ($cfg['route'] === 'course-enrollments')
<p>After registering a TDC enrollment, assign it to a lecture group in <a href="{{ route('driving-records.index') }}">TDC batches</a>.</p>
@endif

<form method="POST" @class(['panel panel-pad crud-form', 'student-form' => $studentForm])
      action="{{ $record->exists ? route($cfg['route'].'.update', [$record->id] + $params) : route($cfg['route'].'.store', $params) }}">
    @csrf
    @if ($studentForm)
        <div class="student-intro">
            <span><span class="text-danger" aria-hidden="true">*</span> Required fields</span>
            @unless ($record->exists)
                <span>Already a driving school trainee? Ask an administrator to link the existing profile.</span>
            @endunless
        </div>
    @endif
    @if ($teacherAccount)
        <div class="d-flex gap-3 align-items-center pb-3 mb-3 border-bottom">
            <i class="bi bi-person-video3 fs-3 text-primary" aria-hidden="true"></i>
            <div>
                <h2 class="mb-1">Teacher account</h2>
                <p class="small text-secondary mb-0">{{ $record->exists
                    ? 'Changes apply to this login across all assigned workspaces. Existing classes and roles are preserved.'
                    : 'Saving creates a Teacher login. Active teachers can be assigned to sections and class schedules.' }}</p>
            </div>
        </div>
    @endif
    @if ($cfg['route'] === 'users' && ! $record->exists)
        <p class="note"><strong>Temporary password</strong> &middot; Saving an active account generates a password you can copy and share privately. It expires after 24 hours or the first sign-in.</p>
    @endif
    @if ($newApplicant)<input type="hidden" name="new_applicant" value="1">@endif
    @if ($record->exists) @method('PUT') @endif

    @if (! $record->exists && in_array($cfg['route'], ['students', 'trainees', 'course-enrollments'], true))
        @unless ($studentForm)
            <p>If the learner already has a profile in the other department, an administrator can verify their identity and add this department to their existing record.</p>
        @endunless
        @if ($errors->has('distinct_person') || old('distinct_person'))
            @error('distinct_person')<p class="text-danger" role="alert">{{ $message }}</p>@enderror
            <p><a href="{{ $registrar ? route('registrar.learners', ['type' => $department, 'q' => old('last_name')]) : route(($cfg['route'] === 'students' ? 'students' : 'trainees').'.index', ['q' => old('last_name')]) }}" target="_blank" rel="noopener">Review department records</a>
                @if (auth()->user()->hasRole('admin'))
                    · <a href="{{ route(($cfg['route'] === 'students' ? 'trainees' : 'students').'.index', ['q' => old('last_name')]) }}" target="_blank" rel="noopener">Review the other department</a>
                @endif
            </p>
            <label class="mb-3"><input type="checkbox" name="distinct_person" value="1" @checked(old('distinct_person'))> I verified that this is a different person.</label>
        @endif
    @endif

    @if ($record->exists && in_array($cfg['route'], ['sections','class-schedules']))
        @if (!$record->room_id && $record->getRawOriginal('room'))
            <p>Classroom awaiting verification: {{ $record->getRawOriginal('room') }}</p>
        @endif
        @if ($cfg['route'] === 'sections' && !$record->adviser_id && $record->getRawOriginal('adviser'))
            <p>Adviser awaiting verification: {{ $record->getRawOriginal('adviser') }}</p>
        @endif
    @endif
    @if ($cfg['route'] === 'instructors' && $record->exists && $record->getRawOriginal('name'))
        <p>Original instructor name: {{ $record->getRawOriginal('name') }}</p>
    @endif
    <div class="row g-3">
    @foreach ($fields as $f)
        @continue($teacherAccount && $f['name'] === 'role')
        @if (in_array($f['name'], ['current_address_section', 'address_section'], true))
            @php
                $parts = \App\Models\Person::ADDRESS_PARTS;
                $addressFields = collect($fields)->keyBy('name')->only([
                    ...$parts, ...array_map(fn ($part) => 'permanent_'.$part, $parts),
                    'permanent_address_same_as_current',
                ]);
            @endphp
            @if ($addressFields->isNotEmpty())
                @include('crud.address', ['heading' => $f['label']])
                @unless ($studentForm)
                    <div class="col-12">
                        <h2 class="form-section">{{ $cfg['route'] === 'course-enrollments' ? 'Additional registration details' : 'Contact information' }}</h2>
                    </div>
                @endunless
            @endif
            @continue
        @endif
        @continue(isset($addressFields[$f['name']]))
        @php
            $name = $f['name'];
            $type = $f['type'] ?? 'text';
            $required = $studentForm && in_array('required', is_array($f['rules'] ?? null) ? $f['rules'] : explode('|', $f['rules'] ?? ''), true);
            $val  = old($name, $record->{$name} ?? ($defaults[$name] ?? $f['default'] ?? null));
            if ($val instanceof \DateTimeInterface) { $val = $val->format('Y-m-d'); }
            if ($type === 'time' && $val) { $val = substr($val, 0, 5); }
            if ($type === 'password') { $val = ''; }
        @endphp
        @if ($type === 'section')
            <div class="col-12">
                <h2 class="form-section">
                    @isset($f['icon'])<i class="bi {{ $f['icon'] }}" aria-hidden="true"></i>@endisset
                    {{ $f['label'] }}
                </h2>
            </div>
        @else
        <div class="col-md-{{ $f['col'] ?? 6 }}">
            @if ($type === 'age')
                <label class="form-label" for="{{ $name }}">{{ $f['label'] }}</label>
                <output id="{{ $name }}" class="form-control bg-light" data-age-for="{{ $f['birthdate'] }}">Enter birthdate</output>
            @elseif ($type === 'checkboxes')
                <label class="form-label d-block">{{ $f['label'] }}</label>
                <div class="row g-2">
                    @foreach ($f['options'] as $key => $label)
                        <div class="col-sm-6">
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="{{ $name }}[]" value="{{ $key }}"
                                    @checked(in_array((string) $key, array_map('strval', is_array($val) ? $val : []), true))>
                                <span class="form-check-label">{{ $label }}</span>
                            </label>
                        </div>
                    @endforeach
                </div>
            @elseif ($type === 'checkbox')
                <input type="hidden" name="{{ $name }}" value="0">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="{{ $name }}" name="{{ $name }}" value="1" @checked((bool) $val)>
                    <label class="form-check-label" for="{{ $name }}">{{ $f['label'] }}</label>
                </div>
            @else
                <label class="form-label" for="{{ $name }}">{{ $f['label'] }}@if ($required) <span class="text-danger" aria-hidden="true">*</span>@endif</label>
                @if ($type === 'select')
                    <select id="{{ $name }}" name="{{ $name }}" class="form-select @error($name) is-invalid @enderror" @required($required) @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
                        <option value="">{{ $f['blank'] ?? ($studentForm ? 'Select '.strtolower($f['label']) : '-- Select --') }}</option>
                        @foreach ($f['options'] as $k => $label)
                            <option value="{{ $k }}" @selected((string) $val === (string) $k)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @if ($cfg['route'] === 'sections' && $name === 'adviser_id')
                        <div class="form-text">A teacher can advise one section. Teachers assigned to other sections are hidden.</div>
                    @endif
                @elseif ($type === 'textarea')
                    <textarea id="{{ $name }}" name="{{ $name }}" rows="3" class="form-control @error($name) is-invalid @enderror" @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>{{ $val }}</textarea>
                @elseif ($type === 'password')
                    <x-password-input :id="$name" :name="$name" description="new password" autocomplete="new-password"
                        :class="$errors->has($name) ? 'form-control is-invalid' : 'form-control'"
                        :aria-invalid="$errors->has($name) ? 'true' : null"
                        :aria-describedby="$errors->has($name) ? $name.'-error' : null" />
                @else
                    <input id="{{ $name }}" type="{{ $type }}" name="{{ $name }}" value="{{ $val }}"
                           @required($required)
                           @if ($studentForm && $name === 'lrn') inputmode="numeric" maxlength="12" @endif
                           @if (isset($f['step'])) step="{{ $f['step'] }}" @endif
                           @if ($type === 'number') min="{{ $f['min'] ?? 0 }}" @endif
                           class="form-control @error($name) is-invalid @enderror" autocomplete="off" @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
                @endif
            @endif
            @error($name)<div id="{{ $name }}-error" class="text-danger small mt-1" role="alert">{{ $message }}</div>@enderror
        </div>
        @endif
    @endforeach
    </div>

    @if (in_array($cfg['route'], ['class-schedules', 'training-sessions'], true))
        @include('schedules.availability', ['driving' => $cfg['route'] === 'training-sessions'])
    @endif

    <div @class(['mt-4 d-flex gap-2', 'student-actions' => $studentForm])>
        <button type="submit" class="btn btn-accent px-4">{{ $registrar ? ($studentForm ? 'Save and continue' : 'Enroll') : ($studentForm ? 'Save student' : 'Save') }}</button>
        <a href="{{ $backUrl }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>
@push('scripts')
<script>
document.querySelectorAll('[data-age-for]').forEach((ageOutput) => {
    const birthdate = document.getElementById(ageOutput.dataset.ageFor);
    const updateAge = () => {
        if (!birthdate?.value) {
            ageOutput.textContent = 'Enter birthdate';
            return;
        }

        const date = new Date(`${birthdate.value}T00:00:00`);
        const today = new Date();
        let years = today.getFullYear() - date.getFullYear();
        if (today.getMonth() < date.getMonth() || (today.getMonth() === date.getMonth() && today.getDate() < date.getDate())) years--;
        ageOutput.textContent = years >= 0 ? `${years} years` : 'Check birthdate';
    };

    birthdate?.addEventListener('input', updateAge);
    birthdate?.addEventListener('change', updateAge);
    updateAge();
});
</script>
@endpush
@endsection
