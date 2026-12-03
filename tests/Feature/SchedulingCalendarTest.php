<?php

namespace Tests\Feature;

use App\Models\ClassSchedule;
use App\Models\Course;
use App\Models\Instructor;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Trainee;
use App\Models\TrainingSession;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchedulingCalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_shs_timetable_shows_the_selected_section_and_term(): void
    {
        $staff = $this->user(['role' => 'shs_staff']);
        $teacher = $this->user(['role' => 'teacher', 'name' => 'Assigned teacher']);
        $student = Student::create([
            'user_id' => $this->user(['role' => 'student'])->id,
            'first_name' => 'Sample', 'last_name' => 'Learner',
        ]);
        $section = Section::create(['name' => 'Abraham', 'grade_level' => '11', 'strand' => 'ASSH']);
        $student->enrollments()->create(['section_id' => $section->id, 'school_year' => '2026-2027', 'semester' => '1st']);
        $this->classBooking($section, $teacher, 'General Mathematics', '1st');
        $this->classBooking($section, $teacher, 'Second Term Subject', '2nd');

        $this->actingAs($staff)->get(route('class-schedules.index', ['section_id' => $section->id, 'term' => '1st']))
            ->assertOk()->assertSee('Grade 11 Class Program')->assertSee('Section Abraham')->assertSee('Monday')
            ->assertSee('General Mathematics')->assertSee('Assigned teacher')->assertDontSee('Second Term Subject');
        $this->actingAs($student->user)->get(route('portal.student.schedule'))
            ->assertOk()->assertSee('General Mathematics')->assertSee('Assigned teacher')
            ->assertDontSee('Room A')->assertDontSee('Second Term Subject');
    }

    public function test_shs_assignment_preview_and_save_apply_the_same_term_conflicts(): void
    {
        $staff = $this->user(['role' => 'shs_staff']);
        $teacher = $this->user(['role' => 'teacher']);
        $section = Section::create(['name' => 'Abraham', 'grade_level' => '11']);
        $booking = $this->classBooking($section, $teacher, 'General Mathematics', '1st');
        $otherTerm = Subject::create(['code' => 'SCI', 'name' => 'Science', 'grade_level' => '11', 'semester' => '2nd']);
        $assignment = [
            'section_id' => $section->id, 'subject_id' => $booking->subject_id, 'teacher_id' => $teacher->id,
            'room' => 'Room A', 'day' => 'Monday', 'start_time' => '08:30', 'end_time' => '09:30',
        ];

        $this->actingAs($staff)->getJson(route('class-schedules.availability', $assignment))
            ->assertOk()->assertJsonPath('conflicts.teacher_id', 'This teacher is already scheduled at that time.')
            ->assertJsonPath('conflicts.room', 'This room is already in use at that time.')
            ->assertJsonPath('conflicts.section_id', 'This section already has a class at that time.');
        $this->get(route('class-schedules.create', ['section_id' => $section->id, 'day' => 'Monday', 'start_time' => '08:30', 'end_time' => '09:30']))
            ->assertOk()->assertSee('Teacher availability')->assertSee('value="08:30"', false);
        $this->postJson(route('class-schedules.store'), $assignment)
            ->assertUnprocessable()->assertJsonValidationErrors(['teacher_id', 'room', 'section_id']);
        $this->post(route('class-schedules.store'), array_replace($assignment, ['subject_id' => $otherTerm->id]))
            ->assertRedirect(route('class-schedules.index', ['section_id' => $section->id, 'term' => '2nd']));
        $this->assertDatabaseCount('class_schedules', 2);
    }

    public function test_driving_calendar_and_assignment_preview_show_instructor_bookings(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 29));
        $staff = $this->user(['role' => 'driving_staff']);
        $instructor = Instructor::create(['name' => 'Selected instructor']);
        $otherInstructorUser = $this->user(['role' => 'instructor']);
        $otherInstructor = Instructor::create(['name' => 'Other instructor', 'user_id' => $otherInstructorUser->id]);
        $vehicle = Vehicle::create(['plate_no' => 'TEST 123', 'model' => 'Test vehicle']);
        $course = Course::create(['code' => 'PDC', 'name' => 'Practical Driving']);
        $booked = Trainee::create(['first_name' => 'Booked', 'last_name' => 'Learner']);
        $other = Trainee::create(['first_name' => 'Other', 'last_name' => 'Learner']);
        $enrollment = $booked->courseEnrollments()->create(['course_id' => $course->id, 'enrolled_at' => '2026-11-23']);
        $otherEnrollment = $other->courseEnrollments()->create(['course_id' => $course->id, 'enrolled_at' => '2026-11-23']);
        $booking = [
            'course_enrollment_id' => $enrollment->id, 'instructor_id' => $instructor->id, 'vehicle_id' => $vehicle->id,
            'session_date' => '2026-11-24', 'start_time' => '08:00', 'end_time' => '09:00', 'status' => 'scheduled',
        ];
        $session = TrainingSession::create($booking);
        $cancelled = TrainingSession::create(array_replace($booking, ['instructor_id' => $otherInstructor->id, 'course_enrollment_id' => $otherEnrollment->id, 'status' => 'cancelled']));
        $assignment = array_replace($booking, ['start_time' => '08:15', 'end_time' => '08:45']);

        $this->actingAs($staff)->get(route('training-sessions.index', ['week' => '2026-11-24', 'instructor_id' => $instructor->id]))
            ->assertOk()->assertSee('Next week')->assertSee('Learner, Booked')->assertDontSee('Learner, Other');
        $this->get(route('training-sessions.create', ['session_date' => '2026-11-24', 'instructor_id' => $instructor->id]))
            ->assertOk()->assertSee('Instructor availability')->assertSee('value="2026-11-24"', false);
        $preview = $this->getJson(route('training-sessions.availability', $assignment))
            ->assertOk()->assertJsonPath('conflicts.instructor_id', 'This instructor already has a session at that time.')
            ->assertJsonPath('conflicts.vehicle_id', 'This vehicle is already booked at that time.')
            ->assertJsonPath('conflicts.course_enrollment_id', 'This trainee already has a session at that time.');
        $this->assertStringContainsString('Overlaps selected time', $preview->json('calendar'));
        $this->getJson(route('training-sessions.availability', array_replace($assignment, ['status' => 'cancelled'])))
            ->assertOk()->assertJsonPath('conflicts', []);
        $this->getJson(route('training-sessions.availability', $booking + ['record' => $session->id]))
            ->assertOk()->assertJsonPath('conflicts', []);
        $this->postJson(route('training-sessions.store'), $assignment)
            ->assertUnprocessable()->assertJsonValidationErrors(['instructor_id', 'vehicle_id', 'course_enrollment_id']);
        $this->post(route('training-sessions.store'), array_replace($booking, ['start_time' => '09:00', 'end_time' => '10:00']))
            ->assertRedirect(route('training-sessions.index', ['week' => '2026-11-24']));
        $this->assertDatabaseCount('training_sessions', 3);
        $this->actingAs($otherInstructorUser)->putJson(route('portal.instructor.session', $cancelled), ['status' => 'scheduled'])
            ->assertUnprocessable()->assertJsonValidationErrors(['status']);
        $this->assertSame('cancelled', $cancelled->refresh()->status);
    }

    public function test_scheduling_availability_is_restricted_to_the_respective_staff_roles(): void
    {
        $this->actingAs($this->user(['role' => 'student']))
            ->getJson(route('class-schedules.availability'))->assertForbidden();
        $this->getJson(route('training-sessions.availability'))->assertForbidden();
    }

    private function user(array $attributes): User
    {
        return User::create($attributes + [
            'name' => 'Scheduling user',
            'email' => fake()->unique()->safeEmail(),
            'password' => 'test-password',
            'is_active' => true,
        ]);
    }

    private function classBooking(Section $section, User $teacher, string $name, string $term): ClassSchedule
    {
        $subject = Subject::create(['code' => 'SUB-'.$term, 'name' => $name, 'grade_level' => '11', 'semester' => $term]);

        return ClassSchedule::create([
            'section_id' => $section->id, 'subject_id' => $subject->id, 'teacher_id' => $teacher->id,
            'day' => 'Monday', 'start_time' => '08:00', 'end_time' => '09:00', 'room' => 'Room A',
        ]);
    }
}
