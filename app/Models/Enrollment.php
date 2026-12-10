<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Enrollment extends Model
{
    protected $guarded = [];
    public function getFeeAttribute($legacy): string
    {
        $assessed=$this->exists ? Charge::where('enrollment_id',$this->id)->value('amount') : null;
        return number_format((float)($assessed ?? $legacy ?? 0),2,'.','');
    }

    protected $casts = ['fee' => 'decimal:2'];

    protected $with = ['academicTerm'];

    public function academicTerm() { return $this->belongsTo(AcademicTerm::class); }
    public function getSchoolYearAttribute() { return $this->academicTerm?->school_year; }
    public function getSemesterAttribute() { return $this->academicTerm?->semester; }

    public function student()     { return $this->belongsTo(Student::class); }
    public function section()     { return $this->belongsTo(Section::class); }
    public function grades()      { return $this->hasMany(Grade::class); }
    public function attendances() { return $this->hasMany(StudentAttendance::class); }

    public function scopeForSchoolYear(Builder $query, string $year): Builder
    {
        return $query->whereHas('academicTerm', fn ($term) => $term->where('school_year', $year));
    }

    public function scopeForClass(Builder $query, int $sectionId, string $semester, string $year): Builder
    {
        return $query->forSchoolYear($year)->where('section_id', $sectionId)
            ->whereHas('academicTerm', fn ($term) => $term->where('semester', $semester))->where('status', 'enrolled');
    }
}
