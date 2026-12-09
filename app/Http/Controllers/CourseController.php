<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\TrainingSession;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Driving courses, e.g. Theoretical Driving Course (TDC) and Practical Driving Course (PDC). */
class CourseController extends CrudController
{
    protected function model(): string { return Course::class; }
    protected function title(): string { return 'Courses'; }
    protected function route(): string { return 'courses'; }
    protected function search(): array { return ['code', 'name']; }
    protected function counts(): array { return ['courseEnrollments']; }

    public function update(Request $request, $id)
    {
        return DB::transaction(function () use ($request, $id) {
            TrainingSession::lockBookingChanges();

            return parent::update($request, $id);
        }, 3);
    }

    protected function validateExtra(array $data, ?Model $record): void
    {
        $minimum = Course::minimumMinutes($data['code']);
        if ($data['required_minutes'] < $minimum) {
            throw \Illuminate\Validation\ValidationException::withMessages(['required_minutes'=>"This course requires at least $minimum minutes."]);
        }
    }

    protected function saved(Model $record, array $data, bool $created, Request $request): ?string
    {
        if ($record->wasChanged('required_minutes')) {
            foreach ($record->courseEnrollments()->where('status', '!=', 'dropped')->lazyById() as $enrollment) {
                $enrollment->setRelation('course', $record)->syncCompletion();
            }
        }

        return null;
    }

    protected function columns(): array
    {
        return [
            'Code'              => 'code',
            'Course'            => 'name',
            'Required minutes' => 'required_minutes',
            'Fee'               => fn ($r) => '₱'.number_format($r->fee, 2),
            'Enrollees'         => 'course_enrollments_count',
        ];
    }

    protected function fields(?Model $record = null): array
    {
        return [
            ['name' => 'code', 'label' => 'Course code (e.g. TDC, PDC)', 'rules' => 'required|alpha_num|max:20', 'unique' => true],
            ['name' => 'name', 'label' => 'Course name', 'rules' => 'required|string|max:150'],
            ['name' => 'required_minutes', 'label' => 'Required training minutes', 'type' => 'number', 'rules' => 'required|integer|min:1|max:525600'],
            ['name' => 'fee', 'label' => 'Course fee (₱)', 'type' => 'number', 'step' => '0.01', 'rules' => 'required|numeric|min:0'],
            ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'rules' => 'nullable|string|max:1000', 'col' => 12],
        ];
    }
}
