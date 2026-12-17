<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class AuthenticationSessionTest extends TestCase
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
        DB::table('sessions')->insert([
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

    public function test_password_login_survives_thirty_minutes_and_manual_logout_clears_the_session(): void
    {
        $this->freezeTime();
        $user = $this->user();
        $this->get('/login')->assertDontSee('Keep me logged in');
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'test-password',
            'remember' => '1',
        ])->assertRedirect(route('dashboard'))->assertCookieMissing(Auth::getRecallerName());
        $this->assertGreaterThan(30, config('session.lifetime'));
        $this->get('/dashboard')->assertOk()->assertDontSee('inactivity-notice')->assertDontSee('js/session-timeout.js');

        $this->travel(31)->minutes();
        $this->get('/password')->assertOk();
        $this->assertAuthenticatedAs($user);

        $token = csrf_token();
        $this->withSession(['private_data' => 'sensitive'])->post('/logout')
            ->assertRedirect(route('login'))->assertSessionMissing('private_data');
        $this->assertGuest();
        $this->assertNotSame($token, csrf_token());
        $this->get('/password')->assertRedirect(route('login'));
    }

    public function test_google_login_survives_thirty_minutes_without_an_activity_ping(): void
    {
        $this->freezeTime();
        $user = $this->user();
        $user->forceFill(['google_id' => '123'])->save();
        Socialite::shouldReceive('driver')->with('google')->andReturnSelf();
        Socialite::shouldReceive('user')->andReturn((new GoogleUser)->map(['id' => '123']));
        $this->withSession(['google.intent' => ['user' => null]])
            ->get('/auth/google/callback?code=test')->assertRedirect(route('dashboard'));
        $this->get('/dashboard')->assertOk()->assertDontSee('inactivity-notice');

        $this->travel(31)->minutes();
        $this->getJson('/notifications/panel?count_only=1')->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_legacy_remember_cookie_cannot_restore_a_session(): void
    {
        $user = $this->user();
        $user->setRememberToken('legacy-token');
        $user->save();
        $cookie = Auth::getRecallerName();
        $this->withCookie($cookie, $user->id.'|legacy-token|'.$user->password)
            ->get('/password')->assertCookieExpired($cookie)->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
