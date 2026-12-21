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
            ->assertDontSee('Credit balance')
            ->assertDontSee('id="notifications-content"', false);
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
            ->assertDontSee('Credit balance')
            ->assertDontSee('id="notifications-content"', false);
    }

    public function test_owner_sees_their_notifications_on_the_profile(): void
    {
        $user = User::findOrFail(7);

        $this->actingAs($user)
            ->get(route('users.show', $user))
            ->assertOk()
            ->assertSee('id="notifications-content"', false)
            ->assertSee('You won the auction KitchenAid Stand Mixer.')
            ->assertSee('Mark as read')
            ->assertDontSee('You won the auction Steam Deck 512GB.');
    }

    public function test_owner_without_notifications_sees_the_empty_state_on_the_profile(): void
    {
        $user = User::findOrFail(9);

        $this->actingAs($user)
            ->get(route('users.show', $user))
            ->assertOk()
            ->assertSee('id="notifications-content"', false)
            ->assertSee('You have no notifications yet.');
    }

    // US08: 404 for non-existent user
    public function test_nonexistent_user_returns_404(): void
    {
        $this->get('/users/99999')
            ->assertNotFound();
    }

    // R106: returns 200 and shows reputation and sales history
    public function test_profile_shows_reputation(): void
    {
        $this->get(route('users.show', 6))
            ->assertOk()
            ->assertSee('Reputation')
            ->assertSee('4.3 / 5')
            ->assertSee('3 reviews');
    }
 
    public function test_profile_shows_no_reviews_and_no_sale_for_unsold_auction(): void
    {
        $this->get(route('users.show', 8))
            ->assertOk()
            ->assertSee('No reviews yet.')
            ->assertSee('Sales history')
            ->assertSee('No sales yet.')
            ->assertDontSee('Nespresso Vertuo Machine');
    }
 
    public function test_profile_lists_both_sales_of_a_seller(): void
    {
        $this->get(route('users.show', 6))
            ->assertOk()
            ->assertSee('KitchenAid Stand Mixer')
            ->assertSee('Steam Deck 512GB');
    }
 
    public function test_profile_shows_empty_sales_message(): void
    {
        $this->get(route('users.show', 9))
            ->assertOk()
            ->assertSee('No reviews yet.')
            ->assertSee('No sales yet.');
    }
 
    public function test_guest_reaches_seller_profile_from_auction_page(): void
    {
        $this->assertGuest();

        $this->get(route('auctions.show', 1))
            ->assertOk()
            ->assertSee('Artur Ferreira')
            ->assertSee(route('users.show', 3));
    }
}
