<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

// auction 1 is owned by user 3, highest bid 220 by user 4, increment 10; users 1-2 are admins.
class AuctionBidTest extends TestCase
{
    use DatabaseTransactions;

    private function bid(int $userId, int $auctionId, mixed $amount)
    {
        return $this->actingAs(User::findOrFail($userId))
            ->post(route('auctions.bid', ['auction' => $auctionId]), ['amount' => $amount]);
    }

    // R202: guest sees the details and a login link, a bidder sees the form, a missing auction gives 404
    public function test_auction_page(): void
    {
        $this->get(route('auctions.show', ['auction' => 1]))
            ->assertOk()
            ->assertSee('Seiko Presage Automatic')
            ->assertSee('Steel case, automatic movement.')
            ->assertSee('220.00€ by Adan Ferreira')
            ->assertSee(route('login'))
            ->assertDontSee(route('auctions.bid', ['auction' => 1]));

        $this->actingAs(User::findOrFail(5))
            ->get(route('auctions.show', ['auction' => 1]))
            ->assertSee(route('auctions.bid', ['auction' => 1]))
            ->assertSee('Minimum bid: 230.00€');

        $this->get('/auctions/99999')->assertNotFound();
    }

    // R301: guest is sent to the login page and no bid is saved
    public function test_guest_is_redirected_to_login(): void
    {
        $this->post(route('auctions.bid', ['auction' => 1]), ['amount' => 300])
            ->assertRedirect(route('login'));

        $this->assertDatabaseMissing('bid', ['id_auction' => 1, 'amount' => 300]);
    }

    // R301: a valid bid is saved, shows a success message and notifies the owner
    public function test_valid_bid_is_saved(): void
    {
        $this->bid(5, 1, '230.50')
            ->assertRedirect(route('auctions.show', ['auction' => 1]))
            ->assertSessionHas('success');

        $bidId = DB::table('bid')->where(['id_auction' => 1, 'id_bidder' => 5, 'amount' => 230.50])->value('id');
        $this->assertNotNull($bidId);
        $this->assertDatabaseHas('bid_notification', ['id_bid' => $bidId]);
    }

    // R301: missing, negative, zero, non-numeric or 3-decimal amounts give validation errors
    public function test_invalid_amounts_are_rejected(): void
    {
        foreach (['', '-5', '0', 'abc', '230.555'] as $amount) {
            $this->bid(5, 1, $amount)->assertSessionHasErrors('amount');
        }

        $this->assertSame(3, DB::table('bid')->where('id_auction', 1)->count());
    }

    // BR04 + BR07: below the minimum, already the highest bidder, or not enough credit is rejected
    public function test_bids_breaking_rules_are_rejected(): void
    {
        $this->bid(6, 2, 599)
            ->assertSessionHasErrors(['amount' => 'The first bid must be at least the start price.']);

        $this->bid(5, 1, 229.99)
            ->assertSessionHasErrors(['amount' => 'A bid must exceed the highest bid by at least the minimum increment.']);

        $this->bid(4, 1, 300)
            ->assertSessionHasErrors(['amount' => 'You are already the highest bidder.']);

        DB::table('authenticated_user')->where('id_user', 9)->update(['credit_balance' => 100]);
        $this->bid(9, 1, 230)
            ->assertSessionHasErrors(['amount' => 'Insufficient credit balance to place this bid.']);

        $this->assertDatabaseMissing('bid', ['id_auction' => 2]);
        $this->assertSame(3, DB::table('bid')->where('id_auction', 1)->count());
    }

    // BR01: the owner and an admin get 403 and no bid is saved
    public function test_owner_and_admin_cannot_bid(): void
    {
        foreach ([3, 1] as $userId) {
            $this->bid($userId, 1, 300)->assertForbidden();
        }

        $this->assertDatabaseMissing('bid', ['id_auction' => 1, 'amount' => 300]);
    }

    // BR04: an ended auction rejects the bid, draft and stopped auctions give 404
    public function test_closed_auctions_reject_bids(): void
    {
        $this->bid(5, 12, 100)
            ->assertSessionHasErrors(['amount' => 'Bids can only be placed on active auctions that have not ended.']);

        foreach ([9, 10] as $auctionId) {
            $this->bid(5, $auctionId, 200)->assertNotFound();
        }

        $this->assertSame(0, DB::table('bid')->whereIn('id_auction', [9, 10, 12])->count());
    }
}
