<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Person;
use App\Models\Student;
use App\Models\Trainee;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PersonRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create(['name' => $role, 'email' => fake()->unique()->safeEmail(),
            'password' => 'fictional-password', 'role' => $role, 'is_active' => true]);
    }

    public function test_new_student_can_be_found_by_full_name_in_either_order_before_enrollment(): void
    {
        $this->actingAs($this->user('admin'));
        $this->post(route('students.store'), [
            'first_name' => 'Miguel', 'middle_name' => 'Luis', 'last_name' => 'De Leon',
            'lrn' => '000000000123', 'grade_level' => '11', 'status' => 'active',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');
        Student::create(['first_name' => 'Ana', 'last_name' => 'De Leon']);
        Student::create(['first_name' => 'Miguel', 'last_name' => 'Reyes']);

        foreach (['Miguel De Leon', 'de leon,  MIGUEL luis', '000000000123'] as $search) {
            $this->get(route('students.index', ['q' => $search]))->assertOk()
                ->assertSeeText('De Leon, Miguel Luis')->assertDontSeeText('De Leon, Ana')
                ->assertDontSeeText('Reyes, Miguel');
        }
    }

    public function test_student_address_form_preserves_separate_values_and_can_reuse_the_current_address(): void
    {
        $this->actingAs($this->user('admin'));
        $data = [
            'first_name' => 'Mika', 'last_name' => 'Santos', 'status' => 'active', 'grade_level' => '11',
            'city' => 'Digos', 'zip_code' => '0800',
        ];
        $this->post(route('students.store'), $data + [
            'permanent_address_same_as_current' => '0', 'permanent_city' => 'Tagum',
        ])->assertSessionHasNoErrors();

        $student = Student::sole();
        $this->get(route('students.edit', $student))->assertOk()
            ->assertSee('name="city" value="Digos"', false)
            ->assertSee('name="permanent_city" value="Tagum"', false)
            ->assertSee('Same as current address');

        $this->put(route('students.update', $student), $data + ['permanent_address_same_as_current' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Digos', $student->refresh()->permanent_city);
        $this->assertSame('0800', $student->permanent_zip_code);
    }

    public function test_student_address_picker_uses_local_place_names_and_restores_input_after_validation(): void
    {
        $this->actingAs($this->user('admin'));
        $create = route('students.create');
        $places = json_decode(file_get_contents(public_path('data/philippine-places.json')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertContains('Zone 1', $places['Davao del Sur']['Digos City']);
        $this->assertArrayHasKey('Quezon City', $places['Metro Manila']);
        $this->get($create)->assertOk()
            ->assertSee('js/student-address.js')
            ->assertSeeInOrder(['id="province"', 'id="city"', 'id="barangay"', 'id="permanent_province"', 'id="permanent_city"', 'id="permanent_barangay"'], false);

        $data = [
            'first_name' => 'Jan', 'last_name' => 'Cruz', 'status' => 'active',
            'province' => 'Davao del Sur', 'city' => 'Digos City', 'barangay' => 'Zone 1',
            'country' => 'Philippines', 'permanent_address_same_as_current' => '1',
        ];
        $this->from($create)->post(route('students.store'), $data)->assertSessionHasErrors('grade_level');
        $this->get($create)->assertOk()->assertSee('name="city" value="Digos City"', false)
            ->assertSee('name="barangay" value="Zone 1"', false);
        $this->post(route('students.store'), $data + ['grade_level' => '11'])->assertSessionHasNoErrors();
        $student = Student::sole();
        $this->assertSame('Zone 1, Digos City, Davao del Sur, Philippines', $student->address);
        $this->assertSame($student->address, $student->permanent_address);
    }

    public function test_address_fields_are_only_shown_when_the_form_accepts_learner_details(): void
    {
        $this->actingAs($this->user('driving_staff'))->get(route('trainees.create'))->assertOk()
            ->assertSee('name="region"', false)->assertDontSee('name="permanent_city"', false);
        $this->actingAs($this->user('registrar'));
        $this->get(route('course-enrollments.create', ['new_applicant' => 1]))->assertOk()
            ->assertSee('name="barangay"', false)->assertSee('name="zip_code"', false);
        $this->get(route('course-enrollments.create'))->assertOk()
            ->assertDontSeeText('Address')->assertDontSee('name="barangay"', false);
    }

    public function test_verified_student_can_enroll_in_tdc_without_registering_personal_details_again(): void
    {
        $login = $this->user('student');
        $student = Student::create(['first_name' => 'Robin', 'last_name' => 'Reyes', 'lrn' => '000000000123',
            'guardian_name' => 'Private guardian', 'user_id' => $login->id, 'email' => $login->email, 'city' => 'Digos']);
        $action = route('profiles.counterpart', ['student', $student]);
        $this->actingAs($this->user('driving_staff'))->post($action, ['confirmed' => 1])->assertForbidden();
        $this->get(route('profiles.index'))->assertForbidden();
        $this->actingAs($admin = $this->user('admin'))->post($action)->assertSessionHasErrors('confirmed');
        $this->post($action, ['confirmed' => 1])->assertSessionHas('success');
        $trainee = Trainee::sole();
        $this->assertTrue($student->person->is($trainee->person));
        $this->assertTrue($trainee->is($student->person->trainee));
        $this->assertTrue($student->is($trainee->person->student));
        $this->assertDatabaseHas('audit_logs',['action'=>'profiles.matched','record_type'=>'shared_profiles']);
        $this->assertDatabaseHas('shared_profiles', ['student_id' => $student->id, 'trainee_id' => $trainee->id, 'linked_by' => $admin->id]);
        $this->assertNull($trainee->user_id);
        $this->post($action, ['confirmed' => 1])->assertSessionHas('error');

        $this->actingAs($this->user('driving_staff'));
        $this->put(route('trainees.update', $trainee), ['first_name' => 'Robin', 'last_name' => 'Reyes',
            'create_account' => 1, 'login_email' => 'driving-login@example.test',
            'city' => 'Tagum', 'contact_no' => '5550199', 'lto_client_id' => 'LTO-123', 'status' => 'active'])
            ->assertSessionHasNoErrors()->assertSessionHas('temporary_handoff');
        $this->get(route('trainees.index'))->assertSee('Copy password')->assertSee('driving-login@example.test');
        $course = Course::create(['code' => 'TDC', 'name' => 'Theoretical Driving Course']);
        $this->post(route('course-enrollments.store'), ['trainee_id' => $trainee->id, 'course_id' => $course->id,
            'program_type' => 'TDC', 'enrolled_at' => today()->toDateString(), 'status' => 'ongoing'])->assertSessionHas('success');
        $this->assertDatabaseCount('persons', 1);
        $this->assertDatabaseCount('trainees', 1);
        $this->assertDatabaseHas('course_enrollments', ['trainee_id' => $trainee->id, 'course_id' => $course->id]);
        $this->get(route('trainees.show', $trainee))->assertSee('Tagum')->assertDontSee('Private guardian')->assertDontSee('000000000123');
        $this->get(route('students.show', $student))->assertForbidden();
        $this->get(route('trainees.index', ['q' => '5550199']))->assertSee('Reyes, Robin');
        $this->get(route('reports.show', ['lto-review', 'export' => 'print']))->assertSee('Reyes')->assertSee('LTO-123')->assertDontSee('000000000123');
        $this->assertSame('Tagum', $student->refresh()->address);
        $this->assertTrue($student->user->is($login));
        $this->assertSame('driving-login@example.test', $trainee->refresh()->user->email);
        $this->assertSame($login->email, $trainee->email);
    }

    public function test_name_matches_require_review_in_both_registration_forms(): void
    {
        $student = Student::create(['first_name' => 'Taylor', 'last_name' => 'Lee']);
        $data = ['first_name' => 'TAYLOR', 'last_name' => 'Lee', 'status' => 'active'];
        $this->actingAs($this->user('admin'))->post(route('trainees.store'), $data)->assertSessionHasErrors('distinct_person');
        $course = Course::create(['code' => 'TDC', 'name' => 'Theory']);
        $this->post(route('course-enrollments.store'), array_merge($data, ['birthdate' => '2000-01-01',
            'email' => 'other@example.test', 'sex' => 'Female', 'marital_status' => 'Single', 'contact_no' => '5550105',
            'course_id' => $course->id, 'program_type' => 'TDC', 'enrolled_at' => today()->toDateString(), 'status' => 'ongoing']))
            ->assertSessionHasErrors('distinct_person');
        $this->assertDatabaseCount('trainees', 0);
        $this->post(route('trainees.store'), $data + ['distinct_person' => '1'])->assertSessionHas('success');
        $this->assertNotEquals($student->person_id, Trainee::sole()->person_id);
        $this->assertDatabaseCount('persons', 2);
    }

    public function test_driving_staff_cannot_attach_a_submitted_person_id_or_search_other_departments(): void
    {
        $student = Student::create(['first_name' => 'Mika', 'last_name' => 'Cruz', 'email' => 'shs@example.test']);
        $this->actingAs($this->user('driving_staff'))->get(route('trainees.create'))->assertDontSee('shs@example.test');
        $this->post(route('trainees.store'), ['first_name' => 'Mika', 'last_name' => 'Cruz',
            'person_id' => $student->person_id, 'status' => 'active'])->assertSessionHas('success');
        $this->assertNotEquals($student->person_id, Trainee::sole()->person_id);
        $this->assertNull(Trainee::sole()->email);
    }

    public function test_an_existing_trainee_can_add_an_shs_profile_after_verification(): void
    {
        $trainee = Trainee::create(['first_name' => 'Alex', 'last_name' => 'Cruz']);
        $url = route('profiles.counterpart', ['trainee', $trainee]);
        $this->actingAs($this->user('admin'))->post($url, ['confirmed' => 1])->assertSessionHasErrors('grade_level');
        $this->post($url, ['confirmed' => 1, 'grade_level' => '12'])->assertSessionHas('success');
        $this->assertDatabaseHas('students', ['grade_level' => '12', 'person_id' => $trainee->person_id]);
        $this->assertDatabaseCount('persons', 1);
    }

    public function test_confirmed_match_retains_conflicts_and_applies_subsequent_updates_to_the_active_person(): void
    {
        $common = ['birthdate' => '2000-05-04', 'email' => 'shared@example.test'];
        $student = Student::create($common + ['first_name' => 'Samira', 'last_name' => 'Cruz', 'city' => 'Digos']);
        $trainee = Trainee::create($common + ['first_name' => 'Sam', 'last_name' => 'Reyes', 'city' => 'Tagum']);
        $oldPerson = $trainee->person_id;
        $this->actingAs($this->user('admin'))->get(route('profiles.index'))
            ->assertViewHas('pairs', fn ($pairs) => $pairs->total() === 1);
        $this->post(route('profiles.link'), ['student_id' => $student->id, 'trainee_id' => $trainee->id, 'source' => 'student'])
            ->assertSessionHas('success');
        $this->assertSame(1, Person::count());
        $this->assertSoftDeleted('persons', ['id' => $oldPerson, 'city' => 'Tagum']);
        $this->get(route('profiles.index'))->assertSee('Differences recorded at linking')->assertSee('Tagum');

        // This instance was loaded before the administrator confirmed the link.
        $trainee->update(['contact_no' => '5550177']);
        $this->assertSame($student->person_id, $trainee->refresh()->person_id);
        $this->assertSame('5550177', $student->refresh()->contact_no);
        $this->assertSame('Digos', $trainee->city);
        $this->assertSame('Samira', $trainee->first_name);
    }

    public function test_database_enforces_one_profile_per_person_in_each_department(): void
    {
        $person = Person::create(['first_name' => 'Kai', 'last_name' => 'Diaz']);
        foreach (['students', 'trainees'] as $table) {
            DB::table($table)->insert(['person_id' => $person->id]);
            foreach ([$person->id, null, 999999] as $invalid) {
                try {
                    DB::transaction(fn () => DB::table($table)->insert(['person_id' => $invalid]));
                    $this->fail("Invalid person_id was accepted in $table.");
                } catch (QueryException) {
                    $this->assertDatabaseCount($table, 1);
                }
            }
            foreach (['first_name', 'birthdate', 'address', 'city', 'contact_no', 'email'] as $field) {
                $this->assertFalse(Schema::hasColumn($table, $field));
            }
        }
    }
}
