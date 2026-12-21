<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_can_start_google_sign_in_from_the_login_form(): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('redirect')
            ->once()
            ->andReturn(redirect('https://accounts.google.test/oauth'));
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('auth.google.redirect'));

        $this->get(route('auth.google.redirect'))
            ->assertRedirect('https://accounts.google.test/oauth');
    }

    public function test_register_form_links_to_google(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee(route('auth.google.redirect'));
    }

    public function test_existing_google_id_signs_in_without_creating_another_user(): void
    {
        $user = User::factory()->member()->create(['google_id' => 'existing-google-id']);
        $userCount = User::count();
        $googleUser = $this->googleUser([
            'id' => 'existing-google-id',
            'email' => $user->email,
            'email_verified' => true,
        ]);
        $this->mockGoogleCallback($googleUser);

        $this->get(route('auth.google.callback', ['state' => 'oauth-state', 'code' => 'oauth-code']))
            ->assertRedirect(route('home'))
            ->assertSessionHas('success', 'You have logged in successfully!');

        $this->assertAuthenticatedAs($user);
        $this->assertSame($userCount, User::count());
    }

    public function test_google_account_without_password_cannot_sign_in_with_a_password(): void
    {
        $user = User::factory()->member()->create([
            'google_id' => 'google-only-id',
            'password_hash' => null,
        ]);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_new_google_identity_creates_a_member_account(): void
    {
        $email = fake()->unique()->safeEmail();
        $googleId = 'google-'.fake()->uuid();
        $googleUser = $this->googleUser([
            'id' => $googleId,
            'name' => 'Google Member',
            'email' => strtoupper($email),
            'email_verified' => true,
        ]);
        $this->mockGoogleCallback($googleUser);

        $this->get(route('auth.google.callback', ['state' => 'oauth-state', 'code' => 'oauth-code']))
            ->assertRedirect(route('home'))
            ->assertSessionHas('success', 'Your account was created successfully.');

        $user = User::where('google_id', $googleId)->sole();
        $this->assertNull($user->password_hash);
        $this->assertSame(strtolower($email), $user->email);
        $this->assertDatabaseHas('authenticated_user', ['id_user' => $user->id]);
        $this->assertAuthenticatedAs($user);
    }

    public function test_blocked_google_user_cannot_sign_in(): void
    {
        $googleId = 'blocked-google-id';
        $user = User::factory()->member()->create([
            'google_id' => $googleId,
            'is_blocked' => true,
        ]);
        $this->mockGoogleCallback($this->googleUser([
            'id' => $googleId,
            'email' => $user->email,
            'email_verified' => true,
        ]));

        $this->get(route('auth.google.callback', ['state' => 'oauth-state', 'code' => 'oauth-code']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame($googleId, $user->fresh()->google_id);
    }

    public function test_unverified_google_email_cannot_create_an_account(): void
    {
        $googleId = 'google-'.fake()->uuid();
        $email = fake()->unique()->safeEmail();
        $userCount = User::count();
        $this->mockGoogleCallback($this->googleUser([
            'id' => $googleId,
            'email' => $email,
            'email_verified' => false,
        ]));

        $this->get(route('auth.google.callback', ['state' => 'oauth-state', 'code' => 'oauth-code']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame($userCount, User::count());
        $this->assertDatabaseMissing('users', ['google_id' => $googleId]);
    }

    public function test_google_identity_without_an_id_cannot_authenticate(): void
    {
        $this->mockGoogleCallback($this->googleUser([
            'id' => null,
            'email' => fake()->unique()->safeEmail(),
            'email_verified' => true,
        ]));

        $this->get(route('auth.google.callback', ['state' => 'oauth-state', 'code' => 'oauth-code']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_google_sign_in_does_not_link_an_existing_password_account(): void
    {
        $user = User::factory()->member()->create();
        $passwordHash = $user->password_hash;
        $userCount = User::count();
        $googleId = 'google-'.fake()->uuid();
        $this->mockGoogleCallback($this->googleUser([
            'id' => $googleId,
            'email' => $user->email,
            'email_verified' => true,
        ]));

        $this->get(route('auth.google.callback', ['state' => 'oauth-state', 'code' => 'oauth-code']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame($userCount, User::count());
        $this->assertNull($user->fresh()->google_id);
        $this->assertSame($passwordHash, $user->fresh()->password_hash);
    }

    public function test_authenticated_user_cannot_use_google_callback_to_switch_accounts(): void
    {
        $user = User::factory()->member()->create();
        $this->actingAs($user);

        $this->get(route('auth.google.callback', ['state' => 'oauth-state', 'code' => 'oauth-code']))
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_callback_without_oauth_parameters_fails_safely(): void
    {
        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_invalid_oauth_state_cannot_authenticate(): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andThrow(new InvalidStateException);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $this->get(route('auth.google.callback', ['state' => 'tampered-state', 'code' => 'oauth-code']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    private function googleUser(array $attributes): GoogleUser
    {
        return GoogleUser::fake($attributes);
    }

    private function mockGoogleCallback(GoogleUser $googleUser): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);
    }
}
