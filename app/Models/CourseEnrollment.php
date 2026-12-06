<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CourseEnrollment extends Model
{
    protected $guarded = [];
    protected $casts = ['enrolled_at' => 'date'];

    public function trainee()  { return $this->belongsTo(Trainee::class); }
    public function course()   { return $this->belongsTo(Course::class); }
    public function sessions() { return $this->hasMany(TrainingSession::class); }

    public function completedSessions()
    {
        return $this->hasMany(TrainingSession::class)->where('status', 'completed');
    }

    public function syncCompletion(): bool
    {
        if ($this->status === 'dropped') {
            return false;
        }

        $status = $this->completedSessions()->count() >= $this->course->required_sessions ? 'completed' : 'ongoing';
        if ($status === $this->status) {
            return false;
        }
        if ($status === 'ongoing' && self::where('course_id', $this->course_id)->where('trainee_id', $this->trainee_id)
            ->whereKeyNot($this->id)->where('status', 'ongoing')->exists()) {
            throw ValidationException::withMessages(['status' => 'This change would reopen an enrollment while the trainee has another ongoing enrollment in the same course.']);
        }

        $this->update(['status' => $status]);

        return $status === 'completed';
    }

    /** Training progress in percent (completed sessions / required sessions). */
    public function getProgressAttribute(): int
    {
        $done     = $this->completed_sessions_count ?? $this->completedSessions()->count();
        $required = max(1, (int) $this->course->required_sessions);

        return min(100, (int) round($done / $required * 100));
    }

    public function getAvgScoreAttribute()
    {
        return $this->completedSessions()->whereNotNull('score')->avg('score');
    }
}
