<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrainingSession extends Model
{
    protected $guarded = [];

    protected $casts = ['session_date' => 'date'];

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
        if (! empty($data['instructor_id']) && (clone $base)->where('instructor_id', $data['instructor_id'])->exists()) {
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

    /** Mark the course enrollment "completed" once every required session is done. */
    public function refreshEnrollmentStatus(): bool
    {
        $enrollment = $this->courseEnrollment()->with('course')->first();

        if ($enrollment->status === 'ongoing'
            && $enrollment->completedSessions()->count() >= $enrollment->course->required_sessions) {
            $enrollment->update(['status' => 'completed']);

            return true;
        }

        return false;
    }
}
