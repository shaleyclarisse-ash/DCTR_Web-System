<?php

namespace App\Http\Controllers;

use App\Models\AcademicTerm;
use App\Models\ClassSchedule;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Subject;
use App\Support\Audit;
use App\Support\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Quarterly grade recording per class (section + subject). */
class GradeController extends Controller
{
    /** Classes the user may grade: all for staff, only own classes for teachers. */
    private function classes(?AcademicTerm $term)
    {
        $user = auth()->user();

        return ClassSchedule::with('section', 'subject')->when($term, fn ($q) => $q->forTerm($term), fn ($q) => $q->whereRaw('1 = 0'))
            ->when($user->role === 'teacher', fn ($q) => $q->where('teacher_id', $user->id))
            ->get()
            ->unique(fn ($s) => $s->section_id.'-'.$s->subject_id)
            ->mapWithKeys(fn ($s) => [$s->section_id.'-'.$s->subject_id => $s->section->label.'  |  '.$s->subject->code.' '.$s->subject->name]);
    }

    public function index(Request $request)
    {
        $term = $this->selectedTerm($request);
        $classes = $this->classes($term);
        $terms = AcademicTerm::choices();
        $key = $request->query('class');
        $rows = collect();
        $grades = collect();

        if ($key && $classes->has($key)) {
            [$sectionId, $subjectId] = explode('-', $key);

            $rows = Enrollment::where('academic_term_id', $term->id)->where('section_id', $sectionId)->where('status', 'enrolled')->with('student')
                ->get()->sortBy(fn ($e) => $e->student->last_name)->values();

            $grades = Grade::where('subject_id', $subjectId)->whereIn('enrollment_id', $rows->pluck('id'))
                ->get()->groupBy('enrollment_id')->map(fn ($g) => $g->keyBy('period'));
        }

        return view('grades.index', compact('classes', 'key', 'rows', 'grades', 'term', 'terms'));
    }

    private function selectedTerm(Request $request): ?AcademicTerm
    {
        $filters = $request->validate(['academic_term_id' => 'nullable|integer|exists:academic_terms,id',
            'school_year' => 'nullable|string|max:9', 'class' => ['nullable', 'regex:/^\d+-\d+$/']]);
        if (isset($filters['academic_term_id'])) {
            return AcademicTerm::findOrFail($filters['academic_term_id']);
        }
        $active = AcademicTerm::active();
        if ($active && ! isset($filters['school_year'])) {
            return $active;
        }
        $subjectId = explode('-', $filters['class'] ?? '')[1] ?? null;

        return AcademicTerm::where('school_year', $filters['school_year'] ?? Options::schoolYear())
            ->when($subjectId, fn ($q) => $q->where('semester', Subject::find($subjectId)?->semester))
            ->orderBy('semester')->first();
    }

    public function store(Request $request)
    {
        $request->validate([
            'class' => 'required',
            'grades' => 'nullable|array',
            'grades.*.*' => 'nullable|numeric|between:0,100',
        ]);

        $key = $request->input('class');
        $term = $this->selectedTerm($request);
        abort_unless($this->classes($term)->has($key), 403);

        [$sectionId, $subjectId] = explode('-', $key);
        abort_if(DB::table('class_gradebooks')->where('academic_term_id',$term->id)->where('section_id',$sectionId)->where('subject_id',$subjectId)->exists(),409,'Use the weighted class record for this subject.');
        $validIds = Enrollment::where('academic_term_id', $term->id)->where('section_id', $sectionId)->where('status', 'enrolled')->pluck('id')->all();

        DB::transaction(function () use ($request, $validIds, $subjectId) {
            foreach ($request->input('grades', []) as $enrollmentId => $periods) {
                if (! in_array((int) $enrollmentId, $validIds, true)) {
                    continue;
                }
                foreach ($periods as $period => $value) {
                    if (! in_array((int) $period, [1, 2, 3, 4], true)) {
                        continue;
                    }
                    $where = ['enrollment_id' => $enrollmentId, 'subject_id' => $subjectId, 'period' => $period];

                    Enrollment::lockForUpdate()->findOrFail($enrollmentId);
                    $grade = Grade::where($where)->lockForUpdate()->first();
                    $before = $grade?->grade;
                    if ($value === null || $value === '') {
                        if (! $grade) {
                            continue;
                        }
                        $grade->delete();
                    } else {
                        $grade = Grade::updateOrCreate($where, ['grade' => $value]);
                        if (! $grade->wasRecentlyCreated && ! $grade->wasChanged('grade')) {
                            continue;
                        }
                    }
                    Audit::record('academic', 'grade.changed', 'grade', $grade->id, $where + ['before' => $before, 'after' => $value === '' ? null : $value]);
                }
            }
        }, 5);

        return redirect()->route('grades.index', ['class' => $key, 'academic_term_id' => $term->id])->with('success', 'Grades saved.');
    }
}
