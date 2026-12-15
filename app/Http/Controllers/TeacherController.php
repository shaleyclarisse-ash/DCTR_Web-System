<?php

namespace App\Http\Controllers;

use App\Models\AcademicTerm;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:150',
            'status' => 'nullable|in:active,inactive',
            'academic_term_id' => 'nullable|integer|exists:academic_terms,id',
        ]);
        $search = trim($filters['q'] ?? '');
        $status = $filters['status'] ?? '';
        $terms = AcademicTerm::orderByDesc('school_year')->orderBy('semester')->get();
        $term = isset($filters['academic_term_id'])
            ? $terms->find($filters['academic_term_id'])
            : ($terms->firstWhere('status', 'active') ?? $terms->first());

        $teachers = Teacher::join('users', 'users.id', '=', 'teachers.user_id')
            ->select('teachers.user_id', 'users.name', 'users.email', 'users.is_active')
            ->whereIn('teachers.user_id', User::assignedRole('teacher')->select('users.id'))
            ->with([
                'advisedSections' => fn ($query) => $query->orderBy('name'),
                'schedules' => fn ($query) => $query->with(['subject', 'section', 'classroom'])
                    ->when($term, fn ($query) => $query->forTerm($term))
                    ->orderBy('start_time')->orderBy('id'),
            ]);
        foreach (preg_split('/[\s,]+/u', $search, -1, PREG_SPLIT_NO_EMPTY) as $part) {
            $teachers->where(fn ($query) => $query->whereLike('users.name', "%{$part}%")
                ->orWhereLike('users.email', "%{$part}%"));
        }
        if ($status !== '') {
            $teachers->where('users.is_active', $status === 'active');
        }
        $teachers = $teachers->orderBy('users.name')->orderBy('teachers.user_id')->paginate(12)->withQueryString();

        return view('teachers.index', compact('teachers', 'terms', 'term', 'search', 'status'));
    }
}
