<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Charge;
use App\Models\ClassSchedule;
use App\Models\CourseEnrollment;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Instructor;
use App\Models\Payment;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Trainee;
use App\Models\TrainingSession;
use App\Models\Vehicle;
use App\Support\Options;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        return match ($user->role) {
            'student' => redirect()->route('portal.student'),
            'trainee' => redirect()->route('portal.trainee'),
            'teacher' => redirect()->route('portal.teacher'),
            'instructor' => redirect()->route('portal.instructor'),
            'registrar' => redirect()->route('registrar.index'),
            'cashier' => redirect()->route('payments.index'),
            default => $this->staff($user),
        };
    }

    /** Administrative dashboard (admin sees both departments, staff see their own). */
    private function staff($user)
    {
        $showShs = in_array($user->role, ['admin', 'shs_staff']);
        $showDriving = in_array($user->role, ['admin', 'driving_staff']);
        $types = collect([$showShs ? 'student' : null, $showDriving ? 'trainee' : null])->filter()->values()->all();

        $currentYear = Options::schoolYear();
        $schoolYear = null;
        $dates = null;
        $d = ['showShs' => $showShs, 'showDriving' => $showDriving];
        if ($user->hasRole('admin')) {
            $years = $this->schoolYears($currentYear);
            $requested = request()->input('school_year', $currentYear);
            $schoolYear = $requested === 'all' ? null : ($years->containsStrict($requested) ? $requested : $currentYear);
            $d['schoolYears'] = $years;
            $d['schoolYear'] = $schoolYear;
            if ($schoolYear !== null) {
                $start = Carbon::createMidnightDate((int) substr($schoolYear, 0, 4), 6, 1);
                $dates = [$start->toDateString(), $start->copy()->addYear()->subSecond()->toDateTimeString()];
            }
            $d['attendanceToday'] = $this->attendanceToday();
        }

        // ---------------- Senior High School ----------------
        if ($showShs) {
            $inYear = fn ($query) => $query->where('school_year', $schoolYear);
            $students = $schoolYear ? Student::whereHas('enrollments', $inYear) : Student::where('status', 'active');
            $d['students'] = (clone $students)->count();
            $enrollmentYear = $user->hasRole('admin') ? $schoolYear : $currentYear;
            $d['enrolled'] = Enrollment::where('status', 'enrolled')
                ->when($enrollmentYear, fn ($query) => $query->where('school_year', $enrollmentYear))->count();

            if ($schoolYear) {
                $d['byStrand'] = Enrollment::where('school_year', $schoolYear)
                    ->join('sections', 'sections.id', '=', 'enrollments.section_id')
                    ->join('students', 'students.id', '=', 'enrollments.student_id')
                    ->selectRaw('coalesce(sections.strand, students.strand, ?) as label, count(distinct students.id) as total', ['Unassigned'])
                    ->groupBy('label')->pluck('total', 'label');
            } else {
                $d['byStrand'] = $students->selectRaw('coalesce(strand, ?) as label, count(*) as total', ['Unassigned'])
                    ->groupBy('strand')->pluck('total', 'label');
            }

            $d['shsAttendance'] = StudentAttendance::when($schoolYear, fn ($query) => $query->whereHas('enrollment', $inYear))
                ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

            $d['avgBySubject'] = Grade::join('subjects', 'subjects.id', '=', 'grades.subject_id')
                ->when($schoolYear, fn ($query) => $query->whereHas('enrollment', $inYear))
                ->selectRaw('subjects.code as label, round(avg(grades.grade), 1) as average')
                ->groupBy('subjects.code')->pluck('average', 'label');

            // students whose average is below the passing grade (75) may need academic assistance
            $d['atRisk'] = Enrollment::with('student', 'section')->where('status', 'enrolled')
                ->when($schoolYear, $inYear)
                ->whereHas('grades')->withAvg('grades', 'grade')->get()
                ->filter(fn ($e) => $e->grades_avg_grade < 75)->sortBy('grades_avg_grade')->take(6);
        }

        // ---------------- Driving School ----------------
        if ($showDriving) {
            $enrolledInPeriod = fn ($query) => $query->whereBetween('enrolled_at', $dates);
            $courses = CourseEnrollment::when($dates, $enrolledInPeriod);
            $d['trainees'] = $dates ? (clone $courses)->distinct()->count('trainee_id') : Trainee::where('status', 'active')->count();
            $d['ongoing'] = (clone $courses)->where('status', 'ongoing')->count();
            $d['instructors'] = Instructor::where('status', 'active')->count();
            $d['vehicles'] = Vehicle::where('status', 'available')->count();
            $d['vehicleTotal'] = Vehicle::count();
            $d['vehiclesToday'] = TrainingSession::whereDate('session_date', today())->where('status', '!=', 'cancelled')
                ->whereNotNull('vehicle_id')->distinct()->count('vehicle_id');

            $d['byCourse'] = $courses->join('courses', 'courses.id', '=', 'course_enrollments.course_id')
                ->selectRaw('courses.code as label, count(*) as total')->groupBy('courses.code')->pluck('total', 'label');

            $d['sessionStatus'] = TrainingSession::when($dates, fn ($query) => $query->whereBetween('session_date', $dates))
                ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

            $d['upcoming'] = TrainingSession::with('courseEnrollment.trainee', 'courseEnrollment.course', 'instructor', 'vehicle')
                ->where('status', 'scheduled')->whereBetween('session_date', [today(), today()->addDays(7)])
                ->orderBy('session_date')->orderBy('start_time')->take(8)->get();

            $d['progress'] = CourseEnrollment::with('trainee', 'course')->withCount('completedSessions')
                ->where('status', 'ongoing')->latest('id')->take(6)->get();
        }

        // ---------------- Finance (limited to the department) ----------------
        $charged = (float) Charge::whereIn('payable_type', $types)->sum('amount');
        $payments = Payment::posted()->whereIn('payable_type', $types);
        $collected = (float) (clone $payments)->sum('amount');
        $d['charged'] = $charged;
        $payments->when($dates, fn ($query) => $query->whereBetween('paid_at', $dates));
        $d['collected'] = $dates ? (float) (clone $payments)->sum('amount') : $collected;
        $d['outstanding'] = $charged - $collected;

        $firstMonth = $dates ? Carbon::parse($dates[0]) : now()->startOfMonth()->subMonths(5);
        $months = collect(range(0, $dates ? 11 : 5))->map(fn ($i) => $firstMonth->copy()->addMonths($i));
        $byMonth = $payments->where('paid_at', '>=', $firstMonth->toDateString())
            ->get(['amount', 'paid_at'])->groupBy(fn ($p) => $p->paid_at->format('Y-m'));
        $d['monthLabels'] = $months->map(fn ($m) => $m->format('M Y'))->all();
        $d['monthValues'] = $months->map(fn ($m) => (float) ($byMonth[$m->format('Y-m')] ?? collect())->sum('amount'))->all();

        $accounts = collect();
        foreach ($types as $type) {
            $class = $type === 'student' ? Student::class : Trainee::class;
            $class::withSum('charges as charged', 'amount')->withSum('payments as paid', 'amount')->get()
                ->each(fn ($a) => $accounts->push([
                    'type' => $type, 'id' => $a->id, 'name' => $a->full_name, 'balance' => $a->charged - $a->paid,
                ]));
        }
        $d['withBalance'] = $accounts->where('balance', '>', 0)->count();
        $d['topBalances'] = $accounts->where('balance', '>', 0)->sortByDesc('balance')->take(6);

        $d['announcements'] = Announcement::visibleTo($user)->latest()->take(4)->get();

        return view('dashboard.staff', ['d' => $d]);
    }

    private function schoolYears(string $currentYear): Collection
    {
        $years = Enrollment::distinct()->pluck('school_year')->push($currentYear)
            ->filter(fn ($year) => preg_match('/^(\d{4})-(\d{4})$/D', $year, $parts)
                && (int) $parts[2] === (int) $parts[1] + 1);

        // Driving and payment records can predate the first SHS enrollment.
        foreach ([CourseEnrollment::class => 'enrolled_at', TrainingSession::class => 'session_date', Payment::class => 'paid_at'] as $model => $column) {
            $bounds = $model::selectRaw("min({$column}) as earliest, max({$column}) as latest")->first();
            if ($bounds->earliest) {
                $first = Carbon::parse($bounds->earliest)->subMonthsNoOverflow(5)->year;
                $last = Carbon::parse($bounds->latest)->subMonthsNoOverflow(5)->year;
                foreach (range($first, $last) as $year) {
                    $years->push($year.'-'.($year + 1));
                }
            }
        }

        return $years->unique()->sortDesc()->values();
    }

    private function attendanceToday(): array
    {
        $date = today()->toDateString();
        $records = StudentAttendance::whereDate('student_attendances.date', $date);
        $studentsByStatus = (clone $records)->join('enrollments', 'enrollments.id', '=', 'student_attendances.enrollment_id')
            ->selectRaw('student_attendances.status, count(distinct enrollments.student_id) as total')
            ->groupBy('student_attendances.status')->pluck('total', 'status');
        $marks = (clone $records)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $attended = ($marks['present'] ?? 0) + ($marks['late'] ?? 0);
        $marked = $attended + ($marks['absent'] ?? 0);
        $recorded = $records->get(['class_schedule_id', 'enrollment_id'])->groupBy('class_schedule_id');
        $schedules = ClassSchedule::with(['subject', 'section.enrollments' => fn ($query) => $query
            ->where('status', 'enrolled')->where('school_year', Options::schoolYear())])
            ->where('day', today()->format('l'))->get();
        $pending = $schedules->filter(function ($schedule) use ($recorded) {
            $expected = $schedule->section->enrollments->where('semester', $schedule->subject->semester)->pluck('id');
            $markedIds = $recorded->get($schedule->id, collect())->pluck('enrollment_id');

            return $expected->diff($markedIds)->isNotEmpty();
        })->count();

        return [
            'present' => $studentsByStatus['present'] ?? 0,
            'absent' => $studentsByStatus['absent'] ?? 0,
            'rate' => $marked ? round(100 * $attended / $marked, 1) : null,
            'pending' => $pending,
        ];
    }
}
