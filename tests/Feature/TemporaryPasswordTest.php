<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TemporaryPasswordTest extends TestCase
{
    use RefreshDatabase;

    private function createAccount(): array
    {
        $admin = User::create(['name' => 'Admin', 'role' => 'admin', 'email' => 'admin@example.test',
            'password' => 'private-admin-password', 'is_active' => true]);
        $this->actingAs($admin)->post(route('users.store'), ['name' => 'Test User', 'email' => 'new@example.test',
            'role' => 'cashier', 'is_active' => '1'])->assertRedirect(route('users.index'))->assertSessionHasNoErrors();
        $user = User::where('email', 'new@example.test')->sole();
        $password = $this->handoff(route('users.index'));

        return [$admin, $user, $password];
    }

    private function handoff(string $url): string
    {
        $response = $this->get($url)->assertOk()->assertSee('Copy password')->assertSee('no expiry')->assertDontSee('24 hours');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $response->assertSee('aria-label="Show temporary password"', false);
        $this->assertSame(1, preg_match('/<input id="handoff-password"[^>]* value="([^"]+)"/', $response->getContent(), $matches));

        return $matches[1];
    }

    public function test_only_confirmed_admin_can_reveal_an_unused_password_and_first_use_requires_setup(): void
    {
        config(['cache.default' => 'database']);
        [$admin, $user, $temporary] = $this->createAccount();
        $list = route('users.index', ['temporary' => 1, 'q' => $user->email]);
        $action = route('users.temporary', $user);
        $confirm = ['action' => 'reveal', 'current_password' => 'private-admin-password'];
        $this->assertFalse(Hash::check($temporary, $user->password));
        $this->assertStringNotContainsString($temporary, DB::table('cache')->pluck('value')->implode(''));
        $secret = DB::table('temporary_passwords')->where('user_id', $user->id)->value('secret');
        $this->assertSame($temporary, Crypt::decryptString($secret));
        Cache::flush();
        $this->travel(1)->year();
        $this->get($list)->assertOk()->assertSee('Unused')->assertSee('data-operation="reveal"', false)->assertDontSee($temporary);
        $this->post($action, ['action' => 'reveal', 'current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->get($list)->assertDontSee($temporary);
        $this->post($action, $confirm)->assertRedirect($list);
        $this->assertSame($temporary, $this->handoff($list));
        $this->assertDatabaseHas('audit_logs', ['action' => 'temporary.revealed', 'user_id' => $admin->id]);
        $this->assertStringNotContainsString($temporary, DB::table('audit_logs')->pluck('changes')->implode(''));
        $this->post(route('users.temporary', $admin), $confirm)->assertForbidden();
        $this->actingAs($user)->get($list)->assertForbidden();
        $this->post($action, $confirm)->assertForbidden();
        $this->post('/logout');

        $login = ['email' => $user->email, 'password' => $temporary];
        $this->post('/login', $login)->assertRedirect(route('password.setup'));
        $this->assertDatabaseMissing('temporary_passwords', ['user_id' => $user->id]);
        $this->assertGuest();
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get(route('password.setup'))->assertOk()->assertSee('Set your password')->assertDontSee($temporary);
        $this->post('/login', $login)->assertSessionHasErrors('email');
        $this->post(route('password.finish'), ['password' => $temporary, 'password_confirmation' => $temporary])
            ->assertSessionHasErrors('password');
        $this->post(route('password.finish'), ['password' => 'personal-secret', 'password_confirmation' => 'personal-secret'])
            ->assertRedirect(route('dashboard'))->assertSessionMissing('password_setup');
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('personal-secret', $user->fresh()->password));
        $this->actingAs($admin)->get($list)->assertDontSee('data-operation="reveal"', false)->assertDontSee('personal-secret');
        $this->post($action, $confirm)->assertSessionHas('error')->assertSessionMissing('temporary_handoff');
    }

    public function test_replacement_revokes_the_previous_password_and_remains_usable_until_first_sign_in(): void
    {
        $this->freezeTime();
        [$admin, $user, $first] = $this->createAccount();
        $list = route('users.index', ['temporary' => 1, 'q' => $user->email]);
        $action = route('users.temporary', $user);
        $this->post($action, ['action' => 'replace', 'current_password' => 'private-admin-password'])->assertRedirect($list);
        $second = $this->handoff($list);
        $this->assertNotSame($first, $second);
        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => $first])->assertSessionHasErrors('email');
        $this->travel(30)->days();
        $this->actingAs($admin)->get($list)->assertSee('data-operation="reveal"', false)->assertDontSee('24 hours');
        $this->post($action, ['action' => 'reveal', 'current_password' => 'private-admin-password'])->assertRedirect($list);
        $this->assertSame($second, $this->handoff($list));
        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => $second])->assertRedirect(route('password.setup'));
        $this->assertGuest();
        $this->actingAs($admin)->get($list)->assertDontSee('data-operation="reveal"', false);
        $this->post($action, ['action' => 'reveal', 'current_password' => 'private-admin-password'])
            ->assertSessionHas('error')->assertSessionMissing('temporary_handoff');
        $user->update(['is_active' => false]);
        $this->post($action, ['action' => 'replace', 'current_password' => 'private-admin-password'])->assertForbidden();
    }

    public function test_expired_setup_session_cannot_set_a_password(): void
    {
        [, $user, $temporary] = $this->createAccount();
        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => $temporary])->assertRedirect(route('password.setup'));
        $this->travel(16)->minutes();
        $this->post(route('password.finish'), ['password' => 'personal-password', 'password_confirmation' => 'personal-password'])
            ->assertRedirect(route('login'))->assertSessionMissing('password_setup');
        $this->assertGuest();
        $this->assertFalse(Hash::check('personal-password', $user->fresh()->password));
    }

    public function test_reissuing_while_the_user_is_in_setup_invalidates_the_old_setup_session(): void
    {
        [$admin, $user, $first] = $this->createAccount();
        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => $first])->assertRedirect(route('password.setup'));
        $pending = session('password_setup');
        $this->actingAs($admin)->post(route('users.temporary', $user), [
            'action' => 'replace', 'current_password' => 'private-admin-password',
        ])->assertSessionHas('temporary_handoff');
        $this->travel(3)->minutes();
        $this->get(route('users.index'))->assertDontSee('Copy password');
        $this->post('/logout');
        $this->withSession(['password_setup' => $pending])->post(route('password.finish'), [
            'password' => 'personal-password', 'password_confirmation' => 'personal-password',
        ])->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertFalse(Hash::check('personal-password', $user->fresh()->password));
    }
}
