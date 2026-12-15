<?php

namespace Tests\Feature;

use App\Models\ClassSchedule;
use App\Models\Course;
use App\Models\Instructor;
use App\Models\Room;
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

    public function test_shs_search_ignores_case_in_sections_enrollments_and_schedules(): void
    {
        $this->actingAs($this->user(['role' => 'admin']));
        $teacher = $this->user(['role' => 'teacher', 'name' => 'Morgan Rivera']);
        $section = Section::create(['name' => 'Jasmine', 'grade_level' => '11', 'adviser_id' => $teacher->id]);
        Section::create(['name' => 'Rose', 'grade_level' => '11']);
        $student = Student::create(['first_name' => 'Jamie', 'last_name' => 'Santos']);
        $enrollment = $student->enrollments()->create(['section_id' => $section->id, 'academic_term_id' => $this->term('2026-2027')->id]);
        $booking = $this->classBooking($section, $teacher, 'General Mathematics', '1st');

        $this->assertSearchResult('sections', 'jAsMiNe', $section->id);
        $this->assertSearchResult('sections', 'RIVERA', $section->id);
        $this->assertSearchResult('enrollments', 'JASMINE', $enrollment->id);
        $this->assertSearchResult('class-schedules', 'mathematics', $booking->id);
        $this->assertSearchResult('class-schedules', 'mONDAY', $booking->id);
    }

    public function test_driving_search_ignores_case_in_courses_instructors_and_training_sessions(): void
    {
        $this->actingAs($this->user(['role' => 'admin']));
        $instructor = Instructor::create(['first_name' => 'Ana', 'last_name' => 'Cruz', 'accreditation_no' => 'ACC-321']);
        $vehicle = Vehicle::create(['plate_no' => 'LAB-123', 'model' => 'Car']);
        $course = Course::create(['code' => 'PDC', 'name' => 'Practical Driving']);
        Course::create(['code' => 'TDC', 'name' => 'Theoretical Driving']);
        $trainee = Trainee::create(['first_name' => 'Chris', 'last_name' => 'Lee']);
        $enrollment = $trainee->courseEnrollments()->create(['course_id' => $course->id, 'enrolled_at' => '2026-11-23']);
        $session = TrainingSession::create([
            'course_enrollment_id' => $enrollment->id, 'instructor_id' => $instructor->id, 'vehicle_id' => $vehicle->id,
            'session_date' => '2026-11-24', 'start_time' => '08:00', 'end_time' => '09:00', 'status' => 'scheduled',
        ]);

        $this->assertSearchResult('courses', 'pdc', $course->id);
        $this->assertSearchResult('course-enrollments', 'prACTical', $enrollment->id);
        $this->assertSearchResult('instructors', 'acc-321', $instructor->id);
        $this->assertSearchResult('vehicles', 'lab', $vehicle->id);
        $this->assertSearchResult('training-sessions', 'crUZ', $session->id);
        $this->assertSearchResult('training-sessions', 'Lab-123', $session->id);
        $this->assertSearchResult('training-sessions', 'SCHEDULED', $session->id);
    }

    private function assertSearchResult(string $resource, string $query, int $id): void
    {
        $this->get(route($resource.'.index', ['q' => $query]))->assertOk()
            ->assertViewHas('rows', fn ($rows) => $rows->pluck('id')->all() === [$id]);
    }

    public function test_shs_timetable_shows_the_selected_section_and_term(): void
    {
        $staff = $this->user(['role' => 'shs_staff']);
        $teacher = $this->user(['role' => 'teacher', 'name' => 'Assigned teacher']);
        $student = Student::create([
            'user_id' => $this->user(['role' => 'student'])->id,
            'first_name' => 'Sample', 'last_name' => 'Learner',
        ]);
        $section = Section::create(['name' => 'Abraham', 'grade_level' => '11', 'strand' => 'ASSH']);
        $student->enrollments()->create(['section_id' => $section->id, 'academic_term_id' => $this->term('2026-2027', '1st')->id]);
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
            'academic_term_id' => $this->term('2026-2027')->id,
            'section_id' => $section->id, 'subject_id' => $booking->subject_id, 'teacher_id' => $teacher->id,
            'room_id' => $booking->room_id, 'day' => 'Monday', 'start_time' => '08:30', 'end_time' => '09:30',
        ];

        $this->actingAs($staff)->getJson(route('class-schedules.availability', $assignment))
            ->assertOk()->assertJsonPath('conflicts.teacher_id', 'This teacher is already scheduled at that time.')
            ->assertJsonPath('conflicts.room_id', 'This room is already in use at that time.')
            ->assertJsonPath('conflicts.section_id', 'This section already has a class at that time.');
        $this->get(route('class-schedules.create', ['section_id' => $section->id, 'day' => 'Monday', 'start_time' => '08:30', 'end_time' => '09:30']))
            ->assertOk()->assertSee('Teacher availability')->assertSee('value="08:30"', false);
        $this->postJson(route('class-schedules.store'), $assignment)
            ->assertUnprocessable()->assertJsonValidationErrors(['teacher_id', 'room_id', 'section_id']);
        $this->post(route('class-schedules.store'), array_replace($assignment, ['subject_id' => $otherTerm->id, 'academic_term_id' => $this->term('2026-2027', '2nd')->id]))
            ->assertRedirect(route('class-schedules.index', ['section_id' => $section->id, 'academic_term_id' => $this->term('2026-2027', '2nd')->id]));
        $this->post(route('class-schedules.store'), array_replace($assignment, ['start_time'=>'09:00','end_time'=>'10:00']))->assertSessionHas('success');
        $this->assertDatabaseCount('class_schedules', 3);
    }

    public function test_driving_calendar_and_assignment_preview_show_instructor_bookings(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 29));
        $staff = $this->user(['role' => 'driving_staff']);
        $instructor = Instructor::create(['name' => 'Selected instructor','accreditation_no'=>'TEST','accreditation_expires_on'=>'2027-01-01']);
        $otherInstructorUser = $this->user(['role' => 'instructor']);
        $otherInstructor = Instructor::create(['name' => 'Other instructor', 'user_id' => $otherInstructorUser->id]);
        $vehicle = Vehicle::create(['plate_no' => 'TEST 123', 'model' => 'Test vehicle','registration_expires_on'=>'2027-01-01','insurance_expires_on'=>'2027-01-01']);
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

    public function test_instructor_registration_uses_account_name_or_verified_name_parts(): void
    {
        $staff = $this->user(['role'=>'driving_staff']);
        $login = $this->user(['role'=>'instructor','name'=>'Linked Instructor']);
        $data = ['status'=>'active','specialization'=>'Both','accreditation_no'=>'TEST-2','accreditation_expires_on'=>'2027-12-01'];
        $this->actingAs($staff)->post(route('instructors.store'), $data + ['user_id'=>$login->id])->assertSessionHas('success');
        $profile = Instructor::sole();
        $this->assertSame('Linked Instructor',$profile->name);
        $this->assertSame('', $profile->getRawOriginal('name'));
        $this->post(route('instructors.store'),$data + ['first_name'=>'Ana','middle_name'=>'M','last_name'=>'Cruz'])->assertSessionHas('success');
        $this->get(route('instructors.index',['q'=>'Cruz']))->assertOk()->assertSee('Ana M Cruz');
        $this->actingAs($login)->put(route('instructors.update',$profile),$data)->assertForbidden();
    }

    public function test_driving_eligibility_uses_lesson_date_and_flags_existing_bookings(): void
    {
        $this->travelTo(now()->setDate(2026,11,1));
        $this->actingAs($this->user(['role'=>'driving_staff']));
        $instructor = Instructor::create(['first_name'=>'Anna','last_name'=>'Cruz']);
        $vehicle = Vehicle::create(['plate_no'=>'LAB-1','model'=>'Car']);
        $trainee = Trainee::create(['first_name'=>'Test','last_name'=>'Driver']);
        $course = Course::create(['name'=>'Practical','code'=>'PDC']);
        $enrollment = $trainee->courseEnrollments()->create(['course_id'=>$course->id,'enrolled_at'=>'2026-11-01']);
        $data = ['course_enrollment_id'=>$enrollment->id,'instructor_id'=>$instructor->id,'vehicle_id'=>$vehicle->id,
            'session_date'=>'2026-12-15','start_time'=>'09:00','end_time'=>'10:00','status'=>'scheduled'];
        $url = route('training-sessions.store');
        $this->postJson($url,$data)->assertJsonValidationErrors(['instructor_id','vehicle_id']);
        $instructor->update(['accreditation_no'=>'TEST-01','accreditation_expires_on'=>'2026-12-14']);
        $vehicle->update(['registration_expires_on'=>'2026-12-14','insurance_expires_on'=>'2026-12-15']);
        $this->postJson($url,$data)->assertJsonValidationErrors(['instructor_id','vehicle_id']);
        $instructor->update(['accreditation_expires_on'=>'2026-12-15']);
        $vehicle->update(['registration_expires_on'=>'2026-12-15','insurance_expires_on'=>'2026-12-14']);
        $this->postJson($url,$data)->assertJsonValidationErrors('vehicle_id');
        $vehicle->update(['insurance_expires_on'=>'2026-12-15','status'=>'maintenance']);
        $this->postJson($url,$data)->assertJsonValidationErrors('vehicle_id');
        $vehicle->update(['status'=>'available']);
        $this->postJson($url,array_replace($data,['vehicle_id'=>null]))->assertJsonValidationErrors('vehicle_id');
        $this->post($url,$data)->assertSessionHas('success');
        $vehicle->update(['status'=>'unavailable']);
        $this->get(route('training-sessions.index',['week'=>'2026-12-15']))->assertSee('Vehicle is unavailable.');
        $this->get(route('training-sessions.index',['review'=>1]))->assertOk()->assertSee('Vehicle is unavailable.');
        $this->assertDatabaseHas('training_sessions',['vehicle_id'=>$vehicle->id,'status'=>'scheduled']);
        $theory = Course::create(['code'=>'TDC','name'=>'Theory']);
        $tdc = $trainee->courseEnrollments()->create(['course_id'=>$theory->id,'enrolled_at'=>'2026-11-01']);
        $this->post($url,array_replace($data,['course_enrollment_id'=>$tdc->id,'vehicle_id'=>null,'start_time'=>'11:00','end_time'=>'12:00']))->assertSessionHas('success');
    }

    public function test_scheduling_availability_is_restricted_to_the_respective_staff_roles(): void
    {
        $this->actingAs($this->user(['role' => 'student']))
            ->getJson(route('class-schedules.availability'))->assertForbidden();
        $this->getJson(route('training-sessions.availability'))->assertForbidden();
    }

    public function test_room_catalog_permissions_and_unavailable_assignment_validation(): void
    {
        $staff = $this->user(['role'=>'shs_staff']);
        $admin = $this->user(['role'=>'admin']);
        $room = ['name'=>'Science lab','code'=>'LAB-2','capacity'=>35,'status'=>'unavailable'];
        $this->actingAs($staff)->post(route('rooms.store'), $room)->assertForbidden();
        $this->actingAs($admin)->post(route('rooms.store'), $room)->assertSessionHas('success');
        $this->post(route('rooms.store'), $room)->assertSessionHasErrors('code');
        $section = Section::create(['name'=>'Grade 11','grade_level'=>'11','adviser'=>'Unverified adviser','room'=>'East wing']);
        $this->get(route('rooms.index'))->assertSee('Assignments awaiting review')->assertSee('East wing')->assertSee('Unverified adviser');
        $this->actingAs($staff)->post(route('class-schedules.store'), ['room_id'=>\App\Models\Room::sole()->id,
            'teacher_id'=>$staff->id])->assertSessionHasErrors(['room_id','teacher_id']);
    }

    public function test_classroom_directory_filters_by_status_and_searches_room_names_and_codes(): void
    {
        $this->actingAs($this->user(['role' => 'admin']));
        $this->get(route('rooms.index'))->assertOk()->assertSee('Add your first classroom');
        $lab = Room::create(['code' => 'LAB-2', 'name' => 'Science hall', 'capacity' => 35, 'status' => 'available']);
        Room::create(['code' => 'B-101', 'name' => 'Computer Lab', 'capacity' => 22, 'status' => 'unavailable']);
        Room::create(['code' => 'C-103', 'name' => 'Lecture hall', 'capacity' => 40, 'status' => 'available']);

        $this->get(route('rooms.index', ['q' => 'lab', 'status' => 'available']))
            ->assertOk()->assertSee('Science hall')->assertSee('35 seats')->assertSee(route('rooms.edit', $lab))
            ->assertDontSee('Computer Lab')->assertDontSee('Lecture hall')
            ->assertViewHas('counts', fn ($counts) => $counts->sum() === 2)
            ->assertSee(route('rooms.index', ['q' => 'lab', 'status' => 'unavailable']));
        $this->get(route('rooms.index', ['q' => 'lab', 'status' => 'unavailable']))
            ->assertOk()->assertSee('Computer Lab')->assertDontSee('Science hall');
        $this->get(route('rooms.index', ['q' => 'missing']))->assertOk()->assertSee('No matching classrooms');
        $this->get(route('rooms.create'))->assertOk()->assertSee('Add classroom')->assertSee('Capacity (seats)');
        $this->get(route('rooms.edit', $lab))->assertOk()->assertSee('Edit classroom')->assertSee('Science hall');
    }

    public function test_classroom_reviews_preserve_directory_filters_and_show_original_labels(): void
    {
        $this->actingAs($this->user(['role' => 'admin']));
        Room::create(['code' => 'A-1', 'name' => 'Study hall', 'status' => 'available']);
        foreach (range(1, 16) as $number) {
            $section = Section::create(['name' => "Section $number", 'grade_level' => '11', 'room' => "East wing $number"]);
        }
        $schedule = $this->classBooking($section, $this->user(['role' => 'teacher']), 'Mathematics', '1st');
        $schedule->update(['room_id' => null, 'room' => 'Original lab']);
        $filters = ['q' => 'study', 'status' => 'available'];
        $this->get(route('rooms.index', $filters))->assertOk()->assertSee('Capacity not set')
            ->assertSee('section_page=2#section-reviews')->assertSee('Original lab')
            ->assertSee(route('class-schedules.edit', $schedule));
        $this->get(route('rooms.index', $filters + ['section_page' => 2]))->assertOk()
            ->assertSee('East wing 16')->assertSee(route('sections.edit', $section))
            ->assertSee('Study hall')->assertViewHas('status', 'available')->assertViewHas('term', 'study');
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
            'day' => 'Monday', 'start_time' => '08:00', 'end_time' => '09:00', 'room_id' => \App\Models\Room::firstOrCreate(['code'=>'Room A'], ['name'=>'Classroom A','capacity'=>40])->id,
        ]);
    }
}
