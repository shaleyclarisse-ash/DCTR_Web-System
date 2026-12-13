<details class="classroom-reviews" @if (request()->hasAny(['section_page', 'schedule_page'])) open @endif>
    <summary>
        <i class="bi bi-clipboard-check" aria-hidden="true"></i>
        <span>Assignments awaiting review</span>
        <strong>{{ $sections->total() + $schedules->total() }}</strong>
        <i class="bi bi-chevron-down ms-auto" aria-hidden="true"></i>
    </summary>
    <div class="panel-pad">
        <p class="small text-secondary mb-0">Check the original labels before assigning a teacher or classroom.</p>
        @if ($sections->total())
            <h2 id="section-reviews">Sections ({{ $sections->total() }})</h2>
            @foreach ($sections as $section)
                <a href="{{ route('sections.edit', $section) }}">
                    <span>
                        {{ $section->label }}
                        @if (!$section->adviser_id && $section->adviser)
                            <small>Adviser &middot; {{ $section->adviser }}</small>
                        @endif
                        @if (!$section->room_id && $section->room)
                            <small>Classroom &middot; {{ $section->room }}</small>
                        @endif
                    </span>
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                </a>
            @endforeach
            {{ $sections->onEachSide(1)->links() }}
        @endif
        @if ($schedules->total())
            <h2 id="schedule-reviews">Class schedules ({{ $schedules->total() }})</h2>
            @foreach ($schedules as $slot)
                <a href="{{ route('class-schedules.edit', $slot) }}">
                    <span>
                        {{ $slot->section->label }} &middot; {{ $slot->subject->name }}
                        <small>{{ $slot->day }} {{ $slot->time_range }} &middot; {{ $slot->room }}</small>
                    </span>
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                </a>
            @endforeach
            {{ $schedules->onEachSide(1)->links() }}
        @endif
    </div>
</details>
