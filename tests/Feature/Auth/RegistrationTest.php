<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('auth-pages/sign-up/SignUp'));
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'first_name' => 'Ana',
            'last_name' => 'Pérez',
            'email' => 'ana@talitacumi.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => true,
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/');

        $this->assertDatabaseHas('users', [
            'name' => 'Ana Pérez',
            'first_name' => 'Ana',
            'last_name' => 'Pérez',
            'email' => 'ana@talitacumi.test',
        ]);
    }

    public function test_registration_requires_accepting_the_terms(): void
    {
        $this->post('/register', [
            'first_name' => 'Ana',
            'last_name' => 'Pérez',
            'email' => 'ana@talitacumi.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => false,
        ])->assertSessionHasErrors('terms');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'ana@talitacumi.test']);
    }

    public function test_registration_requires_a_unique_email(): void
    {
        User::factory()->create(['email' => 'ana@talitacumi.test']);

        $this->post('/register', [
            'first_name' => 'Ana',
            'last_name' => 'Pérez',
            'email' => 'ana@talitacumi.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => true,
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
