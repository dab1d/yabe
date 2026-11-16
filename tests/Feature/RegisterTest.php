<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    public function test_guest_can_view_registration_form(): void
    {
        $this->assertGuest();

        $this->get(route('register'))
            ->assertOk()
            ->assertViewIs('auth.register')
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false);
    }

    public function test_guest_can_register_and_is_logged_in(): void
    {
        $this->assertGuest();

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
        $this->assertDatabaseHas('authenticated_user', [
            'id_user' => $user->id,
        ]);
        $this->assertNotSame($password, $user->password_hash);
        $this->assertTrue(Hash::check($password, $user->password_hash));
    }

    public function test_registration_rejects_an_existing_email_without_creating_records(): void
    {
        $email = Str::uuid() . '@example.test';
        $this->createAuthenticatedUser($email);

        $userCount = DB::table('users')->count();
        $authenticatedUserCount = DB::table('authenticated_user')->count();

        $this->post(route('register'), [
            'name' => 'Another User',
            'email' => $email,
            'password' => 'strong-password',
            'password_confirmation' => 'strong-password',
        ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame($userCount, DB::table('users')->count());
        $this->assertSame($authenticatedUserCount, DB::table('authenticated_user')->count());
    }

    public function test_invalid_registration_data_returns_errors_without_creating_records(): void
    {
        $userCount = DB::table('users')->count();
        $authenticatedUserCount = DB::table('authenticated_user')->count();

        $this->post(route('register'), [
            'name' => '',
            'email' => 'not-an-email',
            'password' => 'short',
            'password_confirmation' => 'different-password',
        ])
            ->assertSessionHasErrors(['name', 'email', 'password']);

        $this->assertGuest();
        $this->assertSame($userCount, DB::table('users')->count());
        $this->assertSame($authenticatedUserCount, DB::table('authenticated_user')->count());
    }

    private function createAuthenticatedUser(string $email): User
    {
        return DB::transaction(function () use ($email): User {
            $user = User::create([
                'name' => 'Existing User',
                'email' => $email,
                'password_hash' => 'strong-password',
            ]);

            DB::table('authenticated_user')->insert([
                'id_user' => $user->id,
            ]);

            return $user;
        });
    }
}
