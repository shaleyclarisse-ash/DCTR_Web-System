<?php

namespace App\Http\Controllers;

use App\Models\Instructor;
use App\Models\User;
use App\Support\Options;
use Illuminate\Database\Eloquent\Model;

class InstructorController extends CrudController
{
    protected function model(): string { return Instructor::class; }
    protected function title(): string { return 'Instructors'; }
    protected function route(): string { return 'instructors'; }
    protected function search(): array { return ['name', 'license_no', 'contact_no', 'specialization']; }

    protected function applySearch(\Illuminate\Database\Eloquent\Builder $query, string $term): void
    {
        $query->where(fn ($q) => $q->matchingName($term)->orWhere('accreditation_no','like',"%{$term}%")
            ->orWhere('license_no','like',"%{$term}%")->orWhere('contact_no','like',"%{$term}%")->orWhere('specialization','like',"%{$term}%"));
    }

    protected function saving(array $data, ?Model $record): array
    {
        if (!empty($data['user_id'])) {
            unset($data['first_name'],$data['middle_name'],$data['last_name']);
        }
        return $data;
    }

    protected function deleteGuard(Model $record): ?string
    {
        return $record->sessions()->exists() ? 'This instructor has training assignments. Update its status to preserve the session history.' : null;
    }

    protected function columns(): array
    {
        return [
            'Name' => 'name',
            'Name review' => fn ($r) => $r->user_id || ($r->first_name && $r->last_name) ? 'Recorded' : 'Verify legacy name',
            'Accreditation' => fn ($r) => $r->eligibilityIssue(Options::today()->toDateString()) ?? 'Valid through '.$r->accreditation_expires_on,
            'License no.'    => 'license_no',
            'Contact'        => 'contact_no',
            'Specialization' => 'specialization',
            'Status'         => fn ($r) => $this->badge($r->status),
        ];
    }

    protected function fields(?Model $record = null): array
    {
        return [
            ['name'=>'first_name','label'=>'First name (without login account)','rules'=>'nullable|required_without:user_id|string|max:150'],
            ['name'=>'middle_name','label'=>'Middle name','rules'=>'nullable|string|max:150'],
            ['name'=>'last_name','label'=>'Last name (without login account)','rules'=>'nullable|required_without:user_id|string|max:150'],
            ['name'=>'accreditation_no','label'=>'LTO instructor accreditation number','rules'=>'nullable|string|max:100'],
            ['name'=>'accreditation_expires_on','label'=>'Accreditation valid through','type'=>'date','rules'=>'nullable|date_format:Y-m-d'],
            ['name' => 'license_no', 'label' => 'Professional license no.', 'rules' => 'nullable|string|max:50'],
            ['name' => 'contact_no', 'label' => 'Contact no.', 'rules' => 'nullable|string|max:30'],
            ['name' => 'specialization', 'label' => 'Specialization', 'type' => 'select', 'rules' => 'required', 'options' => Options::make(['TDC', 'PDC', 'Both'])],
            ['name' => 'user_id', 'label' => 'Login account (create it first under Users with the Instructor role)', 'type' => 'select',
                'rules'=>'nullable|integer','unique'=>true,
                'options' => fn () => User::assignedRole('instructor')->orderBy('name')->pluck('name', 'id')->all()],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'rules' => 'required', 'options' => Options::make(['active', 'inactive'])],
        ];
    }
}
