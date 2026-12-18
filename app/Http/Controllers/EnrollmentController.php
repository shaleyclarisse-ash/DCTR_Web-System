<?php

namespace App\Http\Controllers;

use App\Models\AcademicTerm;
use App\Models\Enrollment;
use App\Models\Charge;
use App\Models\Section;
use App\Models\Student;
use App\Support\Options;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Senior High School enrollment. */
class EnrollmentController extends CrudController
{
    protected string $createView = 'enrollments.create';

    protected function model(): string { return Enrollment::class; }
    protected function title(): string { return 'Enrollments'; }
    protected function route(): string { return 'enrollments'; }
    protected function with(): array { return ['student', 'section']; }
    protected function searchable(): bool { return true; }

    protected function applySearch(Builder $q, string $term): void
    {
        $q->where(function ($w) use ($term) {
            $w->whereHas('academicTerm', fn ($p) => $p->whereLike('school_year', "%{$term}%")->orWhereLike('semester', "%{$term}%"))
              ->orWhereHas('student', fn ($s) => $s->matchingProfile($term, ['lrn']))
              ->orWhereHas('section', fn ($s) => $s->whereLike('name', "%{$term}%")->orWhereLike('strand', "%{$term}%"));
        });
    }

    protected function columns(): array
    {
        return [
            'Student'     => fn ($r) => $r->student->full_name,
            'Section'     => fn ($r) => $r->section->label,
            'School year' => 'school_year',
            'Semester'    => 'semester',
            'Fee'         => fn ($r) => '₱'.number_format($r->fee, 2),
            'Status'      => fn ($r) => $this->badge($r->status),
        ];
    }

    protected function fields(?Model $record = null): array
    {
        return [
            ['name' => 'student_id', 'label' => 'Student', 'type' => 'select', 'rules' => 'required', 'default' => request()->integer('student_id'),
                'options' => fn () => Student::where('status', 'active')->orWhere('id', $record?->student_id)->inNameOrder()->get()
                    ->mapWithKeys(fn ($s) => [$s->id => $s->full_name.($s->lrn ? " ({$s->lrn})" : '')])->all()],
            ['name' => 'section_id', 'label' => 'Section', 'type' => 'select', 'rules' => 'required',
                'options' => fn () => Section::orderBy('grade_level')->orderBy('name')->get()->mapWithKeys(fn ($s) => [$s->id => $s->label])->all()],
            ['name' => 'academic_term_id', 'label' => 'Academic term', 'type' => 'select',
                'rules' => 'required|integer|exists:academic_terms,id', 'options' => fn () => AcademicTerm::choices(),
                'default' => AcademicTerm::active()?->id],
            ['name' => 'fee', 'label' => 'Tuition / fees (₱) - added to the account on enrollment', 'type' => 'number', 'step' => '0.01', 'rules' => 'required|numeric|decimal:0,2|min:0|max:9999999', 'virtual'=>true, 'default' => 0],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'rules' => 'required', 'default' => 'enrolled',
                'options' => Options::make(auth()->user()->hasRole('registrar') ? ['enrolled'] : ['enrolled', 'dropped', 'completed'])],
        ];
    }

    protected function validateExtra(array $data, ?Model $record): void
    {
        $errors = [];

        if ($record && $record->academic_term_id != $data['academic_term_id']
            && ($record->grades()->exists() || $record->attendances()->exists())) {
            $errors['academic_term_id'] = 'An enrollment with grades or attendance must keep its recorded term.';
        }
        Student::whereKey(array_filter([$record?->student_id, $data['student_id']]))->orderBy('id')->lockForUpdate()->get(['id']);
        $section = Section::lockForUpdate()->findOrFail($data['section_id']);
        $duplicate = Enrollment::where('student_id', $data['student_id'])
            ->where('academic_term_id', $data['academic_term_id'])
            ->when($record, fn ($q) => $q->where('id', '!=', $record->id))->lockForUpdate()->first(['id']);
        if ($duplicate) {
            $errors['student_id'] = 'This student is already enrolled for that school year and semester.';
        }

        if ($data['status'] === 'enrolled') {
            $enrolled = Enrollment::where('section_id', $section->id)->where('status', 'enrolled')
                ->where('academic_term_id', $data['academic_term_id'])
                ->when($record, fn ($q) => $q->where('id', '!=', $record->id))->lockForUpdate()->pluck('id')->count();
            if ($enrolled >= $section->capacity) {
                $errors['section_id'] = "This section is already full ({$section->capacity} students).";
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    public function store(Request $request)
    {
        return DB::transaction(fn () => parent::store($request), 3);
    }

    public function update(Request $request, $id)
    {
        return DB::transaction(function () use ($request, $id) {
            Enrollment::lockForUpdate()->findOrFail($id);

            return parent::update($request, $id);
        }, 3);
    }

    protected function saved(Model $record, array $data, bool $created, Request $request): ?string
    {
        $record->load('academicTerm');
        $charge = Charge::where('enrollment_id', $record->id)->lockForUpdate()->first();
        if (! $created && ! $charge) {
            if (! $record->wasChanged(['student_id', 'academic_term_id']) && (string)$record->fee === number_format((float)$data['fee'],2,'.','')) {
                return null;
            }
            $previous = $record->getPrevious() + $record->getAttributes();
            $term = AcademicTerm::findOrFail($previous['academic_term_id']);
            $previousDescription = "Tuition/fees SY {$term->school_year} - {$term->semester} Sem";
            if ($previous['fee'] > 0 || Charge::where('payable_type', 'student')->where('payable_id', $previous['student_id'])
                ->whereNull('enrollment_id')->where('description', $previousDescription)->exists()) {
                throw ValidationException::withMessages(['fee' => 'The original tuition charge could not be identified. Reconcile this enrollment with the student account before changing billing details.']);
            }
        }
        if ($charge || $data['fee'] > 0) {
            if ($charge) {
                $original=\App\Support\PaymentLedger::cents($charge->amount);
                $applied=$original-\App\Support\PaymentLedger::open($charge);
                $new=\App\Support\PaymentLedger::cents($data['fee']);
                if ($new<$applied || ($charge->payable_id!=$record->student_id && DB::table('payment_allocations')->where('charge_id',$charge->id)->exists())) {
                    throw ValidationException::withMessages(['fee'=>'Review the existing allocations before reducing or moving this charge.']);
                }
                if ($new!==$original) {
                    DB::table('charge_adjustments')->insert(['charge_id'=>$charge->id,'before_centavos'=>$original,'after_centavos'=>$new,'user_id'=>$request->user()->id,'reason'=>'Enrollment tuition reassessment','created_at'=>now()]);
                }
            }
            $charge ??= new Charge(['enrollment_id' => $record->id]);
            $charge->payable()->associate($record->student);
            $charge->fill(['amount' => $data['fee'], 'description' => "Tuition/fees SY {$record->school_year} - {$record->semester} Sem"])->save();
            if ($charge->wasRecentlyCreated || $charge->wasChanged(['amount', 'payable_id'])) {
                \App\Support\PaymentLedger::applyCredit($record->student, $request->user()->id);
                if ($charge->wasChanged('payable_id')) {
                    \App\Support\PaymentLedger::applyCredit(Student::findOrFail($charge->getPrevious()['payable_id']), $request->user()->id);
                }
            }
        }

        return null;
    }
}
