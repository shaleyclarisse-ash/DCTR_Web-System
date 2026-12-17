<?php

namespace App\Http\Controllers;

use App\Models\AcademicTerm;
use App\Models\Announcement;
use App\Models\ClassSchedule;
use App\Models\Grade;
use App\Models\TrainingSession;
use App\Support\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Self-service pages for students, trainees, teachers and instructors. */
class PortalController extends Controller
{
    public function scheduleNotices(Request $request)
    {
        $notices = DB::table('schedule_notices')->where('user_id', $request->user()->id)->latest('id')->paginate(20);
        return view('portal.schedule-notices', compact('notices'));
    }

    private function sortByDay($schedules)
    {
        return $schedules->sortBy(fn ($s) => [array_search($s->day, Options::DAYS), $s->start_time])->values();
    }

    public function student($page = 'dashboard')
    {
        $user = auth()->user();
        $student = $user->student;
        abort_unless($student, 404, 'No student record is linked to this account.');

        $current = $student->currentEnrollment()->with('section')->first();
        $enrollment = $current;
        $history = $student->enrollments()->with('section')
            ->orderByDesc(AcademicTerm::select('school_year')->whereColumn('academic_terms.id', 'enrollments.academic_term_id'))
            ->orderByDesc(AcademicTerm::select('semester')->whereColumn('academic_terms.id', 'enrollments.academic_term_id'));
        if (in_array($page, ['grades', 'schedule']) && request()->filled('academic_term_id')) {
            $termId = request()->validate(['academic_term_id' => 'required|integer'])['academic_term_id'];
            $enrollment = (clone $history)->where('academic_term_id', $termId)->firstOrFail();
        } elseif (! $enrollment && $page !== 'schedule') {
            $enrollment = (clone $history)->first();
        }
        $announcements = Announcement::visibleTo($user)->latest()->latest('id');
        $marks = $enrollment && $page === 'grades'
            ? Grade::with('subject')->where('enrollment_id', $enrollment->id)->get()
            : collect();

        return view('portal.student', [
            'student' => $student,
            'enrollment' => $enrollment,
            'terms' => in_array($page, ['grades', 'schedule']) ? $history->get()->pluck('academicTerm.label', 'academic_term_id') : collect(),
            'schedule' => $enrollment && $page === 'schedule'
                ? $this->sortByDay(ClassSchedule::with('subject', 'teacher')->where('section_id', $enrollment->section_id)
                    ->forTerm($enrollment->academicTerm)->get())
                : collect(),
            'grades' => $marks->whereIn('period', Grade::TERM_PERIODS)->groupBy('subject_id'),
            'archived' => $marks->whereIn('period', Grade::QUARTERS)->groupBy('subject_id'),
            'payments' => $page === 'payments'
                ? $student->payments()->latest('paid_at')->take(8)->get()
                : collect(),
            'announcements' => match ($page) {
                'announcements' => $announcements->paginate(8),
                'dashboard' => $announcements->take(4)->get(),
                default => collect(),
            },
            'page' => $page,
        ]);
    }

    public function studentAnnouncements()
    {
        return $this->student('announcements');
    }

    public function studentSchedule()
    {
        return $this->student('schedule');
    }

    public function studentGrades()
    {
        return $this->student('grades');
    }

    public function studentPayments()
    {
        return $this->student('payments');
    }

    public function trainee($page = 'dashboard')
    {
        $user = auth()->user();
        $trainee = $user->trainee;
        abort_unless($trainee, 404, 'No trainee record is linked to this account.');

        $enrollments = $trainee->courseEnrollments()->with('course')->withCount('completedSessions')->get();
        $ids = $enrollments->pluck('id');

        return view('portal.trainee', [
            'trainee' => $trainee,
            'enrollments' => $enrollments,
            'upcoming' => TrainingSession::with('courseEnrollment.course', 'instructor', 'vehicle')->whereIn('course_enrollment_id', $ids)
                ->where('status', 'scheduled')->whereDate('session_date', '>=', Options::today())->orderBy('session_date')->orderBy('start_time')->get(),
            'history' => TrainingSession::with('courseEnrollment.course', 'instructor')->whereIn('course_enrollment_id', $ids)
                ->where(fn ($sessions) => $sessions->where('status', '!=', 'scheduled')->orWhereNotNull('attendance'))
                ->latest('session_date')->latest('id')->when($page === 'records', fn ($sessions) => $sessions->paginate(20), fn ($sessions) => $sessions->take(10)->get()),
            'payments' => $trainee->payments()->latest('paid_at')->take(8)->get(),
            'announcements' => Announcement::visibleTo($user)->latest()->take(4)->get(),
            'page' => $page,
        ]);
    }

    public function traineeAnnouncements()
    {
        return $this->trainee('announcements');
    }

    public function traineeSessions()
    {
        return $this->trainee('sessions');
    }

    public function traineeRecords()
    {
        return $this->trainee('records');
    }

    public function traineePayments()
    {
        return $this->trainee('payments');
    }

    public function teacher()
    {
        $user = auth()->user();

        return view('portal.teacher', [
            'schedule' => $this->sortByDay(ClassSchedule::with('section', 'subject')->where('teacher_id', $user->id)->when(AcademicTerm::active(), fn ($q, $term) => $q->forTerm($term))->get()),
            'announcements' => Announcement::visibleTo($user)->latest()->take(4)->get(),
        ]);
    }

    public function instructor()
    {
        $user = auth()->user();
        $instructor = $user->instructor;
        abort_unless($instructor, 404, 'No instructor profile is linked to this account. Ask the administrator to link it.');

        $sessions = $instructor->sessions()->with('courseEnrollment.trainee', 'courseEnrollment.course', 'vehicle');
        $past = (clone $sessions)->whereDate('session_date', '<', Options::today())
            ->latest('session_date')->latest('start_time')->latest('id');

        return view('portal.instructor', [
            'instructor' => $instructor,
            'needsUpdate' => (clone $past)->where(fn ($q) => $q->where(fn ($scheduled) => $scheduled->where('status','scheduled')->whereNull('attendance'))
                ->orWhere(fn ($missing) => $missing->where('status','completed')->whereNull('actual_minutes')->where(fn ($att) => $att->whereNull('attendance')->orWhere('attendance','present'))))->paginate(10, pageName: 'pending')->withQueryString(),
            'recent' => $past->where(fn ($query) => $query->where('status', '!=', 'scheduled')->orWhereNotNull('attendance'))
                ->paginate(10, pageName: 'history')->withQueryString(),
            'today' => (clone $sessions)->whereDate('session_date', Options::today())->orderBy('start_time')->get(),
            'upcoming' => $sessions->where('status', 'scheduled')
                ->whereDate('session_date', '>', Options::today())->whereDate('session_date', '<=', Options::today()->addDays(14))
                ->orderBy('session_date')->orderBy('start_time')->get(),
            'announcements' => Announcement::visibleTo($user)->latest()->take(4)->get(),
        ]);
    }

    /** Instructors record attendance, result and score of their own sessions. */
    public function updateSession(Request $request, $id)
    {
        $user = $request->user();
        abort_unless($user->hasRole('instructor') && $user->instructor, 403);

        $data = $request->validate([
            'status' => 'required|in:scheduled,completed,cancelled,no_show',
            'attendance' => 'nullable|in:present,absent',
            'actual_minutes' => 'nullable|integer|min:0|max:1439',
            'score' => 'nullable|integer|between:0,100',
            'remarks' => 'nullable|string|max:255',
        ]);

        $done = DB::transaction(function () use ($user, $id, $data) {
            TrainingSession::lockBookingChanges();
            $session = TrainingSession::lockForUpdate()->findOrFail($id);
            abort_unless((int) $session->instructor_id === (int) $user->instructor->id, 403);
            abort_if($session->session_date->gt(Options::today()), 403, 'Attendance can be recorded on or after the session date.');

            if ($session->status === 'cancelled' && $data['status'] !== 'cancelled') {
                $errors = TrainingSession::bookingConflicts([
                    'session_date' => $session->session_date->toDateString(),
                    'start_time' => substr($session->start_time, 0, 5),
                    'end_time' => substr($session->end_time, 0, 5),
                    'instructor_id' => $session->instructor_id,
                    'vehicle_id' => $session->vehicle_id,
                    'course_enrollment_id' => $session->course_enrollment_id,
                ], $session->id);

                $errors += $session->assignmentIssues();
                if ($errors) {
                    throw ValidationException::withMessages(['status' => array_values($errors)]);
                }
            }

            $session->fill($data);
            if ($session->isDirty('attendance')) {
                $session->attendance_verified_at = null;
                $session->attendance_verified_by = null;
            }
            $session->save();

            return $session->refreshEnrollmentStatus();
        }, 3);

        return back()->with('success', 'Session updated.'.($done ? ' The trainee has fulfilled the required training hours.' : ''));
    }
}
