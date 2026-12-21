<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MyBidsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('users.bids', ['user' => 4]))
            ->assertRedirect(route('login'));
    }

    public function test_another_user_cannot_view_bidding_history(): void
    {
        $this->actingAs(User::findOrFail(5))
            ->get(route('users.bids', ['user' => 4]))
            ->assertForbidden();
    }

    public function test_owner_sees_all_bids_with_auction_details_in_newest_first_order(): void
    {
        $this->actingAs(User::findOrFail(4))
            ->get(route('users.bids', ['user' => 4]))
            ->assertOk()
            ->assertViewIs('users.bids')
            ->assertViewHas('bids', function ($bids) {
                return $bids->count() === 2
                    && $bids->pluck('amount')->map(fn ($amount) => (float) $amount)->all() === [220.0, 180.0]
                    && $bids->every(fn ($bid) => $bid->auction->title === 'Seiko Presage Automatic');
            })
            ->assertSee('My bidding history')
            ->assertSee('Seiko Presage Automatic')
            ->assertSee('220.00€')
            ->assertSee('180.00€')
            ->assertSee('Active')
            ->assertSee(route('auctions.show', 1));
    }

    public function test_bidding_history_includes_both_active_and_ended_auctions(): void
    {
        $this->actingAs(User::findOrFail(5))
            ->get(route('users.bids', ['user' => 5]))
            ->assertOk()
            ->assertSee('Active')
            ->assertSee('Ended')
            ->assertSee('Steam Deck 512GB')
            ->assertSee('290.00€');
    }

    public function test_owner_without_bids_sees_empty_state(): void
    {
        $this->actingAs(User::findOrFail(9))
            ->get(route('users.bids', ['user' => 9]))
            ->assertOk()
            ->assertViewHas('bids', fn ($bids) => $bids->isEmpty())
            ->assertSee('You have not placed any bids yet.');
    }

    // BR.101: admins can't bid, so they have no bidding history (link and route)
    public function test_admin_cannot_view_bidding_history(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('users.bids', $admin))
            ->assertForbidden();
    }

    public function test_my_bids_link_is_only_shown_to_members(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->member()->create();

        $this->actingAs($admin)
            ->get(route('home'))
            ->assertDontSee('href="'.route('users.bids', $admin).'"', false);

        // AuthenticateSession would log out a second user on the same session
        $this->flushSession();

        $this->actingAs($member)
            ->get(route('home'))
            ->assertSee('href="'.route('users.bids', $member).'"', false);
    }
}
