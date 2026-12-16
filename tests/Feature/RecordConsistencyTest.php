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
        $data = ['student_id' => $student->id, 'section_id' => $section->id, 'academic_term_id' => $this->term('2022/2023', '1st')->id, 'fee' => 1000, 'status' => 'enrolled'];
        $this->post(route('enrollments.store'), $data)->assertSessionHasNoErrors();
        $enrollment = Enrollment::sole();
        $this->assertSame('2022-2023', $enrollment->school_year);
        $receipt = $student->payments()->create(['or_number' => 'S-1', 'amount' => 100, 'paid_at' => today(), 'balance_after' => 900]);
        $uniform = $student->charges()->create(['description' => 'Uniform', 'amount' => 200]);
        $update = route('enrollments.update', $enrollment);
        // Reducing tuition to zero leaves only the uniform charge for the earlier payment.
        foreach ([[1500, 1700], [1500, 1700], [0, 100], [1000, 1100]] as [$fee, $balance]) {
            $this->put($update, array_replace($data, ['fee' => $fee]))->assertSessionHasNoErrors();
            $this->assertEquals($fee, $student->charges()->where('enrollment_id', $enrollment->id)->sole()->amount);
            $this->assertEquals($balance, $student->balance);
        }
        $this->assertDatabaseHas('payment_allocations', ['charge_id' => $uniform->id, 'payment_id' => $receipt->id, 'centavos' => 10000]);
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

    public function test_ambiguous_legacy_tuition_charges_cannot_be_overwritten(): void
    {
        $student = Student::create(['first_name' => 'Sam', 'last_name' => 'Lee']);
        $section = Section::create(['name' => 'A', 'grade_level' => '11']);
        $data = ['student_id' => $student->id, 'section_id' => $section->id, 'academic_term_id' => $this->term('2022-2023', '1st')->id, 'fee' => 1000, 'status' => 'enrolled'];
        $first = Enrollment::create($data);
        $second = Enrollment::create(array_replace($data, ['academic_term_id' => $this->term('2022-2023', '2nd')->id]));
        foreach (['1st', '2nd', '2nd'] as $term) {
            $student->charges()->create(['description' => "Tuition/fees SY 2022-2023 - {$term} Sem", 'amount' => 1000]);
        }
        $student->charges()->where('description', 'Tuition/fees SY 2022-2023 - 1st Sem')->update(['enrollment_id' => $first->id]);
        $this->assertEquals(1000, $student->charges()->where('enrollment_id', $first->id)->sole()->amount);
        $this->assertSame(2, $student->charges()->whereNull('enrollment_id')->count());
        $this->actingAs($this->user('admin'))->put(route('enrollments.update', $second),
            array_replace($data, ['academic_term_id' => $this->term('2022-2023', '2nd')->id, 'fee' => 1500]))->assertSessionHasErrors('fee');
        $this->assertEquals(1000, $second->fresh()->fee);
        $this->assertEquals(3000, $student->balance);
    }

    public function test_section_capacity_and_duplicates_use_the_enrollment_period(): void
    {
        $this->actingAs($this->user('admin'));
        $student = Student::create(['first_name' => 'Sam', 'last_name' => 'Lee']);
        $other = Student::create(['first_name' => 'May', 'last_name' => 'Lee']);
        $section = Section::create(['name' => 'A', 'grade_level' => '11', 'capacity' => 1]);
        $data = ['student_id' => $student->id, 'section_id' => $section->id, 'academic_term_id' => $this->term('2022/2023', '1st')->id, 'fee' => 0, 'status' => 'enrolled'];
        $student->enrollments()->create($data);
        $url = route('enrollments.store');
        $this->post($url, $data)->assertSessionHasErrors('student_id');
        $this->post($url, array_replace($data, ['student_id' => $other->id]))->assertSessionHasErrors('section_id');
        $this->post($url, array_replace($data, ['academic_term_id' => $this->term('2022-2023', '2nd')->id]))->assertSessionHasNoErrors();
        $this->post($url, array_replace($data, ['academic_term_id' => $this->term('2023-2024')->id]))->assertSessionHasNoErrors();
        $this->post($url, array_replace($data, ['academic_term_id' => 999999]))->assertSessionHasErrors('academic_term_id');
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
        $current = $student->enrollments()->create(['section_id' => $section->id, 'academic_term_id' => $this->term(Options::schoolYear(), '2nd')->id]);
        $otherTerm = $student->enrollments()->create(['section_id' => $section->id, 'academic_term_id' => $this->term(Options::schoolYear(), '1st')->id]);
        $past = $student->enrollments()->create(['section_id' => $section->id, 'academic_term_id' => $this->term('2010/2011', '2nd')->id]);
        $class = ['class' => $section->id.'-'.$subject->id];
        $this->actingAs($teacher)->get(route('grades.index', $class))->assertOk()->assertSee('Average to date')
            ->assertViewHas('rows', fn ($rows) => $rows->modelKeys() === [$current->id]);
        $this->get(route('grades.index', $class + ['school_year' => '2010-2011']))
            ->assertViewHas('rows', fn ($rows) => $rows->modelKeys() === [$past->id]);
        $this->post(route('grades.store'), $class + ['grades' => [
            $current->id => [1 => 85], $past->id => [1 => 72], $otherTerm->id => [1 => 76],
        ]])->assertSessionHasNoErrors();
        $change=\Illuminate\Support\Facades\DB::table('audit_logs')->where('action','grade.changed')->sole();
        $this->assertEquals($teacher->id,$change->user_id);
        $this->assertEquals(85,json_decode($change->changes,true)['after']);
        $this->assertDatabaseCount('grades', 1);
        $this->actingAs($student->user)->get(route('portal.student.grades'))->assertOk()->assertSee('85')
            ->assertViewHas('enrollment', fn ($row) => $row->is($current));
        $this->actingAs($this->user('admin'))->get(route('reports.show', 'academic'))->assertSee('In progress')->assertDontSee('Passed');
        foreach ([2, 3, 4] as $period) {
            $current->grades()->create(['subject_id' => $subject->id, 'period' => $period, 'grade' => 85]);
        }
        $this->get(route('reports.show', 'academic'))->assertSee('Passed')->assertDontSee('In progress');
    }

    public function test_optional_student_permit_is_validated_and_restricted_to_driving_registration(): void
    {
        $data = ['first_name'=>'Dana','last_name'=>'Reyes','status'=>'active'];
        $this->actingAs($this->user('shs_staff'))->post(route('trainees.store'), $data)->assertForbidden();
        $this->actingAs($this->user('driving_staff'))->post(route('trainees.store'), $data + ['student_permit_no'=>'<invalid>'])->assertSessionHasErrors('student_permit_no');
        $this->post(route('trainees.store'), $data)->assertSessionHas('success');
        $trainee = Trainee::sole();
        $this->assertNull($trainee->student_permit_no);
        $this->put(route('trainees.update',$trainee), $data + ['student_permit_no'=>'SP-00123'])->assertSessionHas('success');
        $this->assertSame('SP-00123',$trainee->refresh()->student_permit_no);
        $this->assertArrayNotHasKey('student_permit_no',$trainee->toArray());
    }

    public function test_driving_progress_uses_the_dashboard_period_and_reopens_after_lesson_removal(): void
    {
        $this->actingAs($this->user('admin'));
        $trainee = Trainee::create(['first_name' => 'Sam', 'last_name' => 'Lee', 'status' => 'inactive']);
        $student = Student::create(['first_name' => 'May', 'last_name' => 'Lee', 'status' => 'inactive']);
        $section = Section::create(['name' => 'A', 'grade_level' => '11']);
        $student->enrollments()->create(['section_id' => $section->id, 'academic_term_id' => $this->term('2022-2023', '2nd')->id]);
        $courses = [];
        foreach ([2022, 2023] as $year) {
            $course = Course::create(['code' => 'T'.$year, 'name' => 'Training '.$year, 'required_minutes' => 60]);
            $courses[] = $trainee->courseEnrollments()->create(['course_id' => $course->id, 'enrolled_at' => $year.'-06-01']);
        }
        $this->get(route('dashboard', ['school_year' => '2022-2023', 'driving_month' => '2022-06']))->assertViewHas('d', fn ($d) =>
            $d['ongoing'] === 1 && $d['progress']->modelKeys() === [$courses[0]->id] && $d['trainees'] === 1 && $d['students'] === 1);
        $this->get(route('dashboard', ['school_year' => 'all']))->assertViewHas('d', fn ($d) =>
            $d['ongoing'] === 2 && $d['trainees'] === 1 && $d['students'] === 1);
        $instructor = Instructor::create(['name' => 'Pat']);
        $session = $courses[0]->sessions()->create(['session_date' => '2022-07-01', 'instructor_id' => $instructor->id,
            'start_time' => '08:00', 'end_time' => '09:00', 'status' => 'completed', 'attendance'=>'present',
            'actual_minutes'=>60,'attendance_verified_at'=>now(),'attendance_verified_by'=>auth()->id()]);
        $session->refreshEnrollmentStatus();
        $this->assertSame('completed', $courses[0]->fresh()->status);
        $course = $courses[0]->course;
        $courseData = ['name' => $course->name, 'code' => $course->code, 'fee' => 0];
        $this->put(route('courses.update', $course), $courseData + ['required_minutes' => 120])->assertSessionHasNoErrors();
        $this->assertSame('ongoing', $courses[0]->fresh()->status);
        $this->put(route('courses.update', $course), $courseData + ['required_minutes' => 60])->assertSessionHasNoErrors();
        $this->assertSame('completed', $courses[0]->fresh()->status);
        $this->delete(route('training-sessions.destroy', $session))->assertForbidden();
        $session->update(['actual_minutes'=>30]);
        $session->refreshEnrollmentStatus();
        $this->assertSame('ongoing', $courses[0]->fresh()->status);
        $this->assertEquals(0, $courses[0]->fresh()->progress);
    }
}
