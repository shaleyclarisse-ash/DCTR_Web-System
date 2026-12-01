<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\Trainee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SharedProfileController extends Controller
{
    public function index()
    {
        $pairs = DB::table('students as s')->join('trainees as t', function ($join) {
            $join->on('s.first_name', '=', 't.first_name')->on('s.last_name', '=', 't.last_name');
        })->whereNotIn('s.id', DB::table('shared_profiles')->select('student_id'))
            ->whereNotIn('t.id', DB::table('shared_profiles')->select('trainee_id'))
            ->select('s.id as student_id', 't.id as trainee_id', 's.first_name', 's.last_name',
                's.middle_name as student_middle', 't.middle_name as trainee_middle',
                's.birthdate as student_birth', 't.birthdate as trainee_birth',
                's.contact_no as student_phone', 't.contact_no as trainee_phone', 's.email as student_email', 't.email as trainee_email')
            ->orderBy('s.last_name')->orderBy('s.id')->orderBy('t.id')->paginate(20);
        $linked = DB::table('shared_profiles as p')->join('students as s', 's.id', '=', 'p.student_id')
            ->select('p.*', 's.first_name', 's.last_name')->orderByDesc('p.id')->paginate(20, ['*'], 'linked_page');

        return view('profiles.shared', compact('pairs', 'linked'));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['student_id' => 'required|integer', 'trainee_id' => 'required|integer', 'source' => 'required|in:student,trainee']);
        return DB::transaction(function () use ($data, $request) {
            $student = Student::lockForUpdate()->findOrFail($data['student_id']);
            $trainee = Trainee::lockForUpdate()->findOrFail($data['trainee_id']);
            if (DB::table('shared_profiles')->where('student_id', $student->id)->orWhere('trainee_id', $trainee->id)->exists()) {
                return back()->with('error', 'One of these records is already linked.');
            }
            $primary = $data['source'] === 'student' ? $student : $trainee;
            $other = $data['source'] === 'student' ? $trainee : $student;
            $contacts = ['email' => $primary->email ?: $other->email, 'contact_no' => $primary->contact_no ?: $other->contact_no];
            $student->update($contacts);
            $trainee->update($contacts);
            DB::table('shared_profiles')->insert(['student_id' => $student->id, 'trainee_id' => $trainee->id,
                'linked_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
            return back()->with('success', 'Profiles linked. Contact changes now appear in both departments.');
        }, 3);
    }
}
