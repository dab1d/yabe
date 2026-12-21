<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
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
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('placeholder="Your full name"', false)
            ->assertSee('placeholder="you@example.com"', false)
            ->assertSee('placeholder="At least 8 characters"', false)
            ->assertSee('placeholder="Enter your password again"', false);
    }

    public function test_guest_can_register_and_is_logged_in(): void
    {
        $this->assertGuest();

        $email = Str::uuid().'@example.test';
        $password = 'strong-pass1!';

        $response = $this->post(route('register'), [
            'name' => 'Dario Amaral',
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $password,
        ]);

        $response->assertRedirect(route('home'));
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

    public function test_registration_rejects_an_existing_email_case_insensitively(): void
    {
        $email = Str::uuid().'@example.test';
        $password = 'strong-pass1!';

        $this->post(route('register'), [
            'name' => 'Existing User',
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertRedirect(route('home'));

        $this->assertAuthenticated();
        auth()->logout();
        $this->assertGuest();

        $userCount = DB::table('users')->count();
        $authenticatedUserCount = DB::table('authenticated_user')->count();

        $this->post(route('register'), [
            'name' => 'Another User',
            'email' => strtoupper($email),
            'password' => 'strong-pass1!',
            'password_confirmation' => 'strong-pass1!',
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
            'password' => 'abc',
            'password_confirmation' => 'abc',
        ])
            ->assertSessionHasErrors(['name', 'email', 'password']);

        $this->assertGuest();
        $this->assertSame($userCount, DB::table('users')->count());
        $this->assertSame($authenticatedUserCount, DB::table('authenticated_user')->count());
    }

    // Passwords need at least 8 characters with letters, numbers and symbols
    #[DataProvider('weakPasswords')]
    public function test_registration_rejects_weak_passwords(string $password): void
    {
        $this->post(route('register'), [
            'name' => 'Weak Password',
            'email' => 'weak-password@example.com',
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'weak-password@example.com']);
    }

    public static function weakPasswords(): array
    {
        return array_map(fn ($p) => [$p], ['abc1!', 'password1', 'password!', '12345678!']);
    }

    public function test_registration_rejects_an_array_email_without_creating_records(): void
    {
        $userCount = DB::table('users')->count();
        $authenticatedUserCount = DB::table('authenticated_user')->count();

        $this->post(route('register'), [
            'name' => 'Dario Amaral',
            'email' => ['x'],
            'password' => 'strong-pass1!',
            'password_confirmation' => 'strong-pass1!',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame($userCount, DB::table('users')->count());
        $this->assertSame($authenticatedUserCount, DB::table('authenticated_user')->count());
    }

    public function test_registration_rejects_mismatched_password_confirmation_without_creating_records(): void
    {
        $userCount = DB::table('users')->count();
        $authenticatedUserCount = DB::table('authenticated_user')->count();

        $this->post(route('register'), [
            'name' => 'Dario Amaral',
            'email' => Str::uuid().'@example.test',
            'password' => 'strong-pass1!',
            'password_confirmation' => 'different-password',
        ])
            ->assertSessionHasErrors('password');

        $this->assertGuest();
        $this->assertSame($userCount, DB::table('users')->count());
        $this->assertSame($authenticatedUserCount, DB::table('authenticated_user')->count());
    }
}
