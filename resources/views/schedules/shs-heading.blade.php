<header class="timetable-heading">
    <p>{{ \App\Support\Options::semesters()[$term] ?? $term }}</p>
    <h2>Grade {{ $section->grade_level }} Class Program</h2>
    @if ($section->strand)
        <p>{{ \App\Support\Options::strands()[$section->strand] ?? $section->strand }}</p>
    @endif
    <p><strong>Section {{ $section->name }}</strong> <span aria-hidden="true">&middot;</span> SY {{ $schoolYear }}</p>
</header>
