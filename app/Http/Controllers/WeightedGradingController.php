<?php

namespace App\Http\Controllers;

use App\Models\AcademicTerm;
use App\Models\ClassSchedule;
use App\Models\Enrollment;
use App\Models\Section;
use App\Support\AcademicGradeCalculator;
use App\Support\AcademicGradingPolicy;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WeightedGradingController extends Controller
{
    private function books()
    {
        return DB::table('class_gradebooks as b')->join('subjects as s', 's.id', '=', 'b.subject_id')
            ->join('sections as c', 'c.id', '=', 'b.section_id')->join('academic_terms as t', 't.id', '=', 'b.academic_term_id')
            ->select('b.*', 's.name as subject', 'c.name as section', 't.school_year', 't.semester')->orderBy('b.id');
    }

    public function configure(Request $request)
    {
        abort_unless($request->user()->hasRole('admin'), 403);
        $policies = DB::table('grading_policies')->where('enabled', true)->orderByDesc('id')->get();
        $policy = $policies->firstWhere('id', $request->integer('policy_id') ?: $policies->first()?->id);
        abort_unless($policy, 404);
        abort_unless($policy->enabled, 409);
        $rules = AcademicGradingPolicy::rules($policy->id);
        $choices = array_diff(array_keys($rules['weights']), $rules['inactive']);
        $terms = AcademicTerm::where('school_year', $policy->school_year)->get();
        if ($request->isMethod('post') && $request->input('action') === 'version') {
            $data = $request->validate([
                'version' => 'required|string|max:100|unique:grading_policies,version',
                'year_start' => 'required|integer|min:2027|max:2099',
                'method' => 'required|in:transmuted,zero_based',
                'confirmation' => 'required|string|max:500',
            ]);
            $id = DB::transaction(function () use ($policy, $data) {
                $year = (int) $data['year_start'];
                $id = DB::table('grading_policies')->insertGetId([
                    'version' => $data['version'], 'curriculum' => $policy->curriculum,
                    'grade_level' => $policy->grade_level, 'method' => $data['method'],
                    'school_year' => $year.'-'.($year+1), 'enabled' => true, 'passing_grade' => $policy->passing_grade,
                ]);
                foreach (DB::table('grading_classifications')->where('grading_policy_id',$policy->id)->get() as $class) {
                    $newClass = DB::table('grading_classifications')->insertGetId(['grading_policy_id'=>$id,'code'=>$class->code,'enabled'=>$class->enabled]);
                    foreach (DB::table('grading_component_weights')->where('grading_classification_id',$class->id)->get() as $weight) {
                        DB::table('grading_component_weights')->insert(['grading_classification_id'=>$newClass,'component'=>$weight->component,'weight'=>$weight->weight]);
                    }
                }
                foreach (DB::table('grading_transmutations')->where('grading_policy_id',$policy->id)->get() as $range) {
                    DB::table('grading_transmutations')->insert(['grading_policy_id'=>$id,'grade'=>$range->grade,'lower_hundredths'=>$range->lower_hundredths]);
                }
                Audit::record('academic','grading.policy_version','grading_policies',$id,$data+['source_version'=>$policy->version]);
                return $id;
            });
            return redirect()->route('grading.configure',['policy_id'=>$id])->with('success','Confirmed policy version created.');
        }
        if ($request->isMethod('post')) {
            $data = $request->validate(['academic_term_id' => ['required', Rule::in($terms->pluck('id'))], 'schedule_id' => 'required|integer', 'classification' => ['required', Rule::in($choices)]]);
            $term = $terms->firstWhere('id', $data['academic_term_id']);
            DB::transaction(function () use ($term, $data, $policy) {
                $schedule = ClassSchedule::forTerm($term)->lockForUpdate()->findOrFail($data['schedule_id']);
                $section = Section::whereKey($schedule->section_id)->lockForUpdate()->firstOrFail();
                $schedule->subject()->lockForUpdate()->firstOrFail();
                abort_if(DB::table('class_gradebooks')->where('grading_policy_id', $policy->id)->where('subject_id', $schedule->subject_id)->where('classification', '<>', $data['classification'])->exists(), 422, 'The subject already has another classification for this policy.');
                abort_unless((int) $section->grade_level === (int) $policy->grade_level && (int) $schedule->subject->grade_level === (int) $policy->grade_level, 422);
                $key = ['academic_term_id' => $term->id, 'section_id' => $section->id, 'subject_id' => $schedule->subject_id];
                abort_if(DB::table('class_gradebooks')->where($key)->exists(), 409, 'Class already configured.');
                foreach ([1, 2, 3] as $period) {
                    $id = DB::table('class_gradebooks')->insertGetId($key + ['grading_period' => $period, 'grading_policy_id' => $policy->id, 'classification' => $data['classification'], 'created_at' => now(), 'updated_at' => now()]);
                    Audit::record('academic', 'gradebook.configured', 'class_gradebooks', $id, $data);
                }
            });

            return back()->with('success', 'Class grading policy assigned.');
        }
        $term = $terms->firstWhere('id', $request->integer('academic_term_id')) ?? $terms->first();
        $books = $this->books()->where('b.grading_policy_id', $policy->id)
            ->where('b.academic_term_id', $term?->id)->get()->groupBy(fn ($book) => $book->section_id.'-'.$book->subject_id);
        $schedules = $term ? ClassSchedule::forTerm($term)->with('subject', 'section')
            ->whereHas('section', fn ($q) => $q->where('grade_level', $policy->grade_level))
            ->whereHas('subject', fn ($q) => $q->where('grade_level', $policy->grade_level))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('class_gradebooks')
                ->where('academic_term_id', $term->id)->whereColumn('section_id', 'class_schedules.section_id')
                ->whereColumn('subject_id', 'class_schedules.subject_id'))
            ->orderBy('id')->get()->unique(fn ($slot) => $slot->section_id.'-'.$slot->subject_id) : collect();

        return view('grades.configure', compact('terms', 'term', 'choices', 'schedules', 'policies', 'policy', 'books'));
    }

    private function authorizedClass($book, Request $request): bool
    {
        return ClassSchedule::forTerm(AcademicTerm::findOrFail($book->academic_term_id))->where('teacher_id', $request->user()->id)
            ->where('subject_id', $book->subject_id)->where('section_id', $book->section_id)->exists();
    }

    private function classRecord($book): array
    {
        $rosterQuery = Enrollment::with('student');
        if ($book->status === 'approved') {
            $rosterQuery->whereIn('id',DB::table('term_grade_revisions')->where('class_gradebook_id',$book->id)->select('enrollment_id'));
        } else {
            $rosterQuery->where('section_id', $book->section_id)->where('academic_term_id', $book->academic_term_id)->where('status', 'enrolled');
        }
        $roster = $rosterQuery->orderBy('id')->get();
        $activities = DB::table('assessment_activities')->where('class_gradebook_id', $book->id)->orderBy('id')->get();
        $scores = DB::table('assessment_scores')->whereIn('assessment_activity_id', $activities->pluck('id'))->get()->groupBy('enrollment_id');
        $policy = AcademicGradingPolicy::rules($book->grading_policy_id);
        $results = $evidence = [];
        foreach ($roster as $learner) {
            $inputs = [];
            $marks = $scores->get($learner->id, collect())->keyBy('assessment_activity_id');
            foreach ($activities as $a) {
                $inputs[$a->component][] = [$marks->get($a->id)?->score, $a->maximum];
            }
            $results[$learner->id] = (new AcademicGradeCalculator)->term($policy, $book->classification, $inputs);
            $evidence[$learner->id] = $inputs;
        }
        $digest = hash('sha256', json_encode([$evidence, $policy], JSON_THROW_ON_ERROR));

        return compact('roster', 'activities', 'scores', 'policy', 'results', 'evidence', 'digest');
    }

    public function teach(Request $request)
    {
        abort_unless($request->user()->hasRole('teacher'), 403);

        return $this->workspace($request, 'teach');
    }

    public function review(Request $request)
    {
        abort_unless($request->user()->hasRole('school_head'), 403);

        return $this->workspace($request, 'review');
    }

    private function workspace(Request $request, string $mode)
    {
        if ($request->isMethod('post')) {
            DB::transaction(function () use ($request, $mode) {
                // SQLite ignores SELECT FOR UPDATE. Reserve the writer before reading the workflow state.
                if (DB::getDriverName() === 'sqlite') {
                    DB::table('class_gradebooks')->where('id', $request->integer('book'))->update(['status' => DB::raw('status')]);
                }
                $book = DB::table('class_gradebooks')->where('id', $request->integer('book'))->lockForUpdate()->firstOrFail();
                if ($mode === 'teach') {
                    abort_unless($this->authorizedClass($book, $request), 403);
                }
                $record = $this->classRecord($book);
                $action = $request->string('action')->toString();
                if ($action === 'correction' || in_array($action, ['accept_correction', 'reject_correction'], true)) {
                    $this->correct($request, $book, $record, $mode, $action);
                } elseif ($mode === 'teach') {
                    abort_unless(in_array($book->status, ['draft', 'returned'], true), 409);
                    $this->edit($request, $book, $record, $action);
                } else {
                    abort_unless($book->status === 'submitted' && $book->submitted_by != $request->user()->id && ! $this->authorizedClass($book, $request), 403);
                    abort_unless(in_array($action, ['approve', 'return'], true), 422);
                    if ($action === 'approve') {
                        abort_unless(hash_equals($book->submission_digest, $record['digest']), 409, 'Class record changed. Return it for resubmission.');
                        abort_if(! $record['results'] || in_array(null, $record['results'], true), 422, 'Incomplete class record.');
                        foreach (array_keys($record['results']) as $id) {
                            $this->release($book, $record, $id, $request->user()->id);
                        }
                    } else {
                        $request->validate(['note' => 'required|string|max:1000']);
                    }
                    DB::table('class_gradebooks')->where('id', $book->id)->update(['status' => $action === 'approve' ? 'approved' : 'returned', 'reviewed_by' => $request->user()->id, 'review_note' => $request->input('note'), 'updated_at' => now()]);
                }
                Audit::record('academic', 'grading.'.$action, 'class_gradebooks', $book->id, $request->only(['activity','enrollment','score_id','correction','note']));
            }, 3);

            return redirect()->route('grading.'.$mode, ['book' => $request->integer('book')])->with('success', 'Class record updated.');
        }
        $books = $this->books()->get();
        if ($mode === 'teach') {
            $books = $books->filter(fn ($book) => $this->authorizedClass($book, $request));
        } else {
            $books = $books->whereIn('status', ['submitted', 'approved', 'returned']);
        }
        $book = $books->firstWhere('id', $request->integer('book'));
        $record = $book ? $this->classRecord($book) : [];
        $corrections = $book ? DB::table('grade_corrections as c')->join('assessment_scores as s', 's.id', '=', 'c.assessment_score_id')->whereIn('s.assessment_activity_id', $record['activities']->pluck('id'))->select('c.*', 's.enrollment_id', 's.assessment_activity_id')->get() : collect();

        return view('grades.weighted', compact('books', 'book', 'mode', 'corrections') + $record);
    }

    private function edit(Request $request, $book, array $record, string $action): void
    {
        if ($action === 'activity') {
            $data = $request->validate(['title' => 'required|string|max:200', 'component' => 'required|in:ww,pt,st1,st2,term_exam', 'assessed_on' => 'required|date_format:Y-m-d', 'maximum' => 'required|decimal:0,2|gt:0|max:99999999.99']);
            if (! in_array($data['component'], ['ww', 'pt'], true)) {
                abort_unless($record['policy']['weights'][$book->classification][2] > 0 && ($book->classification !== 'field_exposure_apprenticeship_creative_production' || $data['component'] === 'term_exam'), 422);
                abort_if($record['activities']->contains('component', $data['component']), 422, 'Examination already exists.');
            }
            DB::table('assessment_activities')->insert($data + ['class_gradebook_id' => $book->id]);
        } elseif ($action === 'score') {
            $activity = $record['activities']->firstWhere('id', $request->integer('activity'));
            abort_unless($activity && $record['roster']->contains('id', $request->integer('enrollment')), 422);
            $data = $request->validate(['score' => 'required|numeric|decimal:0,2|min:0|max:'.$activity->maximum]);
            DB::table('assessment_scores')->updateOrInsert(['assessment_activity_id' => $activity->id, 'enrollment_id' => $request->integer('enrollment')], $data);
        } elseif ($action === 'submit') {
            abort_if(! $record['results'] || in_array(null, $record['results'], true), 422, 'Every enrolled learner needs a complete score record.');
            DB::table('class_gradebooks')->where('id', $book->id)->update(['submitted_by' => $request->user()->id, 'status' => 'submitted', 'submission_digest' => $record['digest'], 'updated_at' => now()]);
        } else {
            abort(422);
        }
    }

    private function release($book, array $record, int $id, int $actor): void
    {
        $result = $record['results'][$id] ?? null;
        abort_unless($result, 422, 'Incomplete grade.');
        Enrollment::whereKey($id)->lockForUpdate()->firstOrFail();
        $key = ['class_gradebook_id' => $book->id, 'enrollment_id' => $id];
        DB::table('term_grade_revisions')->insert($key + ['revision' => 1 + DB::table('term_grade_revisions')->where($key)->max('revision'), 'initial' => $result['initial'], 'grade' => $result['grade'], 'approved_by' => $actor, 'approved_at' => now(), 'evidence' => json_encode($record['evidence'][$id], JSON_THROW_ON_ERROR)]);
        $terms = DB::table('term_grade_revisions as r')->join('class_gradebooks as b', 'r.class_gradebook_id', '=', 'b.id')
            ->where('r.enrollment_id', $id)->where('b.subject_id', $book->subject_id)->where('b.grading_policy_id', $book->grading_policy_id)
            ->orderBy('r.revision')->lockForUpdate()->get(['r.id', 'r.grade', 'b.grading_period'])->keyBy('grading_period');
        if ($terms->has([1, 2, 3])) {
            DB::table('final_grade_revisions')->insert(['first_revision_id' => $terms[1]->id, 'second_revision_id' => $terms[2]->id, 'third_revision_id' => $terms[3]->id, 'grade' => intdiv($terms->sum('grade') + 1, 3), 'approved_at' => now()]);
        }
    }

    private function correct(Request $r, $book, array $record, string $mode, string $action): void
    {
        abort_unless($book->status === 'approved', 409);
        $scores = DB::table('assessment_scores')->whereIn('assessment_activity_id', $record['activities']->pluck('id'));
        if ($mode === 'teach' && $action === 'correction') {
            $score = $scores->where('id', $r->integer('score_id'))->firstOrFail();
            $maximum = $record['activities']->firstWhere('id', $score->assessment_activity_id)->maximum;
            $data = $r->validate(['proposed' => 'required|numeric|decimal:0,2|min:0|max:'.$maximum, 'reason' => 'required|string|max:1000', 'supporting_reference' => 'required|string|max:255']);
            DB::table('grade_corrections')->insert($data + ['assessment_score_id' => $score->id, 'previous' => $score->score, 'requested_by' => $r->user()->id, 'created_at' => now(), 'updated_at' => now()]);

            return;
        }
        abort_unless($mode === 'review' && in_array($action, ['accept_correction', 'reject_correction'], true), 403);
        $correction = DB::table('grade_corrections')->where('id', $r->integer('correction'))->where('status', 'pending')->lockForUpdate()->firstOrFail();
        $score = $scores->where('id', $correction->assessment_score_id)->firstOrFail();
        abort_if($correction->requested_by == $r->user()->id || $book->submitted_by == $r->user()->id || $this->authorizedClass($book, $r), 403);
        if ($action === 'accept_correction') {
            abort_if($score->score != $correction->previous, 409, 'Score changed since request.');
            DB::table('assessment_scores')->where('id', $score->id)->update(['score' => $correction->proposed]);
            $this->release($book, $this->classRecord($book), $score->enrollment_id, $r->user()->id);
        }
        DB::table('grade_corrections')->where('id', $correction->id)->update(['status' => $action === 'accept_correction' ? 'approved' : 'rejected', 'reviewed_by' => $r->user()->id, 'updated_at' => now()]);
    }

    public function report(Request $r)
    {
        abort_unless($r->user()->hasRole('student', 'registrar'), 403);
        $query = DB::table('term_grade_revisions as g')->join('class_gradebooks as b', 'b.id', '=', 'g.class_gradebook_id')->join('enrollments as e', 'e.id', '=', 'g.enrollment_id')->join('subjects as s','s.id','=','b.subject_id')
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('term_grade_revisions as newer')->whereColumn('newer.enrollment_id','g.enrollment_id')->whereColumn('newer.class_gradebook_id','g.class_gradebook_id')->whereColumn('newer.revision','>','g.revision'));
        if ($r->user()->hasRole('student')) {
            $query->where('e.student_id',$r->user()->student()->firstOrFail()->id);
        }
        $rows = $query->join('grading_policies as p','p.id','=','b.grading_policy_id')
            ->select('g.id','g.enrollment_id','s.name','b.subject_id','b.grading_period','g.grade','p.passing_grade')
            ->orderBy('g.enrollment_id')->orderBy('b.subject_id')->orderBy('b.grading_period')->get()
            ->groupBy(fn ($v) => $v->enrollment_id.'-'.$v->subject_id);
        $finals = [];
        foreach ($rows as $key=>$group) {
            $terms = $group->keyBy('grading_period');
            if ($terms->has([1,2,3])) {
                $finals[$key] = DB::table('final_grade_revisions')->where('first_revision_id',$terms[1]->id)
                    ->where('second_revision_id',$terms[2]->id)->where('third_revision_id',$terms[3]->id)->value('grade');
            }
        }

        $subjects = $rows->groupBy(fn ($group) => $group->first()->enrollment_id, preserveKeys: true);
        $enrollments = Enrollment::with(['student', 'section', 'academicTerm'])
            ->whereKey($subjects->keys()->all())->orderByDesc('id')->get();

        return view('grades.report', compact('enrollments', 'subjects', 'finals'));
    }
}
