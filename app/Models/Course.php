<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    protected $guarded = [];
    protected $casts = ['fee' => 'decimal:2'];

    public static function minimumMinutes(string $code): int
    {
        return match (strtoupper(trim($code))) { 'TDC'=>900, 'PDC'=>480, default=>1 };
    }

    protected static function booted(): void
    {
        static::creating(function (Course $course) {
            if ($course->required_minutes === null && in_array(strtoupper($course->code), ['TDC','PDC'], true)) {
                $course->required_minutes = self::minimumMinutes($course->code);
            }
        });
    }

    public function courseEnrollments() { return $this->hasMany(CourseEnrollment::class); }
}
