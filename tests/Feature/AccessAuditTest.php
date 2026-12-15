<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccessAuditTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create(['name' => $role, 'email' => fake()->unique()->safeEmail(), 'role' => $role, 'password' => 'test-password', 'is_active' => true]);
    }

    public function test_workspace_switches_preserve_scope_and_revoked_route_permissions(): void
    {
        $admin = $this->user('admin');
        $staff = $this->user('registrar');
        $cashier = Role::where('name', 'cashier')->sole();
        $registrar = Role::where('name', 'registrar')->sole();
        $this->actingAs($staff)->get(route('access.index'))->assertForbidden();
        $this->post(route('workspace.switch'), ['role' => 'admin'])->assertForbidden();
        $this->actingAs($admin)->put(route('access.assign', $staff), ['roles' => [$cashier->id, $registrar->id]])->assertSessionHas('success');
        $this->get(route('access.index'))->assertOk();
        $this->actingAs($staff)->get(route('payments.index'))->assertForbidden();
        $this->post(route('workspace.switch'), ['role' => 'cashier'])->assertRedirect(route('dashboard'));
        $this->get(route('payments.index'))->assertOk();
        $this->get(route('registrar.learners'))->assertForbidden();
        $this->actingAs($admin)->put(route('access.permissions', $cashier), ['permissions' => []])->assertSessionHas('success');
        $this->actingAs($staff)->get(route('payments.index'))->assertForbidden();
        $this->actingAs($admin)->put(route('access.assign', $admin), ['roles' => [$cashier->id]])->assertForbidden();
        $this->put(route('users.update', $admin), ['name' => $admin->name, 'email' => $admin->email, 'role' => 'cashier', 'is_active' => 1])->assertForbidden();
        $this->delete(route('users.destroy', $admin))->assertSessionHas('error');
        $this->assertDatabaseHas('audit_logs', ['user_id' => $admin->id, 'action' => 'permissions.updated']);
    }

    public function test_user_search_ignores_capitalization_in_names_emails_and_roles(): void
    {
        $this->actingAs($this->user('admin'));
        $user = $this->user('cashier');
        $user->update(['name' => 'Jamie Rivera', 'email' => 'jr@example.test']);

        foreach (['rIVera', 'JR@EXAMPLE.TEST', 'CASHIER'] as $term) {
            $this->get(route('users.index', ['q' => $term]))->assertOk()
                ->assertViewHas('rows', fn ($rows) => $rows->pluck('id')->all() === [$user->id]);
        }
    }

    public function test_audit_filters_match_exact_values_without_regard_to_case(): void
    {
        $this->actingAs($this->user('auditor'));
        $this->get(route('audit.export'))->assertDownload('dctr-audit.csv');
        $this->get(route('audit.index', ['module' => 'EXPORTS', 'action' => 'Audit.Export']))->assertOk()
            ->assertViewHas('rows', fn ($rows) => $rows->pluck('action')->all() === ['audit.export']);
        $this->get(route('audit.index', ['action' => 'audit.%']))->assertOk()
            ->assertViewHas('rows', fn ($rows) => $rows->isEmpty());
    }

    public function test_separate_audit_role_and_append_only_history(): void
    {
        $admin = $this->user('admin');
        $auditor = $this->user('auditor');
        $this->actingAs($admin)->get(route('audit.index'))->assertForbidden();
        $this->actingAs($auditor)->get(route('audit.index', ['module' => 'access']))->assertOk();
        $this->get(route('audit.export'))->assertDownload('dctr-audit.csv');
        $this->assertDatabaseHas('audit_logs', ['action' => 'audit.export', 'user_id' => $auditor->id]);
        $this->get(route('payments.index'))->assertForbidden();
        foreach (['update', 'delete'] as $operation) {
            try {
                $row = DB::table('audit_logs')->where('action', 'audit.export');
                DB::transaction(fn () => $operation === 'delete' ? $row->delete() : $row->update(['action' => 'changed']));
                $this->fail('Audit history must reject mutation.');
            } catch (QueryException $exception) {
                $this->assertStringContainsString('immutable', $exception->getMessage());
            }
        }
        $this->assertStringNotContainsString('test-password', DB::table('audit_logs')->pluck('changes')->implode(''));
    }

    public function test_switching_roles_cannot_approve_own_void_and_financial_audit_rolls_back(): void
    {
        $admin = $this->user('admin');
        $other = $this->user('admin');
        $owner = Student::create(['first_name' => 'Ann', 'last_name' => 'Learner']);
        $owner->charges()->create(['description' => 'Tuition', 'amount' => 15]);
        $admin->roles()->attach(Role::where('name', 'cashier')->value('id'));
        $this->actingAs($admin)->post(route('workspace.switch'), ['role' => 'cashier']);
        $this->post(route('payments.pay', ['student', $owner->id]), ['amount' => 15, 'paid_at' => today()->toDateString(), 'method' => 'cash'])->assertSessionHasNoErrors();
        $payment = $owner->payments()->sole();
        $this->post(route('payments.reverse', $payment), ['reason' => 'Correction'])->assertSessionHas('success');
        $this->post(route('workspace.switch'), ['role' => 'admin']);
        $this->post(route('payments.approve', $payment))->assertForbidden();
        DB::beginTransaction();
        $this->actingAs($other)->post(route('payments.approve', $payment))->assertSessionHas('success');
        $this->assertDatabaseHas('audit_logs', ['record_type' => 'payment_events', 'action' => 'void', 'user_id' => $other->id]);
        DB::rollBack();
        $this->assertDatabaseMissing('audit_logs', ['record_type' => 'payment_events', 'action' => 'void']);
        $this->assertNull($payment->fresh()->reversed_at);
    }
}
