<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    public function getSemesterAttribute(): string
    {
        return array_keys(\App\Support\Options::semesters())[($this->semester_number ?? 1) - 1];
    }

    public function setSemesterAttribute(string $value): void
    {
        $number = array_search($value, array_keys(\App\Support\Options::semesters()), true);
        if ($number === false) {
            throw new \InvalidArgumentException('Unknown curriculum semester.');
        }
        $this->attributes['semester_number'] = $number + 1;
    }

    protected $guarded = [];

    public function schedules() { return $this->hasMany(ClassSchedule::class); }
}
