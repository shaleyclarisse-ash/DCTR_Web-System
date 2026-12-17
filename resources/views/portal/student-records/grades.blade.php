<section class="student-record" aria-labelledby="student-grades-title">
    <header class="student-record-heading">
        <h1 id="student-grades-title">Student Grade Report</h1>
    </header>
    @include('portal.student-records.term-filter')

    <div class="panel">
        <dl class="student-report-details">
            <div><dt>Student</dt><dd>{{ $student->full_name }}</dd></div>
            @if ($student->lrn)
                <div><dt>Learner Reference Number</dt><dd>{{ $student->lrn }}</dd></div>
            @endif
            @if ($enrollment)
                <div><dt>Grade and section</dt><dd>{{ $enrollment->section->label }}</dd></div>
                <div><dt>Enrollment period</dt><dd>{{ $enrollment->academicTerm->label }}</dd></div>
            @endif
        </dl>
        <div class="table-responsive student-report-table" tabindex="0" role="region" aria-label="Subject grades">
            <table class="table student-record-table">
                <thead>
                    <tr>
                        <th scope="col">Subject code</th>
                        <th scope="col">Subject</th>
                        @foreach (\App\Models\Grade::TERM_PERIODS as $number => $period)
                            <th scope="col" class="text-end">Term {{ $number }}</th>
                        @endforeach
                        <th scope="col" class="text-end">Average to date</th>
                        <th scope="col">Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($grades as $subjectGrades)
                        @php
                            $byTerm = $subjectGrades->keyBy('period');
                            $subject = $subjectGrades->first()->subject;
                            $average = $subjectGrades->avg('grade');
                        @endphp
                        <tr>
                            <td>{{ $subject->code }}</td>
                            <th scope="row">{{ $subject->name }}</th>
                            @foreach (\App\Models\Grade::TERM_PERIODS as $period)
                                <td class="text-end">{{ $byTerm->get($period)?->grade ?? '—' }}</td>
                            @endforeach
                            <td class="text-end fw-semibold">{{ number_format($average, 2) }}</td>
                            <td>{{ \App\Models\Grade::remarks($byTerm->count(), $average) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty">No term grades recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @include('grades.archive')
</section>
