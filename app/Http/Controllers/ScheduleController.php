<?php

namespace App\Http\Controllers;

use App\Models\ClassSchedule;
use App\Models\Section;
use App\Models\Subject;
use App\Models\User;
use App\Support\Options;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Class schedules of the Senior High School (with conflict detection). */
class ScheduleController extends CrudController
{
    protected function model(): string
    {
        return ClassSchedule::class;
    }

    protected function title(): string
    {
        return 'Class Schedules';
    }

    protected function route(): string
    {
        return 'class-schedules';
    }

    protected function with(): array
    {
        return ['section', 'subject', 'teacher'];
    }

    protected function searchable(): bool
    {
        return true;
    }

    public function index(Request $request)
    {
        if ($request->query('view') === 'list' || $request->filled('q')) {
            return parent::index($request);
        }

        $filters = $request->validate([
            'section_id' => 'nullable|integer|exists:sections,id',
            'term' => ['nullable', Rule::in(array_keys(Options::semesters()))],
        ]);
        $sections = Section::orderBy('grade_level')->orderBy('name')->get();
        $section = isset($filters['section_id']) ? $sections->find($filters['section_id']) : $sections->first();
        $schedule = $section ? $section->schedules()->with($this->with())->get() : collect();
        $term = $filters['term'] ?? $schedule->min('subject.semester') ?? '1st';
        $schedule = $schedule->filter(fn (ClassSchedule $class) => $class->subject->semester === $term);

        return view('schedules.shs', compact('sections', 'section', 'term', 'schedule'));
    }

    public function create()
    {
        $defaults = request()->validate([
            'section_id' => 'nullable|integer',
            'day' => ['nullable', Rule::in(Options::DAYS)],
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i|after:start_time',
        ]);

        return parent::create()->with('defaults', $defaults);
    }

    public function availability(Request $request): JsonResponse
    {
        $data = $request->validate([
            'record' => 'nullable|integer',
            'teacher_id' => 'nullable|integer',
            'section_id' => 'nullable|integer',
            'subject_id' => 'nullable|integer',
            'room' => 'nullable|string|max:50',
            'day' => ['nullable', Rule::in(Options::DAYS)],
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i',
        ]);
        $term = Subject::find($data['subject_id'] ?? null)?->semester;
        $schedule = collect();
        if (! empty($data['teacher_id'])) {
            $schedule = ClassSchedule::with($this->with())->where('teacher_id', $data['teacher_id'])
                ->when($term, fn ($query) => $query->whereHas('subject', fn ($subject) => $subject->where('semester', $term)))
                ->whereKeyNot($data['record'] ?? 0)->get();
        }

        return response()->json([
            'calendar' => view('schedules.shs-grid', [
                'schedule' => $schedule,
                'showSections' => true,
                'showTerms' => $term === null,
                'selectedDay' => $data['day'] ?? null,
                'selectedStart' => $data['start_time'] ?? null,
                'selectedEnd' => $data['end_time'] ?? null,
                'emptyMessage' => 'No teacher bookings in this timetable.',
            ])->render(),
            'conflicts' => $this->conflicts($data, $term, $data['record'] ?? null),
        ]);
    }

    protected function applySearch(Builder $q, string $term): void
    {
        $q->where(function ($w) use ($term) {
            $w->where('room', 'like', "%{$term}%")->orWhere('day', 'like', "%{$term}%")
                ->orWhereHas('subject', fn ($s) => $s->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%"))
                ->orWhereHas('section', fn ($s) => $s->where('name', 'like', "%{$term}%"))
                ->orWhereHas('teacher', fn ($s) => $s->where('name', 'like', "%{$term}%"));
        });
    }

    protected function columns(): array
    {
        return [
            'Section' => fn ($r) => $r->section->label,
            'Subject' => fn ($r) => $r->subject->code.' - '.$r->subject->name,
            'Teacher' => fn ($r) => $r->teacher->name ?? '-',
            'Day' => 'day',
            'Time' => fn ($r) => $r->time_range,
            'Room' => 'room',
        ];
    }

    protected function fields(?Model $record = null): array
    {
        return [
            ['name' => 'section_id', 'label' => 'Section', 'type' => 'select', 'rules' => 'required',
                'options' => fn () => Section::orderBy('grade_level')->orderBy('name')->get()->mapWithKeys(fn ($s) => [$s->id => $s->label])->all()],
            ['name' => 'subject_id', 'label' => 'Subject', 'type' => 'select', 'rules' => 'required',
                'options' => fn () => Subject::orderBy('semester')->orderBy('code')->get()
                    ->mapWithKeys(fn ($s) => [$s->id => $s->code.' - '.$s->name.' ('.(Options::semesters()[$s->semester] ?? $s->semester).')'])->all()],
            ['name' => 'teacher_id', 'label' => 'Teacher', 'type' => 'select',
                'options' => fn () => User::where('role', 'teacher')->orderBy('name')->pluck('name', 'id')->all()],
            ['name' => 'room', 'label' => 'Room', 'rules' => 'nullable|string|max:50'],
            ['name' => 'day', 'label' => 'Day', 'type' => 'select', 'rules' => 'required', 'options' => Options::days()],
            ['name' => 'start_time', 'label' => 'Start time', 'type' => 'time', 'rules' => 'required|date_format:H:i'],
            ['name' => 'end_time', 'label' => 'End time', 'type' => 'time', 'rules' => 'required|date_format:H:i|after:start_time'],
        ];
    }

    protected function validateExtra(array $data, ?Model $record): void
    {
        $errors = $this->conflicts($data, Subject::findOrFail($data['subject_id'])->semester, $record?->id);
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function conflicts(array $data, ?string $term, ?int $except): array
    {
        if (! isset($data['day'], $data['start_time'], $data['end_time']) || $data['start_time'] >= $data['end_time']) {
            return [];
        }

        $base = ClassSchedule::where('day', $data['day'])
            ->when($term, fn ($query) => $query->whereHas('subject', fn ($subject) => $subject->where('semester', $term)))
            ->whereTime('start_time', '<', $this->hms($data['end_time']))
            ->whereTime('end_time', '>', $this->hms($data['start_time']))
            ->whereKeyNot($except ?? 0);

        $errors = [];
        if (! empty($data['section_id']) && (clone $base)->where('section_id', $data['section_id'])->exists()) {
            $errors['section_id'] = 'This section already has a class at that time.';
        }
        if (! empty($data['teacher_id']) && (clone $base)->where('teacher_id', $data['teacher_id'])->exists()) {
            $errors['teacher_id'] = 'This teacher is already scheduled at that time.';
        }
        if (! empty($data['room']) && (clone $base)->where('room', $data['room'])->exists()) {
            $errors['room'] = 'This room is already in use at that time.';
        }

        return $errors;
    }

    public function store(Request $request)
    {
        return $this->saveSchedule($request, fn () => parent::store($request));
    }

    public function update(Request $request, $id)
    {
        return $this->saveSchedule($request, fn () => parent::update($request, $id));
    }

    private function saveSchedule(Request $request, Closure $save): RedirectResponse
    {
        return DB::transaction(function () use ($request, $save) {
            // Serialize SHS saves so competing assignments to a room cannot both pass the conflict check.
            Section::orderBy('id')->lockForUpdate()->first(['id']);
            $response = $save();

            return $response->setTargetUrl(route('class-schedules.index', [
                'section_id' => $request->input('section_id'),
                'term' => Subject::findOrFail($request->input('subject_id'))->semester,
            ]));
        }, 3);
    }

    protected function saving(array $data, ?Model $record): array
    {
        $data['start_time'] = $this->hms($data['start_time']);
        $data['end_time'] = $this->hms($data['end_time']);

        return $data;
    }
}
