<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrainingSession extends Model
{
    protected $guarded = [];

    protected $casts = ['session_date' => 'date'];

    protected static function booted(): void
    {
        static::saving(function (TrainingSession $session) {
            if (!$session->exists || $session->isDirty(['start_time','end_time'])) {
                $times = [];
                foreach ([$session->start_time,$session->end_time] as $value) {
                    if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::00)?$/D',(string)$value,$m)) {
                        throw \Illuminate\Validation\ValidationException::withMessages(['start_time'=>'Enter whole-minute training times.']);
                    }
                    $times[] = (int)$m[1]*60+(int)$m[2];
                }
                $session->scheduled_minutes = $times[1]-$times[0];
                if ($session->scheduled_minutes <= 0) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['end_time'=>'End time must follow start time.']);
                }
            }
            if ($session->actual_minutes !== null && (!ctype_digit((string)$session->actual_minutes) || $session->actual_minutes < 0 || $session->actual_minutes > $session->scheduled_minutes
                || ($session->actual_minutes > 0 && ($session->attendance !== 'present' || $session->status !== 'completed')))) {
                throw \Illuminate\Validation\ValidationException::withMessages(['actual_minutes'=>'Record attended minutes within the booked interval for a completed, present lesson.']);
            }
            if ($session->exists && $session->isDirty(['actual_minutes','status','attendance','start_time','end_time'])) {
                $session->attendance_verified_at = null;
                $session->attendance_verified_by = null;
            }
        });
    }

    public function scopeCredited($query)
    {
        return $query->where('status','completed')->where('attendance','present')->whereNotNull('attendance_verified_at')
            ->where('actual_minutes','>',0)->whereColumn('actual_minutes','<=','scheduled_minutes');
    }

    public function courseEnrollment()
    {
        return $this->belongsTo(CourseEnrollment::class);
    }

    public function instructor()
    {
        return $this->belongsTo(Instructor::class);
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function getTimeRangeAttribute(): string
    {
        return substr($this->start_time, 0, 5).' - '.substr($this->end_time, 0, 5);
    }

    public static function lockBookingChanges(): void
    {
        // Serialize bookings across instructors when they share a vehicle or trainee.
        Instructor::orderBy('id')->lockForUpdate()->first(['id']);
    }

    public static function eligibilityIssues(?Instructor $instructor, ?Vehicle $vehicle, bool $practical, string $date): array
    {
        return array_filter([
            'instructor_id' => $instructor?->eligibilityIssue($date),
            'vehicle_id' => $vehicle ? $vehicle->eligibilityIssue($date) : ($practical ? 'Select an eligible vehicle for practical driving training.' : null),
        ]);
    }

    public function assignmentIssues(): array
    {
        return self::eligibilityIssues($this->instructor, $this->vehicle, $this->courseEnrollment->isPractical(), $this->session_date->toDateString());
    }

    public static function proposedIssues(array $data): array
    {
        if (empty($data['session_date']) || ($data['status'] ?? '') === 'cancelled') return [];
        $enrollment = CourseEnrollment::with('course')->find($data['course_enrollment_id'] ?? null);
        return self::eligibilityIssues(Instructor::find($data['instructor_id'] ?? null), Vehicle::find($data['vehicle_id'] ?? null),
            $enrollment?->isPractical() ?? false, $data['session_date']);
    }

    public static function bookingConflicts(array $data, ?int $except = null): array
    {
        if (($data['status'] ?? null) === 'cancelled'
            || ! isset($data['session_date'], $data['start_time'], $data['end_time'])
            || $data['start_time'] >= $data['end_time']) {
            return [];
        }

        $base = self::whereDate('session_date', $data['session_date'])
            ->where('status', '!=', 'cancelled')
            ->whereTime('start_time', '<', $data['end_time'].':00')
            ->whereTime('end_time', '>', $data['start_time'].':00')
            ->whereKeyNot($except ?? 0);

        $errors = [];
        if (!empty($data['instructor_id'])) {
            $ownLecture = $except ? self::whereKey($except)->value('lecture_id') : null;
            $lectures = \Illuminate\Support\Facades\DB::table('tdc_lectures as lectures')->join('tdc_batches as batches','batches.id','=','lectures.batch_id')
                ->where('batches.instructor_id',$data['instructor_id'])->where('session_date',$data['session_date'])
                ->whereTime('start_time','<',$data['end_time'].':00')->whereTime('end_time','>',$data['start_time'].':00');
            if ($ownLecture) {
                $lectures->where('lectures.id','!=',$ownLecture);
            }
            if ($lectures->exists()) {
                $errors['instructor_id'] = 'This instructor already has a group lecture at that time.';
            }
        }
        if (! empty($data['instructor_id']) && (clone $base)->where('instructor_id', $data['instructor_id'])
            ->when($ownLecture ?? null, fn ($q,$id)=>$q->where(fn ($s)=>$s->whereNull('lecture_id')->orWhere('lecture_id','!=',$id)))->exists()) {
            $errors['instructor_id'] = 'This instructor already has a session at that time.';
        }
        if (! empty($data['vehicle_id']) && (clone $base)->where('vehicle_id', $data['vehicle_id'])->exists()) {
            $errors['vehicle_id'] = 'This vehicle is already booked at that time.';
        }
        if (! empty($data['course_enrollment_id'])) {
            $trainee = CourseEnrollment::whereKey($data['course_enrollment_id'])->value('trainee_id');
            if ($trainee && (clone $base)->whereHas('courseEnrollment', fn ($query) => $query->where('trainee_id', $trainee))->exists()) {
                $errors['course_enrollment_id'] = 'This trainee already has a session at that time.';
            }
        }

        return $errors;
    }

    public function refreshEnrollmentStatus(): bool
    {
        return $this->courseEnrollment()->lockForUpdate()->firstOrFail()->syncCompletion();
    }
}
