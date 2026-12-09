<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClassSchedule extends Model
{
    public function classroom() { return $this->belongsTo(Room::class, 'room_id'); }
    public function getRoomAttribute($legacy) { return $this->room_id ? $this->classroom?->code : $legacy; }

    protected $guarded = [];

    public function academicTerm() { return $this->belongsTo(AcademicTerm::class); }

    public function scopeForTerm($query, AcademicTerm $term)
    {
        return $query->where(fn ($slots) => $slots->where('academic_term_id', $term->id)
            ->orWhere(fn ($recurring) => $recurring->whereNull('academic_term_id')
                ->whereHas('subject', fn ($subject) => $subject->where('semester_number', (int) $term->semester))));
    }

    public function section() { return $this->belongsTo(Section::class); }
    public function subject() { return $this->belongsTo(Subject::class); }
    public function teacherProfile() { return $this->belongsTo(Teacher::class, 'teacher_id', 'user_id'); }
    public function teacher() { return $this->belongsTo(User::class, 'teacher_id'); }

    public function getTimeRangeAttribute(): string
    {
        return substr($this->start_time, 0, 5).' - '.substr($this->end_time, 0, 5);
    }
}
