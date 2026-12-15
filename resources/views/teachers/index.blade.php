@extends('layouts.app')
@section('title', 'Teachers')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/teachers.css') }}">
@endpush
@section('content')
@php
    $viewer = auth()->user();
    $canAdd = $viewer->role === 'admin' && $viewer->permits('users.create') && $viewer->permits('users.store');
    $canEdit = $viewer->role === 'admin' && $viewer->permits('users.edit') && $viewer->permits('users.update');
@endphp
<div class="teacher-directory">
    <header class="page-head flex-wrap">
        <div>
            <h1>Teachers</h1>
            <p class="sub mb-0">Senior High School · {{ $teachers->total() }} {{ Str::plural('teacher', $teachers->total()) }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if ($viewer->permits('class-schedules.index'))
                <a class="btn btn-outline-primary" href="{{ route('class-schedules.index', ['academic_term_id' => $term?->id]) }}">
                    <i class="bi bi-calendar-week me-1" aria-hidden="true"></i> Class schedules
                </a>
            @endif
            @if ($canAdd)
                <a class="btn btn-accent" href="{{ route('users.create', ['from' => 'teachers']) }}">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Add teacher
                </a>
            @endif
        </div>
    </header>
    <form class="panel panel-pad teacher-filters mb-3" role="search" method="get" action="{{ route('teachers.index') }}">
        <div>
            <label class="form-label" for="teacher-name">Name or email</label>
            <input class="form-control" type="search" id="teacher-name" name="q" placeholder="Search teachers" maxlength="150" value="{{ $search }}">
        </div>
        <div>
            <label class="form-label" for="teacher-status">Account status</label>
            <select class="form-select" id="teacher-status" name="status">
                <option value="">All accounts</option>
                @foreach (['active', 'inactive'] as $option)
                    <option value="{{ $option }}" @selected($status === $option)>{{ ucfirst($option) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label" for="teacher-term">Schedule term</label>
            <select class="form-select" id="teacher-term" name="academic_term_id">
                @forelse ($terms as $option)
                    <option value="{{ $option->id }}" @selected($option->is($term))>{{ $option->label }}</option>
                @empty
                    <option value="">Recurring classes</option>
                @endforelse
            </select>
        </div>
        <div class="d-flex align-items-center gap-3">
            <button class="btn btn-accent flex-grow-1"><i class="bi bi-search me-1" aria-hidden="true"></i> Search</button>
            @if ($search !== '' || $status || request()->filled('academic_term_id'))
                <a href="{{ route('teachers.index') }}">Reset</a>
            @endif
        </div>
    </form>
    @forelse ($teachers as $teacher)
        @php
            $classes = $teacher->schedules->sortBy(fn ($slot) => array_search($slot->day, \App\Support\Options::DAYS, true));
            $subjects = $classes->pluck('subject.name')->unique();
            $sections = $classes->pluck('section.label')->unique();
        @endphp
        <article class="panel mb-3">
            <header class="panel-head flex-wrap">
                <div class="teacher-identity">
                    <span class="teacher-initial" aria-hidden="true">{{ Str::upper(Str::substr($teacher->name, 0, 1)) }}</span>
                    <div>
                        <h2>{{ $teacher->name }}</h2>
                        <div class="small text-secondary">{{ $teacher->email }}</div>
                    </div>
                </div>
                <div class="d-flex gap-3 align-items-center">
                    <span @class(['badge rounded-pill', 'text-success bg-success-subtle' => $teacher->is_active, 'text-secondary bg-secondary-subtle' => !$teacher->is_active])>
                        {{ $teacher->is_active ? 'Active' : 'Inactive' }}
                    </span>
                    @if ($canEdit)
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('users.edit', [$teacher->user_id, 'from' => 'teachers']) }}"
                           aria-label="Edit {{ $teacher->name }}"><i class="bi bi-pencil me-1" aria-hidden="true"></i> Edit</a>
                    @endif
                </div>
            </header>
            <dl class="teacher-load panel-pad mb-0">
                <div>
                    <dt><i class="bi bi-book" aria-hidden="true"></i> Subjects</dt>
                    <dd>{{ $subjects->implode(' · ') ?: 'No subjects assigned' }}</dd>
                </div>
                <div>
                    <dt><i class="bi bi-people" aria-hidden="true"></i> Sections taught</dt>
                    <dd>{{ $sections->implode(' · ') ?: 'No sections assigned' }}</dd>
                </div>
                <div>
                    <dt><i class="bi bi-person-badge" aria-hidden="true"></i> Advisory sections</dt>
                    <dd>{{ $teacher->advisedSections->pluck('label')->implode(' · ') ?: 'No advisory section' }}</dd>
                </div>
            </dl>
            @if ($classes->isNotEmpty())
                <details @if ($teachers->count() === 1) open @endif>
                    <summary>
                        <i class="bi bi-calendar3" aria-hidden="true"></i> Weekly schedule
                        <span class="badge rounded-pill">{{ $classes->count() }}</span>
                        <i class="bi bi-chevron-down ms-auto" aria-hidden="true"></i>
                    </summary>
                    <div class="table-responsive rounded-0">
                        <table class="table table-hover" aria-label="Weekly schedule for {{ $teacher->name }}">
                            <thead><tr>
                                @foreach (['Day', 'Time', 'Subject', 'Section', 'Room'] as $heading)
                                    <th scope="col">{{ $heading }}</th>
                                @endforeach
                            </tr></thead>
                            <tbody>
                                @foreach ($classes as $slot)
                                    <tr>
                                        <th scope="row">{{ $slot->day }}</th>
                                        <td class="text-nowrap">{{ $slot->time_range }}</td>
                                        <td>{{ $slot->subject->name }}</td>
                                        <td>{{ $slot->section->label }}</td>
                                        <td>{{ $slot->room ?: 'Unassigned' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            @else
                <p class="teacher-empty mb-0"><i class="bi bi-calendar3 me-1" aria-hidden="true"></i> No classes scheduled for this term.</p>
            @endif
        </article>
    @empty
        <p class="panel panel-pad text-center text-secondary" role="status">{{ $search !== '' || $status ? 'No teachers match your filters.' : 'No teachers have been added yet.' }}</p>
    @endforelse
    {{ $teachers->links() }}
</div>
@endsection
