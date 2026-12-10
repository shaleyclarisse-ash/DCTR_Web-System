<?php

namespace App\Providers;

use App\Models\Student;
use App\Models\Trainee;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Charges, payments and documents belong to either a student or a trainee.
        Relation::enforceMorphMap([
            'student' => Student::class,
            'trainee' => Trainee::class,
        ]);

        foreach ([\App\Models\Person::class, Student::class,Trainee::class] as $profile) {
            $profile::updated(function ($record) {
                $fields=array_values(array_intersect(array_keys($record->getChanges()),[...\App\Models\Person::FIELDS,'student_permit_no','lto_client_id','lrn','guardian_name','guardian_contact','person_id']));
                if ($fields) \App\Support\Audit::record('identity','profile.corrected',$record->getTable(),$record->id,['fields'=>$fields]);
            });
        }
        Paginator::useBootstrapFive();
        \App\Models\ClassSchedule::observe(\App\Observers\ScheduleNoticeObserver::class);
        \App\Models\TrainingSession::observe(\App\Observers\ScheduleNoticeObserver::class);
    }
}
