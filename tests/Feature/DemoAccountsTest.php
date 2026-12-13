<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoAccountsTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_sample_accounts_can_sign_in_and_open_their_workspace(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(11, User::count());
        foreach (DatabaseSeeder::ACCOUNTS as $login => [, $role]) {
            $email = $login.'@dctr.test';
            $user = User::whereEmail($email)->sole();
            $this->assertTrue(Hash::check('password', $user->password));
            $this->assertSame($role, $user->role);
            $this->post('/login', ['email' => $email, 'password' => 'password'])
                ->assertRedirect(route('dashboard'));
            $this->assertAuthenticatedAs($user);
            $response = $this->get('/dashboard');
            if ($response->isRedirect()) {
                $response = $this->get($response->headers->get('Location'));
            }
            $response->assertOk();
            $this->post('/logout');
            $this->assertGuest();
        }
    }

    public function test_production_cannot_create_shared_demo_accounts(): void
    {
        $this->app['env'] = 'production';
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('isolated demo launcher');
        app(DatabaseSeeder::class)->run();
    }
}
