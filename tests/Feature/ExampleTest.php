<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_read_the_school_profile_and_reach_login(): void
    {
        $this->get('/')->assertOk()
            ->assertSeeText('Student Login')
            ->assertSee('href="'.route('login').'"', false)
            ->assertSeeText('Elnora T. Dela Calzada');

        $this->get(route('login'))->assertOk()->assertSeeText('Welcome Back');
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
