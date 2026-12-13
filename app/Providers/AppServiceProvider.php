<?php

namespace App\Providers;

use App\Models\Student;
use App\Models\Trainee;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $email = $request->input('email');

            return Limit::perMinute(10)->by(hash('sha256', is_string($email) ? strtolower(trim($email)) : ''));
        });

        Event::listen(DiagnosingHealth::class, function () {
            // Verify the login schema without reading learner records or exposing diagnostic details.
            DB::table('roles')
                ->join('role_user', 'roles.id', '=', 'role_user.role_id')
                ->join('users', 'users.id', '=', 'role_user.user_id')
                ->join('permission_role', 'roles.id', '=', 'permission_role.role_id')
                ->join('permissions', 'permissions.id', '=', 'permission_role.permission_id')
                ->where('permissions.name', 'dashboard')->limit(0)->get(['users.is_active']);
        });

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
