<?php

namespace App\Http\Controllers;

use App\Models\Section;
use App\Models\Teacher;
use App\Support\Options;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SectionController extends CrudController
{
    private const ADVISER_TAKEN = 'This teacher already advises another section. Choose a different teacher or leave the section unassigned.';

    public function store(Request $request)
    {
        return $this->saveSection(fn () => parent::store($request));
    }

    public function update(Request $request, $id)
    {
        return $this->saveSection(fn () => parent::update($request, $id));
    }

    private function saveSection(callable $save)
    {
        try {
            return $save();
        } catch (UniqueConstraintViolationException $exception) {
            // Two users may have selected the same available adviser before either saved.
            if (! str_contains($exception->getMessage(), 'sections_adviser_id_unique')
                && ! str_contains($exception->getMessage(), 'sections.adviser_id')) {
                throw $exception;
            }

            throw ValidationException::withMessages(['adviser_id' => self::ADVISER_TAKEN]);
        }
    }

    protected function saving(array $data, ?Model $record): array
    {
        // Retire the old text label when replacing or explicitly releasing an adviser.
        if (! empty($data['adviser_id']) || ($record?->adviser_id && array_key_exists('adviser_id', $data))) {
            $data['adviser'] = null;
        }

        return $data;
    }

    protected function model(): string { return Section::class; }
    protected function title(): string { return 'Sections'; }
    protected function route(): string { return 'sections'; }
    protected function search(): array { return ['name', 'strand', 'adviser', 'room']; }
    protected function applySearch(\Illuminate\Database\Eloquent\Builder $query, string $term): void
    {
        $query->where(function ($q) use ($term) {
            parent::applySearch($q, $term);
            $q->orWhereHas('adviserAccount', fn ($teacher) => $teacher->whereLike('name', "%{$term}%"))
                ->orWhereHas('classroom', fn ($room) => $room->whereLike('code', "%{$term}%")->orWhereLike('name', "%{$term}%"));
        });
    }

    protected function with(): array { return ['classroom','adviserAccount']; }
    protected function counts(): array { return ['enrollments']; }

    protected function columns(): array
    {
        return [
            'Section'  => 'name',
            'Grade'    => fn ($r) => 'Grade '.$r->grade_level,
            'Strand'   => 'strand',
            'Adviser'  => 'adviser',
            'Room'     => 'room',
            'Enrolled' => fn ($r) => $r->enrollments_count.' / '.$r->capacity,
        ];
    }

    protected function fields(?Model $record = null): array
    {
        return [
            ['name' => 'name', 'label' => 'Section name', 'rules' => 'required|string|max:100'],
            ['name' => 'grade_level', 'label' => 'Grade level', 'type' => 'select', 'rules' => 'required', 'options' => ['11' => 'Grade 11', '12' => 'Grade 12']],
            ['name' => 'strand', 'label' => 'Strand', 'type' => 'select', 'rules' => 'required', 'options' => Options::strands()],
            ['name' => 'adviser_id', 'label' => 'Adviser', 'type' => 'select', 'blank' => 'Unassigned',
                'rules' => ['bail', 'nullable', 'integer', function ($attribute, $value, $fail) use ($record) {
                    if (Section::where('adviser_id', $value)->whereKeyNot($record?->id ?? 0)->exists()) {
                        $fail(self::ADVISER_TAKEN);
                    }
                }],
                'options' => fn () => Teacher::choices($record?->adviser_id, forAdvisory: true)],
            ['name' => 'room_id', 'label' => 'Classroom', 'type' => 'select', 'rules' => 'nullable|integer', 'options' => fn () => \App\Models\Room::choices($record?->room_id)],
            ['name' => 'capacity', 'label' => 'Capacity', 'type' => 'number', 'rules' => 'required|integer|min:1|max:100', 'default' => 40],
        ];
    }
}
