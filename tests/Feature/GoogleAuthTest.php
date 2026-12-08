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

    public function test_guest_can_complete_google_callback(): void
    {
        $googleUser = $this->googleUser([
            'id' => 'google-'.fake()->uuid(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified' => true,
        ]);
        $this->mockGoogleCallback($googleUser);

        $this->followingRedirects()
            ->get(route('auth.google.callback', ['state' => 'oauth-state', 'code' => 'oauth-code']))
            ->assertOk()
            ->assertSee('Auctions');

        $this->assertAuthenticated();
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
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame($userCount, User::count());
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
            ->assertRedirect(route('home'));

        $user = User::where('google_id', $googleId)->sole();
        $this->assertSame(strtolower($email), $user->email);
        $this->assertDatabaseHas('authenticated_user', ['id_user' => $user->id]);
        $this->assertAuthenticatedAs($user);
    }

    public function test_blocked_google_user_cannot_sign_in(): void
    {
        $user = User::factory()->member()->create(['is_blocked' => true]);
        $googleId = 'blocked-google-id';
        $this->mockGoogleCallback($this->googleUser([
            'id' => $googleId,
            'email' => $user->email,
            'email_verified' => true,
        ]));

        $this->get(route('auth.google.callback', ['state' => 'oauth-state', 'code' => 'oauth-code']))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
        $this->assertNull($user->fresh()->google_id);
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
            ->assertSessionHas('error');

        $this->assertGuest();
        $this->assertSame($userCount, User::count());
        $this->assertDatabaseMissing('users', ['google_id' => $googleId]);
    }

    public function test_google_sign_in_links_an_existing_account_by_verified_email(): void
    {
        $user = User::factory()->member()->create();
        $googleId = 'google-'.fake()->uuid();
        $this->mockGoogleCallback($this->googleUser([
            'id' => $googleId,
            'email' => $user->email,
            'email_verified' => true,
        ]));

        $this->get(route('auth.google.callback', ['state' => 'oauth-state', 'code' => 'oauth-code']))
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame($googleId, $user->fresh()->google_id);
    }

    public function test_callback_without_oauth_parameters_fails_safely(): void
    {
        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_invalid_oauth_state_cannot_authenticate(): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andThrow(new InvalidStateException);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $this->get(route('auth.google.callback', ['state' => 'tampered-state', 'code' => 'oauth-code']))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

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
