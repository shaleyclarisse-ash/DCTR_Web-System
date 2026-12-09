<?php

namespace App\Http\Controllers;

use App\Models\AcademicTerm;
use App\Models\User;
use App\Support\Options;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LearnerNoticeController extends Controller
{
    private function recipients(User $sender): Builder
    {
        $users = User::where('is_active', true);
        if ($sender->hasRole('admin')) {
            return $users;
        }
        $users->whereIn('role', ['student', 'trainee']);
        if ($sender->hasRole('teacher')) {
            $users->where('role', 'student')->whereHas('student.enrollments', function ($enrollments) use ($sender) {
                $enrollments->when(AcademicTerm::active(), fn ($q, $term) => $q->where('academic_term_id', $term->id),
                    fn ($q) => $q->forSchoolYear(Options::schoolYear()))->where('status', 'enrolled')
                    ->whereExists(function ($classes) use ($sender) {
                        $classes->selectRaw('1')->from('class_schedules')
                            ->join('subjects', 'subjects.id', '=', 'class_schedules.subject_id')
                            ->whereColumn('class_schedules.section_id', 'enrollments.section_id')
                            ->join('academic_terms', 'academic_terms.id', '=', 'enrollments.academic_term_id')
                            ->where(fn ($q) => $q->whereColumn('class_schedules.academic_term_id', 'academic_terms.id')
                                ->orWhere(fn ($legacy) => $legacy->whereNull('class_schedules.academic_term_id')
                                    ->whereRaw("academic_terms.semester = CASE subjects.semester_number WHEN 1 THEN '1st' WHEN 2 THEN '2nd' ELSE '3rd' END")))
                            ->where('class_schedules.teacher_id', $sender->id);
                    });
            });
        }

        return $users;
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $canSend = $user->hasRole('admin', 'registrar', 'teacher');
        $recipients = $canSend ? $this->recipients($user)->orderBy('name')->get(['id', 'name', 'role', 'email']) : collect();
        $notices = DB::table('learner_notices')
            ->leftJoin('users as contact', 'contact.id', '=', $canSend ? 'recipient_id' : 'sender_id')
            ->where($canSend ? 'sender_id' : 'recipient_id', $user->id)
            ->select('learner_notices.*', 'contact.name as contact_name')
            ->orderByDesc('learner_notices.id')->paginate(20);

        return view('portal.learner-notices', compact('canSend', 'recipients', 'notices'));
    }

    public function panel(Request $request)
    {
        $inbox = DB::table('learner_notices')->where('recipient_id', $request->user()->id);
        $data = ['unread' => (clone $inbox)->whereNull('read_at')->count()];
        if (! $request->boolean('count_only')) {
            $notices = $inbox->leftJoin('users', 'users.id', '=', 'sender_id')
                ->select('learner_notices.*', 'users.name as sender_name')
                ->orderByDesc('learner_notices.id')->simplePaginate(10);
            $data['html'] = view('portal.notice-list', compact('notices'))->render();
        }

        return response()->json($data)->header('Cache-Control', 'private, no-store');
    }

    public function readAll(Request $request)
    {
        DB::table('learner_notices')->where('recipient_id', $request->user()->id)
            ->whereNull('read_at')->update(['read_at' => now()]);

        return $request->expectsJson() ? response()->noContent() : back()->with('success', 'All notifications marked as read.');
    }

    public function read(Request $request, int $id)
    {
        $notice = DB::table('learner_notices')->where('recipient_id', $request->user()->id)->where('id', $id);
        abort_unless($notice->exists(), 404);
        $notice->whereNull('read_at')->update(['read_at' => now()]);

        return response()->noContent();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'recipient_id' => ['required', 'integer'],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:3000'],
        ]);
        if (! $this->recipients($request->user())->whereKey($data['recipient_id'])->exists()) {
            throw ValidationException::withMessages(['recipient_id' => 'Choose an available recipient.']);
        }

        DB::table('learner_notices')->insert($data + ['sender_id' => $request->user()->id, 'created_at' => now()]);

        return to_route('notices.index')->with('success', 'Notification sent.');
    }
}
