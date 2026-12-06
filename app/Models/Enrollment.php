<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Enrollment extends Model
{
    protected $guarded = [];
    protected $casts = ['fee' => 'decimal:2'];

    public function student()     { return $this->belongsTo(Student::class); }
    public function section()     { return $this->belongsTo(Section::class); }
    public function grades()      { return $this->hasMany(Grade::class); }
    public function attendances() { return $this->hasMany(StudentAttendance::class); }

    public function scopeForSchoolYear(Builder $query, string $year): Builder
    {
        return $query->whereIn('school_year', [$year, str_replace('-', '/', $year)]);
    }

    public function scopeForClass(Builder $query, int $sectionId, string $semester, string $year): Builder
    {
        return $query->forSchoolYear($year)->where('section_id', $sectionId)
            ->where('semester', $semester)->where('status', 'enrolled');
    }
}
