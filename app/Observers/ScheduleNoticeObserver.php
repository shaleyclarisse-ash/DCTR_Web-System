<?php

namespace App\Observers;

use App\Models\ClassSchedule;
use App\Models\Student;
use App\Models\TrainingSession;
use Illuminate\Support\Facades\DB;

class ScheduleNoticeObserver
{
    public function updated(ClassSchedule|TrainingSession $schedule): void
    {
        $fields = $schedule instanceof ClassSchedule
            ? ['academic_term_id', 'section_id', 'subject_id', 'teacher_id', 'day', 'start_time', 'end_time', 'room_id']
            : ['course_enrollment_id', 'instructor_id', 'vehicle_id', 'session_date', 'start_time', 'end_time'];
        $cancelChanged = $schedule instanceof TrainingSession && $schedule->wasChanged('status') &&
            in_array('cancelled', [$schedule->getRawOriginal('status'), $schedule->status], true);
        if (! $schedule->wasChanged($fields) && ! $cancelChanged) {
            return;
        }
        [$oldUsers, $oldText] = $this->details($schedule->newFromBuilder($schedule->getRawOriginal()));
        [$newUsers, $newText] = $this->details($schedule->fresh());
        $this->deliver(array_diff($oldUsers, $newUsers), "Removed from your schedule: {$oldText}");
        $this->deliver(array_intersect($oldUsers, $newUsers), "Schedule changed from {$oldText} to {$newText}.");
        $this->deliver(array_diff($newUsers, $oldUsers), "Added to your schedule: {$newText}");
    }

    public function deleted(ClassSchedule|TrainingSession $schedule): void
    {
        [$users, $text] = $this->details($schedule);
        $this->deliver($users, "Removed from your schedule: {$text}");
    }

    private function details(ClassSchedule|TrainingSession $schedule): array
    {
        if ($schedule instanceof ClassSchedule) {
            $users = Student::whereHas('currentEnrollment', fn ($q) => $q->where('section_id', $schedule->section_id)
                ->when($schedule->academic_term_id, fn ($q, $id) => $q->where('academic_term_id', $id))
                ->whereHas('academicTerm', fn ($term) => $term->where('semester', $schedule->subject->semester))->where('status', 'enrolled'))->pluck('user_id')->all();
            $users[] = $schedule->teacher_id;
            $text = implode(' · ', array_filter([$schedule->subject->name, $schedule->section->label, $schedule->day,
                $schedule->time_range, $schedule->room, $schedule->teacher?->name]));
        } else {
            $users = [$schedule->instructor?->user_id, $schedule->courseEnrollment->trainee->user_id];
            $text = implode(' · ', array_filter([$schedule->courseEnrollment->course->name, $schedule->session_date->toDateString(),
                $schedule->time_range, $schedule->instructor?->name, $schedule->vehicle?->plate_no, $schedule->status]));
        }
        return [array_unique(array_filter($users)), $text];
    }

    private function deliver(array $users, string $message): void
    {
        foreach (array_chunk($users, 250) as $batch) {
            DB::table('schedule_notices')->insert(array_map(fn ($id) => [
                'user_id' => $id, 'message' => $message, 'created_at' => now(), 'updated_at' => now(),
            ], $batch));
        }
    }
}
