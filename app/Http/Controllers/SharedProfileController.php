<?php

namespace App\Http\Controllers;

use App\Models\Person;
use App\Models\Student;
use App\Models\Trainee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SharedProfileController extends Controller
{
    public function index()
    {
        $pairs = DB::table('students as s')->join('persons as sp', 'sp.id', '=', 's.person_id')
            ->join('persons as tp', function ($match) {
                $match->whereRaw('lower(sp.first_name) = lower(tp.first_name) and lower(sp.last_name) = lower(tp.last_name)')
                    ->orWhereRaw("sp.birthdate = tp.birthdate and sp.email <> '' and lower(sp.email) = lower(tp.email)");
            })->join('trainees as t', 't.person_id', '=', 'tp.id')
            ->whereNotIn('s.person_id', DB::table('trainees')->select('person_id'))
            ->whereNotIn('t.person_id', DB::table('students')->select('person_id'))
            ->select('s.id as student_id', 't.id as trainee_id', 'sp.first_name', 'sp.last_name',
                'tp.first_name as trainee_first', 'tp.last_name as trainee_last',
                'sp.middle_name as student_middle', 'tp.middle_name as trainee_middle',
                'sp.birthdate as student_birth', 'tp.birthdate as trainee_birth',
                'sp.contact_no as student_phone', 'tp.contact_no as trainee_phone',
                'sp.email as student_email', 'tp.email as trainee_email')
            ->orderBy('sp.last_name')->orderBy('s.id')->orderBy('t.id')->paginate(20);
        $linked = DB::table('students as s')->join('trainees as t', 's.person_id', '=', 't.person_id')
            ->join('persons', 'persons.id', '=', 's.person_id')
            ->leftJoin('shared_profiles as audit', 'audit.student_id', '=', 's.id')
            ->select('s.id as student_id', 't.id as trainee_id', 'first_name', 'last_name', 'audit.identity_conflicts')
            ->orderByDesc('s.id')->paginate(20, ['*'], 'linked_page');

        return view('profiles.shared', compact('pairs', 'linked'));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['student_id' => 'required|integer', 'trainee_id' => 'required|integer', 'source' => 'required|in:student,trainee']);

        return DB::transaction(function () use ($data, $request) {
            $student = Student::lockForUpdate()->findOrFail($data['student_id']);
            $trainee = Trainee::lockForUpdate()->findOrFail($data['trainee_id']);
            if ($student->person->trainee()->exists() || $trainee->person->student()->exists()) {
                return back()->with('error', 'One of these records is already linked.');
            }

            $preferStudent = $data['source'] === 'student';
            $primary = $preferStudent ? $student->person : $trainee->person;
            $other = $preferStudent ? $trainee->person : $student->person;
            $conflicts = [];
            foreach (Person::FIELDS as $field) {
                $preferred = $primary->getRawOriginal($field);
                $alternate = $other->getRawOriginal($field);
                if (blank($preferred) && filled($alternate)) {
                    $primary->$field = $alternate;
                } elseif (filled($alternate) && $preferred !== $alternate) {
                    $conflicts[$field] = [
                        'student' => $student->person->getRawOriginal($field),
                        'trainee' => $trainee->person->getRawOriginal($field),
                    ];
                }
            }
            // Keep the selected legacy address verbatim during reconciliation.
            $primary->saveQuietly();
            $profile = $preferStudent ? $trainee : $student;
            $profile->person()->associate($primary);
            $profile->save();
            $other->delete(); // Soft-deleted, preserving the original identity for audit.
            $this->audit($student, $trainee, $request, $conflicts);

            return back()->with('success', 'Both profiles now share one personal record.');
        }, 3);
    }

    public function createCounterpart(Request $request, string $type, int $id)
    {
        $data = $request->validate([
            'confirmed' => 'accepted',
            'grade_level' => $type === 'trainee' ? 'required|in:11,12' : 'prohibited',
        ]);

        return DB::transaction(function () use ($type, $id, $request, $data) {
            $fromStudent = $type === 'student';
            $source = ($fromStudent ? Student::class : Trainee::class)::lockForUpdate()->findOrFail($id);
            $relation = $fromStudent ? $source->person->trainee() : $source->person->student();
            if ($relation->exists()) {
                return back()->with('error', 'This person already has a profile in that department.');
            }

            $new = $relation->create($fromStudent ? [] : ['grade_level' => $data['grade_level']]);
            $this->audit($fromStudent ? $source : $new, $fromStudent ? $new : $source, $request);

            return redirect()->route($fromStudent ? 'trainees.edit' : 'students.edit', $new)
                ->with('success', 'Profile created using the verified personal record. Enter the department details below.');
        }, 3);
    }

    private function audit(Student $student, Trainee $trainee, Request $request, array $conflicts = []): void
    {
        DB::table('shared_profiles')->insert([
            'student_id' => $student->id, 'trainee_id' => $trainee->id,
            'linked_by' => $request->user()->id,
            'identity_conflicts' => $conflicts ? json_encode($conflicts, JSON_THROW_ON_ERROR) : null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
