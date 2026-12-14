<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class InactivityTimeoutTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::create([
            'name' => 'Test user',
            'email' => 'admin@example.test',
            'password' => 'test-password',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    public function test_password_change_revokes_other_sessions_and_keeps_current_login(): void
    {
        $user = $this->user();
        $this->actingAs($user)->get(route('password.edit'))->assertOk();
        $oldId = session()->getId();
        config(['session.driver' => 'database']);
        \Illuminate\Support\Facades\DB::table('sessions')->insert([
            'id' => 'another-device', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time(),
        ]);
        $this->post(route('password.update'), [
            'current_password' => 'test-password',
            'password' => 'changed-private-secret',
            'password_confirmation' => 'changed-private-secret',
        ])->assertSessionHas('success');
        $this->assertDatabaseMissing('sessions', ['id' => 'another-device']);
        $this->assertNotSame($oldId, session()->getId());
        $this->get(route('password.edit'))->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_starts_the_timeout_and_expiry_clears_the_session(): void
    {
        $this->freezeTime();
        $user = $this->user();
        $this->assertSame(30, config('session.lifetime'));
        $this->get('/login')->assertDontSee('Keep me logged in')->assertDontSee('minutes of inactivity');
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'test-password',
            'remember' => '1',
        ])->assertRedirect(route('dashboard'))->assertCookieMissing(Auth::getRecallerName());
        $this->assertAuthenticatedAs($user);
        $this->get('/dashboard')->assertOk()->assertSee('inactivity-notice')->assertSeeText('30 minutes');
        $this->get('/dashboard')->assertOk()->assertDontSee('inactivity-notice');
        $token = csrf_token();
        $this->withSession(['private_data' => 'sensitive']);

        $this->travel(30)->minutes();
        $this->get('/password')->assertRedirect(route('login', ['expired' => 1]))
            ->assertSessionMissing('private_data')->assertSessionMissing('last_activity_at');
        $this->assertGuest();
        $this->assertNotSame($token, csrf_token());
        $this->get('/login?expired=1')->assertSee('Your session expired.');
    }

    public function test_google_login_starts_the_same_timer_and_expired_forms_cannot_make_changes(): void
    {
        $this->freezeTime();
        $user = $this->user();
        $user->forceFill(['google_id' => '123'])->save();
        Socialite::shouldReceive('driver')->with('google')->andReturnSelf();
        Socialite::shouldReceive('user')->andReturn((new GoogleUser)->map(['id' => '123']));
        $this->withSession(['google.intent' => ['user' => null]])
            ->get('/auth/google/callback?code=test')->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->get('/dashboard')->assertOk()->assertSee('inactivity-notice');

        $this->travel(30)->minutes();
        $this->post('/password', [
            'current_password' => 'test-password',
            'password' => 'changed-password',
            'password_confirmation' => 'changed-password',
        ])->assertRedirect(route('login', ['expired' => 1]));
        $this->assertGuest();
        $this->assertSame($user->password, $user->fresh()->password);
    }

    public function test_a_tab_from_an_earlier_sign_in_cannot_extend_the_current_session(): void
    {
        $this->freezeTime();
        $this->actingAs($this->user())->get('/password')->assertOk();
        $this->travel(29)->minutes();
        $this->postJson('/session/activity', [], ['X-CSRF-TOKEN' => 'old-token'])->assertStatus(419);
        $this->getJson('/session/activity')->assertJsonPath('remaining', 60);
    }

    public function test_polling_and_read_only_tab_checks_do_not_extend_the_session(): void
    {
        $this->freezeTime();
        $this->actingAs($this->user())->get('/password')->assertOk()->assertSee('js/session-timeout.js');
        $this->travel(29)->minutes();
        $this->getJson('/notifications/panel?count_only=1')->assertOk();
        $this->getJson('/notifications/panel?page=1')->assertOk();
        $this->travel(59)->seconds();
        $this->getJson('/session/activity')->assertOk()->assertJsonPath('remaining', 1);
        $this->travel(1)->second();
        $this->getJson('/notifications/panel?count_only=1')->assertUnauthorized();
        $this->assertGuest();
    }

    public function test_navigation_and_batched_input_extend_the_deadline_only_until_the_last_action_plus_30_minutes(): void
    {
        $this->freezeTime();
        $this->actingAs($this->user())->get('/password')->assertOk();
        $this->travel(29)->minutes();
        $this->get('/password')->assertOk();
        $this->travel(29)->minutes();
        $this->postJson('/session/activity', ['idle_seconds' => 10])->assertOk()->assertJsonPath('remaining', 1790);
        $this->postJson('/session/activity', ['idle_seconds' => 25])->assertOk()->assertJsonPath('remaining', 1790);
        $this->travel(1789)->seconds();
        $this->getJson('/session/activity')->assertOk()->assertJsonPath('remaining', 1);
        $this->travel(1)->second();
        $this->postJson('/session/activity')->assertUnauthorized();
        $this->assertGuest();
    }

    public function test_legacy_remember_cookie_cannot_restore_a_session(): void
    {
        $user = $this->user();
        $user->setRememberToken('legacy-token');
        $user->save();
        $cookie = Auth::getRecallerName();
        $this->withCookie($cookie, $user->id.'|legacy-token|'.$user->password)
            ->get('/password')->assertCookieExpired($cookie)->assertRedirect(route('login', ['expired' => 1]));
        $this->assertGuest();
    }
}
