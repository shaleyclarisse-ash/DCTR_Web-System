<?php

namespace Tests\Feature;

use App\Models\ClassSchedule;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Instructor;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Trainee;
use App\Models\User;
use App\Support\Options;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecordConsistencyTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create(['name' => ucfirst($role), 'email' => fake()->unique()->safeEmail(),
            'password' => 'test-password', 'role' => $role, 'is_active' => true]);
    }

    public function test_fee_edits_update_one_charge_and_preserve_the_receipt(): void
    {
        $this->actingAs($this->user('admin'));
        $student = Student::create(['first_name' => 'Sam', 'last_name' => 'Lee']);
        $section = Section::create(['name' => 'A', 'grade_level' => '11']);
        $data = ['student_id' => $student->id, 'section_id' => $section->id, 'school_year' => '2022/2023',
            'semester' => '1st', 'fee' => 1000, 'status' => 'enrolled'];
        $this->post(route('enrollments.store'), $data)->assertSessionHasNoErrors();
        $enrollment = Enrollment::sole();
        $this->assertSame('2022-2023', $enrollment->school_year);
        $receipt = $student->payments()->create(['or_number' => 'S-1', 'amount' => 100, 'paid_at' => today(), 'balance_after' => 900]);
        $student->charges()->create(['description' => 'Uniform', 'amount' => 200]);
        $update = route('enrollments.update', $enrollment);
        foreach ([1500, 1500, 0, 1000] as $fee) {
            $this->put($update, array_replace($data, ['fee' => $fee]))->assertSessionHasNoErrors();
            $this->assertEquals($fee, $student->charges()->where('enrollment_id', $enrollment->id)->sole()->amount);
            $this->assertEquals($fee + 100, $student->balance);
        }
        $this->assertEquals(900, $receipt->fresh()->balance_after);
        $this->delete(route('students.destroy', $student))->assertSessionHas('error');
        $this->get(route('payments.receipt', $receipt))->assertOk()->assertSee('Lee, Sam');
        $this->get(route('dashboard'))->assertViewHas('d', fn ($d) => $d['outstanding'] == 1100 && $d['withBalance'] === 1);
    }

    public function test_financial_history_includes_reversals_and_old_receipts_without_a_profile(): void
    {
        $this->actingAs($this->user('admin'));
        $trainee = Trainee::create(['first_name' => 'May', 'last_name' => 'Lee']);
        $receipt = $trainee->payments()->create(['or_number' => 'T-1', 'amount' => 50, 'paid_at' => today(), 'reversed_at' => now()]);
        $this->delete(route('trainees.destroy', $trainee))->assertSessionHas('error');
        $this->assertDatabaseHas('trainees', ['id' => $trainee->id]);
        // Simulate a profile removed before the deletion guard existed.
        $trainee->charges()->create(['description' => 'Course fee', 'amount' => 75]);
        $trainee->delete();
        $this->get(route('payments.receipt', $receipt))->assertOk()->assertSee('Former account #'.$trainee->id);
        $this->get(route('dashboard'))->assertViewHas('d', fn ($d) => $d['withBalance'] === 0 && $d['outstanding'] == 0);
        $this->get(route('payments.index', ['type' => 'trainee']))->assertViewHas('outstanding', 0);
    }

    public function test_upgrade_links_identifiable_tuition_charges_and_preserves_ambiguous_ones(): void
    {
        $migration = require database_path('migrations/2026_12_06_000001_link_tuition_charges_to_enrollments.php');
        $migration->down();
        $student = Student::create(['first_name' => 'Sam', 'last_name' => 'Lee']);
        $section = Section::create(['name' => 'A', 'grade_level' => '11']);
        $data = ['student_id' => $student->id, 'section_id' => $section->id, 'school_year' => '2022-2023',
            'semester' => '1st', 'fee' => 1000, 'status' => 'enrolled'];
        $first = Enrollment::create($data);
        $second = Enrollment::create(array_replace($data, ['semester' => '2nd']));
        foreach (['1st', '2nd', '2nd'] as $term) {
            $student->charges()->create(['description' => "Tuition/fees SY 2022-2023 - {$term} Sem", 'amount' => 1000]);
        }
        $migration->up();
        $this->assertEquals(1000, $student->charges()->where('enrollment_id', $first->id)->sole()->amount);
        $this->assertSame(2, $student->charges()->whereNull('enrollment_id')->count());
        $this->actingAs($this->user('admin'))->put(route('enrollments.update', $second),
            array_replace($data, ['semester' => '2nd', 'fee' => 1500]))->assertSessionHasErrors('fee');
        $this->assertEquals(1000, $second->fresh()->fee);
        $this->assertEquals(3000, $student->balance);
    }

    public function test_section_capacity_and_duplicates_use_the_enrollment_period(): void
    {
        $this->actingAs($this->user('admin'));
        $student = Student::create(['first_name' => 'Sam', 'last_name' => 'Lee']);
        $other = Student::create(['first_name' => 'May', 'last_name' => 'Lee']);
        $section = Section::create(['name' => 'A', 'grade_level' => '11', 'capacity' => 1]);
        $data = ['student_id' => $student->id, 'section_id' => $section->id, 'school_year' => '2022/2023',
            'semester' => '1st', 'fee' => 0, 'status' => 'enrolled'];
        $student->enrollments()->create($data);
        $url = route('enrollments.store');
        $this->post($url, array_replace($data, ['school_year' => '2022-2023']))->assertSessionHasErrors('student_id');
        $this->post($url, array_replace($data, ['student_id' => $other->id]))->assertSessionHasErrors('section_id');
        $this->post($url, array_replace($data, ['semester' => '2nd']))->assertSessionHasNoErrors();
        $this->post($url, array_replace($data, ['school_year' => '2023-2024']))->assertSessionHasNoErrors();
        $this->post($url, array_replace($data, ['school_year' => '2024-2028']))->assertSessionHasErrors('school_year');
        $this->get(route('dashboard', ['school_year' => '2022-2023']))
            ->assertViewHas('d', fn ($d) => $d['enrolled'] === 2 && $d['students'] === 1);
    }

    public function test_grade_rosters_saves_and_portal_use_the_academic_period(): void
    {
        $teacher = $this->user('teacher');
        $student = Student::create(['first_name' => 'Sam', 'last_name' => 'Lee', 'user_id' => $this->user('student')->id]);
        $section = Section::create(['name' => 'A', 'grade_level' => '11']);
        $subject = Subject::create(['code' => 'ENG', 'name' => 'English', 'grade_level' => '11', 'semester' => '2nd']);
        ClassSchedule::create(['section_id' => $section->id, 'subject_id' => $subject->id, 'teacher_id' => $teacher->id,
            'day' => 'Monday', 'start_time' => '08:00', 'end_time' => '09:00']);
        $current = $student->enrollments()->create(['section_id' => $section->id, 'school_year' => Options::schoolYear(), 'semester' => '2nd']);
        $otherTerm = $student->enrollments()->create(['section_id' => $section->id, 'school_year' => Options::schoolYear(), 'semester' => '1st']);
        $past = $student->enrollments()->create(['section_id' => $section->id, 'school_year' => '2010/2011', 'semester' => '2nd']);
        $class = ['class' => $section->id.'-'.$subject->id];
        $this->actingAs($teacher)->get(route('grades.index', $class))->assertOk()->assertSee('Average to date')
            ->assertViewHas('rows', fn ($rows) => $rows->modelKeys() === [$current->id]);
        $this->get(route('grades.index', $class + ['school_year' => '2010-2011']))
            ->assertViewHas('rows', fn ($rows) => $rows->modelKeys() === [$past->id]);
        $this->post(route('grades.store'), $class + ['grades' => [
            $current->id => [1 => 85], $past->id => [1 => 72], $otherTerm->id => [1 => 76],
        ]])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('grades', 1);
        $this->actingAs($student->user)->get(route('portal.student.grades'))->assertOk()->assertSee('85')
            ->assertViewHas('enrollment', fn ($row) => $row->is($current));
        $this->actingAs($this->user('admin'))->get(route('reports.show', 'academic'))->assertSee('In progress')->assertDontSee('Passed');
        foreach ([2, 3, 4] as $period) {
            $current->grades()->create(['subject_id' => $subject->id, 'period' => $period, 'grade' => 85]);
        }
        $this->get(route('reports.show', 'academic'))->assertSee('Passed')->assertDontSee('In progress');
    }

    public function test_driving_progress_uses_the_dashboard_period_and_reopens_after_lesson_removal(): void
    {
        $this->actingAs($this->user('admin'));
        $trainee = Trainee::create(['first_name' => 'Sam', 'last_name' => 'Lee', 'status' => 'inactive']);
        $student = Student::create(['first_name' => 'May', 'last_name' => 'Lee', 'status' => 'inactive']);
        $section = Section::create(['name' => 'A', 'grade_level' => '11']);
        $student->enrollments()->create(['section_id' => $section->id, 'school_year' => '2022-2023', 'semester' => '2nd']);
        $courses = [];
        foreach ([2022, 2023] as $year) {
            $course = Course::create(['code' => 'T'.$year, 'name' => 'Training '.$year, 'required_sessions' => 1]);
            $courses[] = $trainee->courseEnrollments()->create(['course_id' => $course->id, 'enrolled_at' => $year.'-06-01']);
        }
        $this->get(route('dashboard', ['school_year' => '2022-2023']))->assertViewHas('d', fn ($d) =>
            $d['ongoing'] === 1 && $d['progress']->modelKeys() === [$courses[0]->id] && $d['trainees'] === 1 && $d['students'] === 1);
        $this->get(route('dashboard', ['school_year' => 'all']))->assertViewHas('d', fn ($d) =>
            $d['ongoing'] === 2 && $d['trainees'] === 1 && $d['students'] === 1);
        $instructor = Instructor::create(['name' => 'Pat']);
        $session = $courses[0]->sessions()->create(['session_date' => '2022-07-01', 'instructor_id' => $instructor->id,
            'start_time' => '08:00', 'end_time' => '09:00', 'status' => 'completed']);
        $session->refreshEnrollmentStatus();
        $this->assertSame('completed', $courses[0]->fresh()->status);
        $course = $courses[0]->course;
        $courseData = ['name' => $course->name, 'code' => $course->code, 'fee' => 0];
        $this->put(route('courses.update', $course), $courseData + ['required_sessions' => 2])->assertSessionHasNoErrors();
        $this->assertSame('ongoing', $courses[0]->fresh()->status);
        $this->put(route('courses.update', $course), $courseData + ['required_sessions' => 1])->assertSessionHasNoErrors();
        $this->assertSame('completed', $courses[0]->fresh()->status);
        $this->delete(route('training-sessions.destroy', $session))->assertSessionHasNoErrors();
        $this->assertSame('ongoing', $courses[0]->fresh()->status);
        $this->assertEquals(0, $courses[0]->fresh()->progress);
    }
}
