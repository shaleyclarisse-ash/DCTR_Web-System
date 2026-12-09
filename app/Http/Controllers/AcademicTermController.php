<?php

namespace App\Http\Controllers;

use App\Models\AcademicTerm;
use App\Support\Options;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicTermController extends CrudController
{
    protected function model(): string
    {
        return AcademicTerm::class;
    }

    protected function title(): string
    {
        return 'Academic Terms';
    }

    protected function route(): string
    {
        return 'academic-terms';
    }

    protected function columns(): array
    {
        return ['Academic term' => 'label', 'Start' => fn ($t) => $t->start_date?->toDateString() ?? 'Unrecorded',
            'End' => fn ($t) => $t->end_date?->toDateString() ?? 'Unrecorded', 'Status' => 'status'];
    }

    protected function fields(?Model $record = null): array
    {
        return [
            ['name' => 'school_year', 'label' => 'School year (YYYY-YYYY)', 'rules' => 'required|string|max:9'],
            ['name' => 'semester', 'label' => 'Semester', 'type' => 'select', 'rules' => 'required', 'options' => Options::semesters()],
            ['name' => 'start_date', 'label' => 'Start date', 'type' => 'date', 'rules' => 'required|date_format:Y-m-d'],
            ['name' => 'end_date', 'label' => 'End date', 'type' => 'date', 'rules' => 'required|date_format:Y-m-d|after_or_equal:start_date'],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'rules' => 'required',
                'options' => ['inactive' => 'Inactive', 'active' => 'Active'], 'default' => 'inactive'],
        ];
    }

    protected function saving(array $data, ?Model $record): array
    {
        $data['school_year'] = Options::normalizeSchoolYear($data['school_year']);
        if (! $data['school_year']) {
            throw ValidationException::withMessages(['school_year' => 'Enter two consecutive years, such as 2026-2027.']);
        }
        if ($record && ($record->school_year !== $data['school_year'] || $record->semester !== $data['semester'])
            && ($record->enrollments()->exists() || $record->schedules()->exists())) {
            throw ValidationException::withMessages(['school_year' => 'A term with enrollments or schedules must keep its original school year and semester.']);
        }
        if ($data['status'] === 'active') {
            AcademicTerm::where('status', 'active')->whereKeyNot($record?->id ?? 0)->update(['status' => 'inactive']);
        }

        return $data;
    }

    private function change(callable $operation)
    {
        try {
            return DB::transaction(function () use ($operation) {
                AcademicTerm::orderBy('id')->lockForUpdate()->pluck('id');

                return $operation();
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['semester' => 'This academic term already exists or another activation just completed. Reload the calendar.']);
        }
    }

    public function store(Request $request)
    {
        return $this->change(fn () => parent::store($request));
    }

    public function update(Request $request, $id)
    {
        return $this->change(fn () => parent::update($request, $id));
    }

    public function destroy($id)
    {
        return $this->change(fn () => parent::destroy($id));
    }

    protected function deleteGuard(Model $record): ?string
    {
        return $record->status === 'active' || $record->enrollments()->exists() || $record->schedules()->exists()
            ? 'Active terms and terms with academic records must be retained.' : null;
    }
}
