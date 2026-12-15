<?php

namespace App\Http\Controllers;

use App\Support\Options;
use App\Models\ClassSchedule;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Instructor;
use App\Models\Room;
use App\Models\TrainingSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DrivingRecordsController extends Controller
{
    private function check(bool $condition, string $field, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }

    public function index(Request $request)
    {
        $enrollments = CourseEnrollment::with('course', 'trainee')
            ->when($request->query('view') === 'assessments', fn ($query) => $query->with('creditedSessions'))
            ->orderByDesc('id')->get()->keyBy('id');

        return view('driving.records', [
            'courses' => Course::where('code', 'TDC')->get(),
            'instructors' => Instructor::orderBy('id')->get()->keyBy('id'),
            'rooms' => Room::orderBy('code')->get(['id', 'code', 'name', 'capacity', 'status'])->keyBy('id'),
            'enrollments' => $enrollments,
            'batches' => DB::table('tdc_batches')->orderByDesc('id')->get(),
            'members' => DB::table('tdc_memberships')->get()->groupBy('batch_id'),
            'lectures' => DB::table('tdc_lectures')->orderByDesc('session_date')->get()->groupBy('batch_id'),
            'attempts' => DB::table('driving_assessments')->orderByDesc('id')->get(),
            'certificates' => DB::table('driving_certificates')->orderByDesc('id')->get(),
            'events' => DB::table('certificate_events')->join('users', 'users.id', '=', 'certificate_events.user_id')
                ->select('certificate_events.*', 'users.name')->orderByDesc('certificate_events.id')->get()->groupBy('certificate_id'),
        ]);
    }

    public function batch(Request $request)
    {
        $data = $request->validate(['code' => 'required|string|max:100|unique:tdc_batches', 'capacity' => 'required|integer|min:1|max:65535', 'instructor_id' => 'required|exists:instructors,id', 'course_id' => 'required|exists:courses,id']);
        $this->check(strtoupper(Course::findOrFail($data['course_id'])->code) === 'TDC', 'course_id', 'Select a theoretical driving course.');
        DB::table('tdc_batches')->insert($data);

        return back()->with('success', 'Batch created.');
    }

    public function member(Request $request, int $batch)
    {
        $data = $request->validate(['course_enrollment_id' => 'required|integer']);
        DB::transaction(function () use ($batch, $data) {
            TrainingSession::lockBookingChanges();
            $group = DB::table('tdc_batches')->where('id', $batch)->lockForUpdate()->firstOrFail();
            $enrollment = CourseEnrollment::lockForUpdate()->findOrFail($data['course_enrollment_id']);
            $members = DB::table('tdc_memberships')->where('batch_id', $batch);
            $this->check($enrollment->status === 'ongoing' && $enrollment->course_id == $group->course_id && ! $enrollment->isPractical(), 'course_enrollment_id', 'Select an ongoing TDC enrollment for this course.');
            $this->check(! (clone $members)->where('course_enrollment_id', $enrollment->id)->exists(), 'course_enrollment_id', 'Already in this batch.');
            $this->check($members->count() < $group->capacity, 'capacity', 'Batch is full.');
            foreach (DB::table('tdc_lectures')->where('batch_id', $batch)->whereDate('session_date', '>=', Options::today())->get() as $lecture) {
                if ($lecture->session_date.' '.$lecture->start_time <= now()->toDateTimeString()) {
                    continue;
                }
                $slot = $this->slot((array) $lecture, $group);
                $errors = TrainingSession::bookingConflicts($slot + $data);
                // The instructor is already reserved by the other attendees of this lecture.
                unset($errors['instructor_id']);
                if ($errors) {
                    throw ValidationException::withMessages($errors);
                }
                TrainingSession::create($slot + $data + ['lecture_id' => $lecture->id, 'status' => 'scheduled']);
            }
            $members->insert(['batch_id' => $batch] + $data);
        }, 3);

        return back()->with('success', 'Enrollment added to batch.')->with('active_batch', $batch);
    }

    public function capacity(Request $request, int $batch)
    {
        $capacity = $request->validate(['capacity' => 'required|integer|min:1|max:65535'])['capacity'];
        DB::transaction(function () use ($batch, $capacity) {
            DB::table('tdc_batches')->where('id', $batch)->lockForUpdate()->firstOrFail();
            $count = DB::table('tdc_memberships')->where('batch_id', $batch)->count();
            $smallRoom = DB::table('tdc_lectures')->join('rooms', 'rooms.id', '=', 'tdc_lectures.room_id')
                ->where('batch_id', $batch)->whereDate('session_date', '>=', Options::today())->where('rooms.capacity', '<', $capacity)->exists();
            $this->check($capacity >= $count && ! $smallRoom, 'capacity', 'Capacity must fit current members and upcoming classrooms.');
            DB::table('tdc_batches')->where('id', $batch)->update(['capacity' => $capacity]);
        });

        return back()->with('success', 'Batch capacity updated.')->with('active_batch', $batch);
    }

    private function slot(array $lecture, object $batch): array
    {
        return ['session_date' => $lecture['session_date'], 'start_time' => substr($lecture['start_time'], 0, 5),
            'end_time' => substr($lecture['end_time'], 0, 5), 'instructor_id' => $batch->instructor_id];
    }

    public function lecture(Request $request, int $batch)
    {
        $data = $request->validate(['room_id' => 'required|integer', 'session_date' => 'required|date_format:Y-m-d', 'start_time' => 'required|date_format:H:i', 'end_time' => 'required|date_format:H:i|after:start_time']);
        DB::transaction(function () use ($batch, $data) {
            TrainingSession::lockBookingChanges();
            $group = DB::table('tdc_batches')->where('id', $batch)->lockForUpdate()->firstOrFail();
            $room = Room::lockForUpdate()->findOrFail($data['room_id']);
            $this->check($room->status === 'available' && $room->capacity >= $group->capacity, 'room_id', 'Choose an available room large enough for the batch.');
            $slot = $this->slot($data, $group);
            $issues = TrainingSession::eligibilityIssues(Instructor::findOrFail($group->instructor_id), null, false, $data['session_date']);
            if ($issues) {
                throw ValidationException::withMessages($issues);
            }
            $overlap = fn ($q) => $q->whereTime('start_time', '<', $data['end_time'].':00')->whereTime('end_time', '>', $data['start_time'].':00');
            $occupied = $overlap(DB::table('tdc_lectures')->where('room_id', $room->id)->where('session_date', $data['session_date']))->exists();
            $academic = ClassSchedule::where('day', date('l', strtotime($data['session_date'])))->where(fn ($q) => $q->where('room_id', $room->id)->orWhere(fn ($legacy) => $legacy->whereNull('room_id')->whereIn('room', [$room->code, $room->name])))
                ->where(fn ($q) => $q->whereNull('academic_term_id')->orWhereHas('academicTerm', fn ($term) => $term->where(fn ($t) => $t->whereNull('start_date')->orWhere('start_date', '<=', $data['session_date']))->where(fn ($t) => $t->whereNull('end_date')->orWhere('end_date', '>=', $data['session_date']))));
            $this->check(! $occupied && ! $overlap($academic)->exists(), 'room_id', 'The classroom is booked during this interval.');
            $ids = DB::table('tdc_memberships')->where('batch_id', $batch)->pluck('course_enrollment_id');
            $this->check($ids->isNotEmpty(), 'batch', 'Add enrolled trainees before scheduling.');
            foreach ($ids as $id) {
                $this->check(CourseEnrollment::whereKey($id)->where('status', 'ongoing')->exists(), 'batch', 'A batch member no longer has an ongoing enrollment.');
                $errors = TrainingSession::bookingConflicts($slot + ['course_enrollment_id' => $id]);
                if ($errors) {
                    throw ValidationException::withMessages($errors);
                }
            }
            $lecture = DB::table('tdc_lectures')->insertGetId(['batch_id' => $batch] + $data);
            foreach ($ids as $id) {
                TrainingSession::create($slot + ['course_enrollment_id' => $id, 'lecture_id' => $lecture, 'status' => 'scheduled']);
            }
        }, 3);

        return back()->with('success', 'Lecture scheduled for all batch members.')->with('active_batch', $batch);
    }

    public function assessment(Request $request)
    {
        $data = $request->validate(['course_enrollment_id' => 'required|integer', 'exam_date' => 'required|date_format:Y-m-d|before_or_equal:'.Options::today()->toDateString(), 'maximum' => 'required|integer|min:1|max:1000000', 'score' => 'required|integer|min:0|lte:maximum', 'result' => 'required|in:passed,failed', 'corrects_id' => 'nullable|integer', 'reason' => 'nullable|required_with:corrects_id|string|max:255']);
        DB::transaction(function () use ($request, $data) {
            $enrollment = CourseEnrollment::lockForUpdate()->findOrFail($data['course_enrollment_id']);
            $kind = $enrollment->isPractical() ? 'pdc' : 'tdc';
            $this->check($kind === 'pdc' || strtoupper($enrollment->course->code) === 'TDC', 'course_enrollment_id', 'Choose a TDC or PDC enrollment.');
            $earliest = $enrollment->earliestAssessmentDate();
            $this->check($earliest !== null, 'course_enrollment_id', 'Complete the required training hours and verify attendance before recording an assessment.');
            $this->check($data['exam_date'] >= $earliest, 'exam_date', 'The assessment date must be on or after '.$earliest.', when the required training hours were completed.');
            if ($original = $data['corrects_id'] ?? null) {
                $prior = DB::table('driving_assessments')->where('course_enrollment_id', $enrollment->id)->find($original);
                $this->check($prior && ! DB::table('driving_assessments')->where('corrects_id', $original)->exists(), 'corrects_id', 'Select the latest revision for this enrollment.');
                $this->check(! DB::table('driving_certificates')->where('assessment_id', $original)->where('status', 'issued')->exists(), 'corrects_id', 'Void the linked certificate before correcting its assessment.');
            }
            $threshold = isset($prior) ? $prior->passing_percent : config("driving.{$kind}_passing_percent");
            if ($threshold !== null) {
                $this->check(filter_var($threshold, FILTER_VALIDATE_INT) !== false && $threshold >= 0 && $threshold <= 100, 'result', 'Configured passing percentage requires review.');
                $this->check(($data['score'] * 100 >= $data['maximum'] * $threshold) === ($data['result'] === 'passed'), 'result', 'Result differs from the configured passing criterion.');
            }
            DB::table('driving_assessments')->insert($data + ['passing_percent' => $threshold, 'recorded_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        }, 3);

        return back()->with('success', 'Assessment recorded.');
    }

    public function issue(Request $request)
    {
        $data = $request->validate(['course_enrollment_id' => 'required|integer', 'number' => 'required|string|max:100|unique:driving_certificates', 'issued_on' => 'required|date_format:Y-m-d|before_or_equal:'.Options::today()->toDateString()]);
        DB::transaction(function () use ($request, $data) {
            $enrollment = CourseEnrollment::lockForUpdate()->findOrFail($data['course_enrollment_id']);
            $this->check($enrollment->status === 'completed' && $enrollment->remaining_minutes === 0, 'course_enrollment_id', 'Verified hours and enrollment completion are required.');
            $attempt = DB::table('driving_assessments as a')->where('course_enrollment_id', $enrollment->id)
                ->whereNotExists(fn ($q) => $q->from('driving_assessments as revisions')->whereColumn('revisions.corrects_id', 'a.id'))
                ->orderByDesc('exam_date')->orderByDesc('id')->first();
            $this->check($attempt && $attempt->result === 'passed' && $attempt->exam_date <= $data['issued_on'], 'issued_on', 'A passing final assessment dated on or before issuance is required.');
            $this->check($enrollment->hadRequiredHoursFor($attempt), 'course_enrollment_id', 'This assessment predates completion or verification of the required training hours. A new passing assessment is required.');
            $this->check(! DB::table('driving_certificates')->where('course_enrollment_id', $enrollment->id)->where('status', 'issued')->exists(), 'number', 'Void the existing certificate before reissuing.');
            DB::table('driving_certificates')->insert($data + ['assessment_id' => $attempt->id, 'issued_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        }, 3);

        return back()->with('success', 'Certificate recorded.');
    }

    public function event(Request $request, int $certificate)
    {
        $data = $request->validate(['action' => 'required|in:void,pending,encoded,requires_correction', 'reason' => 'required|string|max:255', 'effective_on' => 'required|date_format:Y-m-d|before_or_equal:'.Options::today()->toDateString()]);
        DB::transaction(function () use ($request, $certificate, $data) {
            $row = DB::table('driving_certificates')->where('id', $certificate)->lockForUpdate()->firstOrFail();
            $this->check($row->status === 'issued', 'action', 'This certificate has been voided.');
            $this->check($data['effective_on'] >= $row->issued_on, 'effective_on', 'The action must be dated on or after issuance.');
            DB::table('certificate_events')->insert($data + ['certificate_id' => $certificate, 'user_id' => $request->user()->id, 'recorded_at' => now()]);
            DB::table('driving_certificates')->where('id',$certificate)->update(($data['action'] === 'void' ? ['status' => 'void'] : ['ltms_status' => $data['action']]) + ['updated_at' => now()]);
        });

        return back()->with('success','Certificate history updated.');
    }
}
