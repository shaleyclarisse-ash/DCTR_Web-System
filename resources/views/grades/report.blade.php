@extends('layouts.app')
@section('title', 'Approved academic grades')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/grade-report.css') }}">
@endpush
@section('content')
<header class="page-head">
    <div>
        <h1>Approved academic grades</h1>
        <div class="sub">Senior High School &middot; Term and final grades by subject</div>
    </div>
</header>

@forelse ($enrollments as $enrollment)
    <section class="panel grade-report" aria-labelledby="enrollment-{{ $enrollment->id }}">
        <header class="grade-report-head">
            <div>
                <h2 id="enrollment-{{ $enrollment->id }}">{{ $enrollment->student->full_name }}</h2>
                <div>{{ $enrollment->section->label }} &middot; SY {{ $enrollment->academicTerm->label }}</div>
            </div>
            <span>Enrollment #{{ $enrollment->id }}</span>
        </header>
        <div class="table-responsive mobile-card-table">
            <table class="table table-hover" aria-labelledby="enrollment-{{ $enrollment->id }}">
                <thead>
                    <tr>
                        <th scope="col">Subject</th>
                        @foreach ([1, 2, 3] as $term)
                            <th scope="col">Term {{ $term }}</th>
                        @endforeach
                        <th scope="col">Final grade</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($subjects[$enrollment->id] as $key => $grades)
                        <tr>
                            <td data-label="Subject"><strong>{{ $grades->first()->name }}</strong></td>
                            @foreach ([1, 2, 3] as $term)
                                <td data-label="Term {{ $term }}">
                                    @if ($revision = $grades->firstWhere('grading_period', $term))
                                        {{ $revision->grade }}
                                    @else
                                        <span class="grade-pending">Pending</span>
                                    @endif
                                </td>
                            @endforeach
                            <td data-label="Final grade">
                                @if (isset($finals[$key]))
                                    @php($passed = $finals[$key] >= $grades->first()->passing_grade)
                                    <span class="grade-result">
                                        <strong>{{ $finals[$key] }}</strong>
                                        <span class="{{ $passed ? 'grade-pass' : 'grade-below' }}">{{ $passed ? 'Passed' : 'Below passing' }}</span>
                                    </span>
                                @else
                                    <span class="grade-pending">Pending approval</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@empty
    <section class="panel grade-empty" aria-labelledby="no-grades">
        <svg width="144" height="108" viewBox="0 0 144 108" fill="none" aria-hidden="true">
            <ellipse cx="72" cy="55" rx="61" ry="44" fill="#f1f3ff"/>
            <g stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                <rect x="34" y="21" width="57" height="73" rx="7" fill="#cdd3ff" transform="rotate(-10 34 21)"/>
                <rect x="45" y="13" width="58" height="77" rx="7" fill="white"/>
                <path d="M57 28h21" stroke-width="4"/>
                <path d="M57 40h34M57 51h34M57 62h18M57 73h12" stroke="#a5afe5"/>
                <path d="m90 81-4 19 10-5 8 5-2-19" fill="white"/>
                <circle cx="96" cy="73" r="16" fill="var(--dctr-gold)"/>
                <path d="m89 73 5 5 9-10" stroke-width="3"/>
                <path d="M121 29v10m-5-5h10M17 58v6m-3-3h6" stroke="#dfa22e"/>
            </g>
        </svg>
        <h2 id="no-grades">No grades released yet</h2>
        <p>Grades will appear here once the school head approves a class record.</p>
    </section>
@endforelse
@endsection
