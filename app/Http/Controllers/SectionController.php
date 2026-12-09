<?php

namespace App\Http\Controllers;

use App\Models\Section;
use App\Support\Options;
use Illuminate\Database\Eloquent\Model;

class SectionController extends CrudController
{
    protected function model(): string { return Section::class; }
    protected function title(): string { return 'Sections'; }
    protected function route(): string { return 'sections'; }
    protected function search(): array { return ['name', 'strand', 'adviser', 'room']; }
    protected function applySearch(\Illuminate\Database\Eloquent\Builder $query, string $term): void
    {
        $query->where(function ($q) use ($term) {
            parent::applySearch($q, $term);
            $q->orWhereHas('adviserAccount', fn ($teacher) => $teacher->where('name','like',"%{$term}%"))
                ->orWhereHas('classroom', fn ($room) => $room->where('code','like',"%{$term}%")->orWhere('name','like',"%{$term}%"));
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
            ['name' => 'adviser_id', 'label' => 'Adviser', 'type' => 'select', 'rules' => 'nullable|integer', 'options' => fn () => \App\Models\Teacher::choices($record?->adviser_id)],
            ['name' => 'room_id', 'label' => 'Classroom', 'type' => 'select', 'rules' => 'nullable|integer', 'options' => fn () => \App\Models\Room::choices($record?->room_id)],
            ['name' => 'capacity', 'label' => 'Capacity', 'type' => 'number', 'rules' => 'required|integer|min:1|max:100', 'default' => 40],
        ];
    }
}
