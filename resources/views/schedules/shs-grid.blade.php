@php
    $days = collect(\App\Support\Options::DAYS)->take(5)
        ->merge($schedule->pluck('day'))->when(($selectedDay ?? null), fn ($days) => $days->push($selectedDay))
        ->unique()->mapWithKeys(fn ($day) => [$day => $day])->all();
    $events = $schedule->map(fn ($class) => [
        'day' => $class->day,
        'start' => substr($class->start_time, 0, 5),
        'end' => substr($class->end_time, 0, 5),
        'title' => $class->subject->name,
        'details' => array_filter([
            ($showSections ?? false) ? $class->section->label : null,
            ($showTeachers ?? true) ? ($class->teacher?->name ?? 'Teacher unassigned') : null,
            ($showTerms ?? false) ? (\App\Support\Options::semesters()[$class->subject->semester] ?? $class->subject->semester) : null,
            ($showRooms ?? true) && $class->room ? 'Room '.$class->room : null,
        ]),
        'href' => ($editable ?? false) ? route('class-schedules.edit', $class) : null,
    ]);
@endphp
@include('schedules.weekly-grid', compact('days', 'events'))
