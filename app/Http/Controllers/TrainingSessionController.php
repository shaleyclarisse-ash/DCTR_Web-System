<?php

namespace App\Http\Controllers;

use App\Models\CourseEnrollment;
use App\Models\Instructor;
use App\Models\TrainingSession;
use App\Models\Vehicle;
use App\Support\Options;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Driving-training schedule, attendance and progress (one row = one session). */
class TrainingSessionController extends CrudController
{
    protected function model(): string
    {
        return TrainingSession::class;
    }

    protected function title(): string
    {
        return 'Training Sessions';
    }

    protected function route(): string
    {
        return 'training-sessions';
    }

    protected function with(): array
    {
        return ['courseEnrollment.trainee', 'courseEnrollment.course', 'instructor', 'vehicle'];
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
            'week' => 'nullable|date_format:Y-m-d',
            'instructor_id' => 'nullable|integer|exists:instructors,id',
        ]);
        $week = Carbon::parse($filters['week'] ?? today())->startOfWeek(Carbon::MONDAY);
        $instructors = Instructor::orderBy('name')->get(['id', 'name']);
        $instructorId = $filters['instructor_id'] ?? null;
        $sessions = $this->weekSessions($week)->when($instructorId, fn ($query) => $query->where('instructor_id', $instructorId))->get();
        $days = $this->weekDays($week);
        $events = $this->calendarEvents($sessions);

        return view('schedules.driving', compact('week', 'days', 'events', 'instructors', 'instructorId'));
    }

    public function create()
    {
        $defaults = request()->validate([
            'session_date' => 'nullable|date_format:Y-m-d',
            'instructor_id' => 'nullable|integer',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i|after:start_time',
        ]);
        $defaults['session_date'] ??= today()->toDateString();

        return parent::create()->with('defaults', $defaults);
    }

    public function availability(Request $request): JsonResponse
    {
        $data = $request->validate([
            'record' => 'nullable|integer',
            'instructor_id' => 'nullable|integer',
            'vehicle_id' => 'nullable|integer',
            'course_enrollment_id' => 'nullable|integer',
            'session_date' => 'nullable|date_format:Y-m-d',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i',
            'status' => 'nullable|in:scheduled,completed,cancelled,no_show',
        ]);
        $week = Carbon::parse($data['session_date'] ?? today())->startOfWeek(Carbon::MONDAY);
        $reservesTime = ($data['status'] ?? null) !== 'cancelled';
        $sessions = empty($data['instructor_id']) ? collect() : $this->weekSessions($week)
            ->where('instructor_id', $data['instructor_id'])->where('status', '!=', 'cancelled')
            ->whereKeyNot($data['record'] ?? 0)->get();

        return response()->json([
            'calendar' => view('schedules.weekly-grid', [
                'days' => $this->weekDays($week),
                'events' => $this->calendarEvents($sessions, false),
                'emptyMessage' => 'No instructor bookings this week.',
                'selectedDay' => $data['session_date'] ?? null,
                'selectedStart' => $reservesTime ? ($data['start_time'] ?? null) : null,
                'selectedEnd' => $reservesTime ? ($data['end_time'] ?? null) : null,
            ])->render(),
            'conflicts' => TrainingSession::bookingConflicts($data, $data['record'] ?? null),
        ]);
    }

    private function weekSessions(Carbon $week): Builder
    {
        return TrainingSession::with($this->with())
            ->where('session_date', '>=', $week->toDateString())
            ->where('session_date', '<', $week->copy()->addWeek()->toDateString());
    }

    private function weekDays(Carbon $week): array
    {
        return collect($week->daysUntil($week->copy()->addDays(6))->toArray())
            ->mapWithKeys(fn (Carbon $day) => [$day->toDateString() => $day->format('D, M j')])->all();
    }

    private function calendarEvents(Collection $sessions, bool $editable = true): Collection
    {
        return $sessions->map(fn (TrainingSession $session) => [
            'day' => $session->session_date->toDateString(),
            'start' => substr($session->start_time, 0, 5),
            'end' => substr($session->end_time, 0, 5),
            'title' => $session->courseEnrollment->course->code.' · '.$session->courseEnrollment->trainee->full_name,
            'details' => array_filter([$session->instructor->name, $session->vehicle?->plate_no, str($session->status)->headline()->toString()]),
            'href' => $editable ? route('training-sessions.edit', $session) : null,
            'muted' => $session->status === 'cancelled',
        ]);
    }

    protected function order(Builder $q): Builder
    {
        return $q->orderByDesc('session_date')->orderByDesc('start_time');
    }

    protected function applySearch(Builder $q, string $term): void
    {
        $q->where(function ($w) use ($term) {
            $w->whereHas('courseEnrollment.trainee', fn ($s) => $s->where('first_name', 'like', "%{$term}%")->orWhere('last_name', 'like', "%{$term}%"))
                ->orWhereHas('instructor', fn ($s) => $s->where('name', 'like', "%{$term}%"))
                ->orWhereHas('vehicle', fn ($s) => $s->where('plate_no', 'like', "%{$term}%"))
                ->orWhere('status', 'like', "%{$term}%");
        });
    }

    protected function columns(): array
    {
        return [
            'Date' => fn ($r) => $r->session_date->format('M d, Y'),
            'Time' => fn ($r) => $r->time_range,
            'Trainee' => fn ($r) => $r->courseEnrollment->trainee->full_name,
            'Course' => fn ($r) => $r->courseEnrollment->course->code,
            'Instructor' => fn ($r) => $r->instructor->name,
            'Vehicle' => fn ($r) => $r->vehicle->plate_no ?? '-',
            'Status' => fn ($r) => $this->badge($r->status),
            'Attendance' => fn ($r) => $r->attendance ? $this->badge($r->attendance) : '-',
            'Score' => fn ($r) => $r->score ?? '-',
        ];
    }

    protected function fields(?Model $record = null): array
    {
        return [
            ['name' => 'course_enrollment_id', 'label' => 'Trainee / course', 'type' => 'select', 'rules' => 'required', 'col' => 12,
                'options' => fn () => CourseEnrollment::with('trainee', 'course')
                    ->where(fn ($q) => $q->where('status', 'ongoing')->orWhere('id', $record?->course_enrollment_id))->get()
                    ->sortBy(fn ($e) => $e->trainee->last_name)
                    ->mapWithKeys(fn ($e) => [$e->id => $e->trainee->full_name.' - '.$e->course->code])->all()],
            ['name' => 'instructor_id', 'label' => 'Instructor', 'type' => 'select', 'rules' => 'required',
                'options' => fn () => Instructor::where('status', 'active')->orWhere('id', $record?->instructor_id)->orderBy('name')->pluck('name', 'id')->all()],
            ['name' => 'vehicle_id', 'label' => 'Vehicle (leave blank for classroom/TDC)', 'type' => 'select',
                'options' => fn () => Vehicle::where('status', 'available')->orWhere('id', $record?->vehicle_id)->orderBy('plate_no')->get()
                    ->mapWithKeys(fn ($v) => [$v->id => $v->plate_no.' - '.$v->model])->all()],
            ['name' => 'session_date', 'label' => 'Date', 'type' => 'date', 'rules' => 'required|date_format:Y-m-d'],
            ['name' => 'start_time', 'label' => 'Start time', 'type' => 'time', 'rules' => 'required|date_format:H:i'],
            ['name' => 'end_time', 'label' => 'End time', 'type' => 'time', 'rules' => 'required|date_format:H:i|after:start_time'],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'rules' => 'required', 'default' => 'scheduled',
                'options' => Options::make(['scheduled', 'completed', 'cancelled', 'no_show'])],
            ['name' => 'score', 'label' => 'Assessment score (0-100)', 'type' => 'number', 'rules' => 'nullable|integer|between:0,100'],
            ['name' => 'remarks', 'label' => 'Remarks', 'rules' => 'nullable|string|max:255'],
        ];
    }

    /** Detect instructor / vehicle / trainee double-booking. */
    protected function validateExtra(array $data, ?Model $record): void
    {
        if ($record?->attendance !== null
            && ($record->course_enrollment_id != $data['course_enrollment_id']
                || $record->instructor_id != $data['instructor_id']
                || $record->session_date->toDateString() !== $data['session_date'])) {
            throw ValidationException::withMessages(['course_enrollment_id' => 'The trainee, instructor, and date cannot change after attendance is recorded.']);
        }

        $errors = TrainingSession::bookingConflicts($data, $record?->id);
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    protected function saving(array $data, ?Model $record): array
    {
        $data['start_time'] = $this->hms($data['start_time']);
        $data['end_time'] = $this->hms($data['end_time']);

        return $data;
    }

    protected function saved(Model $record, array $data, bool $created, Request $request): ?string
    {
        $completed = $record->refreshEnrollmentStatus();
        if (! $created && $record->wasChanged('course_enrollment_id')) {
            CourseEnrollment::lockForUpdate()->findOrFail($record->getPrevious()['course_enrollment_id'])->syncCompletion();
        }

        return $completed
            ? 'All required sessions are done - the course enrollment is now marked completed.'
            : null;
    }

    public function store(Request $request)
    {
        abort_if($request->hasAny(['attendance', 'attendance_verified_at', 'attendance_verified_by']), 403);

        return DB::transaction(function () use ($request) {
            TrainingSession::lockBookingChanges();

            return parent::store($request)->setTargetUrl(route('training-sessions.index', ['week' => $request->input('session_date')]));
        }, 3);
    }

    public function update(Request $request, $id)
    {
        abort_if($request->hasAny(['attendance', 'attendance_verified_at', 'attendance_verified_by']), 403);

        return DB::transaction(function () use ($request, $id) {
            TrainingSession::lockBookingChanges();
            TrainingSession::lockForUpdate()->findOrFail($id);

            return parent::update($request, $id)->setTargetUrl(route('training-sessions.index', ['week' => $request->input('session_date')]));
        }, 3);
    }

    public function destroy($id)
    {
        return DB::transaction(function () use ($id) {
            TrainingSession::lockBookingChanges();
            $session = TrainingSession::lockForUpdate()->findOrFail($id);
            abort_if($session->attendance !== null, 403, 'This session has an attendance record.');

            $response = parent::destroy($id);
            $session->refreshEnrollmentStatus();

            return $response;
        });
    }
}
