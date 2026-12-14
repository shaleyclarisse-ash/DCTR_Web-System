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

    public function test_sf1_returns_to_the_selection_form_without_exporting_an_empty_section(): void
    {
        $this->actingAs($this->user('registrar'));
        $section = Section::create(['name' => 'North', 'grade_level' => '11']);
        $selection = ['type' => 'sf1', 'school_year' => $this->term('2026-2027')->school_year, 'section_id' => $section->id];
        foreach (['preview', 'print', 'xlsx'] as $format) {
            $this->get(route('reports.show', $selection + ['export' => $format]))
                ->assertRedirect(route('reports.show', $selection))->assertSessionHas('error');
        }
        $this->get(route('reports.show', $selection))->assertOk()->assertSee('No learners enrolled')
            ->assertDontSee('class="roster"', false)->assertDontSee('window.print()');
        $this->assertDatabaseMissing('audit_logs', ['action' => 'export.authorized', 'record_type' => 'sf1']);
    }

    public function test_sf1_exports_the_section_register_once_per_learner_across_terms(): void
    {
        $section = Section::create(['name' => 'North', 'grade_level' => '11']);
        $other = Section::create(['name' => 'South', 'grade_level' => '11']);
        $first = $this->term('2026-2027', '1st');
        $second = $this->term('2026-2027', '2nd');
        $student = Student::create(['first_name' => 'Learner', 'last_name' => 'Alpha', 'lrn' => '001234567890',
            'birthdate' => '2010-06-06', 'sex' => 'Female', 'guardian_name' => '=sample']);
        foreach ([$first, $second] as $term) {
            $student->enrollments()->create(['section_id' => $section->id, 'academic_term_id' => $term->id]);
        }
        foreach (range(1, 49) as $number) {
            $peer = Student::create(['first_name' => 'Peer', 'last_name' => sprintf('Zulu%02d', $number)]);
            $peer->enrollments()->create(['section_id' => $section->id, 'academic_term_id' => $first->id]);
        }
        $excluded = Student::create(['first_name' => 'Outside', 'last_name' => 'Aardvark']);
        $excluded->enrollments()->create(['section_id' => $other->id, 'academic_term_id' => $first->id]);
        $excluded->enrollments()->create(['section_id' => $section->id, 'academic_term_id' => $this->term('2025-2026')->id]);

        $url = route('reports.show', ['sf1', 'school_year' => $first->school_year, 'section_id' => $section->id, 'export' => 'xlsx']);
        $this->actingAs($this->user('driving_staff'))->get($url)->assertNotFound();
        $options = ['type' => 'sf1', 'school_year' => $first->school_year, 'section_id' => $section->id];
        $preview = route('reports.show', $options + ['export' => 'preview']);
        $print = route('reports.show', $options + ['export' => 'print']);
        $this->get($preview)->assertNotFound();
        $this->get($print)->assertNotFound();
        $this->actingAs($this->user('registrar'))->get(route('reports.show', 'sf1'))
            ->assertOk()->assertSee('value="preview" formtarget="_blank">Preview report', false)
            ->assertSee('Print report')->assertSee('Download SF1 workbook');
        $this->get($preview)->assertOk()->assertSee('001234567890')->assertSee('Zulu49, Peer')
            ->assertDontSee('Aardvark')->assertSee($print)->assertSee($url)->assertDontSee('window.print()');
        $before = \Illuminate\Support\Facades\DB::table('audit_logs')->where('action', 'export.authorized')->count();
        $printed = $this->get($print)->assertOk()->assertSee('001234567890')->assertSee('Zulu49, Peer')
            ->assertDontSee('Aardvark')->assertSee('window.print()');
        $document = new \DOMDocument;
        $this->assertSame($before + 1, \Illuminate\Support\Facades\DB::table('audit_logs')->where('action', 'export.authorized')->count());
        $document->loadHTML($printed->getContent(), LIBXML_NOERROR);
        $xpath = new \DOMXPath($document);
        $roster = '//table[@class="roster"]';
        $this->assertSame(50, $xpath->query($roster.'/tbody/tr')->length);
        $this->assertSame(19, $xpath->query($roster.'/tbody/tr[1]/td')->length);
        $this->assertSame('ADDRESS', $xpath->evaluate('string('.$roster.'/thead/tr/th[@colspan="4"])'));
        $this->assertSame('06/06/2010', $xpath->evaluate('string('.$roster.'/tbody/tr[1]/td[5])'));
        $this->assertSame('15', $xpath->evaluate('string('.$roster.'/tbody/tr[1]/td[6])'));
        $this->assertSame('=sample', $xpath->evaluate('string('.$roster.'/tbody/tr[1]/td[16])'));
        $printed->assertSee('List and Code of Indicators')->assertSee('Certified Correct')
            ->assertSee('Female: 1')->assertSee('Total: 50')->assertSee('Sex unset: 49');
        $bytes = $this->get($url)->assertOk()->assertDownload()->streamedContent();
        $file = tempnam(sys_get_temp_dir(), 'sf1');
        try {
            file_put_contents($file, $bytes);
            $book = \PhpOffice\PhpSpreadsheet\IOFactory::load($file);
            $this->assertSame(2, $book->getSheetCount());
            $sheet = $book->getSheet(0);
            $this->assertSame('North', $sheet->getCell('X6')->getValue());
            $this->assertSame('001234567890', $sheet->getCell('B10')->getValue());
            $this->assertSame('F', $sheet->getCell('G10')->getValue());
            $this->assertEquals(15, $sheet->getCell('I10')->getValue());
            $this->assertSame('s', $sheet->getCell('X10')->getDataType());
            $this->assertSame('Zulu49, Peer', $book->getSheet(1)->getCell('C10')->getValue());
            $this->assertTrue($sheet->getRowDimension(58)->getVisible());
            $this->assertTrue($book->getSheet(1)->getRowDimension(10)->getVisible());
            $this->assertFalse($book->getSheet(1)->getRowDimension(11)->getVisible());
            $this->assertFalse($book->getSheet(1)->getRowDimension(58)->getVisible());
            $this->assertTrue($book->getSheet(1)->getRowDimension(59)->getVisible());
            $this->assertStringContainsString('Total: 50', $book->getSheet(1)->getCell('S63')->getValue());
            $this->assertDatabaseHas('audit_logs', ['action' => 'export.authorized', 'record_type' => 'sf1']);
        } finally {
            unlink($file);
        }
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
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-08-31 22:30:00', 'UTC'));
        $this->get(route('reports.show', 'collections'))->assertOk()
            ->assertSee('SEPTEMBER-OR')->assertDontSee('EARLIER-OR');
        $this->assertSame('2026-09-01', \App\Support\Options::today()->toDateString());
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
