<?php

namespace App\Http\Controllers;

use App\Models\AcademicTerm;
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
        return ['section', 'subject', 'teacher', 'academicTerm', 'classroom'];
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
            'academic_term_id' => 'nullable|integer|exists:academic_terms,id',
            'term' => ['nullable', Rule::in(array_keys(Options::semesters()))],
        ]);
        $sections = Section::orderBy('grade_level')->orderBy('name')->get();
        $section = isset($filters['section_id']) ? $sections->find($filters['section_id']) : $sections->first();
        $academicTerm = isset($filters['academic_term_id']) ? AcademicTerm::findOrFail($filters['academic_term_id']) : AcademicTerm::active();
        if (! isset($filters['academic_term_id']) && isset($filters['term'])) {
            $academicTerm = AcademicTerm::where('school_year', $academicTerm?->school_year ?? Options::schoolYear())
                ->where('semester', $filters['term'])->first();
        }
        $academicTerm ??= AcademicTerm::where('school_year', Options::schoolYear())->orderBy('semester')->first();
        $schedule = $section ? $section->schedules()->with($this->with())
            ->when($academicTerm, fn ($q) => $q->forTerm($academicTerm), fn ($q) => $q->whereNull('academic_term_id'))->get() : collect();
        $term = $academicTerm?->semester ?? $filters['term'] ?? $schedule->min('subject.semester') ?? '1st';
        $schedule = $schedule->filter(fn ($class) => $class->subject->semester === $term);
        $terms = AcademicTerm::choices();
        return view('schedules.shs', compact('sections', 'section', 'term', 'schedule', 'terms', 'academicTerm'));
    }

    public function create()
    {
        $defaults = request()->validate([
            'academic_term_id' => 'nullable|integer|exists:academic_terms,id',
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
            'academic_term_id' => 'nullable|integer|exists:academic_terms,id',
            'record' => 'nullable|integer',
            'teacher_id' => 'nullable|integer',
            'section_id' => 'nullable|integer',
            'subject_id' => 'nullable|integer',
            'room_id' => 'nullable|integer|exists:rooms,id',
            'day' => ['nullable', Rule::in(Options::DAYS)],
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i',
        ]);
        $term = Subject::find($data['subject_id'] ?? null)?->semester;
        $schedule = collect();
        if (! empty($data['teacher_id'])) {
            $schedule = ClassSchedule::with($this->with())->where('teacher_id', $data['teacher_id'])
                ->when($data['academic_term_id'] ?? null, fn ($q, $id) => $q->forTerm(AcademicTerm::findOrFail($id)),
                    fn ($q) => $q->when($term, fn ($q) => $q->whereHas('subject', fn ($s) => $s->where('semester_number', (int) $term))))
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
            $w->where('room', 'like', "%{$term}%")->orWhereHas('classroom', fn ($room) => $room->where('code','like', "%{$term}%")->orWhere('name','like', "%{$term}%"))->orWhere('day', 'like', "%{$term}%")
                ->orWhereHas('subject', fn ($s) => $s->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%"))
                ->orWhereHas('section', fn ($s) => $s->where('name', 'like', "%{$term}%"))
                ->orWhereHas('teacher', fn ($s) => $s->where('name', 'like', "%{$term}%"));
        });
    }

    protected function columns(): array
    {
        return [
            'Academic term' => fn ($r) => $r->academicTerm?->label ?? 'Recurring',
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
            ['name' => 'academic_term_id', 'label' => 'Academic term', 'type' => 'select',
                'rules' => ($record && ! $record->academic_term_id ? 'nullable' : 'required').'|integer|exists:academic_terms,id',
                'default' => $record ? null : AcademicTerm::active()?->id, 'options' => fn () => AcademicTerm::choices(),
                'blank' => $record && ! $record->academic_term_id ? 'Recurring (legacy schedule)' : 'Choose term'],
            ['name' => 'section_id', 'label' => 'Section', 'type' => 'select', 'rules' => 'required',
                'options' => fn () => Section::orderBy('grade_level')->orderBy('name')->get()->mapWithKeys(fn ($s) => [$s->id => $s->label])->all()],
            ['name' => 'subject_id', 'label' => 'Subject', 'type' => 'select', 'rules' => 'required',
                'options' => fn () => Subject::orderBy('semester_number')->orderBy('code')->get()
                    ->mapWithKeys(fn ($s) => [$s->id => $s->code.' - '.$s->name.' ('.(Options::semesters()[$s->semester] ?? $s->semester).')'])->all()],
            ['name' => 'teacher_id', 'label' => 'Teacher', 'type' => 'select',
                'options' => fn () => \App\Models\Teacher::choices($record?->teacher_id)],
            ['name' => 'room_id', 'label' => 'Classroom', 'type' => 'select', 'rules' => 'nullable|integer', 'options' => fn () => \App\Models\Room::choices($record?->room_id)],
            ['name' => 'day', 'label' => 'Day', 'type' => 'select', 'rules' => 'required', 'options' => Options::days()],
            ['name' => 'start_time', 'label' => 'Start time', 'type' => 'time', 'rules' => 'required|date_format:H:i'],
            ['name' => 'end_time', 'label' => 'End time', 'type' => 'time', 'rules' => 'required|date_format:H:i|after:start_time'],
        ];
    }

    protected function validateExtra(array $data, ?Model $record): void
    {
        $errors = $this->conflicts($data, Subject::findOrFail($data['subject_id'])->semester, $record?->id);
        if (! empty($data['academic_term_id']) && AcademicTerm::findOrFail($data['academic_term_id'])->semester !== Subject::findOrFail($data['subject_id'])->semester) {
            $errors['subject_id'] = 'Choose a subject taught in the selected semester.';
        }
        if ($record && $record->academic_term_id != ($data['academic_term_id'] ?? null)
            && (DB::table('student_attendances')->where('class_schedule_id', $record->id)->exists()
                || DB::table('attendance_monthly_remarks')->where('class_schedule_id', $record->id)->exists())) {
            $errors['academic_term_id'] = 'A schedule with attendance history must keep its recorded term.';
        }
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
            ->when($data['academic_term_id'] ?? null, fn ($q, $id) => $q->forTerm(AcademicTerm::findOrFail($id)),
                    fn ($q) => $q->when($term, fn ($q) => $q->whereHas('subject', fn ($s) => $s->where('semester_number', (int) $term))))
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
        $room = ! empty($data['room_id']) ? \App\Models\Room::find($data['room_id']) : null;
        if ($room && (clone $base)->where(fn ($q) => $q->where('room_id', $room->id)
            ->orWhere(fn ($legacy) => $legacy->whereNull('room_id')->whereRaw('lower(trim(room)) in (lower(trim(?)), lower(trim(?)))', [$room->code, $room->name])))->exists()) {
            $errors['room_id'] = 'This room is already in use at that time.';
        }

        if ($room) {
            $lectures = DB::table('tdc_lectures')->where('room_id',$room->id)
                ->whereTime('start_time','<',$this->hms($data['end_time']))
                ->whereTime('end_time','>',$this->hms($data['start_time']));
            $academicTerm = AcademicTerm::find($data['academic_term_id'] ?? null);
            $lectures->when($academicTerm?->start_date, fn ($q,$date)=>$q->whereDate('session_date','>=',$date))
                ->when($academicTerm?->end_date, fn ($q,$date)=>$q->whereDate('session_date','<=',$date));
            if ($lectures->pluck('session_date')->contains(fn ($date)=>date('l',strtotime($date)) === $data['day'])) {
                $errors['room_id'] = 'The classroom is reserved for a TDC lecture.';
            }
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
            if ($request->filled('room_id')) \App\Models\Room::lockForUpdate()->find($request->input('room_id'));
            $response = $save();

            return $response->setTargetUrl(route('class-schedules.index', [
                'section_id' => $request->input('section_id'),
                'academic_term_id' => $request->input('academic_term_id'),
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
