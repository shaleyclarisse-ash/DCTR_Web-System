<?php

namespace App\Http\Controllers;

use App\Models\ClassSchedule;
use App\Models\Enrollment;
use App\Models\Instructor;
use App\Models\Section;
use App\Models\StudentAttendance;
use App\Models\Subject;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Daily student attendance per class schedule. */
class AttendanceController extends Controller
{
    private const STATUSES = ['present', 'absent', 'late', 'excused'];

    private function schedules(User $teacher): Builder
    {
        return ClassSchedule::with('section', 'subject')
            ->where('teacher_id', $teacher->id);
    }

    public function index(Request $request)
    {
        if (! $request->user()->hasRole('teacher')) {
            return $this->overview($request);
        }

        $selection = $request->validate([
            'schedule' => 'nullable|integer',
            'date' => 'nullable|date_format:Y-m-d|before_or_equal:today',
            'month' => 'nullable|date_format:Y-m|before_or_equal:'.today()->format('Y-m'),
        ]);
        $assigned = $this->schedules($request->user());
        $schedules = (clone $assigned)->orderBy('section_id')->orderBy('day')->orderBy('start_time')->get()
            ->mapWithKeys(fn ($s) => [$s->id => $s->section->label.'  |  '.$s->subject->code.'  |  '.$s->day.' '.$s->time_range]);
        $scheduleId = $selection['schedule'] ?? null;
        $month = Carbon::parse(($selection['month'] ?? substr($selection['date'] ?? today()->toDateString(), 0, 7)).'-01');
        $viewData = compact('schedules', 'scheduleId', 'month');

        if (! $scheduleId) {
            return view('attendance.index', $viewData);
        }

        $schedule = $assigned->find($scheduleId);
        abort_unless($schedule, 403);
        $schoolYear = $this->schoolYear($month);
        $activeIds = $this->currentRoster($schedule, $month)->pluck('id')->flip();
        $existing = $this->monthRecords($schedule, $month);
        $remarks = $this->monthRemarks($schedule, $month)->pluck('remark', 'enrollment_id');
        $rows = Enrollment::with('student')->findMany($activeIds->keys()->merge($existing->keys())->merge($remarks->keys())->unique()->values()->all())
            ->sortBy(fn (Enrollment $enrollment) => $enrollment->student->full_name, SORT_NATURAL | SORT_FLAG_CASE)
            ->groupBy(fn (Enrollment $enrollment) => match (strtolower($enrollment->student->sex ?? '')) {
                'male', 'm' => 'Male',
                'female', 'f' => 'Female',
                default => 'Sex not recorded',
            });
        $recordedDates = $existing->flatMap(fn (Collection $records) => $records->keys())->flip();
        $days = collect($month->daysUntil($month->copy()->endOfMonth())->toArray())
            ->filter(fn (Carbon $day) => $day->isWeekday() || $day->format('l') === $schedule->day || $recordedDates->has($day->toDateString()));
        $oldChanges = old('changes');
        $draft = is_string($oldChanges) ? json_decode($oldChanges, true) : null;

        return view('attendance.index', $viewData + compact('schedule', 'schoolYear', 'activeIds', 'existing', 'remarks', 'rows', 'days', 'draft') + ['statuses' => self::STATUSES]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->hasRole('teacher'), 403);
        if ($request->filled('month')) {
            $data = $request->validate([
                'schedule' => 'required|integer',
                'month' => 'required|date_format:Y-m|before_or_equal:'.today()->format('Y-m'),
                'changes' => 'required|string|max:500000|json',
            ]);
            $month = Carbon::parse($data['month'].'-01');
            $changes = Validator::make(['changes' => json_decode($data['changes'], true)], [
                'changes' => 'required|array:marks,remarks',
                'changes.marks' => 'array|max:31',
                'changes.marks.*' => 'array',
                'changes.marks.*.*' => 'required|in:'.implode(',', self::STATUSES),
                'changes.remarks' => 'array',
                'changes.remarks.*' => 'nullable|string|max:255',
            ])->validate()['changes'];

            $this->saveSheet($request->user(), $data['schedule'], $month, $changes['marks'] ?? [], $changes['remarks'] ?? []);

            return redirect()->route('attendance.index', ['schedule' => $data['schedule'], 'month' => $data['month']])
                ->with('success', 'Attendance saved.');
        }

        $data = $request->validate([
            'schedule' => 'required|integer',
            'date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'status' => 'required|array',
            'status.*' => 'nullable|in:'.implode(',', self::STATUSES),
        ]);

        $this->saveSheet($request->user(), $data['schedule'], Carbon::parse($data['date'])->startOfMonth(), [$data['date'] => $data['status']], []);

        return redirect()->route('attendance.index', ['schedule' => $data['schedule'], 'date' => $data['date']])
            ->with('success', 'Attendance saved.');
    }

    private function saveSheet(User $teacher, int $scheduleId, Carbon $month, array $marks, array $remarks): void
    {
        DB::transaction(function () use ($teacher, $scheduleId, $month, $marks, $remarks) {
            $schedule = $this->schedules($teacher)->lockForUpdate()->find($scheduleId);
            abort_unless($schedule, 403);
            $activeIds = $this->currentRoster($schedule, $month)->pluck('id')->flip();
            $existing = $this->monthRecords($schedule, $month);
            $allowedDates = collect($month->daysUntil($month->copy()->endOfMonth()->min(today()))->toArray())
                ->map(fn (Carbon $day) => $day->toDateString())->flip();
            $records = [];

            foreach ($marks as $date => $statuses) {
                if (! $allowedDates->has($date)) {
                    throw ValidationException::withMessages(['month' => 'Attendance dates must be in the selected month and cannot be in the future.']);
                }

                foreach ($statuses as $enrollmentId => $status) {
                    $record = $existing[$enrollmentId][$date] ?? null;
                    if (! $activeIds->has($enrollmentId) && ! $record) {
                        throw ValidationException::withMessages(['status' => 'Attendance includes a student outside this class roster.']);
                    }

                    if ($status !== null && $record?->status !== $status) {
                        $records[] = ['enrollment_id' => $enrollmentId, 'class_schedule_id' => $schedule->id,
                            'date' => $record?->getRawOriginal('date') ?? $date, 'status' => $status,
                            'attendance_verified_at' => null, 'attendance_verified_by' => null];
                    }
                }
            }

            foreach (array_chunk($records, 100) as $batch) {
                StudentAttendance::upsert($batch, ['enrollment_id', 'class_schedule_id', 'date'], ['status', 'attendance_verified_at', 'attendance_verified_by']);
            }

            if ($remarks !== []) {
                $saved = $this->monthRemarks($schedule, $month)->pluck('remark', 'enrollment_id');
                foreach ($remarks as $enrollmentId => $remark) {
                    if (! $activeIds->has($enrollmentId) && ! $existing->has($enrollmentId) && ! $saved->has($enrollmentId)) {
                        throw ValidationException::withMessages(['remarks' => 'Remarks include a student outside this class roster.']);
                    }

                    $remark = trim($remark ?? '');
                    if ($remark === '') {
                        $this->monthRemarks($schedule, $month)->where('enrollment_id', $enrollmentId)->delete();
                    } else {
                        DB::table('attendance_monthly_remarks')->upsert([
                            'class_schedule_id' => $schedule->id, 'enrollment_id' => $enrollmentId,
                            'month' => $month->toDateString(), 'remark' => $remark,
                        ], ['class_schedule_id', 'month', 'enrollment_id'], ['remark']);
                    }
                }
            }
        });
    }

    private function schoolYear(Carbon $date): string
    {
        $startYear = $date->month >= 6 ? $date->year : $date->year - 1;

        return $startYear.'-'.($startYear + 1);
    }

    private function currentRoster(ClassSchedule $schedule, Carbon $month): Builder
    {
        return Enrollment::where('section_id', $schedule->section_id)->where('status', 'enrolled')
            ->where('school_year', $this->schoolYear($month))->where('semester', $schedule->subject->semester);
    }

    private function monthRecords(ClassSchedule $schedule, Carbon $month): Collection
    {
        return StudentAttendance::where('class_schedule_id', $schedule->id)
            ->where('date', '>=', $month->toDateString())->where('date', '<', $month->copy()->addMonth()->toDateString())
            ->get(['enrollment_id', 'date', 'status'])->groupBy('enrollment_id')
            ->map(fn (Collection $records) => $records->keyBy(fn (StudentAttendance $record) => $record->date->toDateString()));
    }

    private function monthRemarks(ClassSchedule $schedule, Carbon $month): \Illuminate\Database\Query\Builder
    {
        return DB::table('attendance_monthly_remarks')->where('class_schedule_id', $schedule->id)->where('month', $month->toDateString());
    }

    public function student(Request $request)
    {
        abort_unless($request->user()->hasRole('student'), 403);
        $student = $request->user()->student;
        abort_unless($student, 404);
        $rows = StudentAttendance::with('schedule.subject')
            ->whereHas('enrollment', fn ($enrollment) => $enrollment->where('student_id', $student->id))
            ->latest('date')->latest('id')->paginate(20);

        return view('attendance.student', compact('rows'));
    }

    public function registrar()
    {
        $work = [
            'enrollments' => \App\Models\Enrollment::where('review_status','pending')->count() + \App\Models\CourseEnrollment::where('review_status','pending')->count(),
            'documents' => \App\Models\Document::where('review_status','submitted')->count(),
            'corrections' => \App\Models\RecordCorrection::where('status','pending')->count(),
        ];
        return view('registrar.index', ['work' => $work, 'pending' => [
            'shs' => StudentAttendance::whereNull('attendance_verified_at')->count(),
            'driving' => TrainingSession::whereNotNull('attendance')->whereNull('attendance_verified_at')->count(),
        ]]);
    }

    public function verify(Request $request, string $department, int $id)
    {
        abort_unless($request->user()->hasRole('registrar'), 403);
        $query = $department === 'driving' ? TrainingSession::whereNotNull('attendance') : StudentAttendance::query();
        DB::transaction(function () use ($request, $query, $id) {
            $record = $query->lockForUpdate()->findOrFail($id);
            if (! $record->attendance_verified_at) {
                $record->update(['attendance_verified_at' => now(), 'attendance_verified_by' => $request->user()->id]);
            }
        });

        return back()->with('success', 'Attendance record verified.');
    }

    private function overview(Request $request)
    {
        $user = $request->user();
        $departments = match ($user->role) {
            'admin', 'registrar' => ['shs' => 'Senior High School', 'driving' => 'Driving School'],
            'shs_staff' => ['shs' => 'Senior High School'],
            'driving_staff' => ['driving' => 'Driving School'],
        };
        $filters = $request->validate([
            'department' => 'nullable|in:'.implode(',', array_keys($departments)),
            'date' => 'nullable|date_format:Y-m-d',
            'section' => 'nullable|integer',
            'subject' => 'nullable|integer',
            'teacher' => 'nullable|integer',
            'status' => 'nullable|in:'.implode(',', self::STATUSES),
            'q' => 'nullable|string|max:100',
            'verification' => 'nullable|in:pending,verified',
            'export' => 'nullable|in:csv',
        ]);
        $department = $filters['department'] ?? array_key_first($departments);
        $driving = $department === 'driving';
        $statuses = $driving ? ['present', 'absent'] : self::STATUSES;
        $query = $this->records($filters, $driving);
        $headers = $driving ? ['Date', 'Trainee', 'Course', 'Instructor', 'Time', 'Status']
            : ['Date', 'Student', 'Section', 'Subject', 'Teacher', 'Time', 'Status'];
        $headers[] = 'Verification';
        $columns = $driving
            ? fn (TrainingSession $row) => [$row->session_date->toDateString(), $row->courseEnrollment->trainee->full_name,
                $row->courseEnrollment->course->name, $row->instructor->name, $row->time_range, ucfirst($row->attendance),
                $row->attendance_verified_at ? 'Verified' : 'Unverified']
            : fn (StudentAttendance $row) => [$row->date->toDateString(), $row->enrollment->student->full_name,
                $row->enrollment->section->label, $row->schedule->subject->name, $row->schedule->teacher?->name ?? '—',
                $row->schedule->time_range, ucfirst($row->status), $row->attendance_verified_at ? 'Verified' : 'Unverified'];

        if (isset($filters['export'])) {
            abort_unless($user->hasRole('admin','registrar'), 403);

            return response()->streamDownload(function () use ($query, $headers, $columns) {
                $output = fopen('php://output', 'w');
                fputcsv($output, $headers, escape: '');
                foreach ($query->lazy(250) as $row) {
                    $cells = array_map(fn ($value) => preg_match('/^(?:\s*[=+@-]|[\t\r\n])/', $value) ? "'".$value : $value, $columns($row));
                    fputcsv($output, $cells, escape: '');
                }
                fclose($output);
            }, $department.'-attendance.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $choices = $driving ? ['teacher' => ['Instructor', Instructor::orderBy('name')->pluck('name', 'id')]] : [
            'section' => ['Section', Section::orderBy('name')->get()->pluck('label', 'id')],
            'subject' => ['Subject', Subject::orderBy('name')->pluck('name', 'id')],
            'teacher' => ['Teacher', User::where('role', 'teacher')->orderBy('name')->pluck('name', 'id')],
        ];
        $rows = $query->paginate(20)->withQueryString();

        return view('attendance.overview', compact('filters', 'department', 'departments', 'statuses', 'headers', 'columns', 'choices', 'rows'));
    }

    private function records(array $filters, bool $driving): Builder
    {
        $person = $driving ? 'courseEnrollment.trainee' : 'enrollment.student';
        $dateColumn = $driving ? 'session_date' : 'date';
        $statusColumn = $driving ? 'attendance' : 'status';
        $query = $driving
            ? TrainingSession::with('courseEnrollment.trainee', 'courseEnrollment.course', 'instructor')->whereNotNull('attendance')
            : StudentAttendance::with('enrollment.student', 'enrollment.section', 'schedule.subject', 'schedule.teacher');

        $query->when(isset($filters['date']), fn ($records) => $records->whereDate($dateColumn, $filters['date']))
            ->when(isset($filters['status']), fn ($records) => $records->where($statusColumn, $filters['status']));
        if (isset($filters['verification'])) {
            $filters['verification'] === 'pending'
                ? $query->whereNull('attendance_verified_at')
                : $query->whereNotNull('attendance_verified_at');
        }
        if ($driving) {
            $query->when(isset($filters['teacher']), fn ($sessions) => $sessions->where('instructor_id', $filters['teacher']));
        } else {
            $query->when(isset($filters['section']), fn ($records) => $records->whereHas('enrollment', fn ($e) => $e->where('section_id', $filters['section'])));
            foreach (['subject', 'teacher'] as $key) {
                $query->when(isset($filters[$key]), fn ($records) => $records->whereHas('schedule', fn ($s) => $s->where($key.'_id', $filters[$key])));
            }
        }
        foreach (preg_split('/[\s,]+/', $filters['q'] ?? '', -1, PREG_SPLIT_NO_EMPTY) as $term) {
            $query->whereHas($person, fn ($name) => $name->where(fn ($part) => $part->where('first_name', 'like', "%{$term}%")
                ->orWhere('middle_name', 'like', "%{$term}%")->orWhere('last_name', 'like', "%{$term}%")));
        }

        return $query->latest($dateColumn)->latest('id');
    }
}
