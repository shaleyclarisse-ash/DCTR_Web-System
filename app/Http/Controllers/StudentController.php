<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ChecksLearnerRegistration;
use App\Http\Controllers\Concerns\CreatesLoginAccount;
use App\Models\Student;
use App\Support\Options;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class StudentController extends LearnerController
{
    use ChecksLearnerRegistration, CreatesLoginAccount;

    protected int $perPage = 50;

    protected function model(): string { return Student::class; }
    protected function title(): string { return 'Students'; }
    protected function route(): string { return 'students'; }
    protected function hasShow(): bool { return true; }
    protected function search(): array { return ['lrn', 'strand']; }

    protected function columns(): array
    {
        return [
            'LRN'     => 'lrn',
            'Name'    => fn ($r) => $r->full_name,
            'Grade'   => fn ($r) => 'Grade '.$r->grade_level,
            'Strand'  => 'strand',
            'Contact' => 'contact_no',
            'Status'  => fn ($r) => $this->badge($r->status),
        ];
    }

    protected function fields(?Model $record = null): array
    {
        $fields = [
            ['name' => 'learner_information', 'label' => 'Student information', 'type' => 'section', 'icon' => 'bi-person'],
            ['name' => 'first_name', 'label' => 'First name', 'rules' => 'required|string|max:100', 'col' => 4],
            ['name' => 'middle_name', 'label' => 'Middle name', 'rules' => 'nullable|string|max:100', 'col' => 4],
            ['name' => 'last_name', 'label' => 'Last name', 'rules' => 'required|string|max:100', 'col' => 4],
            ['name' => 'birthdate', 'label' => 'Birthdate', 'type' => 'date', 'rules' => 'nullable|date|before:'.Options::today()->toDateString(), 'col' => 4],
            ['name' => 'age_display', 'label' => 'Age', 'type' => 'age', 'birthdate' => 'birthdate', 'col' => 4],
            ['name' => 'sex', 'label' => 'Gender', 'type' => 'select', 'options' => Options::make(['Male', 'Female']), 'col' => 4],
            ['name' => 'place_of_birth', 'label' => 'Place of birth', 'rules' => 'nullable|string|max:150'],
            ['name' => 'religion', 'label' => 'Religion', 'rules' => 'nullable|string|max:100'],
            ['name' => 'contact_no', 'label' => 'Contact number', 'rules' => 'nullable|string|max:30'],
            ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'rules' => 'nullable|email|max:255'],

            ['name' => 'academic_information', 'label' => 'Academic information', 'type' => 'section', 'icon' => 'bi-mortarboard'],
            ['name' => 'lrn', 'label' => 'LRN (12 digits)', 'rules' => 'nullable|digits:12', 'unique' => true],
            ['name' => 'learner_entry_type', 'label' => 'Learner type', 'type' => 'select', 'rules' => 'nullable|string|max:40',
                'options' => Options::make(['Grade 10 completer', 'ALS graduate', 'Returning (Balik-Aral)', 'Transfer / Move-in'])],
            ['name' => 'grade_level', 'label' => 'Grade level', 'type' => 'select', 'rules' => 'required', 'col' => 4, 'options' => ['11' => 'Grade 11', '12' => 'Grade 12']],
            ['name' => 'program_track', 'label' => 'Program track', 'type' => 'select', 'rules' => 'nullable|string|max:20', 'col' => 4,
                'options' => ['Academic' => 'Academic Track', 'Tech-Pro' => 'Technical-Professional (Tech-Pro) Track']],
            ['name' => 'strand', 'label' => 'Strand / specialization', 'type' => 'select', 'options' => Options::strands(), 'col' => 4],
            ['name' => 'learner_classifications', 'label' => 'Learner classification (select all that apply)', 'type' => 'checkboxes', 'rules' => 'nullable|array', 'col' => 12,
                'options' => [
                    '4Ps beneficiary' => '4Ps beneficiary', 'IP community' => 'Indigenous Peoples (IP) community',
                    'PWD' => 'Person with disability (PWD)', 'GIDCA resident' => 'GIDCA resident',
                    'Special needs' => 'Learner with special needs',
                ]],
            ['name' => 'classification_details', 'label' => 'Classification details (if applicable)', 'rules' => 'nullable|string|max:255', 'col' => 12],

            ['name' => 'current_address_section', 'label' => 'Current address', 'type' => 'section'],
            ['name' => 'house_no', 'label' => 'House number', 'rules' => 'nullable|string|max:100'],
            ['name' => 'street_name', 'label' => 'Sitio / street name', 'rules' => 'nullable|string|max:150'],
            ['name' => 'barangay', 'label' => 'Barangay', 'rules' => 'nullable|string|max:100'],
            ['name' => 'city', 'label' => 'Municipality / city', 'rules' => 'nullable|string|max:100'],
            ['name' => 'province', 'label' => 'Province', 'rules' => 'nullable|string|max:100'],
            ['name' => 'country', 'label' => 'Country', 'rules' => 'nullable|string|max:100'],
            ['name' => 'zip_code', 'label' => 'ZIP code', 'rules' => 'nullable|string|max:20'],
            ['name' => 'permanent_address_same_as_current', 'label' => 'Permanent address is the same as current address',
                'type' => 'checkbox', 'rules' => 'nullable|boolean', 'default' => false, 'col' => 12],
            ['name' => 'permanent_house_no', 'label' => 'Permanent house number', 'rules' => 'nullable|string|max:100'],
            ['name' => 'permanent_street_name', 'label' => 'Permanent sitio / street name', 'rules' => 'nullable|string|max:150'],
            ['name' => 'permanent_barangay', 'label' => 'Permanent barangay', 'rules' => 'nullable|string|max:100'],
            ['name' => 'permanent_city', 'label' => 'Permanent municipality / city', 'rules' => 'nullable|string|max:100'],
            ['name' => 'permanent_province', 'label' => 'Permanent province', 'rules' => 'nullable|string|max:100'],
            ['name' => 'permanent_country', 'label' => 'Permanent country', 'rules' => 'nullable|string|max:100'],
            ['name' => 'permanent_zip_code', 'label' => 'Permanent ZIP code', 'rules' => 'nullable|string|max:20'],

            ['name' => 'parent_guardian_section', 'label' => 'Parent or guardian', 'type' => 'section', 'icon' => 'bi-people'],
            ['name' => 'father_name', 'label' => 'Father’s full name', 'rules' => 'nullable|string|max:255'],
            ['name' => 'mother_maiden_name', 'label' => 'Mother’s maiden name', 'rules' => 'nullable|string|max:255'],
            ['name' => 'guardian_name', 'label' => 'Guardian name', 'rules' => 'nullable|string|max:150'],
            ['name' => 'guardian_contact', 'label' => 'Guardian contact', 'rules' => 'nullable|string|max:30'],
            ['name' => 'guardian_address', 'label' => 'Guardian address', 'type' => 'textarea', 'rules' => 'nullable|string|max:500', 'col' => 12],

            ['name' => 'previous_school_section', 'label' => 'Previous school (returning or transfer students)', 'type' => 'section', 'icon' => 'bi-building'],
            ['name' => 'last_grade_level_completed', 'label' => 'Last grade level completed', 'rules' => 'nullable|string|max:30'],
            ['name' => 'last_school_attended', 'label' => 'Last school attended', 'rules' => 'nullable|string|max:255'],
            ['name' => 'last_school_year_completed', 'label' => 'Last school year completed', 'rules' => 'nullable|string|max:9'],

            ['name' => 'document_section', 'label' => 'Documents submitted', 'type' => 'section', 'icon' => 'bi-file-earmark-check'],
            ['name' => 'documents_submitted', 'label' => 'Select documents received', 'type' => 'checkboxes', 'rules' => 'nullable|array', 'col' => 12,
                'options' => [
                    'SF 9' => 'SF 9 - Progress Report Card', 'PSA birth certificate' => 'Original PSA Birth Certificate',
                    'ALS / PEPT rating' => 'Certificate of Rating (ALS / PEPT passer)', '4Ps ID' => 'Copy of 4Ps ID',
                    'IP certificate' => 'IP membership / tribal certification', 'PWD ID' => 'Copy of PWD ID',
                    'Indigency proof' => 'Barangay indigency / income proof',
                ]],

            ['name' => 'account_section', 'label' => 'Account status', 'type' => 'section', 'icon' => 'bi-person-check'],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'rules' => 'required', 'options' => Options::make(auth()->user()->hasRole('registrar') ? ['active'] : ['active', 'inactive', 'graduated']), 'default' => 'active'],
        ];

        if (! $record?->user_id && ! auth()->user()->hasRole('registrar')) {
            array_push($fields, ...$this->loginFields('student'));
        }

        return $fields;
    }

    protected function saving(array $data, ?Model $record): array
    {
        $currentParts = ['house_no', 'street_name', 'barangay', 'city', 'province', 'country', 'zip_code'];

        if (filter_var($data['permanent_address_same_as_current'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            foreach ($currentParts as $part) {
                $data['permanent_'.$part] = $data[$part] ?? null;
            }
            $data['permanent_address'] = $this->joinedAddress($data, $currentParts, $record?->address);
        } else {
            $permanentParts = array_map(fn ($part) => 'permanent_'.$part, $currentParts);
            $data['permanent_address'] = $this->joinedAddress($data, $permanentParts, $record?->permanent_address);
        }

        return $data;
    }

    private function joinedAddress(array $data, array $parts, ?string $fallback): ?string
    {
        $values = array_filter(array_map(fn ($part) => trim((string) ($data[$part] ?? '')), $parts));

        return $values ? implode(', ', $values) : ($fallback ?: null);
    }

    protected function validateExtra(array $data, ?Model $record): void
    {
        $allowedStrands = match ($data['program_track'] ?? null) {
            'Academic' => ['ASSH', 'STEM', 'B&E', 'SHW'],
            'Tech-Pro' => ['ASET', 'CBT'],
            default => [],
        };

        if (! empty($data['strand']) && $allowedStrands && ! in_array($data['strand'], $allowedStrands, true)) {
            throw ValidationException::withMessages([
                'strand' => 'Choose a strand or specialization that belongs to the selected program track.',
            ]);
        }

        if (! $record) {
            $this->checkNewLearner($data, 'student');
        }
        $this->checkAccount($data, $record);
    }

    protected function saved(Model $record, array $data, bool $created, Request $request): ?string
    {
        return $this->createAccount($record, $data, 'student');
    }

    public function show($id)
    {
        $student = Student::with(['enrollments.section', 'documents'])->findOrFail($id);

        return view('students.show', [
            'hasCounterpart' => $student->person->trainee()->exists(),
            'student'  => $student,
            'charges'  => $student->charges()->latest()->get(),
            'payments' => $student->payments()->latest('paid_at')->get(),
        ]);
    }
}
