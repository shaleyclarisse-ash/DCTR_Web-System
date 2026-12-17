<?php

namespace App\Http\Controllers;

use App\Models\AcademicTerm;
use App\Models\Announcement;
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
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        return match ($user->role) {
            'school_head' => redirect()->route('grading.review'),
            'auditor' => redirect()->route('audit.index'),
            'student' => redirect()->route('portal.student'),
            'trainee' => redirect()->route('portal.trainee'),
            'teacher' => redirect()->route('portal.teacher'),
            'instructor' => redirect()->route('portal.instructor'),
            'registrar' => redirect()->route('registrar.index'),
            'cashier' => redirect()->route('cashier.dashboard'),
            default => $this->staff($user),
        };
    }

    /** Administrative dashboard (admin sees both departments, staff see their own). */
    private function staff($user)
    {
        $showShs = in_array($user->role, ['admin', 'shs_staff']);
        $showDriving = in_array($user->role, ['admin', 'driving_staff']);
        $types = collect([$showShs ? 'student' : null, $showDriving ? 'trainee' : null])->filter()->values()->all();

        $active = $showShs ? AcademicTerm::active() : null;
        $selectedTerm = $active;
        $currentYear = $active?->school_year ?? Options::schoolYear();
        $schoolYear = null;
        $financeDates = null;
        $drivingDates = null;
        $d = ['showShs' => $showShs, 'showDriving' => $showDriving];
        if ($user->hasRole('admin')) {
            $id = request()->validate(['academic_term_id' => 'nullable|integer|exists:academic_terms,id'])['academic_term_id'] ?? null;
            $selectedTerm = $id ? AcademicTerm::findOrFail($id) : (request()->has('school_year') ? null : $active);
            $d['termId'] = $selectedTerm?->id;
            $d['terms'] = AcademicTerm::choices();
            $years = AcademicTerm::distinct()->pluck('school_year')->push($currentYear)->unique()->sortDesc()->values();
            $requested = $selectedTerm?->school_year ?? request()->input('school_year', $currentYear);
            $schoolYear = $requested === 'all' ? null : ($years->containsStrict($requested) ? $requested : $currentYear);
            $d['schoolYears'] = $years;
            $d['schoolYear'] = $schoolYear;
            $filters = request()->validate([
                'driving_month' => 'nullable|date_format:Y-m',
                'finance_year' => 'nullable|string',
            ]);
            $d['drivingMonth'] = $filters['driving_month'] ?? null;
            if ($d['drivingMonth']) {
                $month = Carbon::createFromFormat('!Y-m', $d['drivingMonth']);
                $drivingDates = [$month->toDateString(), $month->endOfMonth()->toDateTimeString()];
            }
            $d['financeYears'] = $this->financeYears($currentYear);
            $financeYear = $filters['finance_year'] ?? $currentYear;
            $d['financeYear'] = $financeYear === 'all' ? null : ($d['financeYears']->containsStrict($financeYear) ? $financeYear : $currentYear);
            if ($d['financeYear'] !== null) {
                $start = Carbon::createMidnightDate((int) substr($d['financeYear'], 0, 4), 6, 1);
                $financeDates = [$start->toDateString(), $start->copy()->addYear()->subSecond()->toDateTimeString()];
            }
            $d['attendanceToday'] = $this->attendanceToday($active);
        }

        // ---------------- Senior High School ----------------
        if ($showShs) {
            $inYear = fn ($query) => $selectedTerm ? $query->where('academic_term_id', $selectedTerm->id) : $query->forSchoolYear($schoolYear);
            $filterShs = $selectedTerm || $schoolYear;
            $enrollments = Enrollment::when($filterShs, $inYear);
            $d['students'] = $user->hasRole('admin') ? (clone $enrollments)->distinct()->count('student_id') : Student::where('status', 'active')->count();
            $enrollmentYear = $user->hasRole('admin') ? $schoolYear : $currentYear;
            $d['enrolled'] = Enrollment::where('status', 'enrolled')
                ->when($selectedTerm, fn ($q) => $q->where('academic_term_id', $selectedTerm->id), fn ($q) => $q->when($enrollmentYear, fn ($q) => $q->forSchoolYear($enrollmentYear)))->count();

            if ($user->hasRole('admin')) {
                $d['byStrand'] = $enrollments
                    ->join('sections', 'sections.id', '=', 'enrollments.section_id')
                    ->join('students', 'students.id', '=', 'enrollments.student_id')
                    ->selectRaw('coalesce(sections.strand, students.strand, ?) as label, count(distinct students.id) as total', ['Unassigned'])
                    ->groupBy('label')->pluck('total', 'label');
            } else {
                $d['byStrand'] = Student::where('status', 'active')->selectRaw('coalesce(strand, ?) as label, count(*) as total', ['Unassigned'])
                    ->groupBy('strand')->pluck('total', 'label');
            }

            $d['shsAttendance'] = StudentAttendance::when($filterShs, fn ($query) => $query->whereHas('enrollment', $inYear))
                ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

            $d['avgBySubject'] = Grade::join('subjects', 'subjects.id', '=', 'grades.subject_id')
                ->whereIn('grades.period', Grade::TERM_PERIODS)
                ->when($filterShs, fn ($query) => $query->whereHas('enrollment', $inYear))
                ->selectRaw('subjects.code as label, round(avg(grades.grade), 1) as average')
                ->groupBy('subjects.code')->pluck('average', 'label');

            // students whose average is below the passing grade (75) may need academic assistance
            $termGrades = fn ($query) => $query->whereIn('grades.period', Grade::TERM_PERIODS);
            $d['atRisk'] = Enrollment::with('student', 'section')->where('status', 'enrolled')
                ->when($filterShs, $inYear)
                ->whereHas('grades', $termGrades)->withAvg(['grades' => $termGrades], 'grade')->get()
                ->filter(fn ($e) => $e->grades_avg_grade < 75)->sortBy('grades_avg_grade')->take(6);
        }

        // ---------------- Driving School ----------------
        if ($showDriving) {
            $enrolledInPeriod = fn ($query) => $query->whereBetween('enrolled_at', $drivingDates);
            $courses = CourseEnrollment::when($drivingDates, $enrolledInPeriod);
            $d['trainees'] = $user->hasRole('admin') ? (clone $courses)->distinct()->count('trainee_id') : Trainee::where('status', 'active')->count();
            $d['ongoing'] = (clone $courses)->where('status', 'ongoing')->count();
            $d['instructors'] = Instructor::where('status', 'active')->count();
            $d['vehicles'] = Vehicle::where('status', 'available')->count();
            $d['vehicleTotal'] = Vehicle::count();
            $d['vehiclesToday'] = TrainingSession::whereDate('session_date', Options::today())->where('status', '!=', 'cancelled')
                ->whereNotNull('vehicle_id')->distinct()->count('vehicle_id');

            $d['byCourse'] = (clone $courses)->join('courses', 'courses.id', '=', 'course_enrollments.course_id')
                ->selectRaw('courses.code as label, count(*) as total')->groupBy('courses.code')->pluck('total', 'label');

            $d['sessionStatus'] = TrainingSession::when($drivingDates, fn ($query) => $query->whereBetween('session_date', $drivingDates))
                ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

            $d['upcoming'] = TrainingSession::with('courseEnrollment.trainee', 'courseEnrollment.course', 'instructor', 'vehicle')
                ->where('status', 'scheduled')->whereBetween('session_date', [Options::today(), Options::today()->addDays(7)])
                ->orderBy('session_date')->orderBy('start_time')->take(8)->get();

            $d['progress'] = $courses->with('trainee', 'course')
                ->withSum(['sessions as credited_minutes' => fn ($sessions) => $sessions->credited()], 'actual_minutes')
                ->where('status', 'ongoing')->latest('id')->take(6)->get();
        }

        // ---------------- Finance (limited to the department) ----------------
        $payments = Payment::posted()->whereIn('payable_type', $types);
        $payments->when($financeDates, fn ($query) => $query->whereBetween('paid_at', $financeDates));
        $d['collected'] = (float) (clone $payments)->sum('amount');

        $refunds=\Illuminate\Support\Facades\DB::table('payment_events as e')->join('payments as p','p.id','=','e.payment_id')
            ->where('e.kind','refund')->whereIn('p.payable_type',$types)->when($financeDates,fn($q)=>$q->whereBetween('e.action_date',$financeDates))
            ->get(['action_date','centavos']);
        $d['collected'] -= $refunds->sum('centavos')/100;
        $refundMonths=$refunds->groupBy(fn($r)=>substr($r->action_date,0,7));
        $firstMonth = $financeDates ? Carbon::parse($financeDates[0]) : Options::today()->startOfMonth()->subMonths(5);
        $months = collect(range(0, $financeDates ? 11 : 5))->map(fn ($i) => $firstMonth->copy()->addMonths($i));
        $byMonth = $payments->where('paid_at', '>=', $firstMonth->toDateString())
            ->get(['amount', 'paid_at'])->groupBy(fn ($p) => $p->paid_at->format('Y-m'));
        $d['monthLabels'] = $months->map(fn ($m) => $m->format('M Y'))->all();
        $d['monthValues'] = $months->map(fn ($m) => (float) ($byMonth[$m->format('Y-m')] ?? collect())->sum('amount')-($refundMonths[$m->format('Y-m')] ?? collect())->sum('centavos')/100)->all();

        $d += $this->outstandingBalances($types);

        $d['announcements'] = Announcement::visibleTo($user)->latest()->take(4)->get();

        return view('dashboard.staff', ['d' => $d]);
    }

    private function outstandingBalances(array $types): array
    {
        // Sum signed allocations first so installments and refunds never duplicate a charge.
        $allocations = DB::table('payment_allocations')
            ->selectRaw('charge_id, sum(centavos) as applied')
            ->groupBy('charge_id');
        $totalCents = 0;
        $count = 0;
        $top = collect();

        foreach ($types as $type) {
            $balances = DB::table('charges as c')
                ->leftJoinSub($allocations, 'a', 'a.charge_id', '=', 'c.id')
                ->where('c.payable_type', $type)
                ->selectRaw('c.payable_id, sum(round(c.amount * 100, 0) - coalesce(a.applied, 0)) as balance_cents')
                ->groupBy('c.payable_id');

            // Count all current owners with a balance, but load only the six largest per department.
            $owners = $type === 'student' ? Student::query() : Trainee::query();
            $table = $owners->getModel()->getTable();
            $rows = $owners->joinSub($balances, 'b', 'b.payable_id', '=', "$table.id")
                ->where('b.balance_cents', '>', 0)
                ->select("$table.*", 'b.balance_cents')
                ->selectRaw('count(*) over () as owing_count, sum(b.balance_cents) over () as owing_cents')
                ->orderByDesc('b.balance_cents')->orderBy("$table.id")->limit(6)->get();

            $totalCents += (int) $rows->first()?->owing_cents;
            $count += (int) $rows->first()?->owing_count;
            foreach ($rows as $owner) {
                $top->push([
                    'type' => $type, 'id' => $owner->id, 'name' => $owner->full_name,
                    'balance' => (int) $owner->balance_cents / 100,
                ]);
            }
        }

        return [
            'outstanding' => $totalCents / 100,
            'withBalance' => $count,
            'topBalances' => $top->sortByDesc('balance')->take(6),
        ];
    }

    private function financeYears(string $currentYear): Collection
    {
        $years = collect([$currentYear]);
        foreach (['payments' => 'paid_at', 'payment_events' => 'action_date'] as $table => $column) {
            $bounds = \Illuminate\Support\Facades\DB::table($table)->selectRaw("min({$column}) as earliest, max({$column}) as latest")->first();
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

    private function attendanceToday(?AcademicTerm $active): array
    {
        $date = Options::today()->toDateString();
        $records = StudentAttendance::whereDate('student_attendances.date', $date);
        $studentsByStatus = (clone $records)->join('enrollments', 'enrollments.id', '=', 'student_attendances.enrollment_id')
            ->selectRaw('student_attendances.status, count(distinct enrollments.student_id) as total')
            ->groupBy('student_attendances.status')->pluck('total', 'status');
        $marks = (clone $records)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $attended = ($marks['present'] ?? 0) + ($marks['late'] ?? 0);
        $marked = $attended + ($marks['absent'] ?? 0);
        $recorded = $records->get(['class_schedule_id', 'enrollment_id'])->groupBy('class_schedule_id');
        $schedules = ClassSchedule::with(['subject', 'section.enrollments' => fn ($query) => $query
            ->where('status', 'enrolled')->when($active, fn ($q) => $q->where('academic_term_id', $active->id), fn ($q) => $q->forSchoolYear(Options::schoolYear()))])
            ->when($active, fn ($q) => $q->forTerm($active))
            ->where('day', Options::today()->format('l'))->get();
        $pending = $schedules->filter(function ($schedule) use ($recorded) {
            $expected = $schedule->section->enrollments->where('semester', $schedule->subject->semester)
                ->when($schedule->academic_term_id, fn ($rows, $id) => $rows->where('academic_term_id', $id))->pluck('id');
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
