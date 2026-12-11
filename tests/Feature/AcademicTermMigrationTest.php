<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AcademicTermMigrationTest extends TestCase
{
    public function test_populated_upgrade_preserves_history_and_refuses_to_merge_colliding_enrollments(): void
    {
        $original = DB::getDefaultConnection();
        $serverDatabase = DB::getDriverName() !== 'sqlite';
        $database = 'dctr_calendar_test_'.bin2hex(random_bytes(6));
        if ($serverDatabase) {
            $connection = DB::connection()->getConfig();
            DB::statement("CREATE DATABASE $database");
            $connection['url'] = null;
            $connection['database'] = $database;
        }
        config(['database.connections.legacy_calendar' => $serverDatabase ? $connection : [
            'driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true,
        ]]);
        DB::setDefaultConnection('legacy_calendar');
        try {
            $target = '2026_12_10_010000_create_academic_terms.php';
            foreach (glob(database_path('migrations/*.php')) as $path) {
                if (basename($path) >= $target) {
                    break;
                }
                if (str_ends_with($path, 'link_tuition_charges_to_enrollments.php')) {
                    $this->insertLegacyRecords();
                }
                (require $path)->up();
            }
            $migration = require database_path('migrations/'.$target);
            $person = DB::table('students')->where('id', 1)->value('person_id');

            try {
                $migration->up();
                $this->fail('An enrollment collision must be reported before contraction.');
            } catch (\RuntimeException $e) {
                $this->assertStringContainsString('multiple enrollments', $e->getMessage());
                $this->assertDatabaseCount('enrollments', 4);
                $this->assertFalse(Schema::hasTable('academic_terms'));
            }
            // Simulate a registrar verifying the year of the ambiguous record.
            DB::table('enrollments')->where('id', 4)->update(['school_year' => '2025-2026']);
            $migration->up();

            $this->assertDatabaseCount('academic_terms', 3);
            $this->assertDatabaseCount('enrollments', 4);
            $termId = DB::table('enrollments')->where('id', 1)->value('academic_term_id');
            $this->assertDatabaseHas('enrollments', ['id' => 2, 'academic_term_id' => $termId]);
            $this->assertDatabaseHas('academic_terms', ['id' => $termId, 'school_year' => '2024-2025', 'semester' => '1st', 'start_date' => null, 'status' => 'inactive']);
            $this->assertDatabaseHas('grades', ['enrollment_id' => 1, 'grade' => 85]);
            $this->assertDatabaseHas('student_attendances', ['enrollment_id' => 1, 'class_schedule_id' => 7]);
            $this->assertDatabaseHas('attendance_monthly_remarks', ['enrollment_id' => 1, 'class_schedule_id' => 7, 'remark' => 'Legacy remark']);
            $this->assertDatabaseHas('class_schedules', ['id' => 7, 'academic_term_id' => null, 'subject_id' => 5]);
            $this->assertDatabaseHas('charges', ['enrollment_id' => 1, 'amount' => 1000]);
            $this->assertSame(2, DB::table('charges')->whereNull('enrollment_id')->count());
            $this->assertDatabaseHas('students', ['id' => 1, 'person_id' => $person]);
            $this->assertDatabaseHas('subjects', ['id' => 5, 'semester_number' => 1]);
            $this->assertFalse(Schema::hasColumn('enrollments', 'school_year'));
            $this->assertFalse(Schema::hasColumn('enrollments', 'semester'));
            foreach (['first','second'] as $account) {
                $teacher = DB::table('users')->insertGetId(['name'=>'Shared Name','role'=>'teacher','email'=>$account.'@example.test','password'=>'unused']);
            }
            DB::table('sections')->where('id',3)->update(['adviser'=>'Shared Name','room'=>'Lab']);
            DB::table('class_schedules')->where('id',7)->update(['teacher_id'=>$teacher,'room'=>'Lab']);
            (require database_path('migrations/2026_12_10_020000_normalize_class_assignments.php'))->up();
            $this->assertDatabaseCount('teachers', 2);
            $this->assertDatabaseHas('sections',['id'=>3,'adviser_id'=>null,'adviser'=>'Shared Name','room'=>'Lab']);
            $this->assertDatabaseHas('class_schedules',['id'=>7,'teacher_id'=>$teacher,'room_id'=>null,'room'=>'Lab']);
            $this->assertDatabaseHas('student_attendances',['class_schedule_id'=>7,'enrollment_id'=>1]);
            $indexes = require database_path('migrations/2026_12_10_030000_index_class_schedule_conflict_checks.php');
            $indexes->up();
            foreach (['section','teacher','room'] as $resource) {
                $this->assertTrue(Schema::hasIndex('class_schedules', 'schedule_day_'.$resource.'_term'));
            }
            $indexes->down();
            $indexes->up();
            $trainee = DB::table('trainees')->insertGetId(['person_id'=>$person,'license_no'=>'LEGACY-1']);
            $course = DB::table('courses')->insertGetId(['code'=>'PDC','name'=>'Practical']);
            $enrollment = DB::table('course_enrollments')->insertGetId(['course_id'=>$course,'trainee_id'=>$trainee,'enrolled_at'=>'2025-01-01','status'=>'completed']);
            $instructor = DB::table('instructors')->insertGetId(['name'=>'Instructor']);
            $lesson = DB::table('training_sessions')->insertGetId(['course_enrollment_id'=>$enrollment,'instructor_id'=>$instructor,
                'session_date'=>'2025-01-02','start_time'=>'08:15','end_time'=>'09:45','status'=>'completed','attendance'=>'present','attendance_verified_at'=>now()]);
            (require database_path('migrations/2026_12_10_040000_record_driving_training_minutes.php'))->up();
            $this->assertDatabaseHas('training_sessions',['id'=>$lesson,'course_enrollment_id'=>$enrollment,'scheduled_minutes'=>90,'actual_minutes'=>null,'attendance'=>'present']);
            $this->assertDatabaseHas('course_enrollments',['id'=>$enrollment,'status'=>'completed']);
            $this->assertDatabaseHas('courses',['id'=>$course,'required_minutes'=>480]);
            $this->assertDatabaseHas('trainees',['id'=>$trainee,'license_no'=>'LEGACY-1','student_permit_no'=>null]);
            (require database_path('migrations/2026_12_10_050000_add_driving_assignment_credentials.php'))->up();
            $this->assertDatabaseHas('instructors',['id'=>$instructor,'accreditation_no'=>null,'first_name'=>null,'name'=>'Instructor']);
            $this->assertDatabaseHas('training_sessions',['id'=>$lesson,'instructor_id'=>$instructor,'attendance'=>'present','scheduled_minutes'=>90]);
            if (! $serverDatabase) {
                $this->assertSame([], DB::select('PRAGMA foreign_key_check'));
            }
        } finally {
            DB::purge('legacy_calendar');
            DB::setDefaultConnection($original);
            if ($serverDatabase) {
                DB::statement("DROP DATABASE $database");
            }
        }
    }

    private function insertLegacyRecords(): void
    {
        foreach ([1, 2] as $id) {
            DB::table('students')->insert(['id' => $id, 'first_name' => 'Demo', 'last_name' => "Student $id"]);
        }
        DB::table('sections')->insert(['id' => 3, 'name' => 'A', 'grade_level' => '11']);
        foreach ([[1, 1, '2024-2025', '1st'], [2, 2, '2024/2025', '1st'], [3, 1, '2024-2025', '2nd'], [4, 1, '2024/2025', '1st']] as [$id, $student, $year, $semester]) {
            DB::table('enrollments')->insert(['id' => $id, 'student_id' => $student, 'section_id' => 3, 'school_year' => $year, 'semester' => $semester, 'fee' => 1000]);
        }
        foreach (['1st', '2nd', '2nd'] as $semester) {
            DB::table('charges')->insert(['payable_type' => 'student', 'payable_id' => 1, 'description' => "Tuition/fees SY 2024-2025 - $semester Sem", 'amount' => 1000]);
        }
        DB::table('subjects')->insert(['id' => 5, 'code' => 'TEST', 'name' => 'Subject', 'grade_level' => '11', 'semester' => '1st']);
        DB::table('class_schedules')->insert(['id' => 7, 'section_id' => 3, 'subject_id' => 5, 'day' => 'Monday', 'start_time' => '08:00', 'end_time' => '09:00']);
        DB::table('grades')->insert(['enrollment_id' => 1, 'subject_id' => 5, 'period' => 1, 'grade' => 85]);
        DB::table('student_attendances')->insert(['enrollment_id' => 1, 'class_schedule_id' => 7, 'date' => '2024-06-03', 'status' => 'present']);
        DB::table('attendance_monthly_remarks')->insert(['enrollment_id' => 1, 'class_schedule_id' => 7, 'month' => '2024-06-01', 'remark' => 'Legacy remark']);
    }
}
