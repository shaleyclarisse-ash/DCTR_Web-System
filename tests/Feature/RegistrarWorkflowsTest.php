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
