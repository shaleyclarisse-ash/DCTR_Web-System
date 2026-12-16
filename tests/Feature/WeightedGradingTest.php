<?php

namespace Tests\Feature;

use App\Models\AcademicTerm;
use App\Models\ClassSchedule;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WeightedGradingTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $role): User
    {
        return User::create(['name' => $role, 'email' => fake()->unique()->safeEmail(), 'password' => 'test-password', 'role' => $role, 'is_active' => true]);
    }

    public function test_registrar_sees_an_explanation_instead_of_an_empty_grade_table(): void
    {
        $this->actingAs($this->account('registrar'))->get(route('grading.report'))->assertOk()
            ->assertSeeInOrder(['Learner Records', 'Approved academic grades', 'Reports'])
            ->assertSee('<h1>Approved academic grades</h1>', false)
            ->assertSee('No grades released yet')->assertSee('school head approves')
            ->assertDontSee('Weighted academic grades')->assertDontSee('<table', false);
    }

    public function test_assigned_teacher_submission_independent_release_and_correction(): void
    {
        $admin = $this->account('admin');
        $teacher = $this->account('teacher');
        $head = $this->account('school_head');
        $student = $this->account('student');
        $learner = Student::create(['first_name' => 'Test', 'last_name' => 'Learner', 'user_id' => $student->id]);
        $term = AcademicTerm::create(['school_year' => '2026-2027', 'semester' => '1st', 'status' => 'active']);
        $section = Section::create(['name' => 'Example', 'grade_level' => '11']);
        $subject = Subject::create(['name' => 'Research', 'code' => 'TEST', 'grade_level' => '11']);
        $slot = ClassSchedule::create(['academic_term_id' => $term->id, 'section_id' => $section->id, 'subject_id' => $subject->id, 'teacher_id' => $teacher->id, 'day' => 'Monday', 'start_time' => '08:00', 'end_time' => '09:00']);
        $enrollment = Enrollment::create(['student_id' => $learner->id, 'section_id' => $section->id, 'academic_term_id' => $term->id, 'status' => 'enrolled', 'fee' => 0]);
        $legacy = $enrollment->grades()->create(['subject_id' => $subject->id, 'period' => 4, 'grade' => 87]);
        $this->actingAs($admin)->post('/grading/configure', ['classification' => 'research_design_innovation', 'schedule_id' => $slot->id, 'academic_term_id' => $term->id])->assertRedirect();
        $this->get('/grading/review')->assertForbidden();
        $books = DB::table('class_gradebooks')->orderBy('grading_period')->get();
        $this->assertCount(3, $books);
        foreach ($books as $book) {
            $key = ['book' => $book->id];
            $this->actingAs($teacher)->get('/grading/teach?book='.$book->id)->assertOk()->assertSee('Incomplete assessment record');
            $this->post('/grading/teach', $key + ['action' => 'submit'])->assertStatus(422);
            $report = $this->actingAs($student)->get('/grading/report')->assertOk();
            if ($book->grading_period > 1) {
                $report->assertSee('Research')->assertSee('Pending approval');
            }
            $this->actingAs($teacher);
            foreach (['ww', 'pt'] as $component) {
                $this->post('/grading/teach', $key + ['action' => 'activity', 'title' => $component, 'component' => $component, 'assessed_on' => '2026-08-01', 'maximum' => 20])->assertRedirect();
                $activity = DB::table('assessment_activities')->max('id');
                $score = $key + ['action' => 'score', 'activity' => $activity, 'enrollment' => $enrollment->id, 'score' => 20];
                $this->actingAs($this->account('teacher'))->post('/grading/teach', $score)->assertForbidden();
                $this->actingAs($teacher)->post('/grading/teach', $score)->assertRedirect();
                $this->post('/grading/teach', array_replace($score, ['score' => 21]))->assertSessionHasErrors('score');
            }
            $this->post('/grading/teach', $key + ['action' => 'submit'])->assertRedirect();
            $this->post('/grading/teach', $score)->assertStatus(409);
            $this->actingAs($head)->post('/grading/review', $key + ['action' => 'return', 'note' => 'Review scores'])->assertRedirect();
            $this->actingAs($teacher)->post('/grading/teach', $key + ['action' => 'submit'])->assertRedirect();
            $teacher->roles()->syncWithoutDetaching([DB::table('roles')->where('name', 'school_head')->value('id')]);
            $this->post('/workspace', ['role' => 'school_head'])->assertRedirect();
            $this->post('/grading/review', $key + ['action' => 'approve'])->assertForbidden();
            $this->post('/workspace', ['role' => 'teacher'])->assertRedirect();
            if ($book->grading_period === 1 && DB::getDriverName() === 'sqlite') {
                DB::statement("CREATE TRIGGER reject_grade_audit BEFORE INSERT ON audit_logs WHEN NEW.action='grading.approve' BEGIN SELECT RAISE(ABORT,'test failure'); END");
                $this->actingAs($head)->post('/grading/review', $key + ['action' => 'approve'])->assertServerError();
                $this->assertDatabaseCount('term_grade_revisions', 0);
                $this->assertDatabaseHas('class_gradebooks', ['id' => $book->id, 'status' => 'submitted']);
                DB::statement('DROP TRIGGER reject_grade_audit');
            }
            $this->actingAs($head)->post('/grading/review', $key + ['action' => 'approve'])->assertRedirect();
            $this->post('/grading/review', $key + ['action' => 'approve'])->assertForbidden();
        }
        $this->assertDatabaseHas('final_grade_revisions', ['grade' => 100]);
        $this->actingAs($student)->get('/grading/report')->assertOk()->assertSee('Research')->assertSee('Passed');
        $this->actingAs($this->account('registrar'))->get('/grading/report')->assertOk()
            ->assertSee('Learner, Test')->assertSee('Example')->assertSee('2026-2027')
            ->assertSee('Enrollment #'.$enrollment->id)->assertSee('Research')
            ->assertSee('data-label="Final grade"', false)->assertSee('Passed')->assertDontSee('No grades released yet');
        $other = $this->account('student');
        Student::create(['first_name' => 'Other', 'last_name' => 'Learner', 'user_id' => $other->id]);
        $this->actingAs($other)->get('/grading/report')->assertOk()->assertDontSee('Research')
            ->assertDontSee('Learner, Test')->assertSee('No grades released yet');
        $this->actingAs($teacher)->post('/grading/teach', $key + ['action' => 'correction', 'score_id' => DB::table('assessment_scores')->max('id'), 'proposed' => 0, 'reason' => 'Reviewed original', 'supporting_reference' => 'Test evidence'])->assertRedirect();
        $this->actingAs($head)->post('/grading/review', $key + ['action' => 'accept_correction', 'correction' => DB::table('grade_corrections')->value('id')])->assertRedirect();
        $this->assertDatabaseCount('term_grade_revisions', 4);
        $this->assertDatabaseCount('final_grade_revisions', 2);
        $this->assertDatabaseHas('final_grade_revisions',['grade'=>89]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'grading.accept_correction']);
        $this->actingAs($admin)->post('/grading/configure',['action'=>'version','version'=>'future-test','year_start'=>2027,'method'=>'zero_based','confirmation'=>'Fictional test authorization'])->assertRedirect();
        $this->assertDatabaseHas('grading_policies',['version'=>'strengthened_shs_2026_v1','method'=>'transmuted']);
        $this->assertDatabaseHas('grading_policies',['version'=>'future-test','method'=>'zero_based']);
        $this->assertDatabaseCount('term_grade_revisions',4);
        $this->assertEquals(87,$legacy->fresh()->grade);
    }
}
