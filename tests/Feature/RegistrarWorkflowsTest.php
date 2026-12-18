<?php

namespace Tests\Feature;

use App\Models\{Document, RecordCorrection, Section, Student, Trainee, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegistrarWorkflowsTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create(['name'=>ucfirst($role),'email'=>$role.'@example.test','password'=>'example-password','role'=>$role,'is_active'=>true]);
    }

    public function test_enrollment_setup_links_follow_workspace_permissions(): void
    {
        $url = route('enrollments.create');
        $this->actingAs($this->user('admin'))->get($url)->assertOk()
            ->assertSee(route('academic-terms.create'))->assertSee(route('sections.create'))
            ->assertSee('No active students')->assertSee('Register a student');
        $this->actingAs($this->user('shs_staff'))->get($url)->assertOk()
            ->assertSee(route('sections.create'))->assertDontSee(route('academic-terms.create'))
            ->assertSee('Ask an administrator to add an academic term.');
        $this->actingAs($this->user('registrar'))->get($url)->assertOk()
            ->assertSee(route('students.create'))->assertDontSee(route('sections.create'))
            ->assertDontSee(route('academic-terms.create'))->assertSee('Ask SHS staff to add a section.');
    }

    public function test_registrar_registers_and_enrolls_shs_students_without_department_edit_access(): void
    {
        $this->actingAs($this->user('registrar'));
        $this->get(route('registrar.learners'))->assertOk()->assertSee('Enroll student')->assertSee('Register student');
        $this->get(route('students.create'))->assertOk()->assertDontSee('create_account');
        $response = $this->post(route('students.store'), [
            'first_name' => 'Robin', 'last_name' => 'Lake', 'grade_level' => '11', 'status' => 'active',
        ])->assertSessionHasNoErrors();
        $student = Student::sole();
        $url = route('enrollments.create', ['student_id' => $student->id]);
        $response->assertRedirect($url);
        $this->get($url)->assertOk()
            ->assertSee('value="'.$student->id.'" selected>Lake, Robin', false)
            ->assertDontSee('value="dropped"', false)->assertDontSee('value="completed"', false);
        $section = Section::create(['name' => 'North', 'grade_level' => '11']);
        $data = ['student_id' => $student->id, 'section_id' => $section->id, 'academic_term_id' => $this->term('2026-2027')->id,
            'fee' => '250.50', 'status' => 'enrolled'];
        $profile = route('registrar.learner', ['student', $student]);
        $this->post(route('enrollments.store'), $data)->assertRedirect($profile);
        $this->get($profile)->assertOk()->assertSee($url)->assertSee('North');
        $this->post(route('enrollments.store'), $data)->assertSessionHasErrors('student_id');
        $this->assertSame(250.5, $student->total_charges);
        $this->get(route('students.edit', $student))->assertForbidden();
        $this->delete(route('enrollments.destroy', $student->enrollments()->sole()))->assertForbidden();
        $this->actingAs($this->user('driving_staff'))->get($url)->assertForbidden();
    }

    public function test_registrar_enrolls_new_and_existing_trainees_without_changing_profiles_or_taking_payments(): void
    {
        $this->actingAs($this->user('registrar'));
        $course = \App\Models\Course::create(['code' => 'TDC', 'name' => 'Theory', 'fee' => 300]);
        $data = ['course_id' => $course->id, 'program_type' => 'TDC', 'enrolled_at' => '2026-12-14', 'status' => 'ongoing'];
        $this->get(route('registrar.learners', ['type' => 'trainee']))->assertSee('Enroll trainee');
        $this->get(route('course-enrollments.create', ['new_applicant' => 1]))->assertOk()
            ->assertSee('name="new_applicant"', false)->assertSee('Surname')->assertDontSee('create_account');
        $this->post(route('course-enrollments.store'), $data + [
            'new_applicant' => 1, 'first_name' => 'Taylor', 'last_name' => 'Lake', 'birthdate' => '2000-01-01',
            'email' => 'taylor@example.test', 'sex' => 'Female', 'marital_status' => 'Single', 'contact_no' => '5550105',
        ])->assertSessionHasNoErrors()->assertRedirect(route('registrar.learner', ['trainee', Trainee::sole()]));
        $trainee = Trainee::create(['first_name' => 'Jamie', 'last_name' => 'Example']);
        $url = route('course-enrollments.create', ['trainee_id' => $trainee->id]);
        $this->get($url)->assertOk()->assertSee('Example, Jamie')->assertDontSee('Surname')->assertDontSee('TDC batches');
        $data += ['trainee_id' => $trainee->id, 'first_name' => 'Change', 'amount_paid' => 100, 'create_account' => 1];
        $this->post(route('course-enrollments.store'), $data)->assertRedirect(route('registrar.learner', ['trainee', $trainee]));
        $this->post(route('course-enrollments.store'), $data)->assertSessionHasErrors('course_id');
        $this->assertSame('Jamie', $trainee->fresh()->first_name);
        $this->assertNull($trainee->fresh()->user_id);
        $this->assertSame(300.0, $trainee->total_charges);
        $this->assertDatabaseCount('payments', 0);
        $this->get(route('trainees.edit', $trainee))->assertForbidden();
        $this->actingAs($this->user('shs_staff'))->get($url)->assertForbidden();
    }

    public function test_directory_filters_and_return_link_keep_the_selected_department(): void
    {
        $this->actingAs($this->user('registrar'));
        $learner = Student::create(['first_name' => 'Jules', 'last_name' => 'River']);
        Student::create(['first_name' => 'Robin', 'last_name' => 'River']);
        $section = Section::create(['name' => 'East', 'grade_level' => '11']);
        $learner->enrollments()->create(['section_id' => $section->id, 'academic_term_id' => $this->term('2026-2027')->id]);
        $filters = ['q' => 'River', 'missing' => 1, 'enrolled' => 1, 'student_page' => 1];
        $list = route('registrar.learners', ['type' => 'student'] + $filters);
        $detail = route('registrar.learner', ['student', $learner] + $filters);
        $this->get($list)->assertOk()->assertSee('River, Jules')->assertDontSee('River, Robin')
            ->assertSee($detail)->assertViewHas('rows', fn ($rows) => $rows->first()->enrollment_count == 1);
        $this->get($detail)->assertOk()->assertSee($list)->assertSee('Add requirement')->assertSee('Submit correction');
        $this->get(route('registrar.learners', ['type' => 'trainee', 'q' => 'River']))
            ->assertOk()->assertSee('No matching learners.')->assertSee('Missing LTO Client ID');
    }

    public function test_registrar_reviews_enrollment_and_corrects_identifier_with_history(): void
    {
        $registrar = $this->user('registrar');
        $s = Student::create(['first_name'=>'Taylor','last_name'=>'Example']);
        $t = Trainee::create(['first_name'=>'Jamie','last_name'=>'Driver','lto_client_id'=>'LTO-123']);
        $section = Section::create(['name'=>'Test section','grade_level'=>'11']);
        $e = $s->enrollments()->create(['section_id'=>$section->id,'academic_term_id' => $this->term('2026-2027', '1st')->id]);
        $this->actingAs($registrar)->get(route('registrar.learners',['type'=>'trainee','q'=>'LTO-123']))->assertOk()->assertSee('Driver, Jamie')->assertDontSee('Example, Taylor');
        $this->get(route('registrar.learner',['student',$s]))->assertOk()->assertSee('Test section');
        $this->get(route('registrar.enrollments'))->assertOk()->assertSee('Missing identifier');
        $this->post(route('registrar.review-enrollment',['student',$e]),['status'=>'flagged','note'=>'Confirm LRN'])->assertSessionHas('success');
        $this->get(route('registrar.enrollments',['status'=>'flagged']))->assertSee('Confirm LRN');
        $this->get(route('reports.index'))->assertOk()->assertSee('1 enrolled students missing an LRN');
        $this->post(route('registrar.request-correction',['student',$s]),['field'=>'lrn','value'=>'001234567890','reason'=>'Registration form confirmed'])->assertSessionHas('success');
        $row = RecordCorrection::sole();
        $this->get(route('registrar.corrections'))->assertOk()->assertSee('Registration form confirmed');
        $this->post(route('registrar.decide',$row),['decision'=>'applied'])->assertSessionHas('success');
        $this->assertSame('001234567890',$s->fresh()->lrn);
        $this->assertSame($registrar->id,$row->fresh()->reviewed_by);
        $this->post(route('registrar.decide',$row),['decision'=>'applied'])->assertSessionHas('error');
        $this->post(route('registrar.review-enrollment',['student',$e]),['status'=>'reviewed'])->assertSessionHas('success');
        $this->get(route('reports.show','deped-review'))->assertSee('001234567890');
        $this->get(route('reports.show','financial'))->assertNotFound();
        $this->get(route('attendance.index',['export'=>'csv']))->assertOk()->assertDownload();
        $this->actingAs($this->user('cashier'))->get(route('registrar.corrections'))->assertForbidden();
    }

    public function test_unconfigured_storage_preserves_existing_files_and_blocks_new_uploads(): void
    {
        config(['filesystems.default' => 's3', 'filesystems.disks.s3.bucket' => null]);
        $this->actingAs($this->user('shs_staff'));
        $student = Student::create(['first_name' => 'Taylor', 'last_name' => 'Example']);
        $doc = $student->documents()->create([
            'title' => 'Proof', 'path' => 'documents/proof.pdf', 'original_name' => 'proof.pdf',
            'uploaded_by' => auth()->id(),
        ]);
        $this->from('/')->post(route('documents.store', ['student', $student]), [
            'title' => 'Test', 'file' => UploadedFile::fake()->create('test.pdf', 5, 'application/pdf'),
        ])->assertSessionHas('error');
        $this->get(route('documents.download', $doc))->assertRedirect('/')->assertSessionHas('error');
        $this->delete(route('documents.destroy', $doc))->assertSessionHas('error');
        $this->assertSame($doc->path, Document::sole()->path);
        $this->actingAs($this->user('registrar'))->post(route('registrar.review-document', $doc), [
            'status' => 'verified', 'file_version' => $doc->path,
        ])->assertSessionHas('error');
        $this->assertSame('submitted', $doc->fresh()->review_status);
    }

    public function test_requirement_can_be_submitted_replaced_and_verified(): void
    {
        Storage::fake();
        $registrar=$this->user('registrar');
        $staff=$this->user('shs_staff');
        $s=Student::create(['first_name'=>'Taylor','last_name'=>'Example']);
        $this->actingAs($registrar)->post(route('registrar.requirement',['student',$s]),['title'=>'Birth certificate'])->assertSessionHas('success');
        $doc=Document::sole();
        $this->get(route('registrar.documents',['status'=>'missing']))->assertOk()->assertSee('Birth certificate');
        foreach (['replacement','verified'] as $status) {
            $this->actingAs($staff)->post(route('documents.store',['student',$s]),[
                'requirement_id'=>$doc->id,'file'=>UploadedFile::fake()->createWithContent('proof.pdf', '%PDF-1.4 test'),
            ])->assertSessionHas('success');
            $doc->refresh();
            $this->assertSame('submitted',$doc->review_status);
            $this->actingAs($registrar)->get(route('documents.download',$doc))->assertDownload('proof.pdf');
            $this->post(route('registrar.review-document',$doc),['status'=>$status,'file_version'=>$doc->path,'note'=>'Checked supporting evidence'])->assertSessionHas('success');
            $this->assertSame($status,$doc->fresh()->review_status);
        }
        $this->get(route('registrar.documents',['status'=>'verified']))->assertOk()->assertSee('Checked supporting evidence')->assertSee('Registrar');
    }
}
