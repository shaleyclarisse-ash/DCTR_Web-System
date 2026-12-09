<section class="student-record" aria-labelledby="student-schedule-title">
    <header class="student-record-heading">
        <h1 id="student-schedule-title">Class Schedule</h1>
    </header>
    @include('portal.student-records.term-filter')

    @if ($enrollment)
        <div class="panel timetable-panel">
            @include('schedules.shs-heading', ['section' => $enrollment->section, 'term' => $enrollment->semester, 'schoolYear' => $enrollment->school_year])
            @include('schedules.shs-grid', ['showRooms' => false, 'emptyMessage' => 'No schedule available yet.'])
        </div>
    @else
        <div class="panel empty">No schedule available yet.</div>
    @endif
</section>
