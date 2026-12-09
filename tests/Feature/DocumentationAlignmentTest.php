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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentationAlignmentTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create(['role' => $role, 'name' => ucfirst($role), 'email' => fake()->unique()->safeEmail(), 'password' => 'fictional-password', 'is_active' => true]);
    }

    public function test_shared_identity_requires_confirmation_and_keeps_department_records_separate(): void
    {
        $name = ['first_name' => 'Sample', 'last_name' => 'Learner'];
        $s = Student::create($name + ['email' => 'sample@example.test', 'lrn' => '123456789012']);
        $t = Trainee::create($name + ['contact_no' => '5550101', 'lto_client_id' => 'LTO-001']);
        $other = Trainee::create($name);
        $pair = ['student_id' => $s->id, 'trainee_id' => $t->id, 'source' => 'student'];
        $this->actingAs($this->user('shs_staff'))->post(route('profiles.link'), $pair)->assertForbidden();
        $this->actingAs($this->user('admin'))->get(route('profiles.index'))->assertOk()->assertViewHas('pairs', fn ($pairs) => $pairs->total() === 2);
        $this->post(route('profiles.link'), $pair)->assertSessionHas('success');
        $this->post(route('profiles.link'), $pair)->assertSessionHas('error');
        $this->assertSame('5550101', $s->refresh()->contact_no);
        $this->assertSame($s->email, $t->refresh()->email);
        $t->update(['email' => 'new@example.test']);
        $this->assertSame($t->email, $s->refresh()->email);
        $s->update(['contact_no' => '5550202']);
        $this->assertSame($s->contact_no, $t->refresh()->contact_no);
        $this->assertNull($other->refresh()->email);
        $this->assertSame('LTO-001', $t->lto_client_id);
        $this->assertDatabaseCount('shared_profiles', 1);
    }

    public function test_printed_collections_use_the_selected_dates_and_report_permissions(): void
    {
        $student = Student::create(['first_name' => 'Sample', 'last_name' => 'Payer']);
        foreach (['2026-08-31' => 'EARLIER-OR', '2026-09-01' => 'SEPTEMBER-OR'] as $date => $number) {
            $student->payments()->create(['paid_at' => $date, 'or_number' => $number, 'amount' => 100]);
        }
        $url = route('reports.show', ['collections', 'export' => 'print', 'from' => '2026-09-01', 'to' => '2026-09-30']);
        $this->actingAs($this->user('admin'))->get($url)->assertOk()->assertViewIs('reports.print')
            ->assertSee('2026-09-30')->assertSee('SEPTEMBER-OR')->assertSee('TOTAL')->assertDontSee('EARLIER-OR');
        $this->actingAs($this->user('registrar'))->get($url)->assertNotFound();
    }

    public function test_shs_and_driving_reschedules_reach_only_the_assigned_portals_and_exports_include_ids(): void
    {
        $section = Section::create(['name' => 'Test section', 'grade_level' => '11']);
        $subject = Subject::create(['code' => 'SAMPLE', 'name' => 'Sample subject', 'grade_level' => '11', 'semester' => '1st']);
        $teacher = $this->user('teacher');
        $student = Student::create(['first_name' => 'Test', 'last_name' => 'Student', 'user_id' => $this->user('student')->id, 'lrn' => '001234567890']);
        $student->enrollments()->create(['section_id' => $section->id, 'academic_term_id' => $this->term('2026-2027', '1st')->id]);
        $class = ClassSchedule::create(['section_id' => $section->id, 'subject_id' => $subject->id, 'teacher_id' => $teacher->id, 'room_id' => \App\Models\Room::create(['code'=>'Room A','name'=>'A','capacity'=>40])->id,
            'day' => 'Monday', 'start_time' => '09:00', 'end_time' => '10:00']);
        $class->update(['room_id' => \App\Models\Room::create(['code'=>'Room B','name'=>'B','capacity'=>40])->id]);
        $this->actingAs($teacher)->get(route('portal.notices'))->assertOk()->assertSee('Room B');
        $this->actingAs($student->user)->get(route('portal.notices'))->assertOk()->assertSee('Room A');
        $trainee = Trainee::create(['first_name' => 'Test', 'last_name' => 'Driver', 'user_id' => $this->user('trainee')->id, 'lto_client_id' => 'LTO-0042']);
        $instructor = Instructor::create(['name' => 'Instructor', 'user_id' => $this->user('instructor')->id]);
        $course = Course::create(['name' => 'Driving theory', 'code' => 'TDC']);
        $ce = $trainee->courseEnrollments()->create(['course_id' => $course->id, 'enrolled_at' => '2026-12-01']);
        $session = TrainingSession::create(['course_enrollment_id' => $ce->id, 'instructor_id' => $instructor->id,
            'session_date' => '2026-12-02', 'start_time' => '13:00', 'end_time' => '14:00', 'status' => 'scheduled']);
        $session->update(['session_date' => '2026-12-03']);
        foreach ([$instructor->user, $trainee->user] as $recipient) {
            $this->actingAs($recipient)->get(route('portal.notices'))->assertOk()->assertSee('2026-12-03')->assertDontSee('Room B');
        }
        $this->actingAs($this->user('trainee'))->get(route('portal.notices'))->assertDontSee('Driving theory');
        $this->actingAs($this->user('shs_staff'))->get(route('reports.show', 'lto-review'))->assertNotFound();
        $csv = $this->get(route('reports.show', ['deped-review', 'export' => 'csv']))->assertOk()->streamedContent();
        $this->assertStringContainsString('001234567890', $csv);
        $this->actingAs($this->user('driving_staff'))->get(route('reports.show', 'deped-review'))->assertNotFound();
        $csv = $this->get(route('reports.show', ['lto-review', 'export' => 'csv']))->assertOk()->streamedContent();
        $this->assertStringContainsString('LTO-0042', $csv);
    }
}
