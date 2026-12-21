<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BuyNowTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;

    private Auction $auction;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->member()->create();
        $this->auction = Auction::factory()->withItem('Buy now item')->create([
            'title' => 'Buy now auction',
            'start_price' => 100,
            'min_increment' => 20,
            'buy_now_price' => 150,
            'id_owner' => $this->owner->id,
        ]);
    }

    public function test_buy_now_closes_the_auction_and_charges_the_buyer(): void
    {
        $previousBidder = User::factory()->member()->create();
        $buyer = User::factory()->member(200)->create();
        $previousBid = $this->bid($previousBidder, 120);

        $this->actingAs($buyer)
            ->post(route('auctions.buyNow', $this->auction))
            ->assertRedirect(route('auctions.show', $this->auction))
            ->assertSessionHas('success', 'Purchase completed at 150.00€.');

        $auction = $this->auction->fresh();
        $winningBid = $auction->bids()->where('id_bidder', $buyer->id)->sole();
        $this->assertSame('ended', $auction->status);
        $this->assertSame($winningBid->id, $auction->id_winning_bid);
        $this->assertSame('150.00', $winningBid->amount);
        $this->assertDatabaseHas('bid', ['id' => $winningBid->id, 'is_buy_now' => true]);
        $this->assertDatabaseHas('transaction', [
            'id_user' => $buyer->id,
            'amount' => '150.00',
        ]);
        $transaction = DB::table('transaction')->where('id_user', $buyer->id)->sole();
        $this->assertDatabaseHas('payment', [
            'id_transaction' => $transaction->id,
            'id_auction' => $auction->id,
        ]);
        $this->assertDatabaseHas('authenticated_user', [
            'id_user' => $buyer->id,
            'credit_balance' => '50.00',
            'reserved_balance' => '0.00',
        ]);
        $this->assertDatabaseHas('authenticated_user', [
            'id_user' => $previousBidder->id,
            'credit_balance' => '1000.00',
            'reserved_balance' => '0.00',
        ]);
        $this->assertDatabaseHas('bid', ['id' => $previousBid->id]);

        DB::statement('SET CONSTRAINTS ALL IMMEDIATE');
    }

    public function test_current_leader_can_buy_now_and_only_the_price_difference_is_reserved(): void
    {
        $buyer = User::factory()->member(200)->create();
        $previousBid = $this->bid($buyer, 120);

        $this->actingAs($buyer)
            ->post(route('auctions.buyNow', $this->auction))
            ->assertRedirect(route('auctions.show', $this->auction))
            ->assertSessionHas('success');

        $this->assertSame(2, $this->auction->bids()->count());
        $this->assertDatabaseHas('authenticated_user', [
            'id_user' => $buyer->id,
            'credit_balance' => '50.00',
            'reserved_balance' => '0.00',
        ]);
        $this->assertDatabaseHas('bid', ['id' => $previousBid->id, 'amount' => '120.00']);

        DB::statement('SET CONSTRAINTS ALL IMMEDIATE');
    }

    public function test_buy_now_can_be_below_the_normal_minimum_increment(): void
    {
        $buyer = User::factory()->member()->create();
        $this->bid(User::factory()->member()->create(), 140);

        $this->actingAs($buyer)
            ->post(route('auctions.buyNow', $this->auction))
            ->assertRedirect(route('auctions.show', $this->auction))
            ->assertSessionHas('success');

        $this->assertSame('150.00', $this->auction->fresh()->bids()->orderByDesc('amount')->value('amount'));
    }

    public function test_buy_now_does_not_extend_the_auction_deadline(): void
    {
        DB::table('auction')->where('id', $this->auction->id)->update([
            'end_date' => DB::raw("CURRENT_TIMESTAMP + INTERVAL '5 minutes'"),
        ]);
        $buyer = User::factory()->member()->create();

        $this->actingAs($buyer)
            ->post(route('auctions.buyNow', $this->auction))
            ->assertSessionHas('success');

        $this->assertSame(0, (int) $this->auction->fresh()->extension_count);
    }

    public function test_insufficient_credit_rolls_back_the_purchase(): void
    {
        $buyer = User::factory()->member(149.99)->create();

        $this->from(route('auctions.show', $this->auction))
            ->actingAs($buyer)
            ->post(route('auctions.buyNow', $this->auction))
            ->assertRedirect(route('auctions.show', $this->auction))
            ->assertSessionHasErrors('buy_now');

        $this->assertSame('active', $this->auction->fresh()->status);
        $this->assertSame(0, $this->auction->bids()->count());
        $this->assertDatabaseMissing('payment', ['id_auction' => $this->auction->id]);
        $this->assertDatabaseMissing('transaction', ['id_user' => $buyer->id]);
        $this->assertDatabaseHas('authenticated_user', [
            'id_user' => $buyer->id,
            'credit_balance' => '149.99',
            'reserved_balance' => '0.00',
        ]);
    }

    public function test_buy_now_is_only_available_to_an_authorized_member_on_a_configured_auction(): void
    {
        $this->post(route('auctions.buyNow', $this->auction))
            ->assertRedirect(route('login'));
        $this->actingAs($this->owner)
            ->post(route('auctions.buyNow', $this->auction))
            ->assertForbidden();
    }

    public function test_auction_without_a_buy_now_price_cannot_be_purchased_immediately(): void
    {
        $buyer = User::factory()->member()->create();
        $withoutBuyNow = Auction::factory()->create(['id_owner' => $this->owner->id]);

        $this->actingAs($buyer)
            ->from(route('auctions.show', $withoutBuyNow))
            ->post(route('auctions.buyNow', $withoutBuyNow))
            ->assertRedirect(route('auctions.show', $withoutBuyNow))
            ->assertSessionHasErrors('buy_now');
    }

    public function test_buy_now_action_is_displayed_only_to_members_when_a_price_is_set(): void
    {
        $this->get(route('auctions.show', $this->auction))
            ->assertOk()
            ->assertDontSee(route('auctions.buyNow', $this->auction));

        $this->actingAs(User::factory()->member()->create())
            ->get(route('auctions.show', $this->auction))
            ->assertOk()
            ->assertSee(route('auctions.buyNow', $this->auction))
            ->assertSee('Buy now for 150.00€');
    }

    public function test_normal_bid_cannot_use_the_buy_now_price_without_closing_the_auction(): void
    {
        $bidder = User::factory()->member()->create();

        DB::beginTransaction();
        try {
            $this->from(route('auctions.show', $this->auction))
                ->actingAs($bidder)
                ->post(route('auctions.bid', $this->auction), ['amount' => 150])
                ->assertRedirect(route('auctions.show', $this->auction))
                ->assertSessionHasErrors('amount');
        } finally {
            DB::rollBack();
        }

        $this->assertSame('active', $this->auction->fresh()->status);
        $this->assertSame(0, $this->auction->bids()->count());
    }

    private function bid(User $bidder, int $amount): Bid
    {
        return $this->auction->bids()->create([
            'amount' => $amount,
            'id_bidder' => $bidder->id,
        ]);
    }
}
