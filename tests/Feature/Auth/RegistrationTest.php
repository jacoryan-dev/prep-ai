<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
    }

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_new_users_can_register()
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Test User',
            'role' => 'admin',
            'email' => 'test@example.com',
            'password' => 'Senha@2026',
            'password_confirmation' => 'Senha@2026',
        ]);

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'test@example.com', 'role' => 'candidate']);
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_registration_requires_matching_password_confirmation()
    {
        $response = $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Senha@2026',
            'password_confirmation' => 'Senha@2027',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors(['password_confirmation' => 'As senhas não conferem. Digite a mesma senha nos dois campos.']);
        $response->assertSessionDoesntHaveErrors('password');
        $this->assertGuest();
    }

    public function test_registration_requires_a_strong_password()
    {
        $weak = [
            'Sen@2' => 'O campo senha deve ter pelo menos 8 caracteres.',
            'senha@2026' => 'A senha deve conter pelo menos uma letra maiúscula e uma minúscula.',
            'Senha@senha' => 'A senha deve conter pelo menos um número.',
            'Senha2026' => 'A senha deve conter pelo menos um caractere especial.',
        ];

        foreach ($weak as $password => $message) {
            $this->post(route('register.store'), [
                'name' => 'Test User',
                'email' => 'test@example.com',
                'password' => $password,
                'password_confirmation' => $password,
            ])->assertSessionHasErrors(['password' => $message]);
        }

        $this->assertGuest();
    }
}
