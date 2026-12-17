<?php

namespace Tests\Feature;

use App\Models\AcademicTerm;
use App\Models\ClassSchedule;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AcademicTermTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create(['name' => ucfirst($role), 'email' => fake()->unique()->safeEmail(), 'password' => 'test-password', 'role' => $role, 'is_active' => true]);
    }

    private function period(string $year, string $semester): array
    {
        return ['school_year' => "$year-".((int) $year + 1), 'semester' => $semester,
            'start_date' => "$year-06-01", 'end_date' => "$year-10-30", 'status' => 'active'];
    }

    public function test_only_administrators_manage_the_calendar_and_a_failed_activation_preserves_the_active_term(): void
    {
        $url = route('academic-terms.store');
        $first = $this->period('2025', '1st');
        $this->actingAs($this->user('shs_staff'))->post($url, $first)->assertForbidden();
        $this->actingAs($this->user('admin'))->post($url, $first)->assertSessionHas('success');
        $old = AcademicTerm::active();
        $this->post($url, array_replace($first, ['school_year' => '2025/2026']))->assertSessionHasErrors('semester');
        $this->post($url, array_replace($first, ['school_year' => '2025-2030']))->assertSessionHasErrors('school_year');
        $this->post($url, array_replace($first, ['end_date' => '2024-01-01']))->assertSessionHasErrors('end_date');
        $this->assertSame($old->id, AcademicTerm::active()->id);
        $this->post($url, $this->period('2026', '1st'))->assertSessionHas('success');
        $this->assertSame('inactive', $old->refresh()->status);
        $this->assertSame(1, AcademicTerm::where('status', 'active')->count());
        $this->actingAs($this->user('teacher'))->put(route('academic-terms.update', $old), $first)->assertForbidden();

        foreach ([$first, $this->period('2027', '2nd')] as $invalid) {
            try {
                DB::transaction(fn () => AcademicTerm::create($invalid));
                $this->fail('The database accepted a duplicate period or second active term.');
            } catch (QueryException) {
                $this->assertDatabaseCount('academic_terms', 2);
            }
        }
    }

    public function test_activation_preserves_historical_rosters_grades_schedules_attendance_and_billing(): void
    {
        $admin = $this->user('admin');
        $teacher = $this->user('teacher');
        $student = Student::create(['user_id' => $this->user('student')->id, 'first_name' => 'Sam', 'last_name' => 'Lee']);
        $section = Section::create(['name' => 'A', 'grade_level' => '11']);
        $subject = Subject::create(['code' => 'ENG', 'name' => 'English', 'grade_level' => '11']);
        $first = AcademicTerm::create($this->period('2024', '1st'));
        $second = AcademicTerm::create(array_replace($this->period('2025', '1st'), ['status' => 'inactive']));
        $enrollment = ['student_id' => $student->id, 'section_id' => $section->id, 'fee' => 250, 'status' => 'enrolled'];
        $schedule = ['section_id' => $section->id, 'subject_id' => $subject->id, 'teacher_id' => $teacher->id,
            'day' => 'Monday', 'start_time' => '08:00', 'end_time' => '09:00', 'room_id' => \App\Models\Room::create(['code'=>'A1','name'=>'A1','capacity'=>40])->id];
        $this->actingAs($admin);
        foreach ([$first, $second] as $term) {
            $this->post(route('enrollments.store'), $enrollment + ['academic_term_id' => $term->id])->assertSessionHas('success');
            $this->post(route('class-schedules.store'), $schedule + ['academic_term_id' => $term->id])->assertSessionHas('success');
        }
        $old = Enrollment::where('academic_term_id', $first->id)->sole();
        $slot = ClassSchedule::where('academic_term_id', $first->id)->sole();
        $old->grades()->create(['subject_id' => $subject->id, 'period' => 1, 'grade' => 87]);
        $attendance = $old->attendances()->create(['class_schedule_id' => $slot->id, 'date' => '2024-06-03', 'status' => 'present']);
        $this->post(route('enrollments.store'), $enrollment + ['academic_term_id' => $first->id])->assertSessionHasErrors('student_id');
        $this->post(route('enrollments.store'), $enrollment + ['school_year' => '2030-2031', 'semester' => '1st'])->assertSessionHasErrors('academic_term_id');
        $this->put(route('academic-terms.update', $second), $this->period('2025', '1st'))->assertSessionHas('success');
        $this->delete(route('academic-terms.destroy', $first))->assertSessionHas('error');
        $this->put(route('academic-terms.update', $first), $this->period('2020', '1st'))->assertSessionHasErrors('school_year');
        $this->assertEquals($second->id, $student->currentEnrollment()->firstOrFail()->academic_term_id);
        $this->get(route('reports.show', ['quarterly-archive', 'academic_term_id' => $first->id, 'export' => 'print']))->assertOk()->assertSee('87');
        $this->get(route('reports.show', ['quarterly-archive', 'academic_term_id' => $second->id]))->assertOk()->assertViewHas('rows', []);
        $this->get(route('reports.show', ['academic', 'academic_term_id' => $first->id]))->assertOk()->assertViewHas('rows', []);
        $this->get(route('reports.show', ['academic', 'academic_term_id' => $second->id]))->assertOk()->assertViewHas('rows', []);
        $this->get(route('dashboard', ['academic_term_id' => $second->id]))->assertViewHas('d', fn ($d) => $d['enrolled'] === 1 && $d['avgBySubject']->isEmpty());
        $this->actingAs($student->user)->get(route('portal.student.grades'))->assertOk()->assertViewHas('grades', fn ($rows) => $rows->isEmpty());
        $this->get(route('portal.student.grades', ['academic_term_id' => $first->id]))->assertOk()->assertSee('87');
        $this->actingAs($teacher)->get(route('attendance.index', ['schedule' => $slot->id, 'month' => '2024-06']))->assertOk()
            ->assertViewHas('activeIds', fn ($ids) => $ids->keys()->all() === [$old->id]);
        $this->assertDatabaseHas('student_attendances', ['id' => $attendance->id, 'enrollment_id' => $old->id]);
        $this->assertDatabaseHas('charges', ['enrollment_id' => $old->id, 'amount' => 250]);
    }
}
