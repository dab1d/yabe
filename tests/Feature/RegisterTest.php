<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    public function test_guest_can_view_registration_form(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertViewIs('auth.register');
    }

    public function test_guest_can_register_and_is_logged_in(): void
    {
        $email = Str::uuid() . '@example.test';
        $password = 'strong-password';

        $response = $this->post(route('register'), [
            'name' => 'Dario Amaral',
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $password,
        ]);

        $response->assertRedirect(route('cards.index'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'name' => 'Dario Amaral',
            'email' => $email,
        ]);

        $user = User::where('email', $email)->firstOrFail();
        $this->assertNotSame($password, $user->password);
        $this->assertTrue(Hash::check($password, $user->password));
    }

    public function test_registration_rejects_an_existing_email(): void
    {
        $email = Str::uuid() . '@example.test';
        User::create([
            'name' => 'Existing User',
            'email' => $email,
            'password' => 'strong-password',
        ]);

        $this->post(route('register'), [
            'name' => 'Another User',
            'email' => $email,
            'password' => 'strong-password',
            'password_confirmation' => 'strong-password',
        ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_registration_requires_matching_password_confirmation(): void
    {
        $email = Str::uuid() . '@example.test';

        $this->post(route('register'), [
            'name' => 'Dario Amaral',
            'email' => $email,
            'password' => 'strong-password',
            'password_confirmation' => 'different-password',
        ])
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => $email]);
        $this->assertGuest();
    }
}
