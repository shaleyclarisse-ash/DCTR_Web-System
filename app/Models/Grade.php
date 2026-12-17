<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Grade extends Model
{
    // The unique key includes period. Keep the old quarter keys immutable and
    // give each grading term its own key, even for the same learner and subject.
    public const QUARTERS = [1, 2, 3, 4];

    public const TERM_PERIODS = [1 => 11, 2 => 12, 3 => 13];

    public const PASSING_GRADE = 75;

    protected $guarded = [];

    public static function remarks(int $recorded, float $average, bool $archive = false): string
    {
        if ($recorded < count($archive ? self::QUARTERS : self::TERM_PERIODS)) {
            return $archive ? 'Incomplete' : 'In progress';
        }

        return $average >= self::PASSING_GRADE ? 'Passed' : 'Needs assistance';
    }

    public function enrollment()
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }
}
