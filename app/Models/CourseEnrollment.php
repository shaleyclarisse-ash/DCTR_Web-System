<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class CourseEnrollment extends Model
{
    protected $guarded = [];
    protected $casts = ['enrolled_at' => 'date'];

    public function trainee()  { return $this->belongsTo(Trainee::class); }
    public function course()   { return $this->belongsTo(Course::class); }
    public function sessions() { return $this->hasMany(TrainingSession::class); }

    public function getCertificateSummaryAttribute(): string
    {
        $records = \Illuminate\Support\Facades\DB::table('driving_certificates')->where('course_enrollment_id',$this->id)->orderBy('id')->get();
        return $records->map(fn ($c)=>$c->number.' ('.$c->status.', LTMS '.str_replace('_',' ',$c->ltms_status).')')->implode(', ')
            ?: ($this->status === 'completed' ? 'Review: no certificate on file' : 'No certificate on file');
    }

    public function isPractical(): bool
    {
        return strtoupper((string)$this->program_type) === 'PDC' || strtoupper($this->course->code) === 'PDC';
    }

    public function completedSessions()
    {
        return $this->hasMany(TrainingSession::class)->where('status', 'completed');
    }

    public function creditedSessions()
    {
        return $this->sessions()->credited()->orderBy('session_date')->orderBy('end_time');
    }

    /** An old attempt cannot become eligible through training verified after it was recorded. */
    public function earliestAssessmentDate(?string $recordedAt = null): ?string
    {
        $remaining = (int) $this->course->required_minutes;
        if ($remaining <= 0 || $this->status === 'dropped'
            || (! $this->isPractical() && strtoupper($this->course->code) !== 'TDC')) {
            return null;
        }

        $cutoff = $recordedAt ? Carbon::parse($recordedAt, 'UTC') : now();
        foreach ($this->creditedSessions as $session) {
            $date = $session->session_date->toDateString();
            if ($session->session_date->lt($this->enrolled_at)
                || Carbon::parse($session->attendance_verified_at, 'UTC')->gt($cutoff)) {
                continue;
            }
            if (Carbon::parse($date.' '.$session->end_time, 'Asia/Manila')->gt($cutoff)) {
                break;
            }

            $remaining -= $session->actual_minutes;
            if ($remaining <= 0) {
                return $date;
            }
        }

        return null;
    }

    public function hadRequiredHoursFor(object $attempt): bool
    {
        $earliest = $this->earliestAssessmentDate($attempt->created_at);

        return $earliest !== null && $attempt->exam_date >= $earliest;
    }

    public function syncCompletion(): bool
    {
        if ($this->status === 'dropped') {
            return false;
        }

        $status = $this->course->required_minutes > 0 && $this->completed_minutes >= $this->course->required_minutes ? 'completed' : 'ongoing';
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

    public function getCompletedMinutesAttribute(): int
    {
        // A preloaded SUM is null when no sessions qualify. That still means zero minutes.
        if (array_key_exists('credited_minutes', $this->attributes)) {
            return (int) $this->attributes['credited_minutes'];
        }

        return (int)$this->sessions()->credited()->sum('actual_minutes');
    }

    public function getRemainingMinutesAttribute(): ?int
    {
        return $this->course->required_minutes ? max(0,$this->course->required_minutes-$this->completed_minutes) : null;
    }

    public function getProgressAttribute(): int
    {
        return $this->course->required_minutes ? min(100,intdiv(100*$this->completed_minutes,$this->course->required_minutes)) : 0;
    }

    public static function duration(?int $minutes): string
    {
        return $minutes === null ? 'Needs review' : intdiv($minutes,60).'h '.($minutes%60).'m';
    }

    public function getHoursSummaryAttribute(): string
    {
        $done = $this->completed_minutes;
        $required = $this->course->required_minutes;
        return self::duration($done).' credited / '.self::duration($required).' required · '.self::duration($required ? max(0,$required-$done) : null).' remaining'.($this->status === 'completed' && (!$required || $done < $required) ? ' · Historical completion: hours need review' : '');
    }

    public function getAvgScoreAttribute()
    {
        return $this->completedSessions()->whereNotNull('score')->avg('score');
    }
}
