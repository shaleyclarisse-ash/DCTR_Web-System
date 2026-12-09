<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PersonMigrationTest extends TestCase
{
    public function test_upgrade_preserves_profile_ids_history_and_conflicting_legacy_values(): void
    {
        $original = DB::getDefaultConnection();
        config(['database.connections.legacy_learners' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true,
        ]]);
        DB::setDefaultConnection('legacy_learners');
        try {
            $migrationPath = database_path('migrations/2026_12_10_000000_normalize_learner_persons.php');
            foreach (glob(database_path('migrations/*.php')) as $path) {
                if (basename($path) < basename($migrationPath)) {
                    (require $path)->up();
                }
            }
            $name = ['first_name' => 'Dani', 'last_name' => 'Santos'];
            $user = DB::table('users')->insertGetId(['name' => 'Dani', 'email' => 'login@example.test', 'password' => 'unused']);
            DB::table('students')->insert($name + ['id' => 41, 'user_id' => $user, 'city' => 'Digos',
                'address' => 'Legacy SHS address', 'lrn' => '123456789012', 'guardian_name' => 'Guardian']);
            DB::table('students')->insert($name + ['id' => 42]);
            DB::table('trainees')->insert($name + ['id' => 17, 'email' => 'contact@example.test', 'city' => 'Tagum',
                'address' => 'Legacy driving address', 'region' => 'XI', 'lto_client_id' => 'LTO-456']);
            DB::table('trainees')->insert($name + ['id' => 18, 'address' => 'Free-form legacy address']);
            DB::table('shared_profiles')->insert(['student_id' => 41, 'trainee_id' => 17, 'linked_by' => $user]);

            $section = DB::table('sections')->insertGetId(['name' => 'Class A', 'grade_level' => '11']);
            DB::table('enrollments')->insert(['student_id' => 41, 'section_id' => $section, 'school_year' => '2026-2027', 'semester' => '1st']);
            $course = DB::table('courses')->insertGetId(['code' => 'TDC', 'name' => 'Theory']);
            DB::table('course_enrollments')->insert(['course_id' => $course, 'trainee_id' => 17, 'enrolled_at' => '2026-12-01']);
            DB::table('payments')->insert(['payable_type' => 'student', 'payable_id' => 41, 'amount' => 100, 'paid_at' => '2026-12-01', 'or_number' => 'OR-001']);

            (require $migrationPath)->up();
            $personId = DB::table('students')->where('id', 41)->value('person_id');
            $this->assertDatabaseHas('persons', ['id' => $personId, 'city' => 'Digos', 'region' => 'XI',
                'address' => 'Legacy SHS address', 'email' => 'contact@example.test']);
            $this->assertDatabaseHas('students', ['id' => 41, 'person_id' => $personId, 'lrn' => '123456789012', 'user_id' => $user, 'guardian_name' => 'Guardian']);
            $this->assertDatabaseHas('trainees', ['id' => 17, 'person_id' => $personId, 'lto_client_id' => 'LTO-456']);
            $this->assertNotEquals(DB::table('students')->where('id', 42)->value('person_id'), DB::table('trainees')->where('id', 18)->value('person_id'));
            $this->assertDatabaseCount('persons', 3);
            $this->assertDatabaseHas('persons', ['address' => 'Free-form legacy address']);
            $this->assertDatabaseHas('shared_profiles', ['linked_by' => $user, 'student_id' => 41, 'trainee_id' => 17]);
            $conflicts = json_decode(DB::table('shared_profiles')->value('identity_conflicts'), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame(['student' => 'Digos', 'trainee' => 'Tagum'], $conflicts['city']);
            $this->assertSame('Legacy driving address', $conflicts['address']['trainee']);
            $this->assertDatabaseHas('enrollments', ['student_id' => 41, 'section_id' => $section]);
            $this->assertDatabaseHas('course_enrollments', ['trainee_id' => 17, 'course_id' => $course]);
            $this->assertDatabaseHas('payments', ['payable_type' => 'student', 'payable_id' => 41, 'or_number' => 'OR-001']);
            $this->assertTrue(Schema::hasColumn('persons', 'birthdate'));
            $this->assertSame(1, DB::scalar('PRAGMA foreign_keys'));
            $this->assertSame([], DB::select('PRAGMA foreign_key_check'));
        } finally {
            DB::purge('legacy_learners');
            DB::setDefaultConnection($original);
        }
    }
}
