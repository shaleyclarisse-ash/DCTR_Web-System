<?php

namespace App\Models;

use App\Support\Options;
use Illuminate\Database\Eloquent\Model;

class AcademicTerm extends Model
{
    protected $fillable = ['school_year', 'semester', 'start_date', 'end_date', 'status'];

    protected $casts = ['start_date' => 'date', 'end_date' => 'date'];

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function schedules()
    {
        return $this->hasMany(ClassSchedule::class);
    }

    public static function active(): ?self
    {
        return static::where('status', 'active')->first();
    }

    public static function choices(): array
    {
        return static::orderByDesc('school_year')->orderBy('semester')->get()->pluck('label', 'id')->all();
    }

    public function getLabelAttribute(): string
    {
        return $this->school_year.' · '.Options::semesters()[$this->semester];
    }
}
