<?php

namespace Tests\Feature;

use App\Models\ClassSchedule;
use App\Models\Role;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TeacherDirectoryTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $role): User
    {
        return User::create(['role' => $role, 'name' => ucfirst($role), 'email' => $role.'@example.test',
            'password' => 'test-password', 'is_active' => true]);
    }

    public function test_teacher_can_advise_only_one_section_but_remains_available_for_teaching(): void
    {
        $this->actingAs($this->account('admin'));
        $teacher = $this->account('teacher');
        $second = User::create(['role' => 'teacher', 'name' => 'Other teacher', 'email' => 'other@example.test',
            'password' => 'test-password', 'is_active' => true]);
        $data = ['grade_level' => '11', 'strand' => 'STEM', 'capacity' => 40, 'adviser_id' => $teacher->id];
        $this->post('/sections', ['name' => 'Integrity'] + $data)->assertSessionHasNoErrors();
        $first = Section::sole();
        $this->get('/sections/create')->assertOk()->assertDontSee($teacher->email)->assertSee($second->email);
        $this->get("/sections/{$first->id}/edit")->assertOk()->assertSee($teacher->email);
        $this->put("/sections/{$first->id}", ['name' => 'Integrity'] + $data)->assertSessionHasNoErrors();
        $this->get('/class-schedules/create')->assertOk()->assertSee($teacher->email);
        $this->get('/teachers')->assertOk()->assertSee('Gr 11 STEM - Integrity');

        $other = ['name' => 'Diligence'] + $data;
        $this->post('/sections', $other)->assertSessionHasErrors('adviser_id');
        $this->assertDatabaseCount('sections', 1);
        $section = Section::create(['name' => 'Diligence', 'grade_level' => '11']);
        $this->actingAs($this->account('shs_staff'))->put("/sections/{$section->id}", $other)
            ->assertSessionHasErrors('adviser_id');
        $this->assertNull($section->fresh()->adviser_id);
        $this->put("/sections/{$section->id}", ['adviser_id' => $second->id] + $other)->assertSessionHasNoErrors();
        $this->assertSame($second->id, $section->fresh()->adviser_id);
        $this->assertSame($teacher->id, $first->fresh()->adviser_id);
    }

    public function test_releasing_an_adviser_clears_the_legacy_name_and_allows_reassignment(): void
    {
        $this->actingAs($this->account('admin'));
        $teacher = $this->account('teacher');
        $data = ['name' => 'Integrity', 'grade_level' => '11', 'strand' => 'STEM', 'capacity' => 40];
        $section = Section::create($data + ['adviser_id' => $teacher->id, 'adviser' => $teacher->name]);
        $this->put("/sections/{$section->id}", $data + ['adviser_id' => ''])->assertSessionHasNoErrors();
        $this->assertNull($section->fresh()->adviser);
        $this->get('/sections/create')->assertSee($teacher->email);
        $this->post('/sections', ['name' => 'Diligence', 'adviser_id' => $teacher->id] + $data)->assertSessionHasNoErrors();
        $this->assertSame('Diligence', Teacher::sole()->advisorySection->name);
    }

    public function test_database_allows_multiple_unassigned_sections_and_rejects_duplicate_advisers(): void
    {
        $teacher = $this->account('teacher');
        $first = Section::create(['name' => 'One', 'grade_level' => '11']);
        $second = Section::create(['name' => 'Two', 'grade_level' => '11']);
        $first->update(['adviser_id' => $teacher->id]);
        $this->expectException(UniqueConstraintViolationException::class);
        DB::transaction(fn () => $second->update(['adviser_id' => $teacher->id]));
    }

    public function test_admin_can_create_edit_and_deactivate_a_linked_teacher_login(): void
    {
        $this->actingAs($this->account('admin'))->get('/teachers')->assertOk()->assertSee('Add teacher');
        $this->get('/users/create?from=teachers')->assertOk()->assertSee('Add teacher')
            ->assertDontSee('Default workspace')->assertSee('action="'.route('users.store', ['from' => 'teachers']).'"', false);
        $data = ['name' => 'Sam Rivera', 'email' => 'sam@example.test', 'password' => 'strong-test-password',
            'is_active' => '1', 'role' => 'admin'];
        $this->post('/users?from=teachers', $data)->assertSessionHasNoErrors()->assertRedirect(route('teachers.index'));
        $profile = Teacher::sole();
        $user = $profile->user;
        $this->assertSame(['teacher'], $user->roles->pluck('name')->all());
        $this->assertFalse(Hash::check($data['password'], $user->password));
        $this->get(route('teachers.index'))->assertOk()->assertSee('Copy password')->assertSee($user->email);
        $this->assertArrayHasKey($user->id, Teacher::choices());
        $this->post('/users?from=teachers', $data)->assertSessionHasErrors('email');
        $this->get('/teachers?q=RIVERA%2C+sam')->assertOk()->assertSee('Sam Rivera')->assertSee('No classes scheduled');
        $this->get("/users/{$user->id}/edit?from=teachers")->assertOk()->assertSee('Edit teacher')
            ->assertSee('action="'.route('users.update', [$user->id, 'from' => 'teachers']).'"', false);
        $this->put("/users/{$user->id}?from=teachers", ['is_active' => '0', 'name' => 'Sam Cruz', 'password' => ''] + $data)
            ->assertRedirect(route('teachers.index'));
        $this->assertSame($user->password, $user->fresh()->password);
        $this->assertArrayNotHasKey($user->id, Teacher::choices());
        $this->get('/teachers?status=active')->assertDontSee('Sam Cruz');
        $this->get('/teachers?status=inactive&q=SAM@EXAMPLE')->assertSee('Sam Cruz')->assertSee('Inactive');
        $this->assertDatabaseCount('teachers', 1);
    }

    public function test_staff_can_view_term_and_recurring_assignments_but_cannot_manage_logins(): void
    {
        $staff = $this->account('shs_staff');
        $teacher = $this->account('teacher');
        $term = $this->term('2026-2027');
        $term->update(['status' => 'active']);
        $other = $this->term('2025-2026');
        $section = Section::create(['name' => 'Integrity', 'grade_level' => '11', 'adviser_id' => $teacher->id]);
        foreach ([['Earth Science', null, 'Wednesday'], ['Mathematics', $term->id, 'Monday'], ['Old course', $other->id, 'Tuesday']] as [$name, $termId, $day]) {
            $subject = Subject::create(['code' => $day, 'name' => $name, 'semester' => '1st', 'grade_level' => '11']);
            ClassSchedule::create(['subject_id' => $subject->id, 'section_id' => $section->id, 'teacher_id' => $teacher->id,
                'academic_term_id' => $termId, 'day' => $day, 'start_time' => '08:00', 'end_time' => '09:00', 'room' => 'Room 101']);
        }
        $this->actingAs($staff)->get('/teachers')->assertOk()->assertSee('Integrity')->assertSee('Room 101')
            ->assertSeeInOrder(['Monday', 'Wednesday'])->assertSee('Earth Science')->assertSee('Mathematics')
            ->assertDontSee('Old course')->assertDontSee('Add teacher')->assertDontSee('Edit Teacher');
        $this->get('/teachers?academic_term_id='.$other->id)->assertSee('Old course')->assertDontSee('Mathematics');
        $this->post('/users?from=teachers')->assertForbidden();
        $this->put("/users/{$teacher->id}?from=teachers")->assertForbidden();
        $this->actingAs($teacher)->get('/teachers')->assertForbidden();
        $this->actingAs($this->account('driving_staff'))->get('/teachers')->assertForbidden();
        DB::table('permission_role')->where('role_id', Role::whereName('shs_staff')->value('id'))
            ->where('permission_id', DB::table('permissions')->where('name', 'teachers.index')->value('id'))->update(['enabled' => false]);
        $this->actingAs($staff)->get('/teachers')->assertForbidden();
    }

    public function test_secondary_teachers_keep_their_default_workspace_and_removed_teachers_are_hidden(): void
    {
        $admin = $this->account('admin');
        $staff = $this->account('shs_staff');
        $teacherId = Role::whereName('teacher')->value('id');
        $staffRole = $staff->roles()->sole()->id;
        $this->actingAs($admin)->put(route('access.assign', $staff), ['roles' => [$staffRole, $teacherId]])->assertSessionHasNoErrors();
        $this->get('/teachers')->assertSee($staff->email);
        $this->put("/users/{$staff->id}?from=teachers", ['name' => 'New name', 'is_active' => '1', 'email' => $staff->email])
            ->assertRedirect(route('teachers.index'));
        $this->assertSame('shs_staff', $staff->fresh()->getRawOriginal('role'));
        $this->assertSame(2, $staff->roles()->count());
        $this->put(route('access.assign', $staff), ['roles' => [$staffRole]])->assertSessionHasNoErrors();
        $this->get('/teachers')->assertDontSee($staff->email);
        $this->put("/users/{$staff->id}?from=teachers", [])->assertNotFound();
    }
}
