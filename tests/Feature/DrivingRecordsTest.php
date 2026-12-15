<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Instructor;
use App\Models\Room;
use App\Models\Trainee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DrivingRecordsTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create(['role' => $role, 'name' => $role, 'email' => fake()->unique()->safeEmail(), 'password' => 'test-password', 'is_active' => true]);
    }

    public function test_batch_register_shows_the_selected_roster_and_classroom_capacity(): void
    {
        $this->actingAs($this->user('admin'));
        $page = route('driving-records.index');
        $this->get($page)->assertOk()->assertSee('No TDC batches have been created');
        $course = Course::create(['code' => 'TDC', 'name' => 'Theoretical Driving Course']);
        $instructor = Instructor::create(['name' => 'Morgan Santos']);
        $data = ['course_id' => $course->id, 'capacity' => 10, 'instructor_id' => $instructor->id];
        $this->post(route('driving-records.batch'), $data + ['code' => 'TDC-001'])->assertSessionHasNoErrors();
        $batch = DB::table('tdc_batches')->sole()->id;
        $this->get($page)->assertSee('Add a member to schedule the first lecture.')->assertDontSee('Schedule lecture');
        $this->post(route('driving-records.batch'), $data + ['code' => 'TDC-002'])->assertSessionHasNoErrors();
        $trainee = Trainee::create(['first_name' => 'Alex', 'last_name' => 'Rivera']);
        $enrollment = $trainee->courseEnrollments()->create(['course_id' => $course->id, 'enrolled_at' => today()]);
        $this->post(route('driving-records.member', $batch), ['course_enrollment_id' => $enrollment->id])
            ->assertSessionHas('active_batch', $batch);
        Room::create(['code' => 'A', 'name' => 'Small room', 'capacity' => 5, 'status' => 'available']);
        $this->get($page)->assertOk()->assertSee('1 of 10 seats filled')->assertSee('Instructor · Morgan Santos')
            ->assertSee('Rivera, Alex')->assertSee('No available classroom fits')->assertDontSee('Schedule lecture');
        Room::create(['code' => 'B', 'name' => 'Lecture hall', 'capacity' => 10, 'status' => 'available']);
        $this->get($page)->assertOk()->assertSee('Lecture hall (10 seats)')->assertSee('Schedule lecture');
        $this->get($page.'?view=assessments')->assertOk()->assertSee('No enrollments are ready for assessment.');
        $this->get($page.'?view=certificates')->assertOk()->assertSee('Certificate register');
    }

    public function test_group_lecture_uses_individual_verified_attendance_and_blocks_overlaps(): void
    {
        $staff = $this->user('driving_staff');
        $trainer = $this->user('instructor');
        $instructor = Instructor::create(['user_id' => $trainer->id, 'name' => 'Trainer', 'accreditation_no' => 'ACC', 'accreditation_expires_on' => now()->addYear()->toDateString()]);
        $room = Room::create(['code' => 'A', 'name' => 'Lecture room', 'capacity' => 4, 'status' => 'available']);
        $course = Course::create(['code' => 'TDC', 'name' => 'Theory']);
        $this->actingAs($staff)->post(route('driving-records.batch'), ['course_id' => $course->id, 'code' => 'Group A', 'capacity' => 2, 'instructor_id' => $instructor->id])->assertSessionHasNoErrors();
        $batch = DB::table('tdc_batches')->value('id');
        foreach (['Ann', 'Bea'] as $name) {
            $trainee = Trainee::create(['first_name' => $name, 'last_name' => 'Learner']);
            $enrollment = $trainee->courseEnrollments()->create(['course_id' => $course->id, 'enrolled_at' => today()]);
            $this->post(route('driving-records.member', $batch), ['course_enrollment_id' => $enrollment->id])->assertSessionHasNoErrors();
        }
        $this->post(route('driving-records.member', $batch), ['course_enrollment_id' => $enrollment->id])->assertSessionHasErrors('course_enrollment_id');
        $slot = ['room_id' => $room->id, 'session_date' => today()->toDateString(), 'start_time' => '08:00', 'end_time' => '09:00'];
        $this->post(route('driving-records.lecture', $batch), $slot)->assertSessionHasNoErrors();
        $this->post(route('driving-records.lecture', $batch), $slot)->assertSessionHasErrors('room_id');
        $this->post(route('training-sessions.store'), $slot + ['instructor_id' => $instructor->id, 'course_enrollment_id' => $enrollment->id, 'status' => 'scheduled'])->assertSessionHasErrors('course_enrollment_id');
        $this->assertDatabaseCount('training_sessions', 2);
        $session = $enrollment->sessions()->sole();
        $this->actingAs($trainer)->put(route('portal.instructor.session', $session), ['status' => 'completed', 'attendance' => 'present', 'actual_minutes' => 45])->assertSessionHasNoErrors();
        $this->assertSame(0, $enrollment->completed_minutes);
        $registrar = $this->user('registrar');
        foreach ([1, 2] as $repeat) {
            $this->actingAs($registrar)->post(route('attendance.verify', ['driving', $session->id]))->assertSessionHasNoErrors();
        }
        $this->assertSame(45, $enrollment->completed_minutes);
        $this->actingAs($staff)->get(route('driving-records.index'))->assertOk()->assertSee('Group A')
            ->assertSee('All seats are filled.')->assertSee('A · Lecture room')->assertSee('08:00–09:00');
    }

    public function test_assessments_wait_for_verified_training_and_reject_backdating(): void
    {
        $this->travelTo(Carbon::parse('2026-12-17 16:59', 'Asia/Manila')->utc());
        $this->actingAs($admin = $this->user('admin'));
        $course = Course::create(['code' => 'PDC', 'name' => 'Practical']);
        $trainee = Trainee::create(['first_name' => 'Test', 'last_name' => 'Learner']);
        $enrollment = $trainee->courseEnrollments()->create(['course_id' => $course->id, 'enrolled_at' => '2026-12-15']);
        $url = route('driving-records.assessment');
        $page = route('driving-records.index', ['view' => 'assessments']);
        $exam = ['course_enrollment_id' => $enrollment->id, 'exam_date' => '2026-12-17', 'maximum' => 100, 'score' => 90, 'result' => 'passed'];
        $this->get($page)->assertOk()->assertSee('No enrollments are ready')->assertDontSee('Record assessment');
        $this->post($url, $exam)->assertSessionHasErrors('course_enrollment_id');

        $session = ['instructor_id' => Instructor::create(['name' => 'Trainer'])->id, 'start_time' => '13:00',
            'end_time' => '17:00', 'actual_minutes' => 240, 'status' => 'completed', 'attendance' => 'present'];
        $enrollment->sessions()->create($session + ['session_date' => '2026-12-16', 'attendance_verified_at' => now(), 'attendance_verified_by' => $admin->id]);
        $this->post($url, $exam)->assertSessionHasErrors('course_enrollment_id');
        $last = $enrollment->sessions()->create($session + ['session_date' => '2026-12-17']);
        $this->post($url, $exam)->assertSessionHasErrors('course_enrollment_id');
        $last->update(['attendance_verified_at' => now(), 'attendance_verified_by' => $admin->id]);
        $last->refreshEnrollmentStatus();
        $this->post($url, $exam)->assertSessionHasErrors('course_enrollment_id');
        $this->travel(1)->minute();
        $this->get($page)->assertOk()->assertSee('data-earliest="2026-12-17"', false);
        $this->post($url, ['exam_date' => '2026-12-16'] + $exam)->assertSessionHasErrors('exam_date');
        $this->assertDatabaseCount('driving_assessments', 0);
        $this->post($url, $exam)->assertSessionHasNoErrors();
        $this->post($url, ['exam_date' => '2026-12-16', 'corrects_id' => DB::table('driving_assessments')->value('id'), 'reason' => 'Date revision'] + $exam)
            ->assertSessionHasErrors('exam_date');
        $this->assertDatabaseCount('driving_assessments', 1);
    }

    public function test_premature_assessment_remains_in_history_but_cannot_support_a_certificate_after_training(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 10:00', 'Asia/Manila')->utc());
        $this->actingAs($admin = $this->user('admin'));
        $course = Course::create(['code' => 'TDC', 'name' => 'Theory']);
        $enrollment = Trainee::create(['first_name' => 'Test', 'last_name' => 'Learner'])->courseEnrollments()
            ->create(['course_id' => $course->id, 'enrolled_at' => today()]);
        $exam = ['course_enrollment_id' => $enrollment->id, 'exam_date' => '2026-12-16', 'maximum' => 100, 'score' => 90, 'result' => 'passed'];
        DB::table('driving_assessments')->insert($exam + ['created_at' => now(), 'updated_at' => now(), 'recorded_by' => $admin->id]);
        $page = route('driving-records.index', ['view' => 'assessments']);
        $this->get($page)->assertOk()->assertSee('Ineligible for certification')->assertSee('90/100');
        $this->post(route('logout'));
        $this->travelTo(Carbon::parse('2026-12-17 21:00', 'Asia/Manila')->utc());
        $this->actingAs($admin);
        $this->finishTheory($enrollment, $admin);
        $this->get($page)->assertOk()->assertSee('Ineligible for certification');
        $cert = ['course_enrollment_id' => $enrollment->id, 'number' => 'TDC-1', 'issued_on' => '2026-12-17'];
        $this->post(route('driving-records.issue'), $cert)->assertSessionHasErrors('course_enrollment_id');
        $this->assertDatabaseCount('driving_certificates', 0);
        $this->post(route('driving-records.assessment'), ['exam_date' => '2026-12-17'] + $exam)->assertSessionHasNoErrors();
        $this->post(route('driving-records.issue'), $cert)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('driving_assessments', 2);
        $this->assertDatabaseHas('driving_certificates', ['assessment_id' => DB::table('driving_assessments')->max('id')]);
    }

    private function finishTheory(CourseEnrollment $enrollment, User $staff): void
    {
        $session = $enrollment->sessions()->create([
            'instructor_id' => Instructor::create(['name' => 'Trainer'])->id, 'session_date' => today(),
            'start_time' => '05:00', 'end_time' => '20:00', 'actual_minutes' => 900, 'status' => 'completed',
            'attendance' => 'present', 'attendance_verified_at' => now(), 'attendance_verified_by' => $staff->id,
        ]);
        $session->refreshEnrollmentStatus();
    }

    public function test_assessment_retakes_eligibility_and_manual_encoding_history(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 21:00', 'Asia/Manila')->utc());
        $course = Course::create(['code' => 'TDC', 'name' => 'Theory']);
        $enrollment = Trainee::create(['first_name' => 'Ann', 'last_name' => 'Learner'])->courseEnrollments()->create(['course_id' => $course->id, 'enrolled_at' => today()]);
        $staff = $this->user('driving_staff');
        $exam = ['course_enrollment_id' => $enrollment->id, 'exam_date' => today()->toDateString(), 'maximum' => 100];
        $cert = ['course_enrollment_id' => $enrollment->id, 'number' => 'TDC-1', 'issued_on' => today()->toDateString()];
        $this->actingAs($this->user('trainee'))->post(route('driving-records.issue'), $cert)->assertForbidden();
        $this->actingAs($staff)->post(route('driving-records.assessment'), $exam + ['score' => 40, 'result' => 'failed'])->assertSessionHasErrors('course_enrollment_id');
        $this->post(route('driving-records.issue'), $cert)->assertSessionHasErrors('course_enrollment_id');
        $this->finishTheory($enrollment, $staff);
        $this->post(route('driving-records.assessment'), $exam + ['score' => 40, 'result' => 'failed'])->assertSessionHasNoErrors();
        $this->post(route('driving-records.issue'), $cert)->assertSessionHasErrors('issued_on');
        $this->post(route('driving-records.assessment'), $exam + ['score' => 95, 'result' => 'passed'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('driving_assessments', 2);
        $this->post(route('driving-records.issue'), $cert)->assertSessionHasNoErrors();
        $id = DB::table('driving_certificates')->value('id');
        $this->post(route('driving-records.issue'), $cert)->assertSessionHasErrors('number');
        foreach (['encoded', 'void'] as $action) {
            $this->post(route('driving-records.event', $id), ['action' => $action, 'effective_on'=>today()->toDateString(), 'reason' => 'Documented review'])->assertSessionHasNoErrors();
        }
        $this->post(route('driving-records.issue'), array_replace($cert, ['number' => 'TDC-2']))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('driving_certificates',2);
        $this->assertDatabaseCount('certificate_events',2);
        $event=DB::table('audit_logs')->where('record_type','certificate_events')->where('action','encoded')->sole();
        $changes=json_decode($event->changes,true);
        $this->assertSame('pending',$changes['before']);
        $this->assertSame('encoded',$changes['after']);
        $this->assertDatabaseHas('audit_logs',['record_type'=>'driving_certificates','action'=>'certificate.issued']);
    }
}
