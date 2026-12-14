<?php

namespace App\Http\Controllers;

use App\Support\Options;
use App\Models\{CourseEnrollment, Document, Enrollment, RecordCorrection, Student, Trainee};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RegistrarController extends Controller
{
    private function model(string $type): string
    {
        return match ($type) { 'student' => Student::class, 'trainee' => Trainee::class, default => abort(404) };
    }

    public function learners(Request $request)
    {
        $filters = $request->validate(['q' => 'nullable|string|max:150', 'type' => 'nullable|in:student,trainee', 'missing' => 'nullable|boolean']);
        $type = $filters['type'] ?? 'student';
        $identifier = $type === 'student' ? 'lrn' : 'lto_client_id';
        $query = $this->model($type)::query();
        foreach (preg_split('/[\s,]+/', $filters['q'] ?? '', -1, PREG_SPLIT_NO_EMPTY) as $term) {
            $query->matchingProfile($term, [$identifier]);
        }
        if ($request->boolean('missing')) $query->where(fn ($q) => $q->whereNull($identifier)->orWhere($identifier, ''));
        $relation = $type === 'student' ? 'enrollments' : 'courseEnrollments';
        if ($request->boolean('enrolled')) {
            $query->whereHas($relation);
        }
        $query->withCount($relation.' as enrollment_count');
        $rows = $query->inNameOrder()->paginate(15, ['*'], $type.'_page')->withQueryString();
        return view('registrar.learners', compact('type', 'rows'));
    }

    public function learner(string $type, int $id)
    {
        $owner = $this->model($type)::with('documents.reviewer')->findOrFail($id);
        $student = $type === 'student';
        $history = $student ? $owner->enrollments()->with('section')->latest('id')->get() : $owner->courseEnrollments()->with('course')->latest('id')->get();
        $otherType = $student ? 'trainee' : 'student';
        $linked = $owner->person->$otherType()->value('id');
        $fields = ['first_name', 'middle_name', 'last_name', 'birthdate', $student ? 'lrn' : 'lto_client_id'];
        return view('registrar.learner', compact('type','owner','history','student','otherType','linked','fields'));
    }

    public function enrollments(Request $request)
    {
        $status = $request->validate(['status' => 'sometimes|in:pending,flagged,reviewed'])['status'] ?? 'pending';
        $lists = [
            'student' => Enrollment::with('student','section')->where('review_status',$status)->latest('id')->paginate(15,['*'],'shs_page')->withQueryString(),
            'trainee' => CourseEnrollment::with('trainee','course')->where('review_status',$status)->latest('id')->paginate(15,['*'],'driving_page')->withQueryString(),
        ];
        return view('registrar.enrollments', compact('status','lists'));
    }

    public function reviewEnrollment(Request $request, string $type, int $id)
    {
        $this->model($type);
        $class = $type === 'student' ? Enrollment::class : CourseEnrollment::class;
        $data = $request->validate(['status'=>'required|in:reviewed,flagged','note'=>'required_if:status,flagged|nullable|string|max:500']);
        $class::findOrFail($id)->update(['review_status'=>$data['status'], 'review_note'=>$data['note'] ?? null,
            'reviewed_by'=>$request->user()->id,'reviewed_at'=>now()]);
        return back()->with('success', 'Enrollment review saved.');
    }

    public function documents(Request $request)
    {
        $status = $request->validate(['status'=>'sometimes|in:missing,submitted,verified,replacement'])['status'] ?? 'submitted';
        $documents = Document::with('documentable','reviewer')->where('review_status',$status)->latest('id')->paginate(20)->withQueryString();
        return view('registrar.documents', compact('status','documents'));
    }

    public function requirement(Request $request, string $type, int $id)
    {
        $data = $request->validate(['title'=>'required|string|max:150']);
        DB::transaction(function () use ($data,$type,$id) {
            $owner = $this->model($type)::lockForUpdate()->findOrFail($id);
            $owner->documents()->firstOrCreate(['title'=>$data['title']], ['path'=>'','original_name'=>'','review_status'=>'missing']);
        });
        return back()->with('success', 'Requirement recorded.');
    }

    public function reviewDocument(Request $request, Document $document)
    {
        $data = $request->validate(['status'=>'required|in:verified,replacement','note'=>'required_if:status,replacement|nullable|string|max:500',
            'file_version'=>'required|string']);
        if ($data['status'] === 'verified' && ($document->path !== $data['file_version'] || ! $document->readable())) {
            return back()->with('error', 'Cannot verify this file. Reload the document or request a replacement.');
        }
        $changed = Document::whereKey($document->id)->where('path',$data['file_version'])->where('path','!=','')->where('review_status','submitted')
            ->update(['review_status'=>$data['status'],'review_note'=>$data['note'] ?? null,'reviewed_by'=>$request->user()->id,'reviewed_at'=>now()]);
        return back()->with($changed ? 'success' : 'error', $changed ? 'Document review saved.' : 'The document changed. Reload it before reviewing.');
    }

    public function corrections(Request $request)
    {
        $status = $request->validate(['status'=>'sometimes|in:pending,applied,declined'])['status'] ?? 'pending';
        $rows = RecordCorrection::with('learner','requester','reviewer')->where('status',$status)->latest('id')->paginate(20)->withQueryString();
        return view('registrar.corrections', compact('rows','status'));
    }

    private function valueRules(string $field, string $type, int $id): array
    {
        return match ($field) {
            'birthdate' => ['required','date_format:Y-m-d','before:'.Options::today()->toDateString()],
            'lrn' => ['required','digits:12',Rule::unique('students','lrn')->ignore($id)],
            'lto_client_id' => ['required','string','max:50'],
            default => ['required','string','max:100'],
        };
    }

    public function requestCorrection(Request $request, string $type, int $id)
    {
        $owner = $this->model($type)::findOrFail($id);
        $idField = $type === 'student' ? 'lrn' : 'lto_client_id';
        $data = $request->validate(['field'=>['required',Rule::in(['first_name','middle_name','last_name','birthdate',$idField])], 'reason'=>'required|string|max:500']);
        $field = $data['field'];
        $value = $request->validate(['value'=>$this->valueRules($field,$type,$id)])['value'];
        $old = $owner->$field;
        if ($field === 'birthdate') $old = $owner->birthdate?->toDateString();
        if ($old === $value) return back()->with('error', 'The proposed value already matches the record.');
        $correction=RecordCorrection::create(['learner_type'=>$type,'learner_id'=>$id,'field'=>$field,'original_value'=>$old,
            'corrected_value'=>$value,'reason'=>$data['reason'],'requested_by'=>$request->user()->id]);
        \App\Support\Audit::record('identity','correction.requested','record_corrections',$correction->id,['field'=>$field,'learner_id'=>$id,'learner_type'=>$type]);
        return back()->with('success', 'Correction added to the review queue.');
    }

    public function decide(Request $request, int $id)
    {
        $decision = $request->validate(['decision'=>'required|in:applied,declined'])['decision'];
        return DB::transaction(function () use ($request,$id,$decision) {
            $row = RecordCorrection::lockForUpdate()->findOrFail($id);
            if ($row->status !== 'pending') return back()->with('error','This request has already been reviewed.');
            if ($decision === 'applied') {
                $owner = $this->model($row->learner_type)::lockForUpdate()->findOrFail($row->learner_id);
                if (in_array($row->field, \App\Models\Person::FIELDS, true)) {
                    $owner->setRelation('person', $owner->person()->lockForUpdate()->firstOrFail());
                }
                $old = $row->field === 'birthdate' ? $owner->birthdate?->toDateString() : $owner->{$row->field};
                if ($old !== $row->original_value) return back()->with('error','The record changed since this request. Review its current value.');
                validator(['value'=>$row->corrected_value], ['value'=>$this->valueRules($row->field,$row->learner_type,$owner->id)])->validate();
                $owner->update([$row->field=>$row->corrected_value]);
            }
            \App\Support\Audit::record('identity','correction.reviewed','record_corrections',$row->id,['field'=>$row->field,'before'=>$row->status,'after'=>$decision]);
            $row->update(['status'=>$decision,'reviewed_by'=>$request->user()->id,'reviewed_at'=>now()]);
            return back()->with('success','Correction decision saved.');
        });
    }
}
