<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    // US08: Guest access (PUB)
    public function test_guest_can_view_profile_without_redirect(): void
    {
        $this->assertGuest();

        $user = User::findOrFail(3);

        $this->get(route('users.show', $user->id))
            ->assertOk()
            ->assertViewIs('pages.profile')
            ->assertSee($user->name)
            ->assertSee('Member since');
    }

    public function test_profile_does_not_expose_password_hash(): void
    {
        $hash = DB::table('users')->where('id', 3)->value('password_hash');

        $this->get(route('users.show', 3))
            ->assertOk()
            ->assertDontSee($hash, false);
    }

    // US08: Guest does NOT see private data
    public function test_guest_does_not_see_private_data(): void
    {
        $user = User::findOrFail(3);

        $this->assertGuest();

        $this->get(route('users.show', $user->id))
            ->assertOk()
            ->assertDontSee($user->email)
            ->assertDontSee('Credit balance');
    }

    // US08: Owner sees own private data
    public function test_owner_sees_own_email_and_credit_balance(): void
    {
        $user = User::findOrFail(3); // authenticated_user with deposits

        $this->actingAs($user)
            ->get(route('users.show', $user->id))
            ->assertOk()
            ->assertSee($user->email)
            ->assertSee('Credit balance')
            ->assertSee('900.00');
    }

    // US08: Other authenticated user does NOT see private data
    public function test_other_user_does_not_see_private_data(): void
    {
        $owner = User::findOrFail(3);
        $other = User::findOrFail(4);

        $this->actingAs($other)
            ->get(route('users.show', $owner->id))
            ->assertOk()
            ->assertSee($owner->name)
            ->assertDontSee($owner->email)
            ->assertDontSee('Credit balance');
    }

    // /profile shows the logged-in user's own profile
    public function test_profile_shows_own_profile(): void
    {
        $user = User::findOrFail(3);

        $this->actingAs($user)
            ->get(route('profile'))
            ->assertOk()
            ->assertViewIs('pages.profile')
            ->assertViewHas('user', fn (User $shown) => $shown->is($user))
            ->assertSee($user->email);
    }

    public function test_guest_is_redirected_from_own_profile(): void
    {
        $this->get(route('profile'))
            ->assertRedirect(route('login'));
    }

    // US08: 404 for non-existent user
    public function test_nonexistent_user_returns_404(): void
    {
        $this->get('/profile/99999')
            ->assertNotFound();
    }
}
