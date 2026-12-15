<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_deployment_health_login_and_dashboard(): void
    {
        $admin = User::create([
            'name' => 'Test administrator', 'email' => 'admin@example.test',
            'password' => 'password', 'role' => 'admin', 'is_active' => true,
        ]);
        $this->app['env'] = 'production';
        $this->getJson('/up')->assertOk()->assertJson(['status' => 'up']);
        $this->get('/login')->assertOk();
        $this->post('/login', ['_token' => csrf_token(), 'email' => $admin->email, 'password' => 'password'])
            ->assertSessionHasErrors('password');
        $this->assertGuest();
        $admin->update(['password' => 'new-test-passphrase']);
        $this->post('/login', ['_token' => csrf_token(), 'email' => $admin->email, 'password' => 'new-test-passphrase'])
            ->assertRedirect(route('dashboard'));
        $this->get('/dashboard')->assertOk()->assertSee('Dashboard');
    }

    public function test_guests_can_read_the_school_profile_and_reach_login(): void
    {
        $this->get('/')->assertOk()
            ->assertSeeText('Login')
            ->assertDontSeeText('Student Login')
            ->assertSee('href="'.route('login').'"', false)
            ->assertSeeText('Elnora T. Dela Calzada');

        $this->get(route('login'))->assertOk()
            ->assertSeeText('Welcome Back')
            ->assertSee('href="'.route('school.home').'"', false);
    }

    #[TestWith(['student', 'portal.student'])]
    #[TestWith(['trainee', 'portal.trainee'])]
    public function test_learners_reach_their_own_portal_after_login(string $role, string $portal): void
    {
        $user = User::create([
            'name' => 'Learner',
            'email' => 'learner@example.test',
            'password' => 'school-password',
            'role' => $role,
            'is_active' => true,
        ]);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'school-password'])
            ->assertRedirect(route('dashboard'));
        $this->get('/')->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertRedirect(route($portal));
        $this->get(route('portal.vmv'))->assertOk()->assertSee('src="'.asset('documents/dctr-background-vmv.pdf').'#view=FitH"', false);
    }
}
